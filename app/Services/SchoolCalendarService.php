<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\SchoolEvent;
use App\Support\LocaleManager;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class SchoolCalendarService
{
    /**
     * Determine whether the given date is a school holiday (or weekly off if requested).
     */
    public function isHoliday(
        CarbonInterface|string $date,
        bool $includeWeeklyOff = false,
        ?int $classId = null,
        array $weeklyOffDays = [CarbonInterface::SUNDAY],
        bool $forStaff = false
    ): bool {
        $carbonDate = $this->parseDate($date);

        if ($includeWeeklyOff && in_array($carbonDate->dayOfWeek, $weeklyOffDays, true)) {
            return true;
        }

        return $this->getHolidayForDate($carbonDate, $classId, $forStaff) !== null;
    }

    /**
     * Return the matching published holiday/vacation SchoolEvent for a date, if any.
     */
    public function getHolidayForDate(CarbonInterface|string $date, ?int $classId = null, bool $forStaff = false): ?SchoolEvent
    {
        $dateStr = $this->parseDate($date)->toDateString();

        return $this->holidayQuery($classId, $forStaff)
            ->whereDate('start_date', '<=', $dateStr)
            ->whereDate('end_date', '>=', $dateStr)
            ->orderBy('start_date')
            ->first();
    }

    /**
     * Determine whether the given date is a school working day.
     *
     * @param  list<int>  $weeklyOffDays
     */
    public function isWorkingDay(
        CarbonInterface|string $date,
        array $weeklyOffDays = [CarbonInterface::SUNDAY],
        ?int $classId = null,
        bool $forStaff = false
    ): bool {
        $carbonDate = $this->parseDate($date);

        if (in_array($carbonDate->dayOfWeek, $weeklyOffDays, true)) {
            return false;
        }

        return ! $this->isHoliday($carbonDate, false, $classId, $weeklyOffDays, $forStaff);
    }

    /**
     * Count school working days between $from and $to (inclusive), excluding weekly offs
     * and published holiday/vacation events from the School Calendar.
     *
     * @param  list<int>  $weeklyOffDays
     */
    public function getWorkingDays(
        CarbonInterface|string $from,
        CarbonInterface|string $to,
        array $weeklyOffDays = [CarbonInterface::SUNDAY],
        ?int $classId = null,
        bool $forStaff = false
    ): int {
        return count($this->getWorkingDayDates($from, $to, $weeklyOffDays, $classId, $forStaff));
    }

    /**
     * Return unique YYYY-MM-DD working-day dates in [$from, $to].
     *
     * @param  list<int>  $weeklyOffDays
     * @return list<string>
     */
    public function getWorkingDayDates(
        CarbonInterface|string $from,
        CarbonInterface|string $to,
        array $weeklyOffDays = [CarbonInterface::SUNDAY],
        ?int $classId = null,
        bool $forStaff = false
    ): array {
        $start = $this->parseDate($from)->startOfDay();
        $end = $this->parseDate($to)->startOfDay();

        if ($start->greaterThan($end)) {
            return [];
        }

        $holidayDates = array_flip($this->getHolidayDatesInRange($start, $end, $classId, $forStaff));
        $dates = [];

        foreach (CarbonPeriod::create($start, $end) as $day) {
            if (in_array($day->dayOfWeek, $weeklyOffDays, true)) {
                continue;
            }

            $dateStr = $day->toDateString();
            if (isset($holidayDates[$dateStr])) {
                continue;
            }

            $dates[] = $dateStr;
        }

        return $dates;
    }

    /**
     * Return unique YYYY-MM-DD dates in [$from, $to] marked as holiday/vacation.
     *
     * @return list<string>
     */
    public function getHolidayDatesInRange(
        CarbonInterface|string $from,
        CarbonInterface|string $to,
        ?int $classId = null,
        bool $forStaff = false
    ): array {
        $start = $this->parseDate($from)->startOfDay();
        $end = $this->parseDate($to)->startOfDay();

        if ($start->greaterThan($end)) {
            return [];
        }

        $events = $this->holidayQuery($classId, $forStaff)
            ->overlappingRange($start, $end)
            ->get(['id', 'start_date', 'end_date']);

        $dates = [];
        foreach ($events as $event) {
            $evStart = $event->start_date->copy()->startOfDay();
            $evEnd = $event->end_date->copy()->startOfDay();

            $clampedStart = $evStart->greaterThan($start) ? $evStart : $start;
            $clampedEnd = $evEnd->lessThan($end) ? $evEnd : $end;

            foreach (CarbonPeriod::create($clampedStart, $clampedEnd) as $day) {
                $dates[$day->toDateString()] = true;
            }
        }

        $list = array_keys($dates);
        sort($list);

        return $list;
    }

    /**
     * Compute monthly calendar statistics (total days, Sundays, holiday dates, working days).
     *
     * @return array{total_days: int, sundays: int, holiday_days: int, working_days: int, holiday_dates: list<string>}
     */
    public function getMonthSummary(
        int $year,
        int $month,
        ?int $classId = null,
        array $weeklyOffDays = [CarbonInterface::SUNDAY],
        bool $forStaff = false
    ): array {
        $start = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $totalDays = $start->daysInMonth;
        $sundays = 0;
        foreach (CarbonPeriod::create($start, $end) as $day) {
            if (in_array($day->dayOfWeek, $weeklyOffDays, true)) {
                $sundays++;
            }
        }

        $holidayDates = $this->getHolidayDatesInRange($start, $end, $classId, $forStaff);
        $workingDays = $this->getWorkingDays($start, $end, $weeklyOffDays, $classId, $forStaff);

        return [
            'total_days' => $totalDays,
            'sundays' => $sundays,
            'holiday_days' => count($holidayDates),
            'working_days' => $workingDays,
            'holiday_dates' => $holidayDates,
        ];
    }

    /**
     * Build FullCalendar event payloads for the requested date range and portal context.
     *
     * @param  array{
     *     audience?: string,
     *     class_ids?: list<int>|null,
     *     categories?: list<string>|null,
     *     include_unpublished?: bool,
     *     include_exams?: bool,
     *     include_milestones?: bool,
     *     editable?: bool
     * }  $options
     * @return list<array<string, mixed>>
     */
    public function getCalendarFeed(CarbonInterface|string $from, CarbonInterface|string $to, array $options = []): array
    {
        $start = $this->parseDate($from)->startOfDay();
        $end = $this->parseDate($to)->startOfDay();

        $audience = $options['audience'] ?? 'manage';
        $classIds = $options['class_ids'] ?? [];
        $categories = $options['categories'] ?? null;
        $includeUnpublished = (bool) ($options['include_unpublished'] ?? false);
        $includeExams = (bool) ($options['include_exams'] ?? true);
        $includeMilestones = (bool) ($options['include_milestones'] ?? true);
        $editable = (bool) ($options['editable'] ?? false);

        $items = [];

        // 1. Custom School Events
        $eventsQuery = SchoolEvent::with('targetClasses:id,name')
            ->overlappingRange($start, $end)
            ->visibleToAudience($audience, $classIds)
            ->orderBy('start_date')
            ->orderBy('start_time');

        if (! $includeUnpublished) {
            $eventsQuery->published();
        }

        if (is_array($categories)) {
            if ($categories === []) {
                $eventsQuery->whereRaw('1 = 0');
            } else {
                $eventsQuery->whereIn('category', $categories);
            }
        }

        foreach ($eventsQuery->get() as $event) {
            $items[] = $event->toFullCalendarEvent($editable);
        }

        // 2. Linked Exam Schedules (read-only overlay)
        $currentTenant = function_exists('tenant') ? tenant() : null;
        $examsModuleEnabled = ! $currentTenant || $currentTenant->hasModule('exams_results');
        $examCategoryWanted = $categories === null || in_array(SchoolEvent::CATEGORY_EXAM, $categories, true);

        if ($includeExams && $examsModuleEnabled && $examCategoryWanted) {
            $exams = Exam::with('academicYear:id,name')
                ->whereNotNull('start_date')
                ->where(function (Builder $q) use ($start, $end): void {
                    $q->whereDate('start_date', '<=', $end->toDateString())
                        ->where(function (Builder $sub) use ($start): void {
                            $sub->whereDate('end_date', '>=', $start->toDateString())
                                ->orWhere(function (Builder $nullEnd) use ($start): void {
                                    $nullEnd->whereNull('end_date')
                                        ->whereDate('start_date', '>=', $start->toDateString());
                                });
                        });
                })
                ->orderBy('start_date')
                ->get();

            foreach ($exams as $exam) {
                $items[] = $this->formatExamOverlay($exam);
            }
        }

        // 3. Linked Academic Year Milestones (read-only overlay)
        $eventCategoryWanted = $categories === null || in_array(SchoolEvent::CATEGORY_SCHOOL_EVENT, $categories, true);
        if ($includeMilestones && $eventCategoryWanted) {
            $years = AcademicYear::query()
                ->where(function (Builder $q) use ($start, $end): void {
                    $q->whereBetween('start_date', [$start->toDateString(), $end->toDateString()])
                        ->orWhereBetween('end_date', [$start->toDateString(), $end->toDateString()]);
                })
                ->orderBy('start_date')
                ->get();

            foreach ($years as $year) {
                if ($year->start_date && $year->start_date->between($start, $end)) {
                    $items[] = $this->formatAcademicYearMilestone($year, 'start');
                }
                if ($year->end_date && $year->end_date->between($start, $end)) {
                    $items[] = $this->formatAcademicYearMilestone($year, 'end');
                }
            }
        }

        return $items;
    }

    /**
     * Build a structured wall monthly calendar matrix and highlights list for printing.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function getWallCalendarData(int $year, int $month, array $options = []): array
    {
        $monthStart = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        // Wall calendar grid runs Sunday -> Saturday
        $gridStart = $monthStart->copy()->startOfWeek(CarbonInterface::SUNDAY);
        $gridEnd = $monthEnd->copy()->endOfWeek(CarbonInterface::SATURDAY);

        $feed = $this->getCalendarFeed($gridStart, $gridEnd, $options);
        $itemsByDate = [];
        $monthHighlights = [];

        foreach ($feed as $item) {
            $props = $item['extendedProps'] ?? [];
            $itemStart = Carbon::parse($props['startDate'] ?? $item['start'])->startOfDay();
            $itemEnd = Carbon::parse($props['endDate'] ?? $itemStart->toDateString())->startOfDay();

            $clampedStart = $itemStart->greaterThan($gridStart) ? $itemStart : $gridStart;
            $clampedEnd = $itemEnd->lessThan($gridEnd) ? $itemEnd : $gridEnd;

            foreach (CarbonPeriod::create($clampedStart, $clampedEnd) as $day) {
                $key = $day->toDateString();
                $itemsByDate[$key][] = $item;
            }

            if ($itemStart->lessThanOrEqualTo($monthEnd) && $itemEnd->greaterThanOrEqualTo($monthStart)) {
                $monthHighlights[] = $item;
            }
        }

        usort($monthHighlights, static function (array $a, array $b): int {
            $aDate = $a['extendedProps']['startDate'] ?? $a['start'];
            $bDate = $b['extendedProps']['startDate'] ?? $b['start'];

            return strcmp((string) $aDate, (string) $bDate);
        });

        $weeks = [];
        $currentWeek = [];
        foreach (CarbonPeriod::create($gridStart, $gridEnd) as $day) {
            $dateStr = $day->toDateString();
            $dayEvents = $itemsByDate[$dateStr] ?? [];
            $isCalendarHoliday = collect($dayEvents)->contains(
                static fn (array $ev): bool => (bool) ($ev['extendedProps']['isHoliday'] ?? false)
            );

            $currentWeek[] = [
                'date' => $day->copy(),
                'date_string' => $dateStr,
                'day_number' => $day->day,
                'in_month' => $day->month === $month,
                'is_sunday' => $day->isSunday(),
                'is_today' => $day->isToday(),
                'is_holiday' => $isCalendarHoliday,
                'events' => $dayEvents,
            ];

            if (count($currentWeek) === 7) {
                $weeks[] = $currentWeek;
                $currentWeek = [];
            }
        }

        $summary = $this->getMonthSummary($year, $month, $options['summary_class_id'] ?? null);

        return [
            'year' => $year,
            'month' => $month,
            'month_name' => $monthStart->format('F'),
            'month_start' => $monthStart,
            'month_end' => $monthEnd,
            'weeks' => $weeks,
            'highlights' => $monthHighlights,
            'summary' => $summary,
        ];
    }

    /**
     * Build a full 12-month calendar dataset for interactive and printable full-year views.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function getYearCalendarData(int $year, array $options = []): array
    {
        $yearStart = Carbon::createFromDate($year, 1, 1)->startOfYear();
        $yearEnd = $yearStart->copy()->endOfYear();
        $summaryClassId = $options['summary_class_id'] ?? null;

        $feed = $this->getCalendarFeed($yearStart, $yearEnd, $options);
        $itemsByDate = [];
        $allHighlights = [];

        foreach ($feed as $item) {
            $props = $item['extendedProps'] ?? [];
            $itemStart = Carbon::parse($props['startDate'] ?? $item['start'])->startOfDay();
            $itemEnd = Carbon::parse($props['endDate'] ?? $itemStart->toDateString())->startOfDay();

            $clampedStart = $itemStart->greaterThan($yearStart) ? $itemStart : $yearStart;
            $clampedEnd = $itemEnd->lessThan($yearEnd) ? $itemEnd : $yearEnd;

            foreach (CarbonPeriod::create($clampedStart, $clampedEnd) as $day) {
                $itemsByDate[$day->toDateString()][] = $item;
            }

            $allHighlights[] = $item;
        }

        usort($allHighlights, static function (array $a, array $b): int {
            $aDate = $a['extendedProps']['startDate'] ?? $a['start'];
            $bDate = $b['extendedProps']['startDate'] ?? $b['start'];

            return strcmp((string) $aDate, (string) $bDate);
        });

        $months = [];
        $totalDays = 0;
        $totalSundays = 0;
        $totalHolidays = 0;
        $totalWorking = 0;

        for ($month = 1; $month <= 12; $month++) {
            $monthStart = Carbon::createFromDate($year, $month, 1)->startOfMonth();
            $monthEnd = $monthStart->copy()->endOfMonth();
            $gridStart = $monthStart->copy()->startOfWeek(CarbonInterface::SUNDAY);
            $gridEnd = $monthEnd->copy()->endOfWeek(CarbonInterface::SATURDAY);

            $weeks = [];
            $currentWeek = [];
            $monthEventKeys = [];

            foreach (CarbonPeriod::create($gridStart, $gridEnd) as $day) {
                $dateStr = $day->toDateString();
                $inMonth = $day->month === $month;
                $dayEvents = $inMonth ? ($itemsByDate[$dateStr] ?? []) : [];

                foreach ($dayEvents as $ev) {
                    $monthEventKeys[$ev['id'] ?? $ev['title']] = true;
                }

                $isHoliday = $inMonth && collect($dayEvents)->contains(
                    static fn (array $ev): bool => (bool) ($ev['extendedProps']['isHoliday'] ?? false)
                );

                $currentWeek[] = [
                    'date_string' => $dateStr,
                    'day_number' => $day->day,
                    'in_month' => $inMonth,
                    'is_sunday' => $day->isSunday(),
                    'is_today' => $day->isToday(),
                    'is_holiday' => $isHoliday,
                    'events' => $dayEvents,
                ];

                if (count($currentWeek) === 7) {
                    $weeks[] = $currentWeek;
                    $currentWeek = [];
                }
            }

            $monthSummary = $this->getMonthSummary($year, $month, $summaryClassId);
            $totalDays += $monthSummary['total_days'];
            $totalSundays += $monthSummary['sundays'];
            $totalHolidays += $monthSummary['holiday_days'];
            $totalWorking += $monthSummary['working_days'];

            $months[$month] = [
                'month' => $month,
                'month_name' => $monthStart->format('F'),
                'month_short' => $monthStart->format('M'),
                'weeks' => $weeks,
                'summary' => $monthSummary,
                'events_count' => count($monthEventKeys),
            ];
        }

        return [
            'year' => $year,
            'months' => $months,
            'highlights' => $allHighlights,
            'items_by_date' => $itemsByDate,
            'summary' => [
                'total_days' => $totalDays,
                'sundays' => $totalSundays,
                'holiday_days' => $totalHolidays,
                'working_days' => $totalWorking,
                'total_events' => count($allHighlights),
            ],
        ];
    }

    /**
     * Format an Exam model as a read-only FullCalendar overlay item.
     *
     * @return array<string, mixed>
     */
    protected function formatExamOverlay(Exam $exam): array
    {
        $startDate = $exam->start_date->toDateString();
        $endDate = ($exam->end_date ?? $exam->start_date)->toDateString();
        $fcEnd = Carbon::parse($endDate)->addDay()->toDateString();
        $typeLabel = strip_tags(Exam::typeLabels()[$exam->exam_type] ?? ucfirst($exam->exam_type));
        $typeShort = trim(explode('/', $typeLabel)[0]);
        $title = LocaleManager::localizedValue($exam, 'name', $exam->name);

        return [
            'id' => 'exam-'.$exam->id,
            'title' => "Exam: {$title}",
            'start' => $startDate,
            'end' => $fcEnd,
            'allDay' => true,
            'editable' => false,
            'startEditable' => false,
            'durationEditable' => false,
            'classNames' => ['fc-event-linked', 'fc-event-exam', 'bg-label-warning'],
            'extendedProps' => [
                'eventId' => null,
                'examId' => $exam->id,
                'source' => 'exam',
                'readonly' => true,
                'rawTitle' => $exam->name,
                'titleHi' => $exam->name_hi,
                'category' => SchoolEvent::CATEGORY_EXAM,
                'categoryLabel' => "Exam ({$typeShort})",
                'categoryIcon' => 'tabler-clipboard-list',
                'color' => 'warning',
                'colorHex' => '#ff9f43',
                'startDate' => $startDate,
                'endDate' => $endDate,
                'startTime' => null,
                'endTime' => null,
                'allDay' => true,
                'audienceType' => SchoolEvent::AUDIENCE_ALL,
                'audienceLabel' => 'Linked Exam Schedule',
                'targetClassIds' => [],
                'targetClassNames' => [],
                'location' => $exam->academicYear?->name ? "Session: {$exam->academicYear->name}" : null,
                'description' => $exam->description ?: ($exam->is_published ? 'Results published.' : 'Scheduled examination window (linked automatically from Exams).'),
                'isHoliday' => false,
                'isPublished' => true,
            ],
        ];
    }

    /**
     * Format an AcademicYear start/end boundary as a read-only milestone item.
     *
     * @return array<string, mixed>
     */
    protected function formatAcademicYearMilestone(AcademicYear $year, string $boundary): array
    {
        $date = $boundary === 'start' ? $year->start_date : $year->end_date;
        $dateStr = $date->toDateString();
        $fcEnd = $date->copy()->addDay()->toDateString();
        $label = $boundary === 'start'
            ? "Session Starts: {$year->name}"
            : "Session Ends: {$year->name}";

        return [
            'id' => "ay-{$boundary}-{$year->id}",
            'title' => $label,
            'start' => $dateStr,
            'end' => $fcEnd,
            'allDay' => true,
            'editable' => false,
            'startEditable' => false,
            'durationEditable' => false,
            'classNames' => ['fc-event-linked', 'fc-event-milestone', 'bg-label-primary'],
            'extendedProps' => [
                'eventId' => null,
                'academicYearId' => $year->id,
                'source' => 'academic_year',
                'readonly' => true,
                'rawTitle' => $label,
                'titleHi' => null,
                'category' => SchoolEvent::CATEGORY_SCHOOL_EVENT,
                'categoryLabel' => 'Academic Milestone',
                'categoryIcon' => 'tabler-flag',
                'color' => 'primary',
                'colorHex' => '#696cff',
                'startDate' => $dateStr,
                'endDate' => $dateStr,
                'startTime' => null,
                'endTime' => null,
                'allDay' => true,
                'audienceType' => SchoolEvent::AUDIENCE_ALL,
                'audienceLabel' => 'Everyone (Academic Session)',
                'targetClassIds' => [],
                'targetClassNames' => [],
                'location' => null,
                'description' => $year->description ?: ($boundary === 'start' ? "Opening day of academic year {$year->name}." : "Closing day of academic year {$year->name}."),
                'isHoliday' => false,
                'isPublished' => true,
            ],
        ];
    }

    protected function holidayQuery(?int $classId = null, bool $forStaff = false): Builder
    {
        return SchoolEvent::query()
            ->published()
            ->holidays()
            ->when($forStaff, function (Builder $q): void {
                $q->whereIn('audience_type', [SchoolEvent::AUDIENCE_ALL, SchoolEvent::AUDIENCE_STAFF]);
            }, function (Builder $q) use ($classId): void {
                $q->where(function (Builder $sub) use ($classId): void {
                    $sub->where('audience_type', '!=', SchoolEvent::AUDIENCE_CLASSES);

                    if ($classId !== null) {
                        $sub->orWhereHas('targetClasses', function (Builder $targetQuery) use ($classId): void {
                            $targetQuery->where('classes.id', $classId);
                        });
                    }
                });
            });
    }

    protected function parseDate(CarbonInterface|string $date): CarbonInterface
    {
        return $date instanceof CarbonInterface ? $date->copy() : Carbon::parse($date);
    }

    /**
     * Format a single date or inclusive date range cleanly for print & summary views.
     */
    public static function formatDateRangeLabel(
        CarbonInterface|string $start,
        CarbonInterface|string $end,
        bool $includeYear = false,
    ): string {
        $startDate = ($start instanceof CarbonInterface ? $start->copy() : Carbon::parse($start))->startOfDay();
        $endDate = ($end instanceof CarbonInterface ? $end->copy() : Carbon::parse($end))->startOfDay();

        if ($endDate->lessThan($startDate)) {
            $endDate = $startDate->copy();
        }

        if ($startDate->isSameDay($endDate)) {
            return $startDate->format($includeYear ? 'd M Y' : 'd M');
        }

        if ($startDate->isSameMonth($endDate)) {
            return $startDate->format('d').'–'.$endDate->format($includeYear ? 'd M Y' : 'd M');
        }

        if ($startDate->year === $endDate->year) {
            return $startDate->format('d M').' – '.$endDate->format($includeYear ? 'd M Y' : 'd M');
        }

        $format = $includeYear ? 'd M Y' : 'd M y';

        return $startDate->format($format).' – '.$endDate->format($format);
    }

    /**
     * Quick-read upcoming published events for dashboards.
     *
     * @param  list<int>|null  $classIds
     * @return Collection<int, SchoolEvent>
     */
    public function upcomingEvents(string $audience = 'staff', ?array $classIds = [], int $limit = 5): Collection
    {
        $today = now()->toDateString();

        return SchoolEvent::with('targetClasses:id,name')
            ->published()
            ->whereDate('end_date', '>=', $today)
            ->visibleToAudience($audience, $classIds)
            ->orderBy('start_date')
            ->orderBy('start_time')
            ->limit($limit)
            ->get();
    }
}
