@php
    use App\Helpers\Helpers;
    use App\Models\StaffAttendance;
    use App\Models\StaffDocument;
    use App\Models\StaffProfile;
    use Illuminate\Support\Facades\Storage;

    $statusInfo = StaffProfile::statusMeta()[$staff->status] ?? [
        'label' => ucfirst(str_replace('_', ' ', $staff->status ?? 'unknown')),
        'color' => 'secondary',
        'icon' => 'circle-dot',
    ];
    $typeLabels = StaffProfile::typeLabels();
    $typeColors = [
        'teaching' => 'primary',
        'non_teaching' => 'info',
        'administrative' => 'warning',
    ];
    $typeShortLabels = [
        'teaching' => 'Teaching',
        'non_teaching' => 'Non-Teaching',
        'administrative' => 'Administrative',
    ];
    $staffColor = $typeColors[$staff->staff_type] ?? 'primary';
    $employmentLabels = StaffProfile::employmentTypeLabels();
    $idProofLabels = StaffProfile::idProofLabels();

    $allDocTypes = StaffDocument::typeLabels();
    $uploadedDocs = $staff->documents->keyBy('document_type');
    $uploadedDocsCount = $staff->documents->count();
    $verifiedDocsCount = $staff->documents->where('is_verified', true)->count();
    $pendingDocsCount = $uploadedDocsCount - $verifiedDocsCount;
    $missingDocsCount = max(0, count($allDocTypes) - $uploadedDocsCount);

    $hasHindiName = filled($staff->first_name_hi) || filled($staff->last_name_hi);
    $showAcademicsTab = $staff->staff_type === 'teaching'
        || $classTeacherClasses->isNotEmpty()
        || $classTeacherSections->isNotEmpty()
        || $mergedSubjects->isNotEmpty();
    $academicsBadgeCount = $mergedSubjects->count() + $classTeacherClasses->count() + $classTeacherSections->count();
    $showAttendanceTab = $hasAttendanceModule || $hasLeaveModule;
    $canViewSensitiveHr = $canViewSensitiveHr ?? ($isAdmin || (bool) $viewer?->hasPermission('can_view_staff_sensitive_info'));
    $primaryEmail = $staff->email ?: $staff->user?->email;
    $todayAttendanceColors = StaffAttendance::statusColors();
    $todayAttendanceLabels = StaffAttendance::statusLabels();
@endphp

@extends('layouts.tenant')

@section('title', $staff->full_name . ' - Staff Profile')

@section('page-style')
<style>
    .min-w-0 {
        min-width: 0;
    }
    .staff-profile-card {
        border-radius: var(--app-radius-xl, 1rem);
        border: 1px solid var(--app-border-subtle);
        background-color: var(--app-surface-bg);
        box-shadow: var(--app-shadow-subtle);
        overflow: hidden;
    }
    .staff-hero-cover {
        height: 78px;
        position: relative;
        overflow: hidden;
    }
    .staff-hero-cover.theme-primary {
        background: var(--app-gradient-primary);
    }
    .staff-hero-cover.theme-info {
        background: var(--app-gradient-info);
    }
    .staff-hero-cover.theme-warning {
        background: var(--app-gradient-warning);
    }
    .staff-hero-cover::before,
    .staff-hero-cover::after {
        content: '';
        position: absolute;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.12);
        pointer-events: none;
    }
    .staff-hero-cover::before {
        width: 140px;
        height: 140px;
        top: -55px;
        right: -30px;
    }
    .staff-hero-cover::after {
        width: 85px;
        height: 85px;
        bottom: -35px;
        left: 18px;
    }
    .staff-avatar-wrap {
        position: relative;
        display: inline-flex;
        margin-top: -52px;
        margin-bottom: 0.75rem;
        z-index: 2;
    }
    .staff-avatar-img,
    .staff-avatar-initials {
        width: 98px;
        height: 98px;
        border-radius: 50%;
        border: 4px solid var(--app-surface-bg);
        box-shadow: var(--app-shadow-card);
    }
    .staff-avatar-img {
        object-fit: cover;
        background-color: var(--app-surface-bg);
    }
    .staff-avatar-initials {
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        font-weight: 700;
        letter-spacing: 0.02em;
    }
    .staff-status-dot {
        position: absolute;
        bottom: 6px;
        right: 6px;
        width: 18px;
        height: 18px;
        border-radius: 50%;
        border: 3px solid var(--app-surface-bg);
    }
    .staff-stat-strip {
        background-color: var(--app-surface-subtle);
        border: 1px solid var(--app-border-subtle);
        border-radius: var(--app-radius-lg, 0.75rem);
    }
    .staff-stat-cell + .staff-stat-cell {
        border-left: 1px solid var(--app-border-subtle);
    }
    .staff-stat-jump {
        cursor: pointer;
        border-radius: 0.5rem;
        transition: var(--app-transition-fast);
    }
    .staff-stat-jump:hover {
        background-color: var(--app-surface-muted);
    }
    .staff-info-label {
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.055em;
        font-weight: 600;
        color: var(--bs-secondary-color);
        margin-bottom: 0.2rem;
    }
    .staff-info-value {
        font-size: 0.92rem;
        font-weight: 600;
        color: var(--bs-heading-color);
        margin-bottom: 0;
        word-break: break-word;
    }
    .staff-contact-pill {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        padding: 0.55rem 0.75rem;
        border-radius: var(--app-radius-md, 0.5rem);
        border: 1px solid var(--app-border-subtle);
        background-color: var(--app-surface-subtle);
        transition: var(--app-transition-fast);
    }
    .staff-contact-pill:hover {
        border-color: rgba(var(--bs-primary-rgb), 0.35);
        background-color: var(--app-surface-muted);
    }
    .staff-tabs-shell {
        background-color: var(--app-surface-bg);
        border: 1px solid var(--app-border-subtle);
        border-radius: var(--app-radius-lg, 0.75rem);
        box-shadow: var(--app-shadow-subtle);
        padding: 0.45rem;
    }
    .staff-detail-nav {
        display: flex;
        flex-wrap: wrap !important;
        gap: 0.35rem;
    }
    .staff-detail-nav .nav-link {
        border-radius: 0.6rem;
        padding: 0.52rem 0.9rem;
        font-size: 0.84rem;
        font-weight: 600;
        color: var(--bs-secondary-color);
        transition: var(--app-transition-fast);
        white-space: nowrap;
        display: inline-flex;
        align-items: center;
        gap: 0.38rem;
    }
    .staff-detail-nav .nav-link:hover:not(.active) {
        color: var(--bs-heading-color);
        background-color: var(--app-surface-muted);
    }
    .staff-detail-nav .nav-link.active {
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(var(--bs-primary-rgb), 0.28);
    }
    .staff-section-card {
        border-radius: var(--app-radius-xl, 1rem);
        border: 1px solid var(--app-border-subtle);
        background-color: var(--app-surface-bg);
        box-shadow: var(--app-shadow-subtle);
    }
    .staff-section-header {
        background-color: transparent;
        border-bottom: 1px solid var(--app-border-subtle);
        padding: 1rem 1.35rem;
    }
    .staff-subpanel {
        border: 1px solid var(--app-border-subtle);
        background-color: var(--app-surface-subtle);
        border-radius: var(--app-radius-lg, 0.75rem);
    }
    .staff-emergency-box {
        border: 1px solid rgba(var(--bs-danger-rgb), 0.25);
        border-left: 3px solid var(--bs-danger);
        background-color: rgba(var(--bs-danger-rgb), 0.05);
        border-radius: var(--app-radius-lg, 0.75rem);
    }
    .staff-doc-card {
        border: 1px solid var(--app-border-subtle);
        background-color: var(--app-surface-subtle);
        border-radius: var(--app-radius-lg, 0.75rem);
        transition: var(--app-transition-fast);
    }
    .staff-doc-card.is-verified {
        border-color: rgba(var(--bs-success-rgb), 0.38);
        background-color: rgba(var(--bs-success-rgb), 0.045);
    }
    .staff-doc-card.is-pending {
        border-color: rgba(var(--bs-warning-rgb), 0.42);
        background-color: rgba(var(--bs-warning-rgb), 0.045);
    }
    .staff-doc-card.is-missing {
        border-style: dashed;
        opacity: 0.85;
    }
    .staff-doc-card:hover {
        box-shadow: var(--app-shadow-subtle);
    }
    .staff-perm-pill {
        border: 1px solid var(--app-border-subtle);
        background-color: var(--app-surface-subtle);
        border-radius: var(--app-radius-md, 0.5rem);
        padding: 0.45rem 0.65rem;
        font-size: 0.8rem;
    }
    .staff-perm-pill.is-granted {
        border-color: rgba(var(--bs-success-rgb), 0.3);
        background-color: rgba(var(--bs-success-rgb), 0.06);
    }
    .staff-timetable-cell {
        min-width: 118px;
        vertical-align: middle;
    }
    .staff-timetable-slot {
        padding: 0.45rem 0.55rem;
        border-radius: 0.5rem;
        background-color: rgba(var(--bs-primary-rgb), 0.08);
        border: 1px solid rgba(var(--bs-primary-rgb), 0.18);
    }
    .staff-filter-chip {
        border: 1px solid var(--app-border-subtle);
        background-color: var(--app-surface-subtle);
        color: var(--bs-secondary-color);
        border-radius: 50rem;
        padding: 0.25rem 0.75rem;
        font-size: 0.76rem;
        font-weight: 600;
        cursor: pointer;
        transition: var(--app-transition-fast);
    }
    .staff-filter-chip.active {
        background-color: var(--bs-primary);
        border-color: var(--bs-primary);
        color: #ffffff;
    }
    @media print {
        body:not(.printing-login-slip) .layout-menu,
        body:not(.printing-login-slip) .layout-navbar,
        body:not(.printing-login-slip) .content-footer,
        body:not(.printing-login-slip) .staff-action-toolbar,
        body:not(.printing-login-slip) .staff-tabs-shell,
        body:not(.printing-login-slip) .staff-no-print,
        body:not(.printing-login-slip) .btn,
        body:not(.printing-login-slip) .alert-dismissible .btn-close {
            display: none !important;
        }
        body:not(.printing-login-slip) .layout-page {
            padding-left: 0 !important;
            padding-top: 0 !important;
        }
        body:not(.printing-login-slip) .staff-profile-card,
        body:not(.printing-login-slip) .staff-section-card {
            box-shadow: none !important;
            border: 1px solid #d9dee3 !important;
        }
        body:not(.printing-login-slip) .tab-pane {
            display: block !important;
            opacity: 1 !important;
            margin-bottom: 1rem;
        }
    }
