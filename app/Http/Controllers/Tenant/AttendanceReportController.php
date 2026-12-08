<?php

namespace App\Http\Controllers\Tenant;

use App\Exports\AttendanceReportExport;
use App\Helpers\Helpers;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffAttendance;
use App\Models\StaffProfile;
use App\Models\StudentAttendance;
use App\Models\StudentProfile;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class AttendanceReportController extends Controller
{
    use TenantAuthorization;

    // Monthly student attendance report
    public function studentMonthly(Request $request)
    {
        $this->tenantUser()->authorizePermission('can_view_attendance_reports');

        $activeYear = AcademicYear::active();
        $classes = $activeYear
            ? SchoolClass::where('academic_year_id', $activeYear->id)
                ->orderBy('order')->get()
            : collect();

        $month = (int) ($request->month ?? now()->month);
        $year = (int) ($request->year ?? now()->year);
        $classId = $request->class_id;
        $sectionId = $request->section_id;
        $threshold = (int) ($request->threshold ?? 75); // defaulter threshold %

        $sections = $classId
            ? Section::where('class_id', $classId)->orderBy('order')->get()
            : collect();

        $reportData = collect();
        $defaulters = collect();
        $workingDays = 0;

        if ($classId) {
            $attendanceQuery = StudentAttendance::where('class_id', $classId)
                ->whereMonth('date', $month)
                ->whereYear('date', $year)
                ->where('attendance_type', 'class_wise')
                ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId));

            $workingDays = $attendanceQuery->clone()
                ->distinct('date')
                ->count('date');

            $students = StudentProfile::with('section')
                ->where('class_id', $classId)
                ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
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

        return view('tenant.attendance.reports.student-monthly', compact(
            'classes', 'sections', 'reportData', 'defaulters', 'reportSummary',
            'month', 'year', 'classId', 'sectionId',
            'workingDays', 'threshold', 'months', 'activeYear'
        ));
    }

    // Daily summary report
    public function dailySummary(Request $request)
    {
        $this->tenantUser()->authorizePermission('can_view_attendance_reports');

        $activeYear = AcademicYear::active();
        $classes = $activeYear
            ? SchoolClass::where('academic_year_id', $activeYear->id)
                ->orderBy('order')->get()
            : collect();

        $date = $request->date ?? today()->toDateString();
        $classIds = $classes->pluck('id');

        $studentCountsByClass = $classIds->isNotEmpty()
            ? StudentProfile::whereIn('class_id', $classIds)
                ->where('status', 'active')
                ->selectRaw('class_id, count(*) as total')
                ->groupBy('class_id')
                ->pluck('total', 'class_id')
            : collect();

        $recordsByClass = $classIds->isNotEmpty()
            ? StudentAttendance::whereIn('class_id', $classIds)
                ->whereDate('date', $date)
                ->where('attendance_type', 'class_wise')
                ->get()
                ->groupBy('class_id')
            : collect();

        $classSummaries = collect();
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
            ]);
        }

        // School-wide totals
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

        $staffSummary = null;
        if (Helpers::hasModule('staff_attendance')) {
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
            'classSummaries', 'schoolTotals', 'classCompletion', 'staffSummary', 'date', 'activeYear'
        ));
    }

    // Staff monthly report
    public function staffMonthly(Request $request)
    {
        $this->tenantUser()->authorizePermission('can_view_attendance_reports');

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
        $this->tenantUser()->authorizePermission('can_view_attendance_reports');

        $filename = 'attendance_report_'.($request->date ?? today()->toDateString()).'.xlsx';

        return Excel::download(
            new AttendanceReportExport(
                $request->date ?? today()->toDateString(),
                $request->class_id,
                $request->section_id
            ),
            $filename
        );
    }
}
