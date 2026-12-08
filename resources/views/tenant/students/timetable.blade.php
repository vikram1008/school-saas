@extends('layouts.tenant')

@section('title', 'Timetable - ' . ($student->full_name ?? $student->first_name))

@section('content')
@php
    use App\Models\TimetableSlot;

    $days = $schedule['days'] ?? TimetableSlot::dayLabels();
    $daySlugs = $schedule['day_slugs'] ?? [
        1 => 'monday',
        2 => 'tuesday',
        3 => 'wednesday',
        4 => 'thursday',
        5 => 'friday',
        6 => 'saturday',
    ];
    $slots = $schedule['slots'] ?? collect();
    $grid = $schedule['grid'] ?? [];
    $rowsByDay = $schedule['rows_by_day'] ?? [];
    $todayDayNumber = $schedule['today_day_number'] ?? now()->dayOfWeekIso;
    $hasTimetable = $schedule['has_timetable'] ?? (isset($entries) && $entries->isNotEmpty());
    $defaultDayNumber = array_key_exists($todayDayNumber, $days) ? $todayDayNumber : 1;

    $subjectColors = ['primary', 'info', 'success', 'warning', 'danger', 'secondary'];
    $getSubjectColor = function (?string $subjectName) use ($subjectColors): string {
        if (! $subjectName) {
            return 'secondary';
        }
        $hash = abs(crc32(strtolower(trim($subjectName))));

        return $subjectColors[$hash % count($subjectColors)];
    };

    $todayRows = $rowsByDay[$todayDayNumber] ?? collect();
    $todayClassesCount = $todayRows->where('is_break', false)->filter(fn ($row) => $row['entry'] !== null)->count();

    $allEntries = collect($rowsByDay)->flatMap(
        fn ($rows) => $rows->where('is_break', false)->pluck('entry')->filter()
    );
    $weeklyClassesCount = $allEntries->count();
    $distinctSubjectsCount = $allEntries->pluck('subject_name')->filter()->unique()->count();
    $activeSchoolDaysCount = collect($rowsByDay)
        ->filter(fn ($rows) => $rows->where('is_break', false)->filter(fn ($r) => $r['entry'] !== null)->isNotEmpty())
        ->count();

    $teachingSlots = $slots->where('is_break', false);
    $breakSlots = $slots->where('is_break', true);
    $firstStart = $slots->map(fn ($s) => $s->start_time)->filter()->sort()->first();
    $lastEnd = $slots->map(fn ($s) => $s->end_time)->filter()->sortDesc()->first();
    $schoolTimingLabel = ($firstStart && $lastEnd)
        ? TimetableSlot::formatDisplayTime($firstStart) . ' – ' . TimetableSlot::formatDisplayTime($lastEnd)
        : '—';

    $saturdayHasSchedule = ($rowsByDay[6] ?? collect())->isNotEmpty();
    $gridDays = $saturdayHasSchedule ? $days : array_slice($days, 0, 5, true);
@endphp

