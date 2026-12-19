@extends('layouts.tenant')

@section('title', __('student.timetable.page_title') . ' - ' . $student->localized_full_name)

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
                    :title="__('student.timetable.timetable_pending')"
                    :description="__('student.timetable.pending_description')"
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
                <div class="card h-100 stu-kpi-card">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <span class="stu-kpi-icon bg-label-success text-success">
                            <i class="icon-base ti tabler-books"></i>
                        </span>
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
                <div class="card h-100 stu-kpi-card">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <span class="stu-kpi-icon bg-label-info text-info">
                            <i class="icon-base ti tabler-clock-hour-4"></i>
                        </span>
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
                <div class="card h-100 stu-kpi-card">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <span class="stu-kpi-icon bg-label-warning text-warning">
                            <i class="icon-base ti tabler-calendar-week"></i>
                        </span>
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
        <div class="card stu-card overflow-hidden mb-4">
            <div class="card-header bg-transparent border-bottom p-3 p-md-4">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-3">
                    <div>
                        <h5 class="mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                            <i class="icon-base ti tabler-calendar-time text-primary fs-4"></i>
                            <span>{{ __('student.timetable.page_title') }}</span>
                        </h5>
                        <p class="text-muted small mb-0 mt-1">
                            {{ $student->class_section }}
                            @if($activeYear)
                                &middot; {{ __('student.timetable.session') }} {{ $activeYear->name }}
                            @endif
                        </p>
                    </div>

                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        {{-- View Mode Segmented Switcher --}}
                        <div class="stu-segmented-switch" role="group" aria-label="{{ __('student.timetable.view_mode') }}">
                            <button type="button"
                                    class="stu-segmented-btn active"
                                    id="stuTtBtnDayView"
                                    data-tt-mode="day">
                                <i class="icon-base ti tabler-list-details"></i>
                                <span>{{ __('student.timetable.daily_view') }}</span>
                            </button>
                            <button type="button"
                                    class="stu-segmented-btn"
                                    id="stuTtBtnWeekView"
                                    data-tt-mode="week">
                                <i class="icon-base ti tabler-table"></i>
                                <span>{{ __('student.timetable.full_week_grid') }}</span>
                            </button>
                        </div>

                        <a href="{{ route('tenant.student.print-timetable') }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm">
                            <i class="icon-base ti tabler-printer me-1"></i> {{ __('student.timetable.print') }}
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
                                    <span>{{ __('student.weekdays.' . strtolower($dayLabel)) }}</span>
                                    @if($isToday)
                                        <span class="stu-today-pill">{{ __('student.attendance.today') }}</span>
                                    @endif
                                    <span class="stu-count-pill">
                                        {{ $classCount > 0 ? $classCount : __('student.timetable.off') }}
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
                                            :title="__('student.actions.no_classes_today', ['day' => $dayLabel])"
                                            :description="__('student.timetable.scheduled_off_day', ['class' => $student->class_section])"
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
                                                            <i class="icon-base ti tabler-coffee me-1"></i>{{ $slot?->name ?? __('student.common.break') }}
                                                        </span>
                                                        @if($startFmt && $endFmt)
                                                            <span class="stu-time-text">{{ $startFmt }} – {{ $endFmt }}</span>
                                                        @endif
                                                    </div>
                                                    <div class="stu-agenda-main">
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
                                                <div class="stu-agenda-row">
                                                    <div class="stu-agenda-time">
                                                        <span class="stu-period-label text-heading fw-semibold">
                                                            {{ $slot?->name ?? __('student.actions.period_label', ['period' => $row['period_number']]) }}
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
                                                                    <span class="fw-bold text-heading fs-6">{{ $entry->localized('subject_name') }}</span>
                                                                </div>
                                                                <div class="stu-meta-row mt-1">
                                                                    <span class="stu-meta-item">
                                                                        <i class="icon-base ti tabler-user-check"></i>
                                                                        <span>{{ $entry->teacher?->localized_full_name ?? __('student.portal.dashboard.teacher_tba') }}</span>
                                                                    </span>
                                                                    <span>&middot;</span>
                                                                    <span class="stu-meta-item">
                                                                        <i class="icon-base ti tabler-door"></i>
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
                                                <div class="stu-agenda-row">
                                                    <div class="stu-agenda-time">
                                                        <span class="stu-period-label text-muted fw-semibold">
                                                            {{ $slot?->name ?? __('student.actions.period_label', ['period' => $row['period_number']]) }}
                                                        </span>
                                                        @if($startFmt && $endFmt)
                                                            <span class="stu-time-text">{{ $startFmt }} – {{ $endFmt }}</span>
                                                        @endif
                                                    </div>
                                                    <div class="stu-agenda-main">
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
                <div id="stuTtWeekViewContainer" class="d-none">
                    <div class="table-responsive">
                        <table class="table table-bordered stu-week-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="stu-col-period">{{ __('student.common.period') }} &amp; {{ __('student.common.time') }}</th>
                                    @foreach($gridDays as $dayNum => $dayLabel)
                                        @php $isTodayCol = ($dayNum === $todayDayNumber); @endphp
                                        <th class="text-center {{ $isTodayCol ? 'stu-today-header' : '' }}">
                                            <span>{{ $dayLabel }}</span>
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
                                                                {{ $entry->localized('subject_name') }}
                                                            </div>
                                                            @if($entry->teacher)
                                                                <div class="stu-tile-teacher">
                                                                    <i class="icon-base ti tabler-user" style="font-size: 11px;"></i>
                                                                    <span>{{ $entry->teacher->localized_full_name }}</span>
                                                                </div>
                                                            @endif
                                                            @if($entry->room_number)
                                                                <div class="stu-tile-room">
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
