<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\AcademicYear;
use App\Models\BookIssue;
use App\Models\Exam;
use App\Models\FeeCollection;
use App\Models\FeeCollectionItem;
use App\Models\FeeDemand;
use App\Models\Notice;
use App\Models\StudentAttendance;
use App\Models\StudentMark;
use App\Models\StudentProfile;
use App\Models\TimetableEntry;
use App\Models\TimetableSlot;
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
        $school = tenant();

        // ── Attendance ──────────────────────────────────────────────
        $monthAttended = 0;
        $monthTotalDays = 0;
        $attendancePct = 0;
        $recentAttendance = collect();

        if (! $school || $school->hasModule('student_attendance')) {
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
        }

        // ── Fees ────────────────────────────────────────────────────
        $feeDemands = collect();
        $feeBalance = 0;
        $totalPaid = 0;

        if (! $school || $school->hasModule('fees')) {
            $feeDemands = FeeDemand::where('student_profile_id', $student->id)
                ->with('feeHead')
                ->orderBy('due_date')
                ->get();

            $directPaid = FeeCollectionItem::directPaidForStudent($student->id);
            $feeBalance = $feeDemands->whereIn('status', ['pending', 'partial', 'overdue'])->sum('balance');
            $totalPaid = $directPaid > 0 ? $feeDemands->sum('amount_paid') + $directPaid : $feeDemands->sum('amount_paid');
        }

        // ── Library ─────────────────────────────────────────────────
        $activeBooks = (! $school || $school->hasModule('library'))
            ? BookIssue::whereHas('member', function ($q) use ($student) {
                $q->where('member_type', 'student')
                    ->where('profile_id', $student->id);
            })
                ->whereIn('status', ['issued', 'overdue'])
                ->with('book')
                ->orderBy('due_date')
                ->get()
            : collect();

        // ── Recent Marks / Results ──────────────────────────────────
        $recentMarks = (! $school || $school->hasModule('exams_results'))
            ? StudentMark::where('student_profile_id', $student->id)
                ->whereHas('examSubject.exam', function ($q) {
                    $q->where('is_published', true);
                })
                ->with(['examSubject.exam'])
                ->latest()
                ->limit(5)
                ->get()
            : collect();

        // ── Notices ─────────────────────────────────────────────────
        $notices = (! $school || $school->hasModule('notices'))
            ? Notice::where('is_published', true)
                ->whereIn('visible_to', ['all', 'students'])
                ->whereNull('deleted_at')
                ->orderByDesc('published_at')
                ->limit(5)
                ->get()
            : collect();

        // ── Today's Schedule ─────────────────────────────────────────
        $todayDayOfWeek = now()->dayOfWeekIso;
        $todayName = strtolower(now()->format('l'));
        $todaySchedule = collect();
        if ($student->class_id && (! $school || $school->hasModule('timetable'))) {
            $slots = TimetableSlot::where('academic_year_id', $activeYear?->id)
                ->where('class_id', $student->class_id)
                ->when($student->section_id, fn ($q) => $q->where(fn ($sq) => $sq->where('section_id', $student->section_id)->orWhereNull('section_id')))
                ->where('is_active', true)
                ->orderBy('period_number')
                ->get()
                ->keyBy('period_number');

            $todaySchedule = TimetableEntry::where('class_id', $student->class_id)
                ->when($student->section_id, fn ($q) => $q->where(fn ($sq) => $sq->where('section_id', $student->section_id)->orWhereNull('section_id')))
                ->where('academic_year_id', $activeYear?->id)
                ->where(function ($q) use ($todayDayOfWeek, $todayName) {
                    $q->where('day_of_week', (string) $todayDayOfWeek)
                        ->orWhere('day_of_week', $todayName);
                })
                ->with('teacher')
                ->get();

            foreach ($todaySchedule as $entry) {
                $entry->slot = $slots->get($entry->period_number);
            }

            $todaySchedule = $todaySchedule->sortBy(fn ($e) => $e->slot?->start_time ?? $e->period_number);
        }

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
            'notices',
            'todaySchedule',
            'todayName'
        ));
    }

    public function attendance(Request $request)
    {
        $student = $this->getStudentProfile();
        if (! $student) {
            return view('tenant.students.no-profile');
        }

        $activeYear = AcademicYear::active();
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
        $attendancePct = $totalDays > 0 ? round(($presentDays / $totalDays) * 100) : 0;

        return view('tenant.students.attendance', compact(
            'student', 'attendance', 'month', 'year', 'activeYear',
            'totalDays', 'presentDays', 'absentDays', 'leaveDays', 'attendancePct'
        ));
    }

    public function fees()
    {
        $student = $this->getStudentProfile();
        if (! $student) {
            return view('tenant.students.no-profile');
        }

        $activeYear = AcademicYear::active();

        $demands = FeeDemand::where('student_profile_id', $student->id)
            ->with('feeHead')
            ->orderByDesc('due_date')
            ->get();

        $collections = FeeCollection::where('student_profile_id', $student->id)
            ->with(['items.demand.feeHead', 'items.feeHead'])
            ->orderByDesc('collection_date')
            ->get();

        $directPaid = FeeCollectionItem::directPaidForStudent($student->id);

        $totalDue = $directPaid > 0 ? $demands->sum('amount_due') + $directPaid : $demands->sum('amount_due');
        $totalPaid = $directPaid > 0 ? $demands->sum('amount_paid') + $directPaid : $demands->sum('amount_paid');
        $totalBalance = $demands->whereIn('status', ['pending', 'partial', 'overdue'])->sum('balance');

        return view('tenant.students.fees', compact(
            'student', 'demands', 'collections', 'activeYear',
            'totalDue', 'totalPaid', 'totalBalance'
        ));
    }

    public function feeReceipt(FeeCollection $feeCollection)
    {
        $student = $this->getStudentProfile();

        if (! $student || $feeCollection->student_profile_id !== $student->id) {
            abort(403, 'Access denied.');
        }

        $feeCollection->load([
            'student.class',
            'student.section',
            'student.familyDetail',
            'items.demand.feeHead',
            'items.feeHead',
            'collectedBy',
        ]);

        return view('tenant.fees.collections.receipt', compact('feeCollection'));
    }

    public function timetable()
    {
        $student = $this->getStudentProfile();
        if (! $student) {
            return view('tenant.students.no-profile');
        }

        $activeYear = AcademicYear::active();
        $entries = collect();

        if ($student->class_id) {
            $slots = TimetableSlot::where('academic_year_id', $activeYear?->id)
                ->where('class_id', $student->class_id)
                ->when($student->section_id, fn ($q) => $q->where(fn ($sq) => $sq->where('section_id', $student->section_id)->orWhereNull('section_id')))
                ->where('is_active', true)
                ->orderBy('period_number')
                ->get()
                ->keyBy('period_number');

            $rawEntries = TimetableEntry::where('class_id', $student->class_id)
                ->when($student->section_id, fn ($q) => $q->where(fn ($sq) => $sq->where('section_id', $student->section_id)->orWhereNull('section_id')))
                ->where('academic_year_id', $activeYear?->id)
                ->with('teacher')
                ->get();

            $dayMap = [
                1 => 'monday',
                2 => 'tuesday',
                3 => 'wednesday',
                4 => 'thursday',
                5 => 'friday',
                6 => 'saturday',
            ];

            foreach ($rawEntries as $entry) {
                $entry->slot = $slots->get($entry->period_number);
                $d = is_numeric($entry->day_of_week)
                    ? ($dayMap[(int) $entry->day_of_week] ?? 'other')
                    : strtolower($entry->day_of_week);
                $entry->normalized_day = $d;
            }

            $entries = $rawEntries->groupBy('normalized_day');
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