</style>
@endsection

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Page Header & Quick Action Toolbar --}}
    <div class="d-flex justify-content-between align-items-start align-items-lg-center flex-wrap gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb breadcrumb-style1 mb-1">
                    <li class="breadcrumb-item"><a href="{{ route('tenant.dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('tenant.staff.index') }}">Staff</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $staff->full_name }}</li>
                </ol>
            </nav>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h4 class="fw-bold mb-0 text-heading">
                    {{ $staff->full_name }}
                    @if($hasHindiName)
                        <span class="text-muted fw-normal fs-6 ms-1">({{ $staff->full_name_hi }})</span>
                    @endif
                </h4>

                <span class="badge bg-label-secondary font-monospace d-inline-flex align-items-center gap-1 py-1 px-2">
                    <span>{{ $staff->employee_code }}</span>
                    <button type="button"
                            class="btn btn-link p-0 border-0 text-reset d-inline-flex align-items-center staff-no-print"
                            style="line-height: 1;"
                            data-copy-text="{{ $staff->employee_code }}"
                            data-copy-label="Employee Code"
                            onclick="copyCredField(this)"
                            title="Copy Employee Code"
                            aria-label="Copy Employee Code">
                        <i class="ti tabler-copy" style="font-size: 0.78rem;"></i>
                    </button>
                </span>

                <span class="badge bg-label-{{ $staffColor }} rounded-pill px-3 py-1">
                    {{ $typeShortLabels[$staff->staff_type] ?? ucfirst((string) $staff->staff_type) }}
                </span>

                @if($todayAttendance)
                    @php
                        $todayColor = $todayAttendanceColors[$todayAttendance->status] ?? 'secondary';
                        $todayLabel = explode('/', $todayAttendanceLabels[$todayAttendance->status] ?? ucfirst($todayAttendance->status))[0];
                    @endphp
                    <span class="badge bg-label-{{ $todayColor }} rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1">
                        <span class="app-badge-dot bg-{{ $todayColor }}"></span>
                        Today: {{ trim($todayLabel) }}
                    </span>
                @endif
            </div>
        </div>

        {{-- Top Action Toolbar --}}
        <div class="d-flex align-items-center gap-2 flex-wrap staff-action-toolbar">
            <a href="{{ route('tenant.staff.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="ti tabler-arrow-left me-1"></i> Directory
            </a>

            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">
                <i class="ti tabler-printer me-1"></i> Print
            </button>

            @if(Helpers::hasModule('id_cards') && $viewer?->hasPermission('can_generate_id_cards') && ($isAdmin || $viewer?->hasPermission('can_view_staff')))
                <a href="{{ route('tenant.id-cards.staff.print', $staff) }}" target="_blank" class="btn btn-sm btn-outline-dark">
                    <i class="ti tabler-id me-1"></i> {{ __('id_cards.menu.print_id_card') }}
                </a>
            @endif

            <button type="button"
                    class="btn btn-sm btn-outline-primary"
                    data-bs-toggle="modal"
                    data-bs-target="#loginCredentialsModal">
                <i class="ti tabler-lock-square-rounded me-1"></i> Login Details
            </button>

            @if($isAdmin)
                <button type="button"
                        class="btn btn-sm btn-outline-warning"
                        data-bs-toggle="modal"
                        data-bs-target="#changeStatusModal">
                    <i class="ti tabler-refresh me-1"></i> Change Status
                </button>

                <button type="button"
                        class="btn btn-sm btn-outline-info"
                        data-bs-toggle="modal"
                        data-bs-target="#resetPasswordModal">
                    <i class="ti tabler-key me-1"></i> Reset Password
                </button>

                <a href="{{ route('tenant.staff.edit', $staff) }}" class="btn btn-sm btn-primary">
                    <i class="ti tabler-edit me-1"></i> Edit Profile
                </a>

                @if(($staff->user && $staff->user->isStaff()) || ($hasTimetableModule && $staff->staff_type === 'teaching') || $staff->status !== 'inactive')
                    <div class="dropdown">
                        <button type="button"
                                class="btn btn-sm btn-outline-secondary btn-icon"
                                data-bs-toggle="dropdown"
                                aria-label="More staff actions">
                            <i class="ti tabler-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end app-dropdown-menu">
                            @if($staff->user && $staff->user->isStaff())
                                <li>
                                    <a class="dropdown-item d-flex align-items-center gap-2"
                                       href="{{ route('tenant.staff.permissions.edit', $staff->user_id) }}">
                                        <i class="ti tabler-shield-cog text-primary"></i>
                                        <span>Manage Permissions</span>
                                    </a>
                                </li>
                            @endif
                            @if($hasTimetableModule && $staff->staff_type === 'teaching')
                                <li>
                                    <a class="dropdown-item d-flex align-items-center gap-2"
                                       href="{{ route('tenant.timetable.teacher', ['teacher_id' => $staff->id]) }}">
                                        <i class="ti tabler-calendar-time text-info"></i>
                                        <span>Full Teacher Timetable</span>
                                    </a>
                                </li>
                            @endif
                            @if($staff->status !== 'inactive')
                                <li><hr class="dropdown-divider my-1"></li>
                                <li>
                                    <form action="{{ route('tenant.staff.destroy', $staff) }}"
                                          method="POST"
                                          onsubmit="return confirm('Deactivate {{ addslashes($staff->full_name) }}? Their portal login will be disabled.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="dropdown-item text-danger d-flex align-items-center gap-2">
                                            <i class="ti tabler-user-off"></i>
                                            <span>Deactivate Staff</span>
                                        </button>
                                    </form>
                                </li>
                            @endif
                        </ul>
                    </div>
                @endif
            @endif
        </div>
    </div>

    {{-- Session Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible d-flex align-items-center mb-4" role="alert">
            <i class="ti tabler-circle-check fs-4 me-2 flex-shrink-0"></i>
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible d-flex align-items-center mb-4" role="alert">
            <i class="ti tabler-alert-circle fs-4 me-2 flex-shrink-0"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(isset($errors) && $errors->any())
        <div class="alert alert-danger alert-dismissible d-flex align-items-center mb-4" role="alert">
            <i class="ti tabler-alert-circle fs-4 me-2 flex-shrink-0"></i>
            <div>{{ $errors->first() }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4 align-items-start">

        {{-- LEFT PROFILE SIDEBAR --}}
        <div class="col-xl-4 col-lg-5">
            <div class="card staff-profile-card mb-4">
                {{-- Gradient Cover Banner --}}
                <div class="staff-hero-cover theme-{{ $staffColor }}"></div>

                <div class="card-body pt-0 px-4 pb-4">
                    {{-- Avatar & Primary Identity --}}
                    <div class="text-center mb-3">
                        <div class="staff-avatar-wrap">
                            @if($staff->photo)
                                <img src="{{ Storage::url($staff->photo) }}"
                                     alt="{{ $staff->full_name }}"
                                     class="staff-avatar-img">
                            @else
                                <span class="staff-avatar-initials bg-label-{{ $staffColor }} text-{{ $staffColor }}">
                                    {{ $staff->initials }}
                                </span>
                            @endif
                            <span class="staff-status-dot bg-{{ $statusInfo['color'] }}"
                                  title="Status: {{ $statusInfo['label'] }}"></span>
                        </div>

                        <h5 class="fw-bold mb-1 text-heading">{{ $staff->full_name }}</h5>
                        @if($hasHindiName)
                            <p class="text-muted small mb-1">{{ $staff->full_name_hi }}</p>
                        @endif

                        @if($staff->designation || $staff->department)
                            <p class="text-muted small mb-2">
                                {{ $staff->designation ?? 'Staff Member' }}
                                @if($staff->department)
                                    <span class="mx-1">&middot;</span>{{ $staff->department }}
                                @endif
                            </p>
                        @endif

                        <div class="d-flex align-items-center justify-content-center flex-wrap gap-2 mt-2">
                            <span class="badge bg-{{ $statusInfo['color'] }} rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1">
                                <i class="ti tabler-{{ $statusInfo['icon'] }}" style="font-size: 0.85em;"></i>
                                {{ $statusInfo['label'] }}
                            </span>
                            <span class="badge bg-label-{{ $staffColor }} rounded-pill px-3 py-1">
                                {{ $typeLabels[$staff->staff_type] ?? ucfirst((string) $staff->staff_type) }}
                            </span>
                            @if($staff->employment_type)
                                <span class="badge bg-label-secondary rounded-pill px-3 py-1">
                                    {{ $employmentLabels[$staff->employment_type] ?? ucfirst(str_replace('_', ' ', $staff->employment_type)) }}
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Quick 3-Metric Strip --}}
                    <div class="row g-0 text-center py-2 px-1 mb-3 staff-stat-strip">
                        <div class="col-4 staff-stat-cell px-1">
                            @if($hasAttendanceModule)
                                <div class="staff-stat-jump py-1"
                                     role="button"
                                     tabindex="0"
                                     data-jump-tab="#pane-attendance"
                                     title="View Attendance & Leave">
                                    <div class="text-uppercase text-muted fw-semibold" style="font-size: 0.65rem; letter-spacing: 0.04em;">Attendance</div>
                                    <div class="fw-bold fs-6 text-{{ ($attendanceSummary['percentage'] ?? 0) >= 85 ? 'success' : (($attendanceSummary['percentage'] ?? 0) >= 70 ? 'warning' : 'heading') }}">
                                        {{ $attendanceSummary['percentage'] !== null ? $attendanceSummary['percentage'].'%' : '—' }}
                                    </div>
                                    <div class="text-muted" style="font-size: 0.66rem;">
                                        {{ $attendanceSummary['marked'] > 0 ? $attendanceSummary['marked'].' marked' : now()->format('M Y') }}
                                    </div>
                                </div>
                            @else
                                <div class="py-1">
                                    <div class="text-uppercase text-muted fw-semibold" style="font-size: 0.65rem; letter-spacing: 0.04em;">Experience</div>
                                    <div class="fw-bold fs-6 text-heading">{{ $staff->experience_years ?? 0 }} yrs</div>
                                    <div class="text-muted" style="font-size: 0.66rem;">total</div>
                                </div>
                            @endif
                        </div>

                        <div class="col-4 staff-stat-cell px-1">
                            @if($staff->staff_type === 'teaching')
                                <div class="staff-stat-jump py-1"
                                     role="button"
                                     tabindex="0"
                                     data-jump-tab="#pane-academics"
                                     title="View Academics & Schedule">
                                    <div class="text-uppercase text-muted fw-semibold" style="font-size: 0.65rem; letter-spacing: 0.04em;">Subjects</div>
                                    <div class="fw-bold fs-6 text-primary">{{ $mergedSubjects->count() }}</div>
                                    <div class="text-muted" style="font-size: 0.66rem;">
                                        {{ $timetableEntriesCount > 0 ? $timetableEntriesCount.' periods/wk' : 'assigned' }}
                                    </div>
                                </div>
                            @elseif($hasLeaveModule)
                                <div class="staff-stat-jump py-1"
                                     role="button"
                                     tabindex="0"
                                     data-jump-tab="#pane-attendance"
                                     title="View Attendance & Leave">
                                    <div class="text-uppercase text-muted fw-semibold" style="font-size: 0.65rem; letter-spacing: 0.04em;">Leaves</div>
                                    <div class="fw-bold fs-6 text-heading">{{ $leaveSummary['approved_days'] }}</div>
                                    <div class="text-muted" style="font-size: 0.66rem;">days ({{ now()->year }})</div>
                                </div>
                            @else
                                <div class="py-1">
                                    <div class="text-uppercase text-muted fw-semibold" style="font-size: 0.65rem; letter-spacing: 0.04em;">Tenure</div>
                                    <div class="fw-bold fs-6 text-heading text-truncate">{{ $staff->tenure_label ?? '—' }}</div>
                                    <div class="text-muted" style="font-size: 0.66rem;">at school</div>
                                </div>
                            @endif
                        </div>

                        <div class="col-4 staff-stat-cell px-1">
                            @if($canViewSensitiveHr)
                            <div class="staff-stat-jump py-1"
                                 role="button"
                                 tabindex="0"
                                 data-jump-tab="#pane-documents"
                                 title="View Documents">
                                <div class="text-uppercase text-muted fw-semibold" style="font-size: 0.65rem; letter-spacing: 0.04em;">Docs</div>
                                <div class="fw-bold fs-6 text-{{ $verifiedDocsCount > 0 ? 'success' : 'heading' }}">
                                    {{ $verifiedDocsCount }}/{{ $uploadedDocsCount }}
                                </div>
                                <div class="text-muted" style="font-size: 0.66rem;">verified</div>
                            </div>
                            @else
                            <div class="py-1">
                                <div class="text-uppercase text-muted fw-semibold" style="font-size: 0.65rem; letter-spacing: 0.04em;">Type</div>
                                <div class="fw-bold fs-6 text-heading text-truncate">{{ $typeShortLabels[$staff->staff_type] ?? 'Staff' }}</div>
                                <div class="text-muted" style="font-size: 0.66rem;">category</div>
                            </div>
                            @endif
                        </div>
                    </div>

                    {{-- Quick Contact Strip --}}
                    <div class="d-flex flex-column gap-2 mb-3">
                        <div class="staff-contact-pill">
                            <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1">
                                <span class="avatar-initial rounded bg-label-primary p-2 d-inline-flex flex-shrink-0">
                                    <i class="ti tabler-phone" style="font-size: 0.95rem;"></i>
                                </span>
                                <div class="min-w-0 flex-grow-1">
                                    <div class="staff-info-label mb-0">Mobile</div>
                                    @if($staff->phone)
                                        <a href="tel:{{ $staff->phone }}" class="staff-info-value text-decoration-none d-block text-truncate">
                                            {{ $staff->phone }}
                                        </a>
                                    @else
                                        <span class="text-muted small">Not recorded</span>
                                    @endif
                                </div>
                            </div>
                            @if($staff->phone)
                                <button type="button"
                                        class="btn btn-xs btn-icon btn-outline-secondary flex-shrink-0 staff-no-print"
                                        data-copy-text="{{ $staff->phone }}"
                                        data-copy-label="Mobile number"
                                        onclick="copyCredField(this)"
                                        title="Copy Mobile">
                                    <i class="ti tabler-copy"></i>
                                </button>
                            @endif
                        </div>

                        @if($staff->whatsapp)
                            <div class="staff-contact-pill">
                                <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1">
                                    <span class="avatar-initial rounded bg-label-success p-2 d-inline-flex flex-shrink-0">
                                        <i class="ti tabler-brand-whatsapp" style="font-size: 0.95rem;"></i>
                                    </span>
                                    <div class="min-w-0 flex-grow-1">
                                        <div class="staff-info-label mb-0">WhatsApp</div>
                                        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $staff->whatsapp) }}"
                                           target="_blank"
                                           rel="noopener"
                                           class="staff-info-value text-success text-decoration-none d-block text-truncate">
                                            {{ $staff->whatsapp }}
                                        </a>
                                    </div>
                                </div>
                                <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $staff->whatsapp) }}"
                                   target="_blank"
                                   rel="noopener"
                                   class="btn btn-xs btn-icon btn-outline-success flex-shrink-0 staff-no-print"
                                   title="Open in WhatsApp">
                                    <i class="ti tabler-external-link"></i>
                                </a>
                            </div>
                        @endif

                        <div class="staff-contact-pill">
                            <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1">
                                <span class="avatar-initial rounded bg-label-info p-2 d-inline-flex flex-shrink-0">
                                    <i class="ti tabler-mail" style="font-size: 0.95rem;"></i>
                                </span>
                                <div class="min-w-0 flex-grow-1">
                                    <div class="staff-info-label mb-0">{{ $staff->email ? 'Email' : 'Login Email' }}</div>
                                    @if($primaryEmail)
                                        <a href="mailto:{{ $primaryEmail }}"
                                           class="staff-info-value small text-decoration-none d-block text-truncate"
                                           title="{{ $primaryEmail }}">
                                            {{ $primaryEmail }}
                                        </a>
                                    @else
                                        <span class="text-muted small">Not recorded</span>
                                    @endif
                                </div>
                            </div>
                            @if($primaryEmail)
                                <button type="button"
                                        class="btn btn-xs btn-icon btn-outline-secondary flex-shrink-0 staff-no-print"
                                        data-copy-text="{{ $primaryEmail }}"
                                        data-copy-label="Email address"
                                        onclick="copyCredField(this)"
                                        title="Copy Email">
                                    <i class="ti tabler-copy"></i>
                                </button>
                            @endif
                        </div>
                    </div>

                    {{-- Key Snapshot Grid --}}
                    <div class="border-top pt-3">
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="staff-info-label">Joining Date</div>
                                <div class="staff-info-value">
                                    {{ $staff->joining_date ? Helpers::formatDate($staff->joining_date) : '—' }}
                                    @if($staff->tenure_label)
                                        <small class="text-muted fw-normal d-block">{{ $staff->tenure_label }}</small>
                                    @endif
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="staff-info-label">Date of Birth</div>
                                <div class="staff-info-value">
                                    {{ $staff->date_of_birth?->format('d M Y') ?? '—' }}
                                    @if($staff->date_of_birth)
                                        <small class="text-muted fw-normal d-block">{{ $staff->date_of_birth->age }} yrs</small>
                                    @endif
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="staff-info-label">Gender</div>
                                <div class="staff-info-value text-capitalize">{{ $staff->gender ?? '—' }}</div>
                            </div>
                            <div class="col-6">
                                <div class="staff-info-label">Blood Group</div>
                                <div class="staff-info-value">
                                    @if($staff->blood_group)
                                        <span class="badge bg-label-danger rounded-pill">{{ $staff->blood_group }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </div>
                            </div>
                            @if($canViewSensitiveHr && $staff->salary)
                                <div class="col-6">
                                    <div class="staff-info-label">Monthly Salary</div>
                                    <div class="staff-info-value text-success fw-bold">
                                        {{ Helpers::formatCurrency($staff->salary) }}/mo
                                    </div>
                                </div>
                            @endif
                            <div class="col-6">
                                <div class="staff-info-label">Portal Role</div>
                                <div class="staff-info-value">
                                    @if($staff->user)
                                        <span class="badge bg-label-primary rounded-pill">
                                            {{ ucfirst(str_replace('_', ' ', $staff->user->role)) }}
                                        </span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Emergency Contact Highlight --}}
                    @if($canViewSensitiveHr && ($staff->emergency_contact_name || $staff->emergency_contact_phone))
                        <div class="staff-emergency-box p-3 mt-3">
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <div>
                                    <div class="fw-semibold text-danger small d-flex align-items-center gap-1 mb-1">
                                        <i class="ti tabler-urgent"></i>
                                        Emergency Contact
                                    </div>
                                    <div class="fw-semibold text-heading small">
                                        {{ $staff->emergency_contact_name ?? 'Contact' }}
                                    </div>
                                    @if($staff->emergency_contact_phone)
                                        <a href="tel:{{ $staff->emergency_contact_phone }}" class="small text-muted text-decoration-none">
                                            {{ $staff->emergency_contact_phone }}
                                        </a>
                                    @endif
                                </div>
                                @if($staff->emergency_contact_phone)
                                    <a href="tel:{{ $staff->emergency_contact_phone }}"
                                       class="btn btn-sm btn-icon btn-outline-danger rounded-circle flex-shrink-0 staff-no-print"
                                       title="Call Emergency Contact">
                                        <i class="ti tabler-phone-call"></i>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif

                    {{-- Sidebar Quick Footer Actions --}}
                    <div class="border-top pt-3 mt-3 d-grid gap-2 staff-no-print">
                        @if($isAdmin)
                            <a href="{{ route('tenant.staff.edit', $staff) }}" class="btn btn-primary btn-sm">
                                <i class="ti tabler-edit me-1"></i> Edit Staff Record
                            </a>
                        @endif
                        <button type="button"
                                class="btn btn-outline-primary btn-sm"
                                data-bs-toggle="modal"
                                data-bs-target="#loginCredentialsModal">
                            <i class="ti tabler-lock-square-rounded me-1"></i> View & Share Login Slip
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- RIGHT TABBED CONTENT --}}
        <div class="col-xl-8 col-lg-7">

            {{-- Wrapping Tab Navigation --}}
            <div class="staff-tabs-shell mb-4">
                <ul class="nav nav-pills staff-detail-nav" id="staffDetailTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active"
                                id="tab-overview"
                                data-bs-toggle="pill"
                                data-bs-target="#pane-overview"
                                type="button"
                                role="tab"
                                aria-controls="pane-overview"
                                aria-selected="true">
                            <i class="ti tabler-briefcase"></i>
                            <span>Overview</span>
                        </button>
                    </li>

                    @if($canViewSensitiveHr)
                    <li class="nav-item" role="presentation">
                        <button class="nav-link"
                                id="tab-identity"
                                data-bs-toggle="pill"
                                data-bs-target="#pane-identity"
                                type="button"
                                role="tab"
                                aria-controls="pane-identity"
                                aria-selected="false">
                            <i class="ti tabler-id"></i>
                            <span>Identity &amp; Address</span>
                        </button>
                    </li>
                    @endif

                    @if($showAcademicsTab)
                        <li class="nav-item" role="presentation">
                            <button class="nav-link"
                                    id="tab-academics"
                                    data-bs-toggle="pill"
                                    data-bs-target="#pane-academics"
                                    type="button"
                                    role="tab"
                                    aria-controls="pane-academics"
                                    aria-selected="false">
                                <i class="ti tabler-book"></i>
                                <span>Academics</span>
                                @if($academicsBadgeCount > 0)
                                    <span class="badge bg-label-primary rounded-pill">{{ $academicsBadgeCount }}</span>
                                @endif
                            </button>
                        </li>
                    @endif

                    @if($showAttendanceTab)
                        <li class="nav-item" role="presentation">
                            <button class="nav-link"
                                    id="tab-attendance"
                                    data-bs-toggle="pill"
                                    data-bs-target="#pane-attendance"
                                    type="button"
                                    role="tab"
                                    aria-controls="pane-attendance"
                                    aria-selected="false">
                                <i class="ti tabler-calendar-stats"></i>
                                <span>Attendance &amp; Leave</span>
                                @if($hasLeaveModule && $leaveSummary['pending'] > 0)
                                    <span class="badge bg-warning text-dark rounded-pill">{{ $leaveSummary['pending'] }}</span>
                                @endif
                            </button>
                        </li>
                    @endif

                    @if($canViewSensitiveHr)
                    <li class="nav-item" role="presentation">
                        <button class="nav-link"
                                id="tab-documents"
                                data-bs-toggle="pill"
                                data-bs-target="#pane-documents"
                                type="button"
                                role="tab"
                                aria-controls="pane-documents"
                                aria-selected="false">
                            <i class="ti tabler-file-text"></i>
                            <span>Documents</span>
                            <span class="badge bg-label-primary rounded-pill">{{ $uploadedDocsCount }}/{{ count($allDocTypes) }}</span>
                        </button>
                    </li>
                    @endif

                    <li class="nav-item" role="presentation">
                        <button class="nav-link"
                                id="tab-access"
                                data-bs-toggle="pill"
                                data-bs-target="#pane-access"
                                type="button"
                                role="tab"
                                aria-controls="pane-access"
                                aria-selected="false">
                            <i class="ti tabler-shield-lock"></i>
                            <span>Login &amp; Access</span>
                        </button>
                    </li>
                </ul>
            </div>

            <div class="tab-content p-0" id="staffDetailTabContent">

                {{-- 1. OVERVIEW TAB --}}
                <div class="tab-pane fade show active" id="pane-overview" role="tabpanel" aria-labelledby="tab-overview">
                    {{-- Professional Details --}}
                    <div class="card staff-section-card mb-4">
                        <div class="card-header staff-section-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-xs bg-label-primary rounded-circle p-1">
                                    <i class="ti tabler-briefcase"></i>
                                </span>
                                <div>
                                    <h6 class="card-title mb-0 fw-semibold">Professional &amp; Employment Details</h6>
                                </div>
                            </div>
                            @if($isAdmin)
                                <a href="{{ route('tenant.staff.edit', $staff) }}" class="btn btn-xs btn-outline-primary rounded-pill staff-no-print">
                                    <i class="ti tabler-edit me-1"></i> Edit
                                </a>
                            @endif
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-4">
                                <div class="col-sm-6">
                                    <div class="staff-info-label">Designation</div>
                                    <div class="staff-info-value">
                                        {{ $staff->designation ?? '—' }}
                                        @if($staff->designation_hi)
                                            <span class="badge bg-label-warning ms-1">हिं: {{ $staff->designation_hi }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="col-sm-6">
                                    <div class="staff-info-label">Department</div>
                                    <div class="staff-info-value">
                                        {{ $staff->department ?? '—' }}
                                        @if($staff->department_hi)
                                            <span class="badge bg-label-warning ms-1">हिं: {{ $staff->department_hi }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="col-sm-6">
                                    <div class="staff-info-label">Qualification</div>
                                    <div class="staff-info-value">
                                        {{ $staff->qualification ?? '—' }}
                                        @if($staff->qualification_hi)
                                            <span class="badge bg-label-warning ms-1">हिं: {{ $staff->qualification_hi }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="col-sm-3 col-6">
                                    <div class="staff-info-label">Experience</div>
                                    <div class="staff-info-value">{{ $staff->experience_years ?? 0 }} years</div>
                                </div>

                                <div class="col-sm-3 col-6">
                                    <div class="staff-info-label">Employment Type</div>
                                    <div class="staff-info-value">
                                        <span class="badge bg-label-secondary">
                                            {{ $employmentLabels[$staff->employment_type] ?? ucfirst(str_replace('_', ' ', $staff->employment_type ?? '—')) }}
                                        </span>
                                    </div>
                                </div>

                                <div class="col-sm-4">
                                    <div class="staff-info-label">Joining Date &amp; Tenure</div>
                                    <div class="staff-info-value">
                                        {{ $staff->joining_date ? Helpers::formatDate($staff->joining_date) : '—' }}
                                        @if($staff->tenure_label)
                                            <small class="text-muted fw-normal d-block">{{ $staff->tenure_label }}</small>
                                        @endif
                                    </div>
                                </div>

                                @if($canViewSensitiveHr)
                                <div class="col-sm-4">
                                    <div class="staff-info-label">Monthly Salary</div>
                                    <div class="staff-info-value {{ ($activeSalaryStructure?->net_salary ?? $staff->salary) ? 'text-success fw-bold' : '' }}">
                                        @if($hasPayrollModule && $activeSalaryStructure)
                                            {{ Helpers::formatCurrency($activeSalaryStructure->net_salary) }}/mo
                                            <small class="text-muted fw-normal d-block">
                                                Gross: {{ Helpers::formatCurrency($activeSalaryStructure->gross_salary) }}
                                            </small>
                                        @else
                                            {{ $staff->salary ? Helpers::formatCurrency($staff->salary).'/mo' : '—' }}
                                        @endif
                                        @if($hasPayrollModule && $viewer?->hasAnyPermission('can_view_payroll', 'can_manage_payroll'))
                                            <a href="{{ route('tenant.payroll.structures.staff', $staff) }}" class="small fw-semibold text-primary text-decoration-none d-inline-block mt-1 staff-no-print">
                                                <i class="ti tabler-wallet me-1"></i>{{ __('payroll.actions.manage_structure') }}
                                            </a>
                                        @endif
                                    </div>
                                </div>
                                @endif

                                <div class="col-sm-4">
                                    <div class="staff-info-label">Staff Category</div>
                                    <div class="staff-info-value">
                                        <span class="badge bg-label-{{ $staffColor }}">
                                            {{ $typeLabels[$staff->staff_type] ?? '—' }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Personal, Contact & Emergency --}}
                    <div class="card staff-section-card mb-4">
                        <div class="card-header staff-section-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-xs bg-label-info rounded-circle p-1">
                                    <i class="ti tabler-user"></i>
                                </span>
                                <h6 class="card-title mb-0 fw-semibold">Personal &amp; Contact Information / व्यक्तिगत जानकारी</h6>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-4">
                                <div class="col-sm-6">
                                    <div class="staff-info-label">First Name (EN / HI)</div>
                                    <div class="staff-info-value">
                                        {{ $staff->first_name }}
                                        @if($staff->first_name_hi)
                                            <span class="badge bg-label-warning ms-1">हिं: {{ $staff->first_name_hi }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="col-sm-6">
                                    <div class="staff-info-label">Last Name (EN / HI)</div>
                                    <div class="staff-info-value">
                                        {{ $staff->last_name ?? '—' }}
                                        @if($staff->last_name_hi)
                                            <span class="badge bg-label-warning ms-1">हिं: {{ $staff->last_name_hi }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="col-sm-4">
                                    <div class="staff-info-label">Date of Birth</div>
                                    <div class="staff-info-value">
                                        {{ $staff->date_of_birth?->format('d M Y') ?? '—' }}
                                        @if($staff->date_of_birth)
                                            <small class="text-muted fw-normal">({{ $staff->date_of_birth->age }} yrs)</small>
                                        @endif
                                    </div>
                                </div>

                                <div class="col-sm-4">
                                    <div class="staff-info-label">Gender</div>
                                    <div class="staff-info-value text-capitalize">{{ $staff->gender ?? '—' }}</div>
                                </div>

                                <div class="col-sm-4">
                                    <div class="staff-info-label">Blood Group</div>
                                    <div class="staff-info-value">
                                        @if($staff->blood_group)
                                            <span class="badge bg-label-danger rounded-pill">{{ $staff->blood_group }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="col-sm-4">
                                    <div class="staff-info-label">Mobile Number</div>
                                    <div class="staff-info-value">
                                        @if($staff->phone)
                                            <a href="tel:{{ $staff->phone }}" class="text-decoration-none text-heading">
                                                <i class="ti tabler-phone text-primary me-1"></i>{{ $staff->phone }}
                                            </a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="col-sm-4">
                                    <div class="staff-info-label">WhatsApp</div>
                                    <div class="staff-info-value">
                                        @if($staff->whatsapp)
                                            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $staff->whatsapp) }}"
                                               target="_blank"
                                               rel="noopener"
                                               class="text-success text-decoration-none">
                                                <i class="ti tabler-brand-whatsapp me-1"></i>{{ $staff->whatsapp }}
                                            </a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="col-sm-4">
                                    <div class="staff-info-label">Profile Email</div>
                                    <div class="staff-info-value">
                                        @if($staff->email)
                                            <a href="mailto:{{ $staff->email }}" class="text-decoration-none text-heading">
                                                {{ $staff->email }}
                                            </a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </div>
                                </div>

                                @if($canViewSensitiveHr)
                                <div class="col-12">
                                    @if($staff->emergency_contact_name || $staff->emergency_contact_phone)
                                        <div class="staff-emergency-box p-3">
                                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                                <div>
                                                    <div class="fw-semibold text-danger small mb-1">
                                                        <i class="ti tabler-urgent me-1"></i>
                                                        Emergency Contact / आपातकालीन संपर्क
                                                    </div>
                                                    <div class="fw-semibold text-heading">
                                                        {{ $staff->emergency_contact_name ?? 'Not specified' }}
                                                        @if($staff->emergency_contact_phone)
                                                            <span class="text-muted mx-1">&middot;</span>
                                                            <a href="tel:{{ $staff->emergency_contact_phone }}" class="text-decoration-none text-heading">
                                                                {{ $staff->emergency_contact_phone }}
                                                            </a>
                                                        @endif
                                                    </div>
                                                </div>
                                                @if($staff->emergency_contact_phone)
                                                    <button type="button"
                                                            class="btn btn-xs btn-outline-danger rounded-pill staff-no-print"
                                                            data-copy-text="{{ $staff->emergency_contact_phone }}"
                                                            data-copy-label="Emergency Contact"
                                                            onclick="copyCredField(this)">
                                                        <i class="ti tabler-copy me-1"></i> Copy Phone
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    @else
                                        <div class="staff-subpanel p-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                            <div class="small text-muted">
                                                <i class="ti tabler-urgent me-1 text-warning"></i>
                                                No emergency contact recorded yet.
                                            </div>
                                            @if($isAdmin)
                                                <a href="{{ route('tenant.staff.edit', $staff) }}" class="btn btn-xs btn-outline-secondary rounded-pill staff-no-print">
                                                    Add Contact
                                                </a>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                @if($canViewSensitiveHr)
                {{-- 2. IDENTITY & ADDRESS TAB --}}
                <div class="tab-pane fade" id="pane-identity" role="tabpanel" aria-labelledby="tab-identity">
                    {{-- Government Identity --}}
                    <div class="card staff-section-card mb-4">
                        <div class="card-header staff-section-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-xs bg-label-warning rounded-circle p-1">
                                    <i class="ti tabler-id"></i>
                                </span>
                                <h6 class="card-title mb-0 fw-semibold">Identity &amp; KYC / पहचान विवरण</h6>
                            </div>
                            @if($isAdmin)
                                <a href="{{ route('tenant.staff.edit', $staff) }}" class="btn btn-xs btn-outline-primary rounded-pill staff-no-print">
                                    <i class="ti tabler-edit me-1"></i> Edit
                                </a>
                            @endif
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-4">
                                <div class="col-sm-4">
                                    <div class="staff-info-label">Aadhaar Number</div>
                                    <div class="staff-info-value d-flex align-items-center gap-2 flex-wrap">
                                        @if($staff->aadhaar_number)
                                            <span class="font-monospace">XXXX XXXX {{ substr($staff->aadhaar_number, -4) }}</span>
                                            <span class="badge bg-label-success" style="font-size: 0.65rem;">On File</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="col-sm-4">
                                    <div class="staff-info-label">PAN Number</div>
                                    <div class="staff-info-value font-monospace d-flex align-items-center gap-2">
                                        <span>{{ $staff->pan_number ?: '—' }}</span>
                                        @if($staff->pan_number)
                                            <button type="button"
                                                    class="btn btn-xs btn-icon btn-outline-secondary staff-no-print"
                                                    data-copy-text="{{ $staff->pan_number }}"
                                                    data-copy-label="PAN Number"
                                                    onclick="copyCredField(this)"
                                                    title="Copy PAN">
                                                <i class="ti tabler-copy"></i>
                                            </button>
                                        @endif
                                    </div>
                                </div>

                                <div class="col-sm-4">
                                    <div class="staff-info-label">Secondary ID Proof</div>
                                    <div class="staff-info-value">
                                        @if($staff->id_proof_type || $staff->id_proof_number)
                                            {{ $idProofLabels[$staff->id_proof_type] ?? ucfirst(str_replace('_', ' ', (string) $staff->id_proof_type)) ?: 'ID Proof' }}
                                            @if($staff->id_proof_number)
                                                <span class="d-block text-muted font-monospace small mt-1">{{ $staff->id_proof_number }}</span>
                                            @endif
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Residential Address --}}
                    <div class="card staff-section-card mb-4">
                        <div class="card-header staff-section-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-xs bg-label-info rounded-circle p-1">
                                    <i class="ti tabler-map-pin"></i>
                                </span>
                                <h6 class="card-title mb-0 fw-semibold">Residential Address / पता</h6>
                            </div>
                            @if($isAdmin)
                                <a href="{{ route('tenant.staff.edit', $staff) }}" class="btn btn-xs btn-outline-primary rounded-pill staff-no-print">
                                    <i class="ti tabler-edit me-1"></i> Edit
                                </a>
                            @endif
                        </div>
                        <div class="card-body p-4">
                            @if($staff->address)
                                @php
                                    $permLine1 = collect([$staff->address->perm_house_no, $staff->address->perm_street])->filter()->implode(', ');
                                    $permLine2 = collect([$staff->address->perm_village_city, $staff->address->perm_tehsil])->filter()->implode(', ');
                                    $permLine3 = collect([$staff->address->perm_district, $staff->address->perm_state])->filter()->implode(', ');
                                    $permPin = $staff->address->perm_pincode;
                                    $hasPerm = $permLine1 || $permLine2 || $permLine3 || $permPin;

                                    $permAddrHi = collect([
                                        $staff->address->perm_house_no_hi,
                                        $staff->address->perm_street_hi,
                                        $staff->address->perm_village_city_hi,
                                        $staff->address->perm_tehsil_hi,
                                        $staff->address->perm_district_hi,
                                        $staff->address->perm_state_hi,
                                    ])->filter()->implode(', ');

                                    $currLine1 = collect([$staff->address->curr_house_no, $staff->address->curr_street])->filter()->implode(', ');
                                    $currLine2 = collect([$staff->address->curr_village_city, $staff->address->curr_tehsil])->filter()->implode(', ');
                                    $currLine3 = collect([$staff->address->curr_district, $staff->address->curr_state])->filter()->implode(', ');
                                    $currPin = $staff->address->curr_pincode;
                                    $hasCurr = $currLine1 || $currLine2 || $currLine3 || $currPin;
                                @endphp
                                <div class="row g-4">
                                    <div class="col-md-6">
                                        <div class="staff-subpanel p-3 h-100">
                                            <h6 class="fw-bold text-heading mb-2 d-flex align-items-center gap-2">
                                                <i class="ti tabler-home text-primary"></i>
                                                <span>Permanent Address / स्थायी पता</span>
                                            </h6>
                                            @if($hasPerm)
                                                @if($permLine1)
                                                    <p class="fw-medium text-heading mb-1">{{ $permLine1 }}</p>
                                                @endif
                                                @if($permLine2)
                                                    <p class="text-muted small mb-1">{{ $permLine2 }}</p>
                                                @endif
                                                @if($permLine3 || $permPin)
                                                    <p class="text-muted small mb-0">
                                                        {{ $permLine3 }}{{ $permPin ? ($permLine3 ? ' - ' : '') . $permPin : '' }}
                                                    </p>
                                                @endif
                                                @if($permAddrHi)
                                                    <div class="mt-2 pt-2 border-top">
                                                        <small class="text-muted">
                                                            <span class="badge bg-label-warning me-1">हिं</span>
                                                            {{ $permAddrHi }}
                                                        </small>
                                                    </div>
                                                @endif
                                            @else
                                                <p class="text-muted small mb-0">Not specified</p>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="staff-subpanel p-3 h-100">
                                            <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                                                <h6 class="fw-bold text-heading mb-0 d-flex align-items-center gap-2">
                                                    <i class="ti tabler-map-pin-2 text-success"></i>
                                                    <span>Current Address</span>
                                                </h6>
                                                @if($staff->address->same_as_permanent)
                                                    <span class="badge bg-label-info rounded-pill">Same as Permanent</span>
                                                @endif
                                            </div>
                                            @if($staff->address->same_as_permanent)
                                                @if($hasPerm)
                                                    @if($permLine1)
                                                        <p class="fw-medium text-heading mb-1">{{ $permLine1 }}</p>
                                                    @endif
                                                    @if($permLine2)
                                                        <p class="text-muted small mb-1">{{ $permLine2 }}</p>
                                                    @endif
                                                    @if($permLine3 || $permPin)
                                                        <p class="text-muted small mb-0">
                                                            {{ $permLine3 }}{{ $permPin ? ($permLine3 ? ' - ' : '') . $permPin : '' }}
                                                        </p>
                                                    @endif
                                                @else
                                                    <p class="text-muted small mb-0">Same as permanent address</p>
                                                @endif
                                            @elseif($hasCurr)
                                                @if($currLine1)
                                                    <p class="fw-medium text-heading mb-1">{{ $currLine1 }}</p>
                                                @endif
                                                @if($currLine2)
                                                    <p class="text-muted small mb-1">{{ $currLine2 }}</p>
                                                @endif
                                                @if($currLine3 || $currPin)
                                                    <p class="text-muted small mb-0">
                                                        {{ $currLine3 }}{{ $currPin ? ($currLine3 ? ' - ' : '') . $currPin : '' }}
                                                    </p>
                                                @endif
                                            @else
                                                <p class="text-muted small mb-0">Not specified</p>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @else
                                <x-empty-state
                                    icon="map-pin-off"
                                    color="secondary"
                                    compact
                                    title="No address recorded."
                                    description="Permanent and current residential address details have not been added yet."
                                />
                            @endif
                        </div>
                    </div>
                </div>
                @endif

                {{-- 3. ACADEMICS & SCHEDULE TAB --}}
                @if($showAcademicsTab)
                    <div class="tab-pane fade" id="pane-academics" role="tabpanel" aria-labelledby="tab-academics">

                        {{-- Class Teacher Responsibilities --}}
                        @if($classTeacherClasses->isNotEmpty() || $classTeacherSections->isNotEmpty())
                            <div class="card staff-section-card mb-4">
                                <div class="card-header staff-section-header d-flex justify-content-between align-items-center gap-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="avatar avatar-xs bg-label-success rounded-circle p-1">
                                            <i class="ti tabler-school"></i>
                                        </span>
                                        <h6 class="card-title mb-0 fw-semibold">Class Teacher Assignment</h6>
                                    </div>
                                    @if($activeYear)
                                        <span class="badge bg-label-primary rounded-pill">{{ $activeYear->name }}</span>
                                    @endif
                                </div>
                                <div class="card-body p-4">
                                    <div class="row g-3">
                                        @foreach($classTeacherClasses as $ctClass)
                                            <div class="col-sm-6">
                                                <div class="staff-subpanel p-3 d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <div class="fw-bold text-heading">{{ $ctClass->name }}</div>
                                                        <small class="text-muted">Class Teacher</small>
                                                    </div>
                                                    <span class="badge bg-label-info rounded-pill">
                                                        {{ $ctClass->students_count }} students
                                                    </span>
                                                </div>
                                            </div>
                                        @endforeach
                                        @foreach($classTeacherSections as $ctSection)
                                            <div class="col-sm-6">
                                                <div class="staff-subpanel p-3 d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <div class="fw-bold text-heading">
                                                            {{ $ctSection->class?->name ?? 'Class' }} &mdash; {{ $ctSection->name }}
                                                        </div>
                                                        <small class="text-muted">Section Class Teacher</small>
                                                    </div>
                                                    <span class="badge bg-label-info rounded-pill">
                                                        {{ $ctSection->students_count }} students
                                                    </span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- Subject Assignments --}}
                        <div class="card staff-section-card mb-4">
                            <div class="card-header staff-section-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar avatar-xs bg-label-info rounded-circle p-1">
                                        <i class="ti tabler-book"></i>
                                    </span>
                                    <h6 class="card-title mb-0 fw-semibold">Subject Assignments / विषय आवंटन</h6>
                                </div>
                                @if($mergedSubjects->isNotEmpty())
                                    <span class="badge bg-label-primary rounded-pill">
                                        {{ $mergedSubjects->count() }} {{ Str::plural('Assignment', $mergedSubjects->count()) }}
                                    </span>
                                @endif
                            </div>
                            <div class="card-body p-4">
                                @if($mergedSubjects->isNotEmpty())
                                    <div class="app-table-wrapper">
                                        <div class="table-responsive">
                                            <table class="table table-hover mb-0">
                                                <thead>
                                                    <tr>
                                                        <th>Class</th>
                                                        <th>Section</th>
                                                        <th>Subject</th>
                                                        <th>विषय (हिं)</th>
                                                        <th class="text-center">Periods / Wk</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($mergedSubjects as $item)
                                                        <tr>
                                                            <td class="fw-semibold text-heading">{{ $item['class_name'] }}</td>
                                                            <td>
                                                                <span class="badge bg-label-secondary">{{ $item['section_name'] }}</span>
                                                            </td>
                                                            <td class="fw-semibold">{{ $item['subject_name'] }}</td>
                                                            <td class="text-muted">{{ $item['subject_name_hi'] ?: '—' }}</td>
                                                            <td class="text-center">
                                                                @if($item['periods_per_week'])
                                                                    <span class="badge bg-label-info rounded-pill">{{ $item['periods_per_week'] }}</span>
                                                                @else
                                                                    <span class="text-muted">—</span>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                @else
                                    <x-empty-state
                                        icon="book-off"
                                        color="secondary"
                                        compact
                                        title="No subject assignments yet."
                                        description="Assign subjects from Edit Staff or Subject Management."
                                    />
                                @endif
                            </div>
                        </div>

                        {{-- Weekly Timetable Preview --}}
                        @if($hasTimetableModule && $staff->staff_type === 'teaching')
                            <div class="card staff-section-card mb-4">
                                <div class="card-header staff-section-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="avatar avatar-xs bg-label-primary rounded-circle p-1">
                                            <i class="ti tabler-calendar-time"></i>
                                        </span>
                                        <div>
                                            <h6 class="card-title mb-0 fw-semibold">Weekly Teaching Schedule</h6>
                                            @if($activeYear)
                                                <small class="text-muted">{{ $activeYear->name }} &middot; {{ $timetableEntriesCount }} scheduled periods</small>
                                            @endif
                                        </div>
                                    </div>
                                    @if($viewer?->hasAnyPermission('can_view_timetable', 'can_manage_timetable'))
                                        <a href="{{ route('tenant.timetable.teacher', ['teacher_id' => $staff->id]) }}"
                                           class="btn btn-xs btn-outline-primary rounded-pill staff-no-print">
                                            <i class="ti tabler-external-link me-1"></i> Full Timetable
                                        </a>
                                    @endif
                                </div>
                                <div class="card-body p-4">
                                    @if(count($timetablePeriods) > 0)
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-sm mb-0">
                                                <thead>
                                                    <tr>
                                                        <th class="text-center" style="width: 72px;">Period</th>
                                                        @foreach($timetableDays as $dayNum => $dayName)
                                                            <th class="text-center">{{ substr($dayName, 0, 3) }}</th>
                                                        @endforeach
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach(($timetableScheduleRows ?? []) as $ttRow)
                                                        @php
                                                            $periodNum = $ttRow['period_number'];
                                                            $hasPeriodEntries = ! empty($timetableGrid[$periodNum]);
                                                        @endphp
                                                        @if($ttRow['is_break'] || $hasPeriodEntries)
                                                            <tr class="{{ $ttRow['is_break'] ? 'table-secondary' : '' }}">
                                                                <td class="text-center align-middle fw-bold text-heading">
                                                                    @if($ttRow['is_break'])
                                                                        <span class="badge bg-label-secondary">{{ $ttRow['label'] }}</span>
                                                                    @else
                                                                        {{ $ttRow['code'] }}
                                                                    @endif
                                                                    @if($ttRow['time_range'])
                                                                        <div class="text-muted fw-normal" style="font-size: 0.65rem;">{{ $ttRow['time_range'] }}</div>
                                                                    @endif
                                                                </td>
                                                                @foreach($timetableDays as $dayNum => $dayName)
                                                                    @php
                                                                        $cellEntries = $timetableGrid[$periodNum][$dayNum] ?? [];
                                                                        $hasConflict = count($cellEntries) > 1;
                                                                        $isBreakCell = $ttRow['is_break'] || ($ttRow['break_days'][$dayNum] ?? false);
                                                                    @endphp
                                                                    <td class="staff-timetable-cell p-2">
                                                                        @if($cellEntries !== [])
                                                                            <div class="d-flex flex-column gap-1">
                                                                                @if($hasConflict)
                                                                                    <span class="badge bg-label-warning align-self-start" style="font-size: 0.65rem;">
                                                                                        Clash ({{ count($cellEntries) }})
                                                                                    </span>
                                                                                @endif
                                                                                @foreach($cellEntries as $entry)
                                                                                    <div class="staff-timetable-slot {{ $hasConflict ? 'border border-warning-subtle rounded p-1' : '' }}">
                                                                                        <div class="fw-semibold text-primary small text-truncate" title="{{ $entry->subject_name }}">
                                                                                            {{ $entry->subject_name }}
                                                                                        </div>
                                                                                        <div class="text-muted" style="font-size: 0.72rem;">
                                                                                            {{ $entry->class?->name ?? 'Class' }}{{ $entry->section ? ' - '.$entry->section->name : '' }}
                                                                                        </div>
                                                                                        @if($entry->room_number)
                                                                                            <div class="text-muted" style="font-size: 0.68rem;">
                                                                                                Rm {{ $entry->room_number }}
                                                                                            </div>
                                                                                        @endif
                                                                                    </div>
                                                                                @endforeach
                                                                            </div>
                                                                        @elseif($isBreakCell)
                                                                            <div class="text-center text-muted small py-2">{{ $ttRow['break_day_labels'][$dayNum] ?? $ttRow['label'] }}</div>
                                                                        @else
                                                                            <div class="text-center text-muted small py-2">&mdash;</div>
                                                                        @endif
                                                                    </td>
                                                                @endforeach
                                                            </tr>
                                                        @endif
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @else
                                        <x-empty-state
                                            icon="calendar-off"
                                            color="secondary"
                                            compact
                                            title="No timetable periods scheduled."
                                            description="Once periods are allocated in Timetable Management, the weekly schedule appears here."
                                        />
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- 4. ATTENDANCE & LEAVE TAB --}}
                @if($showAttendanceTab)
                    <div class="tab-pane fade" id="pane-attendance" role="tabpanel" aria-labelledby="tab-attendance">
                        @if($hasAttendanceModule)
                            <div class="card staff-section-card mb-4">
                                <div class="card-header staff-section-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="avatar avatar-xs bg-label-success rounded-circle p-1">
                                            <i class="ti tabler-calendar-check"></i>
                                        </span>
                                        <div>
                                            <h6 class="card-title mb-0 fw-semibold">Attendance Overview ({{ now()->format('F Y') }})</h6>
                                            <small class="text-muted">{{ $attendanceSummary['working_days'] }} working days recorded school-wide</small>
                                        </div>
                                    </div>
                                    <div class="d-flex gap-2 staff-no-print">
                                        @if($viewer?->hasPermission('can_mark_staff_attendance'))
                                            <a href="{{ route('tenant.attendance.staff.index') }}" class="btn btn-xs btn-outline-primary rounded-pill">
                                                <i class="ti tabler-check me-1"></i> Mark Today
                                            </a>
                                        @endif
                                        @if($viewer?->hasPermission('can_view_attendance_reports'))
                                            <a href="{{ route('tenant.attendance.reports.staff.monthly') }}" class="btn btn-xs btn-outline-secondary rounded-pill">
                                                <i class="ti tabler-chart-bar me-1"></i> Monthly Report
                                            </a>
                                        @endif
                                    </div>
                                </div>

                                <div class="card-body p-4">
                                    {{-- Monthly Breakdown KPIs --}}
                                    <div class="row g-3 mb-4">
                                        @foreach([
                                            ['Present', $attendanceSummary['present'], 'success'],
                                            ['Absent', $attendanceSummary['absent'], 'danger'],
                                            ['Late', $attendanceSummary['late'], 'warning'],
                                            ['Half Day', $attendanceSummary['half_day'], 'info'],
                                            ['Leave', $attendanceSummary['leave'], 'secondary'],
                                        ] as [$attLabel, $attCount, $attColor])
                                            <div class="col-4 col-sm-2">
                                                <div class="staff-subpanel p-2 text-center">
                                                    <div class="fw-bold fs-5 text-{{ $attColor }}">{{ $attCount }}</div>
                                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $attLabel }}</div>
                                                </div>
                                            </div>
                                        @endforeach

                                        <div class="col-12 col-sm-2">
                                            @php
                                                $attPct = $attendanceSummary['percentage'];
                                                $pctColor = $attPct === null ? 'secondary' : ($attPct >= 90 ? 'success' : ($attPct >= 75 ? 'warning' : 'danger'));
                                            @endphp
                                            <div class="staff-subpanel p-2 text-center">
                                                <div class="fw-bold fs-5 text-{{ $pctColor }}">
                                                    {{ $attPct !== null ? $attPct.'%' : '—' }}
                                                </div>
                                                <div class="text-muted" style="font-size: 0.72rem;">Rate</div>
                                            </div>
                                        </div>
                                    </div>

                                    @if($attendanceSummary['percentage'] !== null)
                                        <div class="mb-4">
                                            <div class="d-flex justify-content-between small mb-1">
                                                <span class="text-muted">Monthly Presence Rate</span>
                                                <span class="fw-semibold text-{{ $pctColor }}">{{ $attendanceSummary['percentage'] }}%</span>
                                            </div>
                                            <div class="progress" style="height: 8px;">
                                                <div class="progress-bar bg-{{ $pctColor }}"
                                                     role="progressbar"
                                                     style="width: {{ min(100, $attendanceSummary['percentage']) }}%"
                                                     aria-valuenow="{{ $attendanceSummary['percentage'] }}"
                                                     aria-valuemin="0"
                                                     aria-valuemax="100"></div>
                                            </div>
                                        </div>
                                    @endif

                                    @if($recentAttendance->isNotEmpty())
                                        <h6 class="fw-semibold small text-uppercase text-muted mb-2">Recent Attendance Log</h6>
                                        <div class="app-table-wrapper">
                                            <div class="table-responsive">
                                                <table class="table table-hover mb-0">
                                                    <thead>
                                                        <tr>
                                                            <th>Date</th>
                                                            <th>Status</th>
                                                            <th>In / Out</th>
                                                            <th>Remarks</th>
                                                            <th>Marked By</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($recentAttendance as $record)
                                                            @php
                                                                $recColor = $todayAttendanceColors[$record->status] ?? 'secondary';
                                                                $recLabel = explode('/', $todayAttendanceLabels[$record->status] ?? ucfirst($record->status))[0];
                                                            @endphp
                                                            <tr>
                                                                <td>
                                                                    <span class="fw-semibold text-heading">{{ $record->date?->format('d M Y') }}</span>
                                                                    <small class="text-muted d-block">{{ $record->date?->format('l') }}</small>
                                                                </td>
                                                                <td>
                                                                    <span class="badge bg-label-{{ $recColor }} rounded-pill">
                                                                        {{ trim($recLabel) }}
                                                                    </span>
                                                                </td>
                                                                <td class="small font-monospace">
                                                                    @if($record->in_time || $record->out_time)
                                                                        {{ $record->in_time ?: '—' }} &rarr; {{ $record->out_time ?: '—' }}
                                                                    @else
                                                                        <span class="text-muted">—</span>
                                                                    @endif
                                                                </td>
                                                                <td class="small text-muted">{{ $record->remarks ?: '—' }}</td>
                                                                <td class="small text-muted">{{ $record->markedBy?->name ?? '—' }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    @else
                                        <x-empty-state
                                            icon="calendar-off"
                                            color="secondary"
                                            compact
                                            title="No attendance records yet."
                                            description="Daily check-ins and attendance statuses will appear here once marked."
                                        />
                                    @endif
                                </div>
                            </div>
                        @endif

                        @if($hasLeaveModule)
                            <div class="card staff-section-card mb-4">
                                <div class="card-header staff-section-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="avatar avatar-xs bg-label-warning rounded-circle p-1">
                                            <i class="ti tabler-calendar-minus"></i>
                                        </span>
                                        <h6 class="card-title mb-0 fw-semibold">Leave History ({{ now()->year }})</h6>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <span class="badge bg-label-success rounded-pill">{{ $leaveSummary['approved_days'] }} Days Approved</span>
                                        @if($leaveSummary['pending'] > 0)
                                            <span class="badge bg-label-warning rounded-pill">{{ $leaveSummary['pending'] }} Pending</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="card-body p-4">
                                    @if($recentLeaves->isNotEmpty())
                                        <div class="app-table-wrapper">
                                            <div class="table-responsive">
                                                <table class="table table-hover mb-0">
                                                    <thead>
                                                        <tr>
                                                            <th>{{ __('leave.index.leave_type') }}</th>
                                                            <th>{{ __('leave.index.duration') }}</th>
                                                            <th>{{ __('leave.index.days') }}</th>
                                                            <th>{{ __('leave.index.reason') }}</th>
                                                            <th class="text-center">{{ __('leave.index.status') }}</th>
                                                            <th class="text-center staff-no-print">{{ __('leave.index.view') }}</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($recentLeaves as $leave)
                                                            <tr>
                                                                <td>
                                                                    <span class="badge bg-label-primary">{{ $leave->leaveType?->localized('name', __('leave.notification.leave')) ?? __('leave.notification.leave') }}</span>
                                                                </td>
                                                                <td class="small">
                                                                    <span class="fw-semibold text-heading">{{ $leave->from_date?->format('d M Y') }}</span>
                                                                    <small class="text-muted d-block">{{ __('leave.table.to') }} {{ $leave->to_date?->format('d M Y') }}</small>
                                                                </td>
                                                                <td>
                                                                    <span class="fw-bold">{{ $leave->total_days }}</span>
                                                                    <small class="text-muted">{{ trans_choice('leave.days', $leave->total_days, ['count' => $leave->total_days]) }}</small>
                                                                </td>
                                                                <td class="small text-muted" style="max-width: 190px;">
                                                                    {{ Str::limit($leave->reason, 55) }}
                                                                </td>
                                                                <td class="text-center">
                                                                    <span class="badge bg-label-{{ $leave->statusColor() }} rounded-pill">
                                                                        {{ $leave->statusLabel() }}
                                                                    </span>
                                                                </td>
                                                                <td class="text-center staff-no-print">
                                                                    <a href="{{ route('tenant.leave.show', $leave) }}"
                                                                       class="btn btn-xs btn-icon btn-outline-primary"
                                                                       title="{{ __('leave.show.view_application') }}">
                                                                        <i class="ti tabler-eye"></i>
                                                                    </a>
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    @else
                                        <x-empty-state
                                            icon="calendar-check"
                                            color="secondary"
                                            compact
                                            title="No leave applications found."
                                            description="Leave requests submitted by this staff member will appear here."
                                        />
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                @if($canViewSensitiveHr)
                {{-- 5. DOCUMENTS TAB --}}
                <div class="tab-pane fade" id="pane-documents" role="tabpanel" aria-labelledby="tab-documents">
                    <div class="card staff-section-card mb-4">
                        <div class="card-header staff-section-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-xs bg-label-danger rounded-circle p-1">
                                    <i class="ti tabler-file-text"></i>
                                </span>
                                <div>
                                    <h6 class="card-title mb-0 fw-semibold">Documents &amp; Verification / दस्तावेज़</h6>
                                    <small class="text-muted">
                                        {{ $uploadedDocsCount }} of {{ count($allDocTypes) }} uploaded &middot;
                                        {{ $verifiedDocsCount }} verified
                                        @if($pendingDocsCount > 0)
                                            &middot; {{ $pendingDocsCount }} pending verification
                                        @endif
                                    </small>
                                </div>
                            </div>

                            @if($isAdmin)
                                <a href="{{ route('tenant.staff.edit', $staff) }}" class="btn btn-xs btn-outline-primary rounded-pill staff-no-print">
                                    <i class="ti tabler-upload me-1"></i> Upload / Manage
                                </a>
                            @endif
                        </div>

                        <div class="card-body p-4">
                            {{-- Document Status Filter Chips --}}
                            <div class="d-flex align-items-center flex-wrap gap-2 mb-3 staff-no-print" id="staffDocFilters">
                                <button type="button" class="staff-filter-chip active" data-doc-filter="all">
                                    All ({{ count($allDocTypes) }})
                                </button>
                                <button type="button" class="staff-filter-chip" data-doc-filter="uploaded">
                                    Uploaded ({{ $uploadedDocsCount }})
                                </button>
                                <button type="button" class="staff-filter-chip" data-doc-filter="verified">
                                    Verified ({{ $verifiedDocsCount }})
                                </button>
                                <button type="button" class="staff-filter-chip" data-doc-filter="pending">
                                    Pending ({{ $pendingDocsCount }})
                                </button>
                                <button type="button" class="staff-filter-chip" data-doc-filter="missing">
                                    Missing ({{ $missingDocsCount }})
                                </button>
                            </div>

                            <div class="row g-3" id="staffDocGrid">
                                @foreach($allDocTypes as $type => $label)
                                    @php
                                        $doc = $uploadedDocs->get($type);
                                        $docState = ! $doc ? 'missing' : ($doc->is_verified ? 'verified' : 'pending');
                                        $ext = $doc ? strtolower(pathinfo((string) $doc->file_path, PATHINFO_EXTENSION)) : '';
                                        $docIcon = match (true) {
                                            ! $doc => 'file-off',
                                            $ext === 'pdf' => 'file-type-pdf',
                                            in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) => 'photo',
                                            default => 'file-check',
                                        };
                                    @endphp
                                    <div class="col-md-6 staff-doc-item" data-doc-state="{{ $docState }}">
                                        <div class="staff-doc-card is-{{ $docState }} p-3 h-100 d-flex align-items-center justify-content-between gap-2">
                                            <div class="d-flex align-items-center gap-3 min-w-0 flex-grow-1">
                                                <div class="avatar avatar-sm flex-shrink-0">
                                                    <span class="avatar-initial rounded-circle bg-label-{{ $doc ? ($doc->is_verified ? 'success' : 'warning') : 'secondary' }}">
                                                        <i class="ti tabler-{{ $docIcon }}"></i>
                                                    </span>
                                                </div>
                                                <div class="min-w-0 flex-grow-1">
                                                    <div class="fw-semibold text-heading small text-truncate" title="{{ $label }}">
                                                        {{ $label }}
                                                    </div>
                                                    @if($doc)
                                                        <div class="text-muted small text-truncate" title="{{ $doc->original_name }}">
                                                            {{ $doc->original_name }}
                                                        </div>
                                                        <div class="d-flex align-items-center gap-2 mt-1 flex-wrap">
                                                            @if($doc->is_verified)
                                                                <span class="badge bg-label-success rounded-pill" style="font-size: 0.66rem;">
                                                                    <i class="ti tabler-shield-check me-1"></i> Verified
                                                                </span>
                                                            @else
                                                                <span class="badge bg-label-warning rounded-pill" style="font-size: 0.66rem;">
                                                                    Pending Verification
                                                                </span>
                                                            @endif
                                                            @if($doc->created_at)
                                                                <small class="text-muted" style="font-size: 0.68rem;">
                                                                    {{ $doc->created_at->format('d M Y') }}
                                                                </small>
                                                            @endif
                                                        </div>
                                                    @else
                                                        <div class="text-muted small">Not uploaded</div>
                                                    @endif
                                                </div>
                                            </div>

                                            @if($doc)
                                                <div class="d-flex align-items-center gap-1 flex-shrink-0 staff-no-print">
                                                    <a href="{{ Storage::url($doc->file_path) }}"
                                                       target="_blank"
                                                       rel="noopener"
                                                       class="btn btn-sm btn-icon btn-outline-primary"
                                                       title="Preview Document">
                                                        <i class="ti tabler-eye"></i>
                                                    </a>
                                                    <a href="{{ Storage::url($doc->file_path) }}"
                                                       download="{{ $doc->original_name }}"
                                                       class="btn btn-sm btn-icon btn-outline-secondary"
                                                       title="Download Document">
                                                        <i class="ti tabler-download"></i>
                                                    </a>
                                                    @if($isAdmin)
                                                        <form action="{{ route('tenant.staff.documents.verify', $doc) }}"
                                                              method="POST"
                                                              class="d-inline"
                                                              data-preserve-tab="#pane-documents">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit"
                                                                    class="btn btn-sm btn-icon btn-outline-{{ $doc->is_verified ? 'warning' : 'success' }}"
                                                                    title="{{ $doc->is_verified ? 'Mark as Unverified' : 'Mark as Verified' }}">
                                                                <i class="ti tabler-{{ $doc->is_verified ? 'shield-x' : 'shield-check' }}"></i>
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div id="staffDocFilterEmpty" class="d-none mt-3">
                                <x-empty-state
                                    icon="filter-off"
                                    color="secondary"
                                    compact
                                    title="No documents match this filter."
                                />
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                {{-- 6. LOGIN & ACCESS TAB --}}
                <div class="tab-pane fade" id="pane-access" role="tabpanel" aria-labelledby="tab-access">
                    {{-- Portal Credentials Card --}}
                    <div class="card staff-section-card mb-4">
                        <div class="card-header staff-section-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-xs bg-label-primary rounded-circle p-1">
                                    <i class="ti tabler-key"></i>
                                </span>
                                <h6 class="card-title mb-0 fw-semibold">Staff Portal Authentication &amp; Security</h6>
                            </div>
                            @if($staff->user)
                                <span class="badge rounded-pill {{ $staff->user->is_active ? 'bg-success' : 'bg-danger' }}">
                                    {{ $staff->user->is_active ? 'Active Login Enabled' : 'Account Suspended' }}
                                </span>
                            @endif
                        </div>
                        <div class="card-body p-4">
                            @if($staff->user)
                                <div class="row g-4">
                                    <div class="col-sm-6">
                                        <div class="staff-info-label">Username / Login Email</div>
                                        <div class="d-flex align-items-center gap-2">
                                            <code class="text-primary fw-bold fs-6 text-break">{{ $staff->user->email }}</code>
                                            <button type="button"
                                                    class="btn btn-xs btn-icon btn-outline-secondary staff-no-print"
                                                    data-copy-text="{{ $staff->user->email }}"
                                                    data-copy-label="Login Email"
                                                    onclick="copyCredField(this)"
                                                    title="Copy Username">
                                                <i class="ti tabler-copy"></i>
                                            </button>
                                        </div>
                                        <small class="text-muted">Primary portal sign-in email.</small>
                                    </div>

                                    <div class="col-sm-6">
                                        <div class="staff-info-label">Portal Role</div>
                                        <div class="staff-info-value">
                                            <span class="badge bg-label-primary rounded-pill px-3 py-1">
                                                {{ ucfirst(str_replace('_', ' ', $staff->user->role)) }}
                                            </span>
                                        </div>
                                        <small class="text-muted">Determines default dashboard and modules.</small>
                                    </div>

                                    <div class="col-sm-6">
                                        <div class="staff-info-label">Mobile / WhatsApp Sign-In</div>
                                        <div class="staff-info-value font-monospace">
                                            {{ $staff->phone ?: ($staff->whatsapp ?: '—') }}
                                        </div>
                                        <small class="text-muted">Staff can also log in using their registered 10-digit mobile or WhatsApp number.</small>
                                    </div>

                                    <div class="col-sm-6">
                                        <div class="staff-info-label">Default Initial Password</div>
                                        <div class="d-flex align-items-center gap-2">
                                            <code class="text-heading fw-semibold">{{ $staff->employee_code }}</code>
                                            <button type="button"
                                                    class="btn btn-xs btn-icon btn-outline-secondary staff-no-print"
                                                    data-copy-text="{{ $staff->employee_code }}"
                                                    data-copy-label="Default Password"
                                                    onclick="copyCredField(this)"
                                                    title="Copy Default Password">
                                                <i class="ti tabler-copy"></i>
                                            </button>
                                        </div>
                                        <small class="text-muted">
                                            Created {{ $staff->user->created_at?->format('d M Y, h:i A') ?? '—' }}
                                        </small>
                                    </div>
                                </div>

                                <div class="alert alert-primary d-flex align-items-start gap-2 mt-4 mb-3">
                                    <i class="ti tabler-info-circle fs-5 mt-1 flex-shrink-0"></i>
                                    <div class="small">
                                        <strong>Staff Portal Login URL:</strong>
                                        <code class="ms-1 text-break">{{ route('tenant.staff.login') }}</code>
                                    </div>
                                </div>

                                <div class="d-flex align-items-center flex-wrap gap-2 mt-3 staff-no-print">
                                    <button type="button"
                                            class="btn btn-outline-primary btn-sm"
                                            data-bs-toggle="modal"
                                            data-bs-target="#loginCredentialsModal">
                                        <i class="ti tabler-clipboard me-1"></i> Share / Print Login Slip
                                    </button>
                                    @if($isAdmin)
                                        <button type="button"
                                                class="btn btn-primary btn-sm"
                                                data-bs-toggle="modal"
                                                data-bs-target="#resetPasswordModal">
                                            <i class="ti tabler-key me-1"></i> Reset Password
                                        </button>
                                    @endif
                                </div>
                            @else
                                <x-empty-state
                                    icon="user-off"
                                    color="secondary"
                                    compact
                                    title="No Login Account Linked"
                                    description="This staff profile is not currently connected to a portal user account."
                                />
                            @endif
                        </div>
                    </div>

                    {{-- Role Permissions Summary --}}
                    @if($staff->user)
                        <div class="card staff-section-card mb-4">
                            <div class="card-header staff-section-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar avatar-xs bg-label-success rounded-circle p-1">
                                        <i class="ti tabler-shield-check"></i>
                                    </span>
                                    <div>
                                        <h6 class="card-title mb-0 fw-semibold">Portal Permissions</h6>
                                        @if($staff->user->isStaff() && $totalPermissionCount > 0)
                                            <small class="text-muted">{{ $enabledPermissionCount }} of {{ $totalPermissionCount }} enabled capabilities</small>
                                        @endif
                                    </div>
                                </div>
                                @if($isAdmin && $staff->user->isStaff())
                                    <a href="{{ route('tenant.staff.permissions.edit', $staff->user_id) }}"
                                       class="btn btn-xs btn-outline-primary rounded-pill staff-no-print">
                                        <i class="ti tabler-shield-cog me-1"></i> Configure Permissions
                                    </a>
                                @endif
                            </div>

                            <div class="card-body p-4">
                                @if($staff->user->isSchoolAdmin())
                                    <div class="alert alert-success d-flex align-items-center gap-2 mb-0">
                                        <i class="ti tabler-crown fs-4 flex-shrink-0"></i>
                                        <div class="small">
                                            <strong>School Administrator:</strong> This account has full administrative access across all enabled school modules.
                                        </div>
                                    </div>
                                @elseif($permissionGroups->isNotEmpty())
                                    <div class="row g-3">
                                        @foreach($permissionGroups as $groupName => $items)
                                            <div class="col-md-6">
                                                <div class="staff-subpanel p-3 h-100">
                                                    <div class="staff-info-label mb-2">{{ $groupName }}</div>
                                                    <div class="d-flex flex-column gap-2">
                                        @foreach($items as $permItem)
                                            <div class="staff-perm-pill d-flex align-items-center justify-content-between gap-2 {{ $permItem['granted'] ? 'is-granted' : '' }}">
                                                <span class="d-flex align-items-center gap-2 {{ $permItem['granted'] ? 'fw-semibold text-heading' : 'text-muted' }}">
                                                                    <i class="ti {{ $permItem['icon'] }} {{ $permItem['granted'] ? 'text-success' : 'text-muted' }}"></i>
                                                                    <span>{{ $permItem['label'] }}</span>
                                                                </span>
                                                                <i class="ti {{ $permItem['granted'] ? 'tabler-circle-check text-success' : 'tabler-minus text-muted' }}"></i>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <x-empty-state
                                        icon="shield-off"
                                        color="secondary"
                                        compact
                                        title="No configurable permissions."
                                    />
                                @endif
                            </div>
                        </div>
                    @endif

                    {{-- Library Membership (when library module enabled and staff is a member) --}}
                    @if($hasLibraryModule && $libraryMember)
                        <div class="card staff-section-card mb-4">
                            <div class="card-header staff-section-header d-flex justify-content-between align-items-center gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar avatar-xs bg-label-info rounded-circle p-1">
                                        <i class="ti tabler-books"></i>
                                    </span>
                                    <h6 class="card-title mb-0 fw-semibold">Library Membership</h6>
                                </div>
                                <span class="badge bg-label-{{ $libraryMember->is_active ? 'success' : 'secondary' }} rounded-pill">
                                    {{ $libraryMember->member_number }}
                                </span>
                            </div>
                            <div class="card-body p-4">
                                <div class="row g-3 mb-3">
                                    <div class="col-sm-4">
                                        <div class="staff-info-label">Active Issued Books</div>
                                        <div class="staff-info-value">
                                            {{ $libraryMember->active_issues_count }} / {{ $libraryMember->max_books_allowed }}
                                        </div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="staff-info-label">Membership Start</div>
                                        <div class="staff-info-value">{{ $libraryMember->membership_start?->format('d M Y') ?? '—' }}</div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="staff-info-label">Expiry Date</div>
                                        <div class="staff-info-value">{{ $libraryMember->membership_expiry?->format('d M Y') ?? 'No expiry' }}</div>
                                    </div>
                                </div>

                                @if($libraryMember->activeIssues->isNotEmpty())
                                    <div class="d-flex flex-column gap-2">
                                        @foreach($libraryMember->activeIssues as $issue)
                                            <div class="staff-subpanel p-2 d-flex justify-content-between align-items-center gap-2">
                                                <div>
                                                    <div class="fw-semibold small text-heading">{{ $issue->book?->title ?? 'Book' }}</div>
                                                    <small class="text-muted">Due: {{ $issue->due_date?->format('d M Y') ?? '—' }}</small>
                                                </div>
                                                <span class="badge bg-label-{{ $issue->status === 'overdue' ? 'danger' : 'info' }} rounded-pill">
                                                    {{ ucfirst($issue->status) }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif

                    {{-- Transport Assignment (Commuter Pass & Driver/Attendant Duty) --}}
                    @if(($hasTransportModule ?? false) && (($transportAllocation ?? null) || ($transportCrewProfile ?? null)))
                        @php $canAccessTransportModule = auth('tenant')->user()?->hasAnyPermission('can_view_transport', 'can_manage_transport') ?? false; @endphp
                        @if($transportAllocation ?? null)
                            <div class="card staff-section-card mb-4">
                                <div class="card-header staff-section-header d-flex justify-content-between align-items-center gap-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="avatar avatar-xs bg-label-warning rounded-circle p-1">
                                            <i class="ti tabler-bus"></i>
                                        </span>
                                        <h6 class="card-title mb-0 fw-semibold">Staff Transport Pass</h6>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-label-primary rounded-pill font-monospace">
                                            {{ $transportAllocation->pass_number }}
                                        </span>
                                        @if($canAccessTransportModule)
                                            <a href="{{ route('tenant.transport.allocations.pass', $transportAllocation) }}"
                                               target="_blank"
                                               class="btn btn-xs btn-outline-primary rounded-pill">
                                                <i class="ti tabler-printer me-1"></i> Pass
                                            </a>
                                        @endif
                                    </div>
                                </div>
                                <div class="card-body p-4">
                                    <div class="row g-3">
                                        <div class="col-sm-4">
                                            <div class="staff-info-label">Route</div>
                                            <div class="staff-info-value">
                                                {{ $transportAllocation->route?->route_code }} — {{ $transportAllocation->route?->displayName() }}
                                            </div>
                                        </div>
                                        <div class="col-sm-4">
                                            <div class="staff-info-label">Pickup Stop</div>
                                            <div class="staff-info-value">
                                                {{ $transportAllocation->pickupStop?->displayName() ?? 'Route Start' }}
                                                @if($transportAllocation->pickupStop?->pickup_time)
                                                    <small class="text-muted">({{ $transportAllocation->pickupStop->pickup_time }})</small>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="col-sm-4">
                                            <div class="staff-info-label">Vehicle</div>
                                            <div class="staff-info-value">
                                                {{ $transportAllocation->route?->vehicle?->registration_number ?? '—' }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if($transportCrewProfile ?? null)
                            @php
                                $crewRoles = \App\Models\TransportStaff::roleLabels();
                                $assignedCrewRoutes = $transportCrewProfile->driverRoutes->merge($transportCrewProfile->attendantRoutes)->unique('id');
                            @endphp
                            <div class="card staff-section-card mb-4">
                                <div class="card-header staff-section-header d-flex justify-content-between align-items-center gap-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="avatar avatar-xs bg-label-success rounded-circle p-1">
                                            <i class="ti tabler-steering-wheel"></i>
                                        </span>
                                        <h6 class="card-title mb-0 fw-semibold">Transport Crew Duty ({{ $crewRoles[$transportCrewProfile->role] ?? ucfirst($transportCrewProfile->role) }})</h6>
                                    </div>
                                    <span class="badge bg-label-{{ $transportCrewProfile->isLicenseExpired() ? 'danger' : 'success' }} rounded-pill">
                                        {{ ucfirst(str_replace('_', ' ', $transportCrewProfile->status)) }}
                                    </span>
                                </div>
                                <div class="card-body p-4">
                                    <div class="row g-3 mb-3">
                                        <div class="col-sm-4">
                                            <div class="staff-info-label">Badge / Code</div>
                                            <div class="staff-info-value">{{ $transportCrewProfile->badge_number ?: ($transportCrewProfile->employee_code ?: '—') }}</div>
                                        </div>
                                        <div class="col-sm-4">
                                            <div class="staff-info-label">Driving License</div>
                                            <div class="staff-info-value font-monospace">{{ $transportCrewProfile->license_number ?: '—' }}</div>
                                        </div>
                                        <div class="col-sm-4">
                                            <div class="staff-info-label">License Expiry</div>
                                            <div class="staff-info-value {{ $transportCrewProfile->isLicenseExpired() ? 'text-danger' : '' }}">
                                                {{ $transportCrewProfile->license_expiry_date?->format('d M Y') ?? '—' }}
                                            </div>
                                        </div>
                                    </div>
                                    @if($assignedCrewRoutes->isNotEmpty())
                                        <div class="d-flex flex-wrap gap-2">
                                            @foreach($assignedCrewRoutes as $crewRoute)
                                                <span class="badge bg-label-primary rounded-pill px-3 py-2">
                                                    <i class="ti tabler-route me-1"></i> {{ $crewRoute->route_code }} — {{ $crewRoute->displayName() }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif
                    @endif
                </div>

            </div>
        </div>
    </div>
</div>

@if($isAdmin)
{{-- Change Status Modal --}}
<div class="modal fade" id="changeStatusModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <form action="{{ route('tenant.staff.status', $staff) }}" method="POST">
                @csrf
                @method('PATCH')
                <div class="modal-header border-bottom py-3">
                    <h5 class="modal-title fs-6 fw-bold">
                        <i class="ti tabler-refresh me-1 text-warning"></i> Change Status
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <label class="form-label fw-semibold small">Employment Status</label>
                    <select name="status" class="form-select">
                        @foreach(['active' => 'Active', 'inactive' => 'Inactive', 'on_leave' => 'On Leave', 'resigned' => 'Resigned', 'terminated' => 'Terminated'] as $val => $lbl)
                            <option value="{{ $val }}" {{ $staff->status === $val ? 'selected' : '' }}>
                                {{ $lbl }}
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted d-block mt-2">
                        Only <strong>Active</strong> staff retain portal login access.
                    </small>
                </div>
                <div class="modal-footer border-top py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary">Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Reset Password Modal --}}
<div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-labelledby="staffResetPasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <form action="{{ route('tenant.staff.reset-password', $staff) }}" method="POST">
                @csrf
                <div class="modal-header border-bottom py-3">
                    <h5 class="modal-title fs-6 fw-bold" id="staffResetPasswordModalLabel">
                        <i class="ti tabler-key me-1 text-info"></i> Reset Password
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-info small mb-3">
                        <i class="ti tabler-info-circle me-1"></i>
                        Leave blank to reset to the <strong>employee code</strong>:
                        <code class="d-block mt-1">{{ $staff->employee_code }}</code>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold small">New Password <span class="text-muted fw-normal">(optional)</span></label>
                        <input type="text"
                               name="password"
                               id="staffResetPassword"
                               class="form-control form-control-sm"
                               placeholder="Leave blank = employee code"
                               minlength="6">
                        <div class="form-text small">Min 6 characters if setting a custom password.</div>
                    </div>
                </div>
                <div class="modal-footer border-top py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-info">
                        <i class="ti tabler-key me-1"></i> Reset Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Portal Login Info Modal --}}