<div class="stu-portal">

    {{-- Common Portal Header --}}
    @include('tenant.students.partials.portal-header', ['student' => $student, 'activeYear' => $activeYear])

    @if(! $hasTimetable)
        <div class="card stu-card mb-4">
            <div class="card-body p-0">
                <x-empty-state
                    icon="calendar-time"
                    color="secondary"
                    title="No Timetable Configured"
                    description="The class schedule for your section has not been published yet."
                />
            </div>
        </div>
    @else
        {{-- Quick Summary Stat Strip --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="card h-100 stu-kpi-card">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <span class="stu-kpi-icon bg-label-primary text-primary">
                            <i class="icon-base ti tabler-calendar-event"></i>
                        </span>
                        <div class="min-w-0">
                            <h4 class="fw-bold mb-0 text-heading">
                                {{ $todayClassesCount > 0 ? $todayClassesCount : 'Off' }}
                            </h4>
                            <span class="text-muted small d-block text-truncate">
                                {{ $todayClassesCount > 0 ? "Today's Classes (" . now()->format('D') . ')' : 'Today (' . now()->format('D') . ')' }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-3">
                <div class="card h-100 stu-kpi-card">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <span class="stu-kpi-icon bg-label-success text-success">
                            <i class="icon-base ti tabler-books"></i>
                        </span>
                        <div class="min-w-0">
                            <h4 class="fw-bold mb-0 text-heading">{{ $distinctSubjectsCount }}</h4>
                            <span class="text-muted small d-block text-truncate">
                                Subjects &middot; {{ $weeklyClassesCount }} Periods/wk
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-3">
                <div class="card h-100 stu-kpi-card">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <span class="stu-kpi-icon bg-label-info text-info">
                            <i class="icon-base ti tabler-clock-hour-4"></i>
                        </span>
                        <div class="min-w-0">
                            <div class="fw-bold text-heading small text-truncate">{{ $schoolTimingLabel }}</div>
                            <span class="text-muted small d-block text-truncate">
                                {{ $teachingSlots->count() }} Periods &middot; {{ $breakSlots->count() }} {{ Str::plural('Break', $breakSlots->count()) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-3">
                <div class="card h-100 stu-kpi-card">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <span class="stu-kpi-icon bg-label-warning text-warning">
                            <i class="icon-base ti tabler-calendar-week"></i>
                        </span>
                        <div class="min-w-0">
                            <h4 class="fw-bold mb-0 text-heading">{{ $activeSchoolDaysCount }} Days</h4>
                            <span class="text-muted small d-block text-truncate">
                                Weekly Schedule
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Main Schedule Card --}}
        <div class="card stu-card overflow-hidden mb-4">
            <div class="card-header bg-transparent border-bottom p-3 p-md-4">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-3">
                    <div>
                        <h5 class="mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                            <i class="icon-base ti tabler-calendar-time text-primary fs-4"></i>
                            <span>Class Timetable & Schedule</span>
                        </h5>
                        <p class="text-muted small mb-0 mt-1">
                            {{ $student->class_section }}
                            @if($activeYear)
                                &middot; Session {{ $activeYear->name }}
                            @endif
                        </p>
                    </div>

                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        {{-- View Mode Segmented Switcher --}}
                        <div class="stu-segmented-switch" role="group" aria-label="Timetable View Mode">
                            <button type="button"
                                    class="stu-segmented-btn active"
                                    id="stuTtBtnDayView"
                                    data-tt-mode="day">
                                <i class="icon-base ti tabler-list-details"></i>
                                <span>Daily View</span>
                            </button>
                            <button type="button"
                                    class="stu-segmented-btn"
                                    id="stuTtBtnWeekView"
                                    data-tt-mode="week">
                                <i class="icon-base ti tabler-table"></i>
                                <span>Full Week Grid</span>
                            </button>
                        </div>

                        <a href="{{ route('tenant.student.print-timetable') }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm">
                            <i class="icon-base ti tabler-printer me-1"></i> Print Timetable
                        </a>
                    </div>
                </div>

                {{-- Day Selector Pills (for Daily View) --}}
                <div id="stuTtDaySelectorBar">
                    <ul class="nav nav-pills flex-nowrap overflow-auto pb-1 gap-2" id="studentTimetableTabs" role="tablist">
                        @foreach($days as $dayNum => $dayLabel)
                            @php
                                $slug = $daySlugs[$dayNum];
                                $dayRows = $rowsByDay[$dayNum] ?? collect();
                                $classCount = $dayRows->where('is_break', false)->filter(fn ($row) => $row['entry'] !== null)->count();
                                $isToday = ($dayNum === $todayDayNumber);
                                $isSelected = ($dayNum === $defaultDayNumber);
                            @endphp
                            <li class="nav-item flex-shrink-0" role="presentation">
                                <button class="nav-link stu-day-tab {{ $isSelected ? 'active' : '' }}"
                                        id="tab-{{ $slug }}"
                                        data-bs-toggle="pill"
                                        data-bs-target="#panel-{{ $slug }}"
                                        type="button"
                                        role="tab">
                                    <span>{{ $dayLabel }}</span>
                                    @if($isToday)
                                        <span class="stu-today-pill">Today</span>
                                    @endif
                                    <span class="stu-count-pill">
                                        {{ $classCount > 0 ? $classCount : 'Off' }}
                                    </span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <div class="card-body p-0">
                {{-- DAILY TIMELINE VIEW --}}
                <div id="stuTtDayViewContainer">
                    <div class="tab-content p-0" id="studentTimetableTabContent">
                        @foreach($days as $dayNum => $dayLabel)
                            @php
                                $slug = $daySlugs[$dayNum];
                                $dayRows = $rowsByDay[$dayNum] ?? collect();
                                $isSelected = ($dayNum === $defaultDayNumber);
                            @endphp
                            <div class="tab-pane fade {{ $isSelected ? 'show active' : '' }}" id="panel-{{ $slug }}" role="tabpanel">
                                @if($dayRows->isEmpty())
                                    <div class="p-4">
                                        <x-empty-state
                                            icon="coffee"
                                            color="secondary"
                                            compact
                                            title="No classes scheduled on {{ $dayLabel }}."
                                            description="It's a scheduled off day for {{ $student->class_section }}."
                                        />
                                    </div>
                                @else
                                    <div class="stu-agenda-list">
                                        @foreach($dayRows as $row)
                                            @php
                                                $slot = $row['slot'];
                                                $entry = $row['entry'];
                                                $startFmt = $slot?->start_time ? TimetableSlot::formatDisplayTime($slot->start_time) : null;
                                                $endFmt = $slot?->end_time ? TimetableSlot::formatDisplayTime($slot->end_time) : null;
                                                $durationMins = $slot ? $slot->durationMinutes() : 0;
                                            @endphp

                                            @if($row['is_break'])
                                                <div class="stu-agenda-row stu-agenda-break">
                                                    <div class="stu-agenda-time">
                                                        <span class="stu-period-label text-warning fw-semibold">
                                                            <i class="icon-base ti tabler-coffee me-1"></i>{{ $slot?->name ?? 'Break' }}
                                                        </span>
                                                        @if($startFmt && $endFmt)
                                                            <span class="stu-time-text">{{ $startFmt }} – {{ $endFmt }}</span>
                                                        @endif
                                                    </div>
                                                    <div class="stu-agenda-main">
                                                        <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                                            <span class="fw-semibold text-heading small">
                                                                {{ $slot?->name ?? 'Scheduled Break' }}
                                                            </span>
                                                            @if($durationMins > 0)
                                                                <span class="badge bg-label-warning rounded-pill small">
                                                                    {{ $durationMins }} min break
                                                                </span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            @elseif($entry)
                                                @php $color = $getSubjectColor($entry->subject_name); @endphp
                                                <div class="stu-agenda-row">
                                                    <div class="stu-agenda-time">
                                                        <span class="stu-period-label text-heading fw-semibold">
                                                            {{ $slot?->name ?? ('Period ' . $row['period_number']) }}
                                                        </span>
                                                        @if($startFmt && $endFmt)
                                                            <span class="stu-time-text">{{ $startFmt }} – {{ $endFmt }}</span>
                                                        @endif
                                                    </div>

                                                    <div class="stu-agenda-main stu-accent-{{ $color }}">
                                                        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                                                            <div>
                                                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                                                    <span class="stu-subject-dot bg-{{ $color }}"></span>
                                                                    <span class="fw-bold text-heading fs-6">{{ $entry->subject_name }}</span>
                                                                    @if($entry->subject_name_hi)
                                                                        <span class="text-muted small">({{ $entry->subject_name_hi }})</span>
                                                                    @endif
                                                                </div>
                                                                <div class="stu-meta-row mt-1">
                                                                    <span class="stu-meta-item">
                                                                        <i class="icon-base ti tabler-user-check"></i>
                                                                        <span>{{ $entry->teacher?->full_name ?? 'Teacher TBA' }}</span>
                                                                    </span>
                                                                    <span>&middot;</span>
                                                                    <span class="stu-meta-item">
                                                                        <i class="icon-base ti tabler-door"></i>
                                                                        <span>{{ $entry->room_number ?: 'Classroom' }}</span>
                                                                    </span>
                                                                </div>
                                                            </div>

                                                            @if($durationMins > 0)
                                                                <span class="badge bg-label-{{ $color }} rounded-pill align-self-start align-self-sm-center">
                                                                    {{ $durationMins }} min
                                                                </span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            @else
                                                <div class="stu-agenda-row">
                                                    <div class="stu-agenda-time">
                                                        <span class="stu-period-label text-muted fw-semibold">
                                                            {{ $slot?->name ?? ('Period ' . $row['period_number']) }}
                                                        </span>
                                                        @if($startFmt && $endFmt)
                                                            <span class="stu-time-text">{{ $startFmt }} – {{ $endFmt }}</span>
                                                        @endif
                                                    </div>
                                                    <div class="stu-agenda-main">
                                                        <span class="text-muted small">No class scheduled</span>
                                                    </div>
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- FULL WEEK MATRIX VIEW --}}
                <div id="stuTtWeekViewContainer" class="d-none">
                    <div class="table-responsive">
                        <table class="table table-bordered stu-week-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="stu-col-period">Period &amp; Time</th>
                                    @foreach($gridDays as $dayNum => $dayLabel)
                                        @php $isTodayCol = ($dayNum === $todayDayNumber); @endphp
                                        <th class="text-center {{ $isTodayCol ? 'stu-today-header' : '' }}">
                                            <span>{{ $dayLabel }}</span>
                                            @if($isTodayCol)
                                                <span class="badge bg-primary rounded-pill ms-1" style="font-size: 9px;">Today</span>
                                            @endif
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($slots as $slot)
                                    @php
                                        $startFmt = $slot->start_time ? TimetableSlot::formatDisplayTime($slot->start_time) : null;
                                        $endFmt = $slot->end_time ? TimetableSlot::formatDisplayTime($slot->end_time) : null;
                                    @endphp
                                    <tr>
                                        <td class="stu-col-period-cell">
                                            <div class="fw-bold text-heading small">{{ $slot->name }}</div>
                                            @if($startFmt && $endFmt)
                                                <div class="text-muted" style="font-size: 11px; font-variant-numeric: tabular-nums;">
                                                    {{ $startFmt }} – {{ $endFmt }}
                                                </div>
                                            @endif
                                        </td>

                                        @if($slot->is_break)
                                            <td colspan="{{ count($gridDays) }}" class="stu-week-break-cell text-center">
                                                <span class="d-inline-flex align-items-center gap-1 fw-semibold small text-warning">
                                                    <i class="icon-base ti tabler-coffee"></i>
                                                    <span>{{ $slot->name }}</span>
                                                </span>
                                                @if($slot->durationMinutes() > 0)
                                                    <span class="text-muted small ms-1">({{ $slot->durationMinutes() }} min)</span>
                                                @endif
                                            </td>
                                        @else
                                            @foreach($gridDays as $dayNum => $dayLabel)
                                                @php
                                                    $entry = $grid[$slot->period_number][$dayNum] ?? null;
                                                    $isTodayCol = ($dayNum === $todayDayNumber);
                                                    $color = $getSubjectColor($entry?->subject_name);
                                                @endphp
                                                <td class="p-2 {{ $isTodayCol ? 'stu-today-cell' : '' }}">
                                                    @if($entry)
                                                        <div class="stu-grid-tile stu-tile-{{ $color }}">
                                                            <div class="fw-bold text-heading stu-tile-subject">
                                                                {{ $entry->subject_name }}
                                                            </div>
                                                            @if($entry->subject_name_hi)
                                                                <div class="text-muted stu-tile-hi">
                                                                    {{ $entry->subject_name_hi }}
                                                                </div>
                                                            @endif
                                                            @if($entry->teacher)
                                                                <div class="stu-tile-teacher">
                                                                    <i class="icon-base ti tabler-user" style="font-size: 11px;"></i>
                                                                    <span>{{ $entry->teacher->full_name }}</span>
                                                                </div>
                                                            @endif
                                                            @if($entry->room_number)
                                                                <div class="stu-tile-room">
                                                                    Room: {{ $entry->room_number }}
                                                                </div>
                                                            @endif
                                                        </div>
                                                    @else
                                                        <div class="text-center text-muted small">—</div>
                                                    @endif
                                                </td>
                                            @endforeach
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const dayBtn = document.getElementById('stuTtBtnDayView');
    const weekBtn = document.getElementById('stuTtBtnWeekView');
    const dayBar = document.getElementById('stuTtDaySelectorBar');
    const dayContainer = document.getElementById('stuTtDayViewContainer');
    const weekContainer = document.getElementById('stuTtWeekViewContainer');

    if (!dayBtn || !weekBtn || !dayContainer || !weekContainer) {
        return;
    }

    function setMode(mode) {
        const isWeek = mode === 'week';
        dayBtn.classList.toggle('active', !isWeek);
        weekBtn.classList.toggle('active', isWeek);

        if (dayBar) {
            dayBar.classList.toggle('d-none', isWeek);
        }
        dayContainer.classList.toggle('d-none', isWeek);
        weekContainer.classList.toggle('d-none', !isWeek);
    }

    dayBtn.addEventListener('click', function () {
        setMode('day');
    });
    weekBtn.addEventListener('click', function () {
        setMode('week');
    });
});
</script>
@endpush
@endsection
