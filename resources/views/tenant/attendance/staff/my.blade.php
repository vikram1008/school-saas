@extends('layouts.tenant')

@section('title', 'My Attendance')

@section('page-style')
@include('tenant.attendance.partials.workspace-styles')
@endsection

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #0d9488 0%, #059669 55%, #10b981 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.08); top: -50px; right: -40px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.05); bottom: -30px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-calendar-user" style="font-size:.85rem;"></i>
                        Self Service
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">My Attendance / मेरी उपस्थिति</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.88);">
                        Personal attendance log for {{ $months[$month] ?? '' }} {{ $year }}@if($staffProfile) &middot; {{ $staffProfile->employee_code }}@endif.
                    </p>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="{{ route('tenant.staff.dashboard') }}" class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-layout-dashboard me-1"></i> Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Card --}}
    <div class="card mb-4" style="border-radius: 1rem;">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('tenant.attendance.my') }}" class="row g-3 align-items-end">
                <div class="col-sm-4 col-md-3">
                    <label class="form-label fw-semibold small mb-1">Month</label>
                    <select name="month" class="form-select" onchange="this.form.submit()">
                        @foreach($months as $mVal => $mLabel)
                            <option value="{{ $mVal }}" {{ (int) $month === (int) $mVal ? 'selected' : '' }}>{{ $mLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-4 col-md-2">
                    <label class="form-label fw-semibold small mb-1">Year</label>
                    <select name="year" class="form-select" onchange="this.form.submit()">
                        @for($y = now()->year; $y >= now()->year - 3; $y--)
                            <option value="{{ $y }}" {{ (int) $year === $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </div>
                <div class="col-sm-4 col-md-3">
                    <button type="submit" class="btn btn-primary">
                        <i class="ti tabler-filter me-1"></i> View Log
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Summary KPI Row --}}
    <div class="row row-cols-2 row-cols-sm-3 row-cols-lg-6 g-3 mb-4">
        @php
            $kpis = [
                ['label' => 'Attendance Rate', 'value' => $summary['percentage'].'%', 'color' => $summary['percentage'] >= 75 ? 'success' : 'warning', 'icon' => 'tabler-percentage'],
                ['label' => 'Present', 'value' => $summary['present'], 'color' => 'success', 'icon' => 'tabler-check'],
                ['label' => 'Absent', 'value' => $summary['absent'], 'color' => 'danger', 'icon' => 'tabler-x'],
                ['label' => 'Late', 'value' => $summary['late'], 'color' => 'warning', 'icon' => 'tabler-clock-exclamation'],
                ['label' => 'Half Day', 'value' => $summary['halfDay'], 'color' => 'info', 'icon' => 'tabler-clock-hour-4'],
                ['label' => 'On Leave', 'value' => $summary['leave'], 'color' => 'secondary', 'icon' => 'tabler-calendar-off'],
            ];
        @endphp
        @foreach($kpis as $kpi)
            <div class="col">
                <div class="att-stat-pill d-flex align-items-center gap-2">
                    <span class="att-stat-icon bg-label-{{ $kpi['color'] }}">
                        <i class="ti {{ $kpi['icon'] }} text-{{ $kpi['color'] }}"></i>
                    </span>
                    <div class="min-w-0">
                        <h5 class="fw-bold mb-0 text-{{ $kpi['color'] }}">{{ $kpi['value'] }}</h5>
                        <p class="text-muted mb-0 text-truncate" style="font-size: 0.74rem; font-weight: 600;">{{ $kpi['label'] }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Daily Log Table --}}
    <div class="card att-mark-card">
        <div class="att-mark-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold">
                <i class="ti tabler-list-check me-2 text-primary"></i>
                Daily Attendance Records ({{ $months[$month] ?? '' }} {{ $year }})
            </h5>
            <span class="badge bg-label-primary rounded-pill">{{ $summary['workingDays'] }} working day(s)</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover att-table mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Day</th>
                        <th>Status</th>
                        <th>In Time</th>
                        <th>Out Time</th>
                        <th>Remarks</th>
                        <th>Marked By</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $statusColors = \App\Models\StaffAttendance::statusColors();
                        $statusLabels = \App\Models\StaffAttendance::statusLabels();
                    @endphp
                    @forelse($records as $record)
                        <tr>
                            <td class="fw-semibold">{{ $record->date?->format('d M Y') }}</td>
                            <td class="text-muted small">{{ $record->date?->format('l') }}</td>
                            <td>
                                <span class="badge bg-label-{{ $statusColors[$record->status] ?? 'secondary' }}">
                                    {{ $statusLabels[$record->status] ?? ucfirst($record->status) }}
                                </span>
                            </td>
                            <td class="font-monospace small">{{ $record->in_time ?: '—' }}</td>
                            <td class="font-monospace small">{{ $record->out_time ?: '—' }}</td>
                            <td class="text-muted small">{{ $record->remarks ?: '—' }}</td>
                            <td class="text-muted small">{{ $record->markedBy?->name ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-0">
                                <x-empty-state
                                    icon="calendar-off"
                                    color="secondary"
                                    compact
                                    title="No attendance records found for {{ $months[$month] ?? '' }} {{ $year }}."
                                    description="Your daily attendance entries will appear here once marked."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
