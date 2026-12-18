@extends('layouts.tenant')

@section('title', 'Student Portal - ' . ($student->full_name ?? $student->first_name))

@section('content')
@php
    $todayRows = $todayRows ?? collect();
    $hasTimetable = $hasTimetable ?? $todaySchedule->isNotEmpty();
    $totalDue = $totalDue ?? ($feeDemands->sum('amount_due') ?: 0);
    $overdueBooksCount = $overdueBooksCount ?? $activeBooks->filter(fn ($i) => $i->isOverdue())->count();
    $libraryFineDue = $libraryFineDue ?? (float) $activeBooks->sum(fn ($i) => $i->fineDue());

    $subjectColors = ['primary', 'info', 'success', 'warning', 'danger', 'secondary'];
    $getSubjectColor = function (?string $subjectName) use ($subjectColors): string {
        if (! $subjectName) {
            return 'secondary';
        }
        $hash = abs(crc32(strtolower(trim($subjectName))));

        return $subjectColors[$hash % count($subjectColors)];
    };

    $feePct = $totalDue > 0 ? min(100, round(($totalPaid / $totalDue) * 100)) : 100;
@endphp

<div class="stu-portal">

    {{-- Common Portal Header --}}
    @include('tenant.students.partials.portal-header', ['student' => $student, 'activeYear' => $activeYear])

    {{-- Occasion, Greeting & Announcement Banners --}}
    @include('tenant.partials.portal-banners', ['portalBanners' => $portalBanners ?? collect(), 'portalKey' => 'student'])

    {{-- Quick KPI Stat Cards --}}
    <div class="row g-3 mb-4">
        {{-- Attendance --}}
        @if(Helper::hasModule('student_attendance'))
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 stu-kpi-card">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted small fw-semibold text-uppercase">Monthly Attendance</span>
                            <span class="stu-kpi-icon bg-label-{{ $attendancePct >= 75 ? 'success' : 'danger' }} text-{{ $attendancePct >= 75 ? 'success' : 'danger' }}">
                                <i class="icon-base ti tabler-calendar-check"></i>
                            </span>
                        </div>
                        <div class="d-flex align-items-baseline gap-2 mb-2">
                            <h3 class="fw-bold mb-0 {{ $attendancePct >= 75 ? 'text-success' : 'text-danger' }}">
                                {{ $attendancePct }}%
                            </h3>
                            <span class="badge bg-label-{{ $attendancePct >= 75 ? 'success' : 'danger' }} rounded-pill small">
                                {{ $attendancePct >= 75 ? 'Good Standing' : 'Low' }}
                            </span>
                        </div>
                        <div class="progress mb-2" style="height: 6px; border-radius: 99px;">
                            <div class="progress-bar bg-{{ $attendancePct >= 75 ? 'success' : 'danger' }}"
                                 role="progressbar"
                                 style="width: {{ min(100, $attendancePct) }}%"
                                 aria-valuenow="{{ $attendancePct }}"
                                 aria-valuemin="0"
                                 aria-valuemax="100"></div>
                        </div>
                        <p class="text-muted small mb-0">
                            <strong class="text-heading">{{ $monthAttended }}</strong> of {{ $monthTotalDays }} school days attended
                        </p>
                    </div>
                    <div class="mt-3 pt-2 border-top">
                        <a href="{{ route('tenant.student.attendance') }}" class="small fw-semibold text-primary text-decoration-none d-inline-flex align-items-center gap-1">
                            <span>View calendar</span>
                            <i class="icon-base ti tabler-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- Fee Balance --}}
        @if(Helper::hasModule('fees'))
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 stu-kpi-card">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted small fw-semibold text-uppercase">Fee Balance Due</span>
                            <span class="stu-kpi-icon bg-label-{{ $feeBalance > 0 ? 'warning' : 'success' }} text-{{ $feeBalance > 0 ? 'warning' : 'success' }}">
                                <i class="icon-base ti tabler-receipt-2"></i>
                            </span>
                        </div>
                        <div class="d-flex align-items-baseline gap-2 mb-2 flex-wrap">
                            <h3 class="fw-bold mb-0 {{ $feeBalance > 0 ? 'text-warning' : 'text-success' }}">
                                {{ Helper::formatCurrency($feeBalance, 2) }}
                            </h3>
                            <span class="badge bg-label-{{ $feeBalance > 0 ? 'warning' : 'success' }} rounded-pill small">
                                {{ $feeBalance > 0 ? 'Pending' : 'Cleared' }}
                            </span>
                        </div>
                        <div class="progress mb-2" style="height: 6px; border-radius: 99px;">
                            <div class="progress-bar bg-success"
                                 role="progressbar"
                                 style="width: {{ $feePct }}%"
                                 aria-valuenow="{{ $feePct }}"
                                 aria-valuemin="0"
                                 aria-valuemax="100"></div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small">
                            <span class="text-muted">Paid so far:</span>
                            <span class="fw-semibold text-success">{{ Helper::formatCurrency($totalPaid, 2) }}</span>
                        </div>
                    </div>
                    <div class="mt-3 pt-2 border-top">
                        <a href="{{ route('tenant.student.fees') }}" class="small fw-semibold text-primary text-decoration-none d-inline-flex align-items-center gap-1">
                            <span>View invoices &amp; receipts</span>
                            <i class="icon-base ti tabler-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- Today's Classes --}}
        @if(Helper::hasModule('timetable'))
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 stu-kpi-card">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted small fw-semibold text-uppercase">Today's Schedule</span>
                            <span class="stu-kpi-icon bg-label-primary text-primary">
                                <i class="icon-base ti tabler-clock-hour-4"></i>
                            </span>
                        </div>
                        <div class="d-flex align-items-baseline gap-2 mb-2">
                            <h3 class="fw-bold mb-0 text-heading">{{ $todaySchedule->count() }}</h3>
                            <span class="badge bg-label-primary rounded-pill small">{{ ucfirst($todayName) }}</span>
                        </div>
                        <p class="text-muted small mb-0">
                            @if($todaySchedule->isNotEmpty())
                                {{ Str::plural('Class', $todaySchedule->count()) }} scheduled today
                            @elseif($hasTimetable)
                                No classes scheduled today
                            @else
                                Timetable not yet published
                            @endif
                        </p>
                    </div>
                    <div class="mt-3 pt-2 border-top">
                        <a href="{{ route('tenant.student.timetable') }}" class="small fw-semibold text-primary text-decoration-none d-inline-flex align-items-center gap-1">
                            <span>View weekly timetable</span>
                            <i class="icon-base ti tabler-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- Library Books --}}
        @if(Helper::hasModule('library'))
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 stu-kpi-card">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted small fw-semibold text-uppercase">Library Books</span>
                            <span class="stu-kpi-icon bg-label-{{ $overdueBooksCount > 0 ? 'danger' : 'info' }} text-{{ $overdueBooksCount > 0 ? 'danger' : 'info' }}">
                                <i class="icon-base ti tabler-books"></i>
                            </span>
                        </div>
                        <div class="d-flex align-items-baseline gap-2 mb-2">
                            <h3 class="fw-bold mb-0 text-heading">{{ $activeBooks->count() }}</h3>
                            <span class="text-muted small">{{ Str::plural('book', $activeBooks->count()) }} issued</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small">
                            <span class="text-muted">Overdue books:</span>
                            <span class="badge bg-label-{{ $overdueBooksCount > 0 ? 'danger' : 'secondary' }} rounded-pill">
                                {{ $overdueBooksCount }}
                            </span>
                        </div>
                        @if($libraryFineDue > 0)
                            <div class="d-flex justify-content-between align-items-center small mt-1">
                                <span class="text-muted">Fine due:</span>
                                <span class="fw-semibold text-danger">{{ Helper::formatCurrency($libraryFineDue, 2) }}</span>
                            </div>
                        @endif
                    </div>
                    <div class="mt-3 pt-2 border-top">
                        <a href="{{ route('tenant.student.library') }}" class="small fw-semibold text-primary text-decoration-none d-inline-flex align-items-center gap-1">
                            <span>View issued books</span>
                            <i class="icon-base ti tabler-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>

    {{-- Main Content Grid --}}
    <div class="row g-4 mb-2">
        {{-- Left Column --}}
        <div class="col-lg-8">

            {{-- Today's Schedule Card --}}
            @if(Helper::hasModule('timetable'))
            <div class="card mb-4 stu-card overflow-hidden">
                <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <span class="avatar avatar-sm bg-label-primary rounded-3 d-flex align-items-center justify-content-center">
                            <i class="icon-base ti tabler-calendar-time fs-5"></i>
                        </span>
                        <div>
                            <h6 class="card-title mb-0 fw-bold text-heading">
                                Today's Classes &bull; <span class="text-primary">{{ ucfirst($todayName) }}</span>
                            </h6>
                            <small class="text-muted">{{ $student->class_section }}</small>
                        </div>
                    </div>
                    <a href="{{ route('tenant.student.timetable') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                        Full Schedule <i class="icon-base ti tabler-chevron-right ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-0">
                    @if($todayRows->isEmpty() && $todaySchedule->isEmpty())
                        <x-empty-state
                            icon="calendar-smile"
                            color="secondary"
                            compact
                            title="No classes scheduled for today ({{ ucfirst($todayName) }})."
                        />
                    @elseif($todayRows->isNotEmpty())
                        <div class="stu-agenda-list">
                            @foreach($todayRows as $row)
                                @php
                                    $slot = $row['slot'];
                                    $entry = $row['entry'];
                                    $startFmt = $slot?->start_time ? \App\Models\TimetableSlot::formatDisplayTime($slot->start_time) : null;
                                    $endFmt = $slot?->end_time ? \App\Models\TimetableSlot::formatDisplayTime($slot->end_time) : null;
                                    $durationMins = $slot ? $slot->durationMinutes() : 0;
                                @endphp

                                @if($row['is_break'])
                                    <div class="stu-agenda-row stu-agenda-break">
                                        <div class="stu-agenda-time">
                                            <span class="stu-period-label text-warning fw-semibold">
                                                <i class="icon-base ti tabler-coffee me-1"></i>{{ $slot?->name ?? 'Break' }}
                                            </span>
                                            @if($startFmt && $endFmt)
                                                <span class="stu-time-text">{{ $startFmt }} – {{ $endFmt }}</span>
                                            @endif
                                        </div>
                                        <div class="stu-agenda-main">
                                            <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                                <span class="fw-semibold text-heading small">
                                                    {{ $slot?->name ?? 'Scheduled Break' }}
                                                </span>
                                                @if($durationMins > 0)
                                                    <span class="badge bg-label-warning rounded-pill small">
                                                        {{ $durationMins }} min break
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @elseif($entry)
                                    @php $color = $getSubjectColor($entry->subject_name); @endphp
                                    <div class="stu-agenda-row">
                                        <div class="stu-agenda-time">
                                            <span class="stu-period-label text-heading fw-semibold">
                                                {{ $slot?->name ?? ('Period ' . $row['period_number']) }}
                                            </span>
                                            @if($startFmt && $endFmt)
                                                <span class="stu-time-text">{{ $startFmt }} – {{ $endFmt }}</span>
                                            @endif
                                        </div>
                                        <div class="stu-agenda-main stu-accent-{{ $color }}">
                                            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                                                <div>
                                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                                        <span class="stu-subject-dot bg-{{ $color }}"></span>
                                                        <span class="fw-bold text-heading fs-6">{{ $entry->subject_name }}</span>
                                                        @if($entry->subject_name_hi)
                                                            <span class="text-muted small">({{ $entry->subject_name_hi }})</span>
                                                        @endif
                                                    </div>
                                                    <div class="stu-meta-row mt-1">
                                                        <span class="stu-meta-item">
                                                            <i class="icon-base ti tabler-user-check"></i>
                                                            <span>{{ $entry->teacher?->full_name ?? 'Teacher TBA' }}</span>
                                                        </span>
                                                        <span>&middot;</span>
                                                        <span class="stu-meta-item">
                                                            <i class="icon-base ti tabler-door"></i>
                                                            <span>{{ $entry->room_number ?: 'Classroom' }}</span>
                                                        </span>
                                                    </div>
                                                </div>
                                                @if($durationMins > 0)
                                                    <span class="badge bg-label-{{ $color }} rounded-pill align-self-start align-self-sm-center">
                                                        {{ $durationMins }} min
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @else
                        <div class="stu-agenda-list">
                            @foreach($todaySchedule as $period)
                                @php $color = $getSubjectColor($period->subject_name ?? $period->subject?->name); @endphp
                                <div class="stu-agenda-row">
                                    <div class="stu-agenda-time">
                                        <span class="stu-period-label text-heading fw-semibold">{{ $period->slot?->name ?? 'Period' }}</span>
                                        <span class="stu-time-text">
                                            {{ $period->slot?->start_time ? \App\Models\TimetableSlot::formatDisplayTime($period->slot->start_time) : '—' }} –
                                            {{ $period->slot?->end_time ? \App\Models\TimetableSlot::formatDisplayTime($period->slot->end_time) : '—' }}
                                        </span>
                                    </div>
                                    <div class="stu-agenda-main stu-accent-{{ $color }}">
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <span class="stu-subject-dot bg-{{ $color }}"></span>
                                            <span class="fw-bold text-heading fs-6">{{ $period->subject_name ?? $period->subject?->name ?? 'Subject' }}</span>
                                        </div>
                                        <div class="stu-meta-row mt-1">
                                            <span class="stu-meta-item">
                                                <i class="icon-base ti tabler-user-check"></i>
                                                <span>{{ $period->teacher?->full_name ?? '—' }}</span>
                                            </span>
                                            <span>&middot;</span>
                                            <span class="stu-meta-item">
                                                <i class="icon-base ti tabler-door"></i>
                                                <span>{{ $period->room_number ?? 'Classroom' }}</span>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
            @endif

            {{-- Recent Attendance History --}}
            @if(Helper::hasModule('student_attendance'))
            <div class="card mb-4 stu-card overflow-hidden">
                <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <span class="avatar avatar-sm bg-label-success rounded-3 d-flex align-items-center justify-content-center">
                            <i class="icon-base ti tabler-calendar-check fs-5"></i>
                        </span>
                        <div>
                            <h6 class="card-title mb-0 fw-bold text-heading">Recent Attendance Records</h6>
                            <small class="text-muted">Last {{ $recentAttendance->count() }} marked school days</small>
                        </div>
                    </div>
                    <a href="{{ route('tenant.student.attendance') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                        Calendar <i class="icon-base ti tabler-chevron-right ms-1"></i>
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
                                            $statusIcon = match($att->status) {
                                                'present'  => 'tabler-check',
                                                'absent'   => 'tabler-x',
                                                'late'     => 'tabler-clock',
                                                'half_day' => 'tabler-adjustments-horizontal',
                                                'leave'    => 'tabler-calendar-off',
                                                default    => 'tabler-circle',
                                            };
                                        @endphp
                                        <tr>
                                            <td class="ps-4 fw-semibold text-heading">{{ $att->date?->format('d M Y') }}</td>
                                            <td class="small text-muted">{{ $att->date?->format('l') }}</td>
                                            <td>
                                                <span class="badge bg-label-{{ $color }} rounded-pill text-capitalize d-inline-flex align-items-center gap-1">
                                                    <i class="icon-base ti {{ $statusIcon }}" style="font-size: 0.78rem;"></i>
                                                    <span>{{ str_replace('_', ' ', $att->status) }}</span>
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
            <div class="card stu-card overflow-hidden">
                <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <span class="avatar avatar-sm bg-label-warning rounded-3 d-flex align-items-center justify-content-center">
                            <i class="icon-base ti tabler-receipt-2 fs-5"></i>
                        </span>
                        <div>
                            <h6 class="card-title mb-0 fw-bold text-heading">Fee Demands &amp; Status</h6>
                            <small class="text-muted">{{ $feeDemands->count() }} total {{ Str::plural('demand', $feeDemands->count()) }}</small>
                        </div>
                    </div>
                    <a href="{{ route('tenant.student.fees') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                        Receipts &amp; Breakdown <i class="icon-base ti tabler-chevron-right ms-1"></i>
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
                                        <th class="text-end">Amount</th>
                                        <th class="text-end">Balance</th>
                                        <th class="pe-4 text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($feeDemands->take(6) as $demand)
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
                                            <td class="ps-4">
                                                <div class="fw-semibold text-heading">{{ $demand->feeHead?->name ?? 'Fee' }}</div>
                                                @if($demand->feeHead?->name_hi)
                                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $demand->feeHead->name_hi }}</div>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge bg-label-secondary rounded-pill small">{{ $demand->period_label }}</span>
                                            </td>
                                            <td class="small text-muted">{{ $demand->due_date?->format('d M Y') }}</td>
                                            <td class="text-end small text-heading fw-medium">{{ Helper::formatCurrency($demand->amount_due, 2) }}</td>
                                            <td class="text-end fw-bold {{ $demand->balance > 0 ? 'text-danger' : 'text-success' }}">
                                                {{ Helper::formatCurrency($demand->balance, 2) }}
                                            </td>
                                            <td class="pe-4 text-center">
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
            @if(Helper::hasModule('timetable', 'student_attendance', 'exams_results', 'leave', 'library', 'notices'))
            <div class="card mb-4 stu-card">
                <div class="card-header bg-transparent border-bottom py-3 px-4">
                    <h6 class="card-title mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                        <i class="icon-base ti tabler-bolt text-primary fs-5"></i>
                        <span>Quick Actions</span>
                    </h6>
                </div>
                <div class="card-body p-3">
                    <div class="row g-2">
                        @if(Helper::hasModule('timetable'))
                        <div class="col-6">
                            <a href="{{ route('tenant.student.timetable') }}" class="stu-quick-tile">
                                <span class="stu-quick-tile-icon bg-label-primary text-primary">
                                    <i class="icon-base ti tabler-clock-hour-4"></i>
                                </span>
                                <span class="small fw-semibold">Timetable</span>
                            </a>
                        </div>
                        @endif
                        @if(Helper::hasModule('student_attendance'))
                        <div class="col-6">
                            <a href="{{ route('tenant.student.attendance') }}" class="stu-quick-tile">
                                <span class="stu-quick-tile-icon bg-label-success text-success">
                                    <i class="icon-base ti tabler-calendar-check"></i>
                                </span>
                                <span class="small fw-semibold">Attendance</span>
                            </a>
                        </div>
                        @endif
                        @if(Helper::hasModule('exams_results'))
                        <div class="col-6">
                            <a href="{{ route('tenant.student.results') }}" class="stu-quick-tile">
                                <span class="stu-quick-tile-icon bg-label-info text-info">
                                    <i class="icon-base ti tabler-award"></i>
                                </span>
                                <span class="small fw-semibold">Exam Results</span>
                            </a>
                        </div>
                        @endif
                        @if(Helper::hasModule('library'))
                        <div class="col-6">
                            <a href="{{ route('tenant.student.library') }}" class="stu-quick-tile">
                                <span class="stu-quick-tile-icon bg-label-secondary text-secondary">
                                    <i class="icon-base ti tabler-books"></i>
                                </span>
                                <span class="small fw-semibold">Library</span>
                            </a>
                        </div>
                        @endif
                        @if(Helper::hasModule('notices'))
                        <div class="col-6">
                            <a href="{{ route('tenant.student.notices') }}" class="stu-quick-tile">
                                <span class="stu-quick-tile-icon bg-label-warning text-warning">
                                    <i class="icon-base ti tabler-speakerphone"></i>
                                </span>
                                <span class="small fw-semibold">Circulars</span>
                            </a>
                        </div>
                        @endif
                        @if(Helper::hasModule('leave'))
                        <div class="col-6">
                            <a href="{{ route('tenant.leave.create') }}" class="stu-quick-tile">
                                <span class="stu-quick-tile-icon bg-label-danger text-danger">
                                    <i class="icon-base ti tabler-calendar-off"></i>
                                </span>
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
            <div class="card mb-4 stu-card overflow-hidden">
                <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <span class="avatar avatar-sm bg-label-warning rounded-3 d-flex align-items-center justify-content-center">
                            <i class="icon-base ti tabler-speakerphone fs-5"></i>
                        </span>
                        <h6 class="card-title mb-0 fw-bold text-heading">Announcements</h6>
                    </div>
                    <a href="{{ route('tenant.student.notices') }}" class="btn btn-xs btn-outline-warning rounded-pill">
                        All ({{ $notices->count() }}) <i class="icon-base ti tabler-chevron-right ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-3">
                    @if($notices->isEmpty())
                        <x-empty-state
                            icon="bell-off"
                            color="secondary"
                            compact
                            title="No active school announcements."
                        />
                    @else
                        <div class="d-flex flex-column gap-2">
                            @foreach($notices as $notice)
                                <div class="p-3 rounded-3 border bg-body stu-notice-card"
                                     data-bs-toggle="modal"
                                     data-bs-target="#studentNoticeModal{{ $notice->id }}">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                        <h6 class="mb-0 fw-bold text-heading small text-truncate">{{ $notice->title }}</h6>
                                        <span class="badge bg-label-secondary text-nowrap flex-shrink-0" style="font-size: 0.68rem;">
                                            {{ $notice->published_at?->format('d M') }}
                                        </span>
                                    </div>
                                    @if($notice->title_hi)
                                        <p class="text-muted mb-1 text-truncate" style="font-size: 0.75rem;">{{ $notice->title_hi }}</p>
                                    @endif
                                    @if($notice->content)
                                        <p class="text-muted small mb-1" style="font-size: 0.78rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                            {{ Str::limit(strip_tags($notice->content), 100) }}
                                        </p>
                                    @endif
                                    <div class="text-warning fw-semibold" style="font-size: 0.75rem;">
                                        Read notice <i class="icon-base ti tabler-chevron-right"></i>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            {{-- Notice Detail Modals --}}
            @foreach($notices as $notice)
                <div class="modal fade" id="studentNoticeModal{{ $notice->id }}" tabindex="-1" aria-labelledby="studentNoticeModalLabel{{ $notice->id }}" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-lg">
                        <div class="modal-content border-0 shadow-lg rounded-4">
                            <div class="modal-header border-bottom py-3 px-4 bg-body">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="avatar avatar-md flex-shrink-0">
                                        <span class="avatar-initial rounded-circle bg-label-warning">
                                            <i class="icon-base ti tabler-speakerphone fs-5"></i>
                                        </span>
                                    </div>
                                    <div>
                                        <h5 class="modal-title fw-bold text-heading mb-0" id="studentNoticeModalLabel{{ $notice->id }}">
                                            {{ $notice->title }}
                                        </h5>
                                        @if($notice->title_hi)
                                            <div class="text-muted small fw-medium">{{ $notice->title_hi }}</div>
                                        @endif
                                    </div>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body p-4">
                                <div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
                                    <span class="badge bg-label-secondary rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1" style="font-size: 11px;">
                                        <i class="icon-base ti tabler-calendar fs-6"></i>
                                        Published: {{ $notice->published_at?->format('d M Y, h:i A') ?? '—' }}
                                    </span>
                                    @if($notice->expires_at)
                                        <span class="badge bg-label-warning rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1" style="font-size: 11px;">
                                            <i class="icon-base ti tabler-clock fs-6"></i>
                                            Valid until: {{ $notice->expires_at->format('d M Y') }}
                                        </span>
                                    @endif
                                </div>

                                <div class="p-3 bg-body-tertiary rounded-3 border mb-3">
                                    <div class="text-heading" style="line-height: 1.7; font-size: 0.95rem;">
                                        {!! nl2br(e(trim($notice->content))) !!}
                                    </div>
                                </div>

                                @if($notice->content_hi)
                                    <div class="p-3 bg-body-tertiary rounded-3 border-start border-3 border-warning">
                                        <div class="d-flex align-items-center gap-2 mb-2">
                                            <span class="badge bg-label-warning">हिन्दी संस्करण</span>
                                        </div>
                                        <div class="text-body" style="line-height: 1.7; font-size: 0.95rem;">
                                            {!! nl2br(e(trim($notice->content_hi))) !!}
                                        </div>
                                    </div>
                                @endif
                            </div>
                            <div class="modal-footer border-top py-3 px-4 bg-body d-flex justify-content-between">
                                <a href="{{ route('tenant.student.notices') }}#notice-{{ $notice->id }}"
                                   class="btn btn-outline-warning rounded-pill btn-sm">
                                    <i class="icon-base ti tabler-arrow-right me-1"></i> View in All Notices Page
                                </a>
                                <button type="button" class="btn btn-secondary rounded-pill btn-sm" data-bs-dismiss="modal">
                                    Close
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
            @endif

            {{-- Library Books --}}
            @if(Helper::hasModule('library'))
            <div class="card mb-4 stu-card overflow-hidden">
                <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <span class="avatar avatar-sm bg-label-info rounded-3 d-flex align-items-center justify-content-center">
                            <i class="icon-base ti tabler-book-2 fs-5"></i>
                        </span>
                        <h6 class="card-title mb-0 fw-bold text-heading">Issued Books</h6>
                    </div>
                    <a href="{{ route('tenant.student.library') }}" class="btn btn-xs btn-outline-info rounded-pill">
                        Library <i class="icon-base ti tabler-chevron-right ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-3">
                    @if($activeBooks->isEmpty())
                        <x-empty-state
                            icon="book-off"
                            color="secondary"
                            compact
                            title="No library books currently checked out."
                        />
                    @else
                        <ul class="list-unstyled mb-0">
                            @foreach($activeBooks->take(4) as $issue)
                                @php $isOverdue = $issue->isOverdue(); @endphp
                                <li class="d-flex justify-content-between align-items-start gap-2 {{ !$loop->last ? 'mb-3 pb-2 border-bottom' : '' }}">
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-heading small text-truncate">{{ $issue->book?->title }}</div>
                                        @if($issue->book?->author)
                                            <div class="text-muted" style="font-size: 0.72rem;">{{ $issue->book->author }}</div>
                                        @endif
                                        <small class="{{ $isOverdue ? 'text-danger fw-semibold' : 'text-muted' }}">
                                            Due: {{ $issue->due_date?->format('d M Y') }}
                                        </small>
                                    </div>
                                    @if($isOverdue)
                                        <span class="badge bg-label-danger rounded-pill small flex-shrink-0">
                                            Overdue ({{ $issue->overdueDays() }}d)
                                        </span>
                                    @else
                                        <span class="badge bg-label-success rounded-pill small flex-shrink-0">Active</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
            @endif

            {{-- School Transport --}}
            @if(Helper::hasModule('transport'))
            @php $transportAllocation = $transportAllocation ?? null; @endphp
            <div class="card stu-card overflow-hidden">
                <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <span class="avatar avatar-sm bg-label-warning rounded-3 d-flex align-items-center justify-content-center">
                            <i class="icon-base ti tabler-bus fs-5"></i>
                        </span>
                        <h6 class="card-title mb-0 fw-bold text-heading">{{ __('transport.menu.my_transport') }}</h6>
                    </div>
                    <a href="{{ route('tenant.student.transport') }}" class="btn btn-xs btn-outline-warning rounded-pill">
                        Details <i class="icon-base ti tabler-chevron-right ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-3">
                    @if(! $transportAllocation)
                        <x-empty-state
                            icon="bus-off"
                            color="secondary"
                            compact
                            title="No active bus or transport allocation."
                        />
                    @else
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2 pb-2 border-bottom">
                            <div class="min-w-0">
                                <div class="fw-semibold text-heading small text-truncate">
                                    {{ $transportAllocation->route?->route_code }} — {{ $transportAllocation->route?->displayName() }}
                                </div>
                                <small class="text-muted">
                                    Vehicle: {{ $transportAllocation->route?->vehicle?->registration_number ?? '—' }}
                                </small>
                            </div>
                            <span class="badge bg-label-primary rounded-pill small font-monospace flex-shrink-0">
                                {{ $transportAllocation->pass_number }}
                            </span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small text-muted">
                            <span>
                                <i class="icon-base ti tabler-map-pin me-1 text-warning"></i>
                                {{ $transportAllocation->pickupStop?->displayName() ?? 'Route Start' }}
                            </span>
                            <span class="fw-semibold text-heading">
                                {{ $transportAllocation->pickupStop?->pickup_time ?? '—' }}
                            </span>
                        </div>
                        @if($transportAllocation->route?->driver)
                            <div class="small text-muted mt-2">
                                <i class="icon-base ti tabler-steering-wheel me-1"></i>
                                {{ $transportAllocation->route->driver->displayName() }}
                                @if($transportAllocation->route->driver->phone)
                                    · <span class="text-primary">{{ $transportAllocation->route->driver->phone }}</span>
                                @endif
                            </div>
                        @endif
                    @endif
                </div>
            </div>
            @endif

            {{-- Recent Results --}}
            @if(Helper::hasModule('homework'))
            @php $recentHomework = $recentHomework ?? collect(); @endphp
            <div class="card stu-card overflow-hidden">
                <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <span class="avatar avatar-sm bg-label-primary rounded-3 d-flex align-items-center justify-content-center">
                            <i class="icon-base ti tabler-notebook fs-5"></i>
                        </span>
                        <h6 class="card-title mb-0 fw-bold text-heading">{{ __('homework.portal.recent_title') }}</h6>
                    </div>
                    <a href="{{ route('tenant.student.homework') }}" class="btn btn-xs btn-outline-primary rounded-pill">
                        All <i class="icon-base ti tabler-chevron-right ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-3">
                    @if($recentHomework->isEmpty())
                        <x-empty-state
                            icon="notebook-off"
                            color="secondary"
                            compact
                            :title="__('homework.portal.no_recent')"
                        />
                    @else
                        <ul class="list-unstyled mb-0">
                            @foreach($recentHomework as $hw)
                                @php $hwStatus = $hw->submissions->first()?->status ?? 'pending'; @endphp
                                <li class="d-flex justify-content-between align-items-start gap-2 {{ !$loop->last ? 'mb-3 pb-2 border-bottom' : '' }}">
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-heading small text-truncate">{{ $hw->title }}</div>
                                        <small class="text-muted">
                                            {{ $hw->subject_name }} · {{ $hw->work_date?->format('d M') }}
                                            @if($hw->due_date)
                                                · Due {{ $hw->due_date->format('d M') }}
                                            @endif
                                        </small>
                                    </div>
                                    <span class="badge bg-label-{{ $hwStatus === 'checked' ? 'success' : ($hwStatus === 'submitted' ? 'info' : 'warning') }} rounded-pill small flex-shrink-0">
                                        {{ __('homework.statuses.' . $hwStatus) }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
            @endif

            {{-- Recent Results --}}
            @if(Helper::hasModule('exams_results'))
            <div class="card stu-card overflow-hidden">
                <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <span class="avatar avatar-sm bg-label-success rounded-3 d-flex align-items-center justify-content-center">
                            <i class="icon-base ti tabler-award fs-5"></i>
                        </span>
                        <h6 class="card-title mb-0 fw-bold text-heading">Recent Results</h6>
                    </div>
                    <a href="{{ route('tenant.student.results') }}" class="btn btn-xs btn-outline-success rounded-pill">
                        All <i class="icon-base ti tabler-chevron-right ms-1"></i>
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
                        @if(isset($latestExam, $latestResult) && $latestExam && $latestResult && count($latestResult['subjects'] ?? []) > 0)
                            <div class="p-3 rounded-3 bg-body-tertiary border mb-3 d-flex justify-content-between align-items-center gap-2">
                                <div class="min-w-0">
                                    <div class="text-muted" style="font-size: 0.7rem;">Latest Exam</div>
                                    <div class="fw-bold text-heading small text-truncate">{{ $latestExam->name }}</div>
                                </div>
                                <div class="text-end flex-shrink-0">
                                    <span class="fw-bold text-primary">{{ $latestResult['overall_pct'] }}%</span>
                                    <span class="badge bg-label-{{ $latestResult['overall_passed'] ? 'success' : 'danger' }} rounded-pill ms-1" style="font-size: 0.68rem;">
                                        {{ $latestResult['overall_passed'] ? 'Pass' : 'Fail' }}
                                    </span>
                                </div>
                            </div>
                        @endif

                        <ul class="list-unstyled mb-0">
                            @foreach($recentMarks as $mark)
                                @php
                                    $maxMarks = $mark->examSubject?->max_marks ?? 100;
                                    $pct = $maxMarks > 0 ? min(100, round(($mark->marks_obtained / $maxMarks) * 100)) : 0;
                                @endphp
                                <li class="d-flex justify-content-between align-items-center gap-2 {{ !$loop->last ? 'mb-2 pb-2 border-bottom' : '' }}">
                                    <div class="min-w-0">
                                        <span class="fw-semibold text-heading d-block small text-truncate">{{ $mark->examSubject?->subject_name ?? 'Subject' }}</span>
                                        <small class="text-muted d-block text-truncate">{{ $mark->examSubject?->exam?->name }}</small>
                                    </div>
                                    <div class="text-end flex-shrink-0">
                                        <span class="badge bg-label-primary fw-bold">
                                            {{ $mark->is_absent ? 'AB' : ($mark->marks_obtained . ' / ' . $maxMarks) }}
                                        </span>
                                        @if(!$mark->is_absent)
                                            <div class="text-muted mt-1" style="font-size: 0.68rem;">{{ $pct }}%</div>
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
