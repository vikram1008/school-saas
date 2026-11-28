@extends('layouts.tenant')

@section('title', 'Attendance — ' . $student->full_name)

@section('content')
<div class="parent-portal-attendance">

    {{-- Header & Back button --}}
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('tenant.parent-portal.dashboard') }}"
               class="btn btn-icon btn-label-secondary rounded-circle shadow-none" title="Back to Dashboard">
                <i class="icon-base ti tabler-arrow-left fs-5"></i>
            </a>
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h4 class="fw-bold mb-0 text-heading">{{ $student->full_name }}</h4>
                    @if($student->first_name_hi)
                        <span class="text-muted small">({{ $student->full_name_hi }})</span>
                    @endif
                    <span class="badge bg-label-primary rounded-pill px-2 py-1">
                        {{ $student->class_section }}
                    </span>
                </div>
                <p class="text-muted small mb-0">
                    Monthly Attendance Record / मासिक उपस्थिति विवरण
                </p>
            </div>
        </div>

        {{-- Apply Leave Shortcut --}}
        @if(Helper::hasModule('leave'))
        <a href="{{ route('tenant.leave.create') }}" class="btn btn-sm btn-outline-primary rounded-pill">
            <i class="icon-base ti tabler-calendar-plus me-1"></i> Apply Leave / अवकाश आवेदन
        </a>
        @endif
    </div>

    {{-- Sibling / Child Switcher (if multiple children) --}}
    @if(isset($parent) && $parent->students->count() > 1)
        <div class="card border-0 shadow-sm mb-4 rounded-3 p-2 bg-body">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="text-muted small fw-semibold px-2">
                    <i class="icon-base ti tabler-users me-1"></i> Select Child:
                </span>
                @foreach($parent->students as $sibling)
                    <a href="{{ route('tenant.parent-portal.attendance', $sibling->id) }}"
                       class="btn btn-sm {{ $sibling->id == $student->id ? 'btn-primary' : 'btn-label-secondary' }} rounded-pill">
                        {{ $sibling->first_name }} ({{ $sibling->class?->name ?? 'Class' }})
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
                            <i class="icon-base ti tabler-filter me-1"></i> View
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
                        <span class="text-muted small">Working Days</span>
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
                        <span class="text-muted small">Present / उपस्थित</span>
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
                        <span class="text-muted small">Absent / अनुपस्थित</span>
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
                            {{ $percentage >= 85 ? 'Excellent' : ($percentage >= 75 ? 'Regular' : 'Low Attendance') }}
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
                {{ $student->full_name }} · {{ $student->class_section }}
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
                    color: #64748b;
                    background: #f8fafc;
                    border-radius: 8px;
                }
                .calendar-header-cell.sunday-header {
                    color: #ef4444;
                    background: #fef2f2;
                }
                .calendar-day-box {
                    min-height: 80px;
                    padding: 8px;
                    border-radius: 10px;
                    border: 1px solid #e2e8f0;
                    background: #ffffff;
                    display: flex;
                    flex-direction: column;
                    justify-content: space-between;
                    transition: all 0.15s ease-in-out;
                }
                .calendar-day-box:hover {
                    box-shadow: 0 4px 12px rgba(0,0,0,0.06);
                    transform: translateY(-2px);
                }
                .calendar-day-box.is-today {
                    border: 2px solid #4f46e5 !important;
                    box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.15);
                }
                .calendar-day-box.status-present {
                    background: #f0fdf4;
                    border-color: #bbf7d0;
                }
                .calendar-day-box.status-absent {
                    background: #fef2f2;
                    border-color: #fecaca;
                }
                .calendar-day-box.status-late {
                    background: #fffbeb;
                    border-color: #fde68a;
                }
                .calendar-day-box.status-half_day {
                    background: #f0f9ff;
                    border-color: #bae6fd;
                }
                .calendar-day-box.status-sunday {
                    background: #f8fafc;
                    border-color: #e2e8f0;
                    opacity: 0.75;
                }
                .calendar-day-box.is-empty {
                    background: transparent;
                    border: none;
                    min-height: 0;
                }
                @media (max-width: 768px) {
                    .calendar-day-box {
                        min-height: 60px;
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
                <div class="calendar-header-cell sunday-header">Sun</div>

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
                         title="{{ $dateStr }}{{ $record ? ' — ' . ucfirst($record->status) . ($record->remarks ? ' (' . $record->remarks . ')' : '') : ($isSunday ? ' — Sunday (Holiday)' : '') }}">
                        {{-- Top: Date number & Today tag --}}
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold small {{ $isSunday ? 'text-danger' : 'text-heading' }}">
                                {{ $d }}
                            </span>
                            @if($isToday)
                                <span class="badge bg-primary rounded-pill" style="font-size: 8px; padding: 2px 4px;">Today</span>
                            @endif
                        </div>

                        {{-- Bottom: Status Pill --}}
                        <div class="mt-auto text-center pt-1">
                            @if($record)
                                @if($record->status === 'present')
                                    <span class="badge bg-success rounded-pill w-100 py-1" style="font-size: 10px;">
                                        <i class="icon-base ti tabler-check"></i> <span class="status-text">Present</span>
                                    </span>
                                @elseif($record->status === 'absent')
                                    <span class="badge bg-danger rounded-pill w-100 py-1" style="font-size: 10px;">
                                        <i class="icon-base ti tabler-x"></i> <span class="status-text">Absent</span>
                                    </span>
                                @elseif($record->status === 'late')
                                    <span class="badge bg-warning rounded-pill w-100 py-1 text-dark" style="font-size: 10px;">
                                        <i class="icon-base ti tabler-clock"></i> <span class="status-text">Late</span>
                                    </span>
                                @elseif($record->status === 'half_day')
                                    <span class="badge bg-info rounded-pill w-100 py-1" style="font-size: 10px;">
                                        <i class="icon-base ti tabler-adjustments-horizontal"></i> <span class="status-text">Half Day</span>
                                    </span>
                                @else
                                    <span class="badge bg-secondary rounded-pill w-100 py-1" style="font-size: 10px;">
                                        {{ ucfirst($record->status) }}
                                    </span>
                                @endif
                            @elseif($isSunday)
                                <span class="badge bg-label-danger rounded-pill w-100 py-1" style="font-size: 10px;">
                                    <span class="status-text">Sunday</span>
                                </span>
                            @elseif($isFuture)
                                <span class="text-muted" style="font-size: 11px;">—</span>
                            @else
                                <span class="badge bg-label-secondary rounded-pill w-100 py-1" style="font-size: 10px;">
                                    <span class="status-text">Off/No Rec</span>
                                </span>
                            @endif
                        </div>
                    </div>
                @endfor
            </div>

            {{-- Attendance Legend & Statistics Bar --}}
            <div class="border rounded-3 p-3 bg-body-tertiary">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <span class="fw-semibold small text-muted text-uppercase">Month Legend:</span>
                    <div class="d-flex align-items-center gap-3 flex-wrap" style="font-size: 12px;">
                        <div class="d-flex align-items-center gap-1">
                            <span class="badge bg-success rounded-circle p-1" style="width: 10px; height: 10px;"> </span>
                            <span class="fw-semibold">Present: {{ $present }}</span>
                        </div>
                        <div class="d-flex align-items-center gap-1">
                            <span class="badge bg-danger rounded-circle p-1" style="width: 10px; height: 10px;"> </span>
                            <span class="fw-semibold">Absent: {{ $absent }}</span>
                        </div>
                        @php
                            $lateCount = $records->where('status', 'late')->count();
                            $halfDayCount = $records->where('status', 'half_day')->count();
                        @endphp
                        @if($lateCount > 0)
                            <div class="d-flex align-items-center gap-1">
                                <span class="badge bg-warning rounded-circle p-1" style="width: 10px; height: 10px;"> </span>
                                <span class="fw-semibold">Late: {{ $lateCount }}</span>
                            </div>
                        @endif
                        @if($halfDayCount > 0)
                            <div class="d-flex align-items-center gap-1">
                                <span class="badge bg-info rounded-circle p-1" style="width: 10px; height: 10px;"> </span>
                                <span class="fw-semibold">Half Day: {{ $halfDayCount }}</span>
                            </div>
                        @endif
                        <div class="d-flex align-items-center gap-1 text-muted">
                            <span class="badge bg-label-danger rounded-circle p-1" style="width: 10px; height: 10px;"> </span>
                            <span>Sundays & Holidays</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

</div>
@endsection