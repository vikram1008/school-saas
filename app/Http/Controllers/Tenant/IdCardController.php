<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\AcademicYear;
use App\Models\ParentProfile;
use App\Models\SchoolClass;
use App\Models\StaffProfile;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Services\ActivityLogger;
use App\Services\BarcodeGenerator;
use App\Services\StaffAccessScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class IdCardController extends Controller
{
    use TenantAuthorization;

    public function __construct(
        private readonly BarcodeGenerator $barcodeGenerator,
        private readonly StaffAccessScope $staffScope,
    ) {}

    public function index(Request $request): View
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_generate_id_cards');

        $activeYear = AcademicYear::active();
        $hasAllClasses = $this->staffScope->hasSchoolWideStudentDirectoryAccess($user);
        $canGenerateStaffCards = $user->isSchoolAdmin() || $user->hasPermission('can_view_staff');

        $classes = $hasAllClasses
            ? ($activeYear ? SchoolClass::where('academic_year_id', $activeYear->id)->orderBy('order')->get() : SchoolClass::orderBy('order')->get())
            : $this->staffScope->accessibleClasses($user, $activeYear?->id, forDirectory: true);

        $classId = $request->filled('class_id') ? (int) $request->input('class_id') : null;
        $sectionId = $classId
            ? $this->staffScope->resolveSectionIdForClass($classId, $request->input('section_id'))
            : null;

        if (! $hasAllClasses && $classId && ! $this->staffScope->canAccessClassSection($user, $classId, $sectionId, false, $activeYear?->id, forDirectory: true)) {
            abort(403, __('id_cards.messages.unauthorized_class'));
        }

        $sections = $classId
            ? $this->staffScope->accessibleSections($user, $classId, $activeYear?->id, forDirectory: true)
            : collect();

        $studentStatus = $request->input('student_status', 'active');
        $studentSearch = trim((string) $request->input('student_search', ''));

        $studentQuery = StudentProfile::with(['class', 'section', 'familyDetail'])
            ->orderBy('class_id')
            ->orderBy('section_id')
            ->orderBy('first_name');

        if (! $hasAllClasses) {
            $this->staffScope->applyStudentScope($studentQuery, $user, $activeYear?->id, forDirectory: true);
        }

        $studentQuery
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
            ->when($studentStatus !== 'all', fn ($q) => $q->where('status', $studentStatus))
            ->when($studentSearch !== '', function ($q) use ($studentSearch): void {
                $like = '%'.$studentSearch.'%';
                $q->where(function ($sub) use ($like): void {
                    $sub->where('first_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like)
                        ->orWhere('admission_number', 'like', $like)
                        ->orWhere('sr_number', 'like', $like);
                });
            });

        $students = $studentQuery->get();

        $staffList = collect();
        $departments = collect();
        $staffDepartment = trim((string) $request->input('department', ''));
        $staffType = trim((string) $request->input('staff_type', ''));
        $staffStatus = $request->input('staff_status', 'active');
        $staffSearch = trim((string) $request->input('staff_search', ''));

        if ($canGenerateStaffCards) {
            $departments = StaffProfile::query()
                ->whereNotNull('department')
                ->where('department', '!=', '')
                ->distinct()
                ->orderBy('department')
                ->pluck('department');

            $staffList = StaffProfile::query()
                ->orderBy('first_name')
                ->when($staffDepartment !== '', fn ($q) => $q->where('department', $staffDepartment))
                ->when($staffType !== '', fn ($q) => $q->where('staff_type', $staffType))
                ->when($staffStatus !== 'all', fn ($q) => $q->where('status', $staffStatus))
                ->when($staffSearch !== '', function ($q) use ($staffSearch): void {
                    $like = '%'.$staffSearch.'%';
                    $q->where(function ($sub) use ($like): void {
                        $sub->where('first_name', 'like', $like)
                            ->orWhere('last_name', 'like', $like)
                            ->orWhere('employee_code', 'like', $like)
                            ->orWhere('designation', 'like', $like)
                            ->orWhere('department', 'like', $like);
                    });
                })
                ->get();
        }

        $activeTab = $request->input('tab') === 'staff' && $canGenerateStaffCards ? 'staff' : 'students';
        $tenant = tenant();
        $cardSettings = $tenant?->resolvedIdCardSettings() ?? [];

        return view('tenant.id-cards.index', [
            'activeYear' => $activeYear,
            'classes' => $classes,
            'sections' => $sections,
            'students' => $students,
            'staffList' => $staffList,
            'departments' => $departments,
            'canGenerateStaffCards' => $canGenerateStaffCards,
            'activeTab' => $activeTab,
            'cardSettings' => $cardSettings,
            'filters' => [
                'class_id' => $classId,
                'section_id' => $sectionId,
                'student_status' => $studentStatus,
                'student_search' => $studentSearch,
                'department' => $staffDepartment,
                'staff_type' => $staffType,
                'staff_status' => $staffStatus,
                'staff_search' => $staffSearch,
            ],
        ]);
    }

    public function printStudent(Request $request, StudentProfile $student): View
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_generate_id_cards');

        if (! $this->staffScope->canAccessStudent($user, $student, forDirectory: true)) {
            abort(403, __('id_cards.messages.unauthorized_class'));
        }

        $student->load(['class', 'section', 'academicYear', 'familyDetail', 'address']);

        $activeYear = AcademicYear::active();
        $cardSettings = $this->resolvePrintSettings($request);
        $cards = collect([$this->buildStudentCardData($student, $cardSettings, $activeYear)]);

        return view('tenant.id-cards.print', [
            'cards' => $cards,
            'cardType' => 'student',
            'cardSettings' => $cardSettings,
            'activeYear' => $activeYear,
            'pageTitle' => 'ID Card — '.$student->full_name,
            'backUrl' => route('tenant.id-cards.index'),
        ]);
    }

    public function printStudentPortal(Request $request): View
    {
        $user = $this->tenantUser();

        if (! $user->isStudent()) {
            abort(403, 'Only students can view their ID card.');
        }

        $student = StudentProfile::where('user_id', $user->id)
            ->with(['class', 'section', 'academicYear', 'familyDetail', 'address'])
            ->firstOrFail();

        $activeYear = AcademicYear::active();
        $cardSettings = $this->resolvePrintSettings($request);
        $cards = collect([$this->buildStudentCardData($student, $cardSettings, $activeYear)]);

        return view('tenant.id-cards.print', [
            'cards' => $cards,
            'cardType' => 'student',
            'cardSettings' => $cardSettings,
            'activeYear' => $activeYear,
            'pageTitle' => 'ID Card — '.$student->full_name,
            'backUrl' => route('tenant.student.id-card'),
        ]);
    }

    public function studentPortal(Request $request): View
    {
        $user = $this->tenantUser();

        if (! $user->isStudent()) {
            abort(403, 'Only students can view their ID card.');
        }

        $student = StudentProfile::where('user_id', $user->id)
            ->with(['class', 'section', 'academicYear', 'familyDetail', 'address'])
            ->firstOrFail();

        $activeYear = AcademicYear::active();
        $cardSettings = $this->resolvePrintSettings($request);
        $card = $this->buildStudentCardData($student, $cardSettings, $activeYear);

        return view('tenant.id-cards.portal', [
            'student' => $student,
            'card' => $card,
            'cardSettings' => $cardSettings,
            'activeYear' => $activeYear,
            'printUrl' => route('tenant.student.id-card.print'),
            'backUrl' => route('tenant.student.profile'),
        ]);
    }

    public function printParentPortal(Request $request, int $studentId): View
    {
        $user = $this->tenantUser();

        if (! $user->isParent()) {
            abort(403, 'Only parents can view a child ID card.');
        }

        $parent = ParentProfile::where('user_id', $user->id)
            ->with(['students.class', 'students.section', 'students.academicYear', 'students.familyDetail', 'students.address'])
            ->first();

        $student = $parent?->students->firstWhere('id', $studentId);

        if (! $parent || ! $student) {
            abort(403, 'Access denied.');
        }

        $activeYear = AcademicYear::active();
        $cardSettings = $this->resolvePrintSettings($request);
        $cards = collect([$this->buildStudentCardData($student, $cardSettings, $activeYear)]);

        return view('tenant.id-cards.print', [
            'cards' => $cards,
            'cardType' => 'student',
            'cardSettings' => $cardSettings,
            'activeYear' => $activeYear,
            'pageTitle' => 'ID Card — '.$student->full_name,
            'backUrl' => route('tenant.parent-portal.id-card', $student->id),
        ]);
    }

    public function parentPortal(Request $request, int $studentId): View
    {
        $user = $this->tenantUser();

        if (! $user->isParent()) {
            abort(403, 'Only parents can view a child ID card.');
        }

        $parent = ParentProfile::where('user_id', $user->id)
            ->with(['students.class', 'students.section', 'students.academicYear', 'students.familyDetail', 'students.address'])
            ->first();

        $student = $parent?->students->firstWhere('id', $studentId);

        if (! $parent || ! $student) {
            abort(403, 'Access denied.');
        }

        $activeYear = AcademicYear::active();
        $cardSettings = $this->resolvePrintSettings($request);
        $card = $this->buildStudentCardData($student, $cardSettings, $activeYear);

        return view('tenant.id-cards.portal', [
            'student' => $student,
            'card' => $card,
            'cardSettings' => $cardSettings,
            'activeYear' => $activeYear,
            'printUrl' => route('tenant.parent-portal.id-card.print', $student->id),
            'backUrl' => route('tenant.parent-portal.child', $student->id),
        ]);
    }

    public function bulkStudents(Request $request): View
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_generate_id_cards');

        $validated = $request->validate([
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer'],
            'class_id' => ['nullable', 'integer'],
            'section_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'string', 'in:active,inactive,graduated,transferred,dropped,all'],
            'search' => ['nullable', 'string', 'max:100'],
            'orientation' => ['nullable', 'string', 'in:portrait,landscape'],
            'show_back_side' => ['nullable', 'boolean'],
            'accent_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $activeYear = AcademicYear::active();
        $hasAllClasses = $this->staffScope->hasSchoolWideStudentDirectoryAccess($user);
        $classId = ! empty($validated['class_id']) ? (int) $validated['class_id'] : null;
        $sectionId = $classId
            ? $this->staffScope->resolveSectionIdForClass($classId, $validated['section_id'] ?? null)
            : null;

        if (! $hasAllClasses && $classId && ! $this->staffScope->canAccessClassSection($user, $classId, $sectionId, false, $activeYear?->id, forDirectory: true)) {
            abort(403, __('id_cards.messages.unauthorized_class'));
        }

        $studentIds = array_values(array_filter(array_map('intval', $validated['student_ids'] ?? [])));
        $status = $validated['status'] ?? 'active';
        $search = trim((string) ($validated['search'] ?? ''));

        $query = StudentProfile::with(['class', 'section', 'academicYear', 'familyDetail', 'address'])
            ->orderBy('class_id')
            ->orderBy('section_id')
            ->orderBy('first_name');

        if (! $hasAllClasses) {
            $this->staffScope->applyStudentScope($query, $user, $activeYear?->id, forDirectory: true);
        }

        if ($studentIds !== []) {
            $query->whereIn('id', $studentIds);
        } else {
            $query
                ->when($classId, fn ($q) => $q->where('class_id', $classId))
                ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
                ->when($status !== 'all', fn ($q) => $q->where('status', $status))
                ->when($search !== '', function ($q) use ($search): void {
                    $like = '%'.$search.'%';
                    $q->where(function ($sub) use ($like): void {
                        $sub->where('first_name', 'like', $like)
                            ->orWhere('last_name', 'like', $like)
                            ->orWhere('admission_number', 'like', $like)
                            ->orWhere('sr_number', 'like', $like);
                    });
                });
        }

        $students = $query->limit(250)->get();
        $cardSettings = $this->resolvePrintSettings($request);
        $cards = $students->map(fn (StudentProfile $student): array => $this->buildStudentCardData($student, $cardSettings, $activeYear));

        ActivityLogger::log(
            action: 'id_cards_generated',
            description: "Generated {$cards->count()} student ID card(s)",
            properties: [
                'type' => 'student',
                'count' => $cards->count(),
                'class_id' => $classId,
                'section_id' => $sectionId,
            ]
        );

        return view('tenant.id-cards.print', [
            'cards' => $cards,
            'cardType' => 'student',
            'cardSettings' => $cardSettings,
            'activeYear' => $activeYear,
            'pageTitle' => 'Student ID Cards ('.$cards->count().')',
            'backUrl' => route('tenant.id-cards.index', ['tab' => 'students']),
        ]);
    }

    public function printStaff(Request $request, StaffProfile $staff): View
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_generate_id_cards');

        if (! $user->isSchoolAdmin() && ! $user->hasPermission('can_view_staff')) {
            abort(403, __('id_cards.messages.unauthorized_staff'));
        }

        $staff->load(['address']);

        $activeYear = AcademicYear::active();
        $cardSettings = $this->resolvePrintSettings($request);
        $cards = collect([$this->buildStaffCardData($staff, $cardSettings, $activeYear)]);

        return view('tenant.id-cards.print', [
            'cards' => $cards,
            'cardType' => 'staff',
            'cardSettings' => $cardSettings,
            'activeYear' => $activeYear,
            'pageTitle' => 'ID Card — '.$staff->full_name,
            'backUrl' => route('tenant.id-cards.index', ['tab' => 'staff']),
        ]);
    }

    public function bulkStaff(Request $request): View
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_generate_id_cards');

        if (! $user->isSchoolAdmin() && ! $user->hasPermission('can_view_staff')) {
            abort(403, __('id_cards.messages.unauthorized_staff'));
        }

        $validated = $request->validate([
            'staff_ids' => ['nullable', 'array'],
            'staff_ids.*' => ['integer'],
            'department' => ['nullable', 'string', 'max:100'],
            'staff_type' => ['nullable', 'string', 'in:teaching,non_teaching,administrative'],
            'status' => ['nullable', 'string', 'in:active,inactive,on_leave,resigned,terminated,all'],
            'search' => ['nullable', 'string', 'max:100'],
            'orientation' => ['nullable', 'string', 'in:portrait,landscape'],
            'show_back_side' => ['nullable', 'boolean'],
            'accent_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $staffIds = array_values(array_filter(array_map('intval', $validated['staff_ids'] ?? [])));
        $department = trim((string) ($validated['department'] ?? ''));
        $staffType = trim((string) ($validated['staff_type'] ?? ''));
        $status = $validated['status'] ?? 'active';
        $search = trim((string) ($validated['search'] ?? ''));

        $query = StaffProfile::with(['address'])->orderBy('first_name');

        if ($staffIds !== []) {
            $query->whereIn('id', $staffIds);
        } else {
            $query
                ->when($department !== '', fn ($q) => $q->where('department', $department))
                ->when($staffType !== '', fn ($q) => $q->where('staff_type', $staffType))
                ->when($status !== 'all', fn ($q) => $q->where('status', $status))
                ->when($search !== '', function ($q) use ($search): void {
                    $like = '%'.$search.'%';
                    $q->where(function ($sub) use ($like): void {
                        $sub->where('first_name', 'like', $like)
                            ->orWhere('last_name', 'like', $like)
                            ->orWhere('employee_code', 'like', $like)
                            ->orWhere('designation', 'like', $like)
                            ->orWhere('department', 'like', $like);
                    });
                });
        }

        $staffMembers = $query->limit(250)->get();
        $activeYear = AcademicYear::active();
        $cardSettings = $this->resolvePrintSettings($request);
        $cards = $staffMembers->map(fn (StaffProfile $staff): array => $this->buildStaffCardData($staff, $cardSettings, $activeYear));

        ActivityLogger::log(
            action: 'id_cards_generated',
            description: "Generated {$cards->count()} staff ID card(s)",
            properties: [
                'type' => 'staff',
                'count' => $cards->count(),
                'department' => $department !== '' ? $department : null,
                'staff_type' => $staffType !== '' ? $staffType : null,
            ]
        );

        return view('tenant.id-cards.print', [
            'cards' => $cards,
            'cardType' => 'staff',
            'cardSettings' => $cardSettings,
            'activeYear' => $activeYear,
            'pageTitle' => 'Staff ID Cards ('.$cards->count().')',
            'backUrl' => route('tenant.id-cards.index', ['tab' => 'staff']),
        ]);
    }

    public function settings(): View
    {
        $this->requireAdmin();

        /** @var Tenant $tenant */
        $tenant = tenant();
        $cardSettings = $tenant->resolvedIdCardSettings();
        $activeYear = AcademicYear::active();

        $sampleStudentBarcodeSvg = $this->barcodeGenerator->code128Svg('ADM-2026-001', 28, '#0f172a', false);
        $sampleStaffBarcodeSvg = $this->barcodeGenerator->code128Svg('EMP-2026-014', 28, '#0f172a', false);

        return view('tenant.id-cards.settings', [
            'tenant' => $tenant,
            'cardSettings' => $cardSettings,
            'activeYear' => $activeYear,
            'sampleBarcodeSvg' => $sampleStudentBarcodeSvg,
            'sampleStaffBarcodeSvg' => $sampleStaffBarcodeSvg,
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $this->requireAdmin();

        $validated = $request->validate([
            'accent_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'orientation' => ['required', 'string', 'in:portrait,landscape'],
            'card_title_student' => ['required', 'string', 'max:60'],
            'card_title_staff' => ['required', 'string', 'max:60'],
            'valid_thru' => ['nullable', 'string', 'max:40'],
            'back_instructions' => ['nullable', 'string', 'max:600'],
        ]);

        /** @var Tenant $tenant */
        $tenant = tenant();

        $payload = [
            'accent_color' => $validated['accent_color'],
            'orientation' => $validated['orientation'],
            'show_back_side' => $request->boolean('show_back_side'),
            'card_title_student' => trim($validated['card_title_student']),
            'card_title_staff' => trim($validated['card_title_staff']),
            'valid_thru' => trim((string) ($validated['valid_thru'] ?? '')),
            'back_instructions' => trim((string) ($validated['back_instructions'] ?? '')),
            'show_logo' => $request->boolean('show_logo'),
            'show_school_address' => $request->boolean('show_school_address'),
            'show_affiliation' => $request->boolean('show_affiliation'),
            'show_academic_year' => $request->boolean('show_academic_year'),
            'show_photo' => $request->boolean('show_photo'),
            'show_id_number' => $request->boolean('show_id_number'),
            'show_sr_number' => $request->boolean('show_sr_number'),
            'show_class_or_designation' => $request->boolean('show_class_or_designation'),
            'show_blood_group' => $request->boolean('show_blood_group'),
            'show_dob' => $request->boolean('show_dob'),
            'show_parent_name' => $request->boolean('show_parent_name'),
            'show_emergency_contact' => $request->boolean('show_emergency_contact'),
            'show_address' => $request->boolean('show_address'),
            'show_principal_signature' => $request->boolean('show_principal_signature'),
            'show_barcode' => $request->boolean('show_barcode'),
            'show_bilingual_name' => $request->boolean('show_bilingual_name'),
        ];

        $tenant->update(['id_card_settings' => $payload]);

        ActivityLogger::log(
            action: 'id_card_settings_updated',
            description: 'Updated ID card template settings',
            subject: $tenant,
            properties: [
                'orientation' => $payload['orientation'],
                'show_back_side' => $payload['show_back_side'],
                'accent_color' => $payload['accent_color'],
            ]
        );

        return redirect()
            ->route('tenant.id-cards.settings')
            ->with('success', __('id_cards.messages.settings_saved'));
    }

    public function resetSettings(): RedirectResponse
    {
        $this->requireAdmin();

        /** @var Tenant $tenant */
        $tenant = tenant();
        $tenant->update(['id_card_settings' => null]);

        ActivityLogger::log(
            action: 'id_card_settings_reset',
            description: 'Reset ID card template settings to defaults',
            subject: $tenant
        );

        return redirect()
            ->route('tenant.id-cards.settings')
            ->with('success', __('id_cards.messages.settings_reset'));
    }

    /**
     * @return array<string, mixed>
     */
    private function resolvePrintSettings(Request $request): array
    {
        /** @var Tenant|null $tenant */
        $tenant = tenant();

        $overrides = [];
        if ($request->filled('orientation')) {
            $overrides['orientation'] = $request->input('orientation');
        }
        if ($request->has('show_back_side')) {
            $overrides['show_back_side'] = $request->boolean('show_back_side');
        }
        if ($request->filled('accent_color')) {
            $overrides['accent_color'] = $request->input('accent_color');
        }

        return $tenant
            ? $tenant->resolvedIdCardSettings($overrides)
            : (new Tenant)->resolvedIdCardSettings($overrides);
    }

    /**
     * @param  array<string, mixed>  $cardSettings
     * @return array<string, mixed>
     */
    private function buildStudentCardData(StudentProfile $student, array $cardSettings, ?AcademicYear $activeYear): array
    {
        $first = mb_strtoupper(mb_substr((string) $student->first_name, 0, 1));
        $last = mb_strtoupper(mb_substr((string) $student->last_name, 0, 1));
        $initials = ($first.$last) ?: 'S';

        $parentName = $student->familyDetail?->father_name
            ?: ($student->familyDetail?->guardian_name ?: $student->familyDetail?->mother_name);

        $emergencyPhone = $student->familyDetail?->father_mobile
            ?: ($student->familyDetail?->guardian_mobile
                ?: ($student->familyDetail?->mother_mobile ?: $student->phone));

        $barcodeValue = (string) $student->admission_number;
        $barcodeSvg = ! empty($cardSettings['show_barcode']) && $barcodeValue !== ''
            ? $this->barcodeGenerator->code128Svg($barcodeValue, 32, '#0f172a', false)
            : '';

        return [
            'kind' => 'student',
            'card_title' => $cardSettings['card_title_student'] ?? 'STUDENT IDENTITY CARD',
            'name' => $student->full_name,
            'name_hi' => ($student->first_name_hi || $student->last_name_hi) ? $student->full_name_hi : null,
            'photo_url' => $this->resolvePhotoUrl($student->photo),
            'initials' => $initials,
            'id_label' => __('id_cards.print.adm_no'),
            'id_value' => $student->admission_number,
            'secondary_id_label' => __('id_cards.print.sr_no'),
            'secondary_id_value' => $student->sr_number,
            'role_label' => __('id_cards.table.class_section'),
            'role_value' => $student->class_section,
            'department_label' => null,
            'department_value' => null,
            'academic_year' => $student->academicYear?->name ?: $activeYear?->name,
            'blood_group' => $student->blood_group,
            'dob' => $student->date_of_birth?->format('d M Y'),
            'parent_name' => $parentName,
            'emergency_contact' => $emergencyPhone,
            'address' => $this->formatStudentAddress($student),
            'barcode_value' => $barcodeValue,
            'barcode_svg' => $barcodeSvg,
        ];
    }

    /**
     * @param  array<string, mixed>  $cardSettings
     * @return array<string, mixed>
     */
    private function buildStaffCardData(StaffProfile $staff, array $cardSettings, ?AcademicYear $activeYear): array
    {
        $typeShort = match ($staff->staff_type) {
            'teaching' => 'Teaching',
            'non_teaching' => 'Non-Teaching',
            'administrative' => 'Administrative',
            default => null,
        };

        $emergencyParts = array_filter([
            $staff->emergency_contact_phone ?: $staff->phone,
            $staff->emergency_contact_name ? '('.$staff->emergency_contact_name.')' : null,
        ]);

        $barcodeValue = (string) $staff->employee_code;
        $barcodeSvg = ! empty($cardSettings['show_barcode']) && $barcodeValue !== ''
            ? $this->barcodeGenerator->code128Svg($barcodeValue, 32, '#0f172a', false)
            : '';

        return [
            'kind' => 'staff',
            'card_title' => $cardSettings['card_title_staff'] ?? 'STAFF IDENTITY CARD',
            'name' => $staff->full_name,
            'name_hi' => ($staff->first_name_hi || $staff->last_name_hi) ? $staff->full_name_hi : null,
            'photo_url' => $this->resolvePhotoUrl($staff->photo),
            'initials' => $staff->initials,
            'id_label' => __('id_cards.print.emp_id'),
            'id_value' => $staff->employee_code,
            'secondary_id_label' => __('id_cards.print.category'),
            'secondary_id_value' => $typeShort,
            'role_label' => __('id_cards.print.designation'),
            'role_value' => $staff->designation ?: ($typeShort ?: 'Staff'),
            'department_label' => __('id_cards.print.dept'),
            'department_value' => $staff->department,
            'academic_year' => $activeYear?->name,
            'blood_group' => $staff->blood_group,
            'dob' => $staff->date_of_birth?->format('d M Y'),
            'parent_name' => null,
            'emergency_contact' => $emergencyParts !== [] ? implode(' ', $emergencyParts) : null,
            'address' => $this->formatStaffAddress($staff),
            'barcode_value' => $barcodeValue,
            'barcode_svg' => $barcodeSvg,
        ];
    }

    private function resolvePhotoUrl(?string $photo): ?string
    {
        if (! $photo) {
            return null;
        }

        if (str_starts_with($photo, 'http://') || str_starts_with($photo, 'https://') || str_starts_with($photo, '/')) {
            return $photo;
        }

        return Storage::url($photo);
    }

    private function formatStudentAddress(StudentProfile $student): ?string
    {
        $direct = implode(', ', array_filter([
            $student->address,
            $student->city,
            $student->state,
            $student->pincode,
        ]));

        if ($direct !== '') {
            return $direct;
        }

        $addr = $student->address()->first();
        if (! $addr) {
            return null;
        }

        if (! $addr->same_as_permanent && ($addr->corr_house_no || $addr->corr_street || $addr->corr_village_city)) {
            $corr = implode(', ', array_filter([
                $addr->corr_house_no,
                $addr->corr_street,
                $addr->corr_village_city,
                $addr->corr_district,
                $addr->corr_state,
                $addr->corr_pincode,
            ]));

            if ($corr !== '') {
                return $corr;
            }
        }

        $perm = implode(', ', array_filter([
            $addr->perm_house_no,
            $addr->perm_street,
            $addr->perm_village_city,
            $addr->perm_district,
            $addr->perm_state,
            $addr->perm_pincode,
        ]));

        return $perm !== '' ? $perm : null;
    }

    private function formatStaffAddress(StaffProfile $staff): ?string
    {
        $addr = $staff->address;
        if (! $addr) {
            return null;
        }

        if (! $addr->same_as_permanent && ($addr->curr_house_no || $addr->curr_street || $addr->curr_village_city)) {
            $curr = implode(', ', array_filter([
                $addr->curr_house_no,
                $addr->curr_street,
                $addr->curr_village_city,
                $addr->curr_district,
                $addr->curr_state,
                $addr->curr_pincode,
            ]));

            if ($curr !== '') {
                return $curr;
            }
        }

        $perm = implode(', ', array_filter([
            $addr->perm_house_no,
            $addr->perm_street,
            $addr->perm_village_city,
            $addr->perm_district,
            $addr->perm_state,
            $addr->perm_pincode,
        ]));

        return $perm !== '' ? $perm : null;
    }
}
