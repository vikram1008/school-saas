@extends('layouts.tenant')

@section('title', 'Staff Monthly Attendance')

@section('page-style')
@include('tenant.attendance.partials.workspace-styles')
@endsection

@section('content')
@php
    $currentMonthDate = \Carbon\Carbon::create($year, $month, 1);
    $prevMonthDate = $currentMonthDate->copy()->subMonth();
    $nextMonthDate = $currentMonthDate->copy()->addMonth();
    $monthQuery = array_filter(['staff_type' => $staffType]);
@endphp

<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #4f46e5 0%, #6366f1 55%, #8b5cf6 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.08); top: -50px; right: -40px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.05); bottom: -30px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-id-badge" style="font-size:.85rem;"></i>
                        Staff Analytics
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">Staff Monthly Report / स्टाफ मासिक रिपोर्ट</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.88);">Monthly attendance summary, present days, leaves, and absence counts for {{ $months[$month] }} {{ $year }}.</p>
                </div>
                <div class="d-flex gap-2 flex-wrap att-no-print">
                    @if(auth('tenant')->user()?->hasPermission('can_mark_staff_attendance'))
                    <a href="{{ route('tenant.attendance.staff.index') }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-calendar-user me-1"></i> Daily Staff Attendance
                    </a>
                    @endif
                    @if($reportData->count() > 0)
                        <button type="button"
                                onclick="attExportTableCsv('#staffMonthlyTable', 'staff_attendance_{{ $year }}_{{ str_pad((string)$month, 2, '0', STR_PAD_LEFT) }}.csv')"
                                class="btn fw-semibold px-3"
                                style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                            <i class="icon-base ti tabler-download me-1"></i> CSV
                        </button>
                    @endif
                    <button type="button" onclick="window.print()" class="btn fw-semibold px-3"
                            style="background: #fff; color: #4f46e5; border-radius: .75rem; border: none; box-shadow: 0 4px 12px rgba(0,0,0,.1);">
                        <i class="icon-base ti tabler-printer me-1"></i> Print Report
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card mb-4 att-no-print" style="border-radius: 1rem;">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('tenant.attendance.reports.staff.monthly') }}">
                <div class="row g-3 align-items-end">
                    <div class="col-xl-4 col-lg-5 col-md-6">
                        <label class="form-label fw-semibold small mb-1">Month & Year</label>
                        <div class="d-flex align-items-center gap-2">
                            <a href="{{ route('tenant.attendance.reports.staff.monthly', array_merge($monthQuery, ['month' => $prevMonthDate->month, 'year' => $prevMonthDate->year])) }}"
                               class="btn btn-sm btn-icon btn-outline-secondary" title="Previous Month ({{ $prevMonthDate->format('M Y') }})">
                                <i class="ti tabler-chevron-left"></i>
                            </a>
                            <select name="month" class="form-select form-select-sm">
                                @foreach($months as $m => $name)
                                    <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>
                                        {{ $name }}
                                    </option>
                                @endforeach
                            </select>
                            <select name="year" class="form-select form-select-sm" style="max-width: 96px;">
                                @foreach(range(now()->year, now()->year - 2) as $y)
                                    <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                                @endforeach
                            </select>
                            <a href="{{ route('tenant.attendance.reports.staff.monthly', array_merge($monthQuery, ['month' => $nextMonthDate->month, 'year' => $nextMonthDate->year])) }}"
                               class="btn btn-sm btn-icon btn-outline-secondary" title="Next Month ({{ $nextMonthDate->format('M Y') }})">
                                <i class="ti tabler-chevron-right"></i>
                            </a>
                        </div>
                    </div>

                    <div class="col-xl-3 col-lg-3 col-md-4">
                        <label class="form-label fw-semibold small mb-1">Staff Type</label>
                        <select name="staff_type" class="form-select form-select-sm">
                            <option value="">All Staff Types</option>
                            @foreach(\App\Models\StaffProfile::typeLabels() as $val => $lbl)
                                <option value="{{ $val }}" {{ $staffType === $val ? 'selected' : '' }}>
                                    {{ $lbl }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-xl-2 col-lg-2 col-md-2">
                        <button type="submit" class="btn btn-sm btn-primary w-100">
                            <i class="icon-base ti tabler-filter me-1"></i> Generate
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Summary KPI Strip --}}
    <div class="row row-cols-2 row-cols-md-4 g-3 mb-4">
        <div class="col">
            <div class="att-stat-pill d-flex align-items-center gap-2">
                <span class="att-stat-icon bg-label-primary">
                    <i class="ti tabler-users text-primary"></i>
                </span>
                <div>
                    <h5 class="fw-bold mb-0">{{ $reportSummary['total_staff'] }}</h5>
                    <p class="text-muted mb-0" style="font-size: 0.74rem; font-weight: 600;">Active Staff</p>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="att-stat-pill d-flex align-items-center gap-2">
                <span class="att-stat-icon bg-label-info">
                    <i class="ti tabler-calendar text-info"></i>
                </span>
                <div>
                    <h5 class="fw-bold mb-0 text-info">{{ $workingDays }}</h5>
                    <p class="text-muted mb-0" style="font-size: 0.74rem; font-weight: 600;">Working Days</p>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="att-stat-pill d-flex align-items-center gap-2">
                <span class="att-stat-icon bg-label-success">
                    <i class="ti tabler-percentage text-success"></i>
                </span>
                <div>
                    <h5 class="fw-bold mb-0 text-success">{{ $reportSummary['average_percentage'] }}%</h5>
                    <p class="text-muted mb-0" style="font-size: 0.74rem; font-weight: 600;">Average Rate</p>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="att-stat-pill d-flex align-items-center gap-2"
                 role="button" tabindex="0" onclick="setStaffMonthlyFilter('low')"
                 title="Click to filter staff below 90%">
                <span class="att-stat-icon bg-label-warning">
                    <i class="ti tabler-alert-circle text-warning"></i>
                </span>
                <div>
                    <h5 class="fw-bold mb-0 text-warning">{{ $reportSummary['below_90'] }}</h5>
                    <p class="text-muted mb-0" style="font-size: 0.74rem; font-weight: 600;">Below 90%</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card att-mark-card">
        <div class="att-mark-header d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2">
            <h5 class="mb-0 fw-bold">
                Staff Attendance — {{ $months[$month] }} {{ $year }}
            </h5>
            <span class="text-muted small">
                Showing <strong id="staffMonthlyVisibleCount">{{ $reportData->count() }}</strong> of {{ $reportData->count() }} staff members
            </span>
        </div>

        @if($reportData->count() > 0)
            <div class="att-toolbar att-no-print">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2">
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <div class="att-search-wrap">
                            <i class="ti tabler-search att-search-icon"></i>
                            <input type="text" id="staffMonthlySearch" class="form-control form-control-sm"
                                   placeholder="Search name, code, designation..." autocomplete="off">
                        </div>

                        <button type="button" class="att-filter-chip active" data-staff-monthly-filter="all">
                            All ({{ $reportSummary['total_staff'] }})
                        </button>
                        <button type="button" class="att-filter-chip" data-staff-monthly-filter="low">
                            Below 90% ({{ $reportSummary['below_90'] }})
                        </button>
                        <button type="button" class="att-filter-chip" data-staff-monthly-filter="high">
                            90%+
                        </button>
                    </div>
                </div>
            </div>
        @endif

        <div class="table-responsive">
            <table class="table table-hover att-table" id="staffMonthlyTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Staff Member</th>
                        <th>Type</th>
                        <th class="text-center text-success">Present</th>
                        <th class="text-center text-danger">Absent</th>
                        <th class="text-center text-warning">Late</th>
                        <th class="text-center text-info">Half Day</th>
                        <th class="text-center">Leave</th>
                        <th class="text-center">Working Days</th>
                        <th style="min-width: 150px;">Attendance %</th>
                    </tr>
                </thead>
                <tbody>
                    @php $typeColors = ['teaching'=>'primary','non_teaching'=>'info','administrative'=>'warning']; @endphp
                    @forelse($reportData as $i => $data)
                        @php
                            $member = $data['staff'];
                            $pct = $data['percentage'];
                            $pctColor = $pct >= 90 ? 'success' : ($pct >= 75 ? 'warning' : 'danger');
                            $tColor = $typeColors[$member->staff_type] ?? 'secondary';
                            $initials = strtoupper(substr($member->first_name, 0, 1) . ($member->last_name ? substr($member->last_name, 0, 1) : ''));
                            $searchHaystack = strtolower(implode(' ', array_filter([
                                $member->full_name,
                                $member->first_name_hi ? $member->full_name_hi : null,
                                $member->employee_code,
                                $member->designation,
                                $member->department,
                            ])));
                        @endphp
                        <tr class="staff-monthly-row"
                            data-search="{{ $searchHaystack }}"
                            data-low="{{ $workingDays > 0 && $pct < 90 ? '1' : '0' }}">
                            <td class="text-muted small staff-monthly-index">{{ $i + 1 }}</td>
                            <td data-export-value="{{ $member->full_name }} ({{ $member->employee_code }})">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="att-avatar-wrap att-hide-print" style="width: 34px; height: 34px;">
                                        @if($member->photo)
                                            <img src="{{ Storage::url($member->photo) }}"
                                                 alt="{{ $member->full_name }}"
                                                 style="width: 34px; height: 34px;"
                                                 loading="lazy"
                                                 onerror="this.classList.add('d-none'); this.nextElementSibling?.classList.remove('d-none');">
                                            <span class="att-avatar-fallback bg-label-{{ $tColor }} d-none" style="width: 34px; height: 34px; font-size: 0.76rem;">
                                                {{ $initials ?: '?' }}
                                            </span>
                                        @else
                                            <span class="att-avatar-fallback bg-label-{{ $tColor }}" style="width: 34px; height: 34px; font-size: 0.76rem;">
                                                {{ $initials ?: '?' }}
                                            </span>
                                        @endif
                                    </div>
                                    <div>
                                        <p class="fw-semibold mb-0 small">{{ $member->full_name }}</p>
                                        @if($member->first_name_hi)
                                            <p class="text-muted mb-0" style="font-size:11px">
                                                {{ $member->full_name_hi }}
                                            </p>
                                        @endif
                                        <span class="text-muted" style="font-size:10px">
                                            {{ $member->employee_code }}
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-label-{{ $tColor }}" style="font-size:10px">
                                    {{ ucfirst(str_replace('_',' ',$member->staff_type)) }}
                                </span>
                            </td>
                            <td class="text-center fw-bold text-success">{{ $data['present'] }}</td>
                            <td class="text-center fw-bold text-danger">{{ $data['absent'] }}</td>
                            <td class="text-center fw-bold text-warning">{{ $data['late'] }}</td>
                            <td class="text-center fw-bold text-info">{{ $data['halfDay'] }}</td>
                            <td class="text-center">{{ $data['leave'] }}</td>
                            <td class="text-center">{{ $workingDays }}</td>
                            <td data-export-value="{{ $pct }}%">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height:6px;">
                                        <div class="progress-bar bg-{{ $pctColor }}"
                                             style="width:{{ $pct }}%"></div>
                                    </div>
                                    <span class="badge bg-label-{{ $pctColor }}" style="min-width: 48px;">{{ $pct }}%</span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr data-export-skip="1">
                            <td colspan="10" class="p-0">
                                <x-empty-state
                                    icon="calendar-off"
                                    color="secondary"
                                    compact
                                    title="No attendance records found."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

