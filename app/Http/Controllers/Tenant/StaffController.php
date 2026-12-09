<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\AcademicYear;
use App\Models\ClassSubject;
use App\Models\LeaveApplication;
use App\Models\LibraryMember;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffAddress;
use App\Models\StaffAttendance;
use App\Models\StaffDocument;
use App\Models\StaffPermission;
use App\Models\StaffProfile;
use App\Models\StaffSubjectAssignment;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\TimetableEntry;
use App\Models\TimetableSlot;
use App\Services\ParentService;
use App\Support\ModuleRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    use TenantAuthorization;

    public function index(Request $request)
    {
        $this->tenantUser()->authorizePermission('can_view_staff');

        $query = StaffProfile::with(['user'])
            ->orderBy('first_name');

        if ($request->filled('staff_type')) {
            $query->where('staff_type', $request->staff_type);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%")
                    ->orWhere('designation', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $staff = $query->paginate(20)->withQueryString();

        return view('tenant.staff.index', compact('staff'));
    }

    public function create()
    {
        $this->requireAdmin();

        $activeYear = AcademicYear::active();
        $classes = $activeYear
            ? SchoolClass::where('academic_year_id', $activeYear->id)
                ->orderBy('order')->get()
            : collect();

        return view('tenant.staff.create', compact('activeYear', 'classes'));
    }

    public function store(Request $request)
    {
        $this->requireAdmin();

        $request->validate([
            'employee_code' => ['required', 'string', 'unique:tenant.staff_profiles,employee_code'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'gender' => ['required', 'in:male,female,other'],
            'staff_type' => ['required', 'in:teaching,non_teaching,administrative'],
            'joining_date' => ['nullable', 'date'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'aadhaar_number' => ['nullable', 'digits:12'],
            'pan_number' => ['nullable', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique(TenantUser::class, 'email')],
            'salary' => ['nullable', 'numeric', 'min:0'],
        ], [
            'email.unique' => 'This email is already in use by another account.',
        ]);

        DB::beginTransaction();

        try {
            // Create login account
            $tenantSlug = (string) (tenant('id') ?? 'school');
            $baseSlug = Str::slug($request->first_name.$request->last_name) ?: 'staff';
            $email = $request->filled('email')
                ? trim((string) $request->email)
                : $baseSlug.'@'.$tenantSlug.'.staff';

            if (! $request->filled('email') && TenantUser::where('email', $email)->exists()) {
                $empSlug = Str::slug((string) $request->employee_code) ?: Str::random(4);
                $email = $baseSlug.'-'.$empSlug.'@'.$tenantSlug.'.staff';
            }

            $user = TenantUser::create([
                'name' => $request->first_name.' '.$request->last_name,
                'email' => $email,
                'password' => Hash::make($request->employee_code),
                'role' => $this->mapRole($request->staff_type, $request->designation),
                'is_active' => true,
            ]);

            // Handle photo
            $photoPath = null;
            if ($request->hasFile('photo')) {
                $photoPath = $request->file('photo')
                    ->store('staff/photos', 'public');
            }

            // Create staff profile
            $staff = StaffProfile::create([
                'user_id' => $user->id,
                'staff_type' => $request->staff_type,
                'employee_code' => $request->employee_code,
                'first_name' => $request->first_name,
                'first_name_hi' => $request->first_name_hi,
                'last_name' => $request->last_name,
                'last_name_hi' => $request->last_name_hi,
                'date_of_birth' => $request->date_of_birth,
                'gender' => $request->gender,
                'blood_group' => $request->blood_group,
                'photo' => $photoPath,
                'phone' => $request->phone,
                'whatsapp' => $request->whatsapp,
                'email' => $request->email,
                'aadhaar_number' => $request->aadhaar_number,
                'pan_number' => $request->pan_number,
                'id_proof_type' => $request->id_proof_type,
                'id_proof_number' => $request->id_proof_number,
                'designation' => $request->designation,
                'designation_hi' => $request->designation_hi,
                'department' => $request->department,
                'department_hi' => $request->department_hi,
                'qualification' => $request->qualification,
                'qualification_hi' => $request->qualification_hi,
                'experience_years' => $request->experience_years ?? 0,
                'joining_date' => $request->joining_date,
                'employment_type' => $request->employment_type ?? 'full_time',
                'status' => 'active',
                'salary' => $request->salary,
                'emergency_contact_name' => $request->emergency_contact_name,
                'emergency_contact_phone' => $request->emergency_contact_phone,
            ]);

            // Address
            StaffAddress::create([
                'staff_profile_id' => $staff->id,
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
                'curr_house_no' => $request->curr_house_no,
                'curr_street' => $request->curr_street,
                'curr_village_city' => $request->curr_village_city,
                'curr_tehsil' => $request->curr_tehsil,
                'curr_district' => $request->curr_district,
                'curr_state' => $request->curr_state,
                'curr_pincode' => $request->curr_pincode,
            ]);

            // Subject assignments (teaching staff only)
            if ($request->staff_type === 'teaching' && $request->has('assignments')) {
                foreach ($request->assignments as $assignment) {
                    if (! empty($assignment['class_id']) && ! empty($assignment['subject_name'])) {
                        StaffSubjectAssignment::create([
                            'staff_profile_id' => $staff->id,
                            'class_id' => $assignment['class_id'],
                            'section_id' => $assignment['section_id'] ?? null,
                            'subject_name' => $assignment['subject_name'],
                            'subject_name_hi' => $assignment['subject_name_hi'] ?? null,
                        ]);
                    }
                }
            }

            // Documents
            if ($request->hasFile('documents')) {
                foreach ($request->file('documents') as $type => $file) {
                    if ($file) {
                        $path = $file->store('staff/documents', 'public');
                        StaffDocument::create([
                            'staff_profile_id' => $staff->id,
                            'document_type' => $type,
                            'file_path' => $path,
                            'original_name' => $file->getClientOriginalName(),
                        ]);
                    }
                }
            }

            DB::commit();

            app(ParentService::class)->syncMatchingParentLinksForStaff($staff);

            $mobileNote = $staff->phone ? " (or Mobile: {$staff->phone})" : '';

            return redirect()
                ->route('tenant.staff.show', $staff)
                ->with('success', "Staff \"{$staff->full_name}\" added! Login URL: ".route('tenant.login', ['portal' => TenantUser::PORTAL_STAFF])." | Username: {$user->email}{$mobileNote} | Default Password: {$request->employee_code}");

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Staff save error: '.$e->getMessage(), ['exception' => $e]);

            return back()->withInput()->withErrors([
                'error' => 'An error occurred while saving staff details. Please check the inputs and try again.',
            ]);
        }
    }

    public function show(StaffProfile $staff)
    {
        $this->tenantUser()->authorizePermission('can_view_staff');

        $staff->load([
            'user.staffPermission',
            'address',
            'documents',
            'subjectAssignments.class',
            'subjectAssignments.section',
        ]);

        $currentTenant = function_exists('tenant') ? tenant() : null;
        $viewer = $this->tenantUser();
        $isAdmin = (bool) $viewer?->isSchoolAdmin();
        $canViewSensitiveHr = $isAdmin || (bool) $viewer?->hasPermission('can_view_staff_sensitive_info');
        $activeYear = AcademicYear::active();

        $hasTimetableModule = ModuleRegistry::isEnabledFor($currentTenant, 'timetable');
        $hasAttendanceModule = $canViewSensitiveHr && ModuleRegistry::isEnabledFor($currentTenant, 'staff_attendance');
        $hasLeaveModule = $canViewSensitiveHr && ModuleRegistry::isEnabledFor($currentTenant, 'leave');
        $hasLibraryModule = ModuleRegistry::isEnabledFor($currentTenant, 'library');

        $academicContext = $this->buildAcademicContext($staff, $activeYear, $hasTimetableModule);
        $attendanceContext = $this->buildAttendanceContext($staff, $hasAttendanceModule);
        $leaveContext = $this->buildLeaveContext($staff, $hasLeaveModule);
        $libraryMember = $hasLibraryModule
            ? LibraryMember::with(['activeIssues.book'])
                ->withCount('activeIssues')
                ->where('member_type', 'staff')
                ->where('profile_id', $staff->id)
                ->first()
            : null;
        $permissionContext = $this->buildPermissionContext($staff, $currentTenant);

        return view('tenant.staff.show', array_merge(
            [
                'staff' => $staff,
                'viewer' => $viewer,
                'isAdmin' => $isAdmin,
                'canViewSensitiveHr' => $canViewSensitiveHr,
                'activeYear' => $activeYear,
                'hasTimetableModule' => $hasTimetableModule,
                'hasAttendanceModule' => $hasAttendanceModule,
                'hasLeaveModule' => $hasLeaveModule,
                'hasLibraryModule' => $hasLibraryModule,
                'libraryMember' => $libraryMember,
                'timetableDays' => TimetableSlot::dayLabels(),
            ],
            $academicContext,
            $attendanceContext,
            $leaveContext,
            $permissionContext
        ));
    }

    public function edit(StaffProfile $staff)
    {
        $this->requireAdmin();

        $staff->load(['address', 'documents', 'subjectAssignments']);

        $activeYear = AcademicYear::active();
        $classes = $activeYear
            ? SchoolClass::where('academic_year_id', $activeYear->id)
                ->orderBy('order')->get()
            : collect();

        return view('tenant.staff.edit', compact('staff', 'activeYear', 'classes'));
    }

    public function update(Request $request, StaffProfile $staff)
    {
        $this->requireAdmin();

        $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'gender' => ['required', 'in:male,female,other'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'aadhaar_number' => ['nullable', 'digits:12'],
            'pan_number' => ['nullable', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/'],
            'salary' => ['nullable', 'numeric', 'min:0'],
        ]);

        DB::beginTransaction();

        try {
            if ($request->hasFile('photo')) {
                if ($staff->photo) {
                    Storage::disk('public')->delete($staff->photo);
                }
                $staff->photo = $request->file('photo')
                    ->store('staff/photos', 'public');
            }

            $staff->update($request->except(['photo', 'documents', 'assignments', '_token', '_method']));

            $staff->address()->updateOrCreate(
                ['staff_profile_id' => $staff->id],
                $request->only([
                    'perm_house_no', 'perm_house_no_hi',
                    'perm_street', 'perm_street_hi',
                    'perm_village_city', 'perm_village_city_hi',
                    'perm_tehsil', 'perm_tehsil_hi',
                    'perm_district', 'perm_district_hi',
                    'perm_state', 'perm_state_hi',
                    'perm_pincode', 'same_as_permanent',
                    'curr_house_no', 'curr_street',
                    'curr_village_city', 'curr_tehsil',
                    'curr_district', 'curr_state', 'curr_pincode',
                ])
            );

            // Update subject assignments
            if ($staff->staff_type === 'teaching') {
                $staff->subjectAssignments()->delete();
                if ($request->has('assignments')) {
                    foreach ($request->assignments as $assignment) {
                        if (! empty($assignment['class_id']) && ! empty($assignment['subject_name'])) {
                            StaffSubjectAssignment::create([
                                'staff_profile_id' => $staff->id,
                                'class_id' => $assignment['class_id'],
                                'section_id' => $assignment['section_id'] ?? null,
                                'subject_name' => $assignment['subject_name'],
                                'subject_name_hi' => $assignment['subject_name_hi'] ?? null,
                            ]);
                        }
                    }
                }
            }

            // Documents
            if ($request->hasFile('documents')) {
                foreach ($request->file('documents') as $type => $file) {
                    if ($file) {
                        $path = $file->store('staff/documents', 'public');
                        StaffDocument::updateOrCreate(
                            ['staff_profile_id' => $staff->id, 'document_type' => $type],
                            ['file_path' => $path, 'original_name' => $file->getClientOriginalName()]
                        );
                    }
                }
            }

            // Update user name
            $staff->user?->update([
                'name' => $request->first_name.' '.$request->last_name,
            ]);

            DB::commit();

            app(ParentService::class)->syncMatchingParentLinksForStaff($staff);

            return redirect()
                ->route('tenant.staff.show', $staff)
                ->with('success', 'Staff details updated successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Staff update error: '.$e->getMessage(), ['exception' => $e]);

            return back()->withInput()->withErrors([
                'error' => 'An error occurred while updating staff details. Please try again.',
            ]);
        }
    }

    public function destroy(StaffProfile $staff)
    {
        $this->requireAdmin();

        $staff->user?->update(['is_active' => false]);
        $staff->update(['status' => 'inactive']);

        return redirect()
            ->route('tenant.staff.index')
            ->with('success', 'Staff member deactivated successfully.');
    }

    public function updateStatus(Request $request, StaffProfile $staff)
    {
        $this->requireAdmin();

        $request->validate([
            'status' => ['required', 'in:active,inactive,on_leave,resigned,terminated'],
        ]);

        $staff->update(['status' => $request->status]);
        $staff->user?->update([
            'is_active' => $request->status === 'active',
        ]);

        return redirect()
            ->route('tenant.staff.show', $staff)
            ->with('success', 'Status updated to "'.ucfirst($request->status).'".');
    }

    public function resetPassword(Request $request, StaffProfile $staff)
    {
        $this->requireAdmin();

        $request->validate([
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        if (! $staff->user) {
            return redirect()
                ->route('tenant.staff.show', $staff)
                ->with('error', 'No login account found for this staff member.');
        }

        // Default to employee code when no custom password is supplied
        $newPassword = $request->filled('password')
            ? $request->password
            : $staff->employee_code;

        $staff->user->update(['password' => Hash::make($newPassword)]);

        return redirect()
            ->route('tenant.staff.show', $staff)
            ->with('success', 'Password reset to "'.$newPassword.'" successfully.');
    }

    public function verifyDocument(StaffDocument $document)
    {
        $this->requireAdmin();

        $document->update(['is_verified' => ! $document->is_verified]);

        return back()->with('success', $document->is_verified
            ? 'Document verified.' : 'Verification removed.');
    }

    /**
     * Build class teacher, subject allocation, and weekly timetable context for a staff member.
     *
     * @return array{
     *     classTeacherClasses: Collection<int, SchoolClass>,
     *     classTeacherSections: Collection<int, Section>,
     *     mergedSubjects: Collection<int, array{class_name: string, section_name: string, subject_name: string, subject_name_hi: ?string, periods_per_week: ?int, source: string}>,
     *     timetableGrid: array<int, array<int, TimetableEntry>>,
     *     timetablePeriods: array<int, int>,
     *     timetableEntriesCount: int
     * }
     */
    private function buildAcademicContext(StaffProfile $staff, ?AcademicYear $activeYear, bool $hasTimetableModule): array
    {
        $classTeacherClasses = collect();
        $classTeacherSections = collect();
        $assignedClassSubjects = collect();
        $timetableGrid = [];
        $timetablePeriods = [];
        $timetableEntriesCount = 0;

        if ($activeYear) {
            $activeClassIds = SchoolClass::where('academic_year_id', $activeYear->id)->pluck('id');

            if ($staff->user_id) {
                $classTeacherClasses = SchoolClass::where('academic_year_id', $activeYear->id)
                    ->where('class_teacher_id', $staff->user_id)
                    ->withCount('students')
                    ->orderBy('order')
                    ->get();

                if ($activeClassIds->isNotEmpty()) {
                    $classTeacherSections = Section::with('class')
                        ->whereIn('class_id', $activeClassIds)
                        ->where('class_teacher_id', $staff->user_id)
                        ->withCount('students')
                        ->orderBy('order')
                        ->get();
                }
            }

            if ($activeClassIds->isNotEmpty()) {
                $assignedClassSubjects = ClassSubject::with('class')
                    ->whereIn('class_id', $activeClassIds)
                    ->where('teacher_id', $staff->id)
                    ->where('is_active', true)
                    ->orderBy('class_id')
                    ->orderBy('sort_order')
                    ->get();
            }

            if ($hasTimetableModule && $staff->staff_type === 'teaching') {
                $entries = TimetableEntry::with(['class', 'section'])
                    ->where('academic_year_id', $activeYear->id)
                    ->where('teacher_id', $staff->id)
                    ->orderBy('period_number')
                    ->orderBy('day_of_week')
                    ->get();

                $timetableEntriesCount = $entries->count();
                foreach ($entries as $entry) {
                    $timetableGrid[$entry->period_number][$entry->day_of_week] = $entry;
                    $timetablePeriods[$entry->period_number] = $entry->period_number;
                }
                ksort($timetablePeriods);
                ksort($timetableGrid);
            }
        }

        $mergedSubjects = $this->mergeSubjectAllocations($staff->subjectAssignments, $assignedClassSubjects);

        return compact(
            'classTeacherClasses',
            'classTeacherSections',
            'mergedSubjects',
            'timetableGrid',
            'timetablePeriods',
            'timetableEntriesCount'
        );
    }

    /**
     * Merge staff profile subject assignments with active-year class subject allocations without duplicates.
     *
     * @param  Collection<int, StaffSubjectAssignment>  $profileAssignments
     * @param  Collection<int, ClassSubject>  $classSubjects
     * @return Collection<int, array{class_name: string, section_name: string, subject_name: string, subject_name_hi: ?string, periods_per_week: ?int, source: string}>
     */
    private function mergeSubjectAllocations(Collection $profileAssignments, Collection $classSubjects): Collection
    {
        $items = collect();
        $seenKeys = [];

        foreach ($classSubjects as $subject) {
            $key = ($subject->class_id ?? 0).'|'.mb_strtolower(trim($subject->subject_name));
            $seenKeys[$key] = true;

            $items->push([
                'class_name' => $subject->class?->name ?? '—',
                'section_name' => 'All',
                'subject_name' => $subject->subject_name,
                'subject_name_hi' => $subject->subject_name_hi,
                'periods_per_week' => $subject->periods_per_week,
                'source' => 'curriculum',
            ]);
        }

        foreach ($profileAssignments as $assignment) {
            $key = ($assignment->class_id ?? 0).'|'.mb_strtolower(trim($assignment->subject_name));

            if ($assignment->section_id === null && isset($seenKeys[$key])) {
                continue;
            }

            $items->push([
                'class_name' => $assignment->class?->name ?? '—',
                'section_name' => $assignment->section?->name ?? 'All',
                'subject_name' => $assignment->subject_name,
                'subject_name_hi' => $assignment->subject_name_hi,
                'periods_per_week' => null,
                'source' => 'profile',
            ]);
        }

        return $items;
    }

    /**
     * Build monthly staff attendance statistics and recent records.
     *
     * @return array{
     *     attendanceSummary: array{present: int, absent: int, late: int, half_day: int, leave: int, holiday: int, marked: int, working_days: int, percentage: ?float},
     *     todayAttendance: ?StaffAttendance,
     *     recentAttendance: Collection<int, StaffAttendance>
     * }
     */
    private function buildAttendanceContext(StaffProfile $staff, bool $hasAttendanceModule): array
    {
        $attendanceSummary = [
            'present' => 0,
            'absent' => 0,
            'late' => 0,
            'half_day' => 0,
            'leave' => 0,
            'holiday' => 0,
            'marked' => 0,
            'working_days' => 0,
            'percentage' => null,
        ];
        $todayAttendance = null;
        $recentAttendance = collect();

        if (! $hasAttendanceModule) {
            return compact('attendanceSummary', 'todayAttendance', 'recentAttendance');
        }

        $monthRecords = StaffAttendance::where('staff_profile_id', $staff->id)
            ->whereMonth('date', now()->month)
            ->whereYear('date', now()->year)
            ->get();

        $workingDays = StaffAttendance::whereMonth('date', now()->month)
            ->whereYear('date', now()->year)
            ->distinct('date')
            ->count('date');

        $effectivePresent = $monthRecords->whereIn('status', ['present', 'late', 'half_day'])->count();

        $attendanceSummary = [
            'present' => $monthRecords->where('status', 'present')->count(),
            'absent' => $monthRecords->where('status', 'absent')->count(),
            'late' => $monthRecords->where('status', 'late')->count(),
            'half_day' => $monthRecords->where('status', 'half_day')->count(),
            'leave' => $monthRecords->where('status', 'leave')->count(),
            'holiday' => $monthRecords->where('status', 'holiday')->count(),
            'marked' => $monthRecords->count(),
            'working_days' => $workingDays,
            'percentage' => $workingDays > 0 ? round(($effectivePresent / $workingDays) * 100, 1) : null,
        ];

        $todayAttendance = StaffAttendance::where('staff_profile_id', $staff->id)
            ->whereDate('date', today())
            ->first();

        $recentAttendance = StaffAttendance::with('markedBy')
            ->where('staff_profile_id', $staff->id)
            ->orderByDesc('date')
            ->limit(10)
            ->get();

        return compact('attendanceSummary', 'todayAttendance', 'recentAttendance');
    }

    /**
     * Build annual leave summary and recent staff leave applications.
     *
     * @return array{
     *     recentLeaves: Collection<int, LeaveApplication>,
     *     leaveSummary: array{approved_days: int, pending: int, total: int}
     * }
     */
    private function buildLeaveContext(StaffProfile $staff, bool $hasLeaveModule): array
    {
        if (! $hasLeaveModule) {
            return [
                'recentLeaves' => collect(),
                'leaveSummary' => ['approved_days' => 0, 'pending' => 0, 'total' => 0],
            ];
        }

        $recentLeaves = LeaveApplication::forStaff()
            ->with(['leaveType', 'reviewer'])
            ->where('applicant_id', $staff->id)
            ->orderByDesc('from_date')
            ->limit(10)
            ->get();

        $leaveCounts = LeaveApplication::forStaff()
            ->where('applicant_id', $staff->id)
            ->whereYear('from_date', now()->year)
            ->selectRaw("
                count(*) as total,
                sum(case when status = 'pending' then 1 else 0 end) as pending_count,
                coalesce(sum(case when status = 'approved' then total_days else 0 end), 0) as approved_days
            ")
            ->first();

        $leaveSummary = [
            'approved_days' => (int) ($leaveCounts->approved_days ?? 0),
            'pending' => (int) ($leaveCounts->pending_count ?? 0),
            'total' => (int) ($leaveCounts->total ?? 0),
        ];

        return compact('recentLeaves', 'leaveSummary');
    }

    /**
     * Resolve grouped portal permissions for staff roles without writing to the database on read.
     *
     * @return array{
     *     permissionGroups: Collection<string, Collection<int, array{label: string, description: string, icon: string, group: string, modules: list<string>, key: string, granted: bool}>>,
     *     enabledPermissionCount: int,
     *     totalPermissionCount: int
     * }
     */
    private function buildPermissionContext(StaffProfile $staff, ?Tenant $currentTenant): array
    {
        $permissionGroups = collect();
        $enabledPermissionCount = 0;
        $totalPermissionCount = 0;

        if (! $staff->user || ! $staff->user->isStaff()) {
            return compact('permissionGroups', 'enabledPermissionCount', 'totalPermissionCount');
        }

        $resolvedPermission = $staff->user->staffPermission
            ?? new StaffPermission(StaffPermission::defaultsForRole($staff->user->role));

        $permissionGroups = collect(StaffPermission::permissionMeta())
            ->filter(fn (array $meta, string $key): bool => ModuleRegistry::staffAbilityAllowedFor($currentTenant, $key))
            ->map(function (array $meta, string $key) use ($resolvedPermission, &$enabledPermissionCount, &$totalPermissionCount): array {
                $granted = (bool) ($resolvedPermission->{$key} ?? false);
                $totalPermissionCount++;

                if ($granted) {
                    $enabledPermissionCount++;
                }

                return array_merge($meta, [
                    'key' => $key,
                    'granted' => $granted,
                ]);
            })
            ->groupBy('group');

        return compact('permissionGroups', 'enabledPermissionCount', 'totalPermissionCount');
    }

    private function mapRole(string $staffType, ?string $designation): string
    {
        $normalizedDesignation = strtolower(trim((string) $designation));

        if ($staffType === 'administrative') {
            return match ($normalizedDesignation) {
                'principal', 'vice_principal', 'vice principal' => 'school_admin',
                'receptionist' => 'receptionist',
                'librarian' => 'librarian',
                'accountant' => 'accountant',
                default => 'teacher',
            };
        }

        return match ($staffType) {
            'teaching' => 'teacher',
            'non_teaching' => match ($normalizedDesignation) {
                'librarian' => 'librarian',
                'receptionist' => 'receptionist',
                default => 'accountant',
            },
            default => 'teacher',
        };
    }
}
