@extends('layouts.tenant')

@section('title', 'Staff Attendance')

@section('page-style')
@include('tenant.attendance.partials.workspace-styles')
<style>
    /* Staff-specific Check-In / Check-Out Time Inputs */
    .sa-times-cell {
        transition: opacity 0.18s ease;
    }

    .sa-times-cell.sa-times-muted {
        opacity: 0.42;
    }

    .sa-time-pair {
        display: flex;
        align-items: center;
        gap: 0.4rem;
    }

    .sa-time-field {
        position: relative;
        width: 108px;
    }

    .sa-time-field .sa-time-icon {
        position: absolute;
        left: 0.5rem;
        top: 50%;
        transform: translateY(-50%);
        font-size: 0.85rem;
        color: var(--bs-secondary-color);
        pointer-events: none;
        z-index: 2;
    }

    .sa-time-field .form-control {
        padding-left: 1.65rem;
        padding-right: 1.45rem;
        font-size: 0.78rem;
        border-radius: 0.5rem;
        height: 32px;
        cursor: pointer;
    }

    .sa-time-clear {
        position: absolute;
        right: 0.25rem;
        top: 50%;
        transform: translateY(-50%);
        border: none;
        background: transparent;
        color: var(--bs-secondary-color);
        width: 18px;
        height: 18px;
        padding: 0;
        display: none;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        font-size: 0.72rem;
        z-index: 3;
        cursor: pointer;
    }

    .sa-time-clear:hover {
        background: rgba(234, 84, 85, 0.14);
        color: #ea5455;
    }

    .sa-time-field.has-value .sa-time-clear {
        display: inline-flex;
    }

    .sa-duration-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.2rem;
        font-size: 0.69rem;
        font-weight: 600;
        color: #28c76f;
        background: rgba(40, 199, 111, 0.1);
        padding: 0.1rem 0.45rem;
        border-radius: 50rem;
        margin-top: 0.28rem;
    }

    @media (max-width: 767.98px) {
        .sa-time-pair {
            flex-direction: column;
            align-items: flex-start;
        }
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
        'holiday'  => ['label' => 'Holiday',  'short' => 'H',  'color' => 'primary',   'hex' => '#696cff', 'icon' => 'tabler-sun'],
    ];

    $typeColors = [
        'teaching'       => 'primary',
        'non_teaching'   => 'info',
        'administrative' => 'warning',
    ];

    $typeShortLabels = [
        'teaching'       => 'Teaching',
        'non_teaching'   => 'Non-Teaching',
        'administrative' => 'Admin',
    ];

    $markedCount = $summary['marked'];
    $totalCount = $summary['total'];
    $approvedLeaveCount = $approvedLeaves->count();
@endphp

