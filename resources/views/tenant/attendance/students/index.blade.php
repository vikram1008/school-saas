@extends('layouts.tenant')

@section('title', 'Student Attendance')

@section('page-style')
@include('tenant.attendance.partials.workspace-styles')
<style>
    .stu-quick-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.5rem 0.9rem;
        border-radius: 0.75rem;
        border: 1px solid var(--bs-border-color);
        background: var(--bs-card-bg);
        color: var(--bs-body-color);
        font-size: 0.84rem;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.16s ease;
    }

    .stu-quick-chip:hover {
        border-color: #0ea5e9;
        color: #0284c7;
        background: rgba(14, 165, 233, 0.06);
        transform: translateY(-1px);
    }
</style>
@endsection

@section('content')
@php
    $carbonDate = \Carbon\Carbon::parse($date);
    $prevDate = $carbonDate->copy()->subDay()->toDateString();
    $nextDate = $carbonDate->copy()->addDay()->toDateString();
    $todayDate = today()->toDateString();
    $isToday = $date === $todayDate;
    $isWeekend = $carbonDate->isWeekend();
    $isSunday = $isSunday ?? $carbonDate->isSunday();
    $isHolidayDate = $isHolidayDate ?? false;
    $isLocked = ! empty($lockReason);
    $requiresHolidayConfirm = ($isSunday || $isHolidayDate) && ! $isLocked;

    $statusMeta = [
        'present'  => ['label' => 'Present',  'short' => 'P',  'color' => 'success',   'hex' => '#28c76f', 'icon' => 'tabler-user-check'],
        'absent'   => ['label' => 'Absent',   'short' => 'A',  'color' => 'danger',    'hex' => '#ea5455', 'icon' => 'tabler-user-x'],
        'late'     => ['label' => 'Late',     'short' => 'L',  'color' => 'warning',   'hex' => '#ff9f43', 'icon' => 'tabler-clock-exclamation'],
        'half_day' => ['label' => 'Half Day', 'short' => 'HD', 'color' => 'info',      'hex' => '#00cfe8', 'icon' => 'tabler-clock-hour-4'],
        'leave'    => ['label' => 'Leave',    'short' => 'LV', 'color' => 'secondary', 'hex' => '#82868e', 'icon' => 'tabler-calendar-off'],
    ];

    $baseQuery = array_filter([
        'class_id' => $classId,
        'section_id' => $sectionId,
        'type' => $type,
        'period_id' => $periodId,
    ]);

    $markedCount = $dailySummary['marked'] ?? 0;
    $totalCount = $dailySummary['total'] ?? $students->count();
    $approvedLeaveCount = $approvedLeaves->count();
    $canShowWorkspace = $classId && ($type === 'class_wise' || $selectedPeriod !== null);
@endphp

