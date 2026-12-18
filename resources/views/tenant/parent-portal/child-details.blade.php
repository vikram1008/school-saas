@extends('layouts.tenant')

@section('title', $student->full_name . ' — Child Details')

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
    $initials = strtoupper(mb_substr($student->first_name, 0, 1) . mb_substr($student->last_name ?? '', 0, 1));
@endphp

<div class="parent-portal-child-details">

    {{-- Header & Back button --}}
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3 min-w-0">
            <a href="{{ route('tenant.parent-portal.dashboard') }}"
               class="btn btn-icon btn-label-secondary rounded-circle shadow-none flex-shrink-0" title="Back to Dashboard">
                <i class="icon-base ti tabler-arrow-left fs-5"></i>
            </a>

            <div class="rounded-circle shadow-sm d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0 overflow-hidden"
                 style="background: linear-gradient(135deg, #3b82f6, #1d4ed8); width: 52px; height: 52px; font-size: 1.15rem;">
                @if($student->photo)
                    <img src="{{ Storage::url($student->photo) }}"
                         alt="{{ $student->full_name }}"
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
                    <h4 class="fw-bold mb-0 text-heading">{{ $student->full_name }}</h4>
                    @if($student->first_name_hi)
                        <span class="text-muted small">({{ $student->full_name_hi }})</span>
                    @endif
                    <span class="badge bg-label-primary rounded-pill px-2 py-1">
                        {{ $student->class_section }}
                    </span>
                    <span class="badge bg-label-success rounded-pill px-2 py-1">
                        {{ ucfirst($student->status ?? 'active') }}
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
                <i class="icon-base ti tabler-calendar-plus me-1"></i> Apply Leave / अवकाश आवेदन
            </a>
        @endif
    </div>

    {{-- Sibling / Child Switcher (if multiple children) --}}
    @if(isset($parent) && $parent->students->count() > 1)
        <div class="card border-0 shadow-sm mb-4 rounded-3 p-2 bg-body">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="text-muted small fw-semibold px-2">
                    <i class="icon-base ti tabler-users me-1"></i> Select Child:
                </span>
                @foreach($parent->students as $sibling)
                    <a href="{{ route('tenant.parent-portal.child', $sibling->id) }}"
                       class="btn btn-sm {{ $sibling->id == $student->id ? 'btn-primary' : 'btn-label-secondary' }} rounded-pill">
                        {{ $sibling->first_name }} ({{ $sibling->class?->name ?? 'Class' }})
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Quick Module Navigation Bar --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 d-flex align-items-center justify-content-between gap-2 flex-wrap">
            <span class="text-muted small fw-semibold text-uppercase px-1">
                Student Sections / छात्र अनुभाग
            </span>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                @if(Helper::hasModule('student_attendance'))
                    <a href="{{ route('tenant.parent-portal.attendance', $student->id) }}"
                       class="btn btn-sm btn-label-primary rounded-pill">
                        <i class="icon-base ti tabler-calendar-check me-1"></i> Attendance
                    </a>
                @endif
                @if(Helper::hasModule('fees'))
                    <a href="{{ route('tenant.parent-portal.fees', $student->id) }}"
                       class="btn btn-sm btn-label-success rounded-pill">
                        <i class="icon-base ti tabler-receipt-2 me-1"></i> Fees & Receipts
                    </a>
                @endif
                @if(Helper::hasModule('exams_results'))
                    <a href="{{ route('tenant.parent-portal.results', $student->id) }}"
                       class="btn btn-sm btn-label-info rounded-pill">
                        <i class="icon-base ti tabler-certificate me-1"></i> Exam Results
                    </a>
                @endif
                @if(Helper::hasModule('timetable'))
                    <a href="{{ route('tenant.parent-portal.timetable', $student->id) }}"
                       class="btn btn-sm btn-label-warning rounded-pill">
                        <i class="icon-base ti tabler-clock-hour-4 me-1"></i> Timetable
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
                        <i class="icon-base ti tabler-books me-1"></i> Library Books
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
                                    <span class="text-muted fw-semibold small text-uppercase">Monthly Attendance</span>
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
                                        {{ $attPct >= 85 ? 'Excellent' : ($attPct >= 75 ? 'Regular' : 'Low') }}
                                    </span>
                                </div>

                                <div class="progress mb-2" style="height: 6px;">
                                    <div class="progress-bar {{ $attPct >= 75 ? 'bg-success' : 'bg-danger' }}"
                                         role="progressbar"
                                         style="width: {{ $attPct }}%;"
                                         aria-valuenow="{{ $attPct }}" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>

                                <p class="text-muted small mb-0">
                                    Attended <strong>{{ $summary['attended'] }}</strong> of <strong>{{ $summary['total_days'] }}</strong> working days this month
                                </p>
                            </div>

                            <div class="mt-3 pt-3 border-top">
                                <a href="{{ route('tenant.parent-portal.attendance', $student->id) }}"
                                   class="btn btn-sm btn-outline-primary w-100 rounded-pill">
                                    <i class="icon-base ti tabler-calendar me-1"></i> View Calendar & History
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
                                    <span class="text-muted fw-semibold small text-uppercase">Fee Status</span>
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
                                        {{ $feeBal > 0 ? 'Due Pending' : 'All Paid ✓' }}
                                    </span>
                                </div>

                                <div class="progress mb-2" style="height: 6px;">
                                    <div class="progress-bar bg-success"
                                         role="progressbar"
                                         style="width: {{ $feePct }}%;"
                                         aria-valuenow="{{ $feePct }}" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>

                                <p class="text-muted small mb-0">
                                    Paid <strong>{{ Helper::formatCurrency($feePaid) }}</strong>
                                    @if($feeTot > 0)
                                        of {{ Helper::formatCurrency($feeTot) }} total fees
                                    @else
                                        (No fee demands pending)
                                    @endif
                                </p>
                            </div>

                            <div class="mt-3 pt-3 border-top">
                                <a href="{{ route('tenant.parent-portal.fees', $student->id) }}"
                                   class="btn btn-sm {{ $feeBal > 0 ? 'btn-danger' : 'btn-outline-success' }} w-100 rounded-pill">
                                    <i class="icon-base ti tabler-receipt me-1"></i>
                                    {{ $feeBal > 0 ? 'View Due Demands & Receipts' : 'View Payment Receipts' }}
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
                                    <span class="text-muted fw-semibold small text-uppercase">Academic Performance</span>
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
                                            {{ $latestRes['overall_passed'] ? 'Passed ✓' : 'Needs Retake' }}
                                        </span>
                                    </div>
                                    <p class="text-heading fw-semibold small mb-1">{{ $latestExam->name }}</p>
                                    <p class="text-muted small mb-0">
                                        Score: {{ $latestRes['total_marks'] }} / {{ $latestRes['total_max'] }}
                                    </p>
                                @else
                                    <div class="py-2">
                                        <h5 class="fw-semibold text-muted mb-1">No Results Yet</h5>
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
                                    {{ $latestExam ? 'View Report Card' : 'Check All Results' }}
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
                                    <h6 class="fw-bold mb-0 text-heading">Today's Schedule / आज की कक्षाएं</h6>
                                    <span class="text-muted small">{{ now()->format('l, d M Y') }}</span>
                                </div>
                            </div>
                            <a href="{{ route('tenant.parent-portal.timetable', $student->id) }}"
                               class="btn btn-sm btn-outline-warning rounded-pill">
                                Full Timetable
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
                                                : 'Period ' . $periodRow['period_number'];
                                        @endphp
                                        <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center gap-2 border-light-subtle">
                                            <div>
                                                <div class="fw-semibold text-heading">{{ $entry->subject_name }}</div>
                                                @if($entry->teacher)
                                                    <div class="text-muted small">{{ $entry->teacher->full_name }}</div>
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
                                    No classes scheduled for today ({{ now()->format('l') }}).
                                </p>
                            @else
                                <p class="text-muted small mb-0">
                                    Class timetable has not been published yet.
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
                                    <h6 class="fw-bold mb-0 text-heading">Library Books / पुस्तकालय पुस्तकें</h6>
                                    <span class="text-muted small">
                                        {{ $activeBooks->count() }} {{ Str::plural('book', $activeBooks->count()) }} currently issued
                                        @if($overdueBooksCount > 0)
                                            · <span class="text-danger fw-semibold">{{ $overdueBooksCount }} Overdue</span>
                                        @endif
                                    </span>
                                </div>
                            </div>
                            <a href="{{ route('tenant.parent-portal.library', $student->id) }}"
                               class="btn btn-sm btn-outline-secondary rounded-pill">
                                All Books
                            </a>
                        </div>
                        <div class="card-body p-4">
                            @if($activeBooks->isNotEmpty())
                                <div class="list-group list-group-flush">
                                    @foreach($activeBooks as $issue)
                                        <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center gap-2 border-light-subtle">
                                            <div style="min-width: 0;">
                                                <div class="fw-semibold text-heading text-truncate">{{ $issue->book?->title ?? 'Untitled Book' }}</div>
                                                <div class="text-muted small">
                                                    Due: {{ $issue->due_date?->format('d M Y') ?? '—' }}
                                                </div>
                                            </div>
                                            <span class="badge {{ $issue->isOverdue() ? 'bg-label-danger' : 'bg-label-info' }} rounded-pill flex-shrink-0">
                                                {{ $issue->isOverdue() ? 'Overdue' : 'Issued' }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-muted small mb-0">
                                    No library books currently checked out.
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
                <span>Student Profile Details / छात्र विवरण</span>
            </h6>
        </div>
        <div class="card-body p-4">
            <div class="row g-3" style="font-size: 13px;">
                <div class="col-6 col-md-3">
                    <span class="text-muted d-block small">Admission Number</span>
                    <span class="fw-semibold text-heading">{{ $student->admission_number ?? '—' }}</span>
                </div>
                <div class="col-6 col-md-3">
                    <span class="text-muted d-block small">SR Number</span>
                    <span class="fw-semibold text-heading">{{ $student->sr_number ?? '—' }}</span>
                </div>
                <div class="col-6 col-md-3">
                    <span class="text-muted d-block small">Date of Birth</span>
                    <span class="fw-semibold text-heading">
                        {{ $student->date_of_birth ? $student->date_of_birth->format('d M Y') : '—' }}
                    </span>
                </div>
                <div class="col-6 col-md-3">
                    <span class="text-muted d-block small">Blood Group</span>
                    <span class="fw-semibold text-heading">{{ $student->blood_group ?? '—' }}</span>
                </div>
                <div class="col-6 col-md-3">
                    <span class="text-muted d-block small">Gender</span>
                    <span class="fw-semibold text-heading">{{ ucfirst($student->gender ?? '—') }}</span>
                </div>
                <div class="col-6 col-md-3">
                    <span class="text-muted d-block small">Admission Session</span>
                    <span class="fw-semibold text-heading">{{ $student->admission_year ?? '—' }}</span>
                </div>
                @if($student->familyDetail)
                    <div class="col-6 col-md-3">
                        <span class="text-muted d-block small">Father's Name</span>
                        <span class="fw-semibold text-heading">{{ $student->familyDetail->father_name ?? '—' }}</span>
                    </div>
                    <div class="col-6 col-md-3">
                        <span class="text-muted d-block small">Mother's Name</span>
                        <span class="fw-semibold text-heading">{{ $student->familyDetail->mother_name ?? '—' }}</span>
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
                    Full Schedule <i class="icon-base ti tabler-chevron-right ms-1"></i>
                </a>
            </div>
            <div class="card-body p-4">
                <div class="row g-3" style="font-size: 13px;">
                    <div class="col-6 col-md-3">
                        <span class="text-muted d-block small">Bus Pass &amp; Route</span>
                        <span class="fw-semibold text-heading">{{ $transportAllocation->route?->route_code }} — {{ $transportAllocation->route?->displayName() }}</span>
                        <div class="small text-primary font-monospace">{{ $transportAllocation->pass_number }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <span class="text-muted d-block small">Vehicle</span>
                        <span class="fw-semibold text-heading">{{ $transportAllocation->route?->vehicle?->registration_number ?? '—' }}</span>
                    </div>
                    <div class="col-6 col-md-3">
                        <span class="text-muted d-block small">Pickup Stop</span>
                        <span class="fw-semibold text-heading">{{ $transportAllocation->pickupStop?->displayName() ?? 'Route Start' }}</span>
                        @if($transportAllocation->pickupStop?->pickup_time)
                            <div class="small text-muted">Morning: {{ $transportAllocation->pickupStop->pickup_time }}</div>
                        @endif
                    </div>
                    <div class="col-6 col-md-3">
                        <span class="text-muted d-block small">Driver Contact</span>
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