@include('tenant.partials.login-credentials-modal', [
    'user' => $staff->user,
    'portalLabel' => 'Staff Portal (' . ucfirst(str_replace('_', ' ', $staff->user?->role ?? 'staff')) . ')',
    'portalKey' => \App\Models\TenantUser::PORTAL_STAFF,
    'personName' => $staff->full_name,
    'loginMobile' => $staff->phone ?: $staff->whatsapp,
    'defaultPasswordNote' => 'Employee Code:',
    'defaultPasswordValue' => $staff->employee_code,
    'canManage' => $isAdmin,
])

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const storageKey = 'staff_show_restore_tab_{{ $staff->id }}';
    const tabList = document.getElementById('staffDetailTabs');

    function activateStaffTab(targetSelector) {
        if (!tabList || !targetSelector) {
            return;
        }
        const trigger = tabList.querySelector('[data-bs-target="' + targetSelector + '"]');
        if (trigger && typeof bootstrap !== 'undefined' && bootstrap.Tab) {
            bootstrap.Tab.getOrCreateInstance(trigger).show();
        }
    }

    const pendingRestore = sessionStorage.getItem(storageKey);
    if (pendingRestore) {
        sessionStorage.removeItem(storageKey);
        activateStaffTab(pendingRestore);
    } else if (window.location.hash) {
        activateStaffTab(window.location.hash);
    }

    if (tabList) {
        tabList.querySelectorAll('[data-bs-toggle="pill"]').forEach(function (btn) {
            btn.addEventListener('shown.bs.tab', function (event) {
                const target = event.target.getAttribute('data-bs-target');
                if (target && history.replaceState) {
                    history.replaceState(null, '', target);
                }
            });
        });
    }

    document.querySelectorAll('form[data-preserve-tab]').forEach(function (form) {
        form.addEventListener('submit', function () {
            const tabTarget = form.getAttribute('data-preserve-tab');
            if (tabTarget) {
                sessionStorage.setItem(storageKey, tabTarget);
            }
        });
    });

    document.querySelectorAll('[data-jump-tab]').forEach(function (el) {
        const jump = function () {
            const target = el.getAttribute('data-jump-tab');
            activateStaffTab(target);
            if (tabList) {
                tabList.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        };
        el.addEventListener('click', jump);
        el.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                jump();
            }
        });
    });

    const filterButtons = document.querySelectorAll('#staffDocFilters [data-doc-filter]');
    const docItems = document.querySelectorAll('#staffDocGrid .staff-doc-item');
    const docEmpty = document.getElementById('staffDocFilterEmpty');

    filterButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const filter = btn.getAttribute('data-doc-filter');
            filterButtons.forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');

            let visibleCount = 0;
            docItems.forEach(function (item) {
                const state = item.getAttribute('data-doc-state');
                const show = filter === 'all'
                    || (filter === 'uploaded' && state !== 'missing')
                    || state === filter;
                item.classList.toggle('d-none', !show);
                if (show) {
                    visibleCount++;
                }
            });

            if (docEmpty) {
                docEmpty.classList.toggle('d-none', visibleCount > 0);
            }
        });
    });
});
</script>
@endpush

@endsection
