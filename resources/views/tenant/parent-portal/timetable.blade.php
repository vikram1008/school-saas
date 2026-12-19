@extends('layouts.tenant')

@section('title', __('student.portal.timetable_title').' — '.$student->localized_full_name)

@section('content')
@php
    use App\Models\TimetableSlot;

    $days = $schedule['days'];
    $daySlugs = $schedule['day_slugs'];
    $slots = $schedule['slots'];
    $grid = $schedule['grid'];
    $rowsByDay = $schedule['rows_by_day'];
    $todayDayNumber = $schedule['today_day_number'];
    $hasTimetable = $schedule['has_timetable'];
    $defaultDayNumber = array_key_exists($todayDayNumber, $days) ? $todayDayNumber : 1;

    // Deterministic subtle color accent per subject name for visual scannability
    $subjectColors = ['primary', 'info', 'success', 'warning', 'danger', 'secondary'];
    $getSubjectColor = function (?string $subjectName) use ($subjectColors): string {
        if (! $subjectName) {
            return 'secondary';
        }
        $hash = abs(crc32(strtolower(trim($subjectName))));

        return $subjectColors[$hash % count($subjectColors)];
    };

    // Summary KPI metrics derived from the already-loaded schedule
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

    // Grid columns: always show Mon-Fri, and include Sat if Saturday has any scheduled periods/slots
    $saturdayHasSchedule = ($rowsByDay[6] ?? collect())->isNotEmpty();
    $gridDays = $saturdayHasSchedule ? $days : array_slice($days, 0, 5, true);
@endphp

