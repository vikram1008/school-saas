<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\BookIssue;
use App\Models\Exam;
use App\Models\FeeCollection;
use App\Models\FeeCollectionItem;
use App\Models\FeeDemand;
use App\Models\LibraryMember;
use App\Models\Notice;
use App\Models\ParentProfile;
use App\Models\StudentAttendance;
use App\Models\StudentProfile;
use App\Services\ResultService;
use App\Services\TimetableService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ParentPortalController extends Controller
{
    public function __construct(
        protected ResultService $resultService,
        protected ?TimetableService $timetableService = null
    ) {}

    private function timetableService(): TimetableService
    {
        return $this->timetableService ??= app(TimetableService::class);
    }

    private function getParentProfile(): ?ParentProfile
    {
        return ParentProfile::where('user_id', Auth::guard('tenant')->id())
            ->with(['students.class', 'students.section', 'students.familyDetail'])
            ->first();
    }

    /**
     * Resolve and authorize a linked child belonging to the authenticated parent.
     *
     * @return array{0: ParentProfile, 1: StudentProfile}
     */
    private function resolveAuthorizedChild(int $studentId): array
    {
        $parent = $this->getParentProfile();
        $student = $parent?->students->firstWhere('id', $studentId);

        if (! $parent || ! $student) {
            abort(403, 'Access denied.');
        }

        return [$parent, $student];
    }

    public function dashboard()
    {
        $parent = $this->getParentProfile();
        if (! $parent) {
            return view('tenant.parent-portal.no-profile');
        }

        $students = $parent->students;
        $activeYear = AcademicYear::active();
        $school = tenant();

        $libraryIssuesByStudent = collect();
        if ((! $school || $school->hasModule('library')) && $students->isNotEmpty()) {
            $libraryIssuesByStudent = BookIssue::with(['book', 'member'])
                ->whereHas('member', function ($q) use ($students) {
                    $q->where('member_type', 'student')
                        ->whereIn('profile_id', $students->pluck('id'));
                })
                ->whereIn('status', ['issued', 'overdue'])
                ->orderBy('due_date')
                ->get()
                ->groupBy(fn (BookIssue $issue): ?int => $issue->member?->profile_id);
        }

        $latestExam = (! $school || $school->hasModule('exams_results'))
            ? Exam::where('academic_year_id', $activeYear?->id)
                ->where('is_published', true)
                ->latest('start_date')
                ->first()
            : null;

        // Per-student summary
        $studentData = $students->map(
            fn (StudentProfile $student): array => $this->buildStudentSummary(
                $student,
                $activeYear,
                $school,
                $libraryIssuesByStudent->get($student->id, collect()),
                $latestExam
            )
        );

        // Active notices
        $notices = (! $school || $school->hasModule('notices'))
            ? Notice::where('is_published', true)
                ->whereIn('visible_to', ['all', 'parents'])
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->latest('published_at')
                ->take(5)
                ->get()
            : collect();

        return view('tenant.parent-portal.dashboard', compact(
            'parent', 'studentData', 'notices', 'activeYear'
        ));
    }

    /**
     * Dedicated overview page showing complete information for a single linked child.
     */
    public function childDetails(int $studentId): View
    {
        [$parent, $student] = $this->resolveAuthorizedChild($studentId);
        $activeYear = AcademicYear::active();
        $school = tenant();

        $activeBooks = collect();
        if (! $school || $school->hasModule('library')) {
            $activeBooks = BookIssue::with(['book', 'member'])
                ->whereHas('member', function ($q) use ($student) {
                    $q->where('member_type', 'student')
                        ->where('profile_id', $student->id);
                })
                ->whereIn('status', ['issued', 'overdue'])
                ->orderBy('due_date')
                ->get();
        }

        $latestExam = (! $school || $school->hasModule('exams_results'))
            ? Exam::where('academic_year_id', $activeYear?->id)
                ->where('is_published', true)
                ->latest('start_date')
                ->first()
            : null;

        $summary = $this->buildStudentSummary($student, $activeYear, $school, $activeBooks, $latestExam);

        return view('tenant.parent-portal.child-details', compact(
            'parent', 'student', 'summary', 'activeYear'
        ));
    }

    /**
     * Build the dashboard and detail summary payload for a linked student.
     *
     * @param  Collection<int, BookIssue>  $activeBooks
     * @return array<string, mixed>
     */
    private function buildStudentSummary(
        StudentProfile $student,
        ?AcademicYear $activeYear,
        mixed $school,
        Collection $activeBooks,
        ?Exam $latestExam = null
    ): array {
        // Attendance this month
        $attended = 0;
        $totalDays = 0;
        if (! $school || $school->hasModule('student_attendance')) {
            $attended = StudentAttendance::where('student_profile_id', $student->id)
                ->whereMonth('date', now()->month)
                ->whereYear('date', now()->year)
                ->where('attendance_type', 'class_wise')
                ->whereIn('status', ['present', 'late', 'half_day'])
                ->count();

            $totalDays = StudentAttendance::where('student_profile_id', $student->id)
                ->whereMonth('date', now()->month)
                ->whereYear('date', now()->year)
                ->where('attendance_type', 'class_wise')
                ->count();
        }

        // Fee balance & collections
        $feeBalance = 0;
        $feeTotalDue = 0;
        $feePaid = 0;
        if (! $school || $school->hasModule('fees')) {
            $directPaidAll = FeeCollectionItem::directPaidForStudent($student->id);
            $feeBalance = FeeDemand::where('student_profile_id', $student->id)
                ->whereIn('status', ['pending', 'partial', 'overdue'])
                ->sum('balance');

            $feeTotalDue = $directPaidAll > 0
                ? FeeDemand::where('student_profile_id', $student->id)->sum('amount_due') + $directPaidAll
                : FeeDemand::where('student_profile_id', $student->id)->sum('amount_due');

            $feePaid = $directPaidAll > 0
                ? FeeDemand::where('student_profile_id', $student->id)->sum('amount_paid') + $directPaidAll
                : FeeDemand::where('student_profile_id', $student->id)->sum('amount_paid');
        }

        // Latest published exam result
        $latestResult = null;
        if ((! $school || $school->hasModule('exams_results')) && $latestExam) {
            $student->loadMissing(['class', 'section']);
            $latestResult = $this->resultService->getStudentResult($student, $latestExam);
        }

        $todayPeriods = collect();
        $hasTimetable = false;
        if (! $school || $school->hasModule('timetable')) {
            $schedule = $this->timetableService()->getStudentWeeklySchedule($student, $activeYear);
            $hasTimetable = $schedule['has_timetable'];
            $todayPeriods = $schedule['today_schedule']
                ->filter(fn (array $row): bool => ! $row['is_break'] && $row['entry'] !== null)
                ->values();
        }

        $overdueBooksCount = $activeBooks->filter(fn (BookIssue $issue): bool => $issue->isOverdue())->count();

        return [
            'student' => $student,
            'attended' => $attended,
            'total_days' => $totalDays,
            'attendance_pct' => $totalDays > 0 ? round(($attended / $totalDays) * 100) : 0,
            'fee_balance' => (float) $feeBalance,
            'fee_total' => (float) $feeTotalDue,
            'fee_paid' => (float) $feePaid,
            'latest_exam' => $latestExam,
            'latest_result' => $latestResult,
            'today_periods' => $todayPeriods,
            'has_timetable' => $hasTimetable,
            'active_books' => $activeBooks,
            'overdue_books_count' => $overdueBooksCount,
        ];
    }

    public function childAttendance(int $studentId)
    {
        $parent = $this->getParentProfile();
        $student = $parent?->students->firstWhere('id', $studentId);

        if (! $student) {
            abort(403, 'Access denied.');
        }

        $month = request('month', now()->month);
        $year = request('year', now()->year);

        $records = StudentAttendance::where('student_profile_id', $student->id)
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->where('attendance_type', 'class_wise')
            ->orderBy('date')
            ->get()
            ->keyBy(fn ($r) => $r->date->format('Y-m-d'));

        $workingDays = $records->count();
        $present = $records->whereIn('status', ['present', 'late', 'half_day'])->count();
        $absent = $records->where('status', 'absent')->count();
        $percentage = $workingDays > 0 ? round(($present / $workingDays) * 100) : 0;

        // Calendar days
        $daysInMonth = Carbon::create($year, $month)->daysInMonth;

        $months = collect(range(1, 12))->mapWithKeys(fn ($m) => [
            $m => Carbon::create()->month($m)->format('F'),
        ]);

        return view('tenant.parent-portal.attendance', compact(
            'parent', 'student', 'records', 'workingDays',
            'present', 'absent', 'percentage',
            'month', 'year', 'daysInMonth', 'months'
        ));
    }

    public function childFees(int $studentId)
    {
        $parent = $this->getParentProfile();
        $student = $parent?->students->firstWhere('id', $studentId);

        if (! $student) {
            abort(403, 'Access denied.');
        }

        $activeYear = AcademicYear::active();

        $demands = FeeDemand::with('feeHead')
            ->where('student_profile_id', $student->id)
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->orderBy('due_date')
            ->get();

        $collections = FeeCollection::with(['items.demand.feeHead', 'items.feeHead'])
            ->where('student_profile_id', $student->id)
            ->latest()
            ->get();

        $directPaid = FeeCollectionItem::directPaidForStudent($student->id, $activeYear);

        $summary = [
            'total_due' => $directPaid > 0 ? $demands->sum('amount_due') + $directPaid : $demands->sum('amount_due'),
            'total_paid' => $directPaid > 0 ? $demands->sum('amount_paid') + $directPaid : $demands->sum('amount_paid'),
            'total_balance' => $demands->sum('balance'),
        ];

        return view('tenant.parent-portal.fees', compact(
            'parent', 'student', 'demands', 'collections', 'summary', 'activeYear'
        ));
    }

    public function childFeeReceipt(int $studentId, FeeCollection $feeCollection)
    {
        $parent = $this->getParentProfile();
        $student = $parent?->students->firstWhere('id', $studentId);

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

    public function notices()
    {
        $parent = $this->getParentProfile();

        $notices = Notice::where('is_published', true)
            ->whereIn('visible_to', ['all', 'parents'])
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->latest('published_at')
            ->paginate(10);

        return view('tenant.parent-portal.notices', compact('parent', 'notices'));
    }

    public function childResults(int $studentId)
    {
        $parent = $this->getParentProfile();
        $student = $parent?->students->firstWhere('id', $studentId);

        if (! $student) {
            abort(403, 'Access denied.');
        }

        $activeYear = AcademicYear::active();

        // Only show published exams
        $exams = Exam::where('academic_year_id', $activeYear?->id)
            ->where('is_published', true)
            ->orderBy('start_date')
            ->get();

        $results = [];
        foreach ($exams as $exam) {
            $student->loadMissing(['class', 'section']);
            $results[$exam->id] = $this->resultService->getStudentResult($student, $exam);
        }

        return view('tenant.parent-portal.results', compact(
            'parent', 'student', 'exams', 'results', 'activeYear'
        ));
    }

    public function printChildReportCard(Request $request, int $studentId)
    {
        $parent = $this->getParentProfile();
        $student = $parent?->students->firstWhere('id', $studentId);

        if (! $student) {
            abort(403, 'Access denied.');
        }

        $exam = Exam::where('is_published', true)->findOrFail($request->exam_id);
        $result = $this->resultService->getStudentResult($student, $exam);
        $student->load(['class', 'section', 'familyDetail']);

        return view('tenant.results.report-cards.print', compact(
            'student', 'exam', 'result'
        ));
    }

    /**
     * Read-only weekly and daily class timetable for a linked child.
     */
    public function childTimetable(int $studentId): View
    {
        [$parent, $student] = $this->resolveAuthorizedChild($studentId);
        $activeYear = AcademicYear::active();
        $schedule = $this->timetableService()->getStudentWeeklySchedule($student, $activeYear);

        return view('tenant.parent-portal.timetable', compact(
            'parent', 'student', 'activeYear', 'schedule'
        ));
    }

    /**
     * Printable A4 landscape timetable for a linked child.
     */
    public function printChildTimetable(int $studentId): View
    {
        [$parent, $student] = $this->resolveAuthorizedChild($studentId);
        $activeYear = AcademicYear::active();
        $schedule = $this->timetableService()->getStudentWeeklySchedule($student, $activeYear);

        $student->loadMissing(['class', 'section']);
        $class = $student->class;
        $section = $student->section;
        $slots = $schedule['slots'];
        $grid = $schedule['grid'];
        $days = $schedule['days'];

        return view('tenant.timetable.print', compact(
            'student', 'class', 'section', 'slots', 'grid', 'days', 'activeYear'
        ));
    }

    /**
     * Read-only library membership, active issued books, and borrowing history for a linked child.
     */
    public function childLibrary(int $studentId): View
    {
        [$parent, $student] = $this->resolveAuthorizedChild($studentId);
        $activeYear = AcademicYear::active();

        $member = LibraryMember::where('member_type', 'student')
            ->where('profile_id', $student->id)
            ->first();

        $allIssues = $member
            ? BookIssue::with('book')
                ->where('member_id', $member->id)
                ->orderByDesc('issue_date')
                ->orderByDesc('id')
                ->get()
            : collect();

        $activeIssues = $allIssues
            ->whereIn('status', ['issued', 'overdue'])
            ->sortBy('due_date')
            ->values();

        $historyIssues = $allIssues
            ->whereNotIn('status', ['issued', 'overdue'])
            ->values();

        $overdueCount = $activeIssues->filter(fn (BookIssue $issue): bool => $issue->isOverdue())->count();
        $totalFineDue = (float) $activeIssues->sum(fn (BookIssue $issue): float => $issue->fineDue());

        return view('tenant.parent-portal.library', compact(
            'parent', 'student', 'activeYear', 'member',
            'activeIssues', 'historyIssues', 'overdueCount', 'totalFineDue'
        ));
    }
}
