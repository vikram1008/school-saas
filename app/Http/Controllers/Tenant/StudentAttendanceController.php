<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\AcademicYear;
use App\Models\AttendancePeriod;
use App\Models\LeaveApplication;
use App\Models\StudentAttendance;
use App\Models\StudentProfile;
use App\Services\ActivityLogger;
use App\Services\StaffAccessScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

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
        $lockReason = $scope->isAttendanceDateLockedFor($user, $date);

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
            'lockReason', 'hasSubjectClasses', 'periodAllowedSections'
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
        $lockReason = $scope->isAttendanceDateLockedFor($user, $request->date);
        if ($lockReason !== null) {
            abort(403, $lockReason);
        }

        $markedBy = $user->id;
        $date = $request->date;
        $classId = (int) $request->class_id;
        $sectionId = $request->section_id ? (int) $request->section_id : null;
        $type = $request->attendance_type;
        $periodId = $type === 'subject_wise' ? ($request->period_id ?: null) : null;
        $period = $periodId ? AttendancePeriod::findOrFail($periodId) : null;
        $periodSubjectName = $period?->subject_name;

        if (! $scope->canMarkStudentAttendance($user, $classId, $sectionId, $type, $period, (int) $request->academic_year_id)) {
            abort(403, 'You are not assigned to mark attendance for this class, section, or period.');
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
}
