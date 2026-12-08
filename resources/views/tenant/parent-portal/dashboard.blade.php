@extends('layouts.tenant')

@section('title', 'Parent Portal / अभिभावक पोर्टल')

@section('content')
<div class="parent-portal-dashboard">

    {{-- ── 1. HERO GREETING BANNER ── --}}
    <div class="card border-0 mb-4 overflow-hidden shadow-sm"
         style="background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 50%, #9333ea 100%); color: #fff; border-radius: 1rem;">
        <div class="card-body p-4 position-relative">
            {{-- Decorative circles --}}
            <div class="position-absolute end-0 top-0 translate-middle-y me-4 opacity-25 d-none d-md-block" style="pointer-events:none;">
                <i class="icon-base ti tabler-school" style="font-size: 11rem; line-height: 1; color: #fff;"></i>
            </div>

            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 position-relative" style="z-index: 1;">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                        <span class="badge rounded-pill" style="background: rgba(255,255,255,0.2); backdrop-filter: blur(8px); font-weight: 500;">
                            <i class="icon-base ti tabler-user-heart me-1"></i> Parent Portal / अभिभावक पोर्टल
                        </span>
                        @if($activeYear)
                            <span class="badge rounded-pill" style="background: rgba(255,255,255,0.2); backdrop-filter: blur(8px); font-weight: 500;">
                                <i class="icon-base ti tabler-calendar me-1"></i> {{ $activeYear->name }}
                            </span>
                        @endif
                    </div>

                    <h3 class="text-white fw-bold mb-1">
                        नमस्ते, {{ $parent->full_name }}! 🙏
                    </h3>
                    @if($parent->first_name_hi)
                        <p class="mb-1 text-white-50 fs-6">{{ $parent->full_name_hi }}</p>
                    @endif
                    <p class="mb-0 text-white opacity-75 small">
                        {{ tenant('school_name') }}
                        @if(tenant('school_name_hi'))
                            <span class="opacity-75">({{ tenant('school_name_hi') }})</span>
                        @endif
                    </p>
                </div>

                {{-- Hero Quick Counters --}}
                <div class="d-flex gap-2 flex-wrap">
                    <div class="px-3 py-2 rounded-3 text-center" style="background: rgba(255,255,255,0.15); backdrop-filter: blur(10px); min-width: 100px;">
                        <span class="fs-4 fw-bold text-white d-block lh-1 mb-1">{{ $studentData->count() }}</span>
                        <span class="text-white-50" style="font-size: 11px;">Enrolled {{ Str::plural('Child', $studentData->count()) }}</span>
                    </div>

                    @if(Helper::hasModule('fees'))
                    @php
                        $totalBalance = $studentData->sum('fee_balance');
                    @endphp
                    <div class="px-3 py-2 rounded-3 text-center" style="background: rgba(255,255,255,0.15); backdrop-filter: blur(10px); min-width: 110px;">
                        <span class="fs-4 fw-bold text-white d-block lh-1 mb-1">
                            {{ Helper::formatCurrency($totalBalance) }}
                        </span>
                        <span class="text-white-50" style="font-size: 11px;">
                            {{ $totalBalance > 0 ? 'Total Due' : 'Fees Cleared ✓' }}
                        </span>
                    </div>
                    @endif

                    @if(Helper::hasModule('notices') && $notices->count() > 0)
                        <div class="px-3 py-2 rounded-3 text-center" style="background: rgba(255,255,255,0.15); backdrop-filter: blur(10px); min-width: 100px;">
                            <span class="fs-4 fw-bold text-white d-block lh-1 mb-1">{{ $notices->count() }}</span>
                            <span class="text-white-50" style="font-size: 11px;">Active Notices</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ── 2. CHILDREN SECTION ── --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0 text-heading d-flex align-items-center gap-2">
            <i class="icon-base ti tabler-users text-primary"></i>
            <span>Your Children / आपके बच्चे</span>
        </h5>
        @if($studentData->count() > 0 && Helper::hasModule('leave'))
            <a href="{{ route('tenant.leave.create') }}" class="btn btn-sm btn-outline-primary rounded-pill">
                <i class="icon-base ti tabler-calendar-plus me-1"></i> Apply for Leave / अवकाश आवेदन
            </a>
        @endif
    </div>

    @forelse($studentData as $data)
        @php
            $student = $data['student'];
            $attPct = $data['attendance_pct'];
            $feeBal = $data['fee_balance'];
            $feeTot = $data['fee_total'] ?? 0;
            $feePaid = $data['fee_paid'] ?? 0;
            $feePct = $feeTot > 0 ? min(100, round(($feePaid / $feeTot) * 100)) : 100;
            $latestExam = $data['latest_exam'];
            $latestRes = $data['latest_result'];
            $initials = strtoupper(substr($student->first_name, 0, 1) . substr($student->last_name ?? '', 0, 1));
        @endphp

        <div class="card mb-4 border-0 shadow-sm rounded-4 overflow-hidden">
            {{-- Student Header Bar --}}
            <div class="card-header bg-body border-bottom py-3 px-4">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="avatar avatar-lg rounded-circle shadow-sm d-flex align-items-center justify-content-center text-white fw-bold"
                             style="background: linear-gradient(135deg, #3b82f6, #1d4ed8); width: 48px; height: 48px; font-size: 1.1rem;">
                            {{ $initials }}
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <h5 class="mb-0 fw-bold text-heading">{{ $student->full_name }}</h5>
                                @if($student->first_name_hi)
                                    <span class="text-muted small">({{ $student->full_name_hi }})</span>
                                @endif
                                <span class="badge bg-label-success rounded-pill px-2 py-1 small">
                                    {{ ucfirst($student->status ?? 'active') }}
                                </span>
                            </div>
                            <div class="d-flex align-items-center gap-2 mt-1 flex-wrap text-muted" style="font-size: 12px;">
                                <span class="badge bg-label-primary rounded-pill">
                                    <i class="icon-base ti tabler-school me-1"></i> {{ $student->class_section }}
                                </span>
                                <span>·</span>
                                <span>Adm: <strong class="text-heading">{{ $student->admission_number }}</strong></span>
                                @if($student->sr_number)
                                    <span>·</span>
                                    <span>SR: <strong class="text-heading">{{ $student->sr_number }}</strong></span>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Quick Action Dropdown / Links --}}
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
                            <i class="icon-base ti tabler-receipt-2 me-1"></i> Fees
                        </a>
                        @endif
                        @if(Helper::hasModule('exams_results'))
                        <a href="{{ route('tenant.parent-portal.results', $student->id) }}"
                           class="btn btn-sm btn-label-info rounded-pill">
                            <i class="icon-base ti tabler-certificate me-1"></i> Results
                        </a>
                        @endif
                        @if(Helper::hasModule('timetable'))
                        <a href="{{ route('tenant.parent-portal.timetable', $student->id) }}"
                           class="btn btn-sm btn-label-warning rounded-pill">
                            <i class="icon-base ti tabler-clock-hour-4 me-1"></i> Timetable
                        </a>
                        @endif
                        @if(Helper::hasModule('library'))
                        <a href="{{ route('tenant.parent-portal.library', $student->id) }}"
                           class="btn btn-sm btn-label-secondary rounded-pill">
                            <i class="icon-base ti tabler-books me-1"></i> Library
                        </a>
                        @endif
                    </div>
                </div>
            </div>

            {{-- 3-Column KPI Grid --}}
            <div class="card-body p-4">
                @if(Helper::hasModule('student_attendance', 'fees', 'exams_results'))
                <div class="row g-3 mb-3">

                    {{-- KPI 1: Monthly Attendance --}}
                    @if(Helper::hasModule('student_attendance'))
                    <div class="col-lg-4 col-md-6">
                        <div class="border rounded-3 p-3 h-100 bg-body d-flex flex-column justify-content-between shadow-none transition-hover">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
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

                                {{-- Progress bar --}}
                                <div class="progress mb-2" style="height: 6px;">
                                    <div class="progress-bar {{ $attPct >= 75 ? 'bg-success' : 'bg-danger' }}"
                                         role="progressbar"
                                         style="width: {{ $attPct }}%;"
                                         aria-valuenow="{{ $attPct }}" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>

                                <p class="text-muted small mb-0">
                                    Attended <strong>{{ $data['attended'] }}</strong> of <strong>{{ $data['total_days'] }}</strong> working days this month
                                </p>
                            </div>

                            <div class="mt-3 pt-2 border-top">
                                <a href="{{ route('tenant.parent-portal.attendance', $student->id) }}"
                                   class="btn btn-sm btn-outline-primary w-100 rounded-pill">
                                    <i class="icon-base ti tabler-calendar me-1"></i> View Calendar & History
                                </a>
                            </div>
                        </div>
                    </div>
                    @endif

                    {{-- KPI 2: Fee Balance & Payment --}}
                    @if(Helper::hasModule('fees'))
                    <div class="col-lg-4 col-md-6">
                        <div class="border rounded-3 p-3 h-100 bg-body d-flex flex-column justify-content-between shadow-none transition-hover">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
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

                                {{-- Progress bar --}}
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

                            <div class="mt-3 pt-2 border-top">
                                <a href="{{ route('tenant.parent-portal.fees', $student->id) }}"
                                   class="btn btn-sm {{ $feeBal > 0 ? 'btn-danger' : 'btn-outline-success' }} w-100 rounded-pill">
                                    <i class="icon-base ti tabler-receipt me-1"></i>
                                    {{ $feeBal > 0 ? 'View Due Demands & Receipts' : 'View Payment Receipts' }}
                                </a>
                            </div>
                        </div>
                    </div>
                    @endif

                    {{-- KPI 3: Latest Academic Result --}}
                    @if(Helper::hasModule('exams_results'))
                    <div class="col-lg-4 col-md-12">
                        <div class="border rounded-3 p-3 h-100 bg-body d-flex flex-column justify-content-between shadow-none transition-hover">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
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
                                    <p class="text-heading fw-semibold small mb-1">
                                        {{ $latestExam->name }}
                                    </p>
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

                            <div class="mt-3 pt-2 border-top">
                                <a href="{{ route('tenant.parent-portal.results', $student->id) }}"
                                   class="btn btn-sm btn-outline-info w-100 rounded-pill">
                                    <i class="icon-base ti tabler-certificate me-1"></i>
                                    {{ $latestExam ? 'View Report Card' : 'Check All Results' }}
                                </a>
                            </div>
                        </div>
                    </div>
                    @endif

                </div>
                @endif

                {{-- Today's Timetable & Library Books Summary Row --}}
                @if(Helper::hasModule('timetable', 'library'))
                @php
                    $todayPeriods = $data['today_periods'] ?? collect();
                    $hasTimetable = $data['has_timetable'] ?? false;
                    $activeBooks = $data['active_books'] ?? collect();
                    $overdueBooksCount = $data['overdue_books_count'] ?? 0;
                @endphp
                <div class="row g-3 mb-3">
                    @if(Helper::hasModule('timetable'))
                    <div class="{{ Helper::hasModule('library') ? 'col-lg-6' : 'col-12' }}">
                        <div class="border rounded-3 p-3 h-100 bg-body d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="text-muted fw-semibold small text-uppercase">
                                        Today's Schedule / आज की कक्षाएं ({{ now()->format('D') }})
                                    </span>
                                    <div class="avatar avatar-sm flex-shrink-0">
                                        <span class="avatar-initial rounded-circle bg-label-warning">
                                            <i class="icon-base ti tabler-clock-hour-4 fs-5"></i>
                                        </span>
                                    </div>
                                </div>

                                @if($todayPeriods->isNotEmpty())
                                    <div class="d-flex flex-wrap gap-1 mb-2">
                                        @foreach($todayPeriods->take(4) as $periodRow)
                                            <span class="badge bg-label-primary rounded-pill fw-normal">
                                                {{ $periodRow['entry']->subject_name }}
                                            </span>
                                        @endforeach
                                        @if($todayPeriods->count() > 4)
                                            <span class="badge bg-label-secondary rounded-pill fw-normal">
                                                +{{ $todayPeriods->count() - 4 }} more
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-muted small mb-0">
                                        <strong>{{ $todayPeriods->count() }}</strong> {{ Str::plural('class', $todayPeriods->count()) }} scheduled today
                                    </p>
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

                            <div class="mt-3 pt-2 border-top">
                                <a href="{{ route('tenant.parent-portal.timetable', $student->id) }}"
                                   class="btn btn-sm btn-outline-warning w-100 rounded-pill">
                                    <i class="icon-base ti tabler-calendar-time me-1"></i> View Weekly Timetable
                                </a>
                            </div>
                        </div>
                    </div>
                    @endif

                    @if(Helper::hasModule('library'))
                    <div class="{{ Helper::hasModule('timetable') ? 'col-lg-6' : 'col-12' }}">
                        <div class="border rounded-3 p-3 h-100 bg-body d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="text-muted fw-semibold small text-uppercase">
                                        Library Books / पुस्तकालय पुस्तकें
                                    </span>
                                    <div class="avatar avatar-sm flex-shrink-0">
                                        <span class="avatar-initial rounded-circle {{ $overdueBooksCount > 0 ? 'bg-label-danger' : 'bg-label-info' }}">
                                            <i class="icon-base ti tabler-books fs-5"></i>
                                        </span>
                                    </div>
                                </div>

                                <div class="d-flex align-items-baseline gap-2 mb-2">
                                    <h4 class="fw-bold mb-0 text-heading">{{ $activeBooks->count() }}</h4>
                                    <span class="text-muted small">{{ Str::plural('book', $activeBooks->count()) }} issued</span>
                                    @if($overdueBooksCount > 0)
                                        <span class="badge bg-label-danger rounded-pill small">
                                            {{ $overdueBooksCount }} Overdue
                                        </span>
                                    @endif
                                </div>

                                @if($activeBooks->isNotEmpty())
                                    <p class="text-muted small mb-0 text-truncate">
                                        Next due: <strong class="text-heading">{{ $activeBooks->first()->book?->title }}</strong>
                                        ({{ $activeBooks->first()->due_date?->format('d M Y') }})
                                    </p>
                                @else
                                    <p class="text-muted small mb-0">
                                        No library books currently checked out.
                                    </p>
                                @endif
                            </div>

                            <div class="mt-3 pt-2 border-top">
                                <a href="{{ route('tenant.parent-portal.library', $student->id) }}"
                                   class="btn btn-sm btn-outline-secondary w-100 rounded-pill">
                                    <i class="icon-base ti tabler-book-2 me-1"></i> View Issued Books & History
                                </a>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
                @endif

                {{-- Secondary Quick Info Ribbon --}}
                <div class="bg-body-tertiary rounded-3 p-3 mt-3 border">
                    <div class="row g-2 text-center text-sm-start" style="font-size: 13px;">
                        <div class="col-6 col-sm-4 col-md-3">
                            <span class="text-muted d-block small">Date of Birth</span>
                            <span class="fw-semibold text-heading">
                                {{ $student->date_of_birth ? $student->date_of_birth->format('d M Y') : '—' }}
                            </span>
                        </div>
                        <div class="col-6 col-sm-4 col-md-3">
                            <span class="text-muted d-block small">Blood Group</span>
                            <span class="fw-semibold text-heading">{{ $student->blood_group ?? '—' }}</span>
                        </div>
                        <div class="col-6 col-sm-4 col-md-3">
                            <span class="text-muted d-block small">Gender</span>
                            <span class="fw-semibold text-heading">{{ ucfirst($student->gender ?? '—') }}</span>
                        </div>
                        <div class="col-6 col-sm-4 col-md-3">
                            <span class="text-muted d-block small">Admission Session</span>
                            <span class="fw-semibold text-heading">{{ $student->admission_year ?? '—' }}</span>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    @empty
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-0">
                <x-empty-state
                    icon="user-off"
                    color="warning"
                    title="No Children Linked"
                    description="Your parent account is currently not associated with any active student record. Please get in touch with the school administrator to link your profile."
                >
                    <x-slot:action>
                        <x-button href="mailto:{{ tenant('email') }}" variant="primary" icon="mail" class="rounded-pill">
                            Contact School Administration
                        </x-button>
                    </x-slot:action>
                </x-empty-state>
            </div>
        </div>
    @endforelse

    {{-- ── 3. RECENT NOTICES & ANNOUNCEMENTS ── --}}
    @if(Helper::hasModule('notices') && $notices->count() > 0)
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-body border-bottom d-flex justify-content-between align-items-center py-3 px-4">
                <h5 class="mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                    <i class="icon-base ti tabler-speakerphone text-warning fs-5"></i>
                    <span>Recent Notices & Circulars / सूचनाएं</span>
                </h5>
                <a href="{{ route('tenant.parent-portal.notices') }}"
                   class="btn btn-sm btn-outline-warning rounded-pill">
                    View All Notices <i class="icon-base ti tabler-arrow-right ms-1"></i>
                </a>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    @foreach($notices as $notice)
                        <div class="col-12 col-md-6">
                            <div class="p-3 rounded-3 border bg-body h-100 d-flex gap-3 align-items-start shadow-none position-relative notice-card"
                                 style="cursor: pointer;"
                                 data-bs-toggle="modal"
                                 data-bs-target="#noticeModal{{ $notice->id }}">
                                <div class="avatar avatar-md flex-shrink-0">
                                    <span class="avatar-initial rounded-circle bg-label-warning">
                                        <i class="icon-base ti tabler-bell fs-5"></i>
                                    </span>
                                </div>
                                <div class="flex-grow-1" style="min-width: 0;">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                        <h6 class="fw-bold mb-0 text-heading text-truncate">
                                            {{ $notice->title }}
                                        </h6>
                                        <span class="badge bg-label-secondary text-nowrap flex-shrink-0" style="font-size: 10px;">
                                            {{ $notice->published_at?->format('d M Y') }}
                                        </span>
                                    </div>
                                    @if($notice->title_hi)
                                        <p class="text-muted small mb-1 text-truncate">{{ $notice->title_hi }}</p>
                                    @endif
                                    <p class="text-muted small mb-2" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; line-height: 1.5;">
                                        {{ $notice->content }}
                                    </p>
                                    <div class="d-flex align-items-center text-warning small fw-semibold">
                                        <span>View Full Notice / पूरा देखें</span>
                                        <i class="icon-base ti tabler-chevron-right ms-1"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Notice Details Modals --}}
        @foreach($notices as $notice)
            <div class="modal fade" id="noticeModal{{ $notice->id }}" tabindex="-1" aria-labelledby="noticeModalLabel{{ $notice->id }}" aria-hidden="true">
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
                                    <h5 class="modal-title fw-bold text-heading mb-0" id="noticeModalLabel{{ $notice->id }}">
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

                            {{-- English Content --}}
                            <div class="p-3 bg-body-tertiary rounded-3 border mb-3">
                                <div class="text-heading" style="line-height: 1.7; font-size: 0.95rem;">
                                    {!! nl2br(e(trim($notice->content))) !!}
                                </div>
                            </div>

                            {{-- Hindi Content --}}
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
                            <a href="{{ route('tenant.parent-portal.notices') }}#notice-{{ $notice->id }}"
                               class="btn btn-outline-warning rounded-pill btn-sm">
                                <i class="icon-base ti tabler-arrow-right me-1"></i> View in All Notices Page
                            </a>
                            <button type="button" class="btn btn-secondary rounded-pill btn-sm" data-bs-dismiss="modal">
                                Close / बंद करें
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    @endif

</div>

<style>
.notice-card {
    transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
}
.notice-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.08) !important;
    border-color: var(--bs-warning) !important;
}
.transition-hover {
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.transition-hover:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.06) !important;
}
</style>
@endsection