@extends('layouts.tenant')

@section('title', 'Attendance - ' . $student->first_name)

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Breadcrumb / Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                <span class="text-muted fw-light">Student Portal /</span> Attendance
            </h4>
            <p class="text-muted small mb-0">{{ $student->first_name }} {{ $student->last_name }} ({{ $student->admission_number }})</p>
        </div>
        <a href="{{ route('tenant.student.dashboard') }}" class="btn btn-sm btn-outline-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back to Dashboard
        </a>
    </div>

    {{-- Month Filter Card --}}
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('tenant.student.attendance') }}" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-medium">Month</label>
                    <select name="month" class="form-select form-select-sm">
                        @foreach(range(1, 12) as $m)
                            <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>
                                {{ \Carbon\Carbon::create(null, $m)->format('F') }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-medium">Year</label>
                    <select name="year" class="form-select form-select-sm">
                        @foreach(range(now()->year - 2, now()->year + 1) as $y)
                            <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>
                                {{ $y }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-sm btn-primary w-100">
                        <i class="ti tabler-filter me-1"></i> Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Monthly Summary Stats --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border text-center p-3">
                <span class="text-muted small">Total Days Marked</span>
                <h3 class="fw-bold mb-0 text-primary">{{ $totalDays }}</h3>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border text-center p-3">
                <span class="text-muted small">Present Days</span>
                <h3 class="fw-bold mb-0 text-success">{{ $presentDays }}</h3>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border text-center p-3">
                <span class="text-muted small">Absent Days</span>
                <h3 class="fw-bold mb-0 text-danger">{{ $absentDays }}</h3>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border text-center p-3">
                <span class="text-muted small">Leave Days</span>
                <h3 class="fw-bold mb-0 text-secondary">{{ $leaveDays }}</h3>
            </div>
        </div>
    </div>

    {{-- Attendance List Table --}}
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Daily Attendance Records</h5>
        </div>
        <div class="table-responsive text-nowrap">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Day</th>
                        <th>Status</th>
                        <th>Remarks</th>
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
                            <td>{{ $att->date?->format('d M Y') }}</td>
                            <td>{{ $att->date?->format('l') }}</td>
                            <td>
                                <span class="badge bg-label-{{ $badgeClass }} text-capitalize">
                                    {{ str_replace('_', ' ', $att->status) }}
                                </span>
                            </td>
                            <td class="text-muted small">{{ $att->remarks ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">
                                No attendance records found for {{ \Carbon\Carbon::create($year, $month)->format('F Y') }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
