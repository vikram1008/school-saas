<?php

namespace App\Http\Controllers\Tenant;

use App\Exports\StudentImportTemplateExport;
use App\Exports\StudentsExport;
use App\Helpers\Helpers;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Imports\StudentsImport;
use App\Models\AcademicYear;
use App\Models\BookIssue;
use App\Models\Exam;
use App\Models\FeeCollection;
use App\Models\FeeCollectionItem;
use App\Models\FeeDemand;
use App\Models\LeaveApplication;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StudentAcademicHistory;
use App\Models\StudentAddress;
use App\Models\StudentAttendance;
use App\Models\StudentBankDetail;
use App\Models\StudentDocument;
use App\Models\StudentFamilyDetail;
use App\Models\StudentProfile;
use App\Models\StudentSubject;
use App\Models\TenantUser;
use App\Models\TransferCertificate;
use App\Models\TransportAllocation;
use App\Services\ActivityLogger;
use App\Services\FeeService;
use App\Services\LoginCredentialService;
use App\Services\ParentService;
use App\Services\ResultService;
use App\Services\StaffAccessScope;
use App\Support\LocaleManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class StudentController extends Controller
{
    use TenantAuthorization;

    public function index(Request $request): View|JsonResponse
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_students', 'can_manage_students');

        $scope = app(StaffAccessScope::class);
        $activeYear = AcademicYear::active();
        $hasAllClasses = $scope->hasSchoolWideStudentDirectoryAccess($user);
        $canViewContactInfo = $scope->canViewStudentContactInfo($user);

        $classes = $hasAllClasses
            ? ($activeYear ? SchoolClass::where('academic_year_id', $activeYear->id)->orderBy('order')->get() : collect())
            : $scope->accessibleClasses($user, $activeYear?->id, forDirectory: true);

        $classId = $request->filled('class_id') ? (int) $request->class_id : null;
        $sectionId = $classId
            ? $scope->resolveSectionIdForClass($classId, $request->section_id)
            : ($request->filled('section_id') ? (int) $request->section_id : null);

        if (! $hasAllClasses && $classId) {
            if (! $scope->canAccessClassSection($user, $classId, $sectionId, false, $activeYear?->id, forDirectory: true)) {
                abort(403, 'You can only view students from your assigned classes.');
            }
        }

        if ($request->ajax() || $request->has('draw')) {
            return $this->dataTableResponse($request, $user, $scope, $activeYear, $hasAllClasses, $canViewContactInfo, $classId, $sectionId);
        }

        $query = StudentProfile::with(['class', 'section', 'academicYear', 'familyDetail'])
            ->orderBy('first_name');

        if (! $hasAllClasses) {
            $scope->applyStudentScope($query, $user, $activeYear?->id, forDirectory: true);
        }

        $this->applyDirectoryFilters($query, $request, $classId, $sectionId, $canViewContactInfo);

        $students = $query->paginate(20)->withQueryString();

        return view('tenant.students.index', compact(
            'students', 'classes', 'activeYear', 'canViewContactInfo'
        ));
    }

    /**
     * Build a server-side DataTables JSON response for the students directory.
     */
    private function dataTableResponse(
        Request $request,
        TenantUser $user,
        StaffAccessScope $scope,
        ?AcademicYear $activeYear,
        bool $hasAllClasses,
        bool $canViewContactInfo,
        ?int $classId,
        ?int $sectionId
    ): JsonResponse {
        $baseQuery = StudentProfile::query();
        if (! $hasAllClasses) {
            $scope->applyStudentScope($baseQuery, $user, $activeYear?->id, forDirectory: true);
        }
        $recordsTotal = (clone $baseQuery)->count();

        $query = StudentProfile::with(['class', 'section', 'academicYear', 'familyDetail']);
        if (! $hasAllClasses) {
            $scope->applyStudentScope($query, $user, $activeYear?->id, forDirectory: true);
        }

        $this->applyDirectoryFilters($query, $request, $classId, $sectionId, $canViewContactInfo);

        $dtSearch = $request->input('search.value');
        if (is_string($dtSearch) && trim($dtSearch) !== '') {
            $this->applySearchTerm($query, trim($dtSearch), $canViewContactInfo);
        }

        $recordsFiltered = (clone $query)->count();

        $this->applyOrdering($query, $request, $canViewContactInfo);

        $start = max(0, $request->integer('start', 0));
        $requestedLength = $request->integer('length', 20);
        $length = $requestedLength === -1 ? 100 : min(max($requestedLength, 1), 100);

        $students = $query->offset($start)->limit($length)->get();

        $hasFeesModule = Helpers::hasModule('fees');
        $canCollectFees = $hasFeesModule && $user->hasPermission('can_collect_fees');
        $canViewFeeLedger = $hasFeesModule && ($user->hasPermission('can_view_fee_reports') || $canCollectFees);
        $canManageStudents = $user->hasPermission('can_manage_students');

        $data = $students->map(function (StudentProfile $student) use (
            $canCollectFees,
            $canViewFeeLedger,
            $canManageStudents,
            $canViewContactInfo
        ): array {
            $hindiFullName = ! LocaleManager::usesHindiColumns() && $student->first_name_hi
                ? trim($student->first_name_hi.' '.($student->last_name_hi ?? ''))
                : null;
            $rawMobile = $student->phone ?? $student->familyDetail?->father_mobile;
            $displayMobile = $rawMobile
                ? ($canViewContactInfo ? $rawMobile : Helpers::maskPhone($rawMobile))
                : null;

            return [
                'id' => $student->id,
                'sr_or_admission' => $student->sr_number ?? $student->admission_number,
                'admission_number' => $student->admission_number,
                'sr_number' => $student->sr_number,
                'full_name' => $student->localized_full_name,
                'hindi_name' => $hindiFullName,
                'initial' => mb_strtoupper(mb_substr($student->localized('first_name'), 0, 1)),
                'photo_url' => $student->photo ? Storage::url($student->photo) : null,
                'class_section' => $student->class_section,
                'father_name' => $student->familyDetail?->localized('father_name'),
                'father_name_hi' => LocaleManager::usesHindiColumns() ? null : $student->familyDetail?->father_name_hi,
                'mobile' => $displayMobile,
                'status' => $student->status,
                'status_label' => ucfirst((string) $student->status),
                'show_url' => route('tenant.students.show', $student, false),
                'collect_fee_url' => $canCollectFees
                    ? route('tenant.fees.collections.create', ['student_id' => $student->id], false)
                    : null,
                'fee_ledger_url' => $canViewFeeLedger
                    ? route('tenant.fees.collections.ledger', ['student_id' => $student->id], false)
                    : null,
                'edit_url' => $canManageStudents
                    ? route('tenant.students.edit', $student, false)
                    : null,
                'destroy_url' => $canManageStudents
                    ? route('tenant.students.destroy', $student, false)
                    : null,
            ];
        })->values();

        return response()->json([
            'draw' => $request->integer('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    /**
     * Apply directory filter card constraints to the student query.
     */
    private function applyDirectoryFilters(
        Builder $query,
        Request $request,
        ?int $classId,
        ?int $sectionId,
        bool $canViewContactInfo = true
    ): void {
        if ($classId) {
            $query->where('class_id', $classId);
        }

        if ($sectionId) {
            $query->where('section_id', $sectionId);
        }

        if ($request->filled('status') && is_string($request->input('status'))) {
            $query->where('status', $request->input('status'));
        }

        $filterSearch = $request->input('filter_search');
        if (! is_string($filterSearch) || trim($filterSearch) === '') {
            $rawSearch = $request->input('search');
            $filterSearch = is_string($rawSearch) ? $rawSearch : null;
        }

        if (is_string($filterSearch) && trim($filterSearch) !== '') {
            $this->applySearchTerm($query, trim($filterSearch), $canViewContactInfo);
        }
    }

    /**
     * Filter students by name, admission/SR numbers, father details, or phone (when authorized).
     */
    private function applySearchTerm(Builder $query, string $term, bool $canViewContactInfo = true): void
    {
        $like = '%'.$term.'%';
        $tokens = preg_split('/\s+/', $term, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $query->where(function (Builder $q) use ($like, $tokens, $canViewContactInfo): void {
            $q->where('first_name', 'like', $like)
                ->orWhere('last_name', 'like', $like)
                ->orWhere('first_name_hi', 'like', $like)
                ->orWhere('last_name_hi', 'like', $like)
                ->orWhere('admission_number', 'like', $like)
                ->orWhere('sr_number', 'like', $like)
                ->orWhereHas('user', function (Builder $userQuery) use ($like): void {
                    $userQuery->where('login_id', 'like', $like);
                })
                ->when($canViewContactInfo, fn (Builder $phoneQ) => $phoneQ->orWhere('phone', 'like', $like))
                ->orWhereHas('familyDetail', function (Builder $familyQuery) use ($like, $canViewContactInfo): void {
                    $familyQuery->where('father_name', 'like', $like)
                        ->orWhere('father_name_hi', 'like', $like)
                        ->when($canViewContactInfo, fn (Builder $fmQ) => $fmQ->orWhere('father_mobile', 'like', $like));
                });

            if (count($tokens) > 1) {
                $q->orWhere(function (Builder $nameQuery) use ($tokens): void {
                    foreach ($tokens as $token) {
                        $tokenLike = '%'.$token.'%';
                        $nameQuery->where(function (Builder $partQuery) use ($tokenLike): void {
                            $partQuery->where('first_name', 'like', $tokenLike)
                                ->orWhere('last_name', 'like', $tokenLike)
                                ->orWhere('first_name_hi', 'like', $tokenLike)
                                ->orWhere('last_name_hi', 'like', $tokenLike);
                        });
                    }
                });
            }
        });
    }

    /**
     * Apply DataTables column sorting, defaulting to student name ascending.
     */
    private function applyOrdering(Builder $query, Request $request, bool $canViewContactInfo = true): void
    {
        $orderColIndex = $request->input('order.0.column');
        $orderDir = strtolower((string) $request->input('order.0.dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        if ($orderColIndex === null) {
            $query->orderBy('student_profiles.first_name')->orderBy('student_profiles.last_name');

            return;
        }

        match ((int) $orderColIndex) {
            1 => $query->orderByRaw('COALESCE(student_profiles.sr_number, student_profiles.admission_number) '.$orderDir),
            2 => $query->orderBy('student_profiles.first_name', $orderDir)
                ->orderBy('student_profiles.last_name', $orderDir),
            3 => $query->orderBy(
                SchoolClass::select('order')
                    ->whereColumn('classes.id', 'student_profiles.class_id')
                    ->limit(1),
                $orderDir
            )->orderBy(
                Section::select('name')
                    ->whereColumn('sections.id', 'student_profiles.section_id')
                    ->limit(1),
                $orderDir
            ),
            4 => $query->orderBy(
                StudentFamilyDetail::select('father_name')
                    ->whereColumn('student_family_details.student_profile_id', 'student_profiles.id')
                    ->limit(1),
                $orderDir
            ),
            5 => $canViewContactInfo
                ? $query->orderBy('student_profiles.phone', $orderDir)
                : $query->orderBy('student_profiles.first_name', 'asc')
                    ->orderBy('student_profiles.last_name', 'asc'),
            6 => $query->orderBy('student_profiles.status', $orderDir),
            default => $query->orderBy('student_profiles.first_name', 'asc')
                ->orderBy('student_profiles.last_name', 'asc'),
        };

        $query->orderBy('student_profiles.id', $orderDir);
    }

    public function create()
    {
        $this->tenantUser()->authorizePermission('can_manage_students');

        $activeYear = AcademicYear::active();
        $classes = $activeYear
            ? SchoolClass::where('academic_year_id', $activeYear->id)
                ->orderBy('order')->get()
            : collect();

        return view('tenant.students.create', compact('activeYear', 'classes'));
    }

    public function store(Request $request)
    {
        $this->tenantUser()->authorizePermission('can_manage_students');

        $request->validate([
            // Office Use
            'admission_number' => ['required', 'string', Rule::unique(StudentProfile::class, 'admission_number')],
            'sr_number' => ['nullable', 'string', Rule::unique(StudentProfile::class, 'sr_number')],
            'admission_date' => ['nullable', 'date'],
            'class_id' => ['nullable', Rule::exists(SchoolClass::class, 'id')],
            'section_id' => ['nullable', Rule::exists(Section::class, 'id')],

            // Personal
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'gender' => ['required', 'in:male,female,other'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'aadhaar_number' => ['nullable', 'digits:12'],
            'email' => ['nullable', 'email', 'max:255'],
            'photo' => ['nullable', 'image', 'max:2048'],

            // Family
            'father_name' => ['nullable', 'string', 'max:100'],
            'mother_name' => ['nullable', 'string', 'max:100'],

            // Bank
            'ifsc_code' => ['nullable', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'],
        ]);

        DB::beginTransaction();

        try {
            $admissionYear = now()->year;
            $credentialService = app(LoginCredentialService::class);
            $defaultPassword = $credentialService->defaultStudentPasswordFromDetails(
                firstName: $request->first_name,
                dateOfBirth: $request->date_of_birth,
                admissionYear: $admissionYear,
                admissionNumber: $request->admission_number,
            );

            // Create login user account with unique generated Login ID
            $user = $credentialService->createUserWithUniqueLoginId(
                role: 'student',
                name: $request->first_name.' '.$request->last_name,
                firstName: $request->first_name,
                lastName: $request->last_name,
                plainPassword: $defaultPassword,
                year: $admissionYear,
            );

            // Handle photo upload
            $photoPath = null;
            if ($request->hasFile('photo')) {
                $photoPath = $request->file('photo')->store(
                    'students/photos',
                    'public'
                );
            }

            // Create student profile
            $student = StudentProfile::create([
                'user_id' => $user->id,
                'admission_number' => $request->admission_number,
                'sr_number' => $request->sr_number,
                'admission_date' => $request->admission_date,
                'first_name' => $request->first_name,
                'first_name_hi' => $request->first_name_hi,
                'last_name' => $request->last_name,
                'last_name_hi' => $request->last_name_hi,
                'gender' => $request->gender,
                'date_of_birth' => $request->date_of_birth,
                'dob_in_words' => $request->dob_in_words,
                'dob_in_words_hi' => $request->dob_in_words_hi,
                'aadhaar_number' => $request->aadhaar_number,
                'jan_aadhaar_number' => $request->jan_aadhaar_number,
                'category' => $request->category,
                'minority_status' => $request->boolean('minority_status'),
                'bpl_status' => $request->boolean('bpl_status'),
                'cwsn_type' => $request->cwsn_type,
                'blood_group' => $request->blood_group,
                'identification_mark' => $request->identification_mark,
                'identification_mark_hi' => $request->identification_mark_hi,
                'photo' => $photoPath,
                'phone' => $request->phone,
                'whatsapp' => $request->whatsapp,
                'email' => $request->email,
                'academic_year_id' => $request->academic_year_id,
                'class_id' => $request->class_id,
                'section_id' => $request->section_id,
                'admission_year' => $admissionYear,
                'status' => 'active',
            ]);

            // Family Details
            StudentFamilyDetail::create([
                'student_profile_id' => $student->id,
                'father_name' => $request->father_name,
                'father_name_hi' => $request->father_name_hi,
                'father_occupation' => $request->father_occupation,
                'father_occupation_hi' => $request->father_occupation_hi,
                'father_annual_income' => $request->father_annual_income,
                'father_mobile' => $request->father_mobile,
                'father_aadhaar' => $request->father_aadhaar,
                'mother_name' => $request->mother_name,
                'mother_name_hi' => $request->mother_name_hi,
                'mother_occupation' => $request->mother_occupation,
                'mother_occupation_hi' => $request->mother_occupation_hi,
                'mother_annual_income' => $request->mother_annual_income,
                'mother_mobile' => $request->mother_mobile,
                'mother_aadhaar' => $request->mother_aadhaar,
                'guardian_name' => $request->guardian_name,
                'guardian_name_hi' => $request->guardian_name_hi,
                'guardian_relationship' => $request->guardian_relationship,
                'guardian_relationship_hi' => $request->guardian_relationship_hi,
                'guardian_mobile' => $request->guardian_mobile,
                'guardian_occupation' => $request->guardian_occupation,
                'guardian_occupation_hi' => $request->guardian_occupation_hi,
                'guardian_annual_income' => $request->guardian_annual_income,
            ]);

            // Address
            StudentAddress::create([
                'student_profile_id' => $student->id,
                'perm_house_no' => $request->perm_house_no,
                'perm_house_no_hi' => $request->perm_house_no_hi,
                'perm_street' => $request->perm_street,
                'perm_street_hi' => $request->perm_street_hi,
                'perm_village_city' => $request->perm_village_city,
                'perm_village_city_hi' => $request->perm_village_city_hi,
                'perm_tehsil' => $request->perm_tehsil,
                'perm_tehsil_hi' => $request->perm_tehsil_hi,
                'perm_district' => $request->perm_district,
                'perm_district_hi' => $request->perm_district_hi,
                'perm_state' => $request->perm_state,
                'perm_state_hi' => $request->perm_state_hi,
                'perm_pincode' => $request->perm_pincode,
                'same_as_permanent' => $request->boolean('same_as_permanent'),
                'corr_house_no' => $request->corr_house_no,
                'corr_street' => $request->corr_street,
                'corr_village_city' => $request->corr_village_city,
                'corr_tehsil' => $request->corr_tehsil,
                'corr_district' => $request->corr_district,
                'corr_state' => $request->corr_state,
                'corr_pincode' => $request->corr_pincode,
            ]);

            // Academic History
            StudentAcademicHistory::create([
                'student_profile_id' => $student->id,
                'previous_school_name' => $request->previous_school_name,
                'previous_school_type' => $request->previous_school_type,
                'last_class_attended' => $request->last_class_attended,
                'last_result' => $request->last_result,
                'percentage_grade' => $request->percentage_grade,
                'tc_number' => $request->tc_number,
                'tc_issue_date' => $request->tc_issue_date,
                'medium_of_instruction' => $request->medium_of_instruction,
                'medium_other' => $request->medium_other,
            ]);

            // Bank Details
            StudentBankDetail::create([
                'student_profile_id' => $student->id,
                'bank_name' => $request->bank_name,
                'bank_branch' => $request->bank_branch,
                'account_number' => $request->account_number,
                'ifsc_code' => $request->ifsc_code,
                'account_holder' => $request->account_holder ?? 'parent',
                'account_holder_name' => $request->account_holder_name,
            ]);

            // Subjects
            StudentSubject::create([
                'student_profile_id' => $student->id,
                'stream' => $request->stream ?? 'na',
                'subject_1' => $request->subject_1,
                'subject_1_hi' => $request->subject_1_hi,
                'subject_2' => $request->subject_2,
                'subject_2_hi' => $request->subject_2_hi,
                'subject_3' => $request->subject_3,
                'subject_3_hi' => $request->subject_3_hi,
                'subject_4' => $request->subject_4,
                'subject_4_hi' => $request->subject_4_hi,
                'subject_5' => $request->subject_5,
                'subject_5_hi' => $request->subject_5_hi,
                'additional_subject' => $request->additional_subject,
                'additional_subject_hi' => $request->additional_subject_hi,
            ]);

            // Documents
            if ($request->hasFile('documents')) {
                foreach ($request->file('documents') as $type => $file) {
                    if ($file) {
                        $path = $file->store('students/documents', 'public');
                        StudentDocument::create([
                            'student_profile_id' => $student->id,
                            'document_type' => $type,
                            'file_path' => $path,
                            'original_name' => $file->getClientOriginalName(),
                        ]);
                    }
                }
            }

            // Auto-create parent account
            try {
                app(ParentService::class)->createFromStudent($student);
            } catch (\Exception $e) {
                // Don't fail student creation if parent creation fails
                \Log::warning('Parent auto-creation failed: '.$e->getMessage());
            }

            DB::commit();

            return redirect()
                ->route('tenant.students.show', $student)
                ->with('success', "Student \"{$student->full_name}\" admitted! Login URL: ".route('tenant.login', ['portal' => TenantUser::PORTAL_STUDENT])." | Login ID: {$user->login_id} | Default Password: {$defaultPassword}");

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->withErrors([
                'error' => 'Failed to save student. Please check your input and try again.',
            ]);
        }
    }

    public function show(StudentProfile $student)
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_students', 'can_manage_students');

        $scope = app(StaffAccessScope::class);
        if (! $scope->canAccessStudent($user, $student, forDirectory: true)) {
            abort(403, 'You can only view students from your assigned classes.');
        }

        $student->load([
            'class', 'section', 'academicYear',
            'familyDetail', 'address', 'academicHistory',
            'bankDetail', 'subjects', 'documents',
            'user', 'parents.user',
        ]);

        $activeYear = AcademicYear::active();

        $feeBalance = FeeDemand::where('student_profile_id', $student->id)
            ->whereIn('status', ['pending', 'partial', 'overdue'])
            ->sum('balance');

        $attendanceCount = StudentAttendance::where('student_profile_id', $student->id)
            ->where('attendance_type', 'class_wise')
            ->count();

        $isClassTeacherForStudent = $scope->hasSchoolWideAcademicAccess($user)
            || $scope->canAccessStudent($user, $student, forDirectory: false, classTeacherOnly: true);

        $canCollectFees = Helpers::hasModule('fees') && $user->hasPermission('can_collect_fees');
        $canViewFees = Helpers::hasModule('fees') && ($user->hasPermission('can_view_fee_reports') || $canCollectFees);
        $canViewBankDetails = $user->hasAnyPermission('can_manage_students', 'can_collect_fees', 'can_view_fee_reports');
        $canMarkAttendance = Helpers::hasModule('student_attendance')
            && $user->hasPermission('can_mark_student_attendance')
            && ($scope->hasSchoolWideAcademicAccess($user)
                || ($student->class_id && $scope->canMarkStudentAttendance(
                    $user,
                    (int) $student->class_id,
                    $student->section_id ? (int) $student->section_id : null,
                    'class_wise',
                    null,
                    $activeYear?->id ?? $student->academic_year_id
                )));
        $canViewAttendanceReports = Helpers::hasModule('student_attendance')
            && $user->hasPermission('can_view_attendance_reports')
            && $isClassTeacherForStudent;
        $canViewAttendance = $canViewAttendanceReports || $canMarkAttendance;
        $canViewResults = Helpers::hasModule('exams_results')
            && $user->hasPermission('can_view_report_cards')
            && $isClassTeacherForStudent;
        $canViewTimetable = Helpers::hasModule('timetable') && ($user->hasPermission('can_view_timetable') || $user->hasPermission('can_manage_timetable'));
        $canManageLibrary = Helpers::hasModule('library') && $user->hasPermission('can_manage_library');
        $canManageTc = Helpers::hasModule('transfer_certificates') && $user->hasPermission('can_manage_transfer_certificates');
        $canViewParents = $user->hasPermission('can_view_parents') || $user->hasPermission('can_manage_parents');
        $canViewContactInfo = $scope->canViewStudentContactInfo($user);
        $canViewLeaves = Helpers::hasModule('leave')
            && ($user->isSchoolAdmin() || ($user->hasPermission('can_approve_student_leave') && $isClassTeacherForStudent));

        $feeSummary = null;
        $pendingDemands = collect();
        $recentFeeCollections = collect();
        if ($canViewFees) {
            $yearId = $activeYear?->id ?? $student->academic_year_id;
            if ($yearId) {
                $feeSummary = app(FeeService::class)->getStudentFeeSummary($student, $yearId);
            } else {
                $allDemands = FeeDemand::with('feeHead')
                    ->where('student_profile_id', $student->id)
                    ->get();
                $directPaid = FeeCollectionItem::directPaidForStudent($student->id);
                $feeSummary = [
                    'total_due' => (float) $allDemands->sum('amount_due') + $directPaid,
                    'total_paid' => (float) $allDemands->sum('amount_paid') + $directPaid,
                    'total_balance' => (float) $allDemands->sum('balance'),
                    'demands' => $allDemands,
                ];
            }

            $pendingDemands = $feeSummary['demands']
                ->whereIn('status', ['pending', 'partial', 'overdue'])
                ->sortBy('due_date')
                ->take(8)
                ->values();

            $recentFeeCollections = FeeCollection::with(['items.demand.feeHead', 'items.feeHead'])
                ->where('student_profile_id', $student->id)
                ->latest('collection_date')
                ->latest('id')
                ->take(8)
                ->get();
        }

        $attendanceStats = null;
        $recentAttendance = collect();
        if ($canViewAttendance) {
            $attendanceRecords = StudentAttendance::where('student_profile_id', $student->id)
                ->where('attendance_type', 'class_wise')
                ->orderByDesc('date')
                ->get();

            $totalRecords = $attendanceRecords->count();
            $presentCount = $attendanceRecords->whereIn('status', ['present', 'late', 'half_day'])->count();

            $attendanceStats = [
                'total' => $totalRecords,
                'present' => $attendanceRecords->where('status', 'present')->count(),
                'absent' => $attendanceRecords->where('status', 'absent')->count(),
                'late' => $attendanceRecords->where('status', 'late')->count(),
                'half_day' => $attendanceRecords->where('status', 'half_day')->count(),
                'leave' => $attendanceRecords->where('status', 'leave')->count(),
                'percentage' => $totalRecords > 0 ? round(($presentCount / $totalRecords) * 100, 1) : 0,
            ];

            $recentAttendance = $attendanceRecords->take(10);
        }

        $examResults = collect();
        if ($canViewResults && $student->class_id) {
            $resultService = app(ResultService::class);
            $examsQuery = Exam::query()->orderByDesc('start_date')->orderByDesc('id');
            $yearId = $activeYear?->id ?? $student->academic_year_id;
            if ($yearId) {
                $examsQuery->where('academic_year_id', $yearId);
            }

            foreach ($examsQuery->take(6)->get() as $exam) {
                $result = $resultService->getStudentResult($student, $exam);
                if (count($result['subjects']) > 0) {
                    $examResults->push([
                        'exam' => $exam,
                        'result' => $result,
                    ]);
                }
            }
        }

        $studentTcs = $canManageTc
            ? TransferCertificate::where('student_profile_id', $student->id)
                ->latest('issue_date')
                ->get()
            : collect();

        $libraryIssues = $canManageLibrary
            ? BookIssue::with('book')
                ->whereHas('member', fn ($q) => $q->where('member_type', 'student')->where('profile_id', $student->id))
                ->latest('issue_date')
                ->take(5)
                ->get()
            : collect();

        $studentLeaves = $canViewLeaves
            ? LeaveApplication::with('leaveType')
                ->where('applicant_type', 'student')
                ->where('applicant_id', $student->id)
                ->latest('from_date')
                ->take(5)
                ->get()
            : collect();

        $hasTransportModule = Helpers::hasModule('transport');
        $canViewTransport = $hasTransportModule && $user->hasAnyPermission('can_view_transport', 'can_manage_transport');
        $canManageTransport = $hasTransportModule && $user->hasPermission('can_manage_transport');
        $transportAllocation = $hasTransportModule
            ? TransportAllocation::with(['route.vehicle', 'route.driver', 'route.attendant', 'pickupStop', 'dropStop', 'academicYear'])
                ->where('passenger_type', TransportAllocation::PASSENGER_STUDENT)
                ->where('student_profile_id', $student->id)
                ->where('status', TransportAllocation::STATUS_ACTIVE)
                ->when($activeYear, fn ($q) => $q->where(fn ($sub) => $sub->where('academic_year_id', $activeYear->id)->orWhereNull('academic_year_id')))
                ->orderByDesc('effective_from')
                ->orderByDesc('id')
                ->first()
            : null;

        $defaultStudentPassword = app(LoginCredentialService::class)->defaultStudentPassword($student);

        return view('tenant.students.show', compact(
            'student',
            'activeYear',
            'defaultStudentPassword',
            'feeBalance',
            'attendanceCount',
            'canCollectFees',
            'canViewFees',
            'canViewBankDetails',
            'canMarkAttendance',
            'canViewAttendanceReports',
            'canViewAttendance',
            'canViewResults',
            'canViewTimetable',
            'canManageLibrary',
            'canManageTc',
            'canViewParents',
            'canViewContactInfo',
            'canViewLeaves',
            'feeSummary',
            'pendingDemands',
            'recentFeeCollections',
            'attendanceStats',
            'recentAttendance',
            'examResults',
            'studentTcs',
            'libraryIssues',
            'studentLeaves',
            'hasTransportModule',
            'canViewTransport',
            'canManageTransport',
            'transportAllocation'
        ));
    }

    public function edit(StudentProfile $student)
    {
        $this->tenantUser()->authorizePermission('can_manage_students');

        $student->load([
            'familyDetail', 'address', 'academicHistory',
            'bankDetail', 'subjects', 'documents',
        ]);

        $activeYear = AcademicYear::active();
        $classes = $activeYear
            ? SchoolClass::where('academic_year_id', $activeYear->id)
                ->orderBy('order')->get()
            : collect();

        $sections = $student->class_id
            ? Section::where('class_id', $student->class_id)->orderBy('order')->get()
            : collect();

        return view('tenant.students.edit', compact(
            'student', 'activeYear', 'classes', 'sections'
        ));
    }

    public function update(Request $request, StudentProfile $student)
    {
        $this->tenantUser()->authorizePermission('can_manage_students');

        $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'gender' => ['required', 'in:male,female,other'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'aadhaar_number' => ['nullable', 'digits:12'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'ifsc_code' => ['nullable', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'],
        ]);

        DB::beginTransaction();

        try {
            // Handle photo upload
            if ($request->hasFile('photo')) {
                if ($student->photo) {
                    Storage::disk('public')->delete($student->photo);
                }
                $photoPath = $request->file('photo')->store('students/photos', 'public');
                $student->photo = $photoPath;
            }

            $student->update($request->only([
                'admission_number', 'sr_number', 'admission_date',
                'first_name', 'first_name_hi', 'last_name', 'last_name_hi',
                'gender', 'date_of_birth', 'dob_in_words', 'dob_in_words_hi',
                'aadhaar_number', 'jan_aadhaar_number',
                'category', 'minority_status', 'bpl_status', 'cwsn_type',
                'blood_group', 'identification_mark', 'identification_mark_hi',
                'phone', 'whatsapp', 'email',
                'academic_year_id', 'class_id', 'section_id',
            ]));

            // Update related records
            $student->familyDetail()->updateOrCreate(
                ['student_profile_id' => $student->id],
                $request->only([
                    'father_name', 'father_name_hi', 'father_occupation',
                    'father_occupation_hi', 'father_annual_income',
                    'father_mobile', 'father_aadhaar',
                    'mother_name', 'mother_name_hi', 'mother_occupation',
                    'mother_occupation_hi', 'mother_annual_income',
                    'mother_mobile', 'mother_aadhaar',
                    'guardian_name', 'guardian_name_hi',
                    'guardian_relationship', 'guardian_relationship_hi',
                    'guardian_mobile', 'guardian_occupation',
                    'guardian_occupation_hi', 'guardian_annual_income',
                ])
            );

            $student->address()->updateOrCreate(
                ['student_profile_id' => $student->id],
                $request->only([
                    'perm_house_no', 'perm_house_no_hi',
                    'perm_street', 'perm_street_hi',
                    'perm_village_city', 'perm_village_city_hi',
                    'perm_tehsil', 'perm_tehsil_hi',
                    'perm_district', 'perm_district_hi',
                    'perm_state', 'perm_state_hi', 'perm_pincode',
                    'same_as_permanent',
                    'corr_house_no', 'corr_street', 'corr_village_city',
                    'corr_tehsil', 'corr_district', 'corr_state', 'corr_pincode',
                ])
            );

            $student->academicHistory()->updateOrCreate(
                ['student_profile_id' => $student->id],
                $request->only([
                    'previous_school_name', 'previous_school_type',
                    'last_class_attended', 'last_result',
                    'percentage_grade', 'tc_number', 'tc_issue_date',
                    'medium_of_instruction', 'medium_other',
                ])
            );

            $student->bankDetail()->updateOrCreate(
                ['student_profile_id' => $student->id],
                $request->only([
                    'bank_name', 'bank_branch', 'account_number',
                    'ifsc_code', 'account_holder', 'account_holder_name',
                ])
            );

            $student->subjects()->updateOrCreate(
                ['student_profile_id' => $student->id],
                $request->only([
                    'stream',
                    'subject_1', 'subject_1_hi',
                    'subject_2', 'subject_2_hi',
                    'subject_3', 'subject_3_hi',
                    'subject_4', 'subject_4_hi',
                    'subject_5', 'subject_5_hi',
                    'additional_subject', 'additional_subject_hi',
                ])
            );

            // Handle new document uploads
            if ($request->hasFile('documents')) {
                foreach ($request->file('documents') as $type => $file) {
                    if ($file) {
                        $path = $file->store('students/documents', 'public');
                        StudentDocument::updateOrCreate(
                            [
                                'student_profile_id' => $student->id,
                                'document_type' => $type,
                            ],
                            [
                                'file_path' => $path,
                                'original_name' => $file->getClientOriginalName(),
                            ]
                        );
                    }
                }
            }

            // Update user name
            $student->user->update([
                'name' => $request->first_name.' '.$request->last_name,
            ]);

            DB::commit();

            return redirect()
                ->route('tenant.students.show', $student)
                ->with('success', 'Student details updated successfully.');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->withErrors([
                'error' => 'Failed to update student. Please check your input and try again.',
            ]);
        }
    }

    public function destroy(StudentProfile $student)
    {
        $this->tenantUser()->authorizePermission('can_manage_students');

        $student->user()->update(['is_active' => false]);
        $student->update(['status' => 'inactive']);

        return redirect()
            ->route('tenant.students.index')
            ->with('success', 'Student deactivated successfully.');
    }

    public function resetPassword(Request $request, StudentProfile $student)
    {
        $this->tenantUser()->authorizePermission('can_manage_students');

        $request->validate([
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $credentialService = app(LoginCredentialService::class);
        $newPassword = $request->filled('password')
            ? $request->password
            : $credentialService->defaultStudentPassword($student);

        if (! $student->user) {
            $user = $credentialService->createUserWithUniqueLoginId(
                role: 'student',
                name: $student->full_name,
                firstName: $student->first_name,
                lastName: $student->last_name,
                plainPassword: $newPassword,
                year: $student->admission_year ? (int) $student->admission_year : null,
            );
            $student->update(['user_id' => $user->id]);

            return redirect()
                ->route('tenant.students.show', $student)
                ->with('success', 'Student login account created with Login ID "'.$user->login_id.'" and password "'.$newPassword.'".');
        }

        $userUpdates = ['password' => Hash::make($newPassword)];
        if (! $student->user->login_id) {
            $userUpdates['login_id'] = $credentialService->generateStudentLoginId(
                $student->first_name,
                $student->last_name,
                $student->admission_year ? (int) $student->admission_year : null
            );
        }
        $student->user->update($userUpdates);

        return redirect()
            ->route('tenant.students.show', $student)
            ->with('success', 'Password reset to "'.$newPassword.'" successfully.');
    }

    // Ajax — get sections for a class
    public function getSections(SchoolClass $class)
    {
        $user = $this->tenantUser();
        $scope = app(StaffAccessScope::class);

        if (! $scope->hasSchoolWideStudentDirectoryAccess($user) && ! $scope->hasSchoolWideAcademicAccess($user)) {
            $sections = $scope->accessibleSections($user, $class->id, forDirectory: true);
        } else {
            $sections = Section::where('class_id', $class->id)
                ->orderBy('order')
                ->get(['id', 'name']);
        }

        return response()->json($sections->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values());
    }

    public function updateStatus(Request $request, StudentProfile $student)
    {
        $this->tenantUser()->authorizePermission('can_manage_students');

        $request->validate([
            'status' => ['required', 'in:active,inactive,graduated,transferred,dropped'],
        ]);

        $student->update(['status' => $request->status]);

        // Sync user is_active
        $student->user->update([
            'is_active' => $request->status === 'active',
        ]);

        return redirect()
            ->route('tenant.students.show', $student)
            ->with('success', 'Student status updated to "'.ucfirst($request->status).'".');
    }

    public function verifyDocument(StudentDocument $document)
    {
        $this->tenantUser()->authorizePermission('can_manage_students');

        $document->update(['is_verified' => ! $document->is_verified]);

        return redirect()
            ->back()
            ->with('success', $document->is_verified
                ? 'Document verified successfully.'
                : 'Document verification removed.');
    }

    // ─── Export ──────────────────────────────────────────────────────────────

    public function export(Request $request)
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_students', 'can_manage_students');

        $scope = app(StaffAccessScope::class);
        $allowedFullClassIds = null;
        $allowedSectionIds = null;
        $canViewContactInfo = $scope->canViewStudentContactInfo($user);
        $canManageStudents = $user->isSchoolAdmin() || $user->hasPermission('can_manage_students');

        if (! $scope->hasSchoolWideStudentDirectoryAccess($user)) {
            if ($request->filled('class_id')) {
                $requestedSection = $request->filled('section_id') ? (int) $request->section_id : null;
                if (! $scope->canAccessClassSection($user, (int) $request->class_id, $requestedSection, forDirectory: true)) {
                    abort(403, 'You can only export students from your assigned classes.');
                }
            }
            $directoryScope = $scope->studentDirectoryScope($user);
            $allowedFullClassIds = $directoryScope['full_class_ids'];
            $allowedSectionIds = $directoryScope['section_ids'];
        }

        $format = $request->input('format', 'xlsx');

        $export = new StudentsExport(
            classId: $request->input('class_id'),
            sectionId: $request->input('section_id'),
            status: $request->input('status'),
            search: $request->input('search'),
            allowedFullClassIds: $allowedFullClassIds,
            allowedSectionIds: $allowedSectionIds,
            maskContactInfo: ! $canViewContactInfo,
            maskAadhaar: ! $canManageStudents,
        );

        ActivityLogger::log(
            action: 'student.exported',
            description: "Exported student list ({$format})",
            properties: [
                'format' => $format,
                'class_id' => $request->input('class_id'),
                'section_id' => $request->input('section_id'),
                'masked_contacts' => ! $canViewContactInfo,
            ]
        );

        $filename = 'students-'.now()->format('Y-m-d');

        return match ($format) {
            'csv' => Excel::download($export, $filename.'.csv', \Maatwebsite\Excel\Excel::CSV),
            'xlsx' => Excel::download($export, $filename.'.xlsx', \Maatwebsite\Excel\Excel::XLSX),
            default => Excel::download($export, $filename.'.xlsx', \Maatwebsite\Excel\Excel::XLSX),
        };
    }

    // ─── Download Sample Template ─────────────────────────────────────────────

    public function importTemplate()
    {
        $this->tenantUser()->authorizePermission('can_manage_students');

        return Excel::download(new StudentImportTemplateExport, 'students-import-template.xlsx');
    }

    // ─── Import ───────────────────────────────────────────────────────────────

    public function import(Request $request)
    {
        $this->tenantUser()->authorizePermission('can_manage_students');

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ]);

        $import = new StudentsImport;

        Excel::import($import, $request->file('file'));

        $importedCount = count($import->imported);
        $skippedCount = count($import->skipped);
        $errorCount = count($import->errors);

        $message = "Import complete: {$importedCount} imported";
        if ($skippedCount) {
            $message .= ", {$skippedCount} skipped (already exist)";
        }
        if ($errorCount) {
            $message .= ", {$errorCount} errors";
        }

        $sessionData = [
            'success' => $message,
            'import_imported' => $import->imported,
            'import_skipped' => $import->skipped,
            'import_errors' => $import->errors,
        ];

        return redirect()
            ->route('tenant.students.index')
            ->with($sessionData);
    }
}
