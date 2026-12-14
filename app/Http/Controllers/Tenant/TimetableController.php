<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffProfile;
use App\Models\TimetableEntry;
use App\Models\TimetableSlot;
use App\Services\StaffAccessScope;
use App\Services\TimetableService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TimetableController extends Controller
{
    use TenantAuthorization;

    // ─── Slot Management ────────────────────────────────────────────

    public function slots(Request $request): View
    {
        $this->tenantUser()->authorizePermission('can_manage_timetable');

        $activeYear = AcademicYear::active();
        $classes = $activeYear
            ? SchoolClass::with('sections')
                ->where('academic_year_id', $activeYear->id)
                ->orderBy('order')
                ->get()
            : collect();

        $selectedClass = $request->filled('class_id')
            ? $classes->firstWhere('id', (int) $request->class_id)
            : null;
        $classId = $selectedClass?->id;

        $sections = $selectedClass
            ? $selectedClass->sections->sortBy('order')->values()
            : collect();

        $selectedSection = $request->filled('section_id')
            ? $sections->firstWhere('id', (int) $request->section_id)
            : null;
        $sectionId = $selectedSection?->id;

        $slots = ($classId && $activeYear)
            ? TimetableSlot::with('section')
                ->where('academic_year_id', $activeYear->id)
                ->where('class_id', $classId)
                ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
                ->orderBy('period_number')
                ->orderBy('day_of_week')
                ->get()
            : collect();

        $slotCountsByClass = $activeYear
            ? TimetableSlot::where('academic_year_id', $activeYear->id)
                ->selectRaw('class_id, COUNT(*) as aggregate')
                ->groupBy('class_id')
                ->pluck('aggregate', 'class_id')
            : collect();

        $copySources = ($activeYear && $classId)
            ? $this->buildCopySources($activeYear->id, $classes, $classId, $sectionId)
            : collect();

        $diagnostics = $this->analyzeSlots($slots);
        $smartDefaults = $this->computeSmartSlotDefaults($slots);
        $templates = TimetableSlot::templates();

        return view('tenant.timetable.slots', compact(
            'activeYear',
            'classes',
            'sections',
            'selectedClass',
            'selectedSection',
            'slots',
            'classId',
            'sectionId',
            'slotCountsByClass',
            'copySources',
            'diagnostics',
            'smartDefaults',
            'templates'
        ));
    }

    public function storeSlot(Request $request): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_timetable');

        $validated = $request->validate([
            'academic_year_id' => ['required', 'exists:tenant.academic_years,id'],
            'class_id' => ['required', 'exists:tenant.classes,id'],
            'section_id' => ['nullable', 'exists:tenant.sections,id'],
            'period_number' => ['required', 'integer', 'min:1', 'max:15'],
            'period_name' => ['required', 'string', 'max:50'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'day_of_week' => ['nullable', 'integer', 'between:1,6'],
            'is_break' => ['nullable', 'boolean'],
        ], [
            'end_time.after' => 'End time must be later than start time.',
        ]);

        $sectionId = $validated['section_id'] ?? null;
        $dayOfWeek = $validated['day_of_week'] ?? null;

        TimetableSlot::updateOrCreate(
            [
                'academic_year_id' => $validated['academic_year_id'],
                'class_id' => $validated['class_id'],
                'section_id' => $sectionId ?: null,
                'period_number' => $validated['period_number'],
                'day_of_week' => $dayOfWeek ?: null,
            ],
            [
                'period_name' => trim($validated['period_name']),
                'start_time' => $validated['start_time'],
                'end_time' => $validated['end_time'],
                'is_break' => $request->boolean('is_break'),
                'is_active' => true,
            ]
        );

        return redirect()
            ->route('tenant.timetable.slots', array_filter([
                'class_id' => $validated['class_id'],
                'section_id' => $sectionId,
            ]))
            ->with('success', 'Period slot saved.');
    }

    public function updateSlot(Request $request, TimetableSlot $slot): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_timetable');

        $validated = $request->validate([
            'period_number' => ['required', 'integer', 'min:1', 'max:15'],
            'period_name' => ['required', 'string', 'max:50'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'day_of_week' => ['nullable', 'integer', 'between:1,6'],
            'is_break' => ['nullable', 'boolean'],
            'redirect_section_id' => ['nullable', 'integer'],
        ], [
            'end_time.after' => 'End time must be later than start time.',
        ]);

        $dayOfWeek = $validated['day_of_week'] ?? null;

        $duplicateExists = TimetableSlot::where('academic_year_id', $slot->academic_year_id)
            ->where('class_id', $slot->class_id)
            ->when(
                $slot->section_id,
                fn ($q) => $q->where('section_id', $slot->section_id),
                fn ($q) => $q->whereNull('section_id')
            )
            ->where('period_number', $validated['period_number'])
            ->when(
                $dayOfWeek,
                fn ($q) => $q->where('day_of_week', $dayOfWeek),
                fn ($q) => $q->whereNull('day_of_week')
            )
            ->where('id', '!=', $slot->id)
            ->exists();

        if ($duplicateExists) {
            return back()
                ->withInput()
                ->withErrors([
                    'period_number' => 'Another slot already exists for that period number and day scope. Edit or delete it first.',
                ]);
        }

        $slot->update([
            'period_number' => $validated['period_number'],
            'period_name' => trim($validated['period_name']),
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'day_of_week' => $dayOfWeek ?: null,
            'is_break' => $request->boolean('is_break'),
        ]);

        $redirectSectionId = $request->filled('redirect_section_id')
            ? $request->integer('redirect_section_id')
            : $slot->section_id;

        return redirect()
            ->route('tenant.timetable.slots', array_filter([
                'class_id' => $slot->class_id,
                'section_id' => $redirectSectionId,
            ]))
            ->with('success', 'Period slot updated.');
    }

    public function applyTemplate(Request $request): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_timetable');

        $templates = TimetableSlot::templates();

        $validated = $request->validate([
            'academic_year_id' => ['required', 'exists:tenant.academic_years,id'],
            'class_id' => ['required', 'exists:tenant.classes,id'],
            'section_id' => ['nullable', 'exists:tenant.sections,id'],
            'template' => ['required', 'string', Rule::in(array_keys($templates))],
            'replace_existing' => ['nullable', 'boolean'],
        ]);

        $template = $templates[$validated['template']];
        $sectionId = $validated['section_id'] ?? null;
        $replaceExisting = $request->boolean('replace_existing');

        DB::connection('tenant')->transaction(function () use ($validated, $sectionId, $template, $replaceExisting): void {
            if ($replaceExisting) {
                TimetableSlot::where('academic_year_id', $validated['academic_year_id'])
                    ->where('class_id', $validated['class_id'])
                    ->when(
                        $sectionId,
                        fn ($q) => $q->where('section_id', $sectionId),
                        fn ($q) => $q->whereNull('section_id')
                    )
                    ->delete();
            }

            foreach ($template['slots'] as $item) {
                TimetableSlot::updateOrCreate(
                    [
                        'academic_year_id' => $validated['academic_year_id'],
                        'class_id' => $validated['class_id'],
                        'section_id' => $sectionId ?: null,
                        'period_number' => $item['number'],
                        'day_of_week' => null,
                    ],
                    [
                        'period_name' => $item['name'],
                        'start_time' => $item['start'],
                        'end_time' => $item['end'],
                        'is_break' => $item['is_break'],
                        'is_active' => true,
                    ]
                );
            }
        });

        $slotCount = count($template['slots']);

        return redirect()
            ->route('tenant.timetable.slots', array_filter([
                'class_id' => $validated['class_id'],
                'section_id' => $sectionId,
            ]))
            ->with('success', "Applied \"{$template['label']}\" ({$slotCount} slots saved).");
    }

    public function copySlots(Request $request): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_timetable');

        $validated = $request->validate([
            'academic_year_id' => ['required', 'exists:tenant.academic_years,id'],
            'source_class_id' => ['required', 'exists:tenant.classes,id'],
            'source_section_id' => ['nullable', 'exists:tenant.sections,id'],
            'target_class_id' => ['required', 'exists:tenant.classes,id'],
            'target_section_id' => ['nullable', 'exists:tenant.sections,id'],
            'replace_existing' => ['nullable', 'boolean'],
        ]);

        $sourceSectionId = $validated['source_section_id'] ?? null;
        $targetSectionId = $validated['target_section_id'] ?? null;

        if (
            (int) $validated['source_class_id'] === (int) $validated['target_class_id']
            && (int) ($sourceSectionId ?? 0) === (int) ($targetSectionId ?? 0)
        ) {
            return back()->withErrors(['source_class_id' => 'Choose a different source class or section to copy from.']);
        }

        $sourceSlots = TimetableSlot::where('academic_year_id', $validated['academic_year_id'])
            ->where('class_id', $validated['source_class_id'])
            ->when(
                $sourceSectionId,
                fn ($q) => $q->where('section_id', $sourceSectionId),
                fn ($q) => $q->whereNull('section_id')
            )
            ->orderBy('period_number')
            ->orderBy('day_of_week')
            ->get();

        if ($sourceSlots->isEmpty()) {
            return back()->withErrors(['source_class_id' => 'No slots found in the selected source class/section.']);
        }

        $replaceExisting = $request->boolean('replace_existing');

        DB::connection('tenant')->transaction(function () use ($validated, $targetSectionId, $sourceSlots, $replaceExisting): void {
            if ($replaceExisting) {
                TimetableSlot::where('academic_year_id', $validated['academic_year_id'])
                    ->where('class_id', $validated['target_class_id'])
                    ->when(
                        $targetSectionId,
                        fn ($q) => $q->where('section_id', $targetSectionId),
                        fn ($q) => $q->whereNull('section_id')
                    )
                    ->delete();
            }

            foreach ($sourceSlots as $sourceSlot) {
                TimetableSlot::updateOrCreate(
                    [
                        'academic_year_id' => $validated['academic_year_id'],
                        'class_id' => $validated['target_class_id'],
                        'section_id' => $targetSectionId ?: null,
                        'period_number' => $sourceSlot->period_number,
                        'day_of_week' => $sourceSlot->day_of_week,
                    ],
                    [
                        'period_name' => $sourceSlot->period_name,
                        'start_time' => $sourceSlot->start_time,
                        'end_time' => $sourceSlot->end_time,
                        'is_break' => $sourceSlot->is_break,
                        'is_active' => $sourceSlot->is_active,
                    ]
                );
            }
        });

        return redirect()
            ->route('tenant.timetable.slots', array_filter([
                'class_id' => $validated['target_class_id'],
                'section_id' => $targetSectionId,
            ]))
            ->with('success', "Copied {$sourceSlots->count()} period slots successfully.");
    }

    public function clearSlots(Request $request): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_timetable');

        $validated = $request->validate([
            'academic_year_id' => ['required', 'exists:tenant.academic_years,id'],
            'class_id' => ['required', 'exists:tenant.classes,id'],
            'section_id' => ['nullable', 'exists:tenant.sections,id'],
        ]);

        $sectionId = $validated['section_id'] ?? null;

        $deletedCount = TimetableSlot::where('academic_year_id', $validated['academic_year_id'])
            ->where('class_id', $validated['class_id'])
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
            ->delete();

        return redirect()
            ->route('tenant.timetable.slots', array_filter([
                'class_id' => $validated['class_id'],
                'section_id' => $sectionId,
            ]))
            ->with('success', "Cleared {$deletedCount} period slot(s).");
    }

    public function destroySlot(Request $request, TimetableSlot $slot): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_timetable');

        $classId = $request->filled('class_id') ? $request->integer('class_id') : $slot->class_id;
        $sectionId = $request->filled('section_id') ? $request->integer('section_id') : $slot->section_id;
        $slot->delete();

        return redirect()
            ->route('tenant.timetable.slots', array_filter([
                'class_id' => $classId,
                'section_id' => $sectionId,
            ]))
            ->with('success', 'Slot deleted.');
    }

    /**
     * Build copyable class/section scopes from existing slots in the active year.
     *
     * @param  Collection<int, SchoolClass>  $classes
     * @return Collection<int, array{class_id: int, section_id: ?int, label: string, count: int}>
     */
    private function buildCopySources(int $academicYearId, Collection $classes, int $targetClassId, ?int $targetSectionId): Collection
    {
        $grouped = TimetableSlot::where('academic_year_id', $academicYearId)
            ->selectRaw('class_id, section_id, COUNT(*) as aggregate')
            ->groupBy('class_id', 'section_id')
            ->get();

        $classMap = $classes->keyBy('id');
        $sectionMap = $classes->flatMap->sections->keyBy('id');

        return $grouped
            ->filter(function ($row) use ($classMap, $targetClassId, $targetSectionId): bool {
                if (! $classMap->has($row->class_id)) {
                    return false;
                }

                return ! ((int) $row->class_id === $targetClassId && (int) ($row->section_id ?? 0) === (int) ($targetSectionId ?? 0));
            })
            ->map(function ($row) use ($classMap, $sectionMap): array {
                $class = $classMap->get($row->class_id);
                $section = $row->section_id ? $sectionMap->get($row->section_id) : null;
                $scopeLabel = $section ? "Section {$section->name}" : 'All Sections';

                return [
                    'class_id' => (int) $row->class_id,
                    'section_id' => $row->section_id ? (int) $row->section_id : null,
                    'label' => "{$class->name} · {$scopeLabel} ({$row->aggregate} slots)",
                    'count' => (int) $row->aggregate,
                ];
            })
            ->sortBy('label')
            ->values();
    }

    /**
     * Compute summary metrics, overlap IDs, and gap annotations for the rendered slot list.
     *
     * @param  Collection<int, TimetableSlot>  $slots
     * @return array{
     *     teaching_count: int,
     *     break_count: int,
     *     teaching_minutes: int,
     *     break_minutes: int,
     *     span_start: ?string,
     *     span_end: ?string,
     *     span_minutes: int,
     *     has_day_overrides: bool,
     *     overlap_ids: array<int, int>,
     *     gap_before: array<int, int>
     * }
     */
    private function analyzeSlots(Collection $slots): array
    {
        $teachingSlots = $slots->where('is_break', false);
        $breakSlots = $slots->where('is_break', true);

        $teachingMinutes = $teachingSlots->sum(fn (TimetableSlot $slot): int => $slot->durationMinutes());
        $breakMinutes = $breakSlots->sum(fn (TimetableSlot $slot): int => $slot->durationMinutes());

        $minStart = $slots->map(fn (TimetableSlot $slot): ?int => TimetableSlot::toMinutes($slot->start_time))
            ->filter(fn (?int $m): bool => $m !== null)
            ->min();
        $maxEnd = $slots->map(fn (TimetableSlot $slot): ?int => TimetableSlot::toMinutes($slot->end_time))
            ->filter(fn (?int $m): bool => $m !== null)
            ->max();

        $spanStartSlot = $minStart !== null
            ? $slots->first(fn (TimetableSlot $s): bool => TimetableSlot::toMinutes($s->start_time) === $minStart)
            : null;
        $spanEndSlot = $maxEnd !== null
            ? $slots->first(fn (TimetableSlot $s): bool => TimetableSlot::toMinutes($s->end_time) === $maxEnd)
            : null;

        $overlapIds = [];
        $slotList = $slots->values();
        $count = $slotList->count();

        for ($i = 0; $i < $count; $i++) {
            $a = $slotList[$i];
            $aStart = TimetableSlot::toMinutes($a->start_time);
            $aEnd = TimetableSlot::toMinutes($a->end_time);

            if ($aStart === null || $aEnd === null) {
                continue;
            }

            for ($j = $i + 1; $j < $count; $j++) {
                $b = $slotList[$j];
                if ((int) ($a->section_id ?? 0) !== (int) ($b->section_id ?? 0)) {
                    continue;
                }

                $sameDayScope = $a->day_of_week === null
                    || $b->day_of_week === null
                    || (int) $a->day_of_week === (int) $b->day_of_week;

                if (! $sameDayScope) {
                    continue;
                }

                // A specific-day slot with the same period_number intentionally overrides the All Days slot.
                if ((int) $a->period_number === (int) $b->period_number && $a->day_of_week !== $b->day_of_week) {
                    continue;
                }

                $bStart = TimetableSlot::toMinutes($b->start_time);
                $bEnd = TimetableSlot::toMinutes($b->end_time);

                if ($bStart === null || $bEnd === null) {
                    continue;
                }

                if ($aStart < $bEnd && $bStart < $aEnd) {
                    $overlapIds[$a->id] = $a->id;
                    $overlapIds[$b->id] = $b->id;
                }
            }
        }

        // Detect positive time gaps between consecutive common (All Days) slots.
        $gapBefore = [];
        $commonSlots = $slots
            ->filter(fn (TimetableSlot $s): bool => $s->day_of_week === null)
            ->sortBy(fn (TimetableSlot $s): int => TimetableSlot::toMinutes($s->start_time) ?? 0)
            ->values();

        $prevEnd = null;
        foreach ($commonSlots as $commonSlot) {
            $start = TimetableSlot::toMinutes($commonSlot->start_time);
            $end = TimetableSlot::toMinutes($commonSlot->end_time);

            if ($prevEnd !== null && $start !== null && $start > $prevEnd) {
                $gapBefore[$commonSlot->id] = $start - $prevEnd;
            }

            if ($end !== null && ($prevEnd === null || $end > $prevEnd)) {
                $prevEnd = $end;
            }
        }

        return [
            'teaching_count' => $teachingSlots->count(),
            'break_count' => $breakSlots->count(),
            'teaching_minutes' => $teachingMinutes,
            'break_minutes' => $breakMinutes,
            'span_start' => $spanStartSlot ? TimetableSlot::formatDisplayTime($spanStartSlot->start_time) : null,
            'span_end' => $spanEndSlot ? TimetableSlot::formatDisplayTime($spanEndSlot->end_time) : null,
            'span_minutes' => ($minStart !== null && $maxEnd !== null && $maxEnd > $minStart) ? ($maxEnd - $minStart) : 0,
            'has_day_overrides' => $slots->contains(fn (TimetableSlot $s): bool => $s->day_of_week !== null),
            'overlap_ids' => array_values($overlapIds),
            'gap_before' => $gapBefore,
        ];
    }

    /**
     * Suggest smart sequential defaults for the "Add Period Slot" form.
     *
     * @param  Collection<int, TimetableSlot>  $slots
     * @return array{period_number: int, period_name: string, start_time: string, end_time: string, duration: int}
     */
    private function computeSmartSlotDefaults(Collection $slots): array
    {
        $maxPeriod = (int) ($slots->max('period_number') ?? 0);
        $nextPeriod = min(15, $maxPeriod + 1);

        $latestSlot = $slots
            ->sortByDesc(fn (TimetableSlot $slot): int => TimetableSlot::toMinutes($slot->end_time) ?? -1)
            ->first();

        $lastTeachingSlot = $slots
            ->where('is_break', false)
            ->sortByDesc('period_number')
            ->first();

        $defaultDuration = $lastTeachingSlot && $lastTeachingSlot->durationMinutes() >= 10 && $lastTeachingSlot->durationMinutes() <= 180
            ? $lastTeachingSlot->durationMinutes()
            : 45;

        $startTime = $latestSlot?->end_time ?: '09:00';
        $startMinutes = TimetableSlot::toMinutes($startTime) ?? (9 * 60);

        if ($startMinutes >= (23 * 60 + 45)) {
            $startMinutes = 9 * 60;
            $startTime = '09:00';
        }

        $endMinutes = min(23 * 60 + 55, $startMinutes + $defaultDuration);
        $endTime = sprintf('%02d:%02d', intdiv($endMinutes, 60), $endMinutes % 60);

        return [
            'period_number' => $nextPeriod,
            'period_name' => 'Period '.$nextPeriod,
            'start_time' => substr($startTime, 0, 5),
            'end_time' => $endTime,
            'duration' => max(5, $endMinutes - $startMinutes),
        ];
    }

    // ─── Timetable Entry ────────────────────────────────────────────

    public function index(Request $request)
    {
        $this->tenantUser()->authorizePermission('can_manage_timetable');

        $activeYear = AcademicYear::active();
        $classes = $activeYear
            ? SchoolClass::where('academic_year_id', $activeYear->id)
                ->orderBy('order')->get()
            : collect();

        $classId = $request->class_id;
        $sectionId = $request->section_id;

        $sections = $classId
            ? Section::where('class_id', $classId)->orderBy('order')->get()
            : collect();

        $sectionId = ($sectionId && $sections->contains('id', (int) $sectionId))
            ? (int) $sectionId
            : ($sections->isNotEmpty() ? (int) $sections->first()->id : null);

        $teachers = StaffProfile::where('staff_type', 'teaching')
            ->where('status', 'active')
            ->orderBy('first_name')
            ->get();

        // Load slots and entries
        $slots = collect();
        $entries = collect();
        $grid = [];
        $entryConflicts = [];
        $conflictSummary = [];
        $otherSectionConflictCount = 0;

        if ($classId && $activeYear) {
            $slots = TimetableSlot::where('academic_year_id', $activeYear->id)
                ->where('class_id', $classId)
                ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId), fn ($q) => $q->whereNull('section_id'))
                ->where('is_active', true)
                ->orderBy('period_number')
                ->get();

            if ($sectionId && $slots->isEmpty()) {
                $slots = TimetableSlot::where('academic_year_id', $activeYear->id)
                    ->where('class_id', $classId)
                    ->whereNull('section_id')
                    ->where('is_active', true)
                    ->orderBy('period_number')
                    ->get();
            }

            $entries = TimetableEntry::with('teacher')
                ->where('academic_year_id', $activeYear->id)
                ->where('class_id', $classId)
                ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId), fn ($q) => $q->whereNull('section_id'))
                ->get();

            // Build grid: grid[period][day] = entry
            foreach ($entries as $entry) {
                $grid[$entry->period_number][$entry->day_of_week] = $entry;
            }

            // Detect teacher double-booking conflicts across the active academic year
            $classEntries = $sections->count() > 1
                ? TimetableEntry::with(['teacher', 'section'])
                    ->where('academic_year_id', $activeYear->id)
                    ->where('class_id', $classId)
                    ->whereNotNull('teacher_id')
                    ->get()
                : $entries->filter(fn (TimetableEntry $e): bool => $e->teacher_id !== null);

            $teacherIds = $classEntries->pluck('teacher_id')->filter()->unique()->values()->all();
            if ($teacherIds !== []) {
                $yearEntriesByTeacherSlot = TimetableEntry::with(['class', 'section'])
                    ->where('academic_year_id', $activeYear->id)
                    ->whereIn('teacher_id', $teacherIds)
                    ->get()
                    ->groupBy(fn (TimetableEntry $e): string => "{$e->teacher_id}|{$e->day_of_week}|{$e->period_number}");

                $dayLabels = TimetableSlot::dayLabels();

                foreach ($classEntries as $classEntry) {
                    $key = "{$classEntry->teacher_id}|{$classEntry->day_of_week}|{$classEntry->period_number}";
                    $clashes = $yearEntriesByTeacherSlot->get($key, collect())
                        ->filter(fn (TimetableEntry $other): bool => (int) $other->id !== (int) $classEntry->id)
                        ->values();

                    if ($clashes->isEmpty()) {
                        continue;
                    }

                    $isCurrentSection = $sectionId === null
                        ? $classEntry->section_id === null
                        : (int) $classEntry->section_id === $sectionId;

                    if (! $isCurrentSection) {
                        $otherSectionConflictCount++;

                        continue;
                    }

                    $clashItems = $clashes->map(fn (TimetableEntry $other): array => [
                        'label' => ($other->class?->name ?? 'Class').($other->section ? ' - '.$other->section->name : ''),
                        'class_id' => (int) $other->class_id,
                        'section_id' => $other->section_id ? (int) $other->section_id : null,
                    ])->all();

                    $periodMeta = app(TimetableService::class)->resolvePeriodLabel(
                        $slots,
                        (int) $classEntry->period_number,
                        (int) $classEntry->day_of_week
                    );

                    $entryConflicts[$classEntry->id] = $clashItems;
                    $conflictSummary[] = [
                        'day' => $dayLabels[$classEntry->day_of_week] ?? "Day {$classEntry->day_of_week}",
                        'period' => (int) $classEntry->period_number,
                        'period_label' => $periodMeta['short_label'],
                        'period_name' => $periodMeta['full_label'],
                        'is_break' => $periodMeta['is_break'],
                        'subject' => $classEntry->subject_name,
                        'teacher_id' => (int) $classEntry->teacher_id,
                        'teacher_name' => $classEntry->teacher?->full_name ?? 'Teacher',
                        'clashes' => collect($clashItems)->pluck('label')->implode(', '),
                    ];
                }
            }
        }

        $days = TimetableSlot::dayLabels();

        return view('tenant.timetable.index', compact(
            'activeYear', 'classes', 'sections', 'teachers',
            'slots', 'entries', 'grid', 'days',
            'classId', 'sectionId', 'entryConflicts', 'conflictSummary', 'otherSectionConflictCount'
        ));
    }

    public function saveEntry(Request $request)
    {
        $this->tenantUser()->authorizePermission('can_manage_timetable');

        $request->validate([
            'academic_year_id' => ['required', Rule::exists(AcademicYear::class, 'id')],
            'class_id' => ['required', Rule::exists(SchoolClass::class, 'id')],
            'day_of_week' => ['required', 'integer', 'min:1', 'max:6'],
            'period_number' => ['required', 'integer', 'min:1'],
            'subject_name' => ['required', 'string', 'max:100'],
        ]);

        // Conflict check — same teacher at same time
        $requestSectionId = $request->filled('section_id') ? (int) $request->section_id : null;
        $conflict = null;
        if ($request->teacher_id) {
            $conflict = TimetableEntry::with(['class', 'section'])
                ->where('academic_year_id', $request->academic_year_id)
                ->where('teacher_id', $request->teacher_id)
                ->where('day_of_week', $request->day_of_week)
                ->where('period_number', $request->period_number)
                ->where(function ($q) use ($request, $requestSectionId): void {
                    $q->where('class_id', '!=', $request->class_id);
                    if ($requestSectionId === null) {
                        $q->orWhereNotNull('section_id');
                    } else {
                        $q->orWhere(function ($sq) use ($requestSectionId): void {
                            $sq->whereNull('section_id')
                                ->orWhere('section_id', '!=', $requestSectionId);
                        });
                    }
                })
                ->first();

            if ($conflict) {
                $className = $conflict->class?->name
                    .($conflict->section ? ' '.$conflict->section->name : '');

                $targetSlots = TimetableSlot::where('academic_year_id', $request->academic_year_id)
                    ->where('class_id', $request->class_id)
                    ->when($requestSectionId, fn ($q) => $q->where('section_id', $requestSectionId), fn ($q) => $q->whereNull('section_id'))
                    ->where('is_active', true)
                    ->orderBy('period_number')
                    ->get();

                if ($requestSectionId && $targetSlots->isEmpty()) {
                    $targetSlots = TimetableSlot::where('academic_year_id', $request->academic_year_id)
                        ->where('class_id', $request->class_id)
                        ->whereNull('section_id')
                        ->where('is_active', true)
                        ->orderBy('period_number')
                        ->get();
                }

                $periodMeta = app(TimetableService::class)->resolvePeriodLabel(
                    $targetSlots,
                    (int) $request->period_number,
                    (int) $request->day_of_week
                );

                return response()->json([
                    'conflict' => true,
                    'message' => "Teacher already assigned to {$className} on "
                        .TimetableSlot::dayLabels()[$request->day_of_week]
                        .", {$periodMeta['full_label']}.",
                ], 422);
            }
        }

        $entry = TimetableEntry::updateOrCreate(
            [
                'academic_year_id' => $request->academic_year_id,
                'class_id' => $request->class_id,
                'section_id' => $request->section_id ?: null,
                'day_of_week' => $request->day_of_week,
                'period_number' => $request->period_number,
            ],
            [
                'subject_name' => $request->subject_name,
                'subject_name_hi' => $request->subject_name_hi,
                'teacher_id' => $request->teacher_id ?: null,
                'room_number' => $request->room_number,
            ]
        );

        $entry->load('teacher');

        return response()->json([
            'success' => true,
            'entry' => [
                'id' => $entry->id,
                'subject_name' => $entry->subject_name,
                'subject_name_hi' => $entry->subject_name_hi,
                'teacher' => $entry->teacher?->full_name,
                'room_number' => $entry->room_number,
            ],
        ]);
    }

    public function deleteEntry(TimetableEntry $entry)
    {
        $this->tenantUser()->authorizePermission('can_manage_timetable');

        $entry->delete();

        return response()->json(['success' => true]);
    }

    // ─── Teacher Timetable View ──────────────────────────────────────

    public function teacherView(Request $request)
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_timetable', 'can_manage_timetable');

        $scope = app(StaffAccessScope::class);
        $activeYear = AcademicYear::active();
        $canViewAllTeachers = ! $user->isStaff()
            || $user->hasPermission('can_manage_timetable')
            || $scope->hasSchoolWideAcademicAccess($user);

        $teachers = StaffProfile::where('staff_type', 'teaching')
            ->where('status', 'active')
            ->orderBy('first_name')
            ->get();

        $teacherId = $request->filled('teacher_id') ? (int) $request->teacher_id : null;
        if (! $canViewAllTeachers) {
            $ownTeacher = $teachers->firstWhere('user_id', $user->id);
            if ($teacherId && (! $ownTeacher || $teacherId !== (int) $ownTeacher->id)) {
                abort(403, 'You can only view your own timetable.');
            }
            $teacherId = $ownTeacher?->id;
            $teachers = $ownTeacher ? collect([$ownTeacher]) : collect();
        } elseif (! $teacherId && $user->isStaff()) {
            $teacherId = $teachers->firstWhere('user_id', $user->id)?->id;
        }
        $days = TimetableSlot::dayLabels();
        $schedule = $teacherId
            ? app(TimetableService::class)->buildTeacherWeeklySchedule($teacherId, $activeYear)
            : [
                'grid' => [],
                'periods' => [],
                'all_periods' => range(1, 8),
                'schedule_rows' => [],
                'busy_slots' => [],
                'free_count' => 0,
                'conflict_slots_count' => 0,
            ];

        $grid = $schedule['grid'];
        $periods = $schedule['periods'];
        $allPeriods = $schedule['all_periods'];
        $scheduleRows = $schedule['schedule_rows'];
        $busySlots = $schedule['busy_slots'];
        $freeCount = $schedule['free_count'];
        $conflictSlotsCount = $schedule['conflict_slots_count'];

        return view('tenant.timetable.teacher', compact(
            'teachers', 'teacherId', 'grid',
            'periods', 'days', 'activeYear', 'busySlots', 'allPeriods', 'scheduleRows', 'freeCount', 'conflictSlotsCount'
        ));
    }

    // ─── Print View ─────────────────────────────────────────────────

    public function print(Request $request)
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_timetable', 'can_manage_timetable');

        $scope = app(StaffAccessScope::class);
        $activeYear = AcademicYear::active();
        $classId = $request->filled('class_id') ? (int) $request->class_id : null;
        $sectionId = $scope->resolveSectionIdForClass($classId, $request->section_id);

        if ($classId && ! $user->hasPermission('can_manage_timetable') && ! $scope->hasSchoolWideAcademicAccess($user)) {
            if (! $scope->canAccessClassSection($user, $classId, $sectionId, false, $activeYear?->id)) {
                abort(403, 'You can only print timetables for your assigned classes.');
            }
        }

        $class = SchoolClass::find($classId);
        $section = Section::find($sectionId);

        $slots = TimetableSlot::where('academic_year_id', $activeYear?->id)
            ->where('class_id', $classId)
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId), fn ($q) => $q->whereNull('section_id'))
            ->where('is_active', true)
            ->orderBy('period_number')
            ->get();

        if ($sectionId && $slots->isEmpty()) {
            $slots = TimetableSlot::where('academic_year_id', $activeYear?->id)
                ->where('class_id', $classId)
                ->whereNull('section_id')
                ->where('is_active', true)
                ->orderBy('period_number')
                ->get();
        }

        $entries = TimetableEntry::with('teacher')
            ->where('academic_year_id', $activeYear?->id)
            ->where('class_id', $classId)
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
            ->get();

        $grid = [];
        foreach ($entries as $entry) {
            $grid[$entry->period_number][$entry->day_of_week] = $entry;
        }

        $days = TimetableSlot::dayLabels();

        return view('tenant.timetable.print', compact(
            'class', 'section', 'slots', 'grid', 'days', 'activeYear'
        ));
    }

    // ─── Ajax: Get teacher free slots ───────────────────────────────

    public function teacherFreeSlots(Request $request)
    {
        $this->tenantUser()->authorizePermission('can_manage_timetable');

        $activeYear = AcademicYear::active();
        if (! $activeYear || ! $request->teacher_id) {
            return response()->json([]);
        }

        $busySlots = TimetableEntry::where('academic_year_id', $activeYear->id)
            ->where('teacher_id', $request->teacher_id)
            ->get(['day_of_week', 'period_number'])
            ->map(fn ($e) => "{$e->day_of_week}-{$e->period_number}")
            ->toArray();

        return response()->json(['busy' => $busySlots]);
    }
}