<div class="parent-portal-timetable">

    {{-- Header & Back button --}}
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('tenant.parent-portal.dashboard') }}"
               class="btn btn-icon btn-label-secondary rounded-circle shadow-none" title="{{ __('student.parent_portal.back_dashboard') }}">
                <i class="icon-base ti tabler-arrow-left fs-5"></i>
            </a>
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h4 class="fw-bold mb-0 text-heading">{{ $student->localized_full_name }}</h4>
                    <span class="badge bg-label-primary rounded-pill px-2 py-1">
                        {{ $student->class_section }}
                    </span>
                    @if($activeYear)
                        <span class="badge bg-label-secondary rounded-pill px-2 py-1">
                            {{ $activeYear->name }}
                        </span>
                    @endif
                </div>
                <p class="text-muted small mb-0">
                    {{ __('student.timetable.page_title') }}
                </p>
            </div>
        </div>

        @if($hasTimetable)
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('tenant.parent-portal.print-timetable', $student->id) }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm">
                    <i class="icon-base ti tabler-printer me-1"></i> {{ __('student.timetable.print') }}
                </a>
            </div>
        @endif
    </div>

    {{-- Sibling / Child Switcher (if multiple children) --}}
    @if(isset($parent) && $parent->students->count() > 1)
        <div class="card border-0 shadow-sm mb-4 rounded-3 p-2 bg-body">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="text-muted small fw-semibold px-2">
                    <i class="icon-base ti tabler-users me-1"></i> {{ __('student.timetable.select_child') }}
                </span>
                @foreach($parent->students as $sibling)
                    <a href="{{ route('tenant.parent-portal.timetable', $sibling->id) }}"
                       class="btn btn-sm {{ $sibling->id == $student->id ? 'btn-primary' : 'btn-label-secondary' }} rounded-pill">
                        {{ $sibling->localized_full_name }} ({{ $sibling->class?->name ?? __('student.common.class') }})
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @if(! $hasTimetable)
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-0">
                <x-empty-state
                    icon="calendar-time"
                    color="secondary"
                    :title="__('student.timetable.timetable_pending')"
                    :description="__('student.timetable.pending_description')"
                />
            </div>
        </div>
    @else
        {{-- Quick Summary Stat Strip --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <div class="avatar avatar-md rounded-3 bg-label-primary flex-shrink-0 d-flex align-items-center justify-content-center">
                            <i class="icon-base ti tabler-calendar-event fs-4"></i>
                        </div>
                        <div class="min-w-0">
                            <h4 class="fw-bold mb-0 text-heading">
                                {{ $todayClassesCount > 0 ? $todayClassesCount : __('student.timetable.off') }}
                            </h4>
                            <span class="text-muted small d-block text-truncate">
                                {{ $todayClassesCount > 0
                                    ? __('student.timetable.today_classes', ['day' => __('student.weekdays_short.' . strtolower(now()->format('l')))])
                                    : __('student.timetable.today_label', ['day' => __('student.weekdays_short.' . strtolower(now()->format('l')))]) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <div class="avatar avatar-md rounded-3 bg-label-success flex-shrink-0 d-flex align-items-center justify-content-center">
                            <i class="icon-base ti tabler-books fs-4"></i>
                        </div>
                        <div class="min-w-0">
                            <h4 class="fw-bold mb-0 text-heading">{{ $distinctSubjectsCount }}</h4>
                            <span class="text-muted small d-block text-truncate">
                                {{ __('student.timetable.subjects_periods', ['count' => $weeklyClassesCount]) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <div class="avatar avatar-md rounded-3 bg-label-info flex-shrink-0 d-flex align-items-center justify-content-center">
                            <i class="icon-base ti tabler-clock-hour-4 fs-4"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="fw-bold text-heading small text-truncate">{{ $schoolTimingLabel }}</div>
                            <span class="text-muted small d-block text-truncate">
                                {{ __('student.timetable.periods_breaks', ['periods' => $teachingSlots->count(), 'breaks' => $breakSlots->count()]) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <div class="avatar avatar-md rounded-3 bg-label-warning flex-shrink-0 d-flex align-items-center justify-content-center">
                            <i class="icon-base ti tabler-calendar-week fs-4"></i>
                        </div>
                        <div class="min-w-0">
                            <h4 class="fw-bold mb-0 text-heading">{{ trans_choice('student.timetable.days_count', $activeSchoolDaysCount, ['count' => $activeSchoolDaysCount]) }}</h4>
                            <span class="text-muted small d-block text-truncate">
                                {{ __('student.timetable.weekly_schedule') }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Main Schedule Card --}}
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            {{-- Card Header: Title + Mode Switcher + Day Selector --}}
            <div class="card-header bg-body border-bottom p-3 p-md-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
                    <div>
                        <h5 class="mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                            <i class="icon-base ti tabler-calendar-time text-primary fs-4"></i>
                            <span>{{ __('student.timetable.weekly_class_schedule') }}</span>
                        </h5>
                        <p class="text-muted small mb-0 mt-1">
                            {{ $student->class_section }}
                            @if($activeYear)
                                · {{ __('student.timetable.session') }} {{ $activeYear->name }}
                            @endif
                        </p>
                    </div>

                    {{-- View Mode Segmented Switcher --}}
                    <div class="tt-mode-switch p-1 rounded-pill d-inline-flex align-self-start align-self-md-center" role="group" aria-label="{{ __('student.timetable.view_mode') }}">
                        <button type="button"
                                class="tt-mode-btn active"
                                id="ttBtnDayView"
                                data-tt-mode="day">
                            <i class="icon-base ti tabler-list-details me-1"></i>
                            <span>{{ __('student.timetable.daily_view') }}</span>
                        </button>
                        <button type="button"
                                class="tt-mode-btn"
                                id="ttBtnWeekView"
                                data-tt-mode="week">
                            <i class="icon-base ti tabler-table me-1"></i>
                            <span>{{ __('student.timetable.full_week_grid') }}</span>
                        </button>
                    </div>
                </div>

                {{-- Day Selector Pills (for Daily View) --}}
                <div id="ttDaySelectorBar">
                    <ul class="nav nav-pills tt-day-pills flex-nowrap overflow-auto pb-1 gap-2" id="parentTimetableTabs" role="tablist">
                        @foreach($days as $dayNum => $dayLabel)
                            @php
                                $slug = $daySlugs[$dayNum];
                                $dayRows = $rowsByDay[$dayNum] ?? collect();
                                $classCount = $dayRows->where('is_break', false)->filter(fn ($row) => $row['entry'] !== null)->count();
                                $isToday = ($dayNum === $todayDayNumber);
                                $isSelected = ($dayNum === $defaultDayNumber);
                            @endphp
                            <li class="nav-item flex-shrink-0" role="presentation">
                                <button class="nav-link tt-day-tab {{ $isSelected ? 'active' : '' }}"
                                        id="tab-{{ $slug }}"
                                        data-bs-toggle="pill"
                                        data-bs-target="#panel-{{ $slug }}"
                                        type="button"
                                        role="tab">
                                    <span class="tt-day-name">{{ __('student.weekdays.' . strtolower($dayLabel)) }}</span>
                                    @if($isToday)
                                        <span class="tt-today-pill">{{ __('student.attendance.today') }}</span>
                                    @endif
                                    <span class="tt-count-pill">
                                        {{ $classCount > 0 ? $classCount : __('student.timetable.off') }}
                                    </span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            {{-- Card Body --}}
            <div class="card-body p-0">
                {{-- DAILY TIMELINE VIEW --}}
                <div id="ttDayViewContainer">
                    <div class="tab-content p-0" id="parentTimetableTabContent">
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
                                            :title="__('student.actions.no_classes_today', ['day' => __('student.weekdays.' . strtolower($dayLabel))])"
                                            :description="__('student.timetable.scheduled_off_day', ['class' => $student->class_section])"
                                        />
                                    </div>
                                @else
                                    <div class="tt-agenda-list">
                                        @foreach($dayRows as $row)
                                            @php
                                                $slot = $row['slot'];
                                                $entry = $row['entry'];
                                                $startFmt = $slot?->start_time ? TimetableSlot::formatDisplayTime($slot->start_time) : null;
                                                $endFmt = $slot?->end_time ? TimetableSlot::formatDisplayTime($slot->end_time) : null;
                                                $durationMins = $slot ? $slot->durationMinutes() : 0;
                                            @endphp

                                            @if($row['is_break'])
                                                <div class="tt-agenda-row tt-agenda-break">
                                                    <div class="tt-agenda-time">
                                                        <span class="tt-period-label text-warning fw-semibold">
                                                            <i class="icon-base ti tabler-coffee me-1"></i>{{ $slot?->name ?? __('student.common.break') }}
                                                        </span>
                                                        @if($startFmt && $endFmt)
                                                            <span class="tt-time-text">{{ $startFmt }} – {{ $endFmt }}</span>
                                                        @endif
                                                    </div>
                                                    <div class="tt-agenda-main">
                                                        <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                                            <span class="fw-semibold text-heading small">
                                                                {{ $slot?->name ?? __('student.common.scheduled_break') }}
                                                            </span>
                                                            @if($durationMins > 0)
                                                                <span class="badge bg-label-warning rounded-pill small">
                                                                    {{ __('student.timetable.break_duration', ['count' => $durationMins]) }}
                                                                </span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            @elseif($entry)
                                                @php $color = $getSubjectColor($entry->subject_name); @endphp
                                                <div class="tt-agenda-row">
                                                    <div class="tt-agenda-time">
                                                        <span class="tt-period-label text-heading fw-semibold">
                                                            {{ $slot?->name ?? __('student.actions.period_label', ['period' => $row['period_number']]) }}
                                                        </span>
                                                        @if($startFmt && $endFmt)
                                                            <span class="tt-time-text">{{ $startFmt }} – {{ $endFmt }}</span>
                                                        @endif
                                                    </div>

                                                    <div class="tt-agenda-main tt-accent-{{ $color }}">
                                                        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                                                            <div>
                                                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                                                    <span class="tt-subject-dot bg-{{ $color }}"></span>
                                                                    <span class="fw-bold text-heading fs-6">{{ $entry->localized('subject_name') }}</span>
                                                                </div>
                                                                <div class="tt-meta-row mt-1">
                                                                    <span class="tt-meta-item">
                                                                        <i class="icon-base ti tabler-user-check text-muted"></i>
                                                                        <span>{{ $entry->teacher?->localized_full_name ?? __('student.portal.dashboard.teacher_tba') }}</span>
                                                                    </span>
                                                                    <span class="tt-meta-sep">·</span>
                                                                    <span class="tt-meta-item">
                                                                        <i class="icon-base ti tabler-door text-muted"></i>
                                                                        <span>{{ $entry->room_number ?: __('student.common.classroom') }}</span>
                                                                    </span>
                                                                </div>
                                                            </div>

                                                            @if($durationMins > 0)
                                                                <span class="badge bg-label-{{ $color }} rounded-pill align-self-start align-self-sm-center">
                                                                    {{ __('student.timetable.class_duration', ['count' => $durationMins]) }}
                                                                </span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            @else
                                                <div class="tt-agenda-row tt-agenda-empty">
                                                    <div class="tt-agenda-time">
                                                        <span class="tt-period-label text-muted fw-semibold">
                                                            {{ $slot?->name ?? __('student.actions.period_label', ['period' => $row['period_number']]) }}
                                                        </span>
                                                        @if($startFmt && $endFmt)
                                                            <span class="tt-time-text">{{ $startFmt }} – {{ $endFmt }}</span>
                                                        @endif
                                                    </div>
                                                    <div class="tt-agenda-main">
                                                        <span class="text-muted small">{{ __('student.timetable.no_class_scheduled') }}</span>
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
                <div id="ttWeekViewContainer" class="d-none">
                    <div class="table-responsive">
                        <table class="table table-bordered tt-week-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="tt-col-period">{{ __('student.common.period') }} &amp; {{ __('student.common.time') }}</th>
                                    @foreach($gridDays as $dayNum => $dayLabel)
                                        @php $isTodayCol = ($dayNum === $todayDayNumber); @endphp
                                        <th class="text-center {{ $isTodayCol ? 'tt-today-header' : '' }}">
                                            <span>{{ __('student.weekdays.' . strtolower($dayLabel)) }}</span>
                                            @if($isTodayCol)
                                                <span class="badge bg-primary rounded-pill ms-1" style="font-size: 9px;">{{ __('student.attendance.today') }}</span>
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
                                        <td class="tt-col-period-cell">
                                            <div class="fw-bold text-heading small">{{ $slot->name }}</div>
                                            @if($startFmt && $endFmt)
                                                <div class="text-muted tabular-nums" style="font-size: 11px;">
                                                    {{ $startFmt }} – {{ $endFmt }}
                                                </div>
                                            @endif
                                        </td>

                                        @if($slot->is_break)
                                            <td colspan="{{ count($gridDays) }}" class="tt-week-break-cell text-center">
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
                                                <td class="p-2 {{ $isTodayCol ? 'tt-today-cell' : '' }}">
                                                    @if($entry)
                                                        <div class="tt-grid-tile tt-tile-{{ $color }}">
                                                            <div class="fw-bold text-heading tt-tile-subject">
                                                                {{ $entry->localized('subject_name') }}
                                                            </div>
                                                            @if($entry->teacher)
                                                                <div class="tt-tile-teacher">
                                                                    <i class="icon-base ti tabler-user" style="font-size: 11px;"></i>
                                                                    <span>{{ $entry->teacher->localized_full_name }}</span>
                                                                </div>
                                                            @endif
                                                            @if($entry->room_number)
                                                                <div class="tt-tile-room">
                                                                    {{ __('student.common.room') }}: {{ $entry->room_number }}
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

<style>
.parent-portal-timetable .tt-mode-switch {
    background: var(--bs-tertiary-bg);
    border: 1px solid var(--bs-border-color);
}
.parent-portal-timetable .tt-mode-btn {
    border: none;
    background: transparent;
    color: var(--bs-secondary-color);
    font-size: 0.8125rem;
    font-weight: 600;
    padding: 0.42rem 0.9rem;
    border-radius: 50rem;
    cursor: pointer;
    transition: all 0.15s ease;
    display: inline-flex;
    align-items: center;
    white-space: nowrap;
}
.parent-portal-timetable .tt-mode-btn.active {
    background: var(--bs-primary);
    color: #ffffff;
    box-shadow: 0 2px 8px rgba(105, 108, 255, 0.25);
}

.parent-portal-timetable .nav-pills .tt-day-tab {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.45rem 0.9rem;
    border-radius: 50rem;
    font-size: 0.84rem;
    font-weight: 600;
    color: var(--bs-body-color);
    background: var(--bs-tertiary-bg);
    border: 1px solid var(--bs-border-color);
    transition: all 0.15s ease;
}
.parent-portal-timetable .nav-pills .tt-day-tab:hover {
    border-color: var(--bs-primary);
    color: var(--bs-primary);
}
.parent-portal-timetable .nav-pills .tt-day-tab.active {
    background: var(--bs-primary);
    border-color: var(--bs-primary);
    color: #ffffff;
}
.parent-portal-timetable .tt-today-pill {
    font-size: 0.68rem;
    font-weight: 700;
    padding: 0.1rem 0.45rem;
    border-radius: 50rem;
    background: rgba(105, 108, 255, 0.14);
    color: var(--bs-primary);
}
.parent-portal-timetable .nav-pills .tt-day-tab.active .tt-today-pill {
    background: rgba(255, 255, 255, 0.22);
    color: #ffffff;
}
.parent-portal-timetable .tt-count-pill {
    font-size: 0.7rem;
    font-weight: 700;
    padding: 0.1rem 0.45rem;
    border-radius: 50rem;
    background: rgba(67, 89, 113, 0.1);
    color: var(--bs-secondary-color);
}
.parent-portal-timetable .nav-pills .tt-day-tab.active .tt-count-pill {
    background: rgba(255, 255, 255, 0.22);
    color: #ffffff;
}

/* Agenda / Timeline list for Daily View */
.parent-portal-timetable .tt-agenda-list {
    display: flex;
    flex-direction: column;
}
.parent-portal-timetable .tt-agenda-row {
    display: flex;
    align-items: stretch;
    border-bottom: 1px solid var(--bs-border-color);
    transition: background-color 0.15s ease;
}
.parent-portal-timetable .tt-agenda-row:last-child {
    border-bottom: none;
}
.parent-portal-timetable .tt-agenda-row:hover {
    background-color: rgba(67, 89, 113, 0.025);
}
.parent-portal-timetable .tt-agenda-time {
    width: 175px;
    flex-shrink: 0;
    padding: 1rem 1.25rem;
    border-right: 1px solid var(--bs-border-color);
    display: flex;
    flex-direction: column;
    justify-content: center;
    background: rgba(67, 89, 113, 0.02);
}
.parent-portal-timetable .tt-period-label {
    font-size: 0.875rem;
    line-height: 1.3;
}
.parent-portal-timetable .tt-time-text {
    font-size: 0.75rem;
    color: var(--bs-secondary-color);
    font-variant-numeric: tabular-nums;
    margin-top: 2px;
}
.parent-portal-timetable .tt-agenda-main {
    flex: 1;
    min-width: 0;
    padding: 1rem 1.25rem;
    display: flex;
    flex-direction: column;
    justify-content: center;
    border-left: 3px solid transparent;
}
.parent-portal-timetable .tt-agenda-break {
    background: rgba(255, 159, 67, 0.06);
}
.parent-portal-timetable .tt-agenda-break:hover {
    background: rgba(255, 159, 67, 0.09);
}
.parent-portal-timetable .tt-agenda-break .tt-agenda-main {
    border-left-color: #ff9f43;
}
.parent-portal-timetable .tt-accent-primary { border-left-color: #696cff; }
.parent-portal-timetable .tt-accent-info { border-left-color: #00cfe8; }
.parent-portal-timetable .tt-accent-success { border-left-color: #28c76f; }
.parent-portal-timetable .tt-accent-warning { border-left-color: #ff9f43; }
.parent-portal-timetable .tt-accent-danger { border-left-color: #ea5455; }
.parent-portal-timetable .tt-accent-secondary { border-left-color: #8592a3; }

.parent-portal-timetable .tt-subject-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    flex-shrink: 0;
}
.parent-portal-timetable .tt-meta-row {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.5rem;
    font-size: 0.8125rem;
    color: var(--bs-secondary-color);
}
.parent-portal-timetable .tt-meta-item {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
}

/* Weekly Matrix Table */
.parent-portal-timetable .tt-week-table {
    border-top: 0;
}
.parent-portal-timetable .tt-week-table thead th {
    background: var(--bs-tertiary-bg);
    font-size: 0.78rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 0.75rem 0.65rem;
    color: var(--bs-secondary-color);
}
.parent-portal-timetable .tt-week-table .tt-col-period {
    width: 145px;
    min-width: 135px;
}
.parent-portal-timetable .tt-week-table .tt-col-period-cell {
    background: var(--bs-tertiary-bg);
    padding: 0.65rem 0.75rem;
    white-space: nowrap;
}
.parent-portal-timetable .tt-week-table .tt-today-header {
    background: rgba(105, 108, 255, 0.12);
    color: var(--bs-primary);
    border-top: 2px solid var(--bs-primary);
}
.parent-portal-timetable .tt-week-table .tt-today-cell {
    background: rgba(105, 108, 255, 0.035);
}
.parent-portal-timetable .tt-week-break-cell {
    background: rgba(255, 159, 67, 0.07);
    padding: 0.55rem 0.75rem;
}
.parent-portal-timetable .tt-grid-tile {
    border-radius: 0.6rem;
    padding: 0.55rem 0.65rem;
    border-left: 3px solid transparent;
    text-align: left;
    min-width: 135px;
}
.parent-portal-timetable .tt-tile-primary { background: rgba(105, 108, 255, 0.09); border-left-color: #696cff; }
.parent-portal-timetable .tt-tile-info { background: rgba(0, 207, 232, 0.09); border-left-color: #00cfe8; }
.parent-portal-timetable .tt-tile-success { background: rgba(40, 199, 111, 0.09); border-left-color: #28c76f; }
.parent-portal-timetable .tt-tile-warning { background: rgba(255, 159, 67, 0.11); border-left-color: #ff9f43; }
.parent-portal-timetable .tt-tile-danger { background: rgba(234, 84, 85, 0.09); border-left-color: #ea5455; }
.parent-portal-timetable .tt-tile-secondary { background: rgba(133, 146, 163, 0.1); border-left-color: #8592a3; }

.parent-portal-timetable .tt-tile-subject {
    font-size: 0.82rem;
    line-height: 1.25;
}
.parent-portal-timetable .tt-tile-hi {
    font-size: 0.7rem;
    line-height: 1.2;
}
.parent-portal-timetable .tt-tile-teacher {
    font-size: 0.72rem;
    color: var(--bs-secondary-color);
    margin-top: 4px;
    display: flex;
    align-items: center;
    gap: 3px;
}
.parent-portal-timetable .tt-tile-room {
    font-size: 0.68rem;
    color: var(--bs-secondary-color);
    opacity: 0.85;
    margin-top: 1px;
}

@media (max-width: 767.98px) {
    .parent-portal-timetable .tt-agenda-row {
        flex-direction: column;
    }
    .parent-portal-timetable .tt-agenda-time {
        width: 100%;
        border-right: none;
        border-bottom: 1px dashed var(--bs-border-color);
        padding: 0.65rem 1rem;
        flex-direction: row;
        justify-content: space-between;
        align-items: center;
    }
    .parent-portal-timetable .tt-agenda-main {
        padding: 0.85rem 1rem;
    }
}
</style>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const dayBtn = document.getElementById('ttBtnDayView');
    const weekBtn = document.getElementById('ttBtnWeekView');
    const dayBar = document.getElementById('ttDaySelectorBar');
    const dayContainer = document.getElementById('ttDayViewContainer');
    const weekContainer = document.getElementById('ttWeekViewContainer');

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
