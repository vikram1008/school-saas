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
use App\Models\Homework;
use App\Models\HomeworkAttachment;
use App\Models\LibraryMember;
use App\Models\Notice;
use App\Models\SchoolEvent;
use App\Models\StudentAttendance;
use App\Models\StudentMark;
use App\Models\StudentProfile;
use App\Models\TimetableEntry;
use App\Models\TransportAllocation;
use App\Services\HomeworkService;
use App\Services\PortalBannerService;
use App\Services\ResultService;
use App\Services\SchoolCalendarService;
use App\Services\TimetableService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentDashboardController extends Controller
{
    use TenantAuthorization;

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

    private function getStudentProfile(array $relations = []): ?StudentProfile
    {
        return StudentProfile::where('user_id', $this->tenantUser()->id)
            ->with(array_values(array_unique(array_merge(['class', 'section', 'academicYear'], $relations))))
            ->first();
    }

    public function profile(): View
    {
        $student = $this->getStudentProfile([
            'familyDetail',
            'address',
            'academicHistory',
            'bankDetail',
            'subjects',
            'documents',
            'user',
            'parents.user',
        ]);

        if (! $student) {
            return view('tenant.students.no-profile');
        }

        $activeYear = AcademicYear::active();

        return view('tenant.students.profile', compact('student', 'activeYear'));
    }

    public function index(): View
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
        $totalDue = 0;

        if (! $school || $school->hasModule('fees')) {
            $feeDemands = FeeDemand::where('student_profile_id', $student->id)
                ->with('feeHead')
                ->orderBy('due_date')
                ->get();

            $directPaid = FeeCollectionItem::directPaidForStudent($student->id);
            $feeBalance = $feeDemands->whereIn('status', ['pending', 'partial', 'overdue'])->sum('balance');
            $totalDue = $directPaid > 0 ? $feeDemands->sum('amount_due') + $directPaid : $feeDemands->sum('amount_due');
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

        $overdueBooksCount = $activeBooks->filter(fn (BookIssue $issue): bool => $issue->isOverdue())->count();
        $libraryFineDue = (float) $activeBooks->sum(fn (BookIssue $issue): float => $issue->fineDue());

        // ── Recent Marks / Latest Result ────────────────────────────
        $recentMarks = collect();
        $latestExam = null;
        $latestResult = null;

        if (! $school || $school->hasModule('exams_results')) {
            $recentMarks = StudentMark::where('student_profile_id', $student->id)
                ->whereHas('examSubject.exam', function ($q) {
                    $q->where('is_published', true);
                })
                ->with(['examSubject.exam'])
                ->latest()
                ->limit(5)
                ->get();

            $latestExam = Exam::where('academic_year_id', $activeYear?->id)
                ->where('is_published', true)
                ->latest('start_date')
                ->first();

            if ($latestExam) {
                $latestResult = $this->resultService->getStudentResult($student, $latestExam);
            }
        }

        // ── Notices ─────────────────────────────────────────────────
        $notices = (! $school || $school->hasModule('notices'))
            ? Notice::where('is_published', true)
                ->whereIn('visible_to', ['all', 'students'])
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->orderByDesc('published_at')
                ->limit(5)
                ->get()
            : collect();

        // ── Today's Schedule ─────────────────────────────────────────
        $todayName = strtolower(now()->format('l'));
        $todaySchedule = collect();
        $todayRows = collect();
        $hasTimetable = false;

        if ($student->class_id && (! $school || $school->hasModule('timetable'))) {
            $schedule = $this->timetableService()->getStudentWeeklySchedule($student, $activeYear);
            $hasTimetable = $schedule['has_timetable'];
            $todayRows = $schedule['today_schedule'];
            $todaySchedule = $todayRows
                ->filter(fn (array $row): bool => ! $row['is_break'] && $row['entry'] !== null)
                ->map(fn (array $row): TimetableEntry => $row['entry'])
                ->values();
        }

        // ── Homework & Classwork ─────────────────────────────────────
        $recentHomework = ($student->class_id && (! $school || $school->hasModule('homework')))
            ? Homework::published()
                ->forStudent($student)
                ->when($activeYear, fn ($q) => $q->where(fn ($sub) => $sub->where('academic_year_id', $activeYear->id)->orWhereNull('academic_year_id')))
                ->with(['attachments', 'submissions' => fn ($q) => $q->where('student_profile_id', $student->id)])
                ->orderByDesc('work_date')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
            : collect();

        $portalBanners = app(PortalBannerService::class)->getActiveBannersForStudent($student);

        $transportAllocation = (! $school || $school->hasModule('transport'))
            ? TransportAllocation::with(['route.vehicle', 'route.driver', 'route.attendant', 'pickupStop', 'dropStop'])
                ->where('passenger_type', TransportAllocation::PASSENGER_STUDENT)
                ->where('student_profile_id', $student->id)
                ->where('status', TransportAllocation::STATUS_ACTIVE)
                ->when($activeYear, fn ($q) => $q->where(fn ($sub) => $sub->where('academic_year_id', $activeYear->id)->orWhereNull('academic_year_id')))
                ->orderByDesc('effective_from')
                ->orderByDesc('id')
                ->first()
            : null;

        return view('tenant.students.dashboard', compact(
            'student',
            'activeYear',
            'monthAttended',
            'monthTotalDays',
            'attendancePct',
            'recentAttendance',
            'feeDemands',
            'feeBalance',
            'totalDue',
            'totalPaid',
            'activeBooks',
            'overdueBooksCount',
            'libraryFineDue',
            'recentMarks',
            'latestExam',
            'latestResult',
            'notices',
            'todaySchedule',
            'todayRows',
            'hasTimetable',
            'todayName',
            'recentHomework',
            'portalBanners',
            'transportAllocation'
        ));
    }

    public function attendance(Request $request): View
    {
        $student = $this->getStudentProfile();
        if (! $student) {
            return view('tenant.students.no-profile');
        }

        $activeYear = AcademicYear::active();
        $requestedMonth = (int) ($request->month ?? now()->month);
        $requestedYear = (int) ($request->year ?? now()->year);
        $month = ($requestedMonth >= 1 && $requestedMonth <= 12) ? $requestedMonth : now()->month;
        $year = ($requestedYear >= 2000 && $requestedYear <= 2100) ? $requestedYear : now()->year;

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
        $lateDays = $attendance->where('status', 'late')->count();
        $halfDayDays = $attendance->where('status', 'half_day')->count();
        $attendancePct = $totalDays > 0 ? round(($presentDays / $totalDays) * 100) : 0;

        return view('tenant.students.attendance', compact(
            'student', 'attendance', 'month', 'year', 'activeYear',
            'totalDays', 'presentDays', 'absentDays', 'leaveDays',
            'lateDays', 'halfDayDays', 'attendancePct'
        ));
    }

    public function fees(): View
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
            ->with(['items.demand.feeHead', 'items.feeHead', 'collectedBy'])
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

    public function feeReceipt(FeeCollection $feeCollection): View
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

    public function timetable(): View
    {
        $student = $this->getStudentProfile();
        if (! $student) {
            return view('tenant.students.no-profile');
        }

        $activeYear = AcademicYear::active();
        $schedule = $this->timetableService()->getStudentWeeklySchedule($student, $activeYear);
        $entries = $schedule['entries_by_slug'];

        return view('tenant.students.timetable', compact('student', 'entries', 'activeYear', 'schedule'));
    }

    /**
     * Printable A4 landscape timetable for the authenticated student.
     */
    public function printTimetable(): View
    {
        $student = $this->getStudentProfile();
        if (! $student) {
            return view('tenant.students.no-profile');
        }

        $activeYear = AcademicYear::active();
        $schedule = $this->timetableService()->getStudentWeeklySchedule($student, $activeYear);

        $class = $student->class;
        $section = $student->section;
        $slots = $schedule['slots'];
        $grid = $schedule['grid'];
        $days = $schedule['days'];

        return view('tenant.timetable.print', compact(
            'student', 'class', 'section', 'slots', 'grid', 'days', 'activeYear'
        ));
    }

    public function results(): View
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

    /**
     * Printable official A4 portrait report card for a published exam.
     */
    public function printReportCard(Request $request): View
    {
        $student = $this->getStudentProfile();
        if (! $student) {
            return view('tenant.students.no-profile');
        }

        $exam = Exam::where('is_published', true)->findOrFail($request->exam_id);
        $result = $this->resultService->getStudentResult($student, $exam);
        $student->load(['class', 'section', 'familyDetail']);

        return view('tenant.results.report-cards.print', compact(
            'student', 'exam', 'result'
        ));
    }

    /**
     * Read-only library membership, active issued books, and borrowing history for the student.
     */
    public function library(): View
    {
        $student = $this->getStudentProfile();
        if (! $student) {
            return view('tenant.students.no-profile');
        }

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

        return view('tenant.students.library', compact(
            'student', 'activeYear', 'member',
            'activeIssues', 'historyIssues', 'overdueCount', 'totalFineDue'
        ));
    }

    /**
     * Active school notices and circulars targeted to students.
     */
    public function notices(): View
    {
        $student = $this->getStudentProfile();
        if (! $student) {
            return view('tenant.students.no-profile');
        }

        $activeYear = AcademicYear::active();

        $notices = Notice::where('is_published', true)
            ->whereIn('visible_to', ['all', 'students'])
            ->whereNull('deleted_at')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->orderByDesc('published_at')
            ->paginate(10);

        return view('tenant.students.notices', compact('student', 'activeYear', 'notices'));
    }

    /**
     * Read-only school calendar filtered for the authenticated student and their class.
     */
    public function calendar(): View
    {
        $student = $this->getStudentProfile();
        if (! $student) {
            return view('tenant.students.no-profile');
        }

        $activeYear = AcademicYear::active();
        $calendarService = app(SchoolCalendarService::class);
        $classIds = $student->class_id ? [(int) $student->class_id] : [];

        return view('tenant.students.calendar', [
            'student' => $student,
            'activeYear' => $activeYear,
            'categories' => SchoolEvent::categories(),
            'monthSummary' => $calendarService->getMonthSummary(now()->year, now()->month, $student->class_id ? (int) $student->class_id : null),
            'upcomingEvents' => $calendarService->upcomingEvents('student', $classIds, 6),
            'eventsUrl' => route('tenant.student.calendar.events'),
            'printUrl' => route('tenant.student.calendar.print'),
            'yearViewUrl' => route('tenant.student.calendar.year'),
            'printYearUrl' => route('tenant.student.calendar.print-year'),
        ]);
    }

    /**
     * FullCalendar JSON feed for Student Portal.
     */
    public function calendarEvents(Request $request): JsonResponse
    {
        $student = $this->getStudentProfile();
        if (! $student) {
            return response()->json([]);
        }

        $start = $request->filled('start') ? Carbon::parse($request->input('start'))->startOfDay() : now()->startOfMonth();
        $end = $request->filled('end') ? Carbon::parse($request->input('end'))->startOfDay() : $start->copy()->endOfMonth();
        $classIds = $student->class_id ? [(int) $student->class_id] : [];

        $categories = null;
        if ($request->exists('categories')) {
            $raw = $request->input('categories');
            $list = is_array($raw) ? $raw : array_filter(explode(',', (string) $raw), static fn (string $v): bool => $v !== '');
            $categories = array_values(array_intersect(array_map('strval', $list), array_keys(SchoolEvent::categories())));
        }

        $items = app(SchoolCalendarService::class)->getCalendarFeed($start, $end, [
            'audience' => 'student',
            'class_ids' => $classIds,
            'categories' => $categories,
            'include_unpublished' => false,
            'include_exams' => $request->boolean('include_exams', true),
            'include_milestones' => $request->boolean('include_milestones', true),
            'editable' => false,
        ]);

        return response()->json($items);
    }

    /**
     * Printable wall monthly calendar for Student Portal.
     */
    public function calendarPrint(Request $request): View
    {
        $student = $this->getStudentProfile();
        if (! $student) {
            return view('tenant.students.no-profile');
        }

        $month = max(1, min(12, (int) $request->input('month', now()->month)));
        $year = max(2020, min(2100, (int) $request->input('year', now()->year)));
        $activeYear = AcademicYear::active();
        $classIds = $student->class_id ? [(int) $student->class_id] : [];

        $wall = app(SchoolCalendarService::class)->getWallCalendarData($year, $month, [
            'audience' => 'student',
            'class_ids' => $classIds,
            'include_unpublished' => false,
            'include_exams' => $request->boolean('include_exams', true),
            'include_milestones' => $request->boolean('include_milestones', true),
            'editable' => false,
            'summary_class_id' => $student->class_id ? (int) $student->class_id : null,
        ]);

        return view('tenant.calendar.print', [
            'wall' => $wall,
            'activeYear' => $activeYear,
            'categories' => SchoolEvent::categories(),
            'backUrl' => route('tenant.student.calendar'),
            'printRouteName' => 'tenant.student.calendar.print',
            'printYearRouteName' => 'tenant.student.calendar.print-year',
            'portalLabel' => __('calendar.print.student_title'),
        ]);
    }

    /**
     * Full-year interactive calendar view for Student Portal.
     */
    public function calendarYear(Request $request): View
    {
        $student = $this->getStudentProfile();
        if (! $student) {
            return view('tenant.students.no-profile');
        }

        $year = max(2020, min(2100, (int) $request->input('year', now()->year)));
        $activeYear = AcademicYear::active();
        $classIds = $student->class_id ? [(int) $student->class_id] : [];

        $yearData = app(SchoolCalendarService::class)->getYearCalendarData($year, [
            'audience' => 'student',
            'class_ids' => $classIds,
            'include_unpublished' => false,
            'include_exams' => $request->boolean('include_exams', true),
            'include_milestones' => $request->boolean('include_milestones', true),
            'editable' => false,
            'summary_class_id' => $student->class_id ? (int) $student->class_id : null,
        ]);

        return view('tenant.calendar.year', [
            'yearData' => $yearData,
            'activeYear' => $activeYear,
            'categories' => SchoolEvent::categories(),
            'calendarUrl' => route('tenant.student.calendar'),
            'yearRouteName' => 'tenant.student.calendar.year',
            'printRouteName' => 'tenant.student.calendar.print',
            'printYearUrl' => route('tenant.student.calendar.print-year', ['year' => $year]),
            'portalBadge' => __('calendar.print.student_title'),
        ]);
    }

    /**
     * Printable full-year wall calendar for Student Portal.
     */
    public function calendarPrintYear(Request $request): View
    {
        $student = $this->getStudentProfile();
        if (! $student) {
            return view('tenant.students.no-profile');
        }

        $year = max(2020, min(2100, (int) $request->input('year', now()->year)));
        $activeYear = AcademicYear::active();
        $classIds = $student->class_id ? [(int) $student->class_id] : [];

        $yearData = app(SchoolCalendarService::class)->getYearCalendarData($year, [
            'audience' => 'student',
            'class_ids' => $classIds,
            'include_unpublished' => false,
            'include_exams' => $request->boolean('include_exams', true),
            'include_milestones' => $request->boolean('include_milestones', true),
            'editable' => false,
            'summary_class_id' => $student->class_id ? (int) $student->class_id : null,
        ]);

        return view('tenant.calendar.print-year', [
            'yearData' => $yearData,
            'activeYear' => $activeYear,
            'categories' => SchoolEvent::categories(),
            'backUrl' => route('tenant.student.calendar.year', ['year' => $year]),
            'monthViewUrl' => route('tenant.student.calendar'),
            'printYearRouteName' => 'tenant.student.calendar.print-year',
            'printMonthRouteName' => 'tenant.student.calendar.print',
            'portalLabel' => __('calendar.print.student_title'),
        ]);
    }

    /**
     * Daily/weekly Homework & Classwork view for the authenticated student.
     */
    public function homework(Request $request): View
    {
        $student = $this->getStudentProfile();
        if (! $student) {
            return view('tenant.students.no-profile');
        }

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

        return view('tenant.students.homework', [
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

    public function downloadHomeworkAttachment(Homework $homework, HomeworkAttachment $attachment): BinaryFileResponse|StreamedResponse
    {
        $student = $this->getStudentProfile();

        if (! $student) {
            abort(403, 'Access denied.');
        }

        return $this->homeworkService()->downloadAttachmentForStudent($student, $homework, $attachment);
    }

    /**
     * Read-only school transport route, vehicle, crew, stop schedule, and bus pass view for the student.
     */
    public function transport(): View
    {
        $student = $this->getStudentProfile();
        if (! $student) {
            return view('tenant.students.no-profile');
        }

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

        return view('tenant.students.transport', compact(
            'student',
            'activeYear',
            'allocation'
        ));
    }
}
