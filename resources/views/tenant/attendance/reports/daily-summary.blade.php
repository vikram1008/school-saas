@extends('layouts.tenant')

@section('title', 'Daily Attendance Summary')

@section('page-style')
@include('tenant.attendance.partials.workspace-styles')
@endsection

@section('content')
@php
    $carbonDate = \Carbon\Carbon::parse($date);
    $prevDate = $carbonDate->copy()->subDay()->toDateString();
    $nextDate = $carbonDate->copy()->addDay()->toDateString();
    $todayDate = today()->toDateString();
    $isToday = $date === $todayDate;
    $canViewStudentReports = $canViewStudentReports ?? (bool) auth('tenant')->user()?->hasPermission('can_view_attendance_reports');
    $pendingCount = ($classCompletion['unmarked'] ?? 0) + ($classCompletion['partial'] ?? 0);
@endphp

<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 55%, #3b82f6 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.08); top: -50px; right: -40px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.05); bottom: -30px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-report-analytics" style="font-size:.85rem;"></i>
                        Daily Roll-Up
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">Daily Summary / दैनिक सारांश</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.88);">School-wide student and staff attendance overview for {{ $carbonDate->format('d F Y (l)') }}.</p>
                </div>
                <div class="d-flex gap-2 flex-wrap att-no-print">
                    @if($canViewStudentReports)
                    <a href="{{ route('tenant.attendance.reports.daily.export', ['date' => $date]) }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="icon-base ti tabler-file-spreadsheet me-1"></i> Excel
                    </a>
                    <a href="{{ route('tenant.attendance.reports.students.monthly') }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="icon-base ti tabler-calendar-stats me-1"></i> Student Monthly
                    </a>
                    @endif
                    @if(Helper::hasModule('staff_attendance') && auth('tenant')->user()?->hasPermission('can_view_staff_attendance_reports'))
                    <a href="{{ route('tenant.attendance.reports.staff.monthly') }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="icon-base ti tabler-users me-1"></i> Staff Monthly
                    </a>
                    @endif
                    <button type="button" onclick="window.print()" class="btn fw-semibold px-3"
                            style="background: #fff; color: #1d4ed8; border-radius: .75rem; border: none; box-shadow: 0 4px 12px rgba(0,0,0,.1);">
                        <i class="icon-base ti tabler-printer me-1"></i> Print
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Date Filter with Stepper --}}
    <div class="card mb-4 att-no-print" style="border-radius: 1rem;">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('tenant.attendance.reports.daily') }}" id="dailySummaryFilterForm">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                    <div>
                        <label class="form-label fw-semibold small mb-1 d-flex align-items-center gap-2">
                            <span>Report Date</span>
                            @if($isToday)
                                <span class="badge bg-label-success" style="font-size: 10px;">Today</span>
                            @endif
                        </label>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <div class="att-date-stepper">
                                <a href="{{ route('tenant.attendance.reports.daily', ['date' => $prevDate]) }}"
                                   class="att-step-btn" title="Previous day ({{ \Carbon\Carbon::parse($prevDate)->format('d M') }})">
                                    <i class="ti tabler-chevron-left"></i>
                                </a>
                                <div class="att-date-input-wrap">
                                    <i class="ti tabler-calendar att-date-icon"></i>
                                    <input type="text"
                                           name="date"
                                           id="summaryDate"
                                           class="form-control flatpickr-input"
                                           placeholder="Select date"
                                           value="{{ $date }}"
                                           autocomplete="off" readonly>
                                </div>
                                <a href="{{ route('tenant.attendance.reports.daily', ['date' => $nextDate]) }}"
                                   class="att-step-btn" title="Next day ({{ \Carbon\Carbon::parse($nextDate)->format('d M') }})">
                                    <i class="ti tabler-chevron-right"></i>
                                </a>
                            </div>
                            @unless($isToday)
                                <a href="{{ route('tenant.attendance.reports.daily', ['date' => $todayDate]) }}"
                                   class="btn btn-sm btn-label-primary rounded-pill px-3">
                                    Jump to Today
                                </a>
                            @endunless
                        </div>
                    </div>

                    @if($canViewStudentReports)
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="badge bg-label-info rounded-pill px-3 py-2">
                            <i class="ti tabler-checks me-1"></i>
                            Classes Completed: {{ $classCompletion['completed'] ?? 0 }} / {{ $classCompletion['total_classes'] ?? 0 }}
                        </span>
                        @if($pendingCount > 0)
                            <button type="button" class="btn btn-sm btn-label-warning rounded-pill px-3"
                                    onclick="setDailyClassFilter('pending')">
                                <i class="ti tabler-alert-circle me-1"></i>
                                {{ $pendingCount }} Pending Marking
                            </button>
                        @endif
                    </div>
                    @endif
                </div>
            </form>
        </div>
    </div>

    @if($canViewStudentReports && $schoolTotals)
    {{-- School Student Totals --}}
    <div class="row row-cols-2 row-cols-sm-3 row-cols-lg-6 g-3 mb-4">
        @php
            $kpiCards = [
                ['label' => 'Total Students', 'value' => $schoolTotals['total'], 'color' => 'primary', 'icon' => 'tabler-users'],
                ['label' => 'Present',        'value' => $schoolTotals['present'], 'color' => 'success', 'icon' => 'tabler-user-check'],
                ['label' => 'Absent',         'value' => $schoolTotals['absent'], 'color' => 'danger', 'icon' => 'tabler-user-x'],
                ['label' => 'Late',           'value' => $schoolTotals['late'], 'color' => 'warning', 'icon' => 'tabler-clock-exclamation'],
                ['label' => 'Marked',         'value' => $schoolTotals['marked'], 'color' => 'info', 'icon' => 'tabler-clipboard-check'],
                ['label' => 'Attendance Rate','value' => $schoolTotals['rate'] . '%', 'color' => $schoolTotals['rate'] >= 75 ? 'success' : 'danger', 'icon' => 'tabler-percentage'],
            ];
        @endphp
        @foreach($kpiCards as $kpi)
            <div class="col">
                <div class="att-stat-pill d-flex align-items-center gap-2">
                    <span class="att-stat-icon bg-label-{{ $kpi['color'] }}">
                        <i class="ti {{ $kpi['icon'] }} text-{{ $kpi['color'] }}"></i>
                    </span>
                    <div class="min-w-0">
                        <h5 class="fw-bold mb-0 text-{{ $kpi['color'] }}">{{ $kpi['value'] }}</h5>
                        <p class="text-muted mb-0 text-truncate" style="font-size: 0.74rem; font-weight: 600;">
                            {{ $kpi['label'] }}
                        </p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    @endif

    {{-- Staff Daily Roll-Up Card --}}
    @if($staffSummary !== null)
        <div class="card att-mark-card mb-4">
            <div class="att-mark-header d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <div>
                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                        <h5 class="mb-0 fw-bold d-flex align-items-center gap-2">
                            <span class="avatar-initial rounded bg-label-primary d-inline-flex align-items-center justify-content-center"
                                  style="width: 28px; height: 28px; font-size: 0.95rem;">
                                <i class="ti tabler-id-badge text-primary"></i>
                            </span>
                            Staff Attendance Overview
                        </h5>
                        @if($staffSummary['marked'] === 0)
                            <span class="badge bg-label-warning rounded-pill">Not Marked Yet</span>
                        @elseif($staffSummary['marked'] < $staffSummary['total'])
                            <span class="badge bg-label-info rounded-pill">Partial ({{ $staffSummary['marked'] }}/{{ $staffSummary['total'] }})</span>
                        @else
                            <span class="badge bg-label-success rounded-pill">Complete ({{ $staffSummary['marked'] }}/{{ $staffSummary['total'] }})</span>
                        @endif
                    </div>
                    <p class="text-muted small mb-0">
                        {{ $staffSummary['present'] }} Present · {{ $staffSummary['absent'] }} Absent · {{ $staffSummary['late'] }} Late · {{ $staffSummary['leave'] }} Leave · Rate: <strong>{{ $staffSummary['rate'] }}%</strong>
                    </p>
                </div>
                @if(auth('tenant')->user()?->hasPermission('can_mark_staff_attendance'))
                <a href="{{ route('tenant.attendance.staff.index', ['date' => $date]) }}"
                   class="btn btn-sm btn-outline-primary rounded-pill px-3 att-no-print">
                    <i class="ti tabler-edit me-1"></i>
                    {{ $staffSummary['marked'] > 0 ? 'Review / Edit Staff' : 'Mark Staff Attendance' }}
                </a>
                @endif
            </div>
        </div>
    @endif

    @if($canViewStudentReports)
    {{-- Per Class Summary --}}
    <div class="card att-mark-card">
        <div class="att-mark-header d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2">
            <div>
                <h5 class="mb-0 fw-bold">
                    <i class="icon-base ti tabler-layout-grid me-2 text-primary"></i>
                    Class-wise Student Summary — {{ $carbonDate->format('d M Y, l') }}
                </h5>
            </div>
            <span class="text-muted small">
                Showing <strong id="dailyVisibleCount">{{ $classSummaries->count() }}</strong> of {{ $classSummaries->count() }} classes
            </span>
        </div>

        <div class="att-toolbar att-no-print">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <div class="att-search-wrap">
                        <i class="ti tabler-search att-search-icon"></i>
                        <input type="text" id="dailyClassSearch" class="form-control form-control-sm"
                               placeholder="Search class..." autocomplete="off">
                    </div>

                    <button type="button" class="att-filter-chip active" data-daily-filter="all">
                        All ({{ $classSummaries->count() }})
                    </button>
                    <button type="button" class="att-filter-chip" data-daily-filter="pending">
                        Pending ({{ $pendingCount }})
                    </button>
                    <button type="button" class="att-filter-chip" data-daily-filter="completed">
                        Completed ({{ $classCompletion['completed'] ?? 0 }})
                    </button>
                    <button type="button" class="att-filter-chip" data-daily-filter="low">
                        Below 75%
                    </button>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover att-table" id="dailySummaryTable">
                <thead>
                    <tr>
                        <th>Class</th>
                        <th class="text-center">Students</th>
                        <th class="text-center">Marked</th>
                        <th class="text-center text-success">Present</th>
                        <th class="text-center text-danger">Absent</th>
                        <th class="text-center text-warning">Late</th>
                        <th class="text-center">Leave / HD</th>
                        <th style="min-width: 150px;">Attendance %</th>
                        <th class="text-center att-no-print">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($classSummaries as $summary)
                        @php
                            $pct = $summary['rate'];
                            $pctColor = $pct >= 75 ? 'success' : ($pct >= 50 ? 'warning' : 'danger');
                            $isPending = $summary['total'] > 0 && $summary['marked'] < $summary['total'];
                            $isCompleted = $summary['total'] > 0 && $summary['marked'] >= $summary['total'];
                        @endphp
                        <tr class="daily-class-row"
                            data-class-name="{{ strtolower($summary['class']->name) }}"
                            data-pending="{{ $isPending ? '1' : '0' }}"
                            data-completed="{{ $isCompleted ? '1' : '0' }}"
                            data-low="{{ $summary['marked'] > 0 && $pct < 75 ? '1' : '0' }}">
                            <td class="fw-semibold">{{ $summary['class']->name }}</td>
                            <td class="text-center">{{ $summary['total'] }}</td>
                            <td class="text-center">
                                @if($summary['total'] === 0)
                                    <span class="badge bg-label-secondary">0</span>
                                @elseif($summary['marked'] === 0)
                                    <span class="badge bg-label-warning">0 / {{ $summary['total'] }}</span>
                                @elseif($summary['marked'] < $summary['total'])
                                    <span class="badge bg-label-info">{{ $summary['marked'] }} / {{ $summary['total'] }}</span>
                                @else
                                    <span class="badge bg-label-success">{{ $summary['marked'] }} / {{ $summary['total'] }}</span>
                                @endif
                            </td>
                            <td class="text-center fw-bold text-success">{{ $summary['present'] }}</td>
                            <td class="text-center fw-bold text-danger">{{ $summary['absent'] }}</td>
                            <td class="text-center fw-bold text-warning">{{ $summary['late'] }}</td>
                            <td class="text-center text-muted small">
                                {{ $summary['leave'] }} / {{ $summary['half_day'] }}
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height:6px;">
                                        <div class="progress-bar bg-{{ $pctColor }}"
                                             style="width:{{ $pct }}%"></div>
                                    </div>
                                    <span class="badge bg-label-{{ $pctColor }}" style="min-width: 44px;">
                                        {{ $pct }}%
                                    </span>
                                </div>
                            </td>
                            <td class="text-center att-no-print">
                                @if(! empty($summary['can_mark']))
                                <a href="{{ route('tenant.attendance.students.index', array_filter(['class_id' => $summary['class']->id, 'section_id' => $summary['mark_section_id'] ?? null, 'date' => $date])) }}"
                                   class="btn btn-sm {{ $isPending ? 'btn-primary' : 'btn-outline-primary' }}">
                                    <i class="icon-base ti {{ $summary['marked'] > 0 ? 'tabler-edit' : 'tabler-check' }} me-1"></i>
                                    {{ $summary['marked'] > 0 ? 'Edit' : 'Mark' }}
                                </a>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr data-export-skip="1">
                            <td colspan="9" class="p-0">
                                <x-empty-state
                                    icon="layout-grid-remove"
                                    color="secondary"
                                    compact
                                    title="No classes found."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif

