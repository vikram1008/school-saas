<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\StudentProfile;
use App\Models\TimetableEntry;
use App\Models\TimetableSlot;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class TimetableService
{
    /**
     * Map normalized day slugs (monday..saturday) to numeric ISO weekday keys (1..6).
     *
     * @var array<string, int>
     */
    private const DAY_SLUG_TO_NUMBER = [
        'monday' => 1,
        'tuesday' => 2,
        'wednesday' => 3,
        'thursday' => 4,
        'friday' => 5,
        'saturday' => 6,
    ];

    /**
     * Map numeric ISO weekday keys (1..6) to lowercase day slugs.
     *
     * @var array<int, string>
     */
    private const DAY_NUMBER_TO_SLUG = [
        1 => 'monday',
        2 => 'tuesday',
        3 => 'wednesday',
        4 => 'thursday',
        5 => 'friday',
        6 => 'saturday',
    ];

    /**
     * Build the complete weekly and today's timetable schedule for a student.
     *
     * @return array{
     *     days: array<int, string>,
     *     day_slugs: array<int, string>,
     *     slots: Collection<int, TimetableSlot>,
     *     all_slots: Collection<int, TimetableSlot>,
     *     grid: array<int, array<int, TimetableEntry>>,
     *     entries_by_slug: Collection<string, Collection<int, TimetableEntry>>,
     *     rows_by_day: array<int, Collection<int, array{period_number: int, slot: ?TimetableSlot, entry: ?TimetableEntry, is_break: bool}>>,
     *     today_day_number: int,
     *     today_slug: string,
     *     today_schedule: Collection<int, array{period_number: int, slot: ?TimetableSlot, entry: ?TimetableEntry, is_break: bool}>,
     *     has_timetable: bool
     * }
     */
    public function getStudentWeeklySchedule(
        StudentProfile $student,
        ?AcademicYear $activeYear = null,
        ?CarbonInterface $referenceDate = null
    ): array {
        $activeYear ??= AcademicYear::active();
        $referenceDate ??= now();

        $days = TimetableSlot::dayLabels();
        $todayDayNumber = (int) $referenceDate->dayOfWeekIso;
        $todaySlug = strtolower($referenceDate->format('l'));

        if (! $student->class_id) {
            return $this->emptySchedule($days, $todayDayNumber, $todaySlug);
        }

        $rawSlots = TimetableSlot::where('class_id', $student->class_id)
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->when(
                $student->section_id,
                fn ($q) => $q->where(fn ($sq) => $sq->where('section_id', $student->section_id)->orWhereNull('section_id')),
                fn ($q) => $q->whereNull('section_id')
            )
            ->where('is_active', true)
            ->orderBy('period_number')
            ->get();

        $rawEntries = TimetableEntry::where('class_id', $student->class_id)
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->when(
                $student->section_id,
                fn ($q) => $q->where(fn ($sq) => $sq->where('section_id', $student->section_id)->orWhereNull('section_id')),
                fn ($q) => $q->whereNull('section_id')
            )
            ->with('teacher')
            ->get();

        // Prefer section-specific entries over class-wide entries for the same (day, period).
        $resolvedEntries = $this->resolveEntries($rawEntries, $student->section_id);
        $grid = [];
        $entriesBySlug = collect();

        foreach ($resolvedEntries as $entry) {
            $dayNumber = $this->normalizeDayNumber($entry->day_of_week);
            if ($dayNumber === null) {
                continue;
            }

            $entry->normalized_day = self::DAY_NUMBER_TO_SLUG[$dayNumber];
            $entry->normalized_day_number = $dayNumber;
            $grid[$entry->period_number][$dayNumber] = $entry;
        }

        // Resolve common slots (used in weekly print matrix) and day-specific overrides.
        $commonSlots = $this->resolveCommonSlots($rawSlots, $rawEntries, $student->section_id);
        $slotLookupByDayAndPeriod = $this->buildSlotLookup($rawSlots, $student->section_id);

        // Attach matching slot onto each entry so legacy views (e.g. student timetable) work seamlessly.
        foreach ($resolvedEntries as $entry) {
            $dayNum = $entry->normalized_day_number ?? null;
            $entry->slot = $dayNum !== null
                ? ($slotLookupByDayAndPeriod[$dayNum][$entry->period_number] ?? $commonSlots->get($entry->period_number))
                : $commonSlots->get($entry->period_number);
        }

        $entriesBySlug = $resolvedEntries
            ->filter(fn (TimetableEntry $entry): bool => isset($entry->normalized_day))
            ->groupBy('normalized_day');

        $rowsByDay = [];
        foreach (array_keys($days) as $dayNumber) {
            $rowsByDay[$dayNumber] = $this->buildDayRows(
                $dayNumber,
                $rawSlots,
                $commonSlots,
                $grid,
                $student->section_id
            );
        }

        $todaySchedule = $rowsByDay[$todayDayNumber] ?? collect();
        $hasTimetable = $resolvedEntries->isNotEmpty();

        return [
            'days' => $days,
            'day_slugs' => self::DAY_NUMBER_TO_SLUG,
            'slots' => $commonSlots->values(),
            'all_slots' => $rawSlots,
            'grid' => $grid,
            'entries_by_slug' => $entriesBySlug,
            'rows_by_day' => $rowsByDay,
            'today_day_number' => $todayDayNumber,
            'today_slug' => $todaySlug,
            'today_schedule' => $todaySchedule,
            'has_timetable' => $hasTimetable,
        ];
    }

    /**
     * Resolve the display label and teaching-period index for a slot number, excluding break slots.
     *
     * @param  Collection<int, TimetableSlot>  $slots
     * @return array{is_break: bool, teaching_number: ?int, short_label: string, full_label: string}
     */
    public function resolvePeriodLabel(Collection $slots, int $periodNumber, ?int $dayOfWeek = null): array
    {
        if ($slots->isEmpty()) {
            return [
                'is_break' => false,
                'teaching_number' => $periodNumber,
                'short_label' => 'P'.$periodNumber,
                'full_label' => 'Period '.$periodNumber,
            ];
        }

        $resolvedByPeriod = $this->resolveDaySlotsByPeriod($slots, $dayOfWeek);
        $targetSlot = $resolvedByPeriod[$periodNumber] ?? null;

        if (! $targetSlot) {
            return [
                'is_break' => false,
                'teaching_number' => $periodNumber,
                'short_label' => 'P'.$periodNumber,
                'full_label' => 'Period '.$periodNumber,
            ];
        }

        if ($targetSlot->is_break) {
            $breakLabel = $targetSlot->period_name ?: 'Break';

            return [
                'is_break' => true,
                'teaching_number' => null,
                'short_label' => $breakLabel,
                'full_label' => $breakLabel,
            ];
        }

        $teachingNumber = 0;
        foreach ($resolvedByPeriod as $num => $slot) {
            if (! $slot->is_break) {
                $teachingNumber++;
            }
            if ($num === $periodNumber) {
                break;
            }
        }

        $teachingNumber = max(1, $teachingNumber);

        return [
            'is_break' => false,
            'teaching_number' => $teachingNumber,
            'short_label' => 'P'.$teachingNumber,
            'full_label' => $targetSlot->period_name ?: ('Period '.$teachingNumber),
        ];
    }

    /**
     * Build the weekly teaching schedule for a staff member, including break visibility
     * and teaching-period numbering that excludes break slots.
     *
     * @return array{
     *     entries: Collection<int, TimetableEntry>,
     *     entries_count: int,
     *     grid: array<int, array<int, list<TimetableEntry>>>,
     *     periods: array<int, int>,
     *     all_periods: list<int>,
     *     schedule_rows: list<array{
     *         period_number: int,
     *         teaching_number: ?int,
     *         code: string,
     *         label: string,
     *         time_range: ?string,
     *         is_break: bool,
     *         break_days: array<int, bool>,
     *         break_day_labels: array<int, string>
     *     }>,
     *     busy_slots: list<string>,
     *     free_count: int,
     *     conflict_slots_count: int
     * }
     */
    public function buildTeacherWeeklySchedule(int $teacherId, ?AcademicYear $activeYear = null): array
    {
        $activeYear ??= AcademicYear::active();
        $days = TimetableSlot::dayLabels();

        $grid = [];
        $periods = [];
        $entries = collect();
        $busySlots = [];
        $conflictSlotsCount = 0;

        if ($activeYear) {
            $entries = TimetableEntry::with(['class', 'section'])
                ->where('academic_year_id', $activeYear->id)
                ->where('teacher_id', $teacherId)
                ->orderBy('period_number')
                ->orderBy('day_of_week')
                ->orderBy('class_id')
                ->orderBy('section_id')
                ->orderBy('id')
                ->get();

            foreach ($entries as $entry) {
                $grid[$entry->period_number][$entry->day_of_week][] = $entry;
                $periods[$entry->period_number] = $entry->period_number;
            }
            ksort($periods);
            ksort($grid);
        }

        foreach ($grid as $period => $dayEntries) {
            foreach ($dayEntries as $day => $cellEntries) {
                if ($cellEntries !== []) {
                    $busySlots[] = "{$day}-{$period}";
                    if (count($cellEntries) > 1) {
                        $conflictSlotsCount++;
                    }
                }
            }
        }

        $teacherSlots = $activeYear
            ? $this->loadSlotsForTeacherEntries($activeYear->id, $entries)
            : collect();

        $scheduleRows = [];
        $allPeriods = [];

        if ($teacherSlots->isNotEmpty()) {
            $periodNumbers = $teacherSlots->pluck('period_number')
                ->merge(array_keys($grid))
                ->map(fn ($num): int => (int) $num)
                ->unique()
                ->sort()
                ->values();

            $teachingCounter = 0;

            foreach ($periodNumbers as $periodNumber) {
                $allPeriods[] = $periodNumber;
                $periodSlots = $teacherSlots->where('period_number', $periodNumber)->values();
                $repSlot = $this->pickRepresentativeSlot($periodSlots);
                $hasAnyEntry = ! empty($grid[$periodNumber]);

                $isRowBreak = $periodSlots->isNotEmpty()
                    && $periodSlots->every(fn (TimetableSlot $slot): bool => (bool) $slot->is_break)
                    && ! $hasAnyEntry;

                $breakDays = [];
                $breakDayLabels = [];
                foreach (array_keys($days) as $dayNum) {
                    if ($isRowBreak) {
                        $breakDays[$dayNum] = true;
                        $breakDayLabels[$dayNum] = $repSlot?->period_name ?: 'Break';

                        continue;
                    }

                    if (! empty($grid[$periodNumber][$dayNum])) {
                        $breakDays[$dayNum] = false;

                        continue;
                    }

                    $daySlots = $this->slotsForDayInPeriod($periodSlots, $dayNum);
                    if ($daySlots->isNotEmpty() && $daySlots->every(fn (TimetableSlot $slot): bool => (bool) $slot->is_break)) {
                        $breakDays[$dayNum] = true;
                        $breakDayLabels[$dayNum] = $daySlots->first()->period_name ?: 'Break';
                    } else {
                        $breakDays[$dayNum] = false;
                    }
                }

                $teachingNumber = null;
                if ($isRowBreak) {
                    $code = 'Break';
                    $label = $repSlot?->period_name ?: 'Break';
                } else {
                    $teachingCounter++;
                    $teachingNumber = $teachingCounter;
                    $code = 'P'.$teachingCounter;
                    $label = $repSlot?->period_name ?: ('Period '.$teachingCounter);
                }

                $timeRange = ($repSlot && $repSlot->start_time && $repSlot->end_time)
                    ? TimetableSlot::formatDisplayTime($repSlot->start_time).' – '.TimetableSlot::formatDisplayTime($repSlot->end_time)
                    : null;

                $scheduleRows[] = [
                    'period_number' => $periodNumber,
                    'teaching_number' => $teachingNumber,
                    'code' => $code,
                    'label' => $label,
                    'time_range' => $timeRange,
                    'is_break' => $isRowBreak,
                    'break_days' => $breakDays,
                    'break_day_labels' => $breakDayLabels,
                ];
            }
        } else {
            $maxPeriod = max(8, (int) ($entries->max('period_number') ?? 0));
            $allPeriods = range(1, $maxPeriod);

            foreach ($allPeriods as $periodNumber) {
                $breakDays = [];
                foreach (array_keys($days) as $dayNum) {
                    $breakDays[$dayNum] = false;
                }

                $scheduleRows[] = [
                    'period_number' => $periodNumber,
                    'teaching_number' => $periodNumber,
                    'code' => 'P'.$periodNumber,
                    'label' => 'Period '.$periodNumber,
                    'time_range' => null,
                    'is_break' => false,
                    'break_days' => $breakDays,
                    'break_day_labels' => [],
                ];
            }
        }

        $totalTeachingCells = 0;
        foreach ($scheduleRows as $row) {
            if ($row['is_break']) {
                continue;
            }
            foreach (array_keys($days) as $dayNum) {
                if (! ($row['break_days'][$dayNum] ?? false)) {
                    $totalTeachingCells++;
                }
            }
        }

        $freeCount = max(0, $totalTeachingCells - count($busySlots));

        return [
            'entries' => $entries,
            'entries_count' => $entries->count(),
            'grid' => $grid,
            'periods' => $periods,
            'all_periods' => $allPeriods,
            'schedule_rows' => $scheduleRows,
            'busy_slots' => $busySlots,
            'free_count' => $freeCount,
            'conflict_slots_count' => $conflictSlotsCount,
        ];
    }

    /**
     * Normalize day_of_week values (integer 1..6 or string 'monday'..'saturday') to integer 1..6.
     */
    public function normalizeDayNumber(int|string|null $day): ?int
    {
        if ($day === null || $day === '') {
            return null;
        }

        if (is_numeric($day)) {
            $num = (int) $day;

            return ($num >= 1 && $num <= 6) ? $num : null;
        }

        return self::DAY_SLUG_TO_NUMBER[strtolower(trim((string) $day))] ?? null;
    }

    /**
     * Resolve active slots keyed by period_number for a specific day (or all-days fallback).
     *
     * @param  Collection<int, TimetableSlot>  $slots
     * @return array<int, TimetableSlot>
     */
    private function resolveDaySlotsByPeriod(Collection $slots, ?int $dayOfWeek): array
    {
        $filtered = $slots->filter(function (TimetableSlot $slot) use ($dayOfWeek): bool {
            if (! $slot->is_active) {
                return false;
            }

            if ($dayOfWeek === null) {
                return true;
            }

            return $slot->day_of_week === null || (int) $slot->day_of_week === $dayOfWeek;
        })->sortBy(function (TimetableSlot $slot) use ($dayOfWeek): array {
            $dayPriority = ($dayOfWeek !== null && (int) $slot->day_of_week === $dayOfWeek)
                ? 0
                : ($slot->day_of_week === null ? 1 : 2);
            $sectionPriority = $slot->section_id !== null ? 0 : 1;

            return [(int) $slot->period_number, $dayPriority, $sectionPriority, $slot->id];
        });

        $byPeriod = [];
        foreach ($filtered as $slot) {
            $periodNum = (int) $slot->period_number;
            if (! isset($byPeriod[$periodNum])) {
                $byPeriod[$periodNum] = $slot;
            }
        }

        ksort($byPeriod);

        return $byPeriod;
    }

    /**
     * Load active bell slots for the classes/sections a teacher is scheduled in (with year-wide fallback).
     *
     * @param  Collection<int, TimetableEntry>  $entries
     * @return Collection<int, TimetableSlot>
     */
    private function loadSlotsForTeacherEntries(int $academicYearId, Collection $entries): Collection
    {
        if ($entries->isEmpty()) {
            return collect();
        }

        $scopes = $entries
            ->map(fn (TimetableEntry $e): array => [
                'class_id' => (int) $e->class_id,
                'section_id' => $e->section_id ? (int) $e->section_id : null,
            ])
            ->unique(fn (array $s): string => $s['class_id'].'|'.($s['section_id'] ?? 'all'))
            ->values();

        $classIds = $scopes->pluck('class_id')->unique()->values();

        $rawSlots = TimetableSlot::where('academic_year_id', $academicYearId)
            ->whereIn('class_id', $classIds)
            ->where('is_active', true)
            ->orderBy('period_number')
            ->orderBy('day_of_week')
            ->orderBy('id')
            ->get();

        if ($rawSlots->isEmpty()) {
            return TimetableSlot::where('academic_year_id', $academicYearId)
                ->where('is_active', true)
                ->orderBy('period_number')
                ->orderBy('day_of_week')
                ->orderBy('id')
                ->get();
        }

        $resolved = collect();
        foreach ($scopes as $scope) {
            $classSlots = $rawSlots->where('class_id', $scope['class_id']);
            if ($scope['section_id'] !== null) {
                $sectionSlots = $classSlots->where('section_id', $scope['section_id']);
                $chosen = $sectionSlots->isNotEmpty()
                    ? $sectionSlots
                    : $classSlots->whereNull('section_id');
            } else {
                $chosen = $classSlots->whereNull('section_id');
                if ($chosen->isEmpty()) {
                    $chosen = $classSlots;
                }
            }
            $resolved = $resolved->merge($chosen);
        }

        return $resolved->unique('id')->values();
    }

    /**
     * Pick a deterministic representative slot for a given period_number.
     *
     * @param  Collection<int, TimetableSlot>  $periodSlots
     */
    private function pickRepresentativeSlot(Collection $periodSlots): ?TimetableSlot
    {
        return $periodSlots
            ->sortBy(fn (TimetableSlot $slot): array => [
                $slot->day_of_week === null ? 0 : 1,
                $slot->is_break ? 0 : 1,
                $slot->id,
            ])
            ->first();
    }

    /**
     * Resolve effective slots per class for a specific day within a period_number group.
     *
     * @param  Collection<int, TimetableSlot>  $periodSlots
     * @return Collection<int, TimetableSlot>
     */
    private function slotsForDayInPeriod(Collection $periodSlots, int $dayNum): Collection
    {
        return $periodSlots
            ->filter(fn (TimetableSlot $slot): bool => $slot->day_of_week === null || (int) $slot->day_of_week === $dayNum)
            ->sortBy(fn (TimetableSlot $slot): array => [
                (int) $slot->day_of_week === $dayNum ? 0 : 1,
                $slot->section_id !== null ? 0 : 1,
                $slot->id,
            ])
            ->unique(fn (TimetableSlot $slot): string => $slot->class_id.'|'.($slot->section_id ?? 'all'))
            ->values();
    }

    /**
     * @param  Collection<int, TimetableEntry>  $rawEntries
     * @return Collection<int, TimetableEntry>
     */
    private function resolveEntries(Collection $rawEntries, ?int $sectionId): Collection
    {
        $resolved = [];

        foreach ($rawEntries as $entry) {
            $dayNumber = $this->normalizeDayNumber($entry->day_of_week);
            if ($dayNumber === null) {
                continue;
            }

            $key = "{$dayNumber}-{$entry->period_number}";
            $existing = $resolved[$key] ?? null;

            if (! $existing || ($sectionId && (int) $entry->section_id === (int) $sectionId && $existing->section_id === null)) {
                $resolved[$key] = $entry;
            }
        }

        return collect(array_values($resolved));
    }

    /**
     * Resolve one representative slot per period number (keyed by period_number),
     * synthesizing fallback slots if entries exist without configured TimetableSlot rows.
     *
     * @param  Collection<int, TimetableSlot>  $rawSlots
     * @param  Collection<int, TimetableEntry>  $rawEntries
     * @return Collection<int, TimetableSlot>
     */
    private function resolveCommonSlots(Collection $rawSlots, Collection $rawEntries, ?int $sectionId): Collection
    {
        $common = [];

        // Sort so section-specific and all-days slots take priority in deterministic order.
        $sorted = $rawSlots->sortBy(function (TimetableSlot $slot) use ($sectionId): array {
            $sectionPriority = ($sectionId && (int) $slot->section_id === (int) $sectionId) ? 0 : 1;
            $dayPriority = $slot->day_of_week === null ? 0 : 1;

            return [$slot->period_number, $sectionPriority, $dayPriority, $slot->id];
        });

        foreach ($sorted as $slot) {
            if (! isset($common[$slot->period_number])) {
                $common[$slot->period_number] = $slot;
            }
        }

        // Fallback virtual slots for any entry whose period_number lacks a TimetableSlot row.
        foreach ($rawEntries as $entry) {
            if (! isset($common[$entry->period_number])) {
                $fallback = new TimetableSlot([
                    'academic_year_id' => $entry->academic_year_id,
                    'class_id' => $entry->class_id,
                    'section_id' => $entry->section_id,
                    'period_number' => $entry->period_number,
                    'period_name' => 'Period '.$entry->period_number,
                    'start_time' => '',
                    'end_time' => '',
                    'is_break' => false,
                    'is_active' => true,
                ]);
                $common[$entry->period_number] = $fallback;
            }
        }

        ksort($common);

        return collect($common);
    }

    /**
     * Build lookup map: [dayNumber][periodNumber] => TimetableSlot (preferring day-specific and section-specific).
     *
     * @param  Collection<int, TimetableSlot>  $rawSlots
     * @return array<int, array<int, TimetableSlot>>
     */
    private function buildSlotLookup(Collection $rawSlots, ?int $sectionId): array
    {
        $lookup = [];

        foreach (array_keys(TimetableSlot::dayLabels()) as $dayNumber) {
            $daySlots = $rawSlots->filter(
                fn (TimetableSlot $slot): bool => $slot->day_of_week === null || (int) $slot->day_of_week === $dayNumber
            )->sortBy(function (TimetableSlot $slot) use ($dayNumber, $sectionId): array {
                $dayPriority = ((int) $slot->day_of_week === $dayNumber) ? 0 : 1;
                $sectionPriority = ($sectionId && (int) $slot->section_id === (int) $sectionId) ? 0 : 1;

                return [$slot->period_number, $dayPriority, $sectionPriority, $slot->id];
            });

            foreach ($daySlots as $slot) {
                if (! isset($lookup[$dayNumber][$slot->period_number])) {
                    $lookup[$dayNumber][$slot->period_number] = $slot;
                }
            }
        }

        return $lookup;
    }

    /**
     * Build ordered rows (teaching periods + breaks) for a single day.
     *
     * @param  Collection<int, TimetableSlot>  $rawSlots
     * @param  Collection<int, TimetableSlot>  $commonSlots
     * @param  array<int, array<int, TimetableEntry>>  $grid
     * @return Collection<int, array{period_number: int, slot: ?TimetableSlot, entry: ?TimetableEntry, is_break: bool}>
     */
    private function buildDayRows(
        int $dayNumber,
        Collection $rawSlots,
        Collection $commonSlots,
        array $grid,
        ?int $sectionId
    ): Collection {
        $daySlots = $rawSlots->filter(
            fn (TimetableSlot $slot): bool => $slot->day_of_week === null || (int) $slot->day_of_week === $dayNumber
        )->sortBy(function (TimetableSlot $slot) use ($dayNumber, $sectionId): array {
            $dayPriority = ((int) $slot->day_of_week === $dayNumber) ? 0 : 1;
            $sectionPriority = ($sectionId && (int) $slot->section_id === (int) $sectionId) ? 0 : 1;

            return [$slot->period_number, $dayPriority, $sectionPriority, $slot->id];
        });

        $resolvedSlots = [];
        foreach ($daySlots as $slot) {
            if (! isset($resolvedSlots[$slot->period_number])) {
                $resolvedSlots[$slot->period_number] = $slot;
            }
        }

        $periodNumbers = collect(array_keys($resolvedSlots))
            ->merge(
                collect($grid)
                    ->filter(fn (array $dayMap): bool => isset($dayMap[$dayNumber]))
                    ->keys()
            )
            ->unique()
            ->sort()
            ->values();

        $dayHasEntries = collect($grid)->contains(fn (array $dayMap): bool => isset($dayMap[$dayNumber]));

        // If the day has neither day-specific slots nor any scheduled entries, show empty day
        // instead of showing bare break rows on an off-day (like Saturday).
        $hasDaySpecificSlots = $rawSlots->contains(fn (TimetableSlot $slot): bool => (int) $slot->day_of_week === $dayNumber);
        if (! $dayHasEntries && ! $hasDaySpecificSlots) {
            return collect();
        }

        return $periodNumbers->map(function (int $periodNumber) use ($resolvedSlots, $commonSlots, $grid, $dayNumber): array {
            $slot = $resolvedSlots[$periodNumber] ?? $commonSlots->get($periodNumber);
            $entry = $grid[$periodNumber][$dayNumber] ?? null;
            $isBreak = (bool) ($slot?->is_break && ! $entry);

            return [
                'period_number' => $periodNumber,
                'slot' => $slot,
                'entry' => $entry,
                'is_break' => $isBreak,
            ];
        })->sortBy(function (array $row): array {
            $startMinutes = TimetableSlot::toMinutes($row['slot']?->start_time);

            return [$startMinutes ?? PHP_INT_MAX, $row['period_number']];
        })->values();
    }

    /**
     * @param  array<int, string>  $days
     * @return array{
     *     days: array<int, string>,
     *     day_slugs: array<int, string>,
     *     slots: Collection<int, TimetableSlot>,
     *     all_slots: Collection<int, TimetableSlot>,
     *     grid: array<int, array<int, TimetableEntry>>,
     *     entries_by_slug: Collection<string, Collection<int, TimetableEntry>>,
     *     rows_by_day: array<int, Collection<int, array{period_number: int, slot: ?TimetableSlot, entry: ?TimetableEntry, is_break: bool}>>,
     *     today_day_number: int,
     *     today_slug: string,
     *     today_schedule: Collection<int, array{period_number: int, slot: ?TimetableSlot, entry: ?TimetableEntry, is_break: bool}>,
     *     has_timetable: bool
     * }
     */
    private function emptySchedule(array $days, int $todayDayNumber, string $todaySlug): array
    {
        $rowsByDay = [];
        foreach (array_keys($days) as $dayNumber) {
            $rowsByDay[$dayNumber] = collect();
        }

        return [
            'days' => $days,
            'day_slugs' => self::DAY_NUMBER_TO_SLUG,
            'slots' => collect(),
            'all_slots' => collect(),
            'grid' => [],
            'entries_by_slug' => collect(),
            'rows_by_day' => $rowsByDay,
            'today_day_number' => $todayDayNumber,
            'today_slug' => $todaySlug,
            'today_schedule' => collect(),
            'has_timetable' => false,
        ];
    }
}
