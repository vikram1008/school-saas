@extends('layouts.tenant')

@section('title', __('student.portal.dashboard_title').' - '.$student->localized_full_name)

@section('content')
@php
    $todayRows = $todayRows ?? collect();
    $hasTimetable = $hasTimetable ?? $todaySchedule->isNotEmpty();
    $totalDue = $totalDue ?? ($feeDemands->sum('amount_due') ?: 0);
    $overdueBooksCount = $overdueBooksCount ?? $activeBooks->filter(fn ($i) => $i->isOverdue())->count();
    $libraryFineDue = $libraryFineDue ?? (float) $activeBooks->sum(fn ($i) => $i->fineDue());
    $localizedToday = __('student.weekdays.' . strtolower($todayName));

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
                            <span class="text-muted small fw-semibold text-uppercase">{{ __('student.portal.dashboard.monthly_attendance') }}</span>
                            <span class="stu-kpi-icon bg-label-{{ $attendancePct >= 75 ? 'success' : 'danger' }} text-{{ $attendancePct >= 75 ? 'success' : 'danger' }}">
                                <i class="icon-base ti tabler-calendar-check"></i>
                            </span>
                        </div>
                        <div class="d-flex align-items-baseline gap-2 mb-2">
                            <h3 class="fw-bold mb-0 {{ $attendancePct >= 75 ? 'text-success' : 'text-danger' }}">
                                {{ $attendancePct }}%
                            </h3>
                            <span class="badge bg-label-{{ $attendancePct >= 75 ? 'success' : 'danger' }} rounded-pill small">
                                {{ $attendancePct >= 75 ? __('student.portal.dashboard.good_standing') : __('student.portal.dashboard.attendance_low') }}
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
                            {{ __('student.portal.dashboard.attendance_summary', ['attended' => $monthAttended, 'total' => $monthTotalDays]) }}
                        </p>
                    </div>
                    <div class="mt-3 pt-2 border-top">
                        <a href="{{ route('tenant.student.attendance') }}" class="small fw-semibold text-primary text-decoration-none d-inline-flex align-items-center gap-1">
                            <span>{{ __('student.actions.view_calendar') }}</span>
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
                            <span class="text-muted small fw-semibold text-uppercase">{{ __('student.portal.dashboard.fee_balance') }}</span>
                            <span class="stu-kpi-icon bg-label-{{ $feeBalance > 0 ? 'warning' : 'success' }} text-{{ $feeBalance > 0 ? 'warning' : 'success' }}">
                                <i class="icon-base ti tabler-receipt-2"></i>
                            </span>
                        </div>
                        <div class="d-flex align-items-baseline gap-2 mb-2 flex-wrap">
                            <h3 class="fw-bold mb-0 {{ $feeBalance > 0 ? 'text-warning' : 'text-success' }}">
                                {{ Helper::formatCurrency($feeBalance, 2) }}
                            </h3>
                            <span class="badge bg-label-{{ $feeBalance > 0 ? 'warning' : 'success' }} rounded-pill small">
                                {{ $feeBalance > 0 ? __('student.statuses.pending') : __('student.portal.dashboard.fees_cleared') }}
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
                            <span class="text-muted">{{ __('student.portal.dashboard.paid_so_far') }}</span>
                            <span class="fw-semibold text-success">{{ Helper::formatCurrency($totalPaid, 2) }}</span>
                        </div>
                    </div>
                    <div class="mt-3 pt-2 border-top">
                        <a href="{{ route('tenant.student.fees') }}" class="small fw-semibold text-primary text-decoration-none d-inline-flex align-items-center gap-1">
                            <span>{{ __('student.actions.view_invoices') }}</span>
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
                            <span class="text-muted small fw-semibold text-uppercase">{{ __('student.actions.todays_schedule') }}</span>
                            <span class="stu-kpi-icon bg-label-primary text-primary">
                                <i class="icon-base ti tabler-clock-hour-4"></i>
                            </span>
                        </div>
                        <div class="d-flex align-items-baseline gap-2 mb-2">
                            <h3 class="fw-bold mb-0 text-heading">{{ $todaySchedule->count() }}</h3>
                            <span class="badge bg-label-primary rounded-pill small">{{ $localizedToday }}</span>
                        </div>
                        <p class="text-muted small mb-0">
                            @if($todaySchedule->isNotEmpty())
                                {{ trans_choice('student.portal.dashboard.classes_scheduled_today', $todaySchedule->count(), ['count' => $todaySchedule->count()]) }}
                            @elseif($hasTimetable)
                                {{ __('student.actions.no_classes_today', ['day' => $localizedToday]) }}
                            @else
                                {{ __('student.actions.timetable_pending') }}
                            @endif
                        </p>
                    </div>
                    <div class="mt-3 pt-2 border-top">
                        <a href="{{ route('tenant.student.timetable') }}" class="small fw-semibold text-primary text-decoration-none d-inline-flex align-items-center gap-1">
                            <span>{{ __('student.actions.view_timetable') }}</span>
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
                            <span class="text-muted small fw-semibold text-uppercase">{{ __('student.actions.library_books') }}</span>
                            <span class="stu-kpi-icon bg-label-{{ $overdueBooksCount > 0 ? 'danger' : 'info' }} text-{{ $overdueBooksCount > 0 ? 'danger' : 'info' }}">
                                <i class="icon-base ti tabler-books"></i>
                            </span>
                        </div>
                        <div class="d-flex align-items-baseline gap-2 mb-2">
                            <h3 class="fw-bold mb-0 text-heading">{{ $activeBooks->count() }}</h3>
                            <span class="text-muted small">{{ trans_choice('student.portal.dashboard.book_count', $activeBooks->count(), ['count' => $activeBooks->count()]) }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small">
                            <span class="text-muted">{{ __('student.portal.dashboard.overdue_books') }}</span>
                            <span class="badge bg-label-{{ $overdueBooksCount > 0 ? 'danger' : 'secondary' }} rounded-pill">
                                {{ $overdueBooksCount }}
                            </span>
                        </div>
                        @if($libraryFineDue > 0)
                            <div class="d-flex justify-content-between align-items-center small mt-1">
                                <span class="text-muted">{{ __('student.portal.dashboard.fine_due') }}</span>
                                <span class="fw-semibold text-danger">{{ Helper::formatCurrency($libraryFineDue, 2) }}</span>
                            </div>
                        @endif
                    </div>
                    <div class="mt-3 pt-2 border-top">
                        <a href="{{ route('tenant.student.library') }}" class="small fw-semibold text-primary text-decoration-none d-inline-flex align-items-center gap-1">
                            <span>{{ __('student.actions.view_books') }}</span>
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
                                {{ __('student.actions.todays_schedule') }} &bull; <span class="text-primary">{{ $localizedToday }}</span>
                            </h6>
                            <small class="text-muted">{{ $student->class_section }}</small>
                        </div>
                    </div>
                    <a href="{{ route('tenant.student.timetable') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                        {{ __('student.actions.view_timetable') }} <i class="icon-base ti tabler-chevron-right ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-0">
                    @if($todayRows->isEmpty() && $todaySchedule->isEmpty())
                        <x-empty-state
                            icon="calendar-smile"
                            color="secondary"
                            compact
                            :title="__('student.actions.no_classes_today', ['day' => $localizedToday])"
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
                                                <i class="icon-base ti tabler-coffee me-1"></i>{{ $slot?->name ?? __('student.common.break') }}
                                            </span>
                                            @if($startFmt && $endFmt)
                                                <span class="stu-time-text">{{ $startFmt }} – {{ $endFmt }}</span>
                                            @endif
                                        </div>
                                        <div class="stu-agenda-main">
                                            <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                                <span class="fw-semibold text-heading small">
                                                    {{ $slot?->name ?? __('student.common.scheduled_break') }}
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
                                                {{ $slot?->name ?? __('student.actions.period_label', ['period' => $row['period_number']]) }}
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
                                                        <span class="fw-bold text-heading fs-6">{{ $entry->localized('subject_name') }}</span>
                                                    </div>
                                                    <div class="stu-meta-row mt-1">
                                                        <span class="stu-meta-item">
                                                            <i class="icon-base ti tabler-user-check"></i>
                                                            <span>{{ $entry->teacher?->localized_full_name ?? __('student.portal.dashboard.teacher_tba') }}</span>
                                                        </span>
                                                        <span>&middot;</span>
                                                        <span class="stu-meta-item">
                                                            <i class="icon-base ti tabler-door"></i>
                                                            <span>{{ $entry->room_number ?: __('student.common.classroom') }}</span>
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
                                        <span class="stu-period-label text-heading fw-semibold">{{ $period->slot?->name ?? __('student.common.period') }}</span>
                                        <span class="stu-time-text">
                                            {{ $period->slot?->start_time ? \App\Models\TimetableSlot::formatDisplayTime($period->slot->start_time) : '—' }} –
                                            {{ $period->slot?->end_time ? \App\Models\TimetableSlot::formatDisplayTime($period->slot->end_time) : '—' }}
                                        </span>
                                    </div>
                                    <div class="stu-agenda-main stu-accent-{{ $color }}">
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <span class="stu-subject-dot bg-{{ $color }}"></span>
                                            <span class="fw-bold text-heading fs-6">{{ $period->localized('subject_name', $period->subject?->localized('name', __('student.common.subject')) ?? __('student.common.subject')) }}</span>
                                        </div>
                                        <div class="stu-meta-row mt-1">
                                            <span class="stu-meta-item">
                                                <i class="icon-base ti tabler-user-check"></i>
                                                <span>{{ $period->teacher?->localized_full_name ?? '—' }}</span>
                                            </span>
                                            <span>&middot;</span>
                                            <span class="stu-meta-item">
                                                <i class="icon-base ti tabler-door"></i>
                                                <span>{{ $period->room_number ?? __('student.common.classroom') }}</span>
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
                            <h6 class="card-title mb-0 fw-bold text-heading">{{ __('student.portal.dashboard.recent_attendance') }}</h6>
                            <small class="text-muted">{{ __('student.portal.dashboard.marked_days', ['count' => $recentAttendance->count()]) }}</small>
                        </div>
                    </div>
                    <a href="{{ route('tenant.student.attendance') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                        {{ __('student.actions.view_calendar') }} <i class="icon-base ti tabler-chevron-right ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-0">
                    @if($recentAttendance->isEmpty())
                        <x-empty-state
                            icon="calendar-off"
                            color="secondary"
                            compact
                            :title="__('student.portal.dashboard.no_attendance')"
                        />
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr class="small text-uppercase">
                                        <th class="ps-4">{{ __('student.common.date') }}</th>
                                        <th>{{ __('student.common.day') }}</th>
                                        <th>{{ __('student.common.status') }}</th>
                                        <th class="pe-4">{{ __('student.common.remarks') }}</th>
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
                                                    <span>{{ __('student.statuses.' . $att->status) }}</span>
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
                            <h6 class="card-title mb-0 fw-bold text-heading">{{ __('student.portal.dashboard.fee_demands') }}</h6>
                            <small class="text-muted">{{ __('student.portal.dashboard.demands_count', ['count' => $feeDemands->count()]) }}</small>
                        </div>
                    </div>
                    <a href="{{ route('tenant.student.fees') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                        {{ __('student.actions.view_invoices') }} <i class="icon-base ti tabler-chevron-right ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-0">
                    @if($feeDemands->isEmpty())
                        <x-empty-state
                            icon="receipt-off"
                            color="secondary"
                            compact
                            :title="__('student.portal.dashboard.no_fee_demands')"
                        />
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr class="small text-uppercase">
                                        <th class="ps-4">{{ __('student.portal.dashboard.fee_head') }}</th>
                                        <th>{{ __('student.portal.dashboard.period') }}</th>
                                        <th>{{ __('student.portal.dashboard.due_date') }}</th>
                                        <th class="text-end">{{ __('student.portal.dashboard.amount') }}</th>
                                        <th class="text-end">{{ __('student.portal.dashboard.balance') }}</th>
                                        <th class="pe-4 text-center">{{ __('student.common.status') }}</th>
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
                                                <div class="fw-semibold text-heading">{{ $demand->feeHead?->localized('name', __('student.portal.dashboard.fee_head')) ?? __('student.portal.dashboard.fee_head') }}</div>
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
                                                    {{ __('student.statuses.' . $demand->status) }}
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
                        <span>{{ __('student.portal.dashboard.quick_actions') }}</span>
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
                                <span class="small fw-semibold">{{ __('student.nav.timetable') }}</span>
                            </a>
                        </div>
                        @endif
                        @if(Helper::hasModule('student_attendance'))
                        <div class="col-6">
                            <a href="{{ route('tenant.student.attendance') }}" class="stu-quick-tile">
                                <span class="stu-quick-tile-icon bg-label-success text-success">
                                    <i class="icon-base ti tabler-calendar-check"></i>
                                </span>
                                <span class="small fw-semibold">{{ __('student.nav.attendance') }}</span>
                            </a>
                        </div>
                        @endif
                        @if(Helper::hasModule('exams_results'))
                        <div class="col-6">
                            <a href="{{ route('tenant.student.results') }}" class="stu-quick-tile">
                                <span class="stu-quick-tile-icon bg-label-info text-info">
                                    <i class="icon-base ti tabler-award"></i>
                                </span>
                                <span class="small fw-semibold">{{ __('student.nav.results') }}</span>
                            </a>
                        </div>
                        @endif
                        @if(Helper::hasModule('library'))
                        <div class="col-6">
                            <a href="{{ route('tenant.student.library') }}" class="stu-quick-tile">
                                <span class="stu-quick-tile-icon bg-label-secondary text-secondary">
                                    <i class="icon-base ti tabler-books"></i>
                                </span>
                                <span class="small fw-semibold">{{ __('student.nav.library') }}</span>
                            </a>
                        </div>
                        @endif
                        @if(Helper::hasModule('notices'))
                        <div class="col-6">
                            <a href="{{ route('tenant.student.notices') }}" class="stu-quick-tile">
                                <span class="stu-quick-tile-icon bg-label-warning text-warning">
                                    <i class="icon-base ti tabler-speakerphone"></i>
                                </span>
                                <span class="small fw-semibold">{{ __('student.portal.dashboard.view_circulars') }}</span>
                            </a>
                        </div>
                        @endif
                        @if(Helper::hasModule('leave'))
                        <div class="col-6">
                            <a href="{{ route('tenant.leave.create') }}" class="stu-quick-tile">
                                <span class="stu-quick-tile-icon bg-label-danger text-danger">
                                    <i class="icon-base ti tabler-calendar-off"></i>
                                </span>
                                <span class="small fw-semibold">{{ __('student.portal.dashboard.apply_leave') }}</span>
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
                        <h6 class="card-title mb-0 fw-bold text-heading">{{ __('student.portal.dashboard.announcements') }}</h6>
                    </div>
                    <a href="{{ route('tenant.student.notices') }}" class="btn btn-xs btn-outline-warning rounded-pill">
                        {{ __('student.portal.dashboard.all', ['count' => $notices->count()]) }} <i class="icon-base ti tabler-chevron-right ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-3">
                    @if($notices->isEmpty())
                        <x-empty-state
                            icon="bell-off"
                            color="secondary"
                            compact
                            :title="__('student.portal.dashboard.no_announcements')"
                        />
                    @else
                        <div class="d-flex flex-column gap-2">
                            @foreach($notices as $notice)
                                <div class="p-3 rounded-3 border bg-body stu-notice-card"
                                     data-bs-toggle="modal"
                                     data-bs-target="#studentNoticeModal{{ $notice->id }}">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                        <h6 class="mb-0 fw-bold text-heading small text-truncate">{{ $notice->localized('title') }}</h6>
                                        <span class="badge bg-label-secondary text-nowrap flex-shrink-0" style="font-size: 0.68rem;">
                                            {{ $notice->published_at?->format('d M') }}
                                        </span>
                                    </div>
                                    @if($notice->localized('content') !== '')
                                        <p class="text-muted small mb-1" style="font-size: 0.78rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                            {{ Str::limit(strip_tags($notice->localized('content')), 100) }}
                                        </p>
                                    @endif
                                    <div class="text-warning fw-semibold" style="font-size: 0.75rem;">
                                        {{ __('student.notices.read') }} <i class="icon-base ti tabler-chevron-right"></i>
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
                                            {{ $notice->localized('title') }}
                                        </h5>
                                    </div>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body p-4">
                                <div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
                                    <span class="badge bg-label-secondary rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1" style="font-size: 11px;">
                                        <i class="icon-base ti tabler-calendar fs-6"></i>
                                        {{ __('student.actions.published') }} {{ $notice->published_at?->format('d M Y, h:i A') ?? '—' }}
                                    </span>
                                    @if($notice->expires_at)
                                        <span class="badge bg-label-warning rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1" style="font-size: 11px;">
                                            <i class="icon-base ti tabler-clock fs-6"></i>
                                            {{ __('student.actions.valid_until') }} {{ $notice->expires_at->format('d M Y') }}
                                        </span>
                                    @endif
                                </div>

                                <div class="p-3 bg-body-tertiary rounded-3 border mb-3">
                                    <div class="text-heading" style="line-height: 1.7; font-size: 0.95rem;">
                                        {!! nl2br(e(trim($notice->localized('content')))) !!}
                                    </div>
                                </div>

                            </div>
                            <div class="modal-footer border-top py-3 px-4 bg-body d-flex justify-content-between">
                                <a href="{{ route('tenant.student.notices') }}#notice-{{ $notice->id }}"
                                   class="btn btn-outline-warning rounded-pill btn-sm">
                                    <i class="icon-base ti tabler-arrow-right me-1"></i> {{ __('student.actions.view_notice_page') }}
                                </a>
                                <button type="button" class="btn btn-secondary rounded-pill btn-sm" data-bs-dismiss="modal">
                                    {{ __('student.actions.close') }}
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
                        <h6 class="card-title mb-0 fw-bold text-heading">{{ __('student.portal.dashboard.issued_books') }}</h6>
                    </div>
                    <a href="{{ route('tenant.student.library') }}" class="btn btn-xs btn-outline-info rounded-pill">
                        {{ __('student.nav.library') }} <i class="icon-base ti tabler-chevron-right ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-3">
                    @if($activeBooks->isEmpty())
                        <x-empty-state
                            icon="book-off"
                            color="secondary"
                            compact
                            :title="__('student.portal.dashboard.no_books')"
                        />
                    @else
                        <ul class="list-unstyled mb-0">
                            @foreach($activeBooks->take(4) as $issue)
                                @php $isOverdue = $issue->isOverdue(); @endphp
                                <li class="d-flex justify-content-between align-items-start gap-2 {{ !$loop->last ? 'mb-3 pb-2 border-bottom' : '' }}">
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-heading small text-truncate">{{ $issue->book?->localized('title') }}</div>
                                        @if($issue->book?->author)
                                            <div class="text-muted" style="font-size: 0.72rem;">{{ $issue->book->author }}</div>
                                        @endif
                                        <small class="{{ $isOverdue ? 'text-danger fw-semibold' : 'text-muted' }}">
                                            {{ __('student.portal.dashboard.due_on', ['date' => $issue->due_date?->format('d M Y')]) }}
                                        </small>
                                    </div>
                                    @if($isOverdue)
                                        <span class="badge bg-label-danger rounded-pill small flex-shrink-0">
                                            {{ __('student.statuses.overdue') }} ({{ $issue->overdueDays() }}{{ __('student.common.days_abbreviation') }})
                                        </span>
                                    @else
                                        <span class="badge bg-label-success rounded-pill small flex-shrink-0">{{ __('student.library.issued') }}</span>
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
                        {{ __('student.actions.view_details') }} <i class="icon-base ti tabler-chevron-right ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-3">
                    @if(! $transportAllocation)
                        <x-empty-state
                            icon="bus-off"
                            color="secondary"
                            compact
                            :title="__('student.portal.dashboard.no_transport')"
                        />
                    @else
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2 pb-2 border-bottom">
                            <div class="min-w-0">
                                <div class="fw-semibold text-heading small text-truncate">
                                    {{ $transportAllocation->route?->route_code }} — {{ $transportAllocation->route?->displayName() }}
                                </div>
                                <small class="text-muted">
                                    {{ __('student.portal.dashboard.vehicle') }}: {{ $transportAllocation->route?->vehicle?->registration_number ?? '—' }}
                                </small>
                            </div>
                            <span class="badge bg-label-primary rounded-pill small font-monospace flex-shrink-0">
                                {{ $transportAllocation->pass_number }}
                            </span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small text-muted">
                            <span>
                                <i class="icon-base ti tabler-map-pin me-1 text-warning"></i>
                                {{ $transportAllocation->pickupStop?->displayName() ?? __('student.portal.dashboard.route_start') }}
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
                        {{ __('student.portal.dashboard.view_all') }} <i class="icon-base ti tabler-chevron-right ms-1"></i>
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
                                        <div class="fw-semibold text-heading small text-truncate">{{ $hw->localized('title') }}</div>
                                        <small class="text-muted">
                                            {{ $hw->localized('subject_name', __('student.common.subject')) }} · {{ $hw->work_date?->format('d M') }}
                                            @if($hw->due_date)
                                                · {{ __('student.portal.dashboard.due_on', ['date' => $hw->due_date->format('d M')]) }}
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
                        <h6 class="card-title mb-0 fw-bold text-heading">{{ __('student.portal.dashboard.recent_results') }}</h6>
                    </div>
                    <a href="{{ route('tenant.student.results') }}" class="btn btn-xs btn-outline-success rounded-pill">
                        {{ __('student.portal.dashboard.view_all') }} <i class="icon-base ti tabler-chevron-right ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-3">
                    @if($recentMarks->isEmpty())
                        <x-empty-state
                            icon="clipboard-off"
                            color="secondary"
                            compact
                            :title="__('student.portal.dashboard.no_results')"
                        />
                    @else
                        @if(isset($latestExam, $latestResult) && $latestExam && $latestResult && count($latestResult['subjects'] ?? []) > 0)
                            <div class="p-3 rounded-3 bg-body-tertiary border mb-3 d-flex justify-content-between align-items-center gap-2">
                                <div class="min-w-0">
                                    <div class="text-muted" style="font-size: 0.7rem;">{{ __('student.portal.dashboard.latest_exam') }}</div>
                                    <div class="fw-bold text-heading small text-truncate">{{ $latestExam->localized('name') }}</div>
                                </div>
                                <div class="text-end flex-shrink-0">
                                    <span class="fw-bold text-primary">{{ $latestResult['overall_pct'] }}%</span>
                                    <span class="badge bg-label-{{ $latestResult['overall_passed'] ? 'success' : 'danger' }} rounded-pill ms-1" style="font-size: 0.68rem;">
                                        {{ $latestResult['overall_passed'] ? __('student.portal.results.pass') : __('student.portal.results.fail') }}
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
                                        <span class="fw-semibold text-heading d-block small text-truncate">{{ $mark->examSubject?->localized('subject_name', __('student.common.subject')) ?? __('student.common.subject') }}</span>
                                        <small class="text-muted d-block text-truncate">{{ $mark->examSubject?->exam?->localized('name') }}</small>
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
