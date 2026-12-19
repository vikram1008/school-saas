@extends('layouts.tenant')

@section('title', __('leave.create.title'))

@section('vendor-style')
    @vite(['resources/assets/vendor/libs/flatpickr/flatpickr.scss', 'resources/assets/vendor/libs/select2/select2.scss'])
@endsection

@section('vendor-script')
    @vite(['resources/assets/vendor/libs/flatpickr/flatpickr.js', 'resources/assets/vendor/libs/select2/select2.js'])
@endsection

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

    /* Section Number Badge */
    .leave-step-badge {
        width: 26px;
        height: 26px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.78rem;
        font-weight: 700;
        background: var(--bs-primary-bg-subtle, rgba(105, 108, 255, 0.14));
        color: var(--bs-primary, #696cff);
        flex-shrink: 0;
    }

    /* Selectable Applicant / Leave Type Cards (Light & Dark Adaptive) */
    .leave-choice-tile {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        height: 100%;
        padding: 0.9rem 1rem;
        border-radius: var(--app-radius-lg, 0.75rem);
        border: 1.5px solid var(--app-border-subtle, rgba(67, 89, 113, 0.14));
        background-color: var(--app-surface-bg, #fff);
        cursor: pointer;
        transition: var(--app-transition-fast);
        position: relative;
        text-align: left;
        user-select: none;
    }
    .leave-choice-tile:hover {
        border-color: rgba(105, 108, 255, 0.45);
        background-color: var(--app-surface-subtle);
        transform: translateY(-1px);
    }
    .btn-check:checked + .leave-choice-tile {
        border-color: var(--bs-primary, #696cff);
        background-color: color-mix(in srgb, var(--bs-primary, #696cff) 9%, var(--app-surface-bg, #fff));
        box-shadow: 0 0 0 3px rgba(105, 108, 255, 0.14);
    }
    .leave-choice-check {
        width: 20px;
        height: 20px;
        border-radius: 50%;
        border: 1.5px solid var(--app-border-strong, rgba(67, 89, 113, 0.25));
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.72rem;
        color: transparent;
        flex-shrink: 0;
        transition: var(--app-transition-fast);
    }
    .btn-check:checked + .leave-choice-tile .leave-choice-check {
        background-color: var(--bs-primary, #696cff);
        border-color: var(--bs-primary, #696cff);
        color: #fff;
    }

    /* Quick Preset Pills */
    .leave-preset-btn {
        border-radius: 50rem;
        font-size: 0.78rem;
        font-weight: 600;
        padding: 0.3rem 0.75rem;
        border: 1px solid var(--app-border-strong);
        background: var(--app-surface-subtle);
        color: var(--bs-body-color);
        transition: var(--app-transition-fast);
    }
    .leave-preset-btn:hover {
        border-color: var(--bs-primary, #696cff);
        color: var(--bs-primary, #696cff);
    }
    .leave-preset-btn.active {
        background: var(--bs-primary, #696cff);
        border-color: var(--bs-primary, #696cff);
        color: #fff;
    }

    /* Duration Pill Box */
    .leave-days-pill {
        background: var(--app-surface-subtle);
        border: 1.5px dashed var(--app-border-strong);
        border-radius: var(--app-radius-lg, 0.75rem);
        padding: 0.65rem 0.75rem;
        text-align: center;
        transition: var(--app-transition-fast);
    }
    .leave-days-pill.has-days {
        background: color-mix(in srgb, var(--bs-primary, #696cff) 9%, var(--app-surface-bg, #fff));
        border-color: rgba(105, 108, 255, 0.45);
    }

    /* Dropzone */
    .leave-dropzone {
        border: 2px dashed var(--app-border-strong, rgba(67, 89, 113, 0.25));
        border-radius: var(--app-radius-lg, 0.75rem);
        background: var(--app-surface-subtle);
        cursor: pointer;
        transition: var(--app-transition-fast);
    }
    .leave-dropzone:hover,
    .leave-dropzone.is-dragover {
        border-color: var(--bs-primary, #696cff);
        background: color-mix(in srgb, var(--bs-primary, #696cff) 7%, var(--app-surface-bg, #fff));
    }
    .leave-dropzone.has-file {
        border-style: solid;
        border-color: var(--bs-success, #28c76f);
        background: color-mix(in srgb, var(--bs-success, #28c76f) 6%, var(--app-surface-bg, #fff));
    }
    .leave-dropzone.has-error {
        border-color: var(--bs-danger, #ea5455);
    }

    .leave-doc-thumb {
        width: 56px;
        height: 56px;
        object-fit: cover;
        border-radius: 0.5rem;
        border: 1px solid var(--app-border-subtle);
    }

    /* Sticky Summary on Desktop */
    @media (min-width: 992px) {
        .leave-sticky-sidebar {
            position: sticky;
            top: 5.5rem;
        }
    }

    .leave-summary-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 0.75rem;
        padding: 0.65rem 0;
        border-bottom: 1px solid var(--app-border-subtle);
        font-size: 0.875rem;
    }
    .leave-summary-row:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }
</style>
@endsection

@section('content')
@php
    $authUser = auth('tenant')->user();
    $isStudentPortal = $authUser?->isStudent() && isset($studentProfile) && $studentProfile;
    $isAdmin = $authUser?->isSchoolAdmin() ?? false;
    $isParent = $authUser?->isParent() ?? false;
    $isStaff = $authUser?->isStaff() ?? false;

    $usedDaysByType = $usedDaysByType ?? [];
    $usedDaysByStudent = $usedDaysByStudent ?? [];
    $preselectedApplicantType = $preselectedApplicantType ?? null;
    $preselectedApplicantId = $preselectedApplicantId ?? null;
    $staffProfile = $staffProfile ?? null;

    $initialApplicantType = old('applicant_type', $preselectedApplicantType);
    $initialApplicantId = old('applicant_id', $preselectedApplicantId);
    $parentHasNoChildren = $isParent && $students->isEmpty();

    $cardClass = $isStudentPortal ? 'card stu-card mb-4' : 'card app-card mb-4';
    $sidebarCardClass = $isStudentPortal ? 'card stu-card' : 'card app-card';
@endphp

<div class="{{ $isStudentPortal ? 'stu-portal' : '' }}">

    @if($isStudentPortal)
        @include('tenant.students.partials.portal-header', ['student' => $studentProfile, 'activeYear' => $activeYear ?? null])

        <div class="card stu-card mb-4">
            <div class="card-body py-3 px-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <a href="{{ route('tenant.leave.index') }}"
                       class="btn btn-icon btn-label-secondary rounded-circle flex-shrink-0"
                       title="{{ __('leave.create.back_to_portal') }}">
                        <i class="icon-base ti tabler-arrow-left fs-5"></i>
                    </a>
                    <div>
                        <h5 class="mb-0 fw-bold text-heading">{{ __('leave.create.title') }}</h5>
                        <p class="mb-0 text-muted small">{{ __('leave.create.choose_category_dates_reason') }}</p>
                    </div>
                </div>
                <a href="{{ route('tenant.leave.index') }}" class="btn btn-sm btn-label-primary rounded-pill px-3 align-self-start align-self-sm-center">
                    <i class="icon-base ti tabler-history me-1"></i> {{ __('leave.create.my_applications') }}
                </a>
            </div>
        </div>
    @else
        {{-- Breadcrumb --}}
        <nav aria-label="{{ __('leave.create.breadcrumb') }}" class="mb-3">
            <ol class="breadcrumb breadcrumb-style1 mb-0">
                <li class="breadcrumb-item"><a href="{{ route($authUser->getDashboardRoute()) }}">{{ __('leave.create.breadcrumb_home') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('tenant.leave.index') }}">{{ __('leave.create.breadcrumb_management') }}</a></li>
                <li class="breadcrumb-item active">{{ __('leave.create.breadcrumb_apply') }}</li>
            </ol>
        </nav>

        {{-- Hero Banner --}}
        <div class="card mb-4 leave-hero-banner">
            <span class="hero-circle-1"></span>
            <span class="hero-circle-2"></span>
            <div class="card-body py-4 px-4 position-relative" style="z-index: 1;">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <a href="{{ route('tenant.leave.index') }}"
                           class="btn btn-icon rounded-circle flex-shrink-0 leave-hero-back"
                           title="{{ __('leave.create.back_to_management') }}">
                            <i class="icon-base ti tabler-arrow-left fs-5"></i>
                        </a>
                        <div>
                            <span class="app-hero-pill mb-2">
                                <i class="ti tabler-calendar-plus" style="font-size: 0.85rem;"></i>
                                {{ __('leave.create.leave_application') }}
                            </span>
                            <h4 class="mb-1 text-white fw-bold">{{ __('leave.create.title') }}</h4>
                            <p class="mb-0 app-hero-subtitle">
                                @if($isAdmin)
                                    {{ __('leave.create.submit_for_active') }}
                                @elseif($isParent)
                                    {{ __('leave.create.select_child_dates') }}
                                @else
                                    {{ __('leave.create.submit_request_documents') }}
                                @endif
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('tenant.leave.index') }}"
                       class="btn btn-sm fw-semibold px-3 flex-shrink-0"
                       style="background: rgba(255,255,255,0.18); border: 1px solid rgba(255,255,255,0.3); color: #fff; border-radius: 0.65rem;">
                        <i class="ti tabler-list me-1"></i> {{ __('leave.create.view_history') }}
                    </a>
                </div>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible mb-4" role="alert">
            <div class="d-flex align-items-start gap-2">
                <i class="icon-base ti tabler-alert-circle fs-5 mt-1 flex-shrink-0"></i>
                <div>
                    <strong>{{ __('leave.create.review_errors') }}</strong>
                    <ul class="mb-0 mt-1 ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('leave.create.close') }}"></button>
        </div>
    @endif

    <form method="POST"
          action="{{ route('tenant.leave.store') }}"
          enctype="multipart/form-data"
          id="leaveForm"
          data-no-loading="true"
          novalidate>
        @csrf

        <div class="row g-4 align-items-start">

            {{-- ═══════════════════════════════════════════════════════════ --}}
            {{-- LEFT: Structured Application Form --}}
            {{-- ═══════════════════════════════════════════════════════════ --}}
            <div class="col-lg-8">

                {{-- Step 1 (Admin): Apply On Behalf Of --}}
                @if($isAdmin)
                    <div class="{{ $cardClass }}">
                        <div class="card-header app-card-header-bordered d-flex align-items-center justify-content-between gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <span class="leave-step-badge">1</span>
                                <div>
                                    <h6 class="mb-0 fw-bold text-heading">{{ __('leave.create.select_applicant') }}</h6>
                                    <small class="text-muted">{{ __('leave.create.choose_applicant_type') }}</small>
                                </div>
                            </div>
                            <span class="badge bg-label-primary rounded-pill">{{ __('leave.create.admin_entry') }}</span>
                        </div>
                        <div class="card-body pt-4">
                            <div class="row g-3 mb-3">
                                <div class="col-sm-6">
                                    <input type="radio"
                                           class="btn-check"
                                           name="applicant_type"
                                           id="applicantTypeStudent"
                                           value="student"
                                           @checked($initialApplicantType === 'student')
                                           autocomplete="off">
                                    <label class="leave-choice-tile" for="applicantTypeStudent">
                                        <div class="d-flex align-items-center justify-content-between gap-2">
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="avatar avatar-sm">
                                                    <span class="avatar-initial rounded bg-label-info">
                                                        <i class="icon-base ti tabler-school"></i>
                                                    </span>
                                                </div>
                                                <div>
                                                    <span class="d-block fw-bold text-heading">{{ __('leave.create.student') }}</span>
                                                    <small class="text-muted">{{ __('leave.create.active_students', ['count' => $students->count()]) }}</small>
                                                </div>
                                            </div>
                                            <span class="leave-choice-check">
                                                <i class="icon-base ti tabler-check"></i>
                                            </span>
                                        </div>
                                    </label>
                                </div>
                                <div class="col-sm-6">
                                    <input type="radio"
                                           class="btn-check"
                                           name="applicant_type"
                                           id="applicantTypeStaff"
                                           value="staff"
                                           @checked($initialApplicantType === 'staff')
                                           autocomplete="off">
                                    <label class="leave-choice-tile" for="applicantTypeStaff">
                                        <div class="d-flex align-items-center justify-content-between gap-2">
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="avatar avatar-sm">
                                                    <span class="avatar-initial rounded bg-label-warning">
                                                        <i class="icon-base ti tabler-briefcase"></i>
                                                    </span>
                                                </div>
                                                <div>
                                                    <span class="d-block fw-bold text-heading">{{ __('leave.create.staff_member') }}</span>
                                                    <small class="text-muted">{{ __('leave.create.active_staff', ['count' => $staffList->count()]) }}</small>
                                                </div>
                                            </div>
                                            <span class="leave-choice-check">
                                                <i class="icon-base ti tabler-check"></i>
                                            </span>
                                        </div>
                                    </label>
                                </div>
                            </div>
                            @error('applicant_type')
                                <div class="text-danger small mb-3">{{ $message }}</div>
                            @enderror

                            <div id="studentSelectWrap" style="{{ $initialApplicantType === 'student' ? '' : 'display:none;' }}">
                                <label class="form-label app-form-label" for="studentSelect">
                                    {{ __('leave.create.student') }} <span class="required-mark">*</span>
                                </label>
                                <select name="applicant_id"
                                        id="studentSelect"
                                        class="form-select leave-select2 @error('applicant_id') is-invalid @enderror"
                                        data-placeholder="{{ __('leave.create.search_student') }}"
                                        {{ $initialApplicantType === 'student' ? '' : 'disabled' }}>
                                    <option value="">— {{ __('leave.create.select_student') }} —</option>
                                    @foreach($students as $student)
                                        @php
                                            $classSection = trim(($student->class?->name ?? '') . ' ' . ($student->section?->name ?? ''));
                                        @endphp
                                        <option value="{{ $student->id }}"
                                                data-label="{{ $student->full_name }}{{ $classSection ? ' (' . $classSection . ')' : '' }}"
                                                @selected($initialApplicantType === 'student' && (string) $initialApplicantId === (string) $student->id)>
                                            {{ $student->full_name }}
                                            @if($classSection) · {{ $classSection }} @endif
                                            @if($student->admission_number) · {{ __('leave.create.admission_short') }} {{ $student->admission_number }} @endif
                                        </option>
                                    @endforeach
                                </select>
                                @error('applicant_id')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div id="staffSelectWrap" style="{{ $initialApplicantType === 'staff' ? '' : 'display:none;' }}">
                                <label class="form-label app-form-label" for="staffSelect">
                                    {{ __('leave.create.staff_member') }} <span class="required-mark">*</span>
                                </label>
                                <select name="applicant_id"
                                        id="staffSelect"
                                        class="form-select leave-select2 @error('applicant_id') is-invalid @enderror"
                                        data-placeholder="{{ __('leave.create.search_staff') }}"
                                        {{ $initialApplicantType === 'staff' ? '' : 'disabled' }}>
                                    <option value="">— {{ __('leave.create.select_staff') }} —</option>
                                    @foreach($staffList as $staff)
                                        @php
                                            $roleOrDesig = $staff->designation ?: ucfirst(str_replace('_', ' ', $staff->staff_type ?? __('leave.create.staff_member')));
                                        @endphp
                                        <option value="{{ $staff->id }}"
                                                data-label="{{ $staff->full_name }} ({{ $roleOrDesig }})"
                                                @selected($initialApplicantType === 'staff' && (string) $initialApplicantId === (string) $staff->id)>
                                            {{ $staff->full_name }} · {{ $roleOrDesig }}@if($staff->employee_code) · {{ $staff->employee_code }}@endif
                                        </option>
                                    @endforeach
                                </select>
                                @error('applicant_id')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div id="adminApplicantHint" class="text-muted small mt-2 {{ $initialApplicantType ? 'd-none' : '' }}">
                                <i class="icon-base ti tabler-hand-click me-1"></i>
                                {{ __('leave.create.select_applicant_hint') }}
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Step 1 (Parent): Select Child --}}
                @if($isParent)
                    <div class="{{ $cardClass }}">
                        <div class="card-header app-card-header-bordered d-flex align-items-center justify-content-between gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <span class="leave-step-badge">1</span>
                                <div>
                                    <h6 class="mb-0 fw-bold text-heading">{{ __('leave.create.select_child') }}</h6>
                                    <small class="text-muted">{{ __('leave.create.choose_child') }}</small>
                                </div>
                            </div>
                            <span class="badge bg-label-info rounded-pill">{{ trans_choice('leave.create.children', $students->count(), ['count' => $students->count()]) }}</span>
                        </div>
                        <div class="card-body pt-4">
                            @if($parentHasNoChildren)
                                <x-empty-state
                                    icon="user-off"
                                    color="warning"
                                    compact
                                    :title="__('leave.create.no_linked_children')"
                                    :description="__('leave.create.no_linked_children_description')"
                                />
                            @else
                                <div class="row g-3" id="parentChildCards">
                                    @foreach($students as $child)
                                        @php
                                            $childClass = trim(($child->class?->name ?? '') . ' ' . ($child->section?->name ?? ''));
                                            $childUsedTotal = array_sum($usedDaysByStudent[$child->id] ?? []);
                                            $childPhoto = $child->photo ? \Illuminate\Support\Facades\Storage::url($child->photo) : null;
                                            $isChildChecked = (string) $initialApplicantId === (string) $child->id;
                                        @endphp
                                        <div class="col-sm-6">
                                            <input type="radio"
                                                   class="btn-check parent-child-radio"
                                                   name="applicant_id"
                                                   id="child_{{ $child->id }}"
                                                   value="{{ $child->id }}"
                                                   data-label="{{ $child->full_name }}{{ $childClass ? ' (' . $childClass . ')' : '' }}"
                                                   @checked($isChildChecked)
                                                   autocomplete="off">
                                            <label class="leave-choice-tile" for="child_{{ $child->id }}">
                                                <div class="d-flex align-items-start justify-content-between gap-2">
                                                    <div class="d-flex align-items-center gap-3 min-w-0">
                                                        <x-avatar
                                                            :src="$childPhoto"
                                                            :name="$child->full_name"
                                                            size="md"
                                                            color="info"
                                                        />
                                                        <div class="min-w-0">
                                                            <span class="d-block fw-bold text-heading text-truncate">{{ $child->full_name }}</span>
                                                            <small class="text-muted d-block">
                                                                {{ $childClass ?: __('leave.create.class_not_available') }}
                                                                @if($child->admission_number) · {{ __('leave.create.admission_short') }} {{ $child->admission_number }} @endif
                                                            </small>
                                                        </div>
                                                    </div>
                                                    <span class="leave-choice-check">
                                                        <i class="icon-base ti tabler-check"></i>
                                                    </span>
                                                </div>
                                                <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center">
                                                    <small class="text-muted">{{ __('leave.create.approved_in', ['year' => now()->year]) }}</small>
                                                    <span class="badge bg-label-secondary rounded-pill">{{ trans_choice('leave.days', $childUsedTotal, ['count' => $childUsedTotal]) }}</span>
                                                </div>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                                @error('applicant_id')
                                    <div class="text-danger small mt-2">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>
                    </div>
                @endif

                {{-- Step: Leave Category & Duration --}}
                <div class="{{ $cardClass }}">
                    <div class="card-header app-card-header-bordered d-flex align-items-center justify-content-between gap-2 flex-wrap">
                        <div class="d-flex align-items-center gap-2">
                            <span class="leave-step-badge">{{ ($isAdmin || $isParent) ? '2' : '1' }}</span>
                            <div>
                                <h6 class="mb-0 fw-bold text-heading">{{ __('leave.create.leave_type_dates') }}</h6>
                                <small class="text-muted">{{ __('leave.create.choose_type_dates') }}</small>
                            </div>
                        </div>
                        <span class="badge bg-label-secondary rounded-pill" id="availableTypesCount">
                            {{ trans_choice('leave.create.types', $leaveTypes->count(), ['count' => $leaveTypes->count()]) }}
                        </span>
                    </div>
                    <div class="card-body pt-4">

                        {{-- Leave Type Grid --}}
                        <div class="mb-4">
                            <label class="form-label app-form-label d-flex justify-content-between align-items-center">
                                <span>{{ __('leave.create.leave_category') }} <span class="required-mark">*</span></span>
                                @if(!$isAdmin)
                                    <span class="text-muted fw-normal text-none" style="text-transform:none; letter-spacing:0;">
                                        {{ __('leave.create.usage_year', ['year' => now()->year]) }}
                                    </span>
                                @endif
                            </label>

                            <div class="row g-3" id="leaveTypeCards">
                                @php
                                    $serverUsageMap = ($isParent && $initialApplicantId && isset($usedDaysByStudent[$initialApplicantId]))
                                        ? $usedDaysByStudent[$initialApplicantId]
                                        : $usedDaysByType;
                                @endphp
                                @foreach($leaveTypes as $lt)
                                    @php
                                        $used = $serverUsageMap[$lt->id] ?? 0;
                                        $remaining = max(0, (int) $lt->max_days_per_year - $used);
                                        $isChecked = (string) old('leave_type_id') === (string) $lt->id;
                                    @endphp
                                    <div class="col-sm-6 col-xl-4 leave-type-col"
                                         data-for-student="{{ $lt->applicable_to_students ? '1' : '0' }}"
                                         data-for-staff="{{ $lt->applicable_to_staff ? '1' : '0' }}">
                                        <input type="radio"
                                               class="btn-check leave-type-radio"
                                               name="leave_type_id"
                                               id="lt_{{ $lt->id }}"
                                               value="{{ $lt->id }}"
                                               data-name="{{ $lt->localized('name') }}"
                                               data-requires-doc="{{ $lt->requires_document ? '1' : '0' }}"
                                               data-max="{{ $lt->max_days_per_year }}"
                                               data-used="{{ $used }}"
                                               @checked($isChecked)
                                               autocomplete="off">
                                        <label class="leave-choice-tile" for="lt_{{ $lt->id }}">
                                            <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                                                <div class="d-flex align-items-start gap-2 min-w-0">
                                                    <span class="avatar avatar-xs flex-shrink-0 mt-1">
                                                        <span class="avatar-initial rounded bg-label-{{ $lt->requires_document ? 'warning' : 'primary' }}">
                                                            <i class="icon-base ti {{ $lt->requires_document ? 'tabler-stethoscope' : 'tabler-calendar-event' }}" style="font-size: 0.85rem;"></i>
                                                        </span>
                                                    </span>
                                                    <div class="min-w-0">
                                                        <span class="d-block fw-semibold text-heading" style="font-size: 0.88rem; line-height: 1.25;">{{ $lt->localized('name') }}</span>
                                                    </div>
                                                </div>
                                                <span class="leave-choice-check">
                                                    <i class="icon-base ti tabler-check"></i>
                                                </span>
                                            </div>

                                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-1 pt-2 border-top">
                                                <span class="badge bg-label-primary leave-quota-badge" style="font-size: 0.68rem;">
                                                    @if($isAdmin)
                                                        {{ __('leave.create.max_days_year', ['count' => $lt->max_days_per_year]) }}
                                                    @else
                                                        {{ __('leave.create.days_left_short', ['remaining' => $remaining, 'max' => $lt->max_days_per_year]) }}
                                                    @endif
                                                </span>
                                                @if($lt->requires_document)
                                                    <span class="badge bg-label-warning" style="font-size: 0.66rem;">
                                                        <i class="icon-base ti tabler-paperclip me-1" style="font-size: 0.7rem;"></i>{{ __('leave.create.document_required_short') }}
                                                    </span>
                                                @endif
                                            </div>
                                        </label>
                                    </div>
                                @endforeach
                            </div>

                            @error('leave_type_id')
                                <div class="text-danger small mt-2">{{ $message }}</div>
                            @enderror

                            <div id="leaveTypeAlert" class="alert alert-info py-2 px-3 mt-3 mb-0 d-none" role="status">
                                <div class="d-flex align-items-center gap-2 small">
                                    <i class="icon-base ti tabler-info-circle flex-shrink-0"></i>
                                    <span id="leaveTypeAlertText"></span>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        {{-- Quick Date Presets --}}
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <span class="form-label app-form-label mb-0">{{ __('leave.create.leave_duration') }} <span class="required-mark">*</span></span>
                            <div class="d-flex flex-wrap align-items-center gap-2" id="quickDatePresets">
                                <span class="text-muted small me-1">{{ __('leave.create.quick_pick') }}</span>
                                <button type="button" class="leave-preset-btn" data-offset="0" data-days="1">{{ __('leave.create.today') }} (1)</button>
                                <button type="button" class="leave-preset-btn" data-offset="1" data-days="1">{{ __('leave.create.tomorrow') }} (1)</button>
                                <button type="button" class="leave-preset-btn" data-offset="0" data-days="2">{{ __('leave.create.days_count', ['count' => 2]) }}</button>
                                <button type="button" class="leave-preset-btn" data-offset="0" data-days="3">{{ __('leave.create.days_count', ['count' => 3]) }}</button>
                                <button type="button" class="leave-preset-btn" data-offset="0" data-days="5">{{ __('leave.create.days_count', ['count' => 5]) }}</button>
                            </div>
                        </div>

                        {{-- Date Pickers + Days Preview --}}
                        <div class="row g-3 align-items-end">
                            <div class="col-md-5">
                                <label class="form-label fw-semibold small" for="fromDate">
                                    {{ __('leave.create.from_date') }} <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="icon-base ti tabler-calendar-event"></i></span>
                                    <input type="text"
                                           name="from_date"
                                           id="fromDate"
                                           class="form-control flatpickr-input @error('from_date') is-invalid @enderror"
                                           placeholder="{{ __('leave.create.select_start_date') }}"
                                           value="{{ old('from_date') }}"
                                           autocomplete="off"
                                           readonly>
                                </div>
                                @error('from_date')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-5">
                                <label class="form-label fw-semibold small" for="toDate">
                                    {{ __('leave.create.to_date') }} <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="icon-base ti tabler-calendar-due"></i></span>
                                    <input type="text"
                                           name="to_date"
                                           id="toDate"
                                           class="form-control flatpickr-input @error('to_date') is-invalid @enderror"
                                           placeholder="{{ __('leave.create.select_end_date') }}"
                                           value="{{ old('to_date') }}"
                                           autocomplete="off"
                                           readonly>
                                </div>
                                @error('to_date')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-2">
                                <div class="leave-days-pill" id="daysPreviewBox">
                                    <div class="fw-bold fs-4 text-primary lh-1" id="daysCount">—</div>
                                    <small class="text-muted" id="daysLabel" style="font-size: 0.72rem;">{{ __('leave.create.days') }}</small>
                                </div>
                            </div>
                        </div>

                        <div id="durationWarningBox" class="alert alert-warning py-2 px-3 mt-3 mb-0 d-none">
                            <div class="d-flex align-items-center gap-2 small">
                                <i class="icon-base ti tabler-alert-triangle flex-shrink-0"></i>
                                <span id="durationWarningText"></span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Step: Reason & Supporting Document --}}
                <div class="{{ $cardClass }}">
                    <div class="card-header app-card-header-bordered d-flex align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="leave-step-badge">{{ ($isAdmin || $isParent) ? '3' : '2' }}</span>
                            <div>
                                <h6 class="mb-0 fw-bold text-heading">{{ __('leave.create.reason_document') }}</h6>
                                <small class="text-muted">{{ __('leave.create.reason_document_description') }}</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-body pt-4">

                        {{-- Reason --}}
                        <div class="mb-4">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <label class="form-label app-form-label mb-0" for="reasonField">
                                    {{ __('leave.create.detailed_reason') }} <span class="required-mark">*</span>
                                </label>
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach([
                                        __('leave.create.fever_illness') => __('leave.create.fever_template'),
                                        __('leave.create.medical_checkup') => __('leave.create.medical_template'),
                                        __('leave.create.family_function') => __('leave.create.family_template'),
                                        __('leave.create.personal_work') => __('leave.create.personal_template'),
                                    ] as $chipLabel => $chipText)
                                        <button type="button"
                                                class="btn btn-xs btn-label-secondary rounded-pill reason-chip"
                                                data-reason="{{ $chipText }}"
                                                title="{{ __('leave.create.insert_template') }}">
                                            + {{ $chipLabel }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <textarea name="reason"
                                      id="reasonField"
                                      class="form-control @error('reason') is-invalid @enderror"
                                      rows="4"
                                      maxlength="1000"
                                      placeholder="{{ __('leave.create.reason_placeholder') }}">{{ old('reason') }}</textarea>
                            <div class="d-flex justify-content-between align-items-center mt-1">
                                <div>
                                    @error('reason')
                                        <span class="text-danger small">{{ $message }}</span>
                                    @enderror
                                </div>
                                <small class="text-muted"><span id="charCount">0</span> / 1000</small>
                            </div>
                        </div>

                        {{-- Supporting Document --}}
                        <div id="documentSection">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                <label class="form-label app-form-label mb-0" for="documentInput">
                                    {{ __('leave.create.supporting_document') }}
                                </label>
                                <span id="docRequiredBadge" class="badge bg-label-warning d-none">
                                    <i class="icon-base ti tabler-alert-circle me-1"></i>{{ __('leave.create.required_for_selected_type') }}
                                </span>
                                <span id="docOptionalBadge" class="badge bg-label-secondary">{{ __('leave.create.optional') }}</span>
                            </div>

                            <div class="leave-dropzone p-4 text-center position-relative @error('document') has-error @enderror" id="dropZone">
                                <div id="dropZoneContent">
                                    <span class="avatar avatar-md mx-auto mb-2">
                                        <span class="avatar-initial rounded-circle bg-label-primary">
                                            <i class="icon-base ti tabler-cloud-upload fs-4"></i>
                                        </span>
                                    </span>
                                    <p class="fw-semibold mb-1 text-heading">
                                        {{ __('leave.create.drop_file') }} <span class="text-primary text-decoration-underline">{{ __('leave.create.browse') }}</span>
                                    </p>
                                    <p class="text-muted small mb-0">{{ __('leave.create.file_limits') }}</p>
                                    <small class="text-muted">{{ __('leave.create.file_examples') }}</small>
                                </div>

                                <div id="filePreviewContent" class="d-none">
                                    <div class="d-flex align-items-center justify-content-between gap-3 text-start flex-wrap">
                                        <div class="d-flex align-items-center gap-3 min-w-0">
                                            <img id="fileImageThumb" src="" alt="{{ __('leave.create.preview') }}" class="leave-doc-thumb d-none">
                                            <div class="avatar avatar-md flex-shrink-0" id="filePdfIconWrap">
                                                <span class="avatar-initial rounded bg-label-success">
                                                    <i class="icon-base ti tabler-file-check fs-4"></i>
                                                </span>
                                            </div>
                                            <div class="min-w-0">
                                                <p class="fw-semibold mb-0 text-heading text-truncate" id="fileName"></p>
                                                <p class="text-muted small mb-0" id="fileSize"></p>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <button type="button" class="btn btn-sm btn-outline-primary" id="replaceFileBtn">
                                                <i class="icon-base ti tabler-refresh me-1"></i>{{ __('leave.create.replace') }}
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger" id="removeFile" title="{{ __('leave.create.remove') }}">
                                                <i class="icon-base ti tabler-trash me-1"></i>{{ __('leave.create.remove') }}
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <input type="file"
                                       name="document"
                                       id="documentInput"
                                       class="d-none"
                                       accept=".pdf,.jpg,.jpeg,.png">
                            </div>

                            @error('document')
                                <div class="text-danger small mt-2">{{ $message }}</div>
                            @enderror
                            <div id="docClientError" class="text-danger small mt-2 d-none"></div>
                        </div>

                    </div>
                </div>

                {{-- Submit Actions --}}
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <button type="submit"
                            class="btn btn-primary btn-lg px-5 app-btn"
                            id="submitBtn"
                            @if($parentHasNoChildren) disabled @endif>
                        <i class="icon-base ti tabler-send me-1"></i>
                        {{ __('leave.create.submit_application') }}
                    </button>
                    <a href="{{ route('tenant.leave.index') }}" class="btn btn-outline-secondary btn-lg px-4 app-btn">
                        {{ __('leave.index.cancel') }}
                    </a>
                </div>

            </div>

            {{-- ═══════════════════════════════════════════════════════════ --}}
            {{-- RIGHT: Sticky Live Summary & Role-Aware Guidelines --}}
            {{-- ═══════════════════════════════════════════════════════════ --}}
            <div class="col-lg-4">
                <div class="leave-sticky-sidebar d-flex flex-column gap-4">

                    {{-- Live Application Summary --}}
                    <div class="{{ $sidebarCardClass }}">
                        <div class="card-header app-card-header-bordered d-flex align-items-center justify-content-between">
                            <h6 class="mb-0 fw-bold text-heading">
                                <i class="icon-base ti tabler-clipboard-check me-2 text-primary"></i>{{ __('leave.create.summary') }}
                            </h6>
                            <span class="badge bg-label-warning rounded-pill">{{ __('leave.create.draft') }}</span>
                        </div>
                        <div class="card-body pt-3">
                            <div class="leave-summary-row">
                                <span class="text-muted">{{ __('leave.create.applicant') }}</span>
                                <span class="fw-semibold text-end text-heading" id="summaryApplicant">
                                    @if($isStudentPortal)
                                        {{ $studentProfile->full_name }}
                                    @elseif($isStaff)
                                        {{ $staffProfile?->full_name ?? $authUser?->name }}
                                    @else
                                        {{ __('leave.create.not_selected') }}
                                    @endif
                                </span>
                            </div>
                            <div class="leave-summary-row">
                                <span class="text-muted">{{ __('leave.create.category') }}</span>
                                <span class="fw-semibold text-end" id="summaryLeaveType">
                                    <span class="text-muted fw-normal">{{ __('leave.create.not_selected') }}</span>
                                </span>
                            </div>
                            <div class="leave-summary-row">
                                <span class="text-muted">{{ __('leave.create.date_range') }}</span>
                                <span class="fw-semibold text-end text-heading" id="summaryDates">
                                    <span class="text-muted fw-normal">{{ __('leave.create.select_dates') }}</span>
                                </span>
                            </div>
                            <div class="leave-summary-row">
                                <span class="text-muted">{{ __('leave.create.total_duration') }}</span>
                                <span class="fw-bold text-primary text-end" id="summaryDays">—</span>
                            </div>
                            <div class="leave-summary-row">
                                <span class="text-muted">{{ __('leave.create.attachment') }}</span>
                                <span class="text-end" id="summaryAttachment">
                                    <span class="badge bg-label-secondary">{{ __('leave.create.optional') }}</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Role-Aware Guidelines --}}
                    <div class="{{ $sidebarCardClass }}">
                        <div class="card-header app-card-header-bordered">
                            <h6 class="mb-0 fw-bold text-heading">
                                <i class="icon-base ti tabler-info-circle me-2 text-primary"></i>{{ __('leave.create.guidelines') }}
                            </h6>
                        </div>
                        <div class="card-body pt-3">
                            <ul class="list-unstyled mb-0">
                                <li class="d-flex gap-2 mb-3">
                                    <span class="avatar avatar-xs flex-shrink-0 mt-1">
                                        <span class="avatar-initial rounded-circle bg-label-success">
                                            <i class="icon-base ti tabler-user-check" style="font-size: 0.72rem;"></i>
                                        </span>
                                    </span>
                                    <small class="text-muted">
                                        @if($isStaff)
                                            {{ __('leave.create.staff_guideline') }}
                                        @elseif($isAdmin)
                                            {{ __('leave.create.admin_guideline') }}
                                        @else
                                            {{ __('leave.create.student_guideline') }}
                                        @endif
                                    </small>
                                </li>
                                <li class="d-flex gap-2 mb-3">
                                    <span class="avatar avatar-xs flex-shrink-0 mt-1">
                                        <span class="avatar-initial rounded-circle bg-label-warning">
                                            <i class="icon-base ti tabler-paperclip" style="font-size: 0.72rem;"></i>
                                        </span>
                                    </span>
                                    <small class="text-muted">
                                        {{ __('leave.create.document_guideline') }}
                                    </small>
                                </li>
                                <li class="d-flex gap-2 mb-3">
                                    <span class="avatar avatar-xs flex-shrink-0 mt-1">
                                        <span class="avatar-initial rounded-circle bg-label-info">
                                            <i class="icon-base ti tabler-clock" style="font-size: 0.72rem;"></i>
                                        </span>
                                    </span>
                                    <small class="text-muted">
                                        {{ __('leave.create.cancel_guideline') }}
                                    </small>
                                </li>
                                <li class="d-flex gap-2">
                                    <span class="avatar avatar-xs flex-shrink-0 mt-1">
                                        <span class="avatar-initial rounded-circle bg-label-danger">
                                            <i class="icon-base ti tabler-alert-triangle" style="font-size: 0.72rem;"></i>
                                        </span>
                                    </span>
                                    <small class="text-muted">
                                        {{ __('leave.create.dates_guideline') }}
                                    </small>
                                </li>
                            </ul>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const isAdmin = @json($isAdmin);
    const isParent = @json($isParent);
    const usedDaysByStudent = @json($usedDaysByStudent);
    const leaveText = @json(__('leave.create'));

    const form = document.getElementById('leaveForm');
    const submitBtn = document.getElementById('submitBtn');
    const summaryApplicant = document.getElementById('summaryApplicant');
    const summaryLeaveType = document.getElementById('summaryLeaveType');
    const summaryDates = document.getElementById('summaryDates');
    const summaryDays = document.getElementById('summaryDays');
    const summaryAttachment = document.getElementById('summaryAttachment');

    // ── Initialize Select2 for Admin if available ─────────────────────
    if (window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) {
        window.jQuery('.leave-select2').each(function () {
            const $el = window.jQuery(this);
            $el.select2({
                width: '100%',
                placeholder: $el.data('placeholder') || leaveText.select_option,
                allowClear: true
            });
        });
    }

    // ── Helper: get current applicant type & id ───────────────────────
    function getSelectedApplicantType() {
        if (!isAdmin) return null;
        return document.querySelector('input[name="applicant_type"]:checked')?.value || null;
    }

    function updateSummaryApplicant() {
        if (isAdmin) {
            const t = getSelectedApplicantType();
            if (!t) {
                summaryApplicant.innerHTML = '<span class="text-muted fw-normal">' + leaveText.not_selected + '</span>';
                return;
            }
            const sel = document.getElementById(t === 'student' ? 'studentSelect' : 'staffSelect');
            const opt = sel && sel.selectedOptions ? sel.selectedOptions[0] : null;
            if (opt && opt.value) {
                summaryApplicant.textContent = opt.dataset.label || opt.textContent.trim();
            } else {
                const applicantLabel = t === 'student' ? leaveText.student : leaveText.staff_member;
                summaryApplicant.innerHTML = '<span class="text-muted fw-normal">' + leaveText.select_option_for_applicant.replace(':applicant', applicantLabel) + '</span>';
            }
        } else if (isParent) {
            const checkedChild = document.querySelector('.parent-child-radio:checked');
            if (checkedChild) {
                summaryApplicant.textContent = checkedChild.dataset.label || leaveText.selected_child;
            } else {
                summaryApplicant.innerHTML = '<span class="text-muted fw-normal">' + leaveText.select_child + '</span>';
            }
        }
    }

    // ── Admin: Toggle student/staff picker & filter leave types ───────
    if (isAdmin) {
        const studentWrap = document.getElementById('studentSelectWrap');
        const staffWrap = document.getElementById('staffSelectWrap');
        const studentSelect = document.getElementById('studentSelect');
        const staffSelect = document.getElementById('staffSelect');
        const adminHint = document.getElementById('adminApplicantHint');
        const availableCountBadge = document.getElementById('availableTypesCount');

        function syncAdminApplicantUI() {
            const type = getSelectedApplicantType();

            if (studentWrap) studentWrap.style.display = type === 'student' ? '' : 'none';
            if (staffWrap) staffWrap.style.display = type === 'staff' ? '' : 'none';
            if (studentSelect) studentSelect.disabled = type !== 'student';
            if (staffSelect) staffSelect.disabled = type !== 'staff';
            if (adminHint) adminHint.classList.toggle('d-none', !!type);

            let visibleTypes = 0;
            document.querySelectorAll('.leave-type-col').forEach(col => {
                const forStudent = col.dataset.forStudent === '1';
                const forStaff = col.dataset.forStaff === '1';
                const show = !type || (type === 'student' && forStudent) || (type === 'staff' && forStaff);
                col.classList.toggle('d-none', !show);
                if (show) visibleTypes++;

                if (!show) {
                    const radio = col.querySelector('.leave-type-radio');
                    if (radio && radio.checked) {
                        radio.checked = false;
                        onLeaveTypeChange(null);
                    }
                }
            });

            if (availableCountBadge) {
                availableCountBadge.textContent = (visibleTypes === 1 ? leaveText.type_count_one : leaveText.type_count_other).replace(':count', visibleTypes);
            }
            updateSummaryApplicant();
        }

        document.querySelectorAll('input[name="applicant_type"]').forEach(el => {
            el.addEventListener('change', syncAdminApplicantUI);
        });

        if (window.jQuery) {
            window.jQuery('#studentSelect, #staffSelect').on('change', updateSummaryApplicant);
        } else {
            studentSelect?.addEventListener('change', updateSummaryApplicant);
            staffSelect?.addEventListener('change', updateSummaryApplicant);
        }

        syncAdminApplicantUI();
    }

    // ── Parent: Child cards update leave balance badges ───────────────
    if (isParent) {
        function syncParentChildUsage() {
            const checkedChild = document.querySelector('.parent-child-radio:checked');
            const childId = checkedChild ? checkedChild.value : null;
            const childUsage = (childId && usedDaysByStudent[childId]) ? usedDaysByStudent[childId] : {};

            document.querySelectorAll('.leave-type-col').forEach(col => {
                const radio = col.querySelector('.leave-type-radio');
                const badge = col.querySelector('.leave-quota-badge');
                if (!radio || !badge) return;
                const max = parseInt(radio.dataset.max || '0', 10);
                const used = parseInt(childUsage[radio.value] || '0', 10);
                const left = Math.max(0, max - used);
                radio.dataset.used = String(used);
                badge.textContent = leaveText.days_left_short.replace(':remaining', left).replace(':max', max);
            });

            const checkedType = document.querySelector('.leave-type-radio:checked');
            if (checkedType) {
                onLeaveTypeChange(checkedType);
            }
            updateSummaryApplicant();
        }

        document.querySelectorAll('.parent-child-radio').forEach(radio => {
            radio.addEventListener('change', syncParentChildUsage);
        });
        syncParentChildUsage();
    }

    // ── Flatpickr Date Pickers ────────────────────────────────────────
    const minDateConfig = isAdmin ? null : 'today';
    const fpFrom = flatpickr('#fromDate', {
        dateFormat: 'Y-m-d',
        altInput: true,
        altFormat: 'd M Y',
        minDate: minDateConfig,
        allowInput: false,
        disableMobile: true,
        defaultDate: @json(old('from_date')) || null,
        onChange: function (selectedDates) {
            if (selectedDates[0]) {
                fpTo.set('minDate', selectedDates[0]);
                if (!fpTo.selectedDates[0] || fpTo.selectedDates[0] < selectedDates[0]) {
                    fpTo.setDate(selectedDates[0], true);
                }
            }
            clearPresetHighlight();
            updateDays();
        }
    });

    const fpTo = flatpickr('#toDate', {
        dateFormat: 'Y-m-d',
        altInput: true,
        altFormat: 'd M Y',
        minDate: minDateConfig,
        allowInput: false,
        disableMobile: true,
        defaultDate: @json(old('to_date')) || null,
        onChange: function () {
            clearPresetHighlight();
            updateDays();
        }
    });

    // ── Quick Date Presets ────────────────────────────────────────────
    const presetButtons = document.querySelectorAll('.leave-preset-btn');
    function clearPresetHighlight() {
        presetButtons.forEach(btn => btn.classList.remove('active'));
    }

    presetButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            const offset = parseInt(this.dataset.offset || '0', 10);
            const days = parseInt(this.dataset.days || '1', 10);

            const start = new Date();
            start.setHours(0, 0, 0, 0);
            start.setDate(start.getDate() + offset);

            const end = new Date(start);
            end.setDate(end.getDate() + (days - 1));

            fpFrom.setDate(start, false);
            fpTo.set('minDate', start);
            fpTo.setDate(end, false);

            clearPresetHighlight();
            this.classList.add('active');
            updateDays();
        });
    });

    // ── Days Calculator & Quota Check ─────────────────────────────────
    const daysPreviewBox = document.getElementById('daysPreviewBox');
    const daysCount = document.getElementById('daysCount');
    const daysLabel = document.getElementById('daysLabel');
    const durationWarningBox = document.getElementById('durationWarningBox');
    const durationWarningText = document.getElementById('durationWarningText');

    function getComputedDays() {
        const f = fpFrom.selectedDates[0];
        const t = fpTo.selectedDates[0];
        if (f && t && t >= f) {
            return Math.round((t - f) / 86400000) + 1;
        }
        return 0;
    }

    function updateDays() {
        const f = fpFrom.selectedDates[0];
        const t = fpTo.selectedDates[0];
        const diff = getComputedDays();

        if (diff > 0) {
            daysCount.textContent = diff;
            daysLabel.textContent = diff === 1 ? leaveText.day : leaveText.days;
            daysPreviewBox.classList.add('has-days');

            const fromFmt = f.toLocaleDateString('en-IN', { day: 'numeric', month: 'short' });
            const toFmt = t.toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' });
            summaryDates.textContent = diff === 1 ? toFmt : (fromFmt + ' → ' + toFmt);
            summaryDays.textContent = leaveText.days_count.replace(':count', diff);
        } else {
            daysCount.textContent = '—';
            daysLabel.textContent = leaveText.days;
            daysPreviewBox.classList.remove('has-days');
            summaryDates.innerHTML = '<span class="text-muted fw-normal">' + leaveText.select_dates + '</span>';
            summaryDays.textContent = '—';
        }

        checkQuotaWarning();
    }

    function checkQuotaWarning() {
        const diff = getComputedDays();
        const checkedType = document.querySelector('.leave-type-radio:checked');
        if (!checkedType || diff <= 0) {
            durationWarningBox.classList.add('d-none');
            return;
        }

        const maxDays = parseInt(checkedType.dataset.max || '0', 10);
        const usedDays = parseInt(checkedType.dataset.used || '0', 10);
        const remaining = Math.max(0, maxDays - usedDays);

        if (!isAdmin && diff > remaining) {
            durationWarningText.textContent =
                leaveText.quota_warning_remaining
                    .replace(':count', diff)
                    .replace(':type', checkedType.dataset.name)
                    .replace(':remaining', remaining)
                    .replace(':max', maxDays);
            durationWarningBox.classList.remove('d-none');
        } else if (diff > maxDays) {
            durationWarningText.textContent =
                leaveText.quota_warning_limit.replace(':count', diff).replace(':max', maxDays);
            durationWarningBox.classList.remove('d-none');
        } else {
            durationWarningBox.classList.add('d-none');
        }
    }

    // ── Leave Type Selection Handling ─────────────────────────────────
    const docSection = document.getElementById('documentSection');
    const docRequiredBadge = document.getElementById('docRequiredBadge');
    const docOptionalBadge = document.getElementById('docOptionalBadge');
    const leaveTypeAlert = document.getElementById('leaveTypeAlert');
    const leaveTypeAlertText = document.getElementById('leaveTypeAlertText');
    const docClientError = document.getElementById('docClientError');
    const fileInput = document.getElementById('documentInput');

    function updateAttachmentSummary() {
        const checkedType = document.querySelector('.leave-type-radio:checked');
        const requiresDoc = checkedType?.dataset.requiresDoc === '1';
        const hasFile = !!(fileInput && fileInput.files && fileInput.files.length > 0);

        if (hasFile) {
            summaryAttachment.innerHTML = '<span class="badge bg-label-success"><i class="icon-base ti tabler-check me-1"></i>' + leaveText.attached + '</span>';
        } else if (requiresDoc) {
            summaryAttachment.innerHTML = '<span class="badge bg-label-warning">' + leaveText.required + '</span>';
        } else {
            summaryAttachment.innerHTML = '<span class="badge bg-label-secondary">' + leaveText.optional + '</span>';
        }
    }

    function onLeaveTypeChange(radio) {
        if (!radio) {
            docRequiredBadge.classList.add('d-none');
            docOptionalBadge.classList.remove('d-none');
            leaveTypeAlert.classList.add('d-none');
            summaryLeaveType.innerHTML = '<span class="text-muted fw-normal">' + leaveText.not_selected + '</span>';
            docClientError.classList.add('d-none');
            updateAttachmentSummary();
            checkQuotaWarning();
            return;
        }

        const requiresDoc = radio.dataset.requiresDoc === '1';
        const maxDays = parseInt(radio.dataset.max || '0', 10);
        const usedDays = parseInt(radio.dataset.used || '0', 10);
        const remaining = Math.max(0, maxDays - usedDays);

        docRequiredBadge.classList.toggle('d-none', !requiresDoc);
        docOptionalBadge.classList.toggle('d-none', requiresDoc);
        if (!requiresDoc) {
            docClientError.classList.add('d-none');
            document.getElementById('dropZone')?.classList.remove('has-error');
        }

        let msg = radio.dataset.name + ': ' + leaveText.max_days_year.replace(':count', maxDays);
        if (!isAdmin) {
            msg += ' (' + leaveText.days_remaining.replace(':count', remaining) + ')';
        }
        if (requiresDoc) {
            msg += ' · ' + leaveText.document_required_sentence;
        }
        leaveTypeAlertText.textContent = msg;
        leaveTypeAlert.classList.remove('d-none');

        summaryLeaveType.innerHTML = '<span class="badge bg-label-primary">' + radio.dataset.name + '</span>';

        updateAttachmentSummary();
        checkQuotaWarning();
    }

    document.querySelectorAll('.leave-type-radio').forEach(radio => {
        radio.addEventListener('change', function () {
            onLeaveTypeChange(this);
        });
    });

    // Run on load (e.g. old() values after validation redirect)
    const initialTypeRadio = document.querySelector('.leave-type-radio:checked');
    if (initialTypeRadio) {
        onLeaveTypeChange(initialTypeRadio);
    }
    updateDays();
    updateSummaryApplicant();

    // ── Reason Suggestions & Counter ──────────────────────────────────
    const reasonField = document.getElementById('reasonField');
    const charCount = document.getElementById('charCount');

    function syncReasonCount() {
        if (!reasonField || !charCount) return;
        const len = reasonField.value.length;
        charCount.textContent = len;
        charCount.classList.toggle('text-danger', len > 900);
    }

    if (reasonField) {
        syncReasonCount();
        reasonField.addEventListener('input', syncReasonCount);
    }

    document.querySelectorAll('.reason-chip').forEach(chip => {
        chip.addEventListener('click', function () {
            if (!reasonField) return;
            const current = reasonField.value.trim();
            const template = this.dataset.reason || '';
            reasonField.value = current ? (current + ' ' + template) : template;
            syncReasonCount();
            reasonField.focus();
        });
    });

    // ── File Upload Drag & Drop with Image Preview ────────────────────
    const dropZone = document.getElementById('dropZone');
    const dropZoneContent = document.getElementById('dropZoneContent');
    const filePreviewContent = document.getElementById('filePreviewContent');
    const fileNameSpan = document.getElementById('fileName');
    const fileSizeSpan = document.getElementById('fileSize');
    const fileImageThumb = document.getElementById('fileImageThumb');
    const filePdfIconWrap = document.getElementById('filePdfIconWrap');
    const removeFileBtn = document.getElementById('removeFile');
    const replaceFileBtn = document.getElementById('replaceFileBtn');

    let objectUrl = null;

    dropZone?.addEventListener('click', (e) => {
        if (!e.target.closest('#removeFile')) {
            fileInput.click();
        }
    });

    replaceFileBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        fileInput.click();
    });

    dropZone?.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropZone.classList.add('is-dragover');
    });

    dropZone?.addEventListener('dragleave', () => {
        dropZone.classList.remove('is-dragover');
    });

    dropZone?.addEventListener('drop', (e) => {
        e.preventDefault();
        dropZone.classList.remove('is-dragover');
        const file = e.dataTransfer.files[0];
        if (file) handleFileSelected(file);
    });

    fileInput?.addEventListener('change', function () {
        if (this.files[0]) {
            handleFileSelected(this.files[0]);
        }
    });

    removeFileBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        clearSelectedFile();
    });

    function clearSelectedFile() {
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }
        fileInput.value = '';
        fileImageThumb.src = '';
        fileImageThumb.classList.add('d-none');
        filePdfIconWrap.classList.remove('d-none');
        dropZoneContent.classList.remove('d-none');
        filePreviewContent.classList.add('d-none');
        dropZone.classList.remove('has-file', 'is-dragover');
        updateAttachmentSummary();
    }

    function handleFileSelected(file) {
        const allowedExt = ['pdf', 'jpg', 'jpeg', 'png'];
        const ext = (file.name.split('.').pop() || '').toLowerCase();

        if (!allowedExt.includes(ext)) {
            Swal.fire({
                icon: 'error',
                title: leaveText.unsupported_file,
                text: leaveText.supported_file_types,
                confirmButtonText: leaveText.ok,
                customClass: { confirmButton: 'btn btn-primary' },
                buttonsStyling: false
            });
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            Swal.fire({
                icon: 'error',
                title: leaveText.file_too_large,
                text: leaveText.file_size_limit,
                confirmButtonText: leaveText.ok,
                customClass: { confirmButton: 'btn btn-primary' },
                buttonsStyling: false
            });
            return;
        }

        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }

        fileNameSpan.textContent = file.name;
        fileSizeSpan.textContent = file.size >= 1048576
            ? (file.size / 1048576).toFixed(2) + ' MB'
            : Math.max(1, Math.round(file.size / 1024)) + ' KB';

        if (['jpg', 'jpeg', 'png'].includes(ext)) {
            objectUrl = URL.createObjectURL(file);
            fileImageThumb.src = objectUrl;
            fileImageThumb.classList.remove('d-none');
            filePdfIconWrap.classList.add('d-none');
        } else {
            fileImageThumb.classList.add('d-none');
            filePdfIconWrap.classList.remove('d-none');
        }

        dropZoneContent.classList.add('d-none');
        filePreviewContent.classList.remove('d-none');
        dropZone.classList.add('has-file');
        dropZone.classList.remove('has-error');
        docClientError.classList.add('d-none');

        const dt = new DataTransfer();
        dt.items.add(file);
        fileInput.files = dt.files;

        updateAttachmentSummary();
    }

    // ── Client-side Pre-submit Validation + Clean Loading State ───────
    form?.addEventListener('submit', function (e) {
        let errorMsg = null;
        let focusTarget = null;

        if (isAdmin) {
            const type = getSelectedApplicantType();
            if (!type) {
                errorMsg = leaveText.select_applicant_type_error;
                focusTarget = document.getElementById('applicantTypeStudent');
            } else {
                const sel = document.getElementById(type === 'student' ? 'studentSelect' : 'staffSelect');
                if (!sel || !sel.value) {
                    errorMsg = leaveText.select_applicant_error.replace(':applicant', type === 'student' ? leaveText.student : leaveText.staff_member);
                    focusTarget = sel;
                }
            }
        } else if (isParent) {
            const checkedChild = document.querySelector('.parent-child-radio:checked');
            if (!checkedChild) {
                errorMsg = leaveText.select_child_error;
                focusTarget = document.getElementById('parentChildCards');
            }
        }

        const checkedType = document.querySelector('.leave-type-radio:checked');
        if (!errorMsg && !checkedType) {
            errorMsg = leaveText.select_category_error;
            focusTarget = document.getElementById('leaveTypeCards');
        }

        if (!errorMsg && (!fpFrom.selectedDates[0] || !fpTo.selectedDates[0])) {
            errorMsg = leaveText.select_both_dates_error;
            focusTarget = document.getElementById('fromDate');
        }

        if (!errorMsg && (!reasonField || !reasonField.value.trim())) {
            errorMsg = leaveText.enter_reason_error;
            focusTarget = reasonField;
        }

        if (!errorMsg && checkedType?.dataset.requiresDoc === '1' && (!fileInput.files || fileInput.files.length === 0)) {
            errorMsg = leaveText.document_required_error;
            docClientError.textContent = errorMsg;
            docClientError.classList.remove('d-none');
            dropZone.classList.add('has-error');
            focusTarget = dropZone;
        }

        if (errorMsg) {
            e.preventDefault();
            focusTarget?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            Swal.fire({
                icon: 'warning',
                title: leaveText.missing_information,
                text: errorMsg,
                confirmButtonText: leaveText.ok,
                customClass: { confirmButton: 'btn btn-primary' },
                buttonsStyling: false
            });
            return;
        }

        // Apply loading spinner only after validation passes
        if (submitBtn && !submitBtn.disabled) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>' + leaveText.submitting;
        }
    });
});
</script>
@endpush
