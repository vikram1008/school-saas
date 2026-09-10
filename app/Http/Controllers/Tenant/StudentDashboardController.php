<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\AcademicYear;
use App\Models\BookIssue;
use App\Models\Exam;
use App\Models\FeeCollection;
use App\Models\FeeDemand;
use App\Models\Notice;
use App\Models\StudentAttendance;
use App\Models\StudentMark;
use App\Models\StudentProfile;
use App\Models\TimetableEntry;
use App\Services\ResultService;
use Illuminate\Http\Request;

class StudentDashboardController extends Controller
{
    use TenantAuthorization;

    public function __construct(protected ResultService $resultService) {}

    private function getStudentProfile(): ?StudentProfile
    {
        return StudentProfile::where('user_id', $this->tenantUser()->id)
            ->with(['class', 'section', 'academicYear'])
            ->first();
    }

    public function index()
    {
        $student = $this->getStudentProfile();
        if (! $student) {
            return view('tenant.students.no-profile');
        }

        $activeYear = AcademicYear::active();

        // ── Attendance ──────────────────────────────────────────────
        $monthAttended = StudentAttendance::where('student_profile_id', $student->id)
            ->whereMonth('date', now()->month)
            ->whereYear('date', now()->year)
            ->where('attendance_type', 'class_wise')
            ->whereIn('status', ['present', 'late', 'half_day'])
            ->count();

        $monthTotalDays = StudentAttendance::where('student_profile_id', $student->id)
            ->whereMonth('date', now()->month)
            ->whereYear('date', now()->year)
            ->where('attendance_type', 'class_wise')
            ->count();

        $attendancePct = $monthTotalDays > 0 ? round(($monthAttended / $monthTotalDays) * 100) : 0;

        $recentAttendance = StudentAttendance::where('student_profile_id', $student->id)
            ->where('attendance_type', 'class_wise')
            ->orderByDesc('date')
            ->limit(7)
            ->get();

        // ── Fees ────────────────────────────────────────────────────
        $feeDemands = FeeDemand::where('student_profile_id', $student->id)
            ->with('feeHead')
            ->orderBy('due_date')
            ->get();

        $feeBalance = $feeDemands->whereIn('status', ['pending', 'partial', 'overdue'])->sum('balance');
        $totalPaid = $feeDemands->sum('amount_paid');

        // ── Library ─────────────────────────────────────────────────
        $activeBooks = BookIssue::whereHas('member', function ($q) use ($student) {
            $q->where('student_profile_id', $student->id);
        })
            ->whereIn('status', ['issued', 'overdue'])
            ->with('book')
            ->orderBy('due_date')
            ->get();

        // ── Recent Marks / Results ──────────────────────────────────
        $recentMarks = StudentMark::where('student_profile_id', $student->id)
            ->whereHas('examSubject.exam', function ($q) {
                $q->where('is_published', true);
            })
            ->with(['examSubject.exam', 'examSubject.subject'])
            ->latest()
            ->limit(5)
            ->get();

        // ── Notices ─────────────────────────────────────────────────
        $notices = Notice::where('is_published', true)
            ->whereIn('visible_to', ['all', 'students'])
            ->whereNull('deleted_at')
            ->orderByDesc('published_at')
            ->limit(5)
            ->get();

        return view('tenant.students.dashboard', compact(
            'student',
            'activeYear',
            'monthAttended',
            'monthTotalDays',
            'attendancePct',
            'recentAttendance',
            'feeDemands',
            'feeBalance',
            'totalPaid',
            'activeBooks',
            'recentMarks',
            'notices'
        ));
    }

    public function attendance(Request $request)
    {
        $student = $this->getStudentProfile();
        if (! $student) {
            return view('tenant.students.no-profile');
        }

        $month = (int) ($request->month ?? now()->month);
        $year = (int) ($request->year ?? now()->year);

        $attendance = StudentAttendance::where('student_profile_id', $student->id)
            ->where('attendance_type', 'class_wise')
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->orderBy('date')
            ->get()
            ->keyBy(fn ($item) => $item->date->toDateString());

        $totalDays = $attendance->count();
        $presentDays = $attendance->whereIn('status', ['present', 'late', 'half_day'])->count();
        $absentDays = $attendance->where('status', 'absent')->count();
        $leaveDays = $attendance->where('status', 'leave')->count();

        return view('tenant.students.attendance', compact(
            'student', 'attendance', 'month', 'year',
            'totalDays', 'presentDays', 'absentDays', 'leaveDays'
        ));
    }

    public function fees()
    {
        $student = $this->getStudentProfile();
        if (! $student) {
            return view('tenant.students.no-profile');
        }

        $demands = FeeDemand::where('student_profile_id', $student->id)
            ->with('feeHead')
            ->orderByDesc('due_date')
            ->get();

        $collections = FeeCollection::where('student_profile_id', $student->id)
            ->with('items.feeHead')
            ->orderByDesc('collection_date')
            ->get();

        return view('tenant.students.fees', compact('student', 'demands', 'collections'));
    }

    public function timetable()
    {
        $student = $this->getStudentProfile();
        if (! $student) {
            return view('tenant.students.no-profile');
        }

        $activeYear = AcademicYear::active();
        $entries = collect();

        if ($student->class_id && $student->section_id) {
            $entries = TimetableEntry::where('class_id', $student->class_id)
                ->where('section_id', $student->section_id)
                ->where('academic_year_id', $activeYear?->id)
                ->with(['slot', 'subject', 'teacher'])
                ->get()
                ->groupBy('day_of_week');
        }

        return view('tenant.students.timetable', compact('student', 'entries', 'activeYear'));
    }

    public function results()
    {
        $student = $this->getStudentProfile();
        if (! $student) {
            return view('tenant.students.no-profile');
        }

        $activeYear = AcademicYear::active();

        // Only published exams visible to students
        $exams = Exam::where('academic_year_id', $activeYear?->id)
            ->where('is_published', true)
            ->orderBy('start_date')
            ->get();

        $results = [];
        foreach ($exams as $exam) {
            $results[$exam->id] = $this->resultService->getStudentResult($student, $exam);
        }

        return view('tenant.students.results', compact(
            'student', 'exams', 'results', 'activeYear'
        ));
    }
}
