@extends('layouts.tenant')

@section('title', 'Staff Monthly Attendance')

@section('content')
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
                    <p class="mb-0" style="color:rgba(255,255,255,.85);">Monthly attendance summary, present days, leaves, and absence counts for all staff members.</p>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="{{ route('tenant.attendance.staff.index') }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-calendar-user me-1"></i> Daily Staff Attendance
                    </a>
                    <button onclick="window.print()" class="btn fw-semibold px-3"
                            style="background: #fff; color: #4f46e5; border-radius: .75rem; border: none; box-shadow: 0 4px 12px rgba(0,0,0,.1);">
                        <i class="icon-base ti tabler-printer me-1"></i> Print Report
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('tenant.attendance.reports.staff.monthly') }}">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Month</label>
                        <select name="month" class="form-select">
                            @foreach($months as $m => $name)
                                <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>
                                    {{ $name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold small">Year</label>
                        <select name="year" class="form-select">
                            @foreach(range(now()->year, now()->year - 2) as $y)
                                <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="icon-base ti tabler-filter me-1"></i> Generate
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="alert alert-info small mb-4">
        <i class="icon-base ti tabler-calendar me-1"></i>
        Working days in {{ $months[$month] }} {{ $year }}: <strong>{{ $workingDays }}</strong>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">
                Staff Attendance — {{ $months[$month] }} {{ $year }}
            </h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Staff Member</th>
                        <th>Type</th>
                        <th class="text-center text-success">Present</th>
                        <th class="text-center text-danger">Absent</th>
                        <th class="text-center text-warning">Late</th>
                        <th class="text-center">Leave</th>
                        <th class="text-center">Working Days</th>
                        <th class="text-center">Attendance %</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reportData as $i => $data)
                        @php
                            $pct = $data['percentage'];
                            $pctColor = $pct >= 90 ? 'success' : ($pct >= 75 ? 'warning' : 'danger');
                        @endphp
                        <tr>
                            <td class="text-muted small">{{ $i + 1 }}</td>
                            <td>
                                <p class="fw-semibold mb-0 small">{{ $data['staff']->full_name }}</p>
                                @if($data['staff']->first_name_hi)
                                    <p class="text-muted mb-0" style="font-size:11px">
                                        {{ $data['staff']->full_name_hi }}
                                    </p>
                                @endif
                                <span class="text-muted" style="font-size:10px">
                                    {{ $data['staff']->employee_code }}
                                </span>
                            </td>
                            <td>
                                @php $typeColors = ['teaching'=>'primary','non_teaching'=>'info','administrative'=>'warning']; @endphp
                                <span class="badge bg-label-{{ $typeColors[$data['staff']->staff_type] ?? 'secondary' }}"
                                      style="font-size:10px">
                                    {{ ucfirst(str_replace('_',' ',$data['staff']->staff_type)) }}
                                </span>
                            </td>
                            <td class="text-center fw-bold text-success">{{ $data['present'] }}</td>
                            <td class="text-center fw-bold text-danger">{{ $data['absent'] }}</td>
                            <td class="text-center fw-bold text-warning">{{ $data['late'] }}</td>
                            <td class="text-center">{{ $data['leave'] }}</td>
                            <td class="text-center">{{ $workingDays }}</td>
                            <td class="text-center">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height:6px;">
                                        <div class="progress-bar bg-{{ $pctColor }}"
                                             style="width:{{ $pct }}%"></div>
                                    </div>
                                    <span class="badge bg-label-{{ $pctColor }}">{{ $pct }}%</span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="p-0">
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
@endsection