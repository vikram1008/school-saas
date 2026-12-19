@extends('layouts.tenant')

@section('title', __('leave.show.title', ['id' => $leave->id]))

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
            $leavePhase = [
                'label' => __('leave.show.upcoming'),
                'color' => 'info',
                'desc' => __('leave.show.starts_in', [
                    'count' => trans_choice('leave.days', $today->diffInDays($leave->from_date->startOfDay()), [
                        'count' => $today->diffInDays($leave->from_date->startOfDay()),
                    ]),
                ]),
            ];
        } elseif ($today->gt($leave->to_date->startOfDay())) {
            $leavePhase = ['label' => __('leave.show.completed'), 'color' => 'secondary', 'desc' => __('leave.show.period_ended')];
        } else {
            $leavePhase = ['label' => __('leave.show.active_today'), 'color' => 'success', 'desc' => __('leave.show.currently_on_leave')];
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
                       title="{{ __('leave.show.back_to_portal') }}">
                        <i class="icon-base ti tabler-arrow-left fs-5"></i>
                    </a>
                    <div>
                        <h5 class="mb-0 fw-bold text-heading">{{ __('leave.show.title', ['id' => $leave->id]) }}</h5>
                        <p class="mb-0 text-muted small">
                            {{ $leave->from_date->format('d M Y') }} &rarr; {{ $leave->to_date->format('d M Y') }}
                            · {{ trans_choice('leave.days', $leave->total_days, ['count' => $leave->total_days]) }}
                        </p>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary rounded-pill px-3 leave-no-print">
                        <i class="icon-base ti tabler-printer me-1"></i> {{ __('leave.show.print') }}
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
        <nav aria-label="{{ __('leave.create.breadcrumb') }}" class="mb-3 leave-no-print">
            <ol class="breadcrumb breadcrumb-style1 mb-0">
                <li class="breadcrumb-item"><a href="{{ route($authUser->getDashboardRoute()) }}">{{ __('leave.show.home') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('tenant.leave.index') }}">{{ __('leave.show.back_to_management') }}</a></li>
                <li class="breadcrumb-item active">{{ __('leave.show.application', ['id' => $leave->id]) }}</li>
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
                           title="{{ __('leave.show.back_to_management') }}">
                            <i class="icon-base ti tabler-arrow-left fs-5"></i>
                        </a>
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                                <span class="app-hero-pill">
                                    <i class="ti tabler-file-description" style="font-size: 0.85rem;"></i>
                                    {{ __('leave.show.application', ['id' => $leave->id]) }}
                                </span>
                                <span class="app-hero-pill">
                                    {{ $leave->applicant_type === 'student' ? __('leave.show.applicant_type_student') : __('leave.show.applicant_type_staff') }}
                                </span>
                                @if($leave->applied_by_parent)
                                    <span class="app-hero-pill">{{ __('leave.show.applied_by_parent') }}</span>
                                @endif
                            </div>
                            <h4 class="mb-1 text-white fw-bold">{{ $applicantName }}</h4>
                            <p class="mb-0 app-hero-subtitle">
                                {{ $leave->leaveType?->localized('name', __('leave.notification.leave')) ?? __('leave.notification.leave') }}
                                · {{ $leave->from_date->format('d M Y') }} &rarr; {{ $leave->to_date->format('d M Y') }}
                                ({{ trans_choice('leave.days', $leave->total_days, ['count' => $leave->total_days]) }})
                            </p>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 ms-md-auto flex-shrink-0 flex-wrap">
                        <button type="button"
                                onclick="window.print()"
                                class="btn btn-sm fw-semibold px-3 leave-no-print"
                                style="background: rgba(255,255,255,0.18); border: 1px solid rgba(255,255,255,0.3); color: #fff; border-radius: 0.65rem;">
                            <i class="ti tabler-printer me-1"></i> {{ __('leave.show.print') }}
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
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('leave.create.close') }}"></button>
        </div>
    @endif
    @if($errors->has('error'))
        <div class="alert alert-danger alert-dismissible mb-4 leave-no-print">
            <i class="icon-base ti tabler-alert-circle me-2"></i>{{ $errors->first('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('leave.create.close') }}"></button>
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
                        <h6 class="mb-0 fw-bold text-heading">{{ __('leave.show.pending_review') }}</h6>
                        <small class="text-muted">
                            @if($leave->applicant_type === 'student')
                                {{ __('leave.show.waiting_student_approval') }}
                            @else
                                {{ __('leave.show.waiting_staff_approval') }}
                            @endif
                        </small>
                    </div>
                </div>
                <span class="badge bg-label-warning rounded-pill">{{ __('leave.show.submitted_at', ['time' => $leave->created_at->diffForHumans()]) }}</span>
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
                        <h6 class="mb-0 fw-bold text-heading">{{ __('leave.show.leave_approved') }}</h6>
                        <small class="text-muted">
                            {{ __('leave.show.approved_by') }} <strong>{{ $leave->reviewer?->name ?? __('leave.show.administrator') }}</strong>
                            @if($leave->reviewed_at) {{ $leave->reviewed_at->format('d M Y, h:i A') }} @endif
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
                            <h6 class="mb-0 fw-bold text-danger">{{ __('leave.show.application_rejected') }}</h6>
                            <small class="text-muted">
                                {{ __('leave.show.reviewed_by') }} <strong>{{ $leave->reviewer?->name ?? __('leave.show.reviewer') }}</strong>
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
                    <h6 class="mb-0 fw-bold text-heading">{{ __('leave.show.application_cancelled') }}</h6>
                    <small class="text-muted">{{ __('leave.show.withdrawn_by', ['name' => $leave->user?->name ?? __('leave.show.applicant')]) }}</small>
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
                                            <i class="icon-base ti tabler-users me-1"></i>{{ __('leave.show.applied_by_parent') }}
                                        </span>
                                    @else
                                        <span class="badge bg-label-info rounded-pill">
                                            <i class="icon-base ti tabler-user me-1"></i>{{ __('leave.show.applied_by_student') }}
                                        </span>
                                    @endif
                                @else
                                    <span class="badge bg-label-warning rounded-pill">
                                        <i class="icon-base ti tabler-briefcase me-1"></i>{{ __('leave.show.staff_leave') }}
                                    </span>
                                @endif
                            </div>

                            <p class="text-muted small mb-0 mt-1">
                                @if($leave->applicant_type === 'student')
                                    <i class="icon-base ti tabler-school me-1"></i>
                                    {{ trim(($profile?->class?->name ?? __('leave.create.class_not_available')) . ' ' . ($profile?->section?->name ?? '')) }}
                                    @if($profile?->admission_number) · {{ __('leave.create.admission_short') }} <strong>{{ $profile->admission_number }}</strong> @endif
                                @else
                                    <i class="icon-base ti tabler-id-badge me-1"></i>
                                    {{ $profile?->designation ?: ucfirst(str_replace('_', ' ', $profile?->staff_type ?? __('leave.show.applicant_type_staff'))) }}
                                    @if($profile?->department) · {{ $profile->department }} @endif
                                    @if($profile?->employee_code) · {{ $profile->employee_code }} @endif
                                @endif
                            </p>
                        </div>
                    </div>

                    @if($canViewApplicantProfile && $profile)
                        <a href="{{ $leave->applicant_type === 'student' ? route('tenant.students.show', $profile) : route('tenant.staff.show', $profile) }}"
                           class="btn btn-sm btn-outline-primary rounded-pill leave-no-print">
                            <i class="icon-base ti tabler-external-link me-1"></i>{{ __('leave.show.view_profile') }}
                        </a>
                    @endif
                </div>

                <div class="card-body pt-4">
                    {{-- Key Metrics Strip --}}
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <div class="leave-metric-tile">
                                <div class="leave-metric-label">{{ __('leave.show.leave_category') }}</div>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="badge bg-label-primary fs-6">{{ $leave->leaveType?->localized('name', __('leave.notification.leave')) ?? __('leave.notification.leave') }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-5">
                            <div class="leave-metric-tile">
                                <div class="leave-metric-label">{{ __('leave.show.leave_dates') }}</div>
                                <div class="fw-semibold text-heading">
                                    {{ $leave->from_date->format('D, d M Y') }}
                                </div>
                                <small class="text-muted d-block">
                                    @if($leave->from_date->equalTo($leave->to_date))
                                        {{ __('leave.show.single_day') }}
                                    @else
                                        {{ __('leave.show.to') }} {{ $leave->to_date->format('D, d M Y') }}
                                    @endif
                                </small>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="leave-metric-tile text-md-center">
                                <div class="leave-metric-label">{{ __('leave.show.duration') }}</div>
                                <div class="d-flex align-items-baseline justify-content-md-center gap-1">
                                    <span class="fs-3 fw-bold text-primary lh-1">{{ $leave->total_days }}</span>
                                    <span class="small text-muted fw-semibold">{{ trans_choice('leave.days', $leave->total_days, ['count' => $leave->total_days]) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Reason --}}
                    <div class="mb-4">
                        <div class="leave-metric-label mb-2">
                            <i class="icon-base ti tabler-message-2 me-1 text-primary"></i>{{ __('leave.show.reason') }}
                        </div>
                        <div class="leave-reason-box text-heading">{{ trim($leave->reason) }}</div>
                    </div>

                    {{-- Supporting Document --}}
                    <div>
                        <div class="leave-metric-label mb-2">
                            <i class="icon-base ti tabler-paperclip me-1 text-primary"></i>{{ __('leave.show.supporting_document') }}
                        </div>
                        @if($docUrl)
                            <div class="leave-doc-card d-flex align-items-center justify-content-between gap-3 flex-wrap">
                                <div class="d-flex align-items-center gap-3 min-w-0">
                                    @if($docIsImage)
                                        <img src="{{ $docUrl }}"
                                             alt="{{ __('leave.show.supporting_document') }}"
                                             class="leave-doc-preview-img flex-shrink-0"
                                             data-bs-toggle="modal"
                                             data-bs-target="#leaveDocPreviewModal"
                                             title="{{ __('leave.show.click_to_enlarge') }}">
                                    @else
                                        <span class="avatar avatar-md flex-shrink-0">
                                            <span class="avatar-initial rounded bg-label-danger">
                                                <i class="icon-base ti tabler-file-type-pdf fs-4"></i>
                                            </span>
                                        </span>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="fw-semibold mb-0 text-heading text-truncate">{{ $docFileName }}</p>
                                        <small class="text-muted text-uppercase">{{ $docExt ?: __('leave.create.file') }} {{ __('leave.show.attachment') }}</small>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2 leave-no-print">
                                    @if($docIsImage)
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary"
                                                data-bs-toggle="modal"
                                                data-bs-target="#leaveDocPreviewModal">
                                            <i class="icon-base ti tabler-zoom-in me-1"></i>{{ __('leave.show.preview') }}
                                        </button>
                                    @endif
                                    <a href="{{ $docUrl }}" target="_blank" class="btn btn-sm btn-primary">
                                        <i class="icon-base ti tabler-external-link me-1"></i>{{ __('leave.show.open') }}
                                    </a>
                                    <a href="{{ $docUrl }}" download class="btn btn-sm btn-outline-secondary" title="{{ __('leave.show.download') }}">
                                        <i class="icon-base ti tabler-download"></i>
                                    </a>
                                </div>
                            </div>
                        @else
                            <div class="leave-doc-card text-muted small d-flex align-items-center gap-2">
                                <i class="icon-base ti tabler-file-off"></i>
                                <span>{{ __('leave.show.no_document') }}</span>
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
                                <i class="icon-base ti tabler-checkup-list me-2 text-primary"></i>{{ __('leave.show.review_decision') }}
                            </h6>
                            <small class="text-muted">{{ __('leave.show.review_description') }}</small>
                        </div>
                        <span class="badge bg-label-warning rounded-pill">{{ __('leave.show.action_required') }}</span>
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
                                        {{ __('leave.show.approve') }}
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
                                    {{ __('leave.show.reject') }}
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
                                        {{ __('leave.show.rejection_reason') }} <span class="required-mark">*</span>
                                    </label>
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach(__('leave.show.rejection_chips') as $rejChip)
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
                                          placeholder="{{ __('leave.show.rejection_placeholder') }}">{{ old('rejection_reason') }}</textarea>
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
                                        <i class="icon-base ti tabler-x me-1"></i>{{ __('leave.show.confirm_rejection') }}
                                    </button>
                                    <button type="button"
                                            class="btn btn-outline-secondary app-btn"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#rejectSection">
                                        {{ __('leave.show.cancel') }}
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
                            <h6 class="mb-0 fw-bold text-heading">{{ __('leave.show.withdraw_question') }}</h6>
                            <small class="text-muted">{{ __('leave.show.withdraw_description') }}</small>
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
                                <i class="icon-base ti tabler-ban me-1"></i>{{ __('leave.show.cancel_application') }}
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
                        <i class="icon-base ti tabler-timeline me-2 text-primary"></i>{{ __('leave.show.status_timeline') }}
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
                                    <h6 class="mb-0 fw-semibold">{{ __('leave.show.submitted') }}</h6>
                                    <small class="text-muted">{{ $leave->created_at->format('d M Y') }}</small>
                                </div>
                                <p class="text-muted small mb-0">
                                    {{ __('leave.show.by') }} {{ $leave->user?->name ?? __('leave.show.applicant') }} · {{ $leave->created_at->format('h:i A') }}.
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
                                        @if($leave->isPending()) {{ __('leave.show.under_review') }}
                                        @else {{ $leave->statusLabel() }}
                                        @endif
                                    </h6>
                                    @if($leave->reviewed_at)
                                        <small class="text-muted">{{ $leave->reviewed_at->format('d M Y') }}</small>
                                    @endif
                                </div>
                                @if($leave->isPending())
                                    <p class="text-muted small mb-0">
                                        {{ __('leave.show.waiting_decision', ['reviewer' => $leave->applicant_type === 'student' ? __('leave.show.class_teacher_or_admin') : __('leave.show.school_admin')]) }}
                                    </p>
                                @elseif($leave->status === 'cancelled')
                                    <p class="text-muted small mb-0">{{ __('leave.show.application_withdrawn') }}</p>
                                @elseif($leave->reviewer)
                                    <p class="text-muted small mb-0">
                                        {{ __('leave.show.reviewed_by') }} {{ $leave->reviewer->name }}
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
                                        <h6 class="mb-0 fw-semibold">{{ $leavePhase['label'] ?? __('leave.show.scheduled') }}</h6>
                                        <small class="text-muted">{{ $leave->from_date->format('d M') }}</small>
                                    </div>
                                    <p class="text-muted small mb-0">
                                        {{ $leavePhase['desc'] ?? trans_choice('leave.days', $leave->total_days, ['count' => $leave->total_days]) }}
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
                        <i class="icon-base ti tabler-chart-bar me-2 text-primary"></i>{{ __('leave.show.annual_usage') }}
                    </h6>
                </div>
                <div class="card-body pt-3">
                    @if($maxQuota > 0)
                        <div class="p-3 rounded-3 mb-3" style="background: var(--app-surface-subtle); border: 1px solid var(--app-border-subtle);">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small fw-semibold text-heading">{{ $leave->leaveType?->localized('name') }} ({{ now()->year }})</span>
                                <span class="small fw-bold text-{{ $quotaBarColor }}">{{ $typeUsedDays }} / {{ $maxQuota }}{{ __('leave.show.quota_day_short') }}</span>
                            </div>
                            <div class="progress mb-2" style="height: 6px; border-radius: 99px;">
                                <div class="progress-bar bg-{{ $quotaBarColor }}" style="width: {{ $quotaPct }}%"></div>
                            </div>
                            <small class="text-muted d-block">
                                {{ __('leave.show.total_approved', ['year' => now()->year]) }} <strong>{{ trans_choice('leave.days', $totalApprovedDaysThisYear, ['count' => $totalApprovedDaysThisYear]) }}</strong>
                            </small>
                        </div>
                    @endif

                    <div class="leave-meta-row">
                        <span class="text-muted">{{ __('leave.show.application_id') }}</span>
                        <span class="fw-semibold text-heading">#{{ $leave->id }}</span>
                    </div>
                    <div class="leave-meta-row">
                        <span class="text-muted">{{ __('leave.show.submitted_on') }}</span>
                        <span class="text-heading">{{ $leave->created_at->format('d M Y, h:i A') }}</span>
                    </div>
                    <div class="leave-meta-row">
                        <span class="text-muted">{{ __('leave.show.submitted_by') }}</span>
                        <span class="text-heading">{{ $leave->user?->name ?? '—' }}</span>
                    </div>
                    <div class="leave-meta-row">
                        <span class="text-muted">{{ __('leave.show.applicant_type') }}</span>
                        <span class="text-heading">{{ $leave->applicant_type === 'student' ? __('leave.show.applicant_type_student') : __('leave.show.applicant_type_staff') }}</span>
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
                        <i class="icon-base ti tabler-photo me-2 text-primary"></i>{{ __('leave.show.preview_document') }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('leave.create.close') }}"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <img src="{{ $docUrl }}" alt="{{ __('leave.show.supporting_document') }}" class="img-fluid rounded shadow-sm" style="max-height: 70vh;">
                </div>
                <div class="modal-footer">
                    <a href="{{ $docUrl }}" download class="btn btn-outline-secondary">
                        <i class="icon-base ti tabler-download me-1"></i>{{ __('leave.show.download') }}
                    </a>
                    <a href="{{ $docUrl }}" target="_blank" class="btn btn-primary">
                        <i class="icon-base ti tabler-external-link me-1"></i>{{ __('leave.show.open_full_size') }}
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
                title: @json(__('leave.show.approve_confirmation_title')),
                text: @json(__('leave.show.approve_confirmation_text')).replace(':days', days).replace(':applicant', applicant),
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: @json(__('leave.show.yes_approve')),
                cancelButtonText: @json(__('leave.show.cancel')),
                customClass: {
                    confirmButton: 'btn btn-success me-2',
                    cancelButton: 'btn btn-outline-secondary'
                },
                buttonsStyling: false
            }).then((result) => {
                if (result.isConfirmed) {
                    approveBtn.disabled = true;
                    approveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>' + @json(__('leave.show.approving'));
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
            confirmRejectBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>' + @json(__('leave.show.rejecting'));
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
                title: @json(__('leave.show.cancel_confirmation_title')),
                text: @json(__('leave.show.cancel_confirmation_text')),
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: @json(__('leave.show.yes_cancel')),
                cancelButtonText: @json(__('leave.show.keep_application')),
                customClass: {
                    confirmButton: 'btn btn-danger me-2',
                    cancelButton: 'btn btn-outline-secondary'
                },
                buttonsStyling: false
            }).then((result) => {
                if (result.isConfirmed) {
                    cancelBtn.disabled = true;
                    cancelBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>' + @json(__('leave.show.cancelling'));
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
