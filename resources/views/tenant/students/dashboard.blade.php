@extends('layouts.tenant')

@section('title', 'Student Portal - ' . ($student->full_name ?? $student->first_name))

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Common Portal Header --}}
    @include('tenant.students.partials.portal-header', ['student' => $student, 'activeYear' => $activeYear])

    {{-- Quick KPI Stat Cards --}}
    <div class="row g-3 mb-4">
        {{-- Attendance --}}
        @if(Helper::hasModule('student_attendance'))
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 border-0 shadow-xs">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-medium">Monthly Attendance</span>
                        <div class="avatar avatar-sm">
                            <span class="avatar-initial rounded-circle bg-label-{{ $attendancePct >= 75 ? 'success' : 'danger' }}">
                                <i class="ti tabler-calendar-check fs-5"></i>
                            </span>
                        </div>
                    </div>
                    <div class="d-flex align-items-baseline gap-2 mb-1">
                        <h3 class="fw-bold mb-0 {{ $attendancePct >= 75 ? 'text-success' : 'text-danger' }}">
                            {{ $attendancePct }}%
                        </h3>
                        <span class="badge bg-label-{{ $attendancePct >= 75 ? 'success' : 'danger' }} small">
                            {{ $attendancePct >= 75 ? 'Good Standing' : 'Low' }}
                        </span>
                    </div>
                    <p class="text-muted small mb-2">
                        <strong>{{ $monthAttended }}</strong> of {{ $monthTotalDays }} school days attended
                    </p>
                    <div class="progress" style="height: 6px; border-radius: 99px;">
                        <div class="progress-bar bg-{{ $attendancePct >= 75 ? 'success' : 'danger' }}"
                             role="progressbar"
                             style="width: {{ min(100, $attendancePct) }}%"
                             aria-valuenow="{{ $attendancePct }}"
                             aria-valuemin="0"
                             aria-valuemax="100"></div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- Fee Balance --}}
        @if(Helper::hasModule('fees'))
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 border-0 shadow-xs">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-medium">Fee Balance Due</span>
                        <div class="avatar avatar-sm">
                            <span class="avatar-initial rounded-circle bg-label-{{ $feeBalance > 0 ? 'warning' : 'success' }}">
                                <i class="ti tabler-receipt fs-5"></i>
                            </span>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1 {{ $feeBalance > 0 ? 'text-warning' : 'text-success' }}">
                        ₹{{ number_format($feeBalance, 2) }}
                    </h3>
                    <div class="d-flex justify-content-between align-items-center small">
                        <span class="text-muted">Paid so far:</span>
                        <span class="fw-semibold text-success">₹{{ number_format($totalPaid, 2) }}</span>
                    </div>
                    <div class="mt-2">
                        <a href="{{ route('tenant.student.fees') }}" class="small fw-medium text-primary text-decoration-none">
                            View invoices & receipts &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- Today's Classes --}}
        @if(Helper::hasModule('timetable'))
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 border-0 shadow-xs">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-medium">Today's Schedule</span>
                        <div class="avatar avatar-sm">
                            <span class="avatar-initial rounded-circle bg-label-primary">
                                <i class="ti tabler-clock-hour-4 fs-5"></i>
                            </span>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1">{{ $todaySchedule->count() }}</h3>
                    <p class="text-muted small mb-2">
                        Classes scheduled for {{ ucfirst($todayName) }}
                    </p>
                    <a href="{{ route('tenant.student.timetable') }}" class="small fw-medium text-primary text-decoration-none">
                        View weekly timetable &rarr;
                    </a>
                </div>
            </div>
        </div>
        @endif

        {{-- Library Books / Leave --}}
        @if(Helper::hasModule('library'))
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 border-0 shadow-xs">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-medium">Library Books Issued</span>
                        <div class="avatar avatar-sm">
                            <span class="avatar-initial rounded-circle bg-label-info">
                                <i class="ti tabler-books fs-5"></i>
                            </span>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1">{{ $activeBooks->count() }}</h3>
                    <div class="d-flex justify-content-between align-items-center small">
                        <span class="text-muted">Overdue books:</span>
                        <span class="badge bg-label-{{ $activeBooks->where('status', 'overdue')->count() > 0 ? 'danger' : 'secondary' }}">
                            {{ $activeBooks->where('status', 'overdue')->count() }}
                        </span>
                    </div>
                    @if(Helper::hasModule('leave'))
                    <div class="mt-2">
                        <a href="{{ route('tenant.leave.index') }}" class="small fw-medium text-primary text-decoration-none">
                            Apply for leave &rarr;
                        </a>
                    </div>
                    @endif
                </div>
            </div>
        </div>
        @endif
    </div>

    {{-- Main Content Grid --}}
    <div class="row g-4 mb-4">
        {{-- Left Column --}}
        <div class="col-lg-8">

            {{-- Today's Schedule Card --}}
            @if(Helper::hasModule('timetable'))
            <div class="card mb-4 border-0 shadow-xs">
                <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center py-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="avatar avatar-xs bg-label-primary rounded-circle p-1">
                            <i class="ti tabler-calendar-time"></i>
                        </span>
                        <h6 class="card-title mb-0 fw-semibold">
                            Today's Classes &bull; <span class="text-primary fw-bold">{{ ucfirst($todayName) }}</span>
                        </h6>
                    </div>
                    <a href="{{ route('tenant.student.timetable') }}" class="btn btn-xs btn-outline-primary rounded-pill">
                        Full Schedule <i class="ti tabler-chevron-right ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-0">
                    @if($todaySchedule->isEmpty())
                        <x-empty-state
                            icon="calendar-smile"
                            color="secondary"
                            compact
                            title="No classes scheduled for today ({{ ucfirst($todayName) }})."
                        />
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr class="small text-uppercase">
                                        <th class="ps-4">Period</th>
                                        <th>Timing</th>
                                        <th>Subject</th>
                                        <th>Teacher</th>
                                        <th class="pe-4">Room</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($todaySchedule as $period)
                                        <tr>
                                            <td class="ps-4 fw-medium text-dark">
                                                {{ $period->slot?->name ?? 'Period' }}
                                            </td>
                                            <td class="small text-muted">
                                                {{ $period->slot?->start_time ? \Carbon\Carbon::parse($period->slot->start_time)->format('h:i A') : '—' }} -
                                                {{ $period->slot?->end_time ? \Carbon\Carbon::parse($period->slot->end_time)->format('h:i A') : '—' }}
                                            </td>
                                            <td>
                                                <span class="badge bg-label-primary rounded-pill px-2 py-1">
                                                    {{ $period->subject?->name ?? 'Subject' }}
                                                </span>
                                            </td>
                                            <td class="small">{{ $period->teacher?->full_name ?? '—' }}</td>
                                            <td class="pe-4 small text-muted">{{ $period->room_number ?? 'Classroom' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
            @endif

            {{-- Recent Attendance History --}}
            @if(Helper::hasModule('student_attendance'))
            <div class="card mb-4 border-0 shadow-xs">
                <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center py-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="avatar avatar-xs bg-label-success rounded-circle p-1">
                            <i class="ti tabler-calendar-check"></i>
                        </span>
                        <h6 class="card-title mb-0 fw-semibold">Recent Attendance Records</h6>
                    </div>
                    <a href="{{ route('tenant.student.attendance') }}" class="btn btn-xs btn-outline-primary rounded-pill">
                        View Attendance Calendar <i class="ti tabler-chevron-right ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-0">
                    @if($recentAttendance->isEmpty())
                        <x-empty-state
                            icon="calendar-off"
                            color="secondary"
                            compact
                            title="No attendance records marked yet."
                        />
                    @else
                        <div class="table-responsive">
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
                                    @foreach($recentAttendance as $att)
                                        @php
                                            $color = match($att->status) {
                                                'present'  => 'success',
                                                'absent'   => 'danger',
                                                'late'     => 'warning',
                                                'half_day' => 'info',
                                                'leave'    => 'secondary',
                                                default    => 'secondary',
                                            };
                                        @endphp
                                        <tr>
                                            <td class="ps-4 fw-medium text-dark">{{ $att->date?->format('d M Y') }}</td>
                                            <td class="small text-muted">{{ $att->date?->format('l') }}</td>
                                            <td>
                                                <span class="badge bg-label-{{ $color }} rounded-pill text-capitalize">
                                                    {{ str_replace('_', ' ', $att->status) }}
                                                </span>
                                            </td>
                                            <td class="pe-4 text-muted small">{{ $att->remarks ?? '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
            @endif

            {{-- Fee Demands & Invoices --}}
            @if(Helper::hasModule('fees'))
            <div class="card border-0 shadow-xs">
                <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center py-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="avatar avatar-xs bg-label-warning rounded-circle p-1">
                            <i class="ti tabler-receipt-2"></i>
                        </span>
                        <h6 class="card-title mb-0 fw-semibold">Fee Demands & Status</h6>
                    </div>
                    <a href="{{ route('tenant.student.fees') }}" class="btn btn-xs btn-outline-primary rounded-pill">
                        Receipts & Breakdown <i class="ti tabler-chevron-right ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-0">
                    @if($feeDemands->isEmpty())
                        <x-empty-state
                            icon="receipt-off"
                            color="secondary"
                            compact
                            title="No fee demands assigned to this student profile."
                        />
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr class="small text-uppercase">
                                        <th class="ps-4">Fee Head</th>
                                        <th>Period</th>
                                        <th>Due Date</th>
                                        <th>Amount</th>
                                        <th>Balance</th>
                                        <th class="pe-4">Status</th>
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
                                            <td class="ps-4 fw-medium text-dark">{{ $demand->feeHead?->name ?? 'Fee' }}</td>
                                            <td class="small text-muted">{{ $demand->period_label }}</td>
                                            <td class="small">{{ $demand->due_date?->format('d M Y') }}</td>
                                            <td class="small">₹{{ number_format($demand->amount_due, 2) }}</td>
                                            <td class="fw-semibold {{ $demand->balance > 0 ? 'text-danger' : 'text-success' }}">
                                                ₹{{ number_format($demand->balance, 2) }}
                                            </td>
                                            <td class="pe-4">
                                                <span class="badge bg-label-{{ $statusColor }} rounded-pill text-capitalize">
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
            @endif

        </div>

        {{-- Right Column: Quick Links, Announcements, Library, Results --}}
        <div class="col-lg-4">

            {{-- Quick Action Hub --}}
            @if(Helper::hasModule('timetable', 'student_attendance', 'exams_results', 'leave'))
            <div class="card mb-4 border-0 shadow-xs">
                <div class="card-header bg-transparent border-bottom py-3">
                    <h6 class="card-title mb-0 fw-semibold">
                        <i class="ti tabler-bolt text-primary me-2"></i>Quick Actions
                    </h6>
                </div>
                <div class="card-body p-3">
                    <div class="row g-2">
                        @if(Helper::hasModule('timetable'))
                        <div class="col-6">
                            <a href="{{ route('tenant.student.timetable') }}" class="btn btn-outline-primary btn-sm w-100 d-flex flex-column align-items-center py-2 text-center" style="border-radius: 0.75rem;">
                                <i class="ti tabler-clock-hour-4 fs-4 mb-1"></i>
                                <span class="small fw-semibold">Timetable</span>
                            </a>
                        </div>
                        @endif
                        @if(Helper::hasModule('student_attendance'))
                        <div class="col-6">
                            <a href="{{ route('tenant.student.attendance') }}" class="btn btn-outline-secondary btn-sm w-100 d-flex flex-column align-items-center py-2 text-center" style="border-radius: 0.75rem;">
                                <i class="ti tabler-calendar-check fs-4 mb-1"></i>
                                <span class="small fw-semibold">Attendance</span>
                            </a>
                        </div>
                        @endif
                        @if(Helper::hasModule('exams_results'))
                        <div class="col-6">
                            <a href="{{ route('tenant.student.results') }}" class="btn btn-outline-success btn-sm w-100 d-flex flex-column align-items-center py-2 text-center" style="border-radius: 0.75rem;">
                                <i class="ti tabler-award fs-4 mb-1"></i>
                                <span class="small fw-semibold">Exam Results</span>
                            </a>
                        </div>
                        @endif
                        @if(Helper::hasModule('leave'))
                        <div class="col-6">
                            <a href="{{ route('tenant.leave.index') }}" class="btn btn-outline-warning btn-sm w-100 d-flex flex-column align-items-center py-2 text-center" style="border-radius: 0.75rem;">
                                <i class="ti tabler-calendar-off fs-4 mb-1"></i>
                                <span class="small fw-semibold">Apply Leave</span>
                            </a>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
            @endif

            {{-- Announcements & Notices --}}
            @if(Helper::hasModule('notices'))
            <div class="card mb-4 border-0 shadow-xs">
                <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center py-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="avatar avatar-xs bg-label-warning rounded-circle p-1">
                            <i class="ti tabler-bell"></i>
                        </span>
                        <h6 class="card-title mb-0 fw-semibold">Announcements</h6>
                    </div>
                    <span class="badge bg-label-primary rounded-pill small">{{ $notices->count() }}</span>
                </div>
                <div class="card-body p-0">
                    @if($notices->isEmpty())
                        <div class="p-4 text-center text-muted small">
                            No active school announcements.
                        </div>
                    @else
                        <div class="list-group list-group-flush">
                            @foreach($notices as $notice)
                                <div class="list-group-item py-3 px-4">
                                    <div class="d-flex justify-content-between align-items-start mb-1">
                                        <h6 class="mb-0 fw-semibold text-dark fs-6">{{ $notice->title }}</h6>
                                        <small class="text-muted text-nowrap ms-2" style="font-size: 0.75rem;">
                                            {{ $notice->published_at?->diffForHumans() }}
                                        </small>
                                    </div>
                                    @if($notice->title_hi)
                                        <p class="text-muted small mb-1">{{ $notice->title_hi }}</p>
                                    @endif
                                    @if($notice->content)
                                        <p class="text-secondary small mb-0 line-clamp-2" style="font-size: 0.8rem;">
                                            {{ Str::limit(strip_tags($notice->content), 90) }}
                                        </p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
            @endif

            {{-- Library Books --}}
            @if(Helper::hasModule('library'))
            <div class="card mb-4 border-0 shadow-xs">
                <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center py-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="avatar avatar-xs bg-label-info rounded-circle p-1">
                            <i class="ti tabler-book-2"></i>
                        </span>
                        <h6 class="card-title mb-0 fw-semibold">Issued Books</h6>
                    </div>
                    <span class="badge bg-label-info rounded-pill small">{{ $activeBooks->count() }}</span>
                </div>
                <div class="card-body p-3">
                    @if($activeBooks->isEmpty())
                        <p class="text-muted text-center mb-0 small py-2">No library books currently checked out.</p>
                    @else
                        <ul class="list-unstyled mb-0">
                            @foreach($activeBooks as $issue)
                                <li class="d-flex justify-content-between align-items-start mb-3 pb-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                                    <div>
                                        <strong class="d-block text-dark small fw-semibold">{{ $issue->book?->title }}</strong>
                                        <small class="text-muted">Due: {{ $issue->due_date?->format('d M Y') }}</small>
                                    </div>
                                    @if($issue->isOverdue())
                                        <span class="badge bg-label-danger rounded-pill small">Overdue</span>
                                    @else
                                        <span class="badge bg-label-success rounded-pill small">Active</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
            @endif

            {{-- Recent Results --}}
            @if(Helper::hasModule('exams_results'))
            <div class="card border-0 shadow-xs">
                <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center py-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="avatar avatar-xs bg-label-success rounded-circle p-1">
                            <i class="ti tabler-award"></i>
                        </span>
                        <h6 class="card-title mb-0 fw-semibold">Recent Results</h6>
                    </div>
                    <a href="{{ route('tenant.student.results') }}" class="btn btn-xs btn-outline-success rounded-pill">
                        All <i class="ti tabler-chevron-right ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-3">
                    @if($recentMarks->isEmpty())
                        <x-empty-state
                            icon="clipboard-off"
                            color="secondary"
                            compact
                            title="No exam results published yet."
                        />
                    @else
                        <ul class="list-unstyled mb-0">
                            @foreach($recentMarks as $mark)
                                <li class="d-flex justify-content-between align-items-center mb-2 pb-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                                    <div>
                                        <span class="fw-medium text-dark d-block small">{{ $mark->examSubject?->subject?->name ?? 'Subject' }}</span>
                                        <small class="text-muted">{{ $mark->examSubject?->exam?->name }}</small>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-label-primary fw-bold">
                                            {{ $mark->marks_obtained }} / {{ $mark->examSubject?->max_marks ?? 100 }}
                                        </span>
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
            @endif

        </div>
    </div>

</div>
@endsection
