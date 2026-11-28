@extends('layouts.tenant')

@section('title', 'Daily Attendance Summary')

@section('content')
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
                    <p class="mb-0" style="color:rgba(255,255,255,.85);">School-wide student and staff attendance overview for {{ \Carbon\Carbon::parse($date)->format('d F Y') }}.</p>
                </div>
                <div class="d-flex gap-2 flex-wrap">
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
                    @if(Helper::hasModule('staff_attendance'))
                    <a href="{{ route('tenant.attendance.reports.staff.monthly') }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="icon-base ti tabler-users me-1"></i> Staff Monthly
                    </a>
                    @endif
                    <button onclick="window.print()" class="btn fw-semibold px-3"
                            style="background: #fff; color: #1d4ed8; border-radius: .75rem; border: none; box-shadow: 0 4px 12px rgba(0,0,0,.1);">
                        <i class="icon-base ti tabler-printer me-1"></i> Print
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Date Filter --}}
    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('tenant.attendance.reports.daily') }}">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Date</label>
                        <input type="text"
                                name="date"
                                id="summaryDate"
                                class="form-control flatpickr-input"
                                placeholder="Select date"
                                value="{{ $date }}"
                                autocomplete="off" readonly>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="icon-base ti tabler-filter me-1"></i> View
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- School Totals --}}
    <div class="row g-3 mb-4">
        @php
            $totalColors = ['total'=>'primary','present'=>'success','absent'=>'danger','late'=>'warning','marked'=>'info'];
        @endphp
        @foreach($totalColors as $key => $color)
            <div class="col">
                <div class="card text-center">
                    <div class="card-body py-3">
                        <h3 class="fw-bold text-{{ $color }} mb-1">
                            {{ $schoolTotals[$key] }}
                        </h3>
                        <p class="text-muted small mb-0">{{ ucfirst($key) }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Per Class Summary --}}
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="icon-base ti tabler-layout-grid me-2 text-primary"></i>
                Class-wise Summary — {{ \Carbon\Carbon::parse($date)->format('d M Y, l') }}
            </h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Class</th>
                        <th class="text-center">Total Students</th>
                        <th class="text-center">Marked</th>
                        <th class="text-center text-success">Present</th>
                        <th class="text-center text-danger">Absent</th>
                        <th class="text-center text-warning">Late</th>
                        <th class="text-center">Attendance %</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($classSummaries as $summary)
                        @php
                            $pct = $summary['total'] > 0
                                ? round(($summary['present'] / $summary['total']) * 100)
                                : 0;
                            $pctColor = $pct >= 75 ? 'success' : ($pct >= 50 ? 'warning' : 'danger');
                        @endphp
                        <tr>
                            <td class="fw-semibold">{{ $summary['class']->name }}</td>
                            <td class="text-center">{{ $summary['total'] }}</td>
                            <td class="text-center">
                                @if($summary['marked'] < $summary['total'])
                                    <span class="badge bg-label-warning">{{ $summary['marked'] }}</span>
                                @else
                                    <span class="badge bg-label-success">{{ $summary['marked'] }}</span>
                                @endif
                            </td>
                            <td class="text-center fw-bold text-success">{{ $summary['present'] }}</td>
                            <td class="text-center fw-bold text-danger">{{ $summary['absent'] }}</td>
                            <td class="text-center fw-bold text-warning">{{ $summary['late'] }}</td>
                            <td class="text-center">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height:6px;">
                                        <div class="progress-bar bg-{{ $pctColor }}"
                                             style="width:{{ $pct }}%"></div>
                                    </div>
                                    <span class="small fw-semibold text-{{ $pctColor }}">
                                        {{ $pct }}%
                                    </span>
                                </div>
                            </td>
                            <td class="text-center">
                                <a href="{{ route('tenant.attendance.students.index', ['class_id' => $summary['class']->id, 'date' => $date]) }}"
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="icon-base ti tabler-edit"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-0">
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

</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    flatpickr('#summaryDate', {
        dateFormat:   'Y-m-d',
        altInput:     true,
        altFormat:    'D, d M Y',
        defaultDate:  '{{ $date }}',
        allowInput:   false,
    });
});
</script>
@endpush
@endsection