<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 55%, #a78bfa 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 240px; height: 240px; border-radius: 50%; background: rgba(255,255,255,.08); top: -60px; right: -50px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.05); bottom: -35px; left: 40px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-id-badge" style="font-size:.85rem;"></i>
                        Staff Attendance
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">Staff Attendance / स्टाफ उपस्थिति</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.85);">Mark and review daily attendance, check-in timings, and remarks for all staff members.</p>
                </div>
                @if(auth('tenant')->user()?->hasPermission('can_view_staff_attendance_reports'))
                <div class="d-flex gap-2 flex-wrap flex-shrink-0">
                    @if(Helper::hasModule('student_attendance') || Helper::hasModule('staff_attendance'))
                    <a href="{{ route('tenant.attendance.reports.daily', ['date' => $date]) }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.15); border: 1px solid rgba(255,255,255,.28); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-calendar-stats me-1"></i> Daily Overview
                    </a>
                    @endif
                    <a href="{{ route('tenant.attendance.reports.staff.monthly') }}"
                       class="btn fw-semibold px-4"
                       style="background: rgba(255,255,255,.22); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-chart-bar me-1"></i> Monthly Report
                    </a>
                </div>
                @endif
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
        <div class="alert alert-warning d-flex align-items-center gap-2 mb-4" role="alert">
            <i class="icon-base ti tabler-lock fs-5"></i>
            <div><strong>Attendance Locked:</strong> {{ $lockReason }}</div>
        </div>
    @endif

    @if($isSunday || $isHolidayDate)
        <div class="alert alert-warning border border-warning d-flex align-items-start gap-2 mb-4" role="alert" id="saSundayHolidayBanner">
            <i class="icon-base ti tabler-calendar-off fs-5 mt-1 text-warning"></i>
            <div>
                <strong>{{ $isSunday ? 'Sunday / Weekly Holiday Alert:' : 'Holiday Notice:' }}</strong>
                @if($isSunday)
                    {{ $carbonDate->format('d M Y') }} is a <strong>Sunday</strong>. Schools are normally closed on Sundays — mark staff as <strong>Holiday</strong> or confirm below if this was a working day.
                @else
                    {{ $carbonDate->format('d M Y') }} is recorded as a <strong>Holiday</strong>. Confirm below before submitting working attendance statuses.
                @endif
            </div>
        </div>
    @endif

    @if(! auth('tenant')->user()?->isSchoolAdmin())
        <div class="alert alert-info d-flex align-items-center gap-2 mb-4 py-2 small" role="alert">
            <i class="icon-base ti tabler-shield-lock"></i>
            <div>Your own attendance record and School Admin accounts are protected from non-admin modification.</div>
        </div>
    @endif

    {{-- Filter & Date Navigation --}}
    <div class="card mb-4" style="border-radius: 1rem;">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('tenant.attendance.staff.index') }}" id="staffFilterForm">
                <div class="row g-3 align-items-end">
                    <div class="col-lg-5 col-md-7">
                        <label class="form-label fw-semibold small mb-1 d-flex align-items-center gap-2">
                            <span>Attendance Date</span>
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
                            <div class="sa-date-stepper">
                                <a href="{{ route('tenant.attendance.staff.index', array_filter(['date' => $prevDate, 'staff_type' => $type])) }}"
                                   class="sa-step-btn" title="Previous day ({{ \Carbon\Carbon::parse($prevDate)->format('d M') }})">
                                    <i class="ti tabler-chevron-left"></i>
                                </a>
                                <div class="sa-date-input-wrap">
                                    <i class="ti tabler-calendar sa-date-icon"></i>
                                    <input type="text"
                                           name="date"
                                           id="staffAttDate"
                                           class="form-control flatpickr-input"
                                           placeholder="Select date"
                                           value="{{ $date }}"
                                           autocomplete="off" readonly>
                                </div>
                                <a href="{{ route('tenant.attendance.staff.index', array_filter(['date' => $nextDate, 'staff_type' => $type])) }}"
                                   class="sa-step-btn" title="Next day ({{ \Carbon\Carbon::parse($nextDate)->format('d M') }})">
                                    <i class="ti tabler-chevron-right"></i>
                                </a>
                            </div>
                            @unless($isToday)
                                <a href="{{ route('tenant.attendance.staff.index', array_filter(['date' => $todayDate, 'staff_type' => $type])) }}"
                                   class="btn btn-sm btn-label-primary rounded-pill px-3">
                                    Jump to Today
                                </a>
                            @endunless
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-5 col-sm-6">
                        <label class="form-label fw-semibold small mb-1">Staff Type</label>
                        <select name="staff_type" class="form-select"
                                onchange="document.getElementById('staffFilterForm').submit()">
                            <option value="">All Staff Types</option>
                            @foreach(\App\Models\StaffProfile::typeLabels() as $val => $lbl)
                                <option value="{{ $val }}" {{ $type === $val ? 'selected' : '' }}>
                                    {{ $lbl }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if($departments->count() > 0)
                        <div class="col-lg-3 col-md-6 col-sm-6">
                            <label class="form-label fw-semibold small mb-1">Department (Quick Filter)</label>
                            <select id="saDepartmentFilter" class="form-select">
                                <option value="">All Departments ({{ $departments->count() }})</option>
                                @foreach($departments as $dept)
                                    <option value="{{ strtolower($dept) }}">{{ $dept }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Live Interactive Summary Strip --}}
    <div class="row row-cols-2 row-cols-sm-3 row-cols-lg-6 g-3 mb-4" id="saSummaryStrip">
        @foreach($statusMeta as $statusKey => $meta)
            <div class="col">
                <div class="sa-stat-pill d-flex align-items-center gap-2"
                     style="--sa-accent: {{ $meta['hex'] }};"
                     data-status-filter="{{ $statusKey }}"
                     role="button"
                     tabindex="0"
                     title="Click to filter by {{ $meta['label'] }}">
                    <span class="sa-stat-icon bg-label-{{ $meta['color'] }}">
                        <i class="ti {{ $meta['icon'] }} text-{{ $meta['color'] }}"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="d-flex align-items-baseline gap-1">
                            <h5 class="fw-bold mb-0 text-{{ $meta['color'] }}" data-live-count="{{ $statusKey }}">
                                {{ $summary[$statusKey] ?? 0 }}
                            </h5>
                        </div>
                        <p class="text-muted mb-0 text-truncate" style="font-size: 0.74rem; font-weight: 600;">
                            {{ $meta['label'] }}
                        </p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if($staff->count() > 0)
        <form action="{{ route('tenant.attendance.staff.store') }}" method="POST" id="staffAttendanceForm" data-no-loading="true">
            @csrf
            <input type="hidden" name="date" value="{{ $date }}">

            <div class="card sa-mark-card {{ $isLocked ? 'sa-form-locked' : '' }}" data-locked="{{ $isLocked ? '1' : '0' }}">

                {{-- Enhanced Mark Attendance Header --}}
                <div class="sa-mark-header">
                    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
                        <div>
                            <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                <h5 class="mb-0 fw-bold d-flex align-items-center gap-2">
                                    <span class="avatar-initial rounded bg-label-primary d-inline-flex align-items-center justify-content-center"
                                          style="width: 30px; height: 30px; font-size: 1rem;">
                                        <i class="ti tabler-clipboard-check text-primary"></i>
                                    </span>
                                    Mark Attendance
                                </h5>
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
                                    · Toggle status pills below to update.
                                @else
                                    No attendance saved for this date yet. Unmarked staff default to Present (approved leaves default to Leave) until saved.
                                @endif
                            </p>
                        </div>

                        {{-- Live Completion & Rate Badge --}}
                        <div class="d-flex align-items-center gap-3 flex-wrap">
                            <div class="d-flex align-items-center gap-2 px-3 py-2 rounded-3 border" style="background: rgba(67, 89, 113, 0.025);">
                                <div class="text-end">
                                    <div class="fw-bold lh-1" style="font-size: 1.05rem;" id="saAttendanceRateText">0%</div>
                                    <div class="text-muted" style="font-size: 0.7rem;">Attendance Rate</div>
                                </div>
                                <div class="vr" style="height: 24px;"></div>
                                <div>
                                    <div class="fw-bold lh-1" style="font-size: 1.05rem;">
                                        <span id="saVisibleCount">{{ $totalCount }}</span>
                                        <span class="text-muted fw-normal" style="font-size: 0.8rem;">/ {{ $totalCount }}</span>
                                    </div>
                                    <div class="text-muted" style="font-size: 0.7rem;">Staff Shown</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Live Distribution Bar --}}
                <div class="sa-distribution-bar" id="saDistributionBar" title="Live status distribution">
                    @foreach($statusMeta as $statusKey => $meta)
                        <div class="sa-dist-seg"
                             data-dist-seg="{{ $statusKey }}"
                             style="background-color: {{ $meta['hex'] }}; width: 0%;"></div>
                    @endforeach
                </div>

                @if($isLocked)
                    <div class="sa-locked-strip" id="saLockedNoticeStrip">
                        <div class="d-flex align-items-center gap-2">
                            <i class="ti tabler-lock"></i>
                            <span>Locked Attendance Record — Modifications are disabled for this date.</span>
                        </div>
                    </div>
                @endif

                {{-- Smart Action Toolbar --}}
                <div class="sa-toolbar">
                    <div class="d-flex flex-column flex-xl-row justify-content-between align-items-stretch align-items-xl-center gap-3">
                        {{-- Left: Search + Filter Chips --}}
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <div class="sa-search-wrap">
                                <i class="ti tabler-search sa-search-icon"></i>
                                <input type="text"
                                       id="saSearchInput"
                                       class="form-control form-control-sm"
                                       placeholder="Search name, code, role... (/)"
                                       autocomplete="off">
                                <button type="button" id="saSearchClear" class="sa-search-clear" title="Clear search">
                                    <i class="ti tabler-x" style="font-size: 0.85rem;"></i>
                                </button>
                            </div>

                            <button type="button" class="sa-filter-chip active" data-quick-filter="all">
                                All <span class="opacity-75">({{ $totalCount }})</span>
                            </button>

                            @if($markedCount < $totalCount)
                                <button type="button" class="sa-filter-chip" data-quick-filter="unmarked">
                                    <i class="ti tabler-sparkles" style="font-size: 0.8rem;"></i>
                                    New / Unmarked ({{ $totalCount - $markedCount }})
                                </button>
                            @endif

                            @if($approvedLeaveCount > 0)
                                <button type="button" class="sa-filter-chip" data-quick-filter="approved_leave">
                                    <i class="ti tabler-calendar-off" style="font-size: 0.8rem;"></i>
                                    Approved Leave ({{ $approvedLeaveCount }})
                                </button>
                            @endif

                            <span id="saActiveStatusFilterBadge" class="badge bg-label-primary rounded-pill d-none align-items-center gap-1 px-2 py-1" style="cursor: pointer;">
                                <span id="saActiveStatusFilterLabel"></span>
                                <i class="ti tabler-x" style="font-size: 0.75rem;"></i>
                            </span>
                        </div>

                        {{-- Right: Bulk Actions + Quick Time Fill --}}
                        <div class="d-flex align-items-center flex-wrap gap-2 sa-bulk-controls">
                            <span id="saBulkScopeHint" class="badge bg-label-secondary d-none" style="font-size: 0.72rem;">
                                Applies to visible
                            </span>

                            <div class="btn-group btn-group-sm" role="group" aria-label="Quick bulk mark">
                                <button type="button" class="btn btn-outline-success fw-semibold" onclick="markAllStaff('present')" {{ $isLocked ? 'disabled' : '' }}>
                                    <i class="ti tabler-user-check me-1"></i>All Present
                                </button>
                                <button type="button" class="btn btn-outline-danger fw-semibold" onclick="markAllStaff('absent')" {{ $isLocked ? 'disabled' : '' }}>
                                    <i class="ti tabler-user-x me-1"></i>All Absent
                                </button>
                                <button type="button" class="btn btn-outline-secondary dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false" {{ $isLocked ? 'disabled' : '' }}>
                                    <span class="visually-hidden">More bulk options</span>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                    <li class="dropdown-header small text-uppercase">Mark All Shown As</li>
                                    <li>
                                        <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick="markAllStaff('late')">
                                            <i class="ti tabler-clock-exclamation text-warning"></i> Late
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick="markAllStaff('half_day')">
                                            <i class="ti tabler-clock-hour-4 text-info"></i> Half Day
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick="markAllStaff('leave')">
                                            <i class="ti tabler-calendar-off text-secondary"></i> Leave
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" class="dropdown-item d-flex align-items-center gap-2" onclick="markAllStaff('holiday')">
                                            <i class="ti tabler-sun text-primary"></i> Holiday
                                        </button>
                                    </li>
                                </ul>
                            </div>

                            {{-- Quick Bulk Time Fill Dropdown --}}
                            <div class="dropdown">
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary fw-semibold dropdown-toggle"
                                        data-bs-toggle="dropdown"
                                        data-bs-auto-close="outside"
                                        aria-expanded="false"
                                        {{ $isLocked ? 'disabled' : '' }}>
                                    <i class="ti tabler-clock me-1"></i>Set Times
                                </button>
                                <div class="dropdown-menu dropdown-menu-end p-3 shadow" style="min-width: 280px;">
                                    <div class="fw-semibold small mb-2 d-flex align-items-center justify-content-between">
                                        <span>Bulk Apply Shift Times</span>
                                        <span class="badge bg-label-primary" style="font-size: 10px;">Present & Late</span>
                                    </div>

                                    <div class="d-flex flex-wrap gap-1 mb-2">
                                        <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2" style="font-size: 0.72rem;"
                                                onclick="setBulkTimeInputs('08:00', '14:00')">8:00–2:00</button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2" style="font-size: 0.72rem;"
                                                onclick="setBulkTimeInputs('08:30', '14:30')">8:30–2:30</button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2" style="font-size: 0.72rem;"
                                                onclick="setBulkTimeInputs('09:00', '17:00')">9:00–5:00</button>
                                    </div>

                                    <div class="row g-2 mb-2">
                                        <div class="col-6">
                                            <label class="form-label small mb-1">In Time</label>
                                            <input type="text" id="saBulkInTime" class="form-control form-control-sm flatpickr-bulk-time" value="09:00" readonly>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small mb-1">Out Time</label>
                                            <input type="text" id="saBulkOutTime" class="form-control form-control-sm flatpickr-bulk-time" value="17:00" readonly>
                                        </div>
                                    </div>

                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" id="saBulkOnlyEmpty" checked>
                                        <label class="form-check-label small" for="saBulkOnlyEmpty">
                                            Only fill empty time fields
                                        </label>
                                    </div>

                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-sm btn-primary flex-grow-1" onclick="applyBulkTimes()">
                                            <i class="ti tabler-bolt me-1"></i>Apply Times
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="clearVisibleTimes()" title="Clear all visible times">
                                            <i class="ti tabler-x"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Attendance Table --}}
                <div class="table-responsive">
                    <table class="table sa-table">
                        <thead>
                            <tr>
                                <th style="width: 48px;">#</th>
                                <th style="min-width: 245px;">Staff Member</th>
                                <th style="min-width: 390px;">Attendance Status</th>
                                <th style="min-width: 235px;">Check-In / Check-Out</th>
                                <th style="min-width: 190px;">Remarks</th>
                            </tr>
                        </thead>
                        <tbody id="saStaffTableBody">
                            @foreach($staff as $i => $member)
                                @php
                                    $existing = $existingAttendance->get($member->id);
                                    $approvedLeave = $approvedLeaves->get($member->id);
                                    $isSaved = $existing !== null;
                                    $defaultStatus = $existing?->status ?? ($approvedLeave ? 'leave' : 'present');
                                    $defaultInTime = $existing?->in_time ? substr($existing->in_time, 0, 5) : '';
                                    $defaultOutTime = $existing?->out_time ? substr($existing->out_time, 0, 5) : '';
                                    $defaultRemarks = $existing?->remarks ?? ($approvedLeave
                                        ? __('leave.notification.approved_leave_reason', ['type' => $approvedLeave->leaveType?->localized('name', __('leave.notification.leave')) ?? __('leave.notification.leave')])
                                        : '');
                                    $initials = strtoupper(substr($member->first_name, 0, 1) . ($member->last_name ? substr($member->last_name, 0, 1) : ''));
                                    $tColor = $typeColors[$member->staff_type] ?? 'primary';
                                    $searchHaystack = strtolower(implode(' ', array_filter([
                                        $member->full_name,
                                        $member->first_name_hi ? $member->full_name_hi : null,
                                        $member->employee_code,
                                        $member->designation,
                                        $member->department,
                                        $member->staff_type,
                                    ])));
                                    $timeMuted = in_array($defaultStatus, ['absent', 'leave', 'holiday'], true);
                                @endphp
                                <tr class="staff-row sa-row"
                                    data-staff="{{ $member->id }}"
                                    data-current-status="{{ $defaultStatus }}"
                                    data-initial-status="{{ $defaultStatus }}"
                                    data-initial-in="{{ $defaultInTime }}"
                                    data-initial-out="{{ $defaultOutTime }}"
                                    data-initial-remarks="{{ $defaultRemarks }}"
                                    data-is-saved="{{ $isSaved ? '1' : '0' }}"
                                    data-has-approved-leave="{{ $approvedLeave ? '1' : '0' }}"
                                    data-department="{{ strtolower($member->department ?? '') }}"
                                    data-search="{{ $searchHaystack }}">
                                    <td class="text-muted small fw-semibold sa-row-index">{{ $i + 1 }}</td>

                                    {{-- Staff Member Info --}}
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="sa-avatar-wrap">
                                                @if($member->photo)
                                                    <img src="{{ Storage::url($member->photo) }}"
                                                         alt="{{ $member->full_name }}"
                                                         loading="lazy"
                                                         onerror="this.classList.add('d-none'); this.nextElementSibling?.classList.remove('d-none');">
                                                    <span class="sa-avatar-fallback bg-label-{{ $tColor }} d-none">
                                                        {{ $initials ?: '?' }}
                                                    </span>
                                                @else
                                                    <span class="sa-avatar-fallback bg-label-{{ $tColor }}">
                                                        {{ $initials ?: '?' }}
                                                    </span>
                                                @endif
                                                <span class="sa-avatar-dot" title="Current status indicator"></span>
                                            </div>
                                            <div class="min-w-0">
                                                <div class="d-flex align-items-center flex-wrap gap-1">
                                                    <span class="fw-semibold text-body small">{{ $member->full_name }}</span>
                                                    @if($isSaved)
                                                        <span class="badge bg-label-success sa-record-badge" data-saved-badge style="font-size: 9px; padding: 0.18em 0.45em;">Saved</span>
                                                    @else
                                                        <span class="badge bg-label-secondary sa-record-badge" data-saved-badge style="font-size: 9px; padding: 0.18em 0.45em;">New</span>
                                                    @endif
                                                </div>

                                                @if($member->first_name_hi)
                                                    <div class="text-muted" style="font-size: 11px;">{{ $member->full_name_hi }}</div>
                                                @endif

                                                <div class="d-flex align-items-center flex-wrap gap-1 mt-1">
                                                    @if($member->employee_code)
                                                        <span class="badge bg-label-dark" style="font-size: 10px; font-weight: 600;">
                                                            {{ $member->employee_code }}
                                                        </span>
                                                    @endif
                                                    <span class="badge bg-label-{{ $tColor }}" style="font-size: 10px;">
                                                        {{ $typeShortLabels[$member->staff_type] ?? ucfirst(str_replace('_', ' ', $member->staff_type)) }}
                                                    </span>
                                                    @if($member->designation || $member->department)
                                                        <span class="text-muted" style="font-size: 11px;">
                                                            · {{ $member->designation ?? $member->department }}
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
                                        <div class="sa-status-group" role="radiogroup" aria-label="Attendance status for {{ $member->full_name }}">
                                            @foreach($statusMeta as $val => $meta)
                                                @php $radioId = "sa_{$member->id}_{$val}"; @endphp
                                                <div>
                                                    <input class="staff-radio visually-hidden"
                                                           type="radio"
                                                           id="{{ $radioId }}"
                                                           name="attendance[{{ $member->id }}][status]"
                                                           value="{{ $val }}"
                                                           data-staff="{{ $member->id }}"
                                                           data-status="{{ $val }}"
                                                           {{ $defaultStatus === $val ? 'checked' : '' }}
                                                           {{ $isLocked ? 'disabled' : '' }}
                                                           onchange="handleStatusChange({{ $member->id }}, '{{ $val }}')">
                                                    <label class="sa-status-pill"
                                                           for="{{ $radioId }}"
                                                           data-status="{{ $val }}"
                                                           title="{{ \App\Models\StaffAttendance::statusLabels()[$val] ?? $meta['label'] }}">
                                                        <i class="ti {{ $meta['icon'] }}" style="font-size: 0.85rem;"></i>
                                                        <span class="sa-pill-label">{{ $meta['label'] }}</span>
                                                        <span class="sa-pill-short d-none">{{ $meta['short'] }}</span>
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>
                                    </td>

                                    {{-- Check-In / Check-Out Times + Auto Duration --}}
                                    <td class="sa-times-cell {{ $timeMuted ? 'sa-times-muted' : '' }}">
                                        <div class="sa-time-pair">
                                            <div class="sa-time-field {{ $defaultInTime ? 'has-value' : '' }}">
                                                <i class="ti tabler-clock sa-time-icon"></i>
                                                <input type="text"
                                                       name="attendance[{{ $member->id }}][in_time]"
                                                       class="form-control form-control-sm flatpickr-time sa-in-time"
                                                       value="{{ $defaultInTime }}"
                                                       placeholder="In"
                                                       data-staff="{{ $member->id }}"
                                                       autocomplete="off" readonly {{ $isLocked ? 'disabled' : '' }}>
                                                <button type="button" class="sa-time-clear" title="Clear In Time"
                                                        onclick="clearStaffTime(this)" {{ $isLocked ? 'disabled' : '' }}>
                                                    <i class="ti tabler-x"></i>
                                                </button>
                                            </div>
                                            <span class="text-muted small d-none d-md-inline">–</span>
                                            <div class="sa-time-field {{ $defaultOutTime ? 'has-value' : '' }}">
                                                <i class="ti tabler-clock sa-time-icon"></i>
                                                <input type="text"
                                                       name="attendance[{{ $member->id }}][out_time]"
                                                       class="form-control form-control-sm flatpickr-time sa-out-time"
                                                       value="{{ $defaultOutTime }}"
                                                       placeholder="Out"
                                                       data-staff="{{ $member->id }}"
                                                       autocomplete="off" readonly {{ $isLocked ? 'disabled' : '' }}>
                                                <button type="button" class="sa-time-clear" title="Clear Out Time"
                                                        onclick="clearStaffTime(this)" {{ $isLocked ? 'disabled' : '' }}>
                                                    <i class="ti tabler-x"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="sa-duration-slot" data-duration-for="{{ $member->id }}"></div>
                                    </td>

                                    {{-- Remarks with Quick Presets --}}
                                    <td>
                                        <div class="input-group input-group-sm sa-remark-group">
                                            <input type="text"
                                                   name="attendance[{{ $member->id }}][remarks]"
                                                   class="form-control sa-remark-input"
                                                   value="{{ $defaultRemarks }}"
                                                   placeholder="{{ $isLocked ? 'Locked' : 'Optional note...' }}"
                                                   data-staff="{{ $member->id }}"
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
                                                @foreach(['Traffic delay', 'Medical / Sick', 'Personal work', 'Official duty', 'Prior permission', 'Half day approved'] as $presetRemark)
                                                    <li>
                                                        <button type="button" class="dropdown-item small"
                                                                onclick="setStaffRemark({{ $member->id }}, @js($presetRemark))">
                                                            {{ $presetRemark }}
                                                        </button>
                                                    </li>
                                                @endforeach
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <button type="button" class="dropdown-item small text-danger"
                                                            onclick="setStaffRemark({{ $member->id }}, '')">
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
                <div id="saEmptyFilterState" class="d-none">
                    <x-empty-state
                        icon="search-off"
                        color="secondary"
                        compact
                        title="No matching staff members"
                        description="Try adjusting your search query or clearing active filters."
                    >
                        <x-slot:action>
                            <x-button variant="outline-primary" size="sm" icon="refresh" onclick="clearAllFilters()">
                                Reset Filters
                            </x-button>
                        </x-slot:action>
                    </x-empty-state>
                </div>

                {{-- Sticky Footer Action Bar --}}
                <div class="sa-save-bar">
                    @if($requiresHolidayConfirm)
                        <div class="mb-2 px-3 py-2 rounded-3 border border-warning bg-label-warning bg-opacity-25">
                            <div class="form-check mb-0">
                                <input class="form-check-input"
                                       type="checkbox"
                                       name="confirm_holiday_attendance"
                                       value="1"
                                       id="saConfirmHolidayCheckbox"
                                       {{ old('confirm_holiday_attendance') ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold text-body" for="saConfirmHolidayCheckbox">
                                    I confirm {{ $carbonDate->format('d M Y') }} ({{ $isSunday ? 'Sunday' : 'Holiday' }}) is a working day and want to submit non-holiday staff attendance.
                                </label>
                            </div>
                        </div>
                    @endif
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <span id="saDirtyBadge" class="sa-dirty-pill {{ $isLocked ? 'is-locked' : ($markedCount === 0 ? 'is-dirty' : 'is-clean') }}">
                                @if($isLocked)
                                    <i class="ti tabler-lock" style="font-size: 0.85rem;"></i>
                                @else
                                    <span class="app-badge-dot" style="background: currentColor;"></span>
                                @endif
                                <span id="saDirtyText">
                                    @if($isLocked)
                                        Record Locked · Read-Only
                                    @else
                                        {{ $markedCount === 0 ? 'Not yet saved for this date' : 'Up to date' }}
                                    @endif
                                </span>
                            </span>
                            <span class="text-muted small" id="saFooterSummaryText"></span>
                        </div>

                        <div class="d-flex align-items-center gap-2 ms-md-auto">
                            <button type="button" id="saResetChangesBtn" class="btn btn-outline-secondary d-none" onclick="resetUnsavedChanges()" {{ $isLocked ? 'disabled' : '' }}>
                                <i class="ti tabler-refresh me-1"></i>Discard Changes
                            </button>
                            <button type="submit" id="saSaveSubmitBtn" class="btn btn-primary px-4 fw-semibold" {{ $isLocked ? 'disabled' : '' }}>
                                <i class="icon-base ti {{ $isLocked ? 'tabler-lock' : 'tabler-device-floppy' }} me-1"></i>
                                <span id="saSaveBtnLabel">{{ $isLocked ? 'Attendance Locked' : 'Save Attendance' }}</span>
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </form>
    @else
        <div class="card" style="border-radius: 1rem;">
            <div class="card-body p-0">
                <x-empty-state
                    icon="user-off"
                    color="primary"
                    title="No Active Staff Found"
                    :description="$type
                        ? 'No active staff members matched the selected staff type filter. Try switching to All Staff Types.'
                        : 'Add active staff profiles first to start marking daily staff attendance.'"
                />
            </div>
        </div>
    @endif

</div>

@push('scripts')
<script>
(function() {
    const SA_STATUSES = ['present', 'absent', 'late', 'half_day', 'leave', 'holiday'];
    const SA_MUTED_TIME_STATUSES = ['absent', 'leave', 'holiday'];
    const SA_STATUS_LABELS = {
        present: 'Present',
        absent: 'Absent',
        late: 'Late',
        half_day: 'Half Day',
        leave: 'Leave',
        holiday: 'Holiday',
    };
    const SA_INIT_MARKED = {{ $markedCount }};
    const SA_IS_LOCKED = {{ $isLocked ? 'true' : 'false' }};
    const SA_REQUIRES_HOLIDAY_CONFIRM = {{ $requiresHolidayConfirm ? 'true' : 'false' }};
    const SA_DAY_WARNING_LABEL = @js($isSunday ? 'Sunday (Weekly Off)' : 'School Holiday');

    let activeQuickFilter = 'all';
    let activeStatusFilter = '';
    let activeDepartment = '';
    let searchQuery = '';

    function getRows() {
        return Array.from(document.querySelectorAll('#saStaffTableBody .sa-row'));
    }

    function getVisibleRows() {
        return getRows().filter(row => !row.classList.contains('d-none'));
    }

    function formatDuration(inStr, outStr) {
        if (!inStr || !outStr) return '';
        const [inH, inM] = inStr.split(':').map(Number);
        const [outH, outM] = outStr.split(':').map(Number);
        if ([inH, inM, outH, outM].some(Number.isNaN)) return '';
        const diff = (outH * 60 + outM) - (inH * 60 + inM);
        if (diff <= 0) return '';
        const h = Math.floor(diff / 60);
        const m = diff % 60;
        return `${h}h ${String(m).padStart(2, '0')}m`;
    }

    function updateRowDuration(row) {
        const staffId = row.dataset.staff;
        const inInput = row.querySelector('.sa-in-time');
        const outInput = row.querySelector('.sa-out-time');
        const slot = row.querySelector(`[data-duration-for="${staffId}"]`);
        if (!slot) return;

        // Sync clear button visibility
        if (inInput) inInput.closest('.sa-time-field')?.classList.toggle('has-value', Boolean(inInput.value));
        if (outInput) outInput.closest('.sa-time-field')?.classList.toggle('has-value', Boolean(outInput.value));

        const dur = formatDuration(inInput?.value || '', outInput?.value || '');
        if (dur) {
            slot.innerHTML = `<span class="sa-duration-chip"><i class="ti tabler-clock" style="font-size:10px"></i> ${dur}</span>`;
        } else {
            slot.innerHTML = '';
        }
    }

    function isRowModified(row) {
        const status = row.dataset.currentStatus || '';
        const inVal = row.querySelector('.sa-in-time')?.value || '';
        const outVal = row.querySelector('.sa-out-time')?.value || '';
        const remarksVal = row.querySelector('.sa-remark-input')?.value || '';

        return (
            status !== (row.dataset.initialStatus || '') ||
            inVal !== (row.dataset.initialIn || '') ||
            outVal !== (row.dataset.initialOut || '') ||
            remarksVal !== (row.dataset.initialRemarks || '')
        );
    }

    function updateRowBadgeAndDirty(row) {
        const badge = row.querySelector('[data-saved-badge]');
        if (badge) {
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
    }

    function refreshLiveMetrics() {
        const rows = getRows();
        if (rows.length === 0) return;

        const counts = { present: 0, absent: 0, late: 0, half_day: 0, leave: 0, holiday: 0 };
        let modifiedCount = 0;

        rows.forEach(row => {
            const status = row.dataset.currentStatus || 'present';
            if (counts[status] !== undefined) counts[status]++;
            if (isRowModified(row)) modifiedCount++;
            updateRowBadgeAndDirty(row);
        });

        const total = rows.length;

        // Update summary strip numbers + distribution bar
        SA_STATUSES.forEach(status => {
            const el = document.querySelector(`[data-live-count="${status}"]`);
            if (el) el.textContent = counts[status];

            const seg = document.querySelector(`[data-dist-seg="${status}"]`);
            if (seg) {
                const pct = total > 0 ? (counts[status] / total) * 100 : 0;
                seg.style.width = `${pct.toFixed(2)}%`;
                seg.title = `${SA_STATUS_LABELS[status]}: ${counts[status]} (${pct.toFixed(0)}%)`;
            }
        });

        // Attendance rate: (present + late + 0.5*half_day) over (total - holiday)
        const workingHeadcount = Math.max(0, total - counts.holiday);
        const rateEl = document.getElementById('saAttendanceRateText');
        if (rateEl) {
            if (workingHeadcount === 0) {
                rateEl.textContent = 'Holiday';
            } else {
                const effectivePresent = counts.present + counts.late + (counts.half_day * 0.5);
                const rate = Math.round((effectivePresent / workingHeadcount) * 100);
                rateEl.textContent = `${rate}%`;
            }
        }

        // Footer summary & dirty bar
        const footerSummary = document.getElementById('saFooterSummaryText');
        if (footerSummary) {
            const parts = SA_STATUSES
                .filter(s => counts[s] > 0)
                .map(s => `${counts[s]} ${SA_STATUS_LABELS[s]}`);
            footerSummary.textContent = parts.join(' · ');
        }

        const dirtyBadge = document.getElementById('saDirtyBadge');
        const dirtyText = document.getElementById('saDirtyText');
        const resetBtn = document.getElementById('saResetChangesBtn');

        if (dirtyBadge && dirtyText) {
            if (SA_IS_LOCKED) {
                dirtyBadge.className = 'sa-dirty-pill is-locked';
                dirtyText.textContent = 'Record Locked · Read-Only';
                resetBtn?.classList.add('d-none');
            } else if (modifiedCount > 0) {
                dirtyBadge.className = 'sa-dirty-pill is-dirty';
                dirtyText.textContent = `${modifiedCount} unsaved ${modifiedCount === 1 ? 'change' : 'changes'}`;
                resetBtn?.classList.remove('d-none');
            } else if (SA_INIT_MARKED === 0) {
                dirtyBadge.className = 'sa-dirty-pill is-dirty';
                dirtyText.textContent = 'Not yet saved for this date';
                resetBtn?.classList.add('d-none');
            } else {
                dirtyBadge.className = 'sa-dirty-pill is-clean';
                dirtyText.textContent = 'All changes saved';
                resetBtn?.classList.add('d-none');
            }
        }
    }

    function applyRowFilters() {
        const rows = getRows();
        let visibleCount = 0;

        rows.forEach(row => {
            const matchesSearch = !searchQuery || (row.dataset.search || '').includes(searchQuery);
            const matchesDept = !activeDepartment || (row.dataset.department || '') === activeDepartment;
            const matchesStatus = !activeStatusFilter || (row.dataset.currentStatus || '') === activeStatusFilter;

            let matchesQuick = true;
            if (activeQuickFilter === 'unmarked') {
                matchesQuick = row.dataset.isSaved === '0';
            } else if (activeQuickFilter === 'approved_leave') {
                matchesQuick = row.dataset.hasApprovedLeave === '1';
            }

            const visible = matchesSearch && matchesDept && matchesStatus && matchesQuick;
            row.classList.toggle('d-none', !visible);

            if (visible) {
                visibleCount++;
                const idxCell = row.querySelector('.sa-row-index');
                if (idxCell) idxCell.textContent = visibleCount;
            }
        });

        const visibleEl = document.getElementById('saVisibleCount');
        if (visibleEl) visibleEl.textContent = visibleCount;

        const emptyState = document.getElementById('saEmptyFilterState');
        if (emptyState) emptyState.classList.toggle('d-none', visibleCount > 0 || rows.length === 0);

        const isFiltered = Boolean(searchQuery || activeDepartment || activeStatusFilter || activeQuickFilter !== 'all');
        const scopeHint = document.getElementById('saBulkScopeHint');
        if (scopeHint) {
            scopeHint.classList.toggle('d-none', !isFiltered);
            scopeHint.textContent = `Applies to ${visibleCount} visible`;
        }
    }

    window.handleStatusChange = function(staffId, status) {
        if (SA_IS_LOCKED) return;
        const row = document.querySelector(`.sa-row[data-staff="${staffId}"]`);
        if (!row) return;
        row.dataset.currentStatus = status;

        const timesCell = row.querySelector('.sa-times-cell');
        if (timesCell) {
            timesCell.classList.toggle('sa-times-muted', SA_MUTED_TIME_STATUSES.includes(status));
        }

        refreshLiveMetrics();
        if (activeStatusFilter) {
            applyRowFilters();
        }
    };

    window.markAllStaff = function(status) {
        if (SA_IS_LOCKED) return;
        const targetRows = getVisibleRows();
        targetRows.forEach(row => {
            const staffId = row.dataset.staff;
            const radio = row.querySelector(`.staff-radio[data-status="${status}"]`);
            if (radio) {
                radio.checked = true;
                row.dataset.currentStatus = status;
                const timesCell = row.querySelector('.sa-times-cell');
                if (timesCell) {
                    timesCell.classList.toggle('sa-times-muted', SA_MUTED_TIME_STATUSES.includes(status));
                }
            }
        });
        refreshLiveMetrics();
        if (activeStatusFilter) {
            applyRowFilters();
        }
    };

    window.setBulkTimeInputs = function(inVal, outVal) {
        if (SA_IS_LOCKED) return;
        const inEl = document.getElementById('saBulkInTime');
        const outEl = document.getElementById('saBulkOutTime');
        if (inEl?._flatpickr) inEl._flatpickr.setDate(inVal, true);
        else if (inEl) inEl.value = inVal;

        if (outEl?._flatpickr) outEl._flatpickr.setDate(outVal, true);
        else if (outEl) outEl.value = outVal;
    };

    window.applyBulkTimes = function() {
        if (SA_IS_LOCKED) return;
        const inVal = document.getElementById('saBulkInTime')?.value || '';
        const outVal = document.getElementById('saBulkOutTime')?.value || '';
        const onlyEmpty = document.getElementById('saBulkOnlyEmpty')?.checked ?? true;

        getVisibleRows().forEach(row => {
            const status = row.dataset.currentStatus;
            if (!['present', 'late'].includes(status)) return;

            const inInput = row.querySelector('.sa-in-time');
            const outInput = row.querySelector('.sa-out-time');

            if (inVal && inInput && (!onlyEmpty || !inInput.value)) {
                if (inInput._flatpickr) inInput._flatpickr.setDate(inVal, true);
                else inInput.value = inVal;
            }
            if (outVal && outInput && (!onlyEmpty || !outInput.value)) {
                if (outInput._flatpickr) outInput._flatpickr.setDate(outVal, true);
                else outInput.value = outVal;
            }
            updateRowDuration(row);
        });

        refreshLiveMetrics();
    };

    window.clearVisibleTimes = function() {
        if (SA_IS_LOCKED) return;
        getVisibleRows().forEach(row => {
            [row.querySelector('.sa-in-time'), row.querySelector('.sa-out-time')].forEach(input => {
                if (!input) return;
                if (input._flatpickr) input._flatpickr.clear();
                else input.value = '';
            });
            updateRowDuration(row);
        });
        refreshLiveMetrics();
    };

    window.clearStaffTime = function(btn) {
        if (SA_IS_LOCKED) return;
        const field = btn.closest('.sa-time-field');
        const input = field?.querySelector('.flatpickr-time');
        const row = btn.closest('.sa-row');
        if (!input) return;

        if (input._flatpickr) input._flatpickr.clear();
        else input.value = '';

        if (row) updateRowDuration(row);
        refreshLiveMetrics();
    };

    window.setStaffRemark = function(staffId, text) {
        if (SA_IS_LOCKED) return;
        const row = document.querySelector(`.sa-row[data-staff="${staffId}"]`);
        const input = row?.querySelector('.sa-remark-input');
        if (!input) return;
        input.value = text;
        refreshLiveMetrics();
    };

    window.resetUnsavedChanges = function() {
        if (SA_IS_LOCKED) return;
        getRows().forEach(row => {
            const initStatus = row.dataset.initialStatus;
            const initIn = row.dataset.initialIn || '';
            const initOut = row.dataset.initialOut || '';
            const initRemarks = row.dataset.initialRemarks || '';

            const radio = row.querySelector(`.staff-radio[data-status="${initStatus}"]`);
            if (radio) radio.checked = true;
            row.dataset.currentStatus = initStatus;

            const timesCell = row.querySelector('.sa-times-cell');
            if (timesCell) {
                timesCell.classList.toggle('sa-times-muted', SA_MUTED_TIME_STATUSES.includes(initStatus));
            }

            const inInput = row.querySelector('.sa-in-time');
            const outInput = row.querySelector('.sa-out-time');
            if (inInput) {
                if (inInput._flatpickr) {
                    initIn ? inInput._flatpickr.setDate(initIn, true) : inInput._flatpickr.clear();
                } else {
                    inInput.value = initIn;
                }
            }
            if (outInput) {
                if (outInput._flatpickr) {
                    initOut ? outInput._flatpickr.setDate(initOut, true) : outInput._flatpickr.clear();
                } else {
                    outInput.value = initOut;
                }
            }

            const remarksInput = row.querySelector('.sa-remark-input');
            if (remarksInput) remarksInput.value = initRemarks;

            updateRowDuration(row);
        });

        refreshLiveMetrics();
        applyRowFilters();
    };

    window.clearAllFilters = function() {
        searchQuery = '';
        activeDepartment = '';
        activeStatusFilter = '';
        activeQuickFilter = 'all';

        const searchEl = document.getElementById('saSearchInput');
        if (searchEl) searchEl.value = '';
        document.getElementById('saSearchClear')?.classList.remove('show');

        const deptEl = document.getElementById('saDepartmentFilter');
        if (deptEl) deptEl.value = '';

        document.querySelectorAll('[data-status-filter]').forEach(c => c.classList.remove('is-active'));
        document.getElementById('saActiveStatusFilterBadge')?.classList.add('d-none');
        document.getElementById('saActiveStatusFilterBadge')?.classList.remove('d-inline-flex');

        document.querySelectorAll('[data-quick-filter]').forEach(chip => {
            chip.classList.toggle('active', chip.dataset.quickFilter === 'all');
        });

        applyRowFilters();
    };

    document.addEventListener('DOMContentLoaded', function() {
        // Date filter — auto submit
        flatpickr('#staffAttDate', {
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
                document.getElementById('staffFilterForm')
                    .querySelector('[name="date"]').value = dateStr;
                document.getElementById('staffFilterForm').submit();
            },
        });

        if (!SA_IS_LOCKED) {
            // Bulk time pickers
            document.querySelectorAll('.flatpickr-bulk-time').forEach(function(el) {
                flatpickr(el, {
                    enableTime: true,
                    noCalendar: true,
                    dateFormat: 'H:i',
                    altInput: true,
                    altFormat: 'h:i K',
                    allowInput: false,
                    time_24hr: false,
                    minuteIncrement: 5,
                    defaultDate: el.value || null,
                });
            });

            // Row time pickers
            document.querySelectorAll('.flatpickr-time').forEach(function(el) {
                flatpickr(el, {
                    enableTime: true,
                    noCalendar: true,
                    dateFormat: 'H:i',
                    altInput: true,
                    altFormat: 'h:i K',
                    allowInput: false,
                    time_24hr: false,
                    minuteIncrement: 5,
                    defaultDate: el.value || null,
                    onChange: function() {
                        const row = el.closest('.sa-row');
                        if (row) updateRowDuration(row);
                        refreshLiveMetrics();
                    },
                });
            });
        }

        // Remark change listeners
        document.querySelectorAll('.sa-remark-input').forEach(input => {
            input.addEventListener('input', refreshLiveMetrics);
        });

        // Search input + '/' shortcut
        const searchInput = document.getElementById('saSearchInput');
        const searchClear = document.getElementById('saSearchClear');

        if (searchInput) {
            searchInput.addEventListener('input', function() {
                searchQuery = this.value.trim().toLowerCase();
                searchClear?.classList.toggle('show', searchQuery.length > 0);
                applyRowFilters();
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
                applyRowFilters();
                searchInput?.focus();
            });
        }

        // Department quick filter
        document.getElementById('saDepartmentFilter')?.addEventListener('change', function() {
            activeDepartment = this.value;
            applyRowFilters();
        });

        // Quick filter chips
        document.querySelectorAll('[data-quick-filter]').forEach(chip => {
            chip.addEventListener('click', function() {
                activeQuickFilter = this.dataset.quickFilter;
                document.querySelectorAll('[data-quick-filter]').forEach(c => c.classList.remove('active'));
                this.classList.add('active');
                applyRowFilters();
            });
        });

        // Summary card click-to-filter
        const activeFilterBadge = document.getElementById('saActiveStatusFilterBadge');
        const activeFilterLabel = document.getElementById('saActiveStatusFilterLabel');

        function toggleStatusCardFilter(status) {
            activeStatusFilter = activeStatusFilter === status ? '' : status;
            document.querySelectorAll('[data-status-filter]').forEach(card => {
                card.classList.toggle('is-active', card.dataset.statusFilter === activeStatusFilter);
            });

            if (activeStatusFilter && activeFilterBadge && activeFilterLabel) {
                activeFilterLabel.textContent = `Filtered: ${SA_STATUS_LABELS[activeStatusFilter]}`;
                activeFilterBadge.classList.remove('d-none');
                activeFilterBadge.classList.add('d-inline-flex');
            } else if (activeFilterBadge) {
                activeFilterBadge.classList.add('d-none');
                activeFilterBadge.classList.remove('d-inline-flex');
            }
            applyRowFilters();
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

        // Submit loading state + Sunday/Holiday guard
        const saForm = document.getElementById('staffAttendanceForm');
        saForm?.addEventListener('submit', function(e) {
            if (SA_IS_LOCKED) {
                e.preventDefault();
                return;
            }

            const hasWorkingEntries = getRows().some(row => (row.dataset.currentStatus || 'present') !== 'holiday');
            if (SA_REQUIRES_HOLIDAY_CONFIRM && hasWorkingEntries) {
                const confirmBox = document.getElementById('saConfirmHolidayCheckbox');
                if (confirmBox && !confirmBox.checked) {
                    e.preventDefault();
                    const proceedSubmit = () => {
                        confirmBox.checked = true;
                        const btn = document.getElementById('saSaveSubmitBtn');
                        const lbl = document.getElementById('saSaveBtnLabel');
                        if (btn && lbl) {
                            btn.disabled = true;
                            lbl.textContent = 'Saving...';
                        }
                        saForm.submit();
                    };

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'warning',
                            title: `${SA_DAY_WARNING_LABEL} Warning`,
                            text: `The selected date is a ${SA_DAY_WARNING_LABEL}. Are you sure you want to submit non-holiday staff attendance?`,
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
                    } else if (window.confirm(`The selected date is a ${SA_DAY_WARNING_LABEL}. Do you still want to submit staff attendance?`)) {
                        proceedSubmit();
                    }
                    return;
                }
            }

            const btn = document.getElementById('saSaveSubmitBtn');
            const lbl = document.getElementById('saSaveBtnLabel');
            if (btn && lbl) {
                btn.disabled = true;
                lbl.textContent = 'Saving...';
            }
        });

        // Initial compute
        getRows().forEach(updateRowDuration);
        refreshLiveMetrics();
    });
})();
</script>
@endpush

@endsection