@push('scripts')
@include('tenant.attendance.partials.report-table-scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    let activeFilter = 'all';
    let searchQuery = '';

    function applyStaffMonthlyFilters() {
        const rows = Array.from(document.querySelectorAll('.staff-monthly-row'));
        let visible = 0;

        rows.forEach(row => {
            const matchesSearch = !searchQuery || (row.dataset.search || '').includes(searchQuery);
            let matchesChip = true;
            if (activeFilter === 'low') matchesChip = row.dataset.low === '1';
            else if (activeFilter === 'high') matchesChip = row.dataset.low === '0';

            const show = matchesSearch && matchesChip;
            row.classList.toggle('d-none', !show);
            if (show) {
                visible++;
                const idx = row.querySelector('.staff-monthly-index');
                if (idx) idx.textContent = visible;
            }
        });

        const countEl = document.getElementById('staffMonthlyVisibleCount');
        if (countEl) countEl.textContent = visible;
    }

    window.setStaffMonthlyFilter = function(filter) {
        activeFilter = filter;
        document.querySelectorAll('[data-staff-monthly-filter]').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.staffMonthlyFilter === filter);
        });
        applyStaffMonthlyFilters();
    };

    document.getElementById('staffMonthlySearch')?.addEventListener('input', function() {
        searchQuery = this.value.trim().toLowerCase();
        applyStaffMonthlyFilters();
    });

    document.querySelectorAll('[data-staff-monthly-filter]').forEach(btn => {
        btn.addEventListener('click', () => setStaffMonthlyFilter(btn.dataset.staffMonthlyFilter));
    });
});
</script>
@endpush
@endsection
