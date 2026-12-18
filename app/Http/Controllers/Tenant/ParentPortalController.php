<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\BookIssue;
use App\Models\Exam;
use App\Models\FeeCollection;
use App\Models\FeeCollectionItem;
use App\Models\FeeDemand;
use App\Models\Homework;
use App\Models\HomeworkAttachment;
use App\Models\LibraryMember;
use App\Models\Notice;
use App\Models\ParentProfile;
use App\Models\SchoolEvent;
use App\Models\StudentAttendance;
use App\Models\StudentProfile;
use App\Models\TransportAllocation;
use App\Services\HomeworkService;
use App\Services\PortalBannerService;
use App\Services\ResultService;
use App\Services\SchoolCalendarService;
use App\Services\TimetableService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    private function homeworkService(): HomeworkService
    {
        return app(HomeworkService::class);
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

        $portalBanners = app(PortalBannerService::class)->getActiveBannersForParent($parent);

        return view('tenant.parent-portal.dashboard', compact(
            'parent', 'studentData', 'notices', 'activeYear', 'portalBanners'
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

        $recentHomework = collect();
        $homeworkCount = 0;
        if ((! $school || $school->hasModule('homework')) && $student->class_id) {
            $recentHomework = Homework::published()
                ->forStudent($student)
                ->when($activeYear, fn ($q) => $q->where(fn ($sub) => $sub->where('academic_year_id', $activeYear->id)->orWhereNull('academic_year_id')))
                ->with(['attachments', 'submissions' => fn ($q) => $q->where('student_profile_id', $student->id)])
                ->orderByDesc('work_date')
                ->orderByDesc('id')
                ->limit(4)
                ->get();

            $homeworkCount = Homework::published()
                ->forStudent($student)
                ->when($activeYear, fn ($q) => $q->where(fn ($sub) => $sub->where('academic_year_id', $activeYear->id)->orWhereNull('academic_year_id')))
                ->whereDate('work_date', '>=', now()->subDays(7)->toDateString())
                ->count();
        }

        $transportAllocation = null;
        if (! $school || $school->hasModule('transport')) {
            $transportAllocation = TransportAllocation::with(['route.vehicle', 'route.driver', 'route.attendant', 'pickupStop', 'dropStop'])
                ->where('passenger_type', TransportAllocation::PASSENGER_STUDENT)
                ->where('student_profile_id', $student->id)
                ->where('status', TransportAllocation::STATUS_ACTIVE)
                ->when($activeYear, fn ($q) => $q->where(fn ($sub) => $sub->where('academic_year_id', $activeYear->id)->orWhereNull('academic_year_id')))
                ->orderByDesc('effective_from')
                ->orderByDesc('id')
                ->first();
        }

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
            'recent_homework' => $recentHomework,
            'homework_count' => $homeworkCount,
            'transport_allocation' => $transportAllocation,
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

    /**
     * Read-only school calendar filtered for parents and their children's classes.
     */
    public function calendar(): View
    {
        $parent = $this->getParentProfile();
        if (! $parent) {
            return view('tenant.parent-portal.no-profile');
        }

        $activeYear = AcademicYear::active();
        $calendarService = app(SchoolCalendarService::class);
        $childClassIds = $parent->students->pluck('class_id')->filter()->map(fn ($id): int => (int) $id)->unique()->values()->all();

        return view('tenant.parent-portal.calendar', [
            'parent' => $parent,
            'activeYear' => $activeYear,
            'categories' => SchoolEvent::categories(),
            'monthSummary' => $calendarService->getMonthSummary(now()->year, now()->month, $childClassIds[0] ?? null),
            'upcomingEvents' => $calendarService->upcomingEvents('parent', $childClassIds, 6),
            'eventsUrl' => route('tenant.parent-portal.calendar.events'),
            'printUrl' => route('tenant.parent-portal.calendar.print'),
            'yearViewUrl' => route('tenant.parent-portal.calendar.year'),
            'printYearUrl' => route('tenant.parent-portal.calendar.print-year'),
        ]);
    }

    /**
     * FullCalendar JSON feed for Parent Portal.
     */
    public function calendarEvents(Request $request): JsonResponse
    {
        $parent = $this->getParentProfile();
        if (! $parent) {
            return response()->json([]);
        }

        $start = $request->filled('start') ? Carbon::parse($request->input('start'))->startOfDay() : now()->startOfMonth();
        $end = $request->filled('end') ? Carbon::parse($request->input('end'))->startOfDay() : $start->copy()->endOfMonth();

        $childClassIds = $parent->students->pluck('class_id')->filter()->map(fn ($id): int => (int) $id)->unique()->values()->all();
        if ($request->filled('student_id')) {
            $selectedChild = $parent->students->firstWhere('id', (int) $request->input('student_id'));
            if (! $selectedChild) {
                abort(403, 'Access denied.');
            }
            $childClassIds = $selectedChild->class_id ? [(int) $selectedChild->class_id] : [];
        }

        $categories = null;
        if ($request->exists('categories')) {
            $raw = $request->input('categories');
            $list = is_array($raw) ? $raw : array_filter(explode(',', (string) $raw), static fn (string $v): bool => $v !== '');
            $categories = array_values(array_intersect(array_map('strval', $list), array_keys(SchoolEvent::categories())));
        }

        $items = app(SchoolCalendarService::class)->getCalendarFeed($start, $end, [
            'audience' => 'parent',
            'class_ids' => $childClassIds,
            'categories' => $categories,
            'include_unpublished' => false,
            'include_exams' => $request->boolean('include_exams', true),
            'include_milestones' => $request->boolean('include_milestones', true),
            'editable' => false,
        ]);

        return response()->json($items);
    }

    /**
     * Printable wall monthly calendar for Parent Portal.
     */
    public function calendarPrint(Request $request): View
    {
        $parent = $this->getParentProfile();
        if (! $parent) {
            return view('tenant.parent-portal.no-profile');
        }

        $month = max(1, min(12, (int) $request->input('month', now()->month)));
        $year = max(2020, min(2100, (int) $request->input('year', now()->year)));
        $activeYear = AcademicYear::active();
        $childClassIds = $parent->students->pluck('class_id')->filter()->map(fn ($id): int => (int) $id)->unique()->values()->all();

        $wall = app(SchoolCalendarService::class)->getWallCalendarData($year, $month, [
            'audience' => 'parent',
            'class_ids' => $childClassIds,
            'include_unpublished' => false,
            'include_exams' => $request->boolean('include_exams', true),
            'include_milestones' => $request->boolean('include_milestones', true),
            'editable' => false,
            'summary_class_id' => $childClassIds[0] ?? null,
        ]);

        return view('tenant.calendar.print', [
            'wall' => $wall,
            'activeYear' => $activeYear,
            'categories' => SchoolEvent::categories(),
            'backUrl' => route('tenant.parent-portal.calendar'),
            'printRouteName' => 'tenant.parent-portal.calendar.print',
            'printYearRouteName' => 'tenant.parent-portal.calendar.print-year',
            'portalLabel' => __('calendar.print.parent_title'),
        ]);
    }

    /**
     * Full-year interactive calendar view for Parent Portal.
     */
    public function calendarYear(Request $request): View
    {
        $parent = $this->getParentProfile();
        if (! $parent) {
            return view('tenant.parent-portal.no-profile');
        }

        $year = max(2020, min(2100, (int) $request->input('year', now()->year)));
        $activeYear = AcademicYear::active();
        $childClassIds = $parent->students->pluck('class_id')->filter()->map(fn ($id): int => (int) $id)->unique()->values()->all();

        $yearData = app(SchoolCalendarService::class)->getYearCalendarData($year, [
            'audience' => 'parent',
            'class_ids' => $childClassIds,
            'include_unpublished' => false,
            'include_exams' => $request->boolean('include_exams', true),
            'include_milestones' => $request->boolean('include_milestones', true),
            'editable' => false,
            'summary_class_id' => $childClassIds[0] ?? null,
        ]);

        return view('tenant.calendar.year', [
            'yearData' => $yearData,
            'activeYear' => $activeYear,
            'categories' => SchoolEvent::categories(),
            'calendarUrl' => route('tenant.parent-portal.calendar'),
            'yearRouteName' => 'tenant.parent-portal.calendar.year',
            'printRouteName' => 'tenant.parent-portal.calendar.print',
            'printYearUrl' => route('tenant.parent-portal.calendar.print-year', ['year' => $year]),
            'portalBadge' => __('calendar.print.parent_title'),
        ]);
    }

    /**
     * Printable full-year wall calendar for Parent Portal.
     */
    public function calendarPrintYear(Request $request): View
    {
        $parent = $this->getParentProfile();
        if (! $parent) {
            return view('tenant.parent-portal.no-profile');
        }

        $year = max(2020, min(2100, (int) $request->input('year', now()->year)));
        $activeYear = AcademicYear::active();
        $childClassIds = $parent->students->pluck('class_id')->filter()->map(fn ($id): int => (int) $id)->unique()->values()->all();

        $yearData = app(SchoolCalendarService::class)->getYearCalendarData($year, [
            'audience' => 'parent',
            'class_ids' => $childClassIds,
            'include_unpublished' => false,
            'include_exams' => $request->boolean('include_exams', true),
            'include_milestones' => $request->boolean('include_milestones', true),
            'editable' => false,
            'summary_class_id' => $childClassIds[0] ?? null,
        ]);

        return view('tenant.calendar.print-year', [
            'yearData' => $yearData,
            'activeYear' => $activeYear,
            'categories' => SchoolEvent::categories(),
            'backUrl' => route('tenant.parent-portal.calendar.year', ['year' => $year]),
            'monthViewUrl' => route('tenant.parent-portal.calendar'),
            'printYearRouteName' => 'tenant.parent-portal.calendar.print-year',
            'printMonthRouteName' => 'tenant.parent-portal.calendar.print',
            'portalLabel' => __('calendar.print.parent_title'),
        ]);
    }

    /**
     * Daily/weekly Homework & Classwork view for a linked child.
     */
    public function childHomework(Request $request, int $studentId): View
    {
        [$parent, $student] = $this->resolveAuthorizedChild($studentId);
        $activeYear = AcademicYear::active();

        $viewMode = $request->input('view', 'weekly');
        if (! in_array($viewMode, ['daily', 'weekly', 'all'], true)) {
            $viewMode = 'weekly';
        }

        $filters = [
            'view' => $viewMode,
            'date' => $request->input('date'),
            'type' => $request->input('type'),
            'subject' => $request->input('subject'),
            'status' => $request->input('status'),
        ];

        $referenceDate = $this->homeworkService()->parseDateOrToday($filters['date']);
        $homeworks = $this->homeworkService()
            ->buildPortalQueryForStudent($student, $filters, $activeYear)
            ->paginate(15)
            ->withQueryString();

        $subjects = $this->homeworkService()->resolveSubjectsForStudent($student);
        $summary = $this->homeworkService()->portalSummaryForStudent($student, $activeYear);

        return view('tenant.parent-portal.homework', [
            'parent' => $parent,
            'student' => $student,
            'activeYear' => $activeYear,
            'homeworks' => $homeworks,
            'subjects' => $subjects,
            'viewMode' => $viewMode,
            'referenceDate' => $referenceDate,
            'filters' => $filters,
            'summary' => $summary,
        ]);
    }

    public function downloadChildHomeworkAttachment(int $studentId, Homework $homework, HomeworkAttachment $attachment): BinaryFileResponse|StreamedResponse
    {
        [$parent, $student] = $this->resolveAuthorizedChild($studentId);

        return $this->homeworkService()->downloadAttachmentForStudent($student, $homework, $attachment);
    }

    /**
     * Read-only school transport route, vehicle, crew, stop timings, and bus pass info for a linked child.
     */
    public function childTransport(int $studentId): View
    {
        [$parent, $student] = $this->resolveAuthorizedChild($studentId);
        $activeYear = AcademicYear::active();

        $allocation = TransportAllocation::with([
            'route.vehicle',
            'route.driver',
            'route.attendant',
            'route.activeStops',
            'pickupStop',
            'dropStop',
            'academicYear',
        ])
            ->where('passenger_type', TransportAllocation::PASSENGER_STUDENT)
            ->where('student_profile_id', $student->id)
            ->where('status', TransportAllocation::STATUS_ACTIVE)
            ->when($activeYear, fn ($q) => $q->where(fn ($sub) => $sub->where('academic_year_id', $activeYear->id)->orWhereNull('academic_year_id')))
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();

        return view('tenant.parent-portal.transport', compact(
            'parent',
            'student',
            'activeYear',
            'allocation'
        ));
    }
}
