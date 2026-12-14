@extends('layouts.tenant')

@section('title', 'Leave Application #' . $leave->id)

@section('page-style')
<style>
    .leave-hero-banner {
        background: linear-gradient(135deg, #d6336c 0%, #e14f82 52%, #f06595 100%);
        border: none;
        border-radius: var(--app-radius-xl, 1rem);
        overflow: hidden;
        position: relative;
        color: #fff;
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.16), var(--app-shadow-card);
    }
    .leave-hero-banner .hero-circle-1 {
        position: absolute;
        width: 240px;
        height: 240px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.09);
        top: -70px;
        right: -50px;
        pointer-events: none;
    }
    .leave-hero-banner .hero-circle-2 {
        position: absolute;
        width: 150px;
        height: 150px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.06);
        bottom: -45px;
        left: 36px;
        pointer-events: none;
    }
    .leave-hero-back {
        background: rgba(255, 255, 255, 0.2);
        border: 1px solid rgba(255, 255, 255, 0.32);
        color: #fff;
        backdrop-filter: blur(6px);
        transition: var(--app-transition-fast);
    }
    .leave-hero-back:hover {
        background: rgba(255, 255, 255, 0.3);
        color: #fff;
        transform: translateX(-2px);
    }

    .leave-metric-tile {
        background: var(--app-surface-subtle, rgba(67, 89, 113, 0.04));
        border: 1px solid var(--app-border-subtle, rgba(67, 89, 113, 0.12));
        border-radius: var(--app-radius-lg, 0.75rem);
        padding: 1rem 1.1rem;
        height: 100%;
    }
    .leave-metric-label {
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        color: var(--bs-secondary-color, #8592a3);
        margin-bottom: 0.35rem;
    }

    .leave-reason-box {
        background: var(--app-surface-subtle, rgba(67, 89, 113, 0.04));
        border: 1px solid var(--app-border-subtle, rgba(67, 89, 113, 0.12));
        border-radius: var(--app-radius-lg, 0.75rem);
        padding: 1rem 1.25rem;
        line-height: 1.7;
        white-space: pre-line;
        word-break: break-word;
    }

    .leave-doc-card {
        background: var(--app-surface-subtle);
        border: 1px solid var(--app-border-subtle);
        border-radius: var(--app-radius-lg, 0.75rem);
        padding: 0.85rem 1rem;
    }
    .leave-doc-preview-img {
        width: 64px;
        height: 64px;
        object-fit: cover;
        border-radius: 0.55rem;
        border: 1px solid var(--app-border-subtle);
        cursor: zoom-in;
        transition: var(--app-transition-fast);
    }
    .leave-doc-preview-img:hover {
        transform: scale(1.04);
    }

    .leave-meta-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.75rem;
        padding: 0.55rem 0;
        border-bottom: 1px solid var(--app-border-subtle);
        font-size: 0.85rem;
    }
    .leave-meta-row:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }

    /* Ensure timeline indicators sit crisply on card background with generous spacing */
    .leave-timeline {
        list-style: none;
        padding-inline-start: 1.25rem !important;
        margin-bottom: 0;
    }
    .leave-timeline .timeline-item {
        position: relative;
        padding-inline-start: 2rem !important;
        padding-bottom: 1.35rem;
    }
    .leave-timeline .timeline-item:last-child {
        border-inline-start-color: transparent;
        padding-bottom: 0;
    }
    .leave-timeline .timeline-item.timeline-item-transparent .timeline-event {
        inset-block-start: 0;
        padding-block: 0.2rem 0;
        min-block-size: auto;
    }
    .leave-timeline .timeline-indicator {
        position: absolute;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        inline-size: 2rem;
        block-size: 2rem;
        inset-inline-start: -1rem;
        inset-block-start: 0;
        box-shadow: 0 0 0 5px var(--app-surface-bg, var(--bs-paper-bg));
    }

    @media print {
        #layout-menu,
        #layout-navbar,
        .leave-no-print {
            display: none !important;
        }
        .layout-page {
            padding-left: 0 !important;
            padding-top: 0 !important;
        }
        .content-wrapper,
        .container-xxl {
            padding: 0 !important;
            margin: 0 !important;
            max-width: 100% !important;
        }
        .leave-hero-banner {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }
</style>
@endsection

@section('content')
@php
    use Illuminate\Support\Facades\Storage;

    $authUser = auth('tenant')->user();
    $isStudentPortal = $authUser?->isStudent() && isset($studentProfile) && $studentProfile;

    $canApprove = $canApprove ?? (
        $leave->isPending() && (
            $authUser?->isSchoolAdmin() ||
            ($authUser?->isStaff() && $authUser->hasPermission('can_approve_student_leave') && $leave->applicant_type === 'student')
        )
    );
    $canCancel = $canCancel ?? ($authUser ? $leave->canBeCancelledBy($authUser) : false);
    $canViewApplicantProfile = $canViewApplicantProfile ?? false;
    $typeUsedDays = $typeUsedDays ?? 0;
    $totalApprovedDaysThisYear = $totalApprovedDaysThisYear ?? 0;

    $profile = $leave->applicant_type === 'student' ? $leave->studentProfile : $leave->staffProfile;
    $applicantPhoto = $profile?->photo ? Storage::url($profile->photo) : null;
    $applicantName = $leave->applicantName();

    $statusIcon = match($leave->status) {
        'pending'  => 'tabler-clock',
        'approved' => 'tabler-calendar-check',
        'rejected' => 'tabler-calendar-x',
        default    => 'tabler-ban',
    };

    $cardClass = $isStudentPortal ? 'card stu-card mb-4' : 'card app-card mb-4';
    $sidebarCardClass = $isStudentPortal ? 'card stu-card' : 'card app-card';

    $docUrl = $leave->document_path ? Storage::url($leave->document_path) : null;
    $docExt = $leave->document_path ? strtolower(pathinfo($leave->document_path, PATHINFO_EXTENSION)) : null;
    $docIsImage = in_array($docExt, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
    $docFileName = $leave->document_path ? basename($leave->document_path) : null;

    $maxQuota = (int) ($leave->leaveType?->max_days_per_year ?? 0);
    $quotaPct = $maxQuota > 0 ? min(100, (int) round(($typeUsedDays / $maxQuota) * 100)) : 0;
    $quotaBarColor = $quotaPct >= 90 ? 'danger' : ($quotaPct >= 65 ? 'warning' : 'primary');

    $today = now()->startOfDay();
    $leavePhase = null;
    if ($leave->isApproved()) {
        if ($today->lt($leave->from_date->startOfDay())) {
            $leavePhase = ['label' => 'Upcoming', 'color' => 'info', 'desc' => 'Starts in ' . $today->diffInDays($leave->from_date->startOfDay()) . ' ' . Str::plural('day', $today->diffInDays($leave->from_date->startOfDay()))];
        } elseif ($today->gt($leave->to_date->startOfDay())) {
            $leavePhase = ['label' => 'Completed', 'color' => 'secondary', 'desc' => 'Leave period has ended'];
        } else {
            $leavePhase = ['label' => 'Active Today', 'color' => 'success', 'desc' => 'Currently on approved leave'];
        }
    }
@endphp

<div class="{{ $isStudentPortal ? 'stu-portal' : '' }}">

    @if($isStudentPortal)
        @include('tenant.students.partials.portal-header', ['student' => $studentProfile, 'activeYear' => $activeYear ?? null])

        <div class="card stu-card mb-4">
            <div class="card-body py-3 px-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <a href="{{ route('tenant.leave.index') }}"
                       class="btn btn-icon btn-label-secondary rounded-circle flex-shrink-0 leave-no-print"
                       title="Back to Leave Portal">
                        <i class="icon-base ti tabler-arrow-left fs-5"></i>
                    </a>
                    <div>
                        <h5 class="mb-0 fw-bold text-heading">Leave Application #{{ $leave->id }}</h5>
                        <p class="mb-0 text-muted small">
                            {{ $leave->from_date->format('d M Y') }} &rarr; {{ $leave->to_date->format('d M Y') }}
                            · {{ $leave->total_days }} {{ Str::plural('day', $leave->total_days) }}
                        </p>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary rounded-pill px-3 leave-no-print">
                        <i class="icon-base ti tabler-printer me-1"></i> Print
                    </button>
                    <span class="badge bg-label-{{ $leave->statusColor() }} fs-6 px-3 py-2 fw-bold rounded-pill">
                        <i class="icon-base ti {{ $statusIcon }} me-1"></i>
                        {{ $leave->statusLabel() }}
                    </span>
                </div>
            </div>
        </div>
    @else
        {{-- Breadcrumb --}}
        <nav aria-label="breadcrumb" class="mb-3 leave-no-print">
            <ol class="breadcrumb breadcrumb-style1 mb-0">
                <li class="breadcrumb-item"><a href="{{ route($authUser->getDashboardRoute()) }}">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('tenant.leave.index') }}">Leave Management</a></li>
                <li class="breadcrumb-item active">Application #{{ $leave->id }}</li>
            </ol>
        </nav>

        {{-- Hero Banner --}}
        <div class="card mb-4 leave-hero-banner">
            <span class="hero-circle-1"></span>
            <span class="hero-circle-2"></span>
            <div class="card-body py-4 px-4 position-relative" style="z-index: 1;">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <a href="{{ route('tenant.leave.index') }}"
                           class="btn btn-icon rounded-circle flex-shrink-0 leave-hero-back leave-no-print"
                           title="Back to Leave Management">
                            <i class="icon-base ti tabler-arrow-left fs-5"></i>
                        </a>
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                                <span class="app-hero-pill">
                                    <i class="ti tabler-file-description" style="font-size: 0.85rem;"></i>
                                    Application #{{ $leave->id }}
                                </span>
                                <span class="app-hero-pill">
                                    {{ ucfirst($leave->applicant_type) }}
                                </span>
                                @if($leave->applied_by_parent)
                                    <span class="app-hero-pill">Applied by Parent</span>
                                @endif
                            </div>
                            <h4 class="mb-1 text-white fw-bold">{{ $applicantName }}</h4>
                            <p class="mb-0 app-hero-subtitle">
                                {{ $leave->leaveType?->name ?? 'Leave' }}
                                · {{ $leave->from_date->format('d M Y') }} &rarr; {{ $leave->to_date->format('d M Y') }}
                                ({{ $leave->total_days }} {{ Str::plural('day', $leave->total_days) }})
                            </p>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 ms-md-auto flex-shrink-0 flex-wrap">
                        <button type="button"
                                onclick="window.print()"
                                class="btn btn-sm fw-semibold px-3 leave-no-print"
                                style="background: rgba(255,255,255,0.18); border: 1px solid rgba(255,255,255,0.3); color: #fff; border-radius: 0.65rem;">
                            <i class="ti tabler-printer me-1"></i> Print
                        </button>
                        <span class="badge bg-white text-{{ $leave->statusColor() }} fs-6 px-3 py-2 fw-bold shadow-sm" style="border-radius: 0.75rem;">
                            <i class="icon-base ti {{ $statusIcon }} me-1"></i>
                            {{ $leave->statusLabel() }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Flash Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible mb-4 leave-no-print">
            <i class="icon-base ti tabler-circle-check me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if($errors->has('error'))
        <div class="alert alert-danger alert-dismissible mb-4 leave-no-print">
            <i class="icon-base ti tabler-alert-circle me-2"></i>{{ $errors->first('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Contextual Status Callout --}}
    @if($leave->isPending())
        <div class="card app-card mb-4 border-start border-4 border-warning">
            <div class="card-body py-3 px-4 d-flex align-items-center justify-content-between gap-3 flex-wrap">
                <div class="d-flex align-items-center gap-3">
                    <span class="avatar avatar-sm flex-shrink-0">
                        <span class="avatar-initial rounded bg-label-warning">
                            <i class="icon-base ti tabler-hourglass-high"></i>
                        </span>
                    </span>
                    <div>
                        <h6 class="mb-0 fw-bold text-heading">Pending Review</h6>
                        <small class="text-muted">
                            @if($leave->applicant_type === 'student')
                                Waiting for approval from the Class Teacher or School Administrator.
                            @else
                                Waiting for approval from the School Administrator.
                            @endif
                        </small>
                    </div>
                </div>
                <span class="badge bg-label-warning rounded-pill">Submitted {{ $leave->created_at->diffForHumans() }}</span>
            </div>
        </div>
    @elseif($leave->isApproved())
        <div class="card app-card mb-4 border-start border-4 border-success">
            <div class="card-body py-3 px-4 d-flex align-items-center justify-content-between gap-3 flex-wrap">
                <div class="d-flex align-items-center gap-3">
                    <span class="avatar avatar-sm flex-shrink-0">
                        <span class="avatar-initial rounded bg-label-success">
                            <i class="icon-base ti tabler-circle-check"></i>
                        </span>
                    </span>
                    <div>
                        <h6 class="mb-0 fw-bold text-heading">Leave Approved</h6>
                        <small class="text-muted">
                            Approved by <strong>{{ $leave->reviewer?->name ?? 'Administrator' }}</strong>
                            @if($leave->reviewed_at) on {{ $leave->reviewed_at->format('d M Y, h:i A') }} @endif
                        </small>
                    </div>
                </div>
                @if($leavePhase)
                    <span class="badge bg-label-{{ $leavePhase['color'] }} rounded-pill">{{ $leavePhase['label'] }}</span>
                @endif
            </div>
        </div>
    @elseif($leave->status === 'rejected')
        <div class="card app-card mb-4 border-start border-4 border-danger">
            <div class="card-body py-3 px-4">
                <div class="d-flex align-items-start gap-3">
                    <span class="avatar avatar-sm flex-shrink-0 mt-1">
                        <span class="avatar-initial rounded bg-label-danger">
                            <i class="icon-base ti tabler-circle-x"></i>
                        </span>
                    </span>
                    <div class="flex-grow-1">
                        <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-1">
                            <h6 class="mb-0 fw-bold text-danger">Application Rejected</h6>
                            <small class="text-muted">
                                Reviewed by <strong>{{ $leave->reviewer?->name ?? 'Reviewer' }}</strong>
                                @if($leave->reviewed_at) · {{ $leave->reviewed_at->format('d M Y, h:i A') }} @endif
                            </small>
                        </div>
                        @if($leave->rejection_reason)
                            <p class="mb-0 text-heading small" style="white-space: pre-line;">{{ $leave->rejection_reason }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="card app-card mb-4 border-start border-4 border-secondary">
            <div class="card-body py-3 px-4 d-flex align-items-center gap-3">
                <span class="avatar avatar-sm flex-shrink-0">
                    <span class="avatar-initial rounded bg-label-secondary">
                        <i class="icon-base ti tabler-ban"></i>
                    </span>
                </span>
                <div>
                    <h6 class="mb-0 fw-bold text-heading">Application Cancelled</h6>
                    <small class="text-muted">This leave request was withdrawn by {{ $leave->user?->name ?? 'the applicant' }}.</small>
                </div>
            </div>
        </div>
    @endif

    <div class="row g-4 align-items-start">

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- LEFT: Application Details & Actions --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <div class="col-lg-8">

            {{-- Unified Applicant + Leave Summary Card --}}
            <div class="{{ $cardClass }}">
                <div class="card-header app-card-header-bordered d-flex align-items-center justify-content-between gap-3 flex-wrap">
                    <div class="d-flex align-items-center gap-3 min-w-0">
                        <x-avatar
                            :src="$applicantPhoto"
                            :name="$applicantName"
                            size="lg"
                            :color="$leave->applicant_type === 'student' ? 'info' : 'warning'"
                        />
                        <div class="min-w-0">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <h5 class="mb-0 fw-bold text-heading">{{ $applicantName }}</h5>
                                @if($leave->applicant_type === 'student')
                                    @if($leave->applied_by_parent)
                                        <span class="badge bg-label-secondary rounded-pill">
                                            <i class="icon-base ti tabler-users me-1"></i>Applied by Parent
                                        </span>
                                    @else
                                        <span class="badge bg-label-info rounded-pill">
                                            <i class="icon-base ti tabler-user me-1"></i>Applied by Student
                                        </span>
                                    @endif
                                @else
                                    <span class="badge bg-label-warning rounded-pill">
                                        <i class="icon-base ti tabler-briefcase me-1"></i>Staff Leave
                                    </span>
                                @endif
                            </div>

                            <p class="text-muted small mb-0 mt-1">
                                @if($leave->applicant_type === 'student')
                                    <i class="icon-base ti tabler-school me-1"></i>
                                    {{ trim(($profile?->class?->name ?? 'Class N/A') . ' ' . ($profile?->section?->name ?? '')) }}
                                    @if($profile?->admission_number) · Adm: <strong>{{ $profile->admission_number }}</strong> @endif
                                @else
                                    <i class="icon-base ti tabler-id-badge me-1"></i>
                                    {{ $profile?->designation ?: ucfirst(str_replace('_', ' ', $profile?->staff_type ?? 'Staff')) }}
                                    @if($profile?->department) · {{ $profile->department }} @endif
                                    @if($profile?->employee_code) · {{ $profile->employee_code }} @endif
                                @endif
                            </p>
                        </div>
                    </div>

                    @if($canViewApplicantProfile && $profile)
                        <a href="{{ $leave->applicant_type === 'student' ? route('tenant.students.show', $profile) : route('tenant.staff.show', $profile) }}"
                           class="btn btn-sm btn-outline-primary rounded-pill leave-no-print">
                            <i class="icon-base ti tabler-external-link me-1"></i>View Profile
                        </a>
                    @endif
                </div>

                <div class="card-body pt-4">
                    {{-- Key Metrics Strip --}}
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <div class="leave-metric-tile">
                                <div class="leave-metric-label">Leave Category</div>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="badge bg-label-primary fs-6">{{ $leave->leaveType?->name ?? 'Leave' }}</span>
                                </div>
                                @if($leave->leaveType?->name_hi)
                                    <small class="text-muted d-block mt-1">{{ $leave->leaveType->name_hi }}</small>
                                @endif
                            </div>
                        </div>

                        <div class="col-md-5">
                            <div class="leave-metric-tile">
                                <div class="leave-metric-label">Leave Dates</div>
                                <div class="fw-semibold text-heading">
                                    {{ $leave->from_date->format('D, d M Y') }}
                                </div>
                                <small class="text-muted d-block">
                                    @if($leave->from_date->equalTo($leave->to_date))
                                        Single day leave
                                    @else
                                        to {{ $leave->to_date->format('D, d M Y') }}
                                    @endif
                                </small>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="leave-metric-tile text-md-center">
                                <div class="leave-metric-label">Duration</div>
                                <div class="d-flex align-items-baseline justify-content-md-center gap-1">
                                    <span class="fs-3 fw-bold text-primary lh-1">{{ $leave->total_days }}</span>
                                    <span class="small text-muted fw-semibold">{{ Str::plural('day', $leave->total_days) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Reason --}}
                    <div class="mb-4">
                        <div class="leave-metric-label mb-2">
                            <i class="icon-base ti tabler-message-2 me-1 text-primary"></i>Reason for Leave
                        </div>
                        <div class="leave-reason-box text-heading">{{ trim($leave->reason) }}</div>
                    </div>

                    {{-- Supporting Document --}}
                    <div>
                        <div class="leave-metric-label mb-2">
                            <i class="icon-base ti tabler-paperclip me-1 text-primary"></i>Supporting Document
                        </div>
                        @if($docUrl)
                            <div class="leave-doc-card d-flex align-items-center justify-content-between gap-3 flex-wrap">
                                <div class="d-flex align-items-center gap-3 min-w-0">
                                    @if($docIsImage)
                                        <img src="{{ $docUrl }}"
                                             alt="Supporting document"
                                             class="leave-doc-preview-img flex-shrink-0"
                                             data-bs-toggle="modal"
                                             data-bs-target="#leaveDocPreviewModal"
                                             title="Click to enlarge">
                                    @else
                                        <span class="avatar avatar-md flex-shrink-0">
                                            <span class="avatar-initial rounded bg-label-danger">
                                                <i class="icon-base ti tabler-file-type-pdf fs-4"></i>
                                            </span>
                                        </span>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="fw-semibold mb-0 text-heading text-truncate">{{ $docFileName }}</p>
                                        <small class="text-muted text-uppercase">{{ $docExt ?: 'File' }} attachment</small>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2 leave-no-print">
                                    @if($docIsImage)
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary"
                                                data-bs-toggle="modal"
                                                data-bs-target="#leaveDocPreviewModal">
                                            <i class="icon-base ti tabler-zoom-in me-1"></i>Preview
                                        </button>
                                    @endif
                                    <a href="{{ $docUrl }}" target="_blank" class="btn btn-sm btn-primary">
                                        <i class="icon-base ti tabler-external-link me-1"></i>Open
                                    </a>
                                    <a href="{{ $docUrl }}" download class="btn btn-sm btn-outline-secondary" title="Download">
                                        <i class="icon-base ti tabler-download"></i>
                                    </a>
                                </div>
                            </div>
                        @else
                            <div class="leave-doc-card text-muted small d-flex align-items-center gap-2">
                                <i class="icon-base ti tabler-file-off"></i>
                                <span>No supporting document attached to this application.</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Review Actions (for authorized Admin / Class Teacher) --}}
            @if($canApprove)
                <div class="{{ $cardClass }} leave-no-print">
                    <div class="card-header app-card-header-bordered d-flex align-items-center justify-content-between">
                        <div>
                            <h6 class="mb-0 fw-bold text-heading">
                                <i class="icon-base ti tabler-checkup-list me-2 text-primary"></i>Review &amp; Decision
                            </h6>
                            <small class="text-muted">Approve or reject this pending leave request</small>
                        </div>
                        <span class="badge bg-label-warning rounded-pill">Action Required</span>
                    </div>
                    <div class="card-body pt-4">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <form method="POST"
                                      action="{{ route('tenant.leave.approve', $leave) }}"
                                      id="approveLeaveForm"
                                      data-no-loading="true">
                                    @csrf
                                    <button type="button"
                                            class="btn btn-success w-100 py-2 app-btn"
                                            id="approveLeaveBtn"
                                            data-applicant="{{ $applicantName }}"
                                            data-days="{{ $leave->total_days }}">
                                        <i class="icon-base ti tabler-calendar-check me-1"></i>
                                        Approve Leave
                                    </button>
                                </form>
                            </div>
                            <div class="col-sm-6">
                                <button type="button"
                                        class="btn btn-outline-danger w-100 py-2 app-btn"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#rejectSection"
                                        aria-expanded="{{ $errors->has('rejection_reason') ? 'true' : 'false' }}">
                                    <i class="icon-base ti tabler-calendar-x me-1"></i>
                                    Reject Leave
                                </button>
                            </div>
                        </div>

                        <div class="collapse @if($errors->has('rejection_reason')) show @endif mt-4 pt-3 border-top" id="rejectSection">
                            <form method="POST"
                                  action="{{ route('tenant.leave.reject', $leave) }}"
                                  id="rejectLeaveForm"
                                  data-no-loading="true">
                                @csrf
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                    <label class="form-label app-form-label mb-0" for="rejectionReasonField">
                                        Reason for Rejection <span class="required-mark">*</span>
                                    </label>
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach([
                                            'Insufficient notice',
                                            'Exam / test schedule',
                                            'Document required',
                                            'Leave limit exceeded',
                                        ] as $rejChip)
                                            <button type="button"
                                                    class="btn btn-xs btn-label-secondary rounded-pill reject-chip"
                                                    data-reason="{{ $rejChip }}">
                                                + {{ $rejChip }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>

                                <textarea name="rejection_reason"
                                          id="rejectionReasonField"
                                          class="form-control @error('rejection_reason') is-invalid @enderror"
                                          rows="3"
                                          maxlength="500"
                                          required
                                          placeholder="Explain clearly why this leave request cannot be approved...">{{ old('rejection_reason') }}</textarea>
                                <div class="d-flex justify-content-between align-items-center mt-1 mb-3">
                                    <div>
                                        @error('rejection_reason')
                                            <span class="text-danger small">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <small class="text-muted"><span id="rejectCharCount">0</span> / 500</small>
                                </div>

                                <div class="d-flex align-items-center gap-2">
                                    <button type="submit" class="btn btn-danger app-btn" id="confirmRejectBtn">
                                        <i class="icon-base ti tabler-x me-1"></i>Confirm Rejection
                                    </button>
                                    <button type="button"
                                            class="btn btn-outline-secondary app-btn"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#rejectSection">
                                        Cancel
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Cancel Application (Applicant only, while pending) --}}
            @if($canCancel)
                <div class="{{ $cardClass }} leave-no-print">
                    <div class="card-body py-3 px-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                        <div>
                            <h6 class="mb-0 fw-bold text-heading">Need to withdraw this request?</h6>
                            <small class="text-muted">You can cancel your pending application before it is reviewed.</small>
                        </div>
                        <form method="POST"
                              action="{{ route('tenant.leave.cancel', $leave) }}"
                              id="cancelLeaveForm"
                              data-no-loading="true"
                              class="flex-shrink-0">
                            @csrf
                            <button type="button"
                                    class="btn btn-outline-danger app-btn"
                                    id="cancelLeaveBtn">
                                <i class="icon-base ti tabler-ban me-1"></i>Cancel Application
                            </button>
                        </form>
                    </div>
                </div>
            @endif

        </div>

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- RIGHT: Timeline & Leave Balance / Reference --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <div class="col-lg-4 d-flex flex-column gap-4">

            {{-- Application Timeline --}}
            <div class="{{ $sidebarCardClass }}">
                <div class="card-header app-card-header-bordered">
                    <h6 class="mb-0 fw-bold text-heading">
                        <i class="icon-base ti tabler-timeline me-2 text-primary"></i>Status Timeline
                    </h6>
                </div>
                <div class="card-body pt-4">
                    <ul class="timeline leave-timeline mb-0">

                        {{-- Step 1: Submitted --}}
                        <li class="timeline-item timeline-item-transparent">
                            <span class="timeline-indicator timeline-indicator-success">
                                <i class="icon-base ti tabler-send"></i>
                            </span>
                            <div class="timeline-event">
                                <div class="timeline-header mb-1">
                                    <h6 class="mb-0 fw-semibold">Submitted</h6>
                                    <small class="text-muted">{{ $leave->created_at->format('d M Y') }}</small>
                                </div>
                                <p class="text-muted small mb-0">
                                    By {{ $leave->user?->name ?? 'Applicant' }} at {{ $leave->created_at->format('h:i A') }}.
                                </p>
                            </div>
                        </li>

                        {{-- Step 2: Review / Outcome --}}
                        <li class="timeline-item timeline-item-transparent">
                            <span class="timeline-indicator timeline-indicator-{{ $leave->statusColor() }}">
                                <i class="icon-base ti {{ $statusIcon }}"></i>
                            </span>
                            <div class="timeline-event">
                                <div class="timeline-header mb-1">
                                    <h6 class="mb-0 fw-semibold">
                                        @if($leave->isPending()) Under Review
                                        @else {{ $leave->statusLabel() }}
                                        @endif
                                    </h6>
                                    @if($leave->reviewed_at)
                                        <small class="text-muted">{{ $leave->reviewed_at->format('d M Y') }}</small>
                                    @endif
                                </div>
                                @if($leave->isPending())
                                    <p class="text-muted small mb-0">
                                        Waiting for {{ $leave->applicant_type === 'student' ? 'Class Teacher or Admin' : 'School Admin' }} decision.
                                    </p>
                                @elseif($leave->status === 'cancelled')
                                    <p class="text-muted small mb-0">Application withdrawn before review.</p>
                                @elseif($leave->reviewer)
                                    <p class="text-muted small mb-0">
                                        Reviewed by {{ $leave->reviewer->name }}
                                        @if($leave->reviewed_at) at {{ $leave->reviewed_at->format('h:i A') }} @endif.
                                    </p>
                                @endif
                            </div>
                        </li>

                        {{-- Step 3: Leave Period (if approved) --}}
                        @if($leave->isApproved())
                            <li class="timeline-item timeline-item-transparent pb-0">
                                <span class="timeline-indicator timeline-indicator-{{ $leavePhase['color'] ?? 'success' }}">
                                    <i class="icon-base ti tabler-calendar-event"></i>
                                </span>
                                <div class="timeline-event pb-0">
                                    <div class="timeline-header mb-1">
                                        <h6 class="mb-0 fw-semibold">{{ $leavePhase['label'] ?? 'Scheduled' }}</h6>
                                        <small class="text-muted">{{ $leave->from_date->format('d M') }}</small>
                                    </div>
                                    <p class="text-muted small mb-0">
                                        {{ $leavePhase['desc'] ?? ($leave->total_days . ' ' . Str::plural('day', $leave->total_days)) }}
                                    </p>
                                </div>
                            </li>
                        @endif

                    </ul>
                </div>
            </div>

            {{-- Annual Leave Usage & Reference --}}
            <div class="{{ $sidebarCardClass }}">
                <div class="card-header app-card-header-bordered">
                    <h6 class="mb-0 fw-bold text-heading">
                        <i class="icon-base ti tabler-chart-bar me-2 text-primary"></i>Annual Usage &amp; Reference
                    </h6>
                </div>
                <div class="card-body pt-3">
                    @if($maxQuota > 0)
                        <div class="p-3 rounded-3 mb-3" style="background: var(--app-surface-subtle); border: 1px solid var(--app-border-subtle);">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small fw-semibold text-heading">{{ $leave->leaveType?->name }} ({{ now()->year }})</span>
                                <span class="small fw-bold text-{{ $quotaBarColor }}">{{ $typeUsedDays }} / {{ $maxQuota }}d</span>
                            </div>
                            <div class="progress mb-2" style="height: 6px; border-radius: 99px;">
                                <div class="progress-bar bg-{{ $quotaBarColor }}" style="width: {{ $quotaPct }}%"></div>
                            </div>
                            <small class="text-muted d-block">
                                Total approved leave across all categories in {{ now()->year }}: <strong>{{ $totalApprovedDaysThisYear }} {{ Str::plural('day', $totalApprovedDaysThisYear) }}</strong>
                            </small>
                        </div>
                    @endif

                    <div class="leave-meta-row">
                        <span class="text-muted">Application ID</span>
                        <span class="fw-semibold text-heading">#{{ $leave->id }}</span>
                    </div>
                    <div class="leave-meta-row">
                        <span class="text-muted">Submitted On</span>
                        <span class="text-heading">{{ $leave->created_at->format('d M Y, h:i A') }}</span>
                    </div>
                    <div class="leave-meta-row">
                        <span class="text-muted">Submitted By</span>
                        <span class="text-heading">{{ $leave->user?->name ?? '—' }}</span>
                    </div>
                    <div class="leave-meta-row">
                        <span class="text-muted">Applicant Type</span>
                        <span class="text-capitalize text-heading">{{ $leave->applicant_type }}</span>
                    </div>
                </div>
            </div>

        </div>
    </div>

</div>

{{-- Image Document Lightbox Modal --}}
@if($docUrl && $docIsImage)
    <div class="modal fade" id="leaveDocPreviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="icon-base ti tabler-photo me-2 text-primary"></i>Supporting Document
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <img src="{{ $docUrl }}" alt="Supporting Document" class="img-fluid rounded shadow-sm" style="max-height: 70vh;">
                </div>
                <div class="modal-footer">
                    <a href="{{ $docUrl }}" download class="btn btn-outline-secondary">
                        <i class="icon-base ti tabler-download me-1"></i>Download
                    </a>
                    <a href="{{ $docUrl }}" target="_blank" class="btn btn-primary">
                        <i class="icon-base ti tabler-external-link me-1"></i>Open Full Size
                    </a>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection

@if($canApprove || $canCancel)
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    @if($canApprove)
    // ── Approve Confirmation ──────────────────────────────────────────
    const approveBtn = document.getElementById('approveLeaveBtn');
    const approveForm = document.getElementById('approveLeaveForm');
    if (approveBtn && approveForm) {
        approveBtn.addEventListener('click', function () {
            const applicant = this.dataset.applicant || 'this applicant';
            const days = this.dataset.days || '';
            Swal.fire({
                title: 'Approve Leave Application?',
                text: 'Approve ' + days + ' day(s) leave for ' + applicant + '?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, Approve',
                cancelButtonText: 'Cancel',
                customClass: {
                    confirmButton: 'btn btn-success me-2',
                    cancelButton: 'btn btn-outline-secondary'
                },
                buttonsStyling: false
            }).then((result) => {
                if (result.isConfirmed) {
                    approveBtn.disabled = true;
                    approveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Approving…';
                    approveForm.submit();
                }
            });
        });
    }

    // ── Rejection Form Counter & Quick Chips ──────────────────────────
    const rejectField = document.getElementById('rejectionReasonField');
    const rejectCharCount = document.getElementById('rejectCharCount');
    const rejectForm = document.getElementById('rejectLeaveForm');
    const confirmRejectBtn = document.getElementById('confirmRejectBtn');

    function syncRejectCount() {
        if (!rejectField || !rejectCharCount) return;
        rejectCharCount.textContent = rejectField.value.length;
    }

    if (rejectField) {
        syncRejectCount();
        rejectField.addEventListener('input', syncRejectCount);
    }

    document.querySelectorAll('.reject-chip').forEach(chip => {
        chip.addEventListener('click', function () {
            if (!rejectField) return;
            const current = rejectField.value.trim();
            const text = this.dataset.reason || '';
            rejectField.value = current ? (current + ' — ' + text) : text;
            syncRejectCount();
            rejectField.focus();
        });
    });

    rejectForm?.addEventListener('submit', function (e) {
        if (rejectField && !rejectField.value.trim()) {
            e.preventDefault();
            rejectField.focus();
            return;
        }
        if (confirmRejectBtn) {
            confirmRejectBtn.disabled = true;
            confirmRejectBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Rejecting…';
        }
    });
    @endif

    @if($canCancel)
    // ── Cancel Confirmation ───────────────────────────────────────────
    const cancelBtn = document.getElementById('cancelLeaveBtn');
    const cancelForm = document.getElementById('cancelLeaveForm');
    if (cancelBtn && cancelForm) {
        cancelBtn.addEventListener('click', function () {
            Swal.fire({
                title: 'Cancel Leave Application?',
                text: 'Are you sure you want to withdraw this application? This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, Cancel It',
                cancelButtonText: 'Keep Application',
                customClass: {
                    confirmButton: 'btn btn-danger me-2',
                    cancelButton: 'btn btn-outline-secondary'
                },
                buttonsStyling: false
            }).then((result) => {
                if (result.isConfirmed) {
                    cancelBtn.disabled = true;
                    cancelBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Cancelling…';
                    cancelForm.submit();
                }
            });
        });
    }
    @endif
});
</script>
@endpush
@endif
