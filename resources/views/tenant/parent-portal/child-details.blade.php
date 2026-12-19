@extends('layouts.tenant')

@section('title', $student->localized_full_name.' — '.__('student.parent_portal.child_details'))

@section('content')
@php
    use App\Models\TimetableSlot;
    use Illuminate\Support\Facades\Storage;

    $attPct = $summary['attendance_pct'];
    $feeBal = $summary['fee_balance'];
    $feeTot = $summary['fee_total'] ?? 0;
    $feePaid = $summary['fee_paid'] ?? 0;
    $feePct = $feeTot > 0 ? min(100, round(($feePaid / $feeTot) * 100)) : 100;
    $latestExam = $summary['latest_exam'];
    $latestRes = $summary['latest_result'];
    $todayPeriods = $summary['today_periods'] ?? collect();
    $hasTimetable = $summary['has_timetable'] ?? false;
    $activeBooks = $summary['active_books'] ?? collect();
    $overdueBooksCount = $summary['overdue_books_count'] ?? 0;
    $transportAllocation = $summary['transport_allocation'] ?? null;
    $initials = strtoupper(mb_substr($student->localized('first_name'), 0, 1).mb_substr($student->localized('last_name'), 0, 1));
@endphp

<div class="parent-portal-child-details">

    {{-- Header & Back button --}}
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3 min-w-0">
            <a href="{{ route('tenant.parent-portal.dashboard') }}"
               class="btn btn-icon btn-label-secondary rounded-circle shadow-none flex-shrink-0" title="{{ __('student.parent_portal.back_dashboard') }}">
                <i class="icon-base ti tabler-arrow-left fs-5"></i>
            </a>

            <div class="rounded-circle shadow-sm d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0 overflow-hidden"
                 style="background: linear-gradient(135deg, #3b82f6, #1d4ed8); width: 52px; height: 52px; font-size: 1.15rem;">
                @if($student->photo)
                    <img src="{{ Storage::url($student->photo) }}"
                         alt="{{ $student->localized_full_name }}"
                         class="w-100 h-100"
                         style="object-fit: cover;"
                         onerror="this.classList.add('d-none'); this.nextElementSibling?.classList.remove('d-none');">
                    <span class="d-none">{{ $initials }}</span>
                @else
                    <span>{{ $initials }}</span>
                @endif
            </div>

            <div class="min-w-0">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h4 class="fw-bold mb-0 text-heading">{{ $student->localized_full_name }}</h4>
                    <span class="badge bg-label-primary rounded-pill px-2 py-1">
                        {{ $student->class_section }}
                    </span>
                    <span class="badge bg-label-success rounded-pill px-2 py-1">
                        {{ __('student.statuses.' . ($student->status ?? 'active')) }}
                    </span>
                    @if($activeYear)
                        <span class="badge bg-label-secondary rounded-pill px-2 py-1">
                            {{ $activeYear->name }}
                        </span>
                    @endif
                </div>
                <p class="text-muted small mb-0 mt-1">
                    Adm: <strong class="text-heading">{{ $student->admission_number }}</strong>
                    @if($student->sr_number)
                        · SR: <strong class="text-heading">{{ $student->sr_number }}</strong>
                    @endif
                </p>
            </div>
        </div>

        @if(Helper::hasModule('leave'))
            <a href="{{ route('tenant.leave.create') }}" class="btn btn-sm btn-outline-primary rounded-pill flex-shrink-0">
                <i class="icon-base ti tabler-calendar-plus me-1"></i> {{ __('student.portal.dashboard.apply_leave') }}
            </a>
        @endif
    </div>

    {{-- Sibling / Child Switcher (if multiple children) --}}
    @if(isset($parent) && $parent->students->count() > 1)
        <div class="card border-0 shadow-sm mb-4 rounded-3 p-2 bg-body">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="text-muted small fw-semibold px-2">
                <i class="icon-base ti tabler-users me-1"></i> {{ __('student.parent_portal.select_child') }}
                </span>
                @foreach($parent->students as $sibling)
                    <a href="{{ route('tenant.parent-portal.child', $sibling->id) }}"
                       class="btn btn-sm {{ $sibling->id == $student->id ? 'btn-primary' : 'btn-label-secondary' }} rounded-pill">
                        {{ $sibling->localized_full_name }} ({{ $sibling->class?->name ?? __('student.common.class') }})
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Quick Module Navigation Bar --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 d-flex align-items-center justify-content-between gap-2 flex-wrap">
            <span class="text-muted small fw-semibold text-uppercase px-1">
                {{ __('student.parent_portal.child_details') }}
            </span>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                @if(Helper::hasModule('student_attendance'))
                    <a href="{{ route('tenant.parent-portal.attendance', $student->id) }}"
                       class="btn btn-sm btn-label-primary rounded-pill">
                        <i class="icon-base ti tabler-calendar-check me-1"></i> {{ __('student.parent_portal.attendance') }}
                    </a>
                @endif
                @if(Helper::hasModule('fees'))
                    <a href="{{ route('tenant.parent-portal.fees', $student->id) }}"
                       class="btn btn-sm btn-label-success rounded-pill">
                        <i class="icon-base ti tabler-receipt-2 me-1"></i> {{ __('student.parent_portal.fees') }}
                    </a>
                @endif
                @if(Helper::hasModule('exams_results'))
                    <a href="{{ route('tenant.parent-portal.results', $student->id) }}"
                       class="btn btn-sm btn-label-info rounded-pill">
                        <i class="icon-base ti tabler-certificate me-1"></i> {{ __('student.parent_portal.exam_results') }}
                    </a>
                @endif
                @if(Helper::hasModule('timetable'))
                    <a href="{{ route('tenant.parent-portal.timetable', $student->id) }}"
                       class="btn btn-sm btn-label-warning rounded-pill">
                        <i class="icon-base ti tabler-clock-hour-4 me-1"></i> {{ __('student.nav.timetable') }}
                    </a>
                @endif
                @if(Helper::hasModule('homework'))
                    <a href="{{ route('tenant.parent-portal.homework', $student->id) }}"
                       class="btn btn-sm btn-label-primary rounded-pill">
                        <i class="icon-base ti tabler-notebook me-1"></i> {{ __('homework.menu.title') }}
                    </a>
                @endif
                @if(Helper::hasModule('library'))
                    <a href="{{ route('tenant.parent-portal.library', $student->id) }}"
                       class="btn btn-sm btn-label-secondary rounded-pill">
                        <i class="icon-base ti tabler-books me-1"></i> {{ __('student.actions.library_books') }}
                    </a>
                @endif
                @if(Helper::hasModule('transport'))
                    <a href="{{ route('tenant.parent-portal.transport', $student->id) }}"
                       class="btn btn-sm btn-label-warning rounded-pill">
                        <i class="icon-base ti tabler-bus me-1"></i> {{ __('transport.menu.my_transport') }}
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- Primary KPI Grid --}}
    @if(Helper::hasModule('student_attendance', 'fees', 'exams_results'))
        <div class="row g-3 mb-4">
            {{-- Monthly Attendance --}}
            @if(Helper::hasModule('student_attendance'))
                <div class="col-lg-4 col-md-6">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-4 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="text-muted fw-semibold small text-uppercase">{{ __('student.portal.dashboard.monthly_attendance') }}</span>
                                    <div class="avatar avatar-sm flex-shrink-0">
                                        <span class="avatar-initial rounded-circle {{ $attPct >= 75 ? 'bg-label-success' : 'bg-label-danger' }}">
                                            <i class="icon-base ti tabler-calendar-check fs-5"></i>
                                        </span>
                                    </div>
                                </div>

                                <div class="d-flex align-items-baseline gap-2 mb-2">
                                    <h3 class="fw-bold mb-0 {{ $attPct >= 75 ? 'text-success' : 'text-danger' }}">
                                        {{ $attPct }}%
                                    </h3>
                                    <span class="badge {{ $attPct >= 85 ? 'bg-label-success' : ($attPct >= 75 ? 'bg-label-info' : 'bg-label-danger') }} rounded-pill small">
                                        {{ $attPct >= 85 ? __('student.parent_portal.excellent') : ($attPct >= 75 ? __('student.parent_portal.regular') : __('student.portal.dashboard.attendance_low')) }}
                                    </span>
                                </div>

                                <div class="progress mb-2" style="height: 6px;">
                                    <div class="progress-bar {{ $attPct >= 75 ? 'bg-success' : 'bg-danger' }}"
                                         role="progressbar"
                                         style="width: {{ $attPct }}%;"
                                         aria-valuenow="{{ $attPct }}" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>

                                <p class="text-muted small mb-0">
                                    {{ __('student.parent_portal.attended_work_days', ['attended' => $summary['attended'], 'total' => $summary['total_days']]) }}
                                </p>
                            </div>

                            <div class="mt-3 pt-3 border-top">
                                <a href="{{ route('tenant.parent-portal.attendance', $student->id) }}"
                                   class="btn btn-sm btn-outline-primary w-100 rounded-pill">
                                    <i class="icon-base ti tabler-calendar me-1"></i> {{ __('student.parent_portal.view_calendar_history') }}
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Fee Status --}}
            @if(Helper::hasModule('fees'))
                <div class="col-lg-4 col-md-6">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-4 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="text-muted fw-semibold small text-uppercase">{{ __('student.parent_portal.fee_status') }}</span>
                                    <div class="avatar avatar-sm flex-shrink-0">
                                        <span class="avatar-initial rounded-circle {{ $feeBal > 0 ? 'bg-label-danger' : 'bg-label-success' }}">
                                            <i class="icon-base ti tabler-currency-rupee fs-5"></i>
                                        </span>
                                    </div>
                                </div>

                                <div class="d-flex align-items-baseline gap-2 mb-2">
                                    <h3 class="fw-bold mb-0 {{ $feeBal > 0 ? 'text-danger' : 'text-success' }}">
                                        {{ Helper::formatCurrency($feeBal) }}
                                    </h3>
                                    <span class="badge {{ $feeBal > 0 ? 'bg-label-danger' : 'bg-label-success' }} rounded-pill small">
                                        {{ $feeBal > 0 ? __('student.parent_portal.due_pending') : __('student.parent_portal.all_paid') }}
                                    </span>
                                </div>

                                <div class="progress mb-2" style="height: 6px;">
                                    <div class="progress-bar bg-success"
                                         role="progressbar"
                                         style="width: {{ $feePct }}%;"
                                         aria-valuenow="{{ $feePct }}" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>

                                <p class="text-muted small mb-0">
                                    {{ __('student.parent_portal.paid') }} <strong>{{ Helper::formatCurrency($feePaid) }}</strong>
                                    @if($feeTot > 0)
                                        {{ __('student.parent_portal.of_total_fees', ['total' => Helper::formatCurrency($feeTot)]) }}
                                    @else
                                        ({{ __('student.portal.dashboard.no_fee_demands') }})
                                    @endif
                                </p>
                            </div>

                            <div class="mt-3 pt-3 border-top">
                                <a href="{{ route('tenant.parent-portal.fees', $student->id) }}"
                                   class="btn btn-sm {{ $feeBal > 0 ? 'btn-danger' : 'btn-outline-success' }} w-100 rounded-pill">
                                    <i class="icon-base ti tabler-receipt me-1"></i>
                                    {{ $feeBal > 0 ? __('student.parent_portal.view_due_demands') : __('student.parent_portal.view_payment_receipts') }}
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Latest Academic Performance --}}
            @if(Helper::hasModule('exams_results'))
                <div class="col-lg-4 col-md-12">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-4 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="text-muted fw-semibold small text-uppercase">{{ __('student.parent_portal.academic_performance') }}</span>
                                    <div class="avatar avatar-sm flex-shrink-0">
                                        <span class="avatar-initial rounded-circle bg-label-info">
                                            <i class="icon-base ti tabler-award fs-5"></i>
                                        </span>
                                    </div>
                                </div>

                                @if($latestExam && $latestRes)
                                    <div class="d-flex align-items-baseline gap-2 mb-2">
                                        <h3 class="fw-bold mb-0 text-primary">
                                            {{ $latestRes['overall_pct'] }}%
                                        </h3>
                                        @if($latestRes['overall_grade'])
                                            <span class="badge bg-label-primary rounded-pill small">
                                                Grade: {{ $latestRes['overall_grade']->grade }}
                                            </span>
                                        @endif
                                        <span class="badge {{ $latestRes['overall_passed'] ? 'bg-label-success' : 'bg-label-danger' }} rounded-pill small">
                                            {{ $latestRes['overall_passed'] ? __('student.actions.passed') . ' ✓' : __('student.actions.needs_retake') }}
                                        </span>
                                    </div>
                                    <p class="text-heading fw-semibold small mb-1">{{ $latestExam->name }}</p>
                                    <p class="text-muted small mb-0">
                                        Score: {{ $latestRes['total_marks'] }} / {{ $latestRes['total_max'] }}
                                    </p>
                                @else
                                    <div class="py-2">
                                        <h5 class="fw-semibold text-muted mb-1">{{ __('student.portal.results.results_pending_title') }}</h5>
                                        <p class="text-muted small mb-0">
                                            Exam marks will appear here as soon as the school publishes report cards.
                                        </p>
                                    </div>
                                @endif
                            </div>

                            <div class="mt-3 pt-3 border-top">
                                <a href="{{ route('tenant.parent-portal.results', $student->id) }}"
                                   class="btn btn-sm btn-outline-info w-100 rounded-pill">
                                    <i class="icon-base ti tabler-certificate me-1"></i>
                                    {{ $latestExam ? __('student.actions.view_report_card') : __('student.actions.check_all_results') }}
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- Detailed Today's Timetable & Library Books --}}
    @if(Helper::hasModule('timetable', 'library'))
        <div class="row g-3 mb-4">
            @if(Helper::hasModule('timetable'))
                <div class="{{ Helper::hasModule('library') ? 'col-lg-6' : 'col-12' }}">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-header bg-body border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-sm">
                                    <span class="avatar-initial rounded-circle bg-label-warning">
                                        <i class="icon-base ti tabler-clock-hour-4 fs-5"></i>
                                    </span>
                                </span>
                                <div>
                                    <h6 class="fw-bold mb-0 text-heading">{{ __('student.actions.todays_schedule') }}</h6>
                                    <span class="text-muted small">{{ __('student.weekdays.' . strtolower(now()->format('l'))) }}, {{ now()->format('d M Y') }}</span>
                                </div>
                            </div>
                            <a href="{{ route('tenant.parent-portal.timetable', $student->id) }}"
                               class="btn btn-sm btn-outline-warning rounded-pill">
                                {{ __('student.actions.view_timetable') }}
                            </a>
                        </div>
                        <div class="card-body p-4">
                            @if($todayPeriods->isNotEmpty())
                                <div class="list-group list-group-flush">
                                    @foreach($todayPeriods as $periodRow)
                                        @php
                                            $slot = $periodRow['slot'] ?? null;
                                            $entry = $periodRow['entry'];
                                            $timeLabel = ($slot && $slot->start_time && $slot->end_time)
                                                ? TimetableSlot::formatDisplayTime($slot->start_time) . ' – ' . TimetableSlot::formatDisplayTime($slot->end_time)
                                                : __('student.actions.period_label', ['period' => $periodRow['period_number']]);
                                        @endphp
                                        <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center gap-2 border-light-subtle">
                                            <div>
                                                <div class="fw-semibold text-heading">{{ $entry->localized('subject_name') }}</div>
                                                @if($entry->teacher)
                                                    <div class="text-muted small">{{ $entry->teacher->localized_full_name }}</div>
                                                @endif
                                            </div>
                                            <span class="badge bg-label-primary rounded-pill text-nowrap">
                                                {{ $timeLabel }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            @elseif($hasTimetable)
                                <p class="text-muted small mb-0">
                                    {{ __('student.actions.no_classes_today', ['day' => __('student.weekdays.' . strtolower(now()->format('l')))]) }}
                                </p>
                            @else
                                <p class="text-muted small mb-0">
                                    {{ __('student.actions.timetable_pending') }}
                                </p>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            @if(Helper::hasModule('library'))
                <div class="{{ Helper::hasModule('timetable') ? 'col-lg-6' : 'col-12' }}">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-header bg-body border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-sm">
                                    <span class="avatar-initial rounded-circle {{ $overdueBooksCount > 0 ? 'bg-label-danger' : 'bg-label-info' }}">
                                        <i class="icon-base ti tabler-books fs-5"></i>
                                    </span>
                                </span>
                                <div>
                                    <h6 class="fw-bold mb-0 text-heading">{{ __('student.actions.library_books') }}</h6>
                                    <span class="text-muted small">
                                        {{ trans_choice('student.portal.dashboard.book_count', $activeBooks->count(), ['count' => $activeBooks->count()]) }}
                                        @if($overdueBooksCount > 0)
                                            · <span class="text-danger fw-semibold">{{ $overdueBooksCount }} {{ __('student.statuses.overdue') }}</span>
                                        @endif
                                    </span>
                                </div>
                            </div>
                            <a href="{{ route('tenant.parent-portal.library', $student->id) }}"
                               class="btn btn-sm btn-outline-secondary rounded-pill">
                                {{ __('student.actions.view_books') }}
                            </a>
                        </div>
                        <div class="card-body p-4">
                            @if($activeBooks->isNotEmpty())
                                <div class="list-group list-group-flush">
                                    @foreach($activeBooks as $issue)
                                        <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center gap-2 border-light-subtle">
                                            <div style="min-width: 0;">
                                                <div class="fw-semibold text-heading text-truncate">{{ $issue->book?->localized('title') ?? __('student.portal.dashboard.untitled_book') }}</div>
                                                <div class="text-muted small">
                                                    {{ __('student.portal.dashboard.due_on', ['date' => $issue->due_date?->format('d M Y') ?? '—']) }}
                                                </div>
                                            </div>
                                            <span class="badge {{ $issue->isOverdue() ? 'bg-label-danger' : 'bg-label-info' }} rounded-pill flex-shrink-0">
                                                {{ $issue->isOverdue() ? __('student.statuses.overdue') : __('student.library.issued') }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-muted small mb-0">
                                    {{ __('student.portal.dashboard.no_books') }}
                                </p>
                            @endif
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- Student Profile & Personal Information --}}
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-body border-bottom py-3 px-4">
            <h6 class="fw-bold mb-0 text-heading d-flex align-items-center gap-2">
                <i class="icon-base ti tabler-id-badge-2 text-primary"></i>
                <span>{{ __('student.admin.profile_title') }}</span>
            </h6>
        </div>
        <div class="card-body p-4">
            <div class="row g-3" style="font-size: 13px;">
                <div class="col-6 col-md-3">
                    <span class="text-muted d-block small">{{ __('student.admin.admission_number') }}</span>
                    <span class="fw-semibold text-heading">{{ $student->admission_number ?? '—' }}</span>
                </div>
                <div class="col-6 col-md-3">
                    <span class="text-muted d-block small">{{ __('student.admin.sr_number') }}</span>
                    <span class="fw-semibold text-heading">{{ $student->sr_number ?? '—' }}</span>
                </div>
                <div class="col-6 col-md-3">
                    <span class="text-muted d-block small">{{ __('student.parent_portal.date_of_birth') }}</span>
                    <span class="fw-semibold text-heading">
                        {{ $student->date_of_birth ? $student->date_of_birth->format('d M Y') : '—' }}
                    </span>
                </div>
                <div class="col-6 col-md-3">
                    <span class="text-muted d-block small">{{ __('student.parent_portal.blood_group') }}</span>
                    <span class="fw-semibold text-heading">{{ $student->blood_group ?? '—' }}</span>
                </div>
                <div class="col-6 col-md-3">
                    <span class="text-muted d-block small">{{ __('student.parent_portal.gender') }}</span>
                    <span class="fw-semibold text-heading">{{ $student->gender ? __('student.admin.' . $student->gender) : '—' }}</span>
                </div>
                <div class="col-6 col-md-3">
                    <span class="text-muted d-block small">{{ __('student.parent_portal.admission_session') }}</span>
                    <span class="fw-semibold text-heading">{{ $student->admission_year ?? '—' }}</span>
                </div>
                @if($student->familyDetail)
                    <div class="col-6 col-md-3">
                        <span class="text-muted d-block small">{{ __('student.admin.father_name') }}</span>
                        <span class="fw-semibold text-heading">{{ $student->familyDetail->localized('father_name') ?: '—' }}</span>
                    </div>
                    <div class="col-6 col-md-3">
                        <span class="text-muted d-block small">{{ __('student.admin.mother_name') }}</span>
                        <span class="fw-semibold text-heading">{{ $student->familyDetail->localized('mother_name') ?: '—' }}</span>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if(Helper::hasModule('transport') && $transportAllocation)
        <div class="card border-0 shadow-sm rounded-4 mt-4">
            <div class="card-header bg-transparent border-bottom px-4 py-3 d-flex justify-content-between align-items-center gap-2 flex-wrap">
                <h6 class="card-title mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                    <i class="icon-base ti tabler-bus text-warning"></i>
                    <span>{{ __('transport.menu.my_transport') }}</span>
                </h6>
                <a href="{{ route('tenant.parent-portal.transport', $student->id) }}"
                   class="btn btn-xs btn-label-warning rounded-pill">
                    {{ __('student.actions.view_details') }} <i class="icon-base ti tabler-chevron-right ms-1"></i>
                </a>
            </div>
            <div class="card-body p-4">
                <div class="row g-3" style="font-size: 13px;">
                    <div class="col-6 col-md-3">
                        <span class="text-muted d-block small">{{ __('student.parent_portal.bus_pass_route') }}</span>
                        <span class="fw-semibold text-heading">{{ $transportAllocation->route?->route_code }} — {{ $transportAllocation->route?->displayName() }}</span>
                        <div class="small text-primary font-monospace">{{ $transportAllocation->pass_number }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <span class="text-muted d-block small">{{ __('student.portal.dashboard.vehicle') }}</span>
                        <span class="fw-semibold text-heading">{{ $transportAllocation->route?->vehicle?->registration_number ?? '—' }}</span>
                    </div>
                    <div class="col-6 col-md-3">
                        <span class="text-muted d-block small">{{ __('student.parent_portal.pickup_stop') }}</span>
                        <span class="fw-semibold text-heading">{{ $transportAllocation->pickupStop?->displayName() ?? __('student.portal.dashboard.route_start') }}</span>
                        @if($transportAllocation->pickupStop?->pickup_time)
                            <div class="small text-muted">{{ __('student.parent_portal.morning') }}: {{ $transportAllocation->pickupStop->pickup_time }}</div>
                        @endif
                    </div>
                    <div class="col-6 col-md-3">
                        <span class="text-muted d-block small">{{ __('student.parent_portal.driver_contact') }}</span>
                        <span class="fw-semibold text-heading">{{ $transportAllocation->route?->driver?->displayName() ?? '—' }}</span>
                        @if($transportAllocation->route?->driver?->phone)
                            <div class="small text-primary">{{ $transportAllocation->route->driver->phone }}</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>
@endsection
