@extends('layouts.tenant')

@section('title', 'Attendance - ' . ($student->full_name ?? $student->first_name))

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
                        <i class="icon-base ti tabler-chevron-left me-1"></i> {{ $prevMonthDate->format('M Y') }}
                    </a>
                </div>

                {{-- Month & Year Filter Form --}}
                <form method="GET" action="{{ route('tenant.student.attendance') }}" class="d-flex align-items-center gap-2 flex-wrap justify-content-center m-0">
                    <i class="icon-base ti tabler-calendar-event text-primary fs-4 d-none d-sm-inline"></i>
                    <select name="month" class="form-select form-select-sm rounded-pill fw-semibold" style="width: 145px;" aria-label="Select Month">
                        @foreach(range(1, 12) as $m)
                            <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>
                                {{ \Carbon\Carbon::create(null, $m, 1)->format('F') }}
                            </option>
                        @endforeach
                    </select>
                    <select name="year" class="form-select form-select-sm rounded-pill fw-semibold" style="width: 96px;" aria-label="Select Year">
                        @foreach(range(now()->year + 1, now()->year - 2) as $y)
                            <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>
                                {{ $y }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3">
                        <i class="icon-base ti tabler-filter me-1"></i> View
                    </button>
                    @if(!$isCurrentMonth)
                        <a href="{{ route('tenant.student.attendance', ['month' => now()->month, 'year' => now()->year]) }}"
                           class="btn btn-sm btn-label-primary rounded-pill px-3">
                            Current Month
                        </a>
                    @endif
                </form>

                {{-- Next Month Button --}}
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('tenant.student.attendance', ['month' => $nextMonthDate->month, 'year' => $nextMonthDate->year]) }}"
                       class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                        {{ $nextMonthDate->format('M Y') }} <i class="icon-base ti tabler-chevron-right ms-1"></i>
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
                        <span class="text-muted small fw-semibold text-uppercase">Monthly Rate</span>
                        <span class="stu-kpi-icon bg-label-{{ $attendancePct >= 75 ? 'success' : 'danger' }} text-{{ $attendancePct >= 75 ? 'success' : 'danger' }}">
                            <i class="icon-base ti tabler-percentage"></i>
                        </span>
                    </div>
                    <div class="d-flex align-items-baseline gap-2 mb-2">
                        <h3 class="fw-bold mb-0 {{ $attendancePct >= 75 ? 'text-success' : 'text-danger' }}">
                            {{ $attendancePct }}%
                        </h3>
                        <span class="badge bg-label-{{ $attendancePct >= 75 ? 'success' : 'danger' }} rounded-pill small">
                            {{ $attendancePct >= 75 ? 'Eligible' : 'Shortage' }}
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
                        <span class="text-muted small fw-semibold text-uppercase">Present Days</span>
                        <span class="stu-kpi-icon bg-label-success text-success">
                            <i class="icon-base ti tabler-user-check"></i>
                        </span>
                    </div>
                    <h3 class="fw-bold mb-1 text-success">{{ $presentDays }}</h3>
                    <small class="text-muted d-block">
                        out of <strong class="text-heading">{{ $totalDays }}</strong> marked {{ Str::plural('day', $totalDays) }}
                        @if($lateDays > 0 || $halfDayDays > 0)
                            ({{ $lateDays > 0 ? $lateDays . ' late' : '' }}{{ $lateDays > 0 && $halfDayDays > 0 ? ', ' : '' }}{{ $halfDayDays > 0 ? $halfDayDays . ' half' : '' }})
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
                        <span class="text-muted small fw-semibold text-uppercase">Absent Days</span>
                        <span class="stu-kpi-icon bg-label-danger text-danger">
                            <i class="icon-base ti tabler-user-x"></i>
                        </span>
                    </div>
                    <h3 class="fw-bold mb-1 text-danger">{{ $absentDays }}</h3>
                    <small class="text-muted d-block">Unexcused absences</small>
                </div>
            </div>
        </div>

        {{-- Approved Leave --}}
        <div class="col-6 col-md-3">
            <div class="card h-100 stu-kpi-card">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">Approved Leave</span>
                        <span class="stu-kpi-icon bg-label-secondary text-secondary">
                            <i class="icon-base ti tabler-calendar-off"></i>
                        </span>
                    </div>
                    <h3 class="fw-bold mb-1 text-heading">{{ $leaveDays }}</h3>
                    <small class="text-muted d-block">Sanctioned leaves</small>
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
                    <span>{{ $selectedDate->format('F Y') }} Attendance</span>
                </h5>
                <small class="text-muted">{{ $student->class_section }} &middot; {{ $totalDays }} recorded school {{ Str::plural('day', $totalDays) }}</small>
            </div>

            <ul class="nav nav-pills stu-segmented-switch" id="attendanceTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link stu-segmented-btn active" id="cal-tab" data-bs-toggle="pill" data-bs-target="#tab-calendar" type="button" role="tab">
                        <i class="icon-base ti tabler-calendar"></i>
                        <span>Visual Calendar</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link stu-segmented-btn" id="list-tab" data-bs-toggle="pill" data-bs-target="#tab-list" type="button" role="tab">
                        <i class="icon-base ti tabler-list"></i>
                        <span>Detailed Log</span>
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
                        @foreach(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $dayLabel)
                            <div class="stu-cal-header-cell">{{ $dayLabel }}</div>
                        @endforeach
                        <div class="stu-cal-header-cell is-sunday">Sun</div>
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
                                 title="{{ $dateStr }}{{ $record ? ' — ' . ucwords(str_replace('_', ' ', $record->status)) . ($record->remarks ? ' (' . $record->remarks . ')' : '') : ($isSunday ? ' — Sunday (Holiday)' : '') }}">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-bold small {{ $isSunday ? 'text-danger' : ($isToday ? 'text-primary' : 'text-heading') }}">
                                        {{ $day }}
                                    </span>
                                    @if($isToday)
                                        <span class="badge bg-primary rounded-pill" style="font-size: 0.58rem; padding: 2px 5px;">Today</span>
                                    @endif
                                </div>

                                <div class="mt-auto pt-1 text-center">
                                    @if($record)
                                        @if($record->status === 'present')
                                            <span class="badge bg-success rounded-pill w-100 py-1" style="font-size: 0.68rem;">
                                                <i class="icon-base ti tabler-check"></i> <span class="stu-cal-status-text">Present</span>
                                            </span>
                                        @elseif($record->status === 'absent')
                                            <span class="badge bg-danger rounded-pill w-100 py-1" style="font-size: 0.68rem;">
                                                <i class="icon-base ti tabler-x"></i> <span class="stu-cal-status-text">Absent</span>
                                            </span>
                                        @elseif($record->status === 'late')
                                            <span class="badge bg-warning text-dark rounded-pill w-100 py-1" style="font-size: 0.68rem;">
                                                <i class="icon-base ti tabler-clock"></i> <span class="stu-cal-status-text">Late</span>
                                            </span>
                                        @elseif($record->status === 'half_day')
                                            <span class="badge bg-info rounded-pill w-100 py-1" style="font-size: 0.68rem;">
                                                <i class="icon-base ti tabler-adjustments-horizontal"></i> <span class="stu-cal-status-text">Half Day</span>
                                            </span>
                                        @elseif($record->status === 'leave')
                                            <span class="badge bg-secondary rounded-pill w-100 py-1" style="font-size: 0.68rem;">
                                                <i class="icon-base ti tabler-calendar-off"></i> <span class="stu-cal-status-text">Leave</span>
                                            </span>
                                        @else
                                            <span class="badge bg-secondary rounded-pill w-100 py-1" style="font-size: 0.68rem;">
                                                {{ ucwords(str_replace('_', ' ', $record->status)) }}
                                            </span>
                                        @endif

                                        @if($record->remarks)
                                            <small class="d-none d-md-block text-muted text-truncate mt-1" style="font-size: 0.65rem;">
                                                {{ $record->remarks }}
                                            </small>
                                        @endif
                                    @elseif($isSunday)
                                        <span class="badge bg-label-danger rounded-pill w-100 py-1" style="font-size: 0.68rem;">
                                            <span class="stu-cal-status-text">Sunday</span>
                                        </span>
                                    @elseif($isFuture)
                                        <span class="text-muted opacity-50 small">—</span>
                                    @else
                                        <span class="badge bg-label-secondary rounded-pill w-100 py-1" style="font-size: 0.68rem;">
                                            <span class="stu-cal-status-text">No Rec</span>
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
                            <span class="fw-semibold small text-muted text-uppercase">Month Legend:</span>
                            <div class="d-flex align-items-center gap-3 flex-wrap small">
                                <span class="d-inline-flex align-items-center gap-1 fw-semibold text-heading">
                                    <span class="badge bg-success rounded-circle p-1" style="width: 10px; height: 10px;"></span>
                                    Present: {{ $attendance->where('status', 'present')->count() }}
                                </span>
                                <span class="d-inline-flex align-items-center gap-1 fw-semibold text-heading">
                                    <span class="badge bg-danger rounded-circle p-1" style="width: 10px; height: 10px;"></span>
                                    Absent: {{ $absentDays }}
                                </span>
                                <span class="d-inline-flex align-items-center gap-1 fw-semibold text-heading">
                                    <span class="badge bg-warning rounded-circle p-1" style="width: 10px; height: 10px;"></span>
                                    Late: {{ $lateDays }}
                                </span>
                                <span class="d-inline-flex align-items-center gap-1 fw-semibold text-heading">
                                    <span class="badge bg-info rounded-circle p-1" style="width: 10px; height: 10px;"></span>
                                    Half Day: {{ $halfDayDays }}
                                </span>
                                <span class="d-inline-flex align-items-center gap-1 fw-semibold text-heading">
                                    <span class="badge bg-secondary rounded-circle p-1" style="width: 10px; height: 10px;"></span>
                                    Leave: {{ $leaveDays }}
                                </span>
                                <span class="d-inline-flex align-items-center gap-1 text-muted">
                                    <span class="badge bg-label-danger rounded-circle p-1" style="width: 10px; height: 10px;"></span>
                                    Sundays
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
                                <th class="ps-4">Date</th>
                                <th>Day</th>
                                <th>Status</th>
                                <th class="pe-4">Remarks</th>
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
                                    <td class="ps-4 fw-semibold text-heading">{{ $att->date?->format('d M Y') }}</td>
                                    <td class="text-muted">{{ $att->date?->format('l') }}</td>
                                    <td>
                                        <span class="badge bg-label-{{ $badgeClass }} rounded-pill text-capitalize d-inline-flex align-items-center gap-1">
                                            <i class="icon-base ti {{ $statusIcon }}" style="font-size: 0.8rem;"></i>
                                            <span>{{ str_replace('_', ' ', $att->status) }}</span>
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
                                            title="No attendance records found for {{ $selectedDate->format('F Y') }}."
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
