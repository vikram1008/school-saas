<?php

namespace App\Http\Controllers\Tenant;

use App\Exports\AttendanceReportExport;
use App\Helpers\Helpers;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\AcademicYear;
use App\Models\StaffAttendance;
use App\Models\StaffProfile;
use App\Models\StudentAttendance;
use App\Models\StudentProfile;
use App\Services\StaffAccessScope;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class AttendanceReportController extends Controller
{
    use TenantAuthorization;

    // Monthly student attendance report
    public function studentMonthly(Request $request)
    {
        $data = $this->buildStudentMonthlyReport($request);

        $classValidationError = null;
        if (($request->boolean('submitted') || $request->exists('class_id')) && ! $data['classId']) {
            $classValidationError = 'Please select a class before generating the monthly attendance report.';
        }

        return view('tenant.attendance.reports.student-monthly', array_merge($data, [
            'classValidationError' => $classValidationError,
        ]));
    }

    // Print-friendly monthly student attendance report
    public function studentMonthlyPrint(Request $request)
    {
        $data = $this->buildStudentMonthlyReport($request);

        if (! $data['classId']) {
            return redirect()
                ->route('tenant.attendance.reports.students.monthly', array_filter([
                    'month' => $data['month'],
                    'year' => $data['year'],
                    'threshold' => $data['threshold'],
                    'submitted' => 1,
                ]))
                ->withErrors(['class_id' => 'Please select a class before printing the monthly attendance report.']);
        }

        $selectedClass = $data['classes']->firstWhere('id', $data['classId']);
        $selectedSection = $data['sectionId'] ? $data['sections']->firstWhere('id', $data['sectionId']) : null;

        return view('tenant.attendance.reports.student-monthly-print', array_merge($data, [
            'selectedClass' => $selectedClass,
            'selectedSection' => $selectedSection,
        ]));
    }

    /**
     * Build shared dataset for student monthly attendance report & print views.
     *
     * @return array<string, mixed>
     */
    private function buildStudentMonthlyReport(Request $request): array
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_view_attendance_reports');

        $scope = app(StaffAccessScope::class);
        $activeYear = AcademicYear::active();
        $classes = $scope->accessibleClasses($user, $activeYear?->id, classTeacherOnly: true);

        $month = max(1, min(12, (int) ($request->month ?? now()->month)));
        $year = max(2020, min(2100, (int) ($request->year ?? now()->year)));
        $classId = $request->filled('class_id') ? (int) $request->class_id : null;
        $sectionId = $scope->resolveSectionIdForClass($classId, $request->section_id);
        $threshold = max(1, min(100, (int) ($request->threshold ?? 75))); // defaulter threshold %

        if ($classId && ! $scope->canAccessClassSection($user, $classId, $sectionId, classTeacherOnly: true, academicYearId: $activeYear?->id)) {
            abort(403, 'You can only view attendance reports for your assigned classes.');
        }

        $sections = $classId
            ? $scope->accessibleSections($user, $classId, $activeYear?->id, classTeacherOnly: true)
            : collect();

        $reportData = collect();
        $defaulters = collect();
        $workingDays = 0;

        if ($classId) {
            $allowedSections = $scope->allowedSectionIdsForClass($user, (int) $classId, $activeYear?->id, classTeacherOnly: true);

            $attendanceQuery = StudentAttendance::where('class_id', $classId)
                ->whereMonth('date', $month)
                ->whereYear('date', $year)
                ->where('attendance_type', 'class_wise')
                ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
                ->when(! $sectionId && $allowedSections !== null, fn ($q) => $q->whereIn('section_id', $allowedSections));

            $workingDays = $attendanceQuery->clone()
                ->distinct('date')
                ->count('date');

            $students = StudentProfile::with('section')
                ->where('class_id', $classId)
                ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
                ->when(! $sectionId && $allowedSections !== null, fn ($q) => $q->whereIn('section_id', $allowedSections))
                ->where('status', 'active')
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get();

            $recordsByStudent = $students->isNotEmpty()
                ? StudentAttendance::whereIn('student_profile_id', $students->pluck('id'))
                    ->whereMonth('date', $month)
                    ->whereYear('date', $year)
                    ->where('attendance_type', 'class_wise')
                    ->get()
                    ->groupBy('student_profile_id')
                : collect();

            foreach ($students as $student) {
                $records = $recordsByStudent->get($student->id, collect());

                $present = $records->whereIn('status', ['present', 'late', 'half_day'])->count();
                $absent = $records->where('status', 'absent')->count();
                $late = $records->where('status', 'late')->count();
                $halfDay = $records->where('status', 'half_day')->count();
                $leave = $records->where('status', 'leave')->count();
                $percentage = $workingDays > 0
                    ? round(($present / $workingDays) * 100, 1)
                    : 0;

                $data = compact(
                    'present', 'absent', 'late',
                    'halfDay', 'leave', 'percentage'
                );
                $data['student'] = $student;
                $reportData->push($data);

                if ($percentage < $threshold && $workingDays > 0) {
                    $defaulters->push($data);
                }
            }
        }

        $reportSummary = [
            'total_students' => $reportData->count(),
            'average_percentage' => $reportData->count() > 0 ? round((float) $reportData->avg('percentage'), 1) : 0,
            'defaulters' => $defaulters->count(),
            'regular' => max(0, $reportData->count() - $defaulters->count()),
        ];

        $months = collect(range(1, 12))->mapWithKeys(fn ($m) => [
            $m => Carbon::create()->month($m)->format('F'),
        ]);

        return compact(
            'classes', 'sections', 'reportData', 'defaulters', 'reportSummary',
            'month', 'year', 'classId', 'sectionId',
            'workingDays', 'threshold', 'months', 'activeYear'
        );
    }

    // Daily summary report
    public function dailySummary(Request $request)
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_attendance_reports', 'can_view_staff_attendance_reports');

        $scope = app(StaffAccessScope::class);
        $canViewStudentReports = Helpers::hasModule('student_attendance') && $user->hasPermission('can_view_attendance_reports');
        $canViewStaffReports = Helpers::hasModule('staff_attendance') && $user->hasPermission('can_view_staff_attendance_reports');

        $activeYear = AcademicYear::active();
        $date = $request->date ?? today()->toDateString();

        $classSummaries = collect();
        $schoolTotals = null;
        $classCompletion = null;

        if ($canViewStudentReports) {
            $classes = $scope->accessibleClasses($user, $activeYear?->id, classTeacherOnly: true);
            $hasAllClasses = $scope->hasSchoolWideAcademicAccess($user);
            $canMarkStudentAttendance = Helpers::hasModule('student_attendance')
                && $user->hasPermission('can_mark_student_attendance');
            $classIds = $classes->pluck('id');

            $studentCountsByClass = collect();
            $recordsByClass = collect();
            $allowedSectionsByClass = [];

            if ($classIds->isNotEmpty()) {
                if ($hasAllClasses) {
                    $studentCountsByClass = StudentProfile::whereIn('class_id', $classIds)
                        ->where('status', 'active')
                        ->selectRaw('class_id, count(*) as total')
                        ->groupBy('class_id')
                        ->pluck('total', 'class_id');

                    $recordsByClass = StudentAttendance::whereIn('class_id', $classIds)
                        ->whereDate('date', $date)
                        ->where('attendance_type', 'class_wise')
                        ->get()
                        ->groupBy('class_id');

                    foreach ($classes as $class) {
                        $allowedSectionsByClass[$class->id] = null;
                    }
                } else {
                    foreach ($classes as $class) {
                        $allowedSections = $scope->allowedSectionIdsForClass($user, (int) $class->id, $activeYear?->id, classTeacherOnly: true);
                        $allowedSectionsByClass[$class->id] = $allowedSections;

                        $studentCountsByClass[$class->id] = StudentProfile::where('class_id', $class->id)
                            ->when($allowedSections !== null, fn ($q) => $q->whereIn('section_id', $allowedSections))
                            ->where('status', 'active')
                            ->count();

                        $recordsByClass[$class->id] = StudentAttendance::where('class_id', $class->id)
                            ->when($allowedSections !== null, fn ($q) => $q->whereIn('section_id', $allowedSections))
                            ->whereDate('date', $date)
                            ->where('attendance_type', 'class_wise')
                            ->get();
                    }
                }
            }

            foreach ($classes as $class) {
                $records = $recordsByClass->get($class->id, collect());
                $total = (int) ($studentCountsByClass[$class->id] ?? 0);
                $present = $records->where('status', 'present')->count();
                $absent = $records->where('status', 'absent')->count();
                $late = $records->where('status', 'late')->count();
                $halfDay = $records->where('status', 'half_day')->count();
                $leave = $records->where('status', 'leave')->count();
                $marked = $records->count();
                $rate = $total > 0
                    ? (int) round((($present + $late + ($halfDay * 0.5)) / $total) * 100)
                    : 0;

                $allowedSectionsForRow = $allowedSectionsByClass[$class->id] ?? null;
                $markSectionId = ($allowedSectionsForRow !== null && count($allowedSectionsForRow) === 1)
                    ? $allowedSectionsForRow[0]
                    : null;
                $canMarkRow = $canMarkStudentAttendance
                    && $scope->canMarkStudentAttendance($user, (int) $class->id, $markSectionId, 'class_wise', null, $activeYear?->id);

                $classSummaries->push([
                    'class' => $class,
                    'total' => $total,
                    'present' => $present,
                    'absent' => $absent,
                    'late' => $late,
                    'half_day' => $halfDay,
                    'leave' => $leave,
                    'marked' => $marked,
                    'rate' => $rate,
                    'can_mark' => $canMarkRow,
                    'mark_section_id' => $markSectionId,
                ]);
            }

            $schoolTotals = [
                'total' => $classSummaries->sum('total'),
                'present' => $classSummaries->sum('present'),
                'absent' => $classSummaries->sum('absent'),
                'late' => $classSummaries->sum('late'),
                'half_day' => $classSummaries->sum('half_day'),
                'leave' => $classSummaries->sum('leave'),
                'marked' => $classSummaries->sum('marked'),
            ];

            $schoolTotals['rate'] = $schoolTotals['total'] > 0
                ? (int) round((($schoolTotals['present'] + $schoolTotals['late'] + ($schoolTotals['half_day'] * 0.5)) / $schoolTotals['total']) * 100)
                : 0;

            $classesWithStudents = $classSummaries->where('total', '>', 0);
            $classCompletion = [
                'total_classes' => $classesWithStudents->count(),
                'completed' => $classesWithStudents->filter(fn (array $s) => $s['marked'] >= $s['total'])->count(),
                'unmarked' => $classesWithStudents->where('marked', 0)->count(),
                'partial' => $classesWithStudents->filter(fn (array $s) => $s['marked'] > 0 && $s['marked'] < $s['total'])->count(),
            ];
        }

        $staffSummary = null;
        if ($canViewStaffReports) {
            $activeStaffCount = StaffProfile::where('status', 'active')->count();
            $staffRecords = StaffAttendance::whereDate('date', $date)->get();
            $staffPresent = $staffRecords->where('status', 'present')->count();
            $staffLate = $staffRecords->where('status', 'late')->count();
            $staffHalfDay = $staffRecords->where('status', 'half_day')->count();
            $staffHoliday = $staffRecords->where('status', 'holiday')->count();
            $staffWorking = max(0, $activeStaffCount - $staffHoliday);

            $staffSummary = [
                'total' => $activeStaffCount,
                'marked' => $staffRecords->count(),
                'present' => $staffPresent,
                'absent' => $staffRecords->where('status', 'absent')->count(),
                'late' => $staffLate,
                'half_day' => $staffHalfDay,
                'leave' => $staffRecords->where('status', 'leave')->count(),
                'holiday' => $staffHoliday,
                'rate' => $staffWorking > 0
                    ? (int) round((($staffPresent + $staffLate + ($staffHalfDay * 0.5)) / $staffWorking) * 100)
                    : 0,
            ];
        }

        return view('tenant.attendance.reports.daily-summary', compact(
            'classSummaries', 'schoolTotals', 'classCompletion', 'staffSummary', 'date', 'activeYear', 'canViewStudentReports'
        ));
    }

    // Staff monthly report
    public function staffMonthly(Request $request)
    {
        $this->tenantUser()->authorizePermission('can_view_staff_attendance_reports');

        $month = (int) ($request->month ?? now()->month);
        $year = (int) ($request->year ?? now()->year);
        $staffType = $request->staff_type ?? '';

        $staff = StaffProfile::where('status', 'active')
            ->when($staffType, fn ($q) => $q->where('staff_type', $staffType))
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $workingDays = StaffAttendance::whereMonth('date', $month)
            ->whereYear('date', $year)
            ->distinct('date')
            ->count('date');

        $recordsByStaff = $staff->isNotEmpty()
            ? StaffAttendance::whereIn('staff_profile_id', $staff->pluck('id'))
                ->whereMonth('date', $month)
                ->whereYear('date', $year)
                ->get()
                ->groupBy('staff_profile_id')
            : collect();

        $reportData = collect();
        foreach ($staff as $member) {
            $records = $recordsByStaff->get($member->id, collect());

            $present = $records->whereIn('status', ['present', 'late', 'half_day'])->count();
            $absent = $records->where('status', 'absent')->count();
            $late = $records->where('status', 'late')->count();
            $halfDay = $records->where('status', 'half_day')->count();
            $leave = $records->where('status', 'leave')->count();
            $percentage = $workingDays > 0
                ? round(($present / $workingDays) * 100, 1)
                : 0;

            $reportData->push([
                'staff' => $member,
                'present' => $present,
                'absent' => $absent,
                'late' => $late,
                'halfDay' => $halfDay,
                'leave' => $leave,
                'percentage' => $percentage,
            ]);
        }

        $reportSummary = [
            'total_staff' => $reportData->count(),
            'average_percentage' => $reportData->count() > 0 ? round((float) $reportData->avg('percentage'), 1) : 0,
            'below_90' => $workingDays > 0 ? $reportData->where('percentage', '<', 90)->count() : 0,
        ];

        $months = collect(range(1, 12))->mapWithKeys(fn ($m) => [
            $m => Carbon::create()->month($m)->format('F'),
        ]);

        return view('tenant.attendance.reports.staff-monthly', compact(
            'reportData', 'reportSummary', 'month', 'year', 'staffType', 'workingDays', 'months'
        ));
    }

    public function exportDaily(Request $request)
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_view_attendance_reports');

        $scope = app(StaffAccessScope::class);
        $allowedFullClassIds = null;
        $allowedSectionIds = null;

        if (! $scope->hasSchoolWideAcademicAccess($user)) {
            if ($request->filled('class_id')) {
                $requestedSection = $request->filled('section_id') ? (int) $request->section_id : null;
                if (! $scope->canAccessClassSection($user, (int) $request->class_id, $requestedSection, classTeacherOnly: true)) {
                    abort(403, 'You can only export attendance reports for your assigned classes.');
                }
            }
            $classTeacherScope = $scope->classTeacherScope($user);
            $allowedFullClassIds = $classTeacherScope['full_class_ids'];
            $allowedSectionIds = $classTeacherScope['section_ids'];
        }

        $filename = 'attendance_report_'.($request->date ?? today()->toDateString()).'.xlsx';

        return Excel::download(
            new AttendanceReportExport(
                $request->date ?? today()->toDateString(),
                $request->class_id,
                $request->section_id,
                $allowedFullClassIds,
                $allowedSectionIds,
            ),
            $filename
        );
    }
}
