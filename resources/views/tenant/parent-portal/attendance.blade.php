@extends('layouts.tenant')

@section('title', __('student.portal.attendance_title').' — '.$student->localized_full_name)

@section('content')
<div class="parent-portal-attendance">

    {{-- Header & Back button --}}
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('tenant.parent-portal.dashboard') }}"
               class="btn btn-icon btn-label-secondary rounded-circle shadow-none"                title="{{ __('student.parent_portal.back_dashboard') }}">
                <i class="icon-base ti tabler-arrow-left fs-5"></i>
            </a>
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h4 class="fw-bold mb-0 text-heading">{{ $student->localized_full_name }}</h4>
                    <span class="badge bg-label-primary rounded-pill px-2 py-1">
                        {{ $student->class_section }}
                    </span>
                </div>
                <p class="text-muted small mb-0">
                    {{ __('student.parent_portal.monthly_attendance') }}
                </p>
            </div>
        </div>

        {{-- Apply Leave Shortcut --}}
        @if(Helper::hasModule('leave'))
        <a href="{{ route('tenant.leave.create') }}" class="btn btn-sm btn-outline-primary rounded-pill">
            <i class="icon-base ti tabler-calendar-plus me-1"></i> {{ __('student.portal.dashboard.apply_leave') }}
        </a>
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
                    <a href="{{ route('tenant.parent-portal.attendance', $sibling->id) }}"
                       class="btn btn-sm {{ $sibling->id == $student->id ? 'btn-primary' : 'btn-label-secondary' }} rounded-pill">
                        {{ $sibling->localized_full_name }} ({{ $sibling->class?->name ?? __('student.common.class') }})
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Month Selector Toolbar --}}
    @php
        $prevM = $month == 1 ? 12 : $month - 1;
        $prevY = $month == 1 ? $year - 1 : $year;
        $nextM = $month == 12 ? 1 : $month + 1;
        $nextY = $month == 12 ? $year + 1 : $year;
    @endphp

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                {{-- Prev Month button --}}
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('tenant.parent-portal.attendance', [$student->id, 'month' => $prevM, 'year' => $prevY]) }}"
                       class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                        <i class="icon-base ti tabler-chevron-left me-1"></i> {{ $months[$prevM] }}
                    </a>
                </div>

                {{-- Month & Year Form --}}
                <form method="GET" class="d-flex align-items-center gap-2 flex-wrap justify-content-center m-0">
                    <div class="d-flex align-items-center gap-2">
                        <i class="icon-base ti tabler-calendar-event text-primary fs-4"></i>
                        <select name="month" class="form-select form-select-sm rounded-pill fw-semibold" style="width: 140px;">
                            @foreach($months as $m => $name)
                                <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>
                                    {{ $name }}
                                </option>
                            @endforeach
                        </select>
                        <select name="year" class="form-select form-select-sm rounded-pill fw-semibold" style="width: 100px;">
                            @foreach(range(now()->year + 1, now()->year - 2) as $y)
                                <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>
                                    {{ $y }}
                                </option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3">
                            <i class="icon-base ti tabler-filter me-1"></i> {{ __('student.attendance.view') }}
                        </button>
                    </div>
                </form>

                {{-- Next Month button --}}
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('tenant.parent-portal.attendance', [$student->id, 'month' => $nextM, 'year' => $nextY]) }}"
                       class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                        {{ $months[$nextM] }} <i class="icon-base ti tabler-chevron-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Attendance Summary Stat Cards --}}
    <div class="row g-3 mb-4">
        {{-- Total Working Days --}}
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <div class="avatar avatar-md rounded-3 bg-label-primary flex-shrink-0 d-flex align-items-center justify-content-center">
                        <i class="icon-base ti tabler-calendar-stats fs-4"></i>
                    </div>
                    <div>
                        <h4 class="fw-bold mb-0 text-heading">{{ $workingDays }}</h4>
                        <span class="text-muted small">{{ __('student.attendance.working_days') }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Present --}}
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <div class="avatar avatar-md rounded-3 bg-label-success flex-shrink-0 d-flex align-items-center justify-content-center">
                        <i class="icon-base ti tabler-user-check fs-4"></i>
                    </div>
                    <div>
                        <h4 class="fw-bold mb-0 text-success">{{ $present }}</h4>
                        <span class="text-muted small">{{ __('student.statuses.present') }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Absent --}}
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <div class="avatar avatar-md rounded-3 bg-label-danger flex-shrink-0 d-flex align-items-center justify-content-center">
                        <i class="icon-base ti tabler-user-x fs-4"></i>
                    </div>
                    <div>
                        <h4 class="fw-bold mb-0 text-danger">{{ $absent }}</h4>
                        <span class="text-muted small">{{ __('student.statuses.absent') }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Percentage --}}
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <div class="avatar avatar-md rounded-3 {{ $percentage >= 75 ? 'bg-label-success' : 'bg-label-danger' }} flex-shrink-0 d-flex align-items-center justify-content-center">
                        <i class="icon-base ti tabler-percentage fs-4"></i>
                    </div>
                    <div>
                        <h4 class="fw-bold mb-0 {{ $percentage >= 75 ? 'text-success' : 'text-danger' }}">
                            {{ $percentage }}%
                        </h4>
                        <span class="badge {{ $percentage >= 85 ? 'bg-label-success' : ($percentage >= 75 ? 'bg-label-info' : 'bg-label-danger') }} rounded-pill" style="font-size: 10px;">
                            {{ $percentage >= 85 ? __('student.parent_portal.excellent') : ($percentage >= 75 ? __('student.parent_portal.regular') : __('student.parent_portal.low_attendance')) }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modern CSS Grid Calendar --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-body border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                <i class="icon-base ti tabler-calendar text-primary"></i>
                <span>{{ $months[$month] }} {{ $year }}</span>
            </h5>
            <span class="text-muted small">
                {{ $student->localized_full_name }} · {{ $student->class_section }}
            </span>
        </div>

        <div class="card-body p-4">
            <style>
                .parent-calendar-grid {
                    display: grid;
                    grid-template-columns: repeat(7, minmax(0, 1fr));
                    gap: 8px;
                }
                .calendar-header-cell {
                    text-align: center;
                    padding: 8px 4px;
                    font-size: 13px;
                    font-weight: 600;
                    color: var(--bs-secondary-color);
                    background: var(--bs-tertiary-bg);
                    border-radius: 8px;
                }
                .calendar-header-cell.sunday-header {
                    color: #ea5455;
                    background: rgba(234, 84, 85, 0.1);
                }
                .calendar-day-box {
                    min-height: 80px;
                    padding: 8px;
                    border-radius: 10px;
                    border: 1px solid var(--bs-border-color);
                    background: var(--bs-card-bg);
                    display: flex;
                    flex-direction: column;
                    justify-content: space-between;
                    transition: all 0.15s ease-in-out;
                }
                .calendar-day-box:hover {
                    box-shadow: 0 4px 12px rgba(67, 89, 113, 0.1);
                    transform: translateY(-2px);
                }
                .calendar-day-box.is-today {
                    border: 2px solid #696cff !important;
                    box-shadow: 0 0 0 3px rgba(105, 108, 255, 0.18);
                }
                .calendar-day-box.status-present {
                    background: rgba(40, 199, 111, 0.1);
                    border-color: rgba(40, 199, 111, 0.35);
                }
                .calendar-day-box.status-absent {
                    background: rgba(234, 84, 85, 0.1);
                    border-color: rgba(234, 84, 85, 0.35);
                }
                .calendar-day-box.status-late {
                    background: rgba(255, 159, 67, 0.12);
                    border-color: rgba(255, 159, 67, 0.4);
                }
                .calendar-day-box.status-half_day {
                    background: rgba(0, 207, 232, 0.1);
                    border-color: rgba(0, 207, 232, 0.35);
                }
                .calendar-day-box.status-leave {
                    background: rgba(130, 134, 142, 0.12);
                    border-color: rgba(130, 134, 142, 0.35);
                }
                .calendar-day-box.status-sunday {
                    background: var(--bs-tertiary-bg);
                    border-color: var(--bs-border-color);
                    opacity: 0.78;
                }
                .calendar-day-box.is-empty {
                    background: transparent;
                    border: none;
                    min-height: 0;
                }
                @media (max-width: 768px) {
                    .parent-calendar-grid {
                        gap: 4px;
                    }
                    .calendar-day-box {
                        min-height: 58px;
                        padding: 4px;
                    }
                    .calendar-day-box .status-text {
                        display: none;
                    }
                }
            </style>

            {{-- Calendar Grid --}}
            <div class="parent-calendar-grid mb-4">
                {{-- Weekday Headers --}}
                @foreach(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $dayName)
                    <div class="calendar-header-cell">{{ $dayName }}</div>
                @endforeach
                <div class="calendar-header-cell sunday-header">{{ __('student.weekdays_short.sunday') }}</div>

                @php
                    $firstDayNum = \Carbon\Carbon::create($year, $month, 1)->dayOfWeek;
                    $firstDayNum = $firstDayNum === 0 ? 7 : $firstDayNum; // 1 = Monday, 7 = Sunday
                @endphp

                {{-- Blank offset cells before the 1st of the month --}}
                @for($offset = 1; $offset < $firstDayNum; $offset++)
                    <div class="calendar-day-box is-empty"></div>
                @endfor

                {{-- Days of the Month --}}
                @for($d = 1; $d <= $daysInMonth; $d++)
                    @php
                        $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
                        $record = $records->get($dateStr);
                        $dayOfWeek = \Carbon\Carbon::create($year, $month, $d)->dayOfWeek;
                        $isSunday = ($dayOfWeek === 0);
                        $isToday = ($dateStr === today()->toDateString());
                        $isFuture = ($dateStr > today()->toDateString());

                        $statusClass = 'status-default';
                        if ($record) {
                            $statusClass = 'status-' . $record->status;
                        } elseif ($isSunday) {
                            $statusClass = 'status-sunday';
                        }
                    @endphp

                    <div class="calendar-day-box {{ $statusClass }} {{ $isToday ? 'is-today' : '' }}"
                         title="{{ $dateStr }}{{ $record ? ' — ' . __('student.statuses.' . $record->status) . ($record->remarks ? ' (' . $record->remarks . ')' : '') : ($isSunday ? ' — ' . __('student.attendance.sunday_holiday') : '') }}">
                        {{-- Top: Date number & Today tag --}}
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold small {{ $isSunday ? 'text-danger' : 'text-heading' }}">
                                {{ $d }}
                            </span>
                            @if($isToday)
                                <span class="badge bg-primary rounded-pill" style="font-size: 8px; padding: 2px 4px;">{{ __('student.attendance.today') }}</span>
                            @endif
                        </div>

                        {{-- Bottom: Status Pill --}}
                        <div class="mt-auto text-center pt-1">
                            @if($record)
                                @if($record->status === 'present')
                                    <span class="badge bg-success rounded-pill w-100 py-1" style="font-size: 10px;">
                                        <i class="icon-base ti tabler-check"></i> <span class="status-text">{{ __('student.statuses.present') }}</span>
                                    </span>
                                @elseif($record->status === 'absent')
                                    <span class="badge bg-danger rounded-pill w-100 py-1" style="font-size: 10px;">
                                        <i class="icon-base ti tabler-x"></i> <span class="status-text">{{ __('student.statuses.absent') }}</span>
                                    </span>
                                @elseif($record->status === 'late')
                                    <span class="badge bg-warning rounded-pill w-100 py-1 text-dark" style="font-size: 10px;">
                                        <i class="icon-base ti tabler-clock"></i> <span class="status-text">{{ __('student.statuses.late') }}</span>
                                    </span>
                                @elseif($record->status === 'half_day')
                                    <span class="badge bg-info rounded-pill w-100 py-1" style="font-size: 10px;">
                                        <i class="icon-base ti tabler-adjustments-horizontal"></i> <span class="status-text">{{ __('student.statuses.half_day') }}</span>
                                    </span>
                                @elseif($record->status === 'leave')
                                    <span class="badge bg-secondary rounded-pill w-100 py-1" style="font-size: 10px;">
                                        <i class="icon-base ti tabler-calendar-off"></i> <span class="status-text">{{ __('student.statuses.leave') }}</span>
                                    </span>
                                @else
                                    <span class="badge bg-secondary rounded-pill w-100 py-1" style="font-size: 10px;">
                                        {{ __('student.statuses.' . $record->status) }}
                                    </span>
                                @endif
                            @elseif($isSunday)
                                <span class="badge bg-label-danger rounded-pill w-100 py-1" style="font-size: 10px;">
                                    <span class="status-text">{{ __('student.weekdays.sunday') }}</span>
                                </span>
                            @elseif($isFuture)
                                <span class="text-muted" style="font-size: 11px;">—</span>
                            @else
                                <span class="badge bg-label-secondary rounded-pill w-100 py-1" style="font-size: 10px;">
                                    <span class="status-text">{{ __('student.attendance.no_record') }}</span>
                                </span>
                            @endif
                        </div>
                    </div>
                @endfor
            </div>

            {{-- Attendance Legend & Statistics Bar --}}
            <div class="border rounded-3 p-3 bg-body-tertiary">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <span class="fw-semibold small text-muted text-uppercase">{{ __('student.attendance.legend') }}</span>
                    <div class="d-flex align-items-center gap-3 flex-wrap" style="font-size: 12px;">
                        <div class="d-flex align-items-center gap-1">
                            <span class="badge bg-success rounded-circle p-1" style="width: 10px; height: 10px;"> </span>
                            <span class="fw-semibold">{{ __('student.statuses.present') }}: {{ $present }}</span>
                        </div>
                        <div class="d-flex align-items-center gap-1">
                            <span class="badge bg-danger rounded-circle p-1" style="width: 10px; height: 10px;"> </span>
                            <span class="fw-semibold">{{ __('student.statuses.absent') }}: {{ $absent }}</span>
                        </div>
                        @php
                            $lateCount = $records->where('status', 'late')->count();
                            $halfDayCount = $records->where('status', 'half_day')->count();
                            $leaveCount = $records->where('status', 'leave')->count();
                        @endphp
                        @if($lateCount > 0)
                            <div class="d-flex align-items-center gap-1">
                                <span class="badge bg-warning rounded-circle p-1" style="width: 10px; height: 10px;"> </span>
                                <span class="fw-semibold">{{ __('student.statuses.late') }}: {{ $lateCount }}</span>
                            </div>
                        @endif
                        @if($halfDayCount > 0)
                            <div class="d-flex align-items-center gap-1">
                                <span class="badge bg-info rounded-circle p-1" style="width: 10px; height: 10px;"> </span>
                                <span class="fw-semibold">{{ __('student.statuses.half_day') }}: {{ $halfDayCount }}</span>
                            </div>
                        @endif
                        @if($leaveCount > 0)
                            <div class="d-flex align-items-center gap-1">
                                <span class="badge bg-secondary rounded-circle p-1" style="width: 10px; height: 10px;"> </span>
                                <span class="fw-semibold">{{ __('student.statuses.leave') }}: {{ $leaveCount }}</span>
                            </div>
                        @endif
                        <div class="d-flex align-items-center gap-1 text-muted">
                            <span class="badge bg-label-danger rounded-circle p-1" style="width: 10px; height: 10px;"> </span>
                            <span>{{ __('student.attendance.sunday_holiday') }}</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

</div>
@endsection