</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    flatpickr('#summaryDate', {
        dateFormat:  'Y-m-d',
        altInput:    true,
        altFormat:   'D, d M Y',
        defaultDate: '{{ $date }}',
        allowInput:  false,
        onChange: function(selectedDates, dateStr) {
            const form = document.getElementById('dailySummaryFilterForm');
            if (form) {
                form.querySelector('[name="date"]').value = dateStr;
                form.submit();
            }
        },
    });

    let activeDailyFilter = 'all';
    let dailyQuery = '';

    function applyDailyFilters() {
        const rows = Array.from(document.querySelectorAll('.daily-class-row'));
        let visible = 0;
        rows.forEach(row => {
            const matchesSearch = !dailyQuery || (row.dataset.className || '').includes(dailyQuery);
            let matchesChip = true;
            if (activeDailyFilter === 'pending') matchesChip = row.dataset.pending === '1';
            else if (activeDailyFilter === 'completed') matchesChip = row.dataset.completed === '1';
            else if (activeDailyFilter === 'low') matchesChip = row.dataset.low === '1';

            const show = matchesSearch && matchesChip;
            row.classList.toggle('d-none', !show);
            if (show) visible++;
        });
        const countEl = document.getElementById('dailyVisibleCount');
        if (countEl) countEl.textContent = visible;
    }

    window.setDailyClassFilter = function(filter) {
        activeDailyFilter = filter;
        document.querySelectorAll('[data-daily-filter]').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.dailyFilter === filter);
        });
        applyDailyFilters();
    };

    document.getElementById('dailyClassSearch')?.addEventListener('input', function() {
        dailyQuery = this.value.trim().toLowerCase();
        applyDailyFilters();
    });

    document.querySelectorAll('[data-daily-filter]').forEach(btn => {
        btn.addEventListener('click', () => setDailyClassFilter(btn.dataset.dailyFilter));
    });
});
</script>
@endpush
@endsection
