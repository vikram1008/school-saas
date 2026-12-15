<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\AcademicYear;
use App\Models\AttendanceDateUnlock;
use App\Models\AttendancePeriod;
use App\Models\AttendanceUnlockRequest;
use App\Models\LeaveApplication;
use App\Models\StaffAttendance;
use App\Models\StudentAttendance;
use App\Models\StudentProfile;
use App\Services\ActivityLogger;
use App\Services\SchoolCalendarService;
use App\Services\StaffAccessScope;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class StudentAttendanceController extends Controller
{
    use TenantAuthorization;

    public function index(Request $request)
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_mark_student_attendance');

        $scope = app(StaffAccessScope::class);
        $activeYear = AcademicYear::active();
        $date = $request->date ?? today()->toDateString();
        $classId = $request->filled('class_id') ? (int) $request->class_id : null;
        $sectionId = $scope->resolveSectionIdForClass($classId, $request->section_id);
        $type = in_array($request->type, ['class_wise', 'subject_wise'], true)
            ? $request->type
            : 'class_wise';
        $periodId = ($type === 'subject_wise' && $request->filled('period_id')) ? (int) $request->period_id : null;
        $classTeacherOnly = $type === 'class_wise';

        if ($request->filled('section_id') && $sectionId === null) {
            $periodId = null;
        }

        $classes = $scope->accessibleClasses($user, $activeYear?->id, classTeacherOnly: $classTeacherOnly);
        $hasSubjectClasses = $type === 'class_wise' && $classes->isEmpty()
            ? $scope->accessibleClasses($user, $activeYear?->id, classTeacherOnly: false)->isNotEmpty()
            : false;

        if ($classId) {
            if (! $scope->canAccessClassSection($user, $classId, null, classTeacherOnly: $classTeacherOnly, academicYearId: $activeYear?->id)) {
                abort(403, 'You are not assigned to mark attendance for this class.');
            }

            if ($sectionId && ! $scope->canAccessClassSection($user, $classId, $sectionId, classTeacherOnly: $classTeacherOnly, academicYearId: $activeYear?->id)) {
                abort(403, 'You are not assigned to mark attendance for this class or section.');
            }
        } else {
            $periodId = null;
        }

        $sections = $classId
            ? $scope->accessibleSections($user, $classId, $activeYear?->id, classTeacherOnly: $classTeacherOnly)
            : collect();

        $periods = ($classId && $type === 'subject_wise')
            ? AttendancePeriod::where('class_id', $classId)
                ->when($sectionId, fn ($q) => $q->where(function ($q) use ($sectionId) {
                    $q->where('section_id', $sectionId)->orWhereNull('section_id');
                }))
                ->where('is_active', true)
                ->orderBy('period_number')
                ->get()
                ->filter(fn (AttendancePeriod $period): bool => $scope->canMarkStudentAttendance($user, $classId, $sectionId, 'subject_wise', $period, $activeYear?->id))
                ->values()
            : collect();

        if ($periodId) {
            $requestedPeriod = AttendancePeriod::find($periodId);
            $matchesContext = $classId
                && $requestedPeriod
                && (int) $requestedPeriod->class_id === $classId
                && (! $sectionId || $requestedPeriod->section_id === null || (int) $requestedPeriod->section_id === $sectionId);

            if (! $matchesContext) {
                $periodId = null;
            } elseif (! $periods->contains('id', $periodId)) {
                abort(403, 'You are not assigned to mark attendance for this period.');
            }
        }

        $periodAllowedSections = [];
        if ($classId && $periods->isNotEmpty() && $sections->isNotEmpty()) {
            foreach ($periods as $period) {
                $allowed = $sections
                    ->filter(fn ($sec): bool => $scope->canMarkStudentAttendance($user, $classId, (int) $sec->id, 'subject_wise', $period, $activeYear?->id))
                    ->pluck('id')
                    ->implode(',');
                $periodAllowedSections[$period->id] = $allowed;
            }
        }

        $selectedPeriod = $periodId ? $periods->firstWhere('id', (int) $periodId) : null;
        $canLoadAttendance = $classId && ($type === 'class_wise' || $selectedPeriod !== null);
        $lockReason = $scope->isAttendanceDateLockedFor($user, $date, $classId, $sectionId, $type, $periodId);

        $isFutureDate = false;
        $isSunday = false;
        try {
            $parsedDate = Carbon::parse($date);
            $isFutureDate = $parsedDate->copy()->startOfDay()->greaterThan(now()->startOfDay());
            $isSunday = $parsedDate->isSunday();
        } catch (\Throwable) {
            $isFutureDate = false;
            $isSunday = false;
        }

        $isHolidayDate = $this->isDeclaredHolidayDate($date, $classId);

        $isUnlockedViaOverride = ! $user->isSchoolAdmin()
            && ! $isFutureDate
            && $lockReason === null
            && $scope->hasActiveAttendanceUnlock($user, $date, $classId, $sectionId, $type, $periodId);

        $myUnlockRequests = ! $user->isSchoolAdmin()
            ? AttendanceUnlockRequest::with(['schoolClass', 'section', 'period', 'reviewer'])
                ->where('tenant_user_id', $user->id)
                ->whereDate('date', $date)
                ->latest()
                ->get()
            : collect();

        $pendingUnlockRequestsCount = $user->isSchoolAdmin()
            ? AttendanceUnlockRequest::where('status', 'pending')->count()
            : 0;

        $activeDateUnlocksCount = $user->isSchoolAdmin()
            ? AttendanceDateUnlock::active()->count()
            : 0;

        $students = collect();
        $existingAttendance = collect();
        $approvedLeaves = collect();

        if ($canLoadAttendance) {
            $allowedSections = $scope->allowedSectionIdsForClass($user, (int) $classId, $activeYear?->id, classTeacherOnly: $classTeacherOnly);

            $students = StudentProfile::with('section')
                ->where('class_id', $classId)
                ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
                ->when(! $sectionId && $allowedSections !== null, fn ($q) => $q->whereIn('section_id', $allowedSections))
                ->where('status', 'active')
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get();

            $studentIds = $students->pluck('id');

            $existingAttendance = StudentAttendance::with('markedBy')
                ->where('class_id', $classId)
                ->whereDate('date', $date)
                ->where('attendance_type', $type)
                ->when($periodId, fn ($q) => $q->where('period_id', $periodId))
                ->when(! $periodId && $type === 'class_wise', fn ($q) => $q->whereNull('period_id'))
                ->whereIn('student_profile_id', $studentIds)
                ->get()
                ->keyBy('student_profile_id');

            $approvedLeaves = LeaveApplication::forStudents()
                ->with('leaveType')
                ->where('status', 'approved')
                ->whereIn('applicant_id', $studentIds)
                ->whereDate('from_date', '<=', $date)
                ->whereDate('to_date', '>=', $date)
                ->get()
                ->keyBy('applicant_id');
        }

        // Daily summary
        $dailySummary = $canLoadAttendance ? [
            'present' => $existingAttendance->where('status', 'present')->count(),
            'absent' => $existingAttendance->where('status', 'absent')->count(),
            'late' => $existingAttendance->where('status', 'late')->count(),
            'half_day' => $existingAttendance->where('status', 'half_day')->count(),
            'leave' => $existingAttendance->where('status', 'leave')->count(),
            'marked' => $existingAttendance->count(),
            'total' => $students->count(),
        ] : null;

        $lastSavedRecord = $existingAttendance->sortByDesc('updated_at')->first();
        $selectedClass = $classId ? $classes->firstWhere('id', (int) $classId) : null;
        $selectedSection = $sectionId ? $sections->firstWhere('id', (int) $sectionId) : null;

        return view('tenant.attendance.students.index', compact(
            'classes', 'sections', 'periods', 'students',
            'existingAttendance', 'approvedLeaves', 'dailySummary',
            'lastSavedRecord', 'selectedClass', 'selectedSection', 'selectedPeriod',
            'activeYear', 'date', 'classId', 'sectionId', 'type', 'periodId',
            'lockReason', 'hasSubjectClasses', 'periodAllowedSections',
            'isFutureDate', 'isSunday', 'isHolidayDate', 'isUnlockedViaOverride', 'myUnlockRequests',
            'pendingUnlockRequestsCount', 'activeDateUnlocksCount'
        ));
    }

    public function store(Request $request)
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_mark_student_attendance');

        $request->validate([
            'date' => ['required', 'date'],
            'class_id' => ['required', 'exists:tenant.classes,id'],
            'academic_year_id' => ['required', 'exists:tenant.academic_years,id'],
            'attendance_type' => ['required', 'in:class_wise,subject_wise'],
            'period_id' => ['nullable', 'required_if:attendance_type,subject_wise', 'exists:tenant.attendance_periods,id'],
            'attendance' => ['required', 'array'],
            'attendance.*.status' => ['required', 'in:present,absent,late,half_day,leave'],
            'attendance.*.remarks' => ['nullable', 'string', 'max:255'],
            'attendance.*.subject_name' => ['nullable', 'string', 'max:255'],
        ]);

        $scope = app(StaffAccessScope::class);
        $markedBy = $user->id;
        $date = $request->date;
        $classId = (int) $request->class_id;
        $sectionId = $request->section_id ? (int) $request->section_id : null;
        $type = $request->attendance_type;
        $periodId = $type === 'subject_wise' ? ($request->period_id ?: null) : null;
        $period = $periodId ? AttendancePeriod::findOrFail($periodId) : null;
        $periodSubjectName = $period?->subject_name;

        $lockReason = $scope->isAttendanceDateLockedFor($user, $date, $classId, $sectionId, $type, $periodId ? (int) $periodId : null);
        if ($lockReason !== null) {
            abort(403, $lockReason);
        }

        if (! $scope->canMarkStudentAttendance($user, $classId, $sectionId, $type, $period, (int) $request->academic_year_id)) {
            abort(403, 'You are not assigned to mark attendance for this class, section, or period.');
        }

        $isSunday = Carbon::parse($date)->isSunday();
        $isHolidayDate = $this->isDeclaredHolidayDate($date, $classId);
        if (($isSunday || $isHolidayDate) && ! $request->boolean('confirm_holiday_attendance')) {
            $dayType = $isSunday ? 'a Sunday (weekly holiday)' : 'marked as a school holiday';
            throw ValidationException::withMessages([
                'date' => "Selected date ({$date}) is {$dayType}. Please confirm before submitting attendance.",
            ]);
        }

        $submittedIds = array_map('intval', array_keys($request->attendance));
        $allowedSections = $scope->allowedSectionIdsForClass($user, $classId, (int) $request->academic_year_id, classTeacherOnly: $type === 'class_wise');
        $validStudentCount = StudentProfile::whereIn('id', $submittedIds)
            ->where('class_id', $classId)
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
            ->when(! $sectionId && $allowedSections !== null, fn ($q) => $q->whereIn('section_id', $allowedSections))
            ->count();

        if ($validStudentCount !== count($submittedIds)) {
            abort(403, 'Submitted attendance contains students outside your assigned class or section.');
        }

        $studentSections = $sectionId
            ? []
            : StudentProfile::whereIn('id', $submittedIds)
                ->pluck('section_id', 'id')
                ->all();

        DB::beginTransaction();
        try {
            $updatedExisting = 0;
            foreach ($request->attendance as $studentId => $data) {
                $record = StudentAttendance::updateOrCreate(
                    [
                        'student_profile_id' => $studentId,
                        'date' => $date,
                        'attendance_type' => $type,
                        'period_id' => $periodId,
                    ],
                    [
                        'class_id' => $classId,
                        'section_id' => $sectionId ?? ($studentSections[$studentId] ?? null),
                        'academic_year_id' => $request->academic_year_id,
                        'status' => $data['status'] ?? 'present',
                        'subject_name' => $data['subject_name'] ?? $periodSubjectName,
                        'remarks' => $data['remarks'] ?? null,
                        'marked_by' => $markedBy,
                    ]
                );
                if (! $record->wasRecentlyCreated && $record->wasChanged()) {
                    $updatedExisting++;
                }
            }
            DB::commit();

            ActivityLogger::log(
                action: 'student_attendance_saved',
                description: "Saved {$type} student attendance for {$date} (".count($request->attendance).' students)',
                properties: [
                    'date' => $date,
                    'class_id' => $classId,
                    'section_id' => $sectionId,
                    'attendance_type' => $type,
                    'period_id' => $periodId,
                    'students_count' => count($request->attendance),
                    'updated_existing' => $updatedExisting,
                ]
            );
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Student attendance save error: '.$e->getMessage(), ['exception' => $e]);

            return back()->withErrors(['error' => 'An error occurred while saving student attendance. Please try again.']);
        }

        return redirect()
            ->back()
            ->with('success', 'Attendance saved for '.count($request->attendance).' students.');
    }

    public function requestUnlock(Request $request)
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_mark_student_attendance');

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'class_id' => ['required', 'exists:tenant.classes,id'],
            'section_id' => ['nullable', 'exists:tenant.sections,id'],
            'attendance_type' => ['required', 'in:class_wise,subject_wise'],
            'period_id' => ['nullable', 'required_if:attendance_type,subject_wise', 'exists:tenant.attendance_periods,id'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        if (Carbon::parse($validated['date'])->startOfDay()->greaterThan(now()->startOfDay())) {
            return back()->withErrors(['error' => 'Unlock requests cannot be submitted for future dates.']);
        }

        $scope = app(StaffAccessScope::class);
        $classId = (int) $validated['class_id'];
        $sectionId = ! empty($validated['section_id']) ? (int) $validated['section_id'] : null;
        $type = $validated['attendance_type'];
        $periodId = $type === 'subject_wise' && ! empty($validated['period_id']) ? (int) $validated['period_id'] : null;
        $period = $periodId ? AttendancePeriod::findOrFail($periodId) : null;
        $activeYear = AcademicYear::active();

        if (! $scope->canMarkStudentAttendance($user, $classId, $sectionId, $type, $period, $activeYear?->id)) {
            abort(403, 'You are not assigned to mark attendance for this class, section, or period.');
        }

        $alreadyPending = AttendanceUnlockRequest::where('tenant_user_id', $user->id)
            ->whereDate('date', $validated['date'])
            ->where('class_id', $classId)
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId), fn ($q) => $q->whereNull('section_id'))
            ->where('attendance_type', $type)
            ->when($periodId, fn ($q) => $q->where('period_id', $periodId), fn ($q) => $q->whereNull('period_id'))
            ->where('status', 'pending')
            ->exists();

        if ($alreadyPending) {
            return back()->withErrors(['error' => 'You already have a pending unlock request for this date and class.']);
        }

        $unlockRequest = AttendanceUnlockRequest::create([
            'tenant_user_id' => $user->id,
            'date' => $validated['date'],
            'class_id' => $classId,
            'section_id' => $sectionId,
            'attendance_type' => $type,
            'period_id' => $periodId,
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        ActivityLogger::log(
            action: 'attendance_unlock_requested',
            description: "Requested attendance unlock for {$validated['date']}",
            properties: [
                'unlock_request_id' => $unlockRequest->id,
                'date' => $validated['date'],
                'class_id' => $classId,
                'section_id' => $sectionId,
                'attendance_type' => $type,
                'period_id' => $periodId,
            ]
        );

        return back()->with('success', 'Attendance unlock request submitted to School Admin.');
    }

    public function unlockRequests(Request $request)
    {
        $user = $this->tenantUser();
        if (! $user->isSchoolAdmin()) {
            abort(403, 'Only School Admins can manage attendance unlock requests.');
        }

        $status = in_array($request->status, ['pending', 'approved', 'rejected', 'all'], true)
            ? $request->status
            : 'pending';
        $classId = $request->filled('class_id') ? (int) $request->class_id : null;
        $date = $request->filled('date') ? $request->date : null;
        $search = trim((string) $request->search);

        $unlockRequests = AttendanceUnlockRequest::with(['requester', 'schoolClass', 'section', 'period', 'reviewer'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->when($date, fn ($q) => $q->whereDate('date', $date))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($inner) use ($search): void {
                    $inner->where('reason', 'like', "%{$search}%")
                        ->orWhereHas('requester', fn ($rq) => $rq->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $dateUnlocks = AttendanceDateUnlock::with(['schoolClass', 'section', 'unlockedBy'])
            ->latest()
            ->paginate(10, ['*'], 'unlocks_page')
            ->withQueryString();

        $stats = [
            'pending' => AttendanceUnlockRequest::where('status', 'pending')->count(),
            'active_approved' => AttendanceUnlockRequest::activeApproved()->count(),
            'rejected' => AttendanceUnlockRequest::where('status', 'rejected')->count(),
            'active_date_unlocks' => AttendanceDateUnlock::active()->count(),
        ];

        $activeYear = AcademicYear::active();
        $classes = app(StaffAccessScope::class)->accessibleClasses($user, $activeYear?->id, classTeacherOnly: false);

        return view('tenant.attendance.students.unlock-requests', compact(
            'unlockRequests',
            'dateUnlocks',
            'stats',
            'classes',
            'status',
            'classId',
            'date',
            'search'
        ));
    }

    public function bulkReviewUnlockRequests(Request $request)
    {
        $user = $this->tenantUser();
        if (! $user->isSchoolAdmin()) {
            abort(403, 'Only School Admins can review attendance unlock requests.');
        }

        $validated = $request->validate([
            'request_ids' => ['required', 'array', 'min:1'],
            'request_ids.*' => ['integer', 'exists:tenant.attendance_unlock_requests,id'],
            'action' => ['required', 'in:approve,reject'],
            'duration_hours' => ['nullable', 'integer', 'min:1', 'max:168'],
            'admin_remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $hours = (int) ($validated['duration_hours'] ?? 24);
        $isApprove = $validated['action'] === 'approve';

        $updatedCount = AttendanceUnlockRequest::whereIn('id', $validated['request_ids'])
            ->where('status', 'pending')
            ->update([
                'status' => $isApprove ? 'approved' : 'rejected',
                'reviewed_by' => $user->id,
                'reviewed_at' => now(),
                'admin_remarks' => $validated['admin_remarks'] ?? null,
                'expires_at' => $isApprove ? now()->addHours($hours) : null,
            ]);

        ActivityLogger::log(
            action: $isApprove ? 'attendance_unlock_bulk_approved' : 'attendance_unlock_bulk_rejected',
            description: ($isApprove ? 'Bulk approved ' : 'Bulk rejected ')."{$updatedCount} attendance unlock request(s)",
            properties: [
                'request_ids' => $validated['request_ids'],
                'updated_count' => $updatedCount,
                'duration_hours' => $isApprove ? $hours : null,
            ]
        );

        return back()->with('success', $isApprove
            ? "Approved {$updatedCount} unlock request(s) for {$hours} hours."
            : "Rejected {$updatedCount} unlock request(s).");
    }

    public function reviewUnlockRequest(Request $request, AttendanceUnlockRequest $unlockRequest)
    {
        $user = $this->tenantUser();
        if (! $user->isSchoolAdmin()) {
            abort(403, 'Only School Admins can review attendance unlock requests.');
        }

        $validated = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'duration_hours' => ['nullable', 'integer', 'min:1', 'max:168'],
            'admin_remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $hours = (int) ($validated['duration_hours'] ?? 24);
        $isApprove = $validated['action'] === 'approve';

        $unlockRequest->update([
            'status' => $isApprove ? 'approved' : 'rejected',
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
            'admin_remarks' => $validated['admin_remarks'] ?? null,
            'expires_at' => $isApprove ? now()->addHours($hours) : null,
        ]);

        ActivityLogger::log(
            action: $isApprove ? 'attendance_unlock_approved' : 'attendance_unlock_rejected',
            description: ($isApprove ? 'Approved' : 'Rejected')." attendance unlock request #{$unlockRequest->id} for {$unlockRequest->date->toDateString()}",
            properties: [
                'unlock_request_id' => $unlockRequest->id,
                'duration_hours' => $isApprove ? $hours : null,
                'admin_remarks' => $validated['admin_remarks'] ?? null,
            ]
        );

        return back()->with('success', $isApprove
            ? "Unlock request approved for {$hours} hours."
            : 'Unlock request rejected.');
    }

    public function unlockDate(Request $request)
    {
        $user = $this->tenantUser();
        if (! $user->isSchoolAdmin()) {
            abort(403, 'Only School Admins can unlock attendance dates.');
        }

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'class_id' => ['nullable', 'exists:tenant.classes,id'],
            'section_id' => ['nullable', 'exists:tenant.sections,id'],
            'duration_hours' => ['required', 'integer', 'min:1', 'max:168'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        if (Carbon::parse($validated['date'])->startOfDay()->greaterThan(now()->startOfDay())) {
            return back()->withErrors(['error' => 'Future dates cannot be unlocked for attendance.']);
        }

        $hours = (int) $validated['duration_hours'];

        $unlock = AttendanceDateUnlock::create([
            'date' => $validated['date'],
            'class_id' => ! empty($validated['class_id']) ? (int) $validated['class_id'] : null,
            'section_id' => ! empty($validated['section_id']) ? (int) $validated['section_id'] : null,
            'reason' => $validated['reason'] ?? null,
            'unlocked_by' => $user->id,
            'expires_at' => now()->addHours($hours),
        ]);

        ActivityLogger::log(
            action: 'attendance_date_unlocked',
            description: "Unlocked student attendance for {$validated['date']} ({$hours}h)",
            properties: [
                'date_unlock_id' => $unlock->id,
                'date' => $validated['date'],
                'class_id' => $unlock->class_id,
                'section_id' => $unlock->section_id,
                'duration_hours' => $hours,
            ]
        );

        return back()->with('success', "Attendance unlocked for {$validated['date']} for {$hours} hours.");
    }

    public function revokeDateUnlock(AttendanceDateUnlock $dateUnlock)
    {
        $user = $this->tenantUser();
        if (! $user->isSchoolAdmin()) {
            abort(403, 'Only School Admins can revoke attendance unlocks.');
        }

        $dateUnlock->update(['revoked_at' => now()]);

        ActivityLogger::log(
            action: 'attendance_date_unlock_revoked',
            description: "Revoked attendance unlock #{$dateUnlock->id} for {$dateUnlock->date->toDateString()}",
            properties: [
                'date_unlock_id' => $dateUnlock->id,
            ]
        );

        return back()->with('success', 'Attendance date unlock revoked.');
    }

    /**
     * Determine whether the given date is a declared school calendar holiday or marked solely as a holiday in staff attendance.
     */
    private function isDeclaredHolidayDate(string $date, ?int $classId = null): bool
    {
        if (app(SchoolCalendarService::class)->isHoliday($date, false, $classId)) {
            return true;
        }

        return StaffAttendance::whereDate('date', $date)
            ->where('status', 'holiday')
            ->exists()
            && ! StaffAttendance::whereDate('date', $date)
                ->whereIn('status', ['present', 'absent', 'late', 'half_day'])
                ->exists();
    }
}
