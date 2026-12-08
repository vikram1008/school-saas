@extends('layouts.tenant')

@section('title', 'Attendance - ' . ($student->full_name ?? $student->first_name))

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Common Portal Header --}}
    @include('tenant.students.partials.portal-header', ['student' => $student, 'activeYear' => $activeYear])

    @php
        $selectedDate = \Carbon\Carbon::create($year, $month, 1);
        $prevMonthDate = $selectedDate->copy()->subMonth();
        $nextMonthDate = $selectedDate->copy()->addMonth();
        $daysInMonth = $selectedDate->daysInMonth;
        $firstDayOfWeek = $selectedDate->dayOfWeekIso; // 1 (Mon) to 7 (Sun)
    @endphp

    {{-- Month Filter Bar --}}
    <div class="card mb-4 border-0 shadow-xs">
        <div class="card-body py-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('tenant.student.attendance', ['month' => $prevMonthDate->month, 'year' => $prevMonthDate->year]) }}"
                       class="btn btn-sm btn-icon btn-outline-secondary rounded-circle" title="Previous Month">
                        <i class="ti tabler-chevron-left"></i>
                    </a>
                    <h5 class="mb-0 fw-bold text-heading">
                        {{ $selectedDate->format('F Y') }}
                    </h5>
                    <a href="{{ route('tenant.student.attendance', ['month' => $nextMonthDate->month, 'year' => $nextMonthDate->year]) }}"
                       class="btn btn-sm btn-icon btn-outline-secondary rounded-circle" title="Next Month">
                        <i class="ti tabler-chevron-right"></i>
                    </a>
                </div>

                <form method="GET" action="{{ route('tenant.student.attendance') }}" class="d-flex align-items-center gap-2">
                    <select name="month" class="form-select form-select-sm" style="width: 140px;">
                        @foreach(range(1, 12) as $m)
                            <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>
                                {{ \Carbon\Carbon::create(null, $m, 1)->format('F') }}
                            </option>
                        @endforeach
                    </select>
                    <select name="year" class="form-select form-select-sm" style="width: 100px;">
                        @foreach(range(now()->year - 2, now()->year + 1) as $y)
                            <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>
                                {{ $y }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="ti tabler-filter me-1"></i> Go
                    </button>
                    @if($month != now()->month || $year != now()->year)
                        <a href="{{ route('tenant.student.attendance', ['month' => now()->month, 'year' => now()->year]) }}"
                           class="btn btn-sm btn-outline-secondary">
                            Today
                        </a>
                    @endif
                </form>
            </div>
        </div>
    </div>

    {{-- Attendance Summary Cards --}}
    <div class="row g-3 mb-4">
        {{-- Attendance Standing --}}
        <div class="col-sm-6 col-md-3">
            <div class="card h-100 border-0 shadow-xs">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small fw-medium">Monthly Rate</span>
                        <span class="badge bg-label-{{ $attendancePct >= 75 ? 'success' : 'danger' }} small">
                            {{ $attendancePct >= 75 ? 'Eligible' : 'Shortage' }}
                        </span>
                    </div>
                    <h3 class="fw-bold mb-1 {{ $attendancePct >= 75 ? 'text-success' : 'text-danger' }}">
                        {{ $attendancePct }}%
                    </h3>
                    <div class="progress" style="height: 5px; border-radius: 99px;">
                        <div class="progress-bar bg-{{ $attendancePct >= 75 ? 'success' : 'danger' }}"
                             style="width: {{ min(100, $attendancePct) }}%"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Present --}}
        <div class="col-sm-6 col-md-3">
            <div class="card h-100 border-0 shadow-xs">
                <div class="card-body p-3">
                    <span class="text-muted small fw-medium">Present Days</span>
                    <h3 class="fw-bold mb-0 text-success">{{ $presentDays }}</h3>
                    <small class="text-muted">out of {{ $totalDays }} marked days</small>
                </div>
            </div>
        </div>

        {{-- Absent --}}
        <div class="col-sm-6 col-md-3">
            <div class="card h-100 border-0 shadow-xs">
                <div class="card-body p-3">
                    <span class="text-muted small fw-medium">Absent Days</span>
                    <h3 class="fw-bold mb-0 text-danger">{{ $absentDays }}</h3>
                    <small class="text-muted">unexcused absences</small>
                </div>
            </div>
        </div>

        {{-- Leave & Other --}}
        <div class="col-sm-6 col-md-3">
            <div class="card h-100 border-0 shadow-xs">
                <div class="card-body p-3">
                    <span class="text-muted small fw-medium">Approved Leave</span>
                    <h3 class="fw-bold mb-0 text-secondary">{{ $leaveDays }}</h3>
                    <small class="text-muted">sanctioned leaves</small>
                </div>
            </div>
        </div>
    </div>

    {{-- View Switcher Pills --}}
    <ul class="nav nav-pills mb-3 gap-2" id="attendanceTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active btn-sm" id="cal-tab" data-bs-toggle="pill" data-bs-target="#tab-calendar" type="button" role="tab">
                <i class="ti tabler-calendar me-1"></i> Visual Calendar
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link btn-sm" id="list-tab" data-bs-toggle="pill" data-bs-target="#tab-list" type="button" role="tab">
                <i class="ti tabler-list me-1"></i> Detailed Log
            </button>
        </li>
    </ul>

    <div class="tab-content p-0" id="attendanceTabContent">

        {{-- 1. Calendar View --}}
        <div class="tab-pane fade show active" id="tab-calendar" role="tabpanel">
            <div class="card border-0 shadow-xs">
                <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h6 class="card-title mb-0 fw-semibold">
                        Monthly Attendance Grid &bull; {{ $selectedDate->format('F Y') }}
                    </h6>
                    {{-- Legend --}}
                    <div class="d-flex align-items-center gap-3 flex-wrap small">
                        <span class="d-inline-flex align-items-center gap-1">
                            <span class="badge rounded-circle p-1 bg-success" style="width:10px;height:10px;"></span> Present
                        </span>
                        <span class="d-inline-flex align-items-center gap-1">
                            <span class="badge rounded-circle p-1 bg-danger" style="width:10px;height:10px;"></span> Absent
                        </span>
                        <span class="d-inline-flex align-items-center gap-1">
                            <span class="badge rounded-circle p-1 bg-warning" style="width:10px;height:10px;"></span> Late
                        </span>
                        <span class="d-inline-flex align-items-center gap-1">
                            <span class="badge rounded-circle p-1 bg-info" style="width:10px;height:10px;"></span> Half Day
                        </span>
                        <span class="d-inline-flex align-items-center gap-1">
                            <span class="badge rounded-circle p-1 bg-secondary" style="width:10px;height:10px;"></span> Leave
                        </span>
                    </div>
                </div>

                <div class="card-body p-3">
                    <style>
                        .stu-cal-grid {
                            display: grid;
                            grid-template-columns: repeat(7, minmax(0, 1fr));
                            gap: 8px;
                        }
                        @media (max-width: 768px) {
                            .stu-cal-grid {
                                gap: 4px;
                            }
                            .stu-cal-cell {
                                min-height: 58px !important;
                                padding: 5px !important;
                            }
                            .stu-cal-badge-text {
                                display: none;
                            }
                        }
                    </style>
                    {{-- Day Header --}}
                    <div class="stu-cal-grid text-center fw-semibold small text-muted text-uppercase mb-2">
                        <div>Mon</div>
                        <div>Tue</div>
                        <div>Wed</div>
                        <div>Thu</div>
                        <div>Fri</div>
                        <div>Sat</div>
                        <div class="text-danger">Sun</div>
                    </div>

                    {{-- Calendar Grid --}}
                    <div class="stu-cal-grid text-center">
                        {{-- Empty slots before the first day --}}
                        @for($i = 1; $i < $firstDayOfWeek; $i++)
                            <div>
                                <div class="p-3 rounded-3 opacity-25 stu-cal-cell" style="min-height: 72px; background: var(--bs-tertiary-bg);"></div>
                            </div>
                        @endfor

                        @for($day = 1; $day <= $daysInMonth; $day++)
                            @php
                                $currentDayDate = \Carbon\Carbon::create($year, $month, $day);
                                $dateStr = $currentDayDate->toDateString();
                                $record = $attendance[$dateStr] ?? null;
                                $isSunday = $currentDayDate->isSunday();
                                $isToday = $currentDayDate->isToday();

                                $statusStyle = match($record?->status) {
                                    'present'  => 'background-color: rgba(40, 199, 111, 0.12); border: 1px solid rgba(40, 199, 111, 0.45);',
                                    'absent'   => 'background-color: rgba(234, 84, 85, 0.12); border: 1px solid rgba(234, 84, 85, 0.45);',
                                    'late'     => 'background-color: rgba(255, 159, 67, 0.12); border: 1px solid rgba(255, 159, 67, 0.45);',
                                    'half_day' => 'background-color: rgba(0, 207, 232, 0.12); border: 1px solid rgba(0, 207, 232, 0.45);',
                                    'leave'    => 'background-color: rgba(168, 170, 174, 0.12); border: 1px solid rgba(168, 170, 174, 0.45);',
                                    default    => $isSunday
                                        ? 'background-color: var(--bs-tertiary-bg); border: 1px dashed var(--bs-border-color);'
                                        : 'background-color: var(--bs-card-bg); border: 1px solid var(--bs-border-color);',
                                };
                            @endphp

                            <div>
                                <div class="p-2 rounded-3 text-start position-relative d-flex flex-column justify-content-between stu-cal-cell"
                                     style="min-height: 72px; {{ $statusStyle }} {{ $isToday ? 'box-shadow: 0 0 0 2px #696cff;' : '' }}"
                                     title="{{ $dateStr }}{{ $record ? ' — ' . ucwords(str_replace('_', ' ', $record->status)) . ($record->remarks ? ' (' . $record->remarks . ')' : '') : '' }}">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fw-bold {{ $isSunday ? 'text-danger' : ($isToday ? 'text-primary' : 'text-heading') }}" style="font-size: 0.9rem;">
                                            {{ $day }}
                                        </span>
                                        @if($isToday)
                                            <span class="badge bg-primary rounded-pill p-1" style="font-size: 0.6rem;">Today</span>
                                        @endif
                                    </div>

                                    <div class="mt-1">
                                        @if($record)
                                            <span class="badge rounded-pill text-capitalize small px-2 py-0"
                                                  style="font-size: 0.68rem;
                                                  @if($record->status === 'present') background:#28c76f; color:#fff;
                                                  @elseif($record->status === 'absent') background:#ea5455; color:#fff;
                                                  @elseif($record->status === 'late') background:#ff9f43; color:#fff;
                                                  @elseif($record->status === 'half_day') background:#00cfe8; color:#fff;
                                                  @else background:#82868e; color:#fff; @endif">
                                                <span class="stu-cal-badge-text">{{ str_replace('_', ' ', $record->status) }}</span>
                                                <span class="d-inline d-md-none">{{ strtoupper(substr($record->status, 0, 1)) }}</span>
                                            </span>
                                            @if($record->remarks)
                                                <small class="d-none d-md-block text-muted text-truncate mt-1" style="font-size: 0.65rem;" title="{{ $record->remarks }}">
                                                    {{ $record->remarks }}
                                                </small>
                                            @endif
                                        @elseif($isSunday)
                                            <span class="text-muted small stu-cal-badge-text" style="font-size: 0.7rem; font-style: italic;">Weekend</span>
                                        @else
                                            <span class="text-muted small opacity-50" style="font-size: 0.7rem;">—</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endfor

                        {{-- Remaining slots to fill the final week row --}}
                        @php
                            $totalCells = ($firstDayOfWeek - 1) + $daysInMonth;
                            $trailingEmpty = (7 - ($totalCells % 7)) % 7;
                        @endphp
                        @for($j = 0; $j < $trailingEmpty; $j++)
                            <div>
                                <div class="p-3 rounded-3 opacity-25 stu-cal-cell" style="min-height: 72px; background: var(--bs-tertiary-bg);"></div>
                            </div>
                        @endfor
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. Detailed List View --}}
        <div class="tab-pane fade" id="tab-list" role="tabpanel">
            <div class="card border-0 shadow-xs">
                <div class="card-header bg-transparent border-bottom py-3">
                    <h6 class="card-title mb-0 fw-semibold">Daily Attendance Log Table</h6>
                </div>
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
                                @endphp
                                <tr>
                                    <td class="ps-4 fw-medium text-heading">{{ $att->date?->format('d M Y') }}</td>
                                    <td class="text-muted">{{ $att->date?->format('l') }}</td>
                                    <td>
                                        <span class="badge bg-label-{{ $badgeClass }} rounded-pill text-capitalize">
                                            {{ str_replace('_', ' ', $att->status) }}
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
