@extends('layouts.tenant')

@section('title', 'Student Portal - ' . $student->first_name)

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Welcome Card --}}
    <div class="card bg-primary text-white mb-4">
        <div class="card-body d-flex justify-content-between align-items-center py-4">
            <div>
                <h4 class="text-white fw-bold mb-1">
                    Welcome back, {{ $student->first_name }} {{ $student->last_name }}! 👋
                </h4>
                @if($student->first_name_hi)
                    <p class="mb-1 opacity-75">{{ $student->first_name_hi }} {{ $student->last_name_hi }}</p>
                @endif
                <p class="mb-0 opacity-75 small">
                    {{ tenant('school_name') }} &bull; Class: <strong class="text-white">{{ $student->class?->name ?? 'N/A' }} {{ $student->section?->name ? '('.$student->section->name.')' : '' }}</strong> &bull; Adm No: <strong class="text-white">{{ $student->admission_number }}</strong>
                </p>
            </div>
            <div class="d-none d-sm-block text-end">
                <span class="badge bg-white text-primary px-3 py-2 fw-semibold fs-6">
                    {{ $activeYear?->name ?? 'Academic Year' }}
                </span>
            </div>
        </div>
    </div>

    {{-- Quick KPI Stat Cards --}}
    <div class="row g-4 mb-4">
        {{-- Attendance --}}
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-medium">Monthly Attendance</span>
                        <div class="avatar avatar-sm">
                            <span class="avatar-initial rounded bg-label-{{ $attendancePct >= 75 ? 'success' : 'danger' }}">
                                <i class="ti tabler-calendar-check fs-5"></i>
                            </span>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1 {{ $attendancePct >= 75 ? 'text-success' : 'text-danger' }}">
                        {{ $attendancePct }}%
                    </h3>
                    <p class="text-muted small mb-2">
                        {{ $monthAttended }} / {{ $monthTotalDays }} days attended
                    </p>
                    <div class="progress" style="height: 6px;">
                        <div class="progress-bar bg-{{ $attendancePct >= 75 ? 'success' : 'danger' }}"
                             role="progressbar"
                             style="width: {{ min(100, $attendancePct) }}%"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Fee Balance --}}
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-medium">Fee Balance Due</span>
                        <div class="avatar avatar-sm">
                            <span class="avatar-initial rounded bg-label-{{ $feeBalance > 0 ? 'warning' : 'success' }}">
                                <i class="ti tabler-currency-rupee fs-5"></i>
                            </span>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1 {{ $feeBalance > 0 ? 'text-warning' : 'text-success' }}">
                        ₹{{ number_format($feeBalance, 2) }}
                    </h3>
                    <p class="text-muted small mb-0">
                        Paid so far: ₹{{ number_format($totalPaid, 2) }}
                    </p>
                </div>
            </div>
        </div>

        {{-- Library Books --}}
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-medium">Library Books Issued</span>
                        <div class="avatar avatar-sm">
                            <span class="avatar-initial rounded bg-label-info">
                                <i class="ti tabler-book fs-5"></i>
                            </span>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1">{{ $activeBooks->count() }}</h3>
                    <p class="text-muted small mb-0">
                        {{ $activeBooks->where('status', 'overdue')->count() }} overdue
                    </p>
                </div>
            </div>
        </div>

        {{-- Quick Portal Links --}}
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <span class="text-muted small fw-medium mb-2">Quick Actions</span>
                    <div class="d-grid gap-2">
                        <a href="{{ route('tenant.student.timetable') }}" class="btn btn-sm btn-outline-primary">
                            <i class="ti tabler-clock me-1"></i> Class Timetable
                        </a>
                        <a href="{{ route('tenant.student.attendance') }}" class="btn btn-sm btn-outline-secondary">
                            <i class="ti tabler-calendar me-1"></i> Attendance Calendar
                        </a>
                        <a href="{{ route('tenant.student.results') }}" class="btn btn-sm btn-outline-success">
                            <i class="ti tabler-certificate me-1"></i> Exam Results
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        {{-- Left Column: Attendance & Fee Demands --}}
        <div class="col-lg-8">
            {{-- Recent Attendance --}}
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="card-title mb-0 fw-semibold">
                        <i class="ti tabler-calendar-event me-2 text-primary"></i>Recent Attendance
                    </h6>
                    <a href="{{ route('tenant.student.attendance') }}" class="btn btn-xs btn-outline-primary">
                        View Full Calendar
                    </a>
                </div>
                <div class="card-body">
                    @if($recentAttendance->isEmpty())
                        <p class="text-muted mb-0 small">No attendance records recorded yet.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm table-borderless align-middle mb-0">
                                <thead>
                                    <tr class="border-bottom">
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th>Remarks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($recentAttendance as $att)
                                        @php
                                            $color = match($att->status) {
                                                'present' => 'success',
                                                'absent'  => 'danger',
                                                'late'    => 'warning',
                                                'half_day'=> 'info',
                                                'leave'   => 'secondary',
                                                default   => 'secondary',
                                            };
                                        @endphp
                                        <tr>
                                            <td>{{ $att->date?->format('D, d M Y') }}</td>
                                            <td>
                                                <span class="badge bg-label-{{ $color }} text-capitalize">
                                                    {{ str_replace('_', ' ', $att->status) }}
                                                </span>
                                            </td>
                                            <td class="text-muted small">{{ $att->remarks ?? '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Fee Demands --}}
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="card-title mb-0 fw-semibold">
                        <i class="ti tabler-receipt-2 me-2 text-primary"></i>Fee Demands & Status
                    </h6>
                    <a href="{{ route('tenant.student.fees') }}" class="btn btn-xs btn-outline-primary">
                        View Receipts
                    </a>
                </div>
                <div class="card-body">
                    @if($feeDemands->isEmpty())
                        <p class="text-muted mb-0 small">No fee demands generated for this student.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr class="border-bottom">
                                        <th>Fee Head</th>
                                        <th>Period</th>
                                        <th>Due Date</th>
                                        <th>Amount</th>
                                        <th>Balance</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($feeDemands as $demand)
                                        @php
                                            $statusColor = match($demand->status) {
                                                'paid'     => 'success',
                                                'partial'  => 'info',
                                                'pending'  => 'warning',
                                                'overdue'  => 'danger',
                                                'waived'   => 'secondary',
                                                default    => 'secondary',
                                            };
                                        @endphp
                                        <tr>
                                            <td class="fw-medium">{{ $demand->feeHead?->name ?? 'Fee' }}</td>
                                            <td class="small">{{ $demand->period_label }}</td>
                                            <td class="small">{{ $demand->due_date?->format('d M Y') }}</td>
                                            <td>₹{{ number_format($demand->amount_due, 2) }}</td>
                                            <td class="fw-semibold">₹{{ number_format($demand->balance, 2) }}</td>
                                            <td>
                                                <span class="badge bg-label-{{ $statusColor }} text-capitalize">
                                                    {{ $demand->status }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Right Column: Notices & Library & Exam Results --}}
        <div class="col-lg-4">
            {{-- Notices --}}
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="card-title mb-0 fw-semibold">
                        <i class="ti tabler-bell me-2 text-warning"></i>School Announcements
                    </h6>
                </div>
                <div class="card-body p-0">
                    @if($notices->isEmpty())
                        <div class="p-3 text-muted small">No active announcements.</div>
                    @else
                        <ul class="list-group list-group-flush">
                            @foreach($notices as $notice)
                                <li class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <strong class="d-block text-dark">{{ $notice->title }}</strong>
                                            @if($notice->title_hi)
                                                <small class="text-muted d-block">{{ $notice->title_hi }}</small>
                                            @endif
                                            <small class="text-muted">{{ $notice->published_at?->diffForHumans() }}</small>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            {{-- Library Books --}}
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="card-title mb-0 fw-semibold">
                        <i class="ti tabler-book-2 me-2 text-info"></i>Issued Books
                    </h6>
                </div>
                <div class="card-body">
                    @if($activeBooks->isEmpty())
                        <p class="text-muted mb-0 small">No library books currently issued.</p>
                    @else
                        <ul class="list-unstyled mb-0">
                            @foreach($activeBooks as $issue)
                                <li class="mb-3 border-bottom pb-2">
                                    <strong class="d-block">{{ $issue->book?->title }}</strong>
                                    <small class="text-muted">Due: {{ $issue->due_date?->format('d M Y') }}</small>
                                    @if($issue->isOverdue())
                                        <span class="badge bg-label-danger ms-1">Overdue</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            {{-- Recent Marks --}}
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title mb-0 fw-semibold">
                        <i class="ti tabler-award me-2 text-success"></i>Recent Results
                    </h6>
                </div>
                <div class="card-body">
                    @if($recentMarks->isEmpty())
                        <p class="text-muted mb-0 small">No exam marks published yet.</p>
                    @else
                        <ul class="list-unstyled mb-0">
                            @foreach($recentMarks as $mark)
                                <li class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                    <div>
                                        <span class="fw-medium d-block">{{ $mark->examSubject?->subject?->name ?? 'Subject' }}</span>
                                        <small class="text-muted">{{ $mark->examSubject?->exam?->name }}</small>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-label-primary fs-6">{{ $mark->marks_obtained }} / {{ $mark->examSubject?->max_marks ?? 100 }}</span>
                                        @if($mark->grade)
                                            <span class="badge bg-primary ms-1">{{ $mark->grade }}</span>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
