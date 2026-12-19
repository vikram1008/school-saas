@extends('layouts.tenant')

@section('title', __('student.portal.attendance_title').' - '.$student->localized_full_name)

@section('content')
@php
    $selectedDate = \Carbon\Carbon::create($year, $month, 1);
    $prevMonthDate = $selectedDate->copy()->subMonth();
    $nextMonthDate = $selectedDate->copy()->addMonth();
    $daysInMonth = $selectedDate->daysInMonth;
    $firstDayOfWeek = $selectedDate->dayOfWeekIso; // 1 (Mon) to 7 (Sun)
    $lateDays = $lateDays ?? $attendance->where('status', 'late')->count();
    $halfDayDays = $halfDayDays ?? $attendance->where('status', 'half_day')->count();
    $isCurrentMonth = ($month == now()->month && $year == now()->year);
    $todayStr = today()->toDateString();
    $formatMonthYear = fn ($date) => __('student.months.' . strtolower($date->format('F'))) . ' ' . $date->format('Y');
    $formatLocalDate = fn ($date) => $date
        ? $date->format('d') . ' ' . __('student.months_short.' . strtolower($date->format('F'))) . ' ' . $date->format('Y')
        : '—';
@endphp

<div class="stu-portal">

    {{-- Common Portal Header --}}
    @include('tenant.students.partials.portal-header', ['student' => $student, 'activeYear' => $activeYear])

    {{-- Month Selector Toolbar --}}
    <div class="card mb-4 stu-card">
        <div class="card-body p-3">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                {{-- Prev Month Button --}}
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('tenant.student.attendance', ['month' => $prevMonthDate->month, 'year' => $prevMonthDate->year]) }}"
                       class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                        <i class="icon-base ti tabler-chevron-left me-1"></i> {{ $formatMonthYear($prevMonthDate) }}
                    </a>
                </div>

                {{-- Month & Year Filter Form --}}
                <form method="GET" action="{{ route('tenant.student.attendance') }}" class="d-flex align-items-center gap-2 flex-wrap justify-content-center m-0">
                    <i class="icon-base ti tabler-calendar-event text-primary fs-4 d-none d-sm-inline"></i>
                    <select name="month" class="form-select form-select-sm rounded-pill fw-semibold" style="width: 145px;" aria-label="{{ __('student.attendance.select_month') }}">
                        @foreach(range(1, 12) as $m)
                            <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>
                                {{ __('student.months.' . strtolower(\Carbon\Carbon::create(null, $m, 1)->format('F'))) }}
                            </option>
                        @endforeach
                    </select>
                    <select name="year" class="form-select form-select-sm rounded-pill fw-semibold" style="width: 96px;" aria-label="{{ __('student.attendance.select_year') }}">
                        @foreach(range(now()->year + 1, now()->year - 2) as $y)
                            <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>
                                {{ $y }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3">
                        <i class="icon-base ti tabler-filter me-1"></i> {{ __('student.attendance.view') }}
                    </button>
                    @if(!$isCurrentMonth)
                        <a href="{{ route('tenant.student.attendance', ['month' => now()->month, 'year' => now()->year]) }}"
                           class="btn btn-sm btn-label-primary rounded-pill px-3">
                            {{ __('student.attendance.current_month') }}
                        </a>
                    @endif
                </form>

                {{-- Next Month Button --}}
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('tenant.student.attendance', ['month' => $nextMonthDate->month, 'year' => $nextMonthDate->year]) }}"
                       class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                        {{ $formatMonthYear($nextMonthDate) }} <i class="icon-base ti tabler-chevron-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Attendance Summary Stat Cards --}}
    <div class="row g-3 mb-4">
        {{-- Monthly Rate --}}
        <div class="col-6 col-md-3">
            <div class="card h-100 stu-kpi-card">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">{{ __('student.attendance.monthly_rate') }}</span>
                        <span class="stu-kpi-icon bg-label-{{ $attendancePct >= 75 ? 'success' : 'danger' }} text-{{ $attendancePct >= 75 ? 'success' : 'danger' }}">
                            <i class="icon-base ti tabler-percentage"></i>
                        </span>
                    </div>
                    <div class="d-flex align-items-baseline gap-2 mb-2">
                        <h3 class="fw-bold mb-0 {{ $attendancePct >= 75 ? 'text-success' : 'text-danger' }}">
                            {{ $attendancePct }}%
                        </h3>
                        <span class="badge bg-label-{{ $attendancePct >= 75 ? 'success' : 'danger' }} rounded-pill small">
                            {{ $attendancePct >= 75 ? __('student.attendance.eligible') : __('student.attendance.shortage') }}
                        </span>
                    </div>
                    <div class="progress" style="height: 5px; border-radius: 99px;">
                        <div class="progress-bar bg-{{ $attendancePct >= 75 ? 'success' : 'danger' }}"
                             style="width: {{ min(100, $attendancePct) }}%"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Present Days --}}
        <div class="col-6 col-md-3">
            <div class="card h-100 stu-kpi-card">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">{{ __('student.attendance.present_days') }}</span>
                        <span class="stu-kpi-icon bg-label-success text-success">
                            <i class="icon-base ti tabler-user-check"></i>
                        </span>
                    </div>
                    <h3 class="fw-bold mb-1 text-success">{{ $presentDays }}</h3>
                    <small class="text-muted d-block">
                        {{ __('student.attendance.days_summary', ['total' => $totalDays]) }}
                        @if($lateDays > 0 || $halfDayDays > 0)
                            ({{ $lateDays > 0 ? __('student.attendance.late_count', ['count' => $lateDays]) : '' }}{{ $lateDays > 0 && $halfDayDays > 0 ? ', ' : '' }}{{ $halfDayDays > 0 ? __('student.attendance.half_day_count', ['count' => $halfDayDays]) : '' }})
                        @endif
                    </small>
                </div>
            </div>
        </div>

        {{-- Absent Days --}}
        <div class="col-6 col-md-3">
            <div class="card h-100 stu-kpi-card">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">{{ __('student.attendance.absent_days') }}</span>
                        <span class="stu-kpi-icon bg-label-danger text-danger">
                            <i class="icon-base ti tabler-user-x"></i>
                        </span>
                    </div>
                    <h3 class="fw-bold mb-1 text-danger">{{ $absentDays }}</h3>
                    <small class="text-muted d-block">{{ __('student.attendance.unexcused_absences') }}</small>
                </div>
            </div>
        </div>

        {{-- Approved Leave --}}
        <div class="col-6 col-md-3">
            <div class="card h-100 stu-kpi-card">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">{{ __('student.attendance.approved_leave') }}</span>
                        <span class="stu-kpi-icon bg-label-secondary text-secondary">
                            <i class="icon-base ti tabler-calendar-off"></i>
                        </span>
                    </div>
                    <h3 class="fw-bold mb-1 text-heading">{{ $leaveDays }}</h3>
                    <small class="text-muted d-block">{{ __('student.attendance.sanctioned_leaves') }}</small>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Attendance Card with Segmented Mode Switcher --}}
    <div class="card stu-card overflow-hidden">
        <div class="card-header bg-transparent border-bottom py-3 px-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h5 class="card-title mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                    <i class="icon-base ti tabler-calendar text-primary fs-4"></i>
                    <span>{{ __('student.attendance.attendance_for_month', ['month' => $formatMonthYear($selectedDate)]) }}</span>
                </h5>
                <small class="text-muted">{{ $student->class_section }} &middot; {{ trans_choice('student.attendance.marked_days', $totalDays, ['count' => $totalDays]) }}</small>
            </div>

            <ul class="nav nav-pills stu-segmented-switch" id="attendanceTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link stu-segmented-btn active" id="cal-tab" data-bs-toggle="pill" data-bs-target="#tab-calendar" type="button" role="tab">
                        <i class="icon-base ti tabler-calendar"></i>
                        <span>{{ __('student.attendance.visual_calendar') }}</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link stu-segmented-btn" id="list-tab" data-bs-toggle="pill" data-bs-target="#tab-list" type="button" role="tab">
                        <i class="icon-base ti tabler-list"></i>
                        <span>{{ __('student.attendance.detailed_log') }}</span>
                        @if($totalDays > 0)
                            <span class="badge rounded-pill bg-label-secondary ms-1" style="font-size: 0.7rem;">{{ $totalDays }}</span>
                        @endif
                    </button>
                </li>
            </ul>
        </div>

        <div class="tab-content p-0" id="attendanceTabContent">

            {{-- 1. Visual Calendar View --}}
            <div class="tab-pane fade show active" id="tab-calendar" role="tabpanel">
                <div class="card-body p-3 p-md-4">
                    {{-- Day Header --}}
                    <div class="stu-cal-grid mb-2">
                        @foreach(['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'] as $dayKey)
                            <div class="stu-cal-header-cell">{{ __('student.weekdays_short.' . $dayKey) }}</div>
                        @endforeach
                        <div class="stu-cal-header-cell is-sunday">{{ __('student.weekdays_short.sunday') }}</div>
                    </div>

                    {{-- Calendar Grid --}}
                    <div class="stu-cal-grid mb-4">
                        {{-- Empty slots before the 1st day --}}
                        @for($i = 1; $i < $firstDayOfWeek; $i++)
                            <div class="stu-cal-box is-empty"></div>
                        @endfor

                        @for($day = 1; $day <= $daysInMonth; $day++)
                            @php
                                $currentDayDate = \Carbon\Carbon::create($year, $month, $day);
                                $dateStr = $currentDayDate->toDateString();
                                $record = $attendance[$dateStr] ?? null;
                                $isSunday = $currentDayDate->isSunday();
                                $isToday = ($dateStr === $todayStr);
                                $isFuture = ($dateStr > $todayStr);

                                $statusClass = '';
                                if ($record) {
                                    $statusClass = 'status-' . $record->status;
                                } elseif ($isSunday) {
                                    $statusClass = 'status-sunday';
                                }
                            @endphp

                            <div class="stu-cal-box {{ $statusClass }} {{ $isToday ? 'is-today' : '' }}"
                                 title="{{ $dateStr }}{{ $record ? ' — ' . __('student.statuses.' . $record->status) . ($record->remarks ? ' (' . $record->remarks . ')' : '') : ($isSunday ? ' — ' . __('student.attendance.sunday_holiday') : '') }}">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-bold small {{ $isSunday ? 'text-danger' : ($isToday ? 'text-primary' : 'text-heading') }}">
                                        {{ $day }}
                                    </span>
                                    @if($isToday)
                                        <span class="badge bg-primary rounded-pill" style="font-size: 0.58rem; padding: 2px 5px;">{{ __('student.attendance.today') }}</span>
                                    @endif
                                </div>

                                <div class="mt-auto pt-1 text-center">
                                    @if($record)
                                        @if($record->status === 'present')
                                            <span class="badge bg-success rounded-pill w-100 py-1" style="font-size: 0.68rem;">
                                                <i class="icon-base ti tabler-check"></i> <span class="stu-cal-status-text">{{ __('student.statuses.present') }}</span>
                                            </span>
                                        @elseif($record->status === 'absent')
                                            <span class="badge bg-danger rounded-pill w-100 py-1" style="font-size: 0.68rem;">
                                                <i class="icon-base ti tabler-x"></i> <span class="stu-cal-status-text">{{ __('student.statuses.absent') }}</span>
                                            </span>
                                        @elseif($record->status === 'late')
                                            <span class="badge bg-warning text-dark rounded-pill w-100 py-1" style="font-size: 0.68rem;">
                                                <i class="icon-base ti tabler-clock"></i> <span class="stu-cal-status-text">{{ __('student.statuses.late') }}</span>
                                            </span>
                                        @elseif($record->status === 'half_day')
                                            <span class="badge bg-info rounded-pill w-100 py-1" style="font-size: 0.68rem;">
                                                <i class="icon-base ti tabler-adjustments-horizontal"></i> <span class="stu-cal-status-text">{{ __('student.statuses.half_day') }}</span>
                                            </span>
                                        @elseif($record->status === 'leave')
                                            <span class="badge bg-secondary rounded-pill w-100 py-1" style="font-size: 0.68rem;">
                                                <i class="icon-base ti tabler-calendar-off"></i> <span class="stu-cal-status-text">{{ __('student.statuses.leave') }}</span>
                                            </span>
                                        @else
                                            <span class="badge bg-secondary rounded-pill w-100 py-1" style="font-size: 0.68rem;">
                                                {{ __('student.statuses.' . $record->status) }}
                                            </span>
                                        @endif

                                        @if($record->remarks)
                                            <small class="d-none d-md-block text-muted text-truncate mt-1" style="font-size: 0.65rem;">
                                                {{ $record->remarks }}
                                            </small>
                                        @endif
                                    @elseif($isSunday)
                                        <span class="badge bg-label-danger rounded-pill w-100 py-1" style="font-size: 0.68rem;">
                                            <span class="stu-cal-status-text">{{ __('student.weekdays.sunday') }}</span>
                                        </span>
                                    @elseif($isFuture)
                                        <span class="text-muted opacity-50 small">—</span>
                                    @else
                                        <span class="badge bg-label-secondary rounded-pill w-100 py-1" style="font-size: 0.68rem;">
                                            <span class="stu-cal-status-text">{{ __('student.attendance.no_record') }}</span>
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @endfor

                        {{-- Trailing slots to fill the final week row --}}
                        @php
                            $totalCells = ($firstDayOfWeek - 1) + $daysInMonth;
                            $trailingEmpty = (7 - ($totalCells % 7)) % 7;
                        @endphp
                        @for($j = 0; $j < $trailingEmpty; $j++)
                            <div class="stu-cal-box is-empty"></div>
                        @endfor
                    </div>

                    {{-- Attendance Legend & Statistics Bar --}}
                    <div class="border rounded-3 p-3 bg-body-tertiary">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                            <span class="fw-semibold small text-muted text-uppercase">{{ __('student.attendance.legend') }}</span>
                            <div class="d-flex align-items-center gap-3 flex-wrap small">
                                <span class="d-inline-flex align-items-center gap-1 fw-semibold text-heading">
                                    <span class="badge bg-success rounded-circle p-1" style="width: 10px; height: 10px;"></span>
                                    {{ __('student.statuses.present') }}: {{ $attendance->where('status', 'present')->count() }}
                                </span>
                                <span class="d-inline-flex align-items-center gap-1 fw-semibold text-heading">
                                    <span class="badge bg-danger rounded-circle p-1" style="width: 10px; height: 10px;"></span>
                                    {{ __('student.statuses.absent') }}: {{ $absentDays }}
                                </span>
                                <span class="d-inline-flex align-items-center gap-1 fw-semibold text-heading">
                                    <span class="badge bg-warning rounded-circle p-1" style="width: 10px; height: 10px;"></span>
                                    {{ __('student.statuses.late') }}: {{ $lateDays }}
                                </span>
                                <span class="d-inline-flex align-items-center gap-1 fw-semibold text-heading">
                                    <span class="badge bg-info rounded-circle p-1" style="width: 10px; height: 10px;"></span>
                                    {{ __('student.statuses.half_day') }}: {{ $halfDayDays }}
                                </span>
                                <span class="d-inline-flex align-items-center gap-1 fw-semibold text-heading">
                                    <span class="badge bg-secondary rounded-circle p-1" style="width: 10px; height: 10px;"></span>
                                    {{ __('student.statuses.leave') }}: {{ $leaveDays }}
                                </span>
                                <span class="d-inline-flex align-items-center gap-1 text-muted">
                                    <span class="badge bg-label-danger rounded-circle p-1" style="width: 10px; height: 10px;"></span>
                                    {{ __('student.attendance.sundays') }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. Detailed List View --}}
            <div class="tab-pane fade" id="tab-list" role="tabpanel">
                <div class="table-responsive text-nowrap">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr class="small text-uppercase">
                                <th class="ps-4">{{ __('student.common.date') }}</th>
                                <th>{{ __('student.common.day') }}</th>
                                <th>{{ __('student.common.status') }}</th>
                                <th class="pe-4">{{ __('student.common.remarks') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($attendance as $att)
                                @php
                                    $badgeClass = match($att->status) {
                                        'present'  => 'success',
                                        'absent'   => 'danger',
                                        'late'     => 'warning',
                                        'half_day' => 'info',
                                        'leave'    => 'secondary',
                                        default    => 'secondary',
                                    };
                                    $statusIcon = match($att->status) {
                                        'present'  => 'tabler-check',
                                        'absent'   => 'tabler-x',
                                        'late'     => 'tabler-clock',
                                        'half_day' => 'tabler-adjustments-horizontal',
                                        'leave'    => 'tabler-calendar-off',
                                        default    => 'tabler-circle',
                                    };
                                @endphp
                                <tr>
                                    <td class="ps-4 fw-semibold text-heading">{{ $formatLocalDate($att->date) }}</td>
                                    <td class="text-muted">{{ $att->date ? __('student.weekdays.' . strtolower($att->date->format('l'))) : '' }}</td>
                                    <td>
                                        <span class="badge bg-label-{{ $badgeClass }} rounded-pill text-capitalize d-inline-flex align-items-center gap-1">
                                            <i class="icon-base ti {{ $statusIcon }}" style="font-size: 0.8rem;"></i>
                                            <span>{{ __('student.statuses.' . $att->status) }}</span>
                                        </span>
                                    </td>
                                    <td class="pe-4 text-muted small">{{ $att->remarks ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="p-0">
                                        <x-empty-state
                                            icon="calendar-off"
                                            color="secondary"
                                            compact
                                            :title="__('student.attendance.empty_month', ['month' => $formatMonthYear($selectedDate)])"
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

</div>
@endsection