<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #0284c7 0%, #0ea5e9 55%, #06b6d4 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 240px; height: 240px; border-radius: 50%; background: rgba(255,255,255,.1); top: -60px; right: -50px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.07); bottom: -35px; left: 40px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-calendar-check" style="font-size:.85rem;"></i>
                        Student Attendance
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">Student Attendance / छात्र उपस्थिति</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.88);">Mark and review daily class-wise or period-wise attendance for students.</p>
                </div>
                <div class="d-flex gap-2 flex-wrap flex-shrink-0">
                    @if(auth('tenant')->user()?->isSchoolAdmin())
                    <a href="{{ route('tenant.attendance.students.unlock-requests.index') }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.32); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-shield-lock me-1"></i> Unlock Requests
                        @if(($pendingUnlockRequestsCount ?? 0) > 0)
                            <span class="badge bg-warning text-dark ms-1">{{ $pendingUnlockRequestsCount }}</span>
                        @endif
                    </a>
                    @if(! $isFutureDate)
                    <button type="button"
                            class="btn fw-semibold px-3"
                            style="background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.32); color: #fff; border-radius: .75rem;"
                            data-bs-toggle="modal"
                            data-bs-target="#adminUnlockDateModal">
                        <i class="ti tabler-lock-open me-1"></i> Unlock Date
                    </button>
                    @endif
                    @endif
                    @if(auth('tenant')->user()?->hasPermission('can_view_attendance_reports'))
                    <a href="{{ route('tenant.attendance.reports.daily', ['date' => $date]) }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.16); border: 1px solid rgba(255,255,255,.3); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-report-analytics me-1"></i> Daily Summary
                    </a>
                    <a href="{{ route('tenant.attendance.reports.students.monthly', array_filter(['class_id' => $classId, 'section_id' => $sectionId])) }}"
                       class="btn fw-semibold px-4"
                       style="background: rgba(255,255,255,.24); border: 1px solid rgba(255,255,255,.38); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-chart-bar me-1"></i> Monthly Report
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
            <i class="icon-base ti tabler-circle-check me-1"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <i class="icon-base ti tabler-alert-circle me-1"></i>
            {{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(! empty($lockReason))
        <div class="alert alert-warning d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between gap-2 mb-4" role="alert">
            <div class="d-flex align-items-center gap-2">
                <i class="icon-base ti tabler-lock fs-5"></i>
                <div><strong>Attendance Locked:</strong> {{ $lockReason }}</div>
            </div>
            @if(! $isFutureDate && $canShowWorkspace)
                <button type="button" class="btn btn-sm btn-warning fw-semibold flex-shrink-0" data-bs-toggle="modal" data-bs-target="#requestUnlockModal">
                    <i class="ti tabler-lock-open me-1"></i> Request Unlock
                </button>
            @endif
        </div>
    @elseif(! empty($isUnlockedViaOverride))
        <div class="alert alert-info d-flex align-items-center gap-2 mb-4" role="alert">
            <i class="icon-base ti tabler-lock-open fs-5"></i>
            <div><strong>Temporary Unlock Active:</strong> You have been granted temporary access to log or update attendance for this locked date.</div>
        </div>
    @endif

    @if($isSunday || $isHolidayDate)
        <div class="alert alert-warning border border-warning d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between gap-2 mb-4" role="alert" id="stuSundayHolidayBanner">
            <div class="d-flex align-items-start gap-2">
                <i class="icon-base ti tabler-calendar-off fs-5 mt-1 text-warning"></i>
                <div>
                    <strong>{{ $isSunday ? 'Sunday / Weekly Holiday Alert:' : 'Holiday Notice:' }}</strong>
                    @if($isSunday)
                        {{ $carbonDate->format('d M Y') }} is a <strong>Sunday</strong>. Schools are normally closed on Sundays — please verify the date to avoid accidental attendance submission.
                    @else
                        {{ $carbonDate->format('d M Y') }} is marked as a <strong>Holiday</strong> in staff attendance. Please verify before submitting student attendance.
                    @endif
                </div>
            </div>
        </div>
    @endif

    @if(! auth('tenant')->user()?->isSchoolAdmin() && isset($myUnlockRequests) && $myUnlockRequests->isNotEmpty())
        <div class="card mb-4 border-0 shadow-sm">
            <div class="card-header py-2 d-flex align-items-center justify-content-between">
                <span class="fw-semibold small"><i class="ti tabler-history me-1"></i> Your Unlock Requests for {{ $carbonDate->format('d M Y') }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Class / Section</th>
                            <th>Type</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($myUnlockRequests as $req)
                        <tr>
                            <td class="small fw-semibold">
                                {{ $req->schoolClass?->name ?? 'Class' }}
                                @if($req->section) - {{ $req->section->name }} @endif
                            </td>
                            <td class="small text-muted">
                                {{ $req->attendance_type === 'subject_wise' ? 'Subject-wise' : 'Class-wise' }}
                                @if($req->period) ({{ $req->period->subject_name ?? 'P'.$req->period->period_number }}) @endif
                            </td>
                            <td class="small">{{ $req->reason }}</td>
                            <td>
                                @if($req->status === 'approved')
                                    @if($req->isActiveApproved())
                                        <span class="badge bg-label-success">Approved</span>
                                    @else
                                        <span class="badge bg-label-secondary">Expired</span>
                                    @endif
                                @elseif($req->status === 'rejected')
                                    <span class="badge bg-label-danger">Rejected</span>
                                @else
                                    <span class="badge bg-label-warning">Pending</span>
                                @endif
                            </td>
                            <td class="small text-muted">
                                @if($req->status === 'approved' && $req->expires_at)
                                    Expires {{ $req->expires_at->diffForHumans() }}
                                @elseif($req->admin_remarks)
                                    {{ $req->admin_remarks }}
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if(auth('tenant')->user()?->isSchoolAdmin() && (($pendingUnlockRequestsCount ?? 0) > 0 || ($activeDateUnlocksCount ?? 0) > 0))
        <div class="alert alert-primary d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between gap-2 mb-4" role="alert">
            <div class="d-flex align-items-center gap-2">
                <i class="ti tabler-shield-lock fs-5"></i>
                <div>
                    <strong>Attendance Unlock Governance:</strong>
                    @if(($pendingUnlockRequestsCount ?? 0) > 0)
                        <span class="badge bg-label-warning ms-1">{{ $pendingUnlockRequestsCount }} Pending Request{{ $pendingUnlockRequestsCount === 1 ? '' : 's' }}</span>
                    @endif
                    @if(($activeDateUnlocksCount ?? 0) > 0)
                        <span class="badge bg-label-info ms-1">{{ $activeDateUnlocksCount }} Active Date Unlock{{ $activeDateUnlocksCount === 1 ? '' : 's' }}</span>
                    @endif
                </div>
            </div>
            <a href="{{ route('tenant.attendance.students.unlock-requests.index') }}" class="btn btn-sm btn-primary fw-semibold flex-shrink-0">
                Manage Unlock Requests <i class="ti tabler-arrow-right ms-1"></i>
            </a>
        </div>
    @endif

    @if(! empty($hasSubjectClasses))
        <div class="alert alert-info d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between gap-2 mb-4" role="alert">
            <div>
                <i class="icon-base ti tabler-info-circle me-1"></i>
                You are not assigned as Class Teacher for any class. Switch to <strong>Subject-wise</strong> mode to mark attendance for your assigned subjects/periods.
            </div>
            <a href="{{ route('tenant.attendance.students.index', ['date' => $date, 'type' => 'subject_wise']) }}" class="btn btn-sm btn-primary rounded-pill flex-shrink-0">
                Switch to Subject-wise
            </a>
        </div>
    @endif

    {{-- Filter & Date Stepper Card --}}
    <div class="card mb-4" style="border-radius: 1rem;">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('tenant.attendance.students.index') }}" id="filterForm">
                <div class="row g-3 align-items-end">
                    <div class="col-xl-4 col-lg-5 col-md-7">
                        <label class="form-label fw-semibold small mb-1 d-flex align-items-center gap-2">
                            <span>Date / दिनांक</span>
                            @if($isToday)
                                <span class="badge bg-label-success" style="font-size: 10px;">Today</span>
                            @elseif($carbonDate->isFuture())
                                <span class="badge bg-label-warning" style="font-size: 10px;">Future Date</span>
                            @endif
                            @if($isSunday)
                                <span class="badge bg-label-danger" style="font-size: 10px;">Sunday · Weekly Off</span>
                            @elseif($isHolidayDate)
                                <span class="badge bg-label-warning" style="font-size: 10px;">Holiday</span>
                            @elseif($isWeekend)
                                <span class="badge bg-label-info" style="font-size: 10px;">{{ $carbonDate->format('l') }}</span>
                            @endif
                        </label>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <div class="att-date-stepper">
                                <a href="{{ route('tenant.attendance.students.index', array_merge(['date' => $prevDate], $baseQuery)) }}"
                                   class="att-step-btn" title="Previous day ({{ \Carbon\Carbon::parse($prevDate)->format('d M') }})">
                                    <i class="ti tabler-chevron-left"></i>
                                </a>
                                <div class="att-date-input-wrap">
                                    <i class="ti tabler-calendar att-date-icon"></i>
                                    <input type="text"
                                           name="date"
                                           id="stuAttDate"
                                           class="form-control flatpickr-input"
                                           placeholder="Select date"
                                           value="{{ $date }}"
                                           autocomplete="off" readonly>
                                </div>
                                <a href="{{ route('tenant.attendance.students.index', array_merge(['date' => $nextDate], $baseQuery)) }}"
                                   class="att-step-btn" title="Next day ({{ \Carbon\Carbon::parse($nextDate)->format('d M') }})">
                                    <i class="ti tabler-chevron-right"></i>
                                </a>
                            </div>
                            @unless($isToday)
                                <a href="{{ route('tenant.attendance.students.index', array_merge(['date' => $todayDate], $baseQuery)) }}"
                                   class="btn btn-sm btn-label-primary rounded-pill px-3">
                                    Jump to Today
                                </a>
                            @endunless
                        </div>
                    </div>

                    <div class="col-xl-2 col-lg-3 col-md-5 col-sm-6">
                        <label class="form-label fw-semibold small mb-1">Class / कक्षा</label>
                        <select name="class_id" id="stuClassSelect" class="form-select"
                                onchange="handleClassChange()">
                            <option value="">Select Class</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}"
                                    {{ $classId == $class->id ? 'selected' : '' }}>
                                    {{ $class->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if($sections->count() > 0)
                        <div class="col-xl-2 col-lg-2 col-md-4 col-sm-6">
                            <label class="form-label fw-semibold small mb-1">Section</label>
                            <select name="section_id" id="stuSectionSelect" class="form-select"
                                    onchange="handleSectionChange()">
                                <option value="">All Sections</option>
                                @foreach($sections as $section)
                                    <option value="{{ $section->id }}"
                                        {{ $sectionId == $section->id ? 'selected' : '' }}>
                                        {{ $section->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="col-xl-2 col-lg-2 col-md-4 col-sm-6">
                        <label class="form-label fw-semibold small mb-1">Type</label>
                        <select name="type" id="stuTypeSelect" class="form-select"
                                onchange="handleTypeChange()">
                            <option value="class_wise" {{ $type === 'class_wise' ? 'selected' : '' }}>
                                Class-wise
                            </option>
                            <option value="subject_wise" {{ $type === 'subject_wise' ? 'selected' : '' }}>
                                Subject-wise
                            </option>
                        </select>
                    </div>

                    @if($type === 'subject_wise' && $periods->count() > 0)
                        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6">
                            <label class="form-label fw-semibold small mb-1">Period / Subject</label>
                            <select name="period_id" id="stuPeriodSelect" class="form-select"
                                    onchange="document.getElementById('filterForm').submit()">
                                <option value="">Select Period</option>
                                @foreach($periods as $period)
                                    <option value="{{ $period->id }}"
                                        data-period-section-id="{{ $period->section_id ?? '' }}"
                                        data-allowed-sections="{{ $periodAllowedSections[$period->id] ?? '' }}"
                                        {{ $periodId == $period->id ? 'selected' : '' }}>
                                        P{{ $period->period_number }} — {{ $period->subject_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>
            </form>
        </div>
    </div>

    @if($canShowWorkspace && $students->count() > 0)

        {{-- Live Interactive Summary Strip --}}
        <div class="row row-cols-2 row-cols-sm-3 row-cols-lg-6 g-3 mb-4" id="stuSummaryStrip">
            @foreach($statusMeta as $statusKey => $meta)
                <div class="col">
                    <div class="att-stat-pill d-flex align-items-center gap-2"
                         style="--att-accent: {{ $meta['hex'] }};"
                         data-status-filter="{{ $statusKey }}"
                         role="button"
                         tabindex="0"
                         title="Click to filter by {{ $meta['label'] }}">
                        <span class="att-stat-icon bg-label-{{ $meta['color'] }}">
                            <i class="ti {{ $meta['icon'] }} text-{{ $meta['color'] }}"></i>
                        </span>
                        <div class="min-w-0">
                            <h5 class="fw-bold mb-0 text-{{ $meta['color'] }}" data-live-count="{{ $statusKey }}">
                                {{ $dailySummary[$statusKey] ?? 0 }}
                            </h5>
                            <p class="text-muted mb-0 text-truncate" style="font-size: 0.74rem; font-weight: 600;">
                                {{ $meta['label'] }}
                            </p>
                        </div>
                    </div>
                </div>
            @endforeach

            <div class="col">
                <div class="att-stat-pill d-flex align-items-center gap-2">
                    <span class="att-stat-icon bg-label-primary">
                        <i class="ti tabler-users text-primary"></i>
                    </span>
                    <div class="min-w-0">
                        <h5 class="fw-bold mb-0 text-heading">{{ $totalCount }}</h5>
                        <p class="text-muted mb-0 text-truncate" style="font-size: 0.74rem; font-weight: 600;">
                            Total Students
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Attendance Form --}}
        <form action="{{ route('tenant.attendance.students.store') }}" method="POST" id="studentAttendanceForm" data-no-loading="true">
            @csrf
            <input type="hidden" name="date" value="{{ $date }}">
            <input type="hidden" name="class_id" value="{{ $classId }}">
            <input type="hidden" name="section_id" value="{{ $sectionId }}">
            <input type="hidden" name="academic_year_id" value="{{ $activeYear?->id }}">
            <input type="hidden" name="attendance_type" value="{{ $type }}">
            @if($periodId)
                <input type="hidden" name="period_id" value="{{ $periodId }}">
            @endif

            <div class="card att-mark-card {{ $isLocked ? 'att-form-locked' : '' }}" data-locked="{{ $isLocked ? '1' : '0' }}">

                {{-- Workspace Header --}}
                <div class="att-mark-header">
                    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
                        <div>
                            <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                <h5 class="mb-0 fw-bold d-flex align-items-center gap-2">
                                    <span class="avatar-initial rounded bg-label-info d-inline-flex align-items-center justify-content-center"
                                          style="width: 30px; height: 30px; font-size: 1rem;">
                                        <i class="ti tabler-clipboard-check text-info"></i>
                                    </span>
                                    Mark Attendance
                                </h5>

                                @if($selectedClass)
                                    <span class="badge bg-label-primary rounded-pill">
                                        {{ $selectedClass->name }}{{ $selectedSection ? ' · ' . $selectedSection->name : '' }}
                                    </span>
                                @endif

                                @if($selectedPeriod)
                                    <span class="badge bg-label-info rounded-pill">
                                        Period {{ $selectedPeriod->period_number }} — {{ $selectedPeriod->subject_name }}
                                    </span>
                                @endif

                                <span class="badge bg-label-dark rounded-pill">
                                    {{ $carbonDate->format('d M Y · l') }}
                                </span>

                                @if($isLocked)
                                    <span class="badge bg-label-danger rounded-pill">
                                        <i class="ti tabler-lock me-1" style="font-size: 0.75rem;"></i>Locked (Read-Only)
                                    </span>
                                @elseif($markedCount === 0)
                                    <span class="badge bg-label-warning rounded-pill">
                                        <i class="ti tabler-alert-circle me-1" style="font-size: 0.75rem;"></i>Not Marked Yet
                                    </span>
                                @elseif($markedCount < $totalCount)
                                    <span class="badge bg-label-info rounded-pill">
                                        <i class="ti tabler-clock-pause me-1" style="font-size: 0.75rem;"></i>Partially Marked ({{ $markedCount }}/{{ $totalCount }})
                                    </span>
                                @else
                                    <span class="badge bg-label-success rounded-pill">
                                        <i class="ti tabler-circle-check me-1" style="font-size: 0.75rem;"></i>Submitted ({{ $markedCount }}/{{ $totalCount }})
                                    </span>
                                @endif
                            </div>

                            <p class="text-muted small mb-0">
                                @if($isLocked)
                                    This attendance record is locked and read-only. Editing controls are disabled.
                                @elseif($lastSavedRecord)
                                    Last saved {{ $lastSavedRecord->updated_at->diffForHumans() }}
                                    @if($lastSavedRecord->markedBy)
                                        by <strong>{{ $lastSavedRecord->markedBy->name }}</strong>
                                    @endif
                                    · Tap status pills below to update.
                                @else
                                    No attendance saved for this date yet. Unmarked students default to Present (approved leaves default to Leave) until saved.
                                @endif
                            </p>
                        </div>

                        {{-- Live Attendance Rate & Visible Count --}}
                        <div class="d-flex align-items-center gap-3 flex-wrap">
                            <div class="d-flex align-items-center gap-2 px-3 py-2 rounded-3 border" style="background: rgba(67, 89, 113, 0.025);">
                                <div class="text-end">
                                    <div class="fw-bold lh-1" style="font-size: 1.05rem;" id="stuAttendanceRateText">0%</div>
                                    <div class="text-muted" style="font-size: 0.7rem;">Attendance Rate</div>
                                </div>
                                <div class="vr" style="height: 24px;"></div>
                                <div>
                                    <div class="fw-bold lh-1" style="font-size: 1.05rem;">
                                        <span id="stuVisibleCount">{{ $totalCount }}</span>
                                        <span class="text-muted fw-normal" style="font-size: 0.8rem;">/ {{ $totalCount }}</span>
                                    </div>
                                    <div class="text-muted" style="font-size: 0.7rem;">Students Shown</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Live Distribution Bar --}}
                <div class="att-distribution-bar" id="stuDistributionBar" title="Live status distribution">
                    @foreach($statusMeta as $statusKey => $meta)
                        <div class="att-dist-seg"
                             data-dist-seg="{{ $statusKey }}"
                             style="background-color: {{ $meta['hex'] }}; width: 0%;"></div>
                    @endforeach
                </div>

                @if($isLocked)
                    <div class="att-locked-strip" id="stuLockedNoticeStrip">
                        <div class="d-flex align-items-center gap-2">
                            <i class="ti tabler-lock"></i>
                            <span>Locked Attendance Record — Modifications are disabled for this date.</span>
                        </div>
                        @if(! $isFutureDate)
                            <button type="button" class="btn btn-xs btn-warning fw-semibold" data-bs-toggle="modal" data-bs-target="#requestUnlockModal">
                                <i class="ti tabler-lock-open me-1"></i> Request Unlock
                            </button>
                        @endif
                    </div>
                @endif

                {{-- Smart Action Toolbar --}}
                <div class="att-toolbar">
                    <div class="d-flex flex-column flex-xl-row justify-content-between align-items-stretch align-items-xl-center gap-3">
                        {{-- Left: Search + Quick Filters --}}
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <div class="att-search-wrap">
                                <i class="ti tabler-search att-search-icon"></i>
                                <input type="text"
                                       id="stuSearchInput"
                                       class="form-control form-control-sm"
                                       placeholder="Search name, admission no... (/)"
                                       autocomplete="off">
                                <button type="button" id="stuSearchClear" class="att-search-clear" title="Clear search">
                                    <i class="ti tabler-x" style="font-size: 0.85rem;"></i>
                                </button>
                            </div>

                            @if(!$sectionId && $sections->count() > 1)
                                <select id="stuQuickSectionFilter" class="form-select form-select-sm" style="width: auto; border-radius: 0.6rem;">
                                    <option value="">All Sections ({{ $sections->count() }})</option>
                                    @foreach($sections as $section)
                                        <option value="{{ $section->id }}">Section {{ $section->name }}</option>
                                    @endforeach
                                </select>
                            @endif

                            <button type="button" class="att-filter-chip active" data-quick-filter="all">
                                All <span class="opacity-75">({{ $totalCount }})</span>
                            </button>

                            @if($markedCount < $totalCount)
                                <button type="button" class="att-filter-chip" data-quick-filter="unmarked">
                                    <i class="ti tabler-sparkles" style="font-size: 0.8rem;"></i>
                                    New / Unmarked ({{ $totalCount - $markedCount }})
                                </button>
                            @endif

                            @if($approvedLeaveCount > 0)
                                <button type="button" class="att-filter-chip" data-quick-filter="approved_leave">
                                    <i class="ti tabler-calendar-off" style="font-size: 0.8rem;"></i>
                                    Approved Leave ({{ $approvedLeaveCount }})
                                </button>
                            @endif

                            <span id="stuActiveStatusFilterBadge" class="badge bg-label-primary rounded-pill d-none align-items-center gap-1 px-2 py-1" style="cursor: pointer;">
                                <span id="stuActiveStatusFilterLabel"></span>
                                <i class="ti tabler-x" style="font-size: 0.75rem;"></i>
                            </span>
                        </div>

                        {{-- Right: Quick Bulk Actions --}}
                        <div class="d-flex align-items-center flex-wrap gap-2 att-bulk-controls">
                            <span id="stuBulkScopeHint" class="badge bg-label-secondary d-none" style="font-size: 0.72rem;">
                                Applies to visible
                            </span>

                            <div class="btn-group btn-group-sm" role="group" aria-label="Quick bulk mark">
                                <button type="button" class="btn btn-outline-success fw-semibold" onclick="markAllStudents('present')" {{ $isLocked ? 'disabled' : '' }}>
                                    <i class="ti tabler-user-check me-1"></i>All Present
                                </button>
                                <button type="button" class="btn btn-outline-danger fw-semibold" onclick="markAllStudents('absent')" {{ $isLocked ? 'disabled' : '' }}>
                                    <i class="ti tabler-user-x me-1"></i>All Absent
                                </button>
                                <button type="button" class="btn btn-outline-secondary dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false" {{ $isLocked ? 'disabled' : '' }}>
                                    <span class="visually-hidden">More bulk options</span>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                    <li class="dropdown-header small text-uppercase">Mark All Shown As</li>
                                    <li>
                                        <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick="markAllStudents('late')">
                                            <i class="ti tabler-clock-exclamation text-warning"></i> Late
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick="markAllStudents('half_day')">
                                            <i class="ti tabler-clock-hour-4 text-info"></i> Half Day
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick="markAllStudents('leave')">
                                            <i class="ti tabler-calendar-off text-secondary"></i> Leave
                                        </button>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Attendance Table --}}
                <div class="table-responsive">
                    <table class="table att-table">
                        <thead>
                            <tr>
                                <th style="width: 48px;">#</th>
                                <th style="min-width: 260px;">Student / छात्र</th>
                                <th style="min-width: 360px;">Attendance Status</th>
                                <th style="min-width: 220px;">Remarks</th>
                            </tr>
                        </thead>
                        <tbody id="stuAttendanceTableBody">
                            @foreach($students as $i => $student)
                                @php
                                    $existing = $existingAttendance->get($student->id);
                                    $approvedLeave = $approvedLeaves->get($student->id);
                                    $isSaved = $existing !== null;
                                    $defaultStatus = $existing?->status ?? ($approvedLeave ? 'leave' : 'present');
                                    $defaultRemarks = $existing?->remarks ?? ($approvedLeave
                                        ? __('leave.notification.approved_leave_reason', ['type' => $approvedLeave->leaveType?->localized('name', __('leave.notification.leave')) ?? __('leave.notification.leave')])
                                        : '');
                                    $initials = strtoupper(substr($student->first_name, 0, 1) . ($student->last_name ? substr($student->last_name, 0, 1) : ''));
                                    $searchHaystack = strtolower(implode(' ', array_filter([
                                        $student->full_name,
                                        $student->first_name_hi ? $student->full_name_hi : null,
                                        $student->admission_number,
                                        $student->sr_number,
                                        $student->section?->name,
                                    ])));
                                @endphp
                                <tr class="attendance-row att-row"
                                    data-student="{{ $student->id }}"
                                    data-current-status="{{ $defaultStatus }}"
                                    data-initial-status="{{ $defaultStatus }}"
                                    data-initial-remarks="{{ $defaultRemarks }}"
                                    data-is-saved="{{ $isSaved ? '1' : '0' }}"
                                    data-has-approved-leave="{{ $approvedLeave ? '1' : '0' }}"
                                    data-section-id="{{ $student->section_id ?? '' }}"
                                    data-search="{{ $searchHaystack }}">
                                    <td class="text-muted small fw-semibold att-row-index">{{ $i + 1 }}</td>

                                    {{-- Student Info with Photo Avatar + Initials Fallback --}}
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="att-avatar-wrap">
                                                @if($student->photo)
                                                    <img src="{{ Storage::url($student->photo) }}"
                                                         alt="{{ $student->full_name }}"
                                                         loading="lazy"
                                                         onerror="this.classList.add('d-none'); this.nextElementSibling?.classList.remove('d-none');">
                                                    <span class="att-avatar-fallback bg-label-info d-none">
                                                        {{ $initials ?: '?' }}
                                                    </span>
                                                @else
                                                    <span class="att-avatar-fallback bg-label-info">
                                                        {{ $initials ?: '?' }}
                                                    </span>
                                                @endif
                                                <span class="att-avatar-dot" title="Current status indicator"></span>
                                            </div>

                                            <div class="min-w-0">
                                                <div class="d-flex align-items-center flex-wrap gap-1">
                                                    <span class="fw-semibold text-body small">{{ $student->full_name }}</span>
                                                    @if($isSaved)
                                                        <span class="badge bg-label-success" data-saved-badge style="font-size: 9px; padding: 0.18em 0.45em;">Saved</span>
                                                    @else
                                                        <span class="badge bg-label-secondary" data-saved-badge style="font-size: 9px; padding: 0.18em 0.45em;">New</span>
                                                    @endif
                                                </div>

                                                @if($student->first_name_hi)
                                                    <div class="text-muted" style="font-size: 11px;">{{ $student->full_name_hi }}</div>
                                                @endif

                                                <div class="d-flex align-items-center flex-wrap gap-1 mt-1">
                                                    @if($student->admission_number)
                                                        <span class="badge bg-label-dark" style="font-size: 10px; font-weight: 600;">
                                                            {{ $student->admission_number }}
                                                        </span>
                                                    @endif
                                                    @if($student->sr_number && $student->sr_number !== $student->admission_number)
                                                        <span class="text-muted" style="font-size: 10px;">
                                                            SR: {{ $student->sr_number }}
                                                        </span>
                                                    @endif
                                                    @if(!$sectionId && $student->section)
                                                        <span class="badge bg-label-info" style="font-size: 10px;">
                                                            Sec {{ $student->section->name }}
                                                        </span>
                                                    @endif
                                                </div>

                                                @if($approvedLeave)
                                                    <div class="mt-1">
                                                        <span class="badge bg-label-warning"
                                                              style="font-size: 10px;"
                                                              title="{{ $approvedLeave->from_date->format('d M') }}–{{ $approvedLeave->to_date->format('d M') }}: {{ $approvedLeave->reason }}">
                                                            <i class="ti tabler-calendar-off me-1" style="font-size: 10px;"></i>
                                                            {{ __('leave.notification.on_approved_leave', ['type' => $approvedLeave->leaveType?->localized('name', __('leave.notification.leave')) ?? __('leave.notification.leave')]) }}
                                                        </span>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>

                                    {{-- Segmented Status Selector --}}
                                    <td>
                                        <div class="att-status-group" role="radiogroup" aria-label="Attendance status for {{ $student->full_name }}">
                                            @foreach($statusMeta as $val => $meta)
                                                @php $radioId = "stu_{$student->id}_{$val}"; @endphp
                                                <div>
                                                    <input class="status-radio att-radio visually-hidden"
                                                           type="radio"
                                                           id="{{ $radioId }}"
                                                           name="attendance[{{ $student->id }}][status]"
                                                           value="{{ $val }}"
                                                           data-student="{{ $student->id }}"
                                                           data-status="{{ $val }}"
                                                           {{ $defaultStatus === $val ? 'checked' : '' }}
                                                           {{ $isLocked ? 'disabled' : '' }}
                                                           onchange="handleStudentStatusChange({{ $student->id }}, '{{ $val }}')">
                                                    <label class="att-status-pill"
                                                           for="{{ $radioId }}"
                                                           data-status="{{ $val }}"
                                                           title="{{ \App\Models\StudentAttendance::statusLabels()[$val] ?? $meta['label'] }}">
                                                        <i class="ti {{ $meta['icon'] }}" style="font-size: 0.85rem;"></i>
                                                        <span class="att-pill-label">{{ $meta['label'] }}</span>
                                                        <span class="att-pill-short d-none">{{ $meta['short'] }}</span>
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>
                                    </td>

                                    {{-- Remarks with Quick Presets --}}
                                    <td>
                                        <div class="input-group input-group-sm att-remark-group">
                                            <input type="text"
                                                   name="attendance[{{ $student->id }}][remarks]"
                                                   class="form-control stu-remark-input"
                                                   value="{{ $defaultRemarks }}"
                                                   placeholder="{{ $isLocked ? 'Locked' : 'Optional note...' }}"
                                                   data-student="{{ $student->id }}"
                                                   maxlength="255"
                                                   {{ $isLocked ? 'disabled' : '' }}>
                                            <button type="button"
                                                    class="btn btn-outline-secondary dropdown-toggle dropdown-toggle-split"
                                                    data-bs-toggle="dropdown"
                                                    title="Quick remark presets"
                                                    aria-expanded="false"
                                                    {{ $isLocked ? 'disabled' : '' }}>
                                                <i class="ti tabler-note" style="font-size: 0.8rem;"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                                <li class="dropdown-header small">Quick Note</li>
                                                @foreach(['Medical / Sick', 'Family function', 'Transport delay', 'Prior leave approved', 'Left early'] as $presetRemark)
                                                    <li>
                                                        <button type="button" class="dropdown-item small"
                                                                onclick="setStudentRemark({{ $student->id }}, @js($presetRemark))">
                                                            {{ $presetRemark }}
                                                        </button>
                                                    </li>
                                                @endforeach
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <button type="button" class="dropdown-item small text-danger"
                                                            onclick="setStudentRemark({{ $student->id }}, '')">
                                                        Clear note
                                                    </button>
                                                </li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Empty Search / Filter State --}}
                <div id="stuEmptyFilterState" class="d-none">
                    <x-empty-state
                        icon="search-off"
                        color="secondary"
                        compact
                        title="No matching students"
                        description="Try adjusting your search query or clearing active filters."
                    >
                        <x-slot:action>
                            <x-button variant="outline-primary" size="sm" icon="refresh" onclick="clearAllStudentFilters()">
                                Reset Filters
                            </x-button>
                        </x-slot:action>
                    </x-empty-state>
                </div>

                {{-- Sticky Footer Action Bar --}}
                <div class="att-save-bar">
                    @if($requiresHolidayConfirm)
                        <div class="mb-2 px-3 py-2 rounded-3 border border-warning bg-label-warning bg-opacity-25">
                            <div class="form-check mb-0">
                                <input class="form-check-input"
                                       type="checkbox"
                                       name="confirm_holiday_attendance"
                                       value="1"
                                       id="stuConfirmHolidayCheckbox"
                                       {{ old('confirm_holiday_attendance') ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold text-body" for="stuConfirmHolidayCheckbox">
                                    I confirm {{ $carbonDate->format('d M Y') }} ({{ $isSunday ? 'Sunday' : 'Holiday' }}) is a special working session and want to submit attendance.
                                </label>
                            </div>
                        </div>
                    @endif
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <span id="stuDirtyBadge" class="att-dirty-pill {{ $isLocked ? 'is-locked' : ($markedCount === 0 ? 'is-dirty' : 'is-clean') }}">
                                @if($isLocked)
                                    <i class="ti tabler-lock" style="font-size: 0.85rem;"></i>
                                @else
                                    <span class="app-badge-dot" style="background: currentColor;"></span>
                                @endif
                                <span id="stuDirtyText">
                                    @if($isLocked)
                                        Record Locked · Read-Only
                                    @else
                                        {{ $markedCount === 0 ? 'Not yet saved for this date' : 'All changes saved' }}
                                    @endif
                                </span>
                            </span>
                            <span class="text-muted small" id="stuFooterSummaryText"></span>
                        </div>

                        <div class="d-flex align-items-center gap-2 ms-md-auto">
                            <button type="button" id="stuResetChangesBtn" class="btn btn-outline-secondary d-none" onclick="resetStudentUnsavedChanges()" {{ $isLocked ? 'disabled' : '' }}>
                                <i class="ti tabler-refresh me-1"></i>Discard Changes
                            </button>
                            <button type="submit" id="stuSaveSubmitBtn" class="btn btn-primary px-4 fw-semibold" {{ $isLocked ? 'disabled' : '' }}>
                                <i class="icon-base ti {{ $isLocked ? 'tabler-lock' : 'tabler-device-floppy' }} me-1"></i>
                                <span id="stuSaveBtnLabel">{{ $isLocked ? 'Attendance Locked' : 'Save Attendance' }}</span>
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </form>

    @elseif($classId && $type === 'subject_wise' && !$selectedPeriod)
        @if($periods->count() > 0)
            <div class="card" style="border-radius: 1rem;">
                <div class="card-body py-4 px-4">
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 mb-3">
                        <div>
                            <h5 class="fw-bold mb-1">
                                <i class="ti tabler-clock-book text-info me-1"></i>
                                Select Period / Subject
                            </h5>
                            <p class="text-muted small mb-0">
                                Choose a period for {{ $selectedClass?->name ?? 'this class' }} to load its attendance sheet.
                            </p>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($periods as $period)
                            <a href="{{ route('tenant.attendance.students.index', array_filter([
                                'date' => $date,
                                'class_id' => $classId,
                                'section_id' => $sectionId,
                                'type' => 'subject_wise',
                                'period_id' => $period->id,
                            ])) }}" class="stu-quick-chip">
                                <span class="badge bg-label-info rounded-pill">P{{ $period->period_number }}</span>
                                <span>{{ $period->subject_name }}</span>
                                @if($period->start_time && $period->end_time)
                                    <span class="text-muted small fw-normal">
                                        ({{ substr($period->start_time, 0, 5) }}–{{ substr($period->end_time, 0, 5) }})
                                    </span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        @else
            <div class="card" style="border-radius: 1rem;">
                <div class="card-body p-0">
                    <x-empty-state
                        icon="clock-off"
                        color="warning"
                        title="No Active Periods Configured"
                        description="No active subject periods were found for this class/section. Switch to Class-wise attendance or set up periods first."
                    >
                        <x-slot:action>
                            <a href="{{ route('tenant.attendance.students.index', array_filter([
                                'date' => $date,
                                'class_id' => $classId,
                                'section_id' => $sectionId,
                                'type' => 'class_wise',
                            ])) }}" class="btn btn-sm btn-primary">
                                <i class="ti tabler-users me-1"></i> Switch to Class-wise
                            </a>
                        </x-slot:action>
                    </x-empty-state>
                </div>
            </div>
        @endif

    @elseif($canShowWorkspace && $students->count() === 0)
        <div class="card" style="border-radius: 1rem;">
            <div class="card-body p-0">
                <x-empty-state
                    icon="user-off"
                    color="secondary"
                    title="No active students in this class."
                    description="Try selecting a different section or check student enrollments for the active academic year."
                />
            </div>
        </div>

    @else
        <div class="card" style="border-radius: 1rem;">
            <div class="card-body py-5 px-4 text-center">
                <span class="avatar-initial rounded-circle bg-label-info d-inline-flex align-items-center justify-content-center mb-3"
                      style="width: 56px; height: 56px; font-size: 1.5rem;">
                    <i class="ti tabler-user-check"></i>
                </span>
                <h5 class="fw-bold mb-1">Select Date & Class</h5>
                <p class="text-muted small mb-4">Pick a class below or use the filters above to open the attendance sheet.</p>

                @if($classes->count() > 0)
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        @foreach($classes as $class)
                            <a href="{{ route('tenant.attendance.students.index', ['date' => $date, 'class_id' => $class->id, 'type' => $type]) }}"
                               class="stu-quick-chip">
                                <i class="ti tabler-school text-info"></i>
                                <span>{{ $class->name }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif

</div>

    {{-- Request Unlock Modal (Staff) --}}
    @if(! empty($lockReason) && ! $isFutureDate && $canShowWorkspace)
    <div class="modal fade" id="requestUnlockModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('tenant.attendance.students.unlock-requests.store') }}" class="modal-content">
                @csrf
                <input type="hidden" name="date" value="{{ $date }}">
                <input type="hidden" name="class_id" value="{{ $classId }}">
                <input type="hidden" name="section_id" value="{{ $sectionId }}">
                <input type="hidden" name="attendance_type" value="{{ $type }}">
                <input type="hidden" name="period_id" value="{{ $periodId }}">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Request Attendance Unlock</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small mb-3">
                        Request temporary access from your School Admin to log attendance for
                        <strong>{{ $carbonDate->format('d M Y') }}</strong>
                        ({{ $selectedClass?->name }}@if($selectedSection) - {{ $selectedSection->name }}@endif).
                    </p>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Reason <span class="text-danger">*</span></label>
                        <textarea name="reason" class="form-control" rows="3" required minlength="5" maxlength="500"
                                  placeholder="e.g., Network was down / teacher was on duty and missed logging attendance"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning fw-semibold">Submit Request</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- Admin Direct Unlock Date Modal --}}
    @if(auth('tenant')->user()?->isSchoolAdmin() && ! $isFutureDate)
    <div class="modal fade" id="adminUnlockDateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('tenant.attendance.students.date-unlocks.store') }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Unlock Attendance Date for Staff</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Date</label>
                        <input type="text"
                               name="date"
                               id="stuAdminUnlockModalDate"
                               class="form-control"
                               value="{{ $date }}"
                               placeholder="Select date"
                               autocomplete="off"
                               required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Scope</label>
                        <select name="class_id" class="form-select">
                            <option value="">All Classes (School-wide)</option>
                            @foreach($classes as $cls)
                                <option value="{{ $cls->id }}" {{ (int) $classId === (int) $cls->id ? 'selected' : '' }}>
                                    {{ $cls->name }} only
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Unlock Duration</label>
                        <select name="duration_hours" class="form-select" required>
                            <option value="12">12 Hours</option>
                            <option value="24" selected>24 Hours</option>
                            <option value="48">48 Hours</option>
                            <option value="72">72 Hours</option>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold">Reason (optional)</label>
                        <input type="text" name="reason" class="form-control" maxlength="255" placeholder="e.g., Holiday correction / internet outage">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-semibold">Unlock Date</button>
                </div>
            </form>
        </div>
    </div>
    @endif

@push('scripts')
<script>
(function() {
    const STU_STATUSES = ['present', 'absent', 'late', 'half_day', 'leave'];
    const STU_STATUS_LABELS = {
        present: 'Present',
        absent: 'Absent',
        late: 'Late',
        half_day: 'Half Day',
        leave: 'Leave',
    };
    const STU_INIT_MARKED = {{ $markedCount }};
    const STU_IS_LOCKED = {{ $isLocked ? 'true' : 'false' }};
    const STU_REQUIRES_HOLIDAY_CONFIRM = {{ $requiresHolidayConfirm ? 'true' : 'false' }};
    const STU_DAY_WARNING_LABEL = @js($isSunday ? 'Sunday (Weekly Off)' : 'School Holiday');

    let activeQuickFilter = 'all';
    let activeStatusFilter = '';
    let activeSectionFilter = '';
    let searchQuery = '';
    let isSubmitting = false;

    window.handleClassChange = function() {
        const form = document.getElementById('filterForm');
        if (!form) return;
        const secEl = document.getElementById('stuSectionSelect');
        const perEl = document.getElementById('stuPeriodSelect');
        if (secEl) secEl.value = '';
        if (perEl) perEl.value = '';
        form.submit();
    };

    window.handleSectionChange = function() {
        const form = document.getElementById('filterForm');
        if (!form) return;
        const secEl = document.getElementById('stuSectionSelect');
        const perEl = document.getElementById('stuPeriodSelect');
        if (perEl && perEl.value && secEl) {
            const opt = perEl.options[perEl.selectedIndex];
            const nextSec = secEl.value;
            const periodSec = opt?.dataset.periodSectionId || '';
            const allowed = opt?.dataset.allowedSections || '';
            const incompatibleSec = nextSec !== '' && periodSec !== '' && periodSec !== nextSec;
            const disallowed = nextSec !== '' && allowed !== '' && !allowed.split(',').includes(nextSec);
            if (incompatibleSec || disallowed) {
                perEl.value = '';
            }
        }
        form.submit();
    };

    window.handleTypeChange = function() {
        const form = document.getElementById('filterForm');
        const typeEl = document.getElementById('stuTypeSelect');
        const perEl = document.getElementById('stuPeriodSelect');
        if (typeEl?.value === 'class_wise' && perEl) {
            perEl.value = '';
        }
        form?.submit();
    };

    function getRows() {
        return Array.from(document.querySelectorAll('#stuAttendanceTableBody .att-row'));
    }

    function getVisibleRows() {
        return getRows().filter(row => !row.classList.contains('d-none'));
    }

    function isRowModified(row) {
        const status = row.dataset.currentStatus || '';
        const remarksVal = row.querySelector('.stu-remark-input')?.value || '';
        return (
            status !== (row.dataset.initialStatus || '') ||
            remarksVal !== (row.dataset.initialRemarks || '')
        );
    }

    function updateRowBadge(row) {
        const badge = row.querySelector('[data-saved-badge]');
        if (!badge) return;
        const modified = isRowModified(row);
        const isSaved = row.dataset.isSaved === '1';

        badge.classList.remove('bg-label-success', 'bg-label-secondary', 'bg-label-warning');
        if (modified) {
            badge.classList.add('bg-label-warning');
            badge.textContent = 'Edited';
        } else if (isSaved) {
            badge.classList.add('bg-label-success');
            badge.textContent = 'Saved';
        } else {
            badge.classList.add('bg-label-secondary');
            badge.textContent = 'New';
        }
    }

    let currentModifiedCount = 0;

    function refreshStudentMetrics() {
        const rows = getRows();
        if (rows.length === 0) return;

        const counts = { present: 0, absent: 0, late: 0, half_day: 0, leave: 0 };
        let modifiedCount = 0;

        rows.forEach(row => {
            const status = row.dataset.currentStatus || 'present';
            if (counts[status] !== undefined) counts[status]++;
            if (isRowModified(row)) modifiedCount++;
            updateRowBadge(row);
        });

        currentModifiedCount = modifiedCount;
        const total = rows.length;

        STU_STATUSES.forEach(status => {
            const el = document.querySelector(`[data-live-count="${status}"]`);
            if (el) el.textContent = counts[status];

            const seg = document.querySelector(`[data-dist-seg="${status}"]`);
            if (seg) {
                const pct = total > 0 ? (counts[status] / total) * 100 : 0;
                seg.style.width = `${pct.toFixed(2)}%`;
                seg.title = `${STU_STATUS_LABELS[status]}: ${counts[status]} (${pct.toFixed(0)}%)`;
            }
        });

        const rateEl = document.getElementById('stuAttendanceRateText');
        if (rateEl) {
            const effectivePresent = counts.present + counts.late + (counts.half_day * 0.5);
            const rate = total > 0 ? Math.round((effectivePresent / total) * 100) : 0;
            rateEl.textContent = `${rate}%`;
        }

        const footerSummary = document.getElementById('stuFooterSummaryText');
        if (footerSummary) {
            const parts = STU_STATUSES
                .filter(s => counts[s] > 0)
                .map(s => `${counts[s]} ${STU_STATUS_LABELS[s]}`);
            footerSummary.textContent = parts.join(' · ');
        }

        const dirtyBadge = document.getElementById('stuDirtyBadge');
        const dirtyText = document.getElementById('stuDirtyText');
        const resetBtn = document.getElementById('stuResetChangesBtn');

        if (dirtyBadge && dirtyText) {
            if (STU_IS_LOCKED) {
                dirtyBadge.className = 'att-dirty-pill is-locked';
                dirtyText.textContent = 'Record Locked · Read-Only';
                resetBtn?.classList.add('d-none');
            } else if (modifiedCount > 0) {
                dirtyBadge.className = 'att-dirty-pill is-dirty';
                dirtyText.textContent = `${modifiedCount} unsaved ${modifiedCount === 1 ? 'change' : 'changes'}`;
                resetBtn?.classList.remove('d-none');
            } else if (STU_INIT_MARKED === 0) {
                dirtyBadge.className = 'att-dirty-pill is-dirty';
                dirtyText.textContent = 'Not yet saved for this date';
                resetBtn?.classList.add('d-none');
            } else {
                dirtyBadge.className = 'att-dirty-pill is-clean';
                dirtyText.textContent = 'All changes saved';
                resetBtn?.classList.add('d-none');
            }
        }
    }

    function applyStudentRowFilters() {
        const rows = getRows();
        let visibleCount = 0;

        rows.forEach(row => {
            const matchesSearch = !searchQuery || (row.dataset.search || '').includes(searchQuery);
            const matchesSection = !activeSectionFilter || (row.dataset.sectionId || '') === activeSectionFilter;
            const matchesStatus = !activeStatusFilter || (row.dataset.currentStatus || '') === activeStatusFilter;

            let matchesQuick = true;
            if (activeQuickFilter === 'unmarked') {
                matchesQuick = row.dataset.isSaved === '0';
            } else if (activeQuickFilter === 'approved_leave') {
                matchesQuick = row.dataset.hasApprovedLeave === '1';
            }

            const visible = matchesSearch && matchesSection && matchesStatus && matchesQuick;
            row.classList.toggle('d-none', !visible);

            if (visible) {
                visibleCount++;
                const idxCell = row.querySelector('.att-row-index');
                if (idxCell) idxCell.textContent = visibleCount;
            }
        });

        const visibleEl = document.getElementById('stuVisibleCount');
        if (visibleEl) visibleEl.textContent = visibleCount;

        const emptyState = document.getElementById('stuEmptyFilterState');
        if (emptyState) emptyState.classList.toggle('d-none', visibleCount > 0 || rows.length === 0);

        const isFiltered = Boolean(searchQuery || activeSectionFilter || activeStatusFilter || activeQuickFilter !== 'all');
        const scopeHint = document.getElementById('stuBulkScopeHint');
        if (scopeHint) {
            scopeHint.classList.toggle('d-none', !isFiltered);
            scopeHint.textContent = `Applies to ${visibleCount} visible`;
        }
    }

    window.handleStudentStatusChange = function(studentId, status) {
        if (STU_IS_LOCKED) return;
        const row = document.querySelector(`.att-row[data-student="${studentId}"]`);
        if (!row) return;
        row.dataset.currentStatus = status;
        refreshStudentMetrics();
        if (activeStatusFilter) {
            applyStudentRowFilters();
        }
    };

    window.markAllStudents = function(status) {
        if (STU_IS_LOCKED) return;
        getVisibleRows().forEach(row => {
            const radio = row.querySelector(`.status-radio[data-status="${status}"]`);
            if (radio) {
                radio.checked = true;
                row.dataset.currentStatus = status;
            }
        });
        refreshStudentMetrics();
        if (activeStatusFilter) {
            applyStudentRowFilters();
        }
    };

    window.setStudentRemark = function(studentId, text) {
        if (STU_IS_LOCKED) return;
        const row = document.querySelector(`.att-row[data-student="${studentId}"]`);
        const input = row?.querySelector('.stu-remark-input');
        if (!input) return;
        input.value = text;
        refreshStudentMetrics();
    };

    window.resetStudentUnsavedChanges = function() {
        if (STU_IS_LOCKED) return;
        getRows().forEach(row => {
            const initStatus = row.dataset.initialStatus || 'present';
            const initRemarks = row.dataset.initialRemarks || '';
            const radio = row.querySelector(`.status-radio[data-status="${initStatus}"]`);
            if (radio) radio.checked = true;
            row.dataset.currentStatus = initStatus;

            const remarksInput = row.querySelector('.stu-remark-input');
            if (remarksInput) remarksInput.value = initRemarks;
        });
        refreshStudentMetrics();
        applyStudentRowFilters();
    };

    window.clearAllStudentFilters = function() {
        searchQuery = '';
        activeSectionFilter = '';
        activeStatusFilter = '';
        activeQuickFilter = 'all';

        const searchEl = document.getElementById('stuSearchInput');
        if (searchEl) searchEl.value = '';
        document.getElementById('stuSearchClear')?.classList.remove('show');

        const secEl = document.getElementById('stuQuickSectionFilter');
        if (secEl) secEl.value = '';

        document.querySelectorAll('[data-status-filter]').forEach(c => c.classList.remove('is-active'));
        const activeFilterBadge = document.getElementById('stuActiveStatusFilterBadge');
        activeFilterBadge?.classList.add('d-none');
        activeFilterBadge?.classList.remove('d-inline-flex');

        document.querySelectorAll('[data-quick-filter]').forEach(chip => {
            chip.classList.toggle('active', chip.dataset.quickFilter === 'all');
        });

        applyStudentRowFilters();
    };

    document.addEventListener('DOMContentLoaded', function() {
        flatpickr('#stuAttDate', {
            dateFormat:  'Y-m-d',
            altInput:    true,
            altFormat:   'D, d M Y',
            defaultDate: '{{ $date }}',
            allowInput:  false,
            onDayCreate: function(dObj, dStr, fp, dayElem) {
                if (dayElem.dateObj && dayElem.dateObj.getDay() === 0) {
                    dayElem.classList.add('att-sunday-day');
                    dayElem.title = 'Sunday (Weekly Off)';
                }
            },
            onChange: function(selectedDates, dateStr) {
                const form = document.getElementById('filterForm');
                if (form) {
                    form.querySelector('[name="date"]').value = dateStr;
                    form.submit();
                }
            },
        });

        const stuAdminUnlockDateEl = document.getElementById('stuAdminUnlockModalDate');
        if (stuAdminUnlockDateEl && typeof flatpickr === 'function') {
            flatpickr(stuAdminUnlockDateEl, {
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'D, d M Y',
                defaultDate: '{{ $date }}',
                maxDate: '{{ $todayDate }}',
                allowInput: false,
            });
        }

        document.querySelectorAll('.stu-remark-input').forEach(input => {
            input.addEventListener('input', refreshStudentMetrics);
        });

        const searchInput = document.getElementById('stuSearchInput');
        const searchClear = document.getElementById('stuSearchClear');

        if (searchInput) {
            searchInput.addEventListener('input', function() {
                searchQuery = this.value.trim().toLowerCase();
                searchClear?.classList.toggle('show', searchQuery.length > 0);
                applyStudentRowFilters();
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) {
                    e.preventDefault();
                    searchInput.focus();
                }
            });
        }

        if (searchClear) {
            searchClear.addEventListener('click', function() {
                if (searchInput) searchInput.value = '';
                searchQuery = '';
                this.classList.remove('show');
                applyStudentRowFilters();
                searchInput?.focus();
            });
        }

        document.getElementById('stuQuickSectionFilter')?.addEventListener('change', function() {
            activeSectionFilter = this.value;
            applyStudentRowFilters();
        });

        document.querySelectorAll('[data-quick-filter]').forEach(chip => {
            chip.addEventListener('click', function() {
                activeQuickFilter = this.dataset.quickFilter;
                document.querySelectorAll('[data-quick-filter]').forEach(c => c.classList.remove('active'));
                this.classList.add('active');
                applyStudentRowFilters();
            });
        });

        const activeFilterBadge = document.getElementById('stuActiveStatusFilterBadge');
        const activeFilterLabel = document.getElementById('stuActiveStatusFilterLabel');

        function toggleStatusCardFilter(status) {
            activeStatusFilter = activeStatusFilter === status ? '' : status;
            document.querySelectorAll('[data-status-filter]').forEach(card => {
                card.classList.toggle('is-active', card.dataset.statusFilter === activeStatusFilter);
            });

            if (activeStatusFilter && activeFilterBadge && activeFilterLabel) {
                activeFilterLabel.textContent = `Filtered: ${STU_STATUS_LABELS[activeStatusFilter]}`;
                activeFilterBadge.classList.remove('d-none');
                activeFilterBadge.classList.add('d-inline-flex');
            } else if (activeFilterBadge) {
                activeFilterBadge.classList.add('d-none');
                activeFilterBadge.classList.remove('d-inline-flex');
            }
            applyStudentRowFilters();
        }

        document.querySelectorAll('[data-status-filter]').forEach(card => {
            card.addEventListener('click', () => toggleStatusCardFilter(card.dataset.statusFilter));
            card.addEventListener('keydown', e => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    toggleStatusCardFilter(card.dataset.statusFilter);
                }
            });
        });

        activeFilterBadge?.addEventListener('click', () => {
            if (activeStatusFilter) toggleStatusCardFilter(activeStatusFilter);
        });

        const attForm = document.getElementById('studentAttendanceForm');
        attForm?.addEventListener('submit', function(e) {
            if (STU_IS_LOCKED) {
                e.preventDefault();
                return;
            }

            if (STU_REQUIRES_HOLIDAY_CONFIRM) {
                const confirmBox = document.getElementById('stuConfirmHolidayCheckbox');
                if (confirmBox && !confirmBox.checked) {
                    e.preventDefault();
                    const proceedSubmit = () => {
                        confirmBox.checked = true;
                        isSubmitting = true;
                        const btn = document.getElementById('stuSaveSubmitBtn');
                        const lbl = document.getElementById('stuSaveBtnLabel');
                        if (btn && lbl) {
                            btn.disabled = true;
                            lbl.textContent = 'Saving...';
                        }
                        attForm.submit();
                    };

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'warning',
                            title: `${STU_DAY_WARNING_LABEL} Warning`,
                            text: `The selected date is a ${STU_DAY_WARNING_LABEL}. Are you sure you want to submit student attendance?`,
                            showCancelButton: true,
                            confirmButtonText: 'Yes, Submit Attendance',
                            cancelButtonText: 'Cancel',
                            customClass: {
                                confirmButton: 'btn btn-warning me-2',
                                cancelButton: 'btn btn-outline-secondary'
                            },
                            buttonsStyling: false
                        }).then((result) => {
                            if (result.isConfirmed) {
                                proceedSubmit();
                            } else {
                                confirmBox.focus();
                            }
                        });
                    } else if (window.confirm(`The selected date is a ${STU_DAY_WARNING_LABEL}. Do you still want to submit attendance?`)) {
                        proceedSubmit();
                    }
                    return;
                }
            }

            isSubmitting = true;
            const btn = document.getElementById('stuSaveSubmitBtn');
            const lbl = document.getElementById('stuSaveBtnLabel');
            if (btn && lbl) {
                btn.disabled = true;
                lbl.textContent = 'Saving...';
            }
        });

        window.addEventListener('beforeunload', function(e) {
            if (!isSubmitting && currentModifiedCount > 0) {
                e.preventDefault();
                e.returnValue = '';
            }
        });

        refreshStudentMetrics();
    });
})();
</script>
@endpush
@endsection
