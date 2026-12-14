@extends('layouts.tenant')

@section('title', 'Apply for Leave')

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
                       title="Back to Leave Portal">
                        <i class="icon-base ti tabler-arrow-left fs-5"></i>
                    </a>
                    <div>
                        <h5 class="mb-0 fw-bold text-heading">Apply for Leave / अवकाश आवेदन</h5>
                        <p class="mb-0 text-muted small">Choose a leave category, dates, and briefly explain your reason.</p>
                    </div>
                </div>
                <a href="{{ route('tenant.leave.index') }}" class="btn btn-sm btn-label-primary rounded-pill px-3 align-self-start align-self-sm-center">
                    <i class="icon-base ti tabler-history me-1"></i> My Applications
                </a>
            </div>
        </div>
    @else
        {{-- Breadcrumb --}}
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb breadcrumb-style1 mb-0">
                <li class="breadcrumb-item"><a href="{{ route($authUser->getDashboardRoute()) }}">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('tenant.leave.index') }}">Leave Management</a></li>
                <li class="breadcrumb-item active">Apply for Leave</li>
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
                           title="Back to Leave Management">
                            <i class="icon-base ti tabler-arrow-left fs-5"></i>
                        </a>
                        <div>
                            <span class="app-hero-pill mb-2">
                                <i class="ti tabler-calendar-plus" style="font-size: 0.85rem;"></i>
                                Leave Application
                            </span>
                            <h4 class="mb-1 text-white fw-bold">Apply for Leave / अवकाश आवेदन</h4>
                            <p class="mb-0 app-hero-subtitle">
                                @if($isAdmin)
                                    Submit a leave request on behalf of an active student or staff member.
                                @elseif($isParent)
                                    Select your child, leave dates, and attach any supporting medical or travel note.
                                @else
                                    Submit your leave request with dates and supporting documents for approval.
                                @endif
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('tenant.leave.index') }}"
                       class="btn btn-sm fw-semibold px-3 flex-shrink-0"
                       style="background: rgba(255,255,255,0.18); border: 1px solid rgba(255,255,255,0.3); color: #fff; border-radius: 0.65rem;">
                        <i class="ti tabler-list me-1"></i> View Leave History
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
                    <strong>Please review the following:</strong>
                    <ul class="mb-0 mt-1 ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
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
                                    <h6 class="mb-0 fw-bold text-heading">Select Applicant</h6>
                                    <small class="text-muted">Choose whether you are applying for a student or staff member</small>
                                </div>
                            </div>
                            <span class="badge bg-label-primary rounded-pill">Admin Entry</span>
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
                                                    <span class="d-block fw-bold text-heading">Student / छात्र</span>
                                                    <small class="text-muted">{{ $students->count() }} active {{ Str::plural('student', $students->count()) }}</small>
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
                                                    <span class="d-block fw-bold text-heading">Staff Member / स्टाफ</span>
                                                    <small class="text-muted">{{ $staffList->count() }} active staff</small>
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
                                    Student <span class="required-mark">*</span>
                                </label>
                                <select name="applicant_id"
                                        id="studentSelect"
                                        class="form-select leave-select2 @error('applicant_id') is-invalid @enderror"
                                        data-placeholder="Search student by name, class, or admission no..."
                                        {{ $initialApplicantType === 'student' ? '' : 'disabled' }}>
                                    <option value="">— Select Student —</option>
                                    @foreach($students as $student)
                                        @php
                                            $classSection = trim(($student->class?->name ?? '') . ' ' . ($student->section?->name ?? ''));
                                        @endphp
                                        <option value="{{ $student->id }}"
                                                data-label="{{ $student->full_name }}{{ $classSection ? ' (' . $classSection . ')' : '' }}"
                                                @selected($initialApplicantType === 'student' && (string) $initialApplicantId === (string) $student->id)>
                                            {{ $student->full_name }}
                                            @if($classSection) · {{ $classSection }} @endif
                                            @if($student->admission_number) · Adm: {{ $student->admission_number }} @endif
                                        </option>
                                    @endforeach
                                </select>
                                @error('applicant_id')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div id="staffSelectWrap" style="{{ $initialApplicantType === 'staff' ? '' : 'display:none;' }}">
                                <label class="form-label app-form-label" for="staffSelect">
                                    Staff Member <span class="required-mark">*</span>
                                </label>
                                <select name="applicant_id"
                                        id="staffSelect"
                                        class="form-select leave-select2 @error('applicant_id') is-invalid @enderror"
                                        data-placeholder="Search staff by name, role, or employee code..."
                                        {{ $initialApplicantType === 'staff' ? '' : 'disabled' }}>
                                    <option value="">— Select Staff Member —</option>
                                    @foreach($staffList as $staff)
                                        @php
                                            $roleOrDesig = $staff->designation ?: ucfirst(str_replace('_', ' ', $staff->staff_type ?? 'Staff'));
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
                                Select <strong>Student</strong> or <strong>Staff Member</strong> above to choose the applicant and compatible leave types.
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
                                    <h6 class="mb-0 fw-bold text-heading">Select Child / बच्चे का चयन करें</h6>
                                    <small class="text-muted">Choose which child this leave application is for</small>
                                </div>
                            </div>
                            <span class="badge bg-label-info rounded-pill">{{ $students->count() }} {{ Str::plural('Child', $students->count()) }}</span>
                        </div>
                        <div class="card-body pt-4">
                            @if($parentHasNoChildren)
                                <x-empty-state
                                    icon="user-off"
                                    color="warning"
                                    compact
                                    title="No Linked Children Found"
                                    description="Your parent account is not linked to any active student profile yet. Please contact the school office for assistance."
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
                                                                {{ $childClass ?: 'Class N/A' }}
                                                                @if($child->admission_number) · Adm: {{ $child->admission_number }} @endif
                                                            </small>
                                                        </div>
                                                    </div>
                                                    <span class="leave-choice-check">
                                                        <i class="icon-base ti tabler-check"></i>
                                                    </span>
                                                </div>
                                                <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center">
                                                    <small class="text-muted">Approved in {{ now()->year }}</small>
                                                    <span class="badge bg-label-secondary rounded-pill">{{ $childUsedTotal }} {{ Str::plural('day', $childUsedTotal) }}</span>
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
                                <h6 class="mb-0 fw-bold text-heading">Leave Type &amp; Dates</h6>
                                <small class="text-muted">Pick a leave category and select your start and end dates</small>
                            </div>
                        </div>
                        <span class="badge bg-label-secondary rounded-pill" id="availableTypesCount">
                            {{ $leaveTypes->count() }} {{ Str::plural('type', $leaveTypes->count()) }}
                        </span>
                    </div>
                    <div class="card-body pt-4">

                        {{-- Leave Type Grid --}}
                        <div class="mb-4">
                            <label class="form-label app-form-label d-flex justify-content-between align-items-center">
                                <span>Leave Category <span class="required-mark">*</span></span>
                                @if(!$isAdmin)
                                    <span class="text-muted fw-normal text-none" style="text-transform:none; letter-spacing:0;">
                                        Usage shown for {{ now()->year }}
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
                                               data-name="{{ $lt->name }}"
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
                                                        <span class="d-block fw-semibold text-heading" style="font-size: 0.88rem; line-height: 1.25;">{{ $lt->name }}</span>
                                                        @if($lt->name_hi)
                                                            <span class="d-block text-muted text-truncate" style="font-size: 0.74rem;">{{ $lt->name_hi }}</span>
                                                        @endif
                                                    </div>
                                                </div>
                                                <span class="leave-choice-check">
                                                    <i class="icon-base ti tabler-check"></i>
                                                </span>
                                            </div>

                                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-1 pt-2 border-top">
                                                <span class="badge bg-label-primary leave-quota-badge" style="font-size: 0.68rem;">
                                                    @if($isAdmin)
                                                        Max {{ $lt->max_days_per_year }} days/yr
                                                    @else
                                                        {{ $remaining }} / {{ $lt->max_days_per_year }}d left
                                                    @endif
                                                </span>
                                                @if($lt->requires_document)
                                                    <span class="badge bg-label-warning" style="font-size: 0.66rem;">
                                                        <i class="icon-base ti tabler-paperclip me-1" style="font-size: 0.7rem;"></i>Doc req.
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
                            <span class="form-label app-form-label mb-0">Leave Duration <span class="required-mark">*</span></span>
                            <div class="d-flex flex-wrap align-items-center gap-2" id="quickDatePresets">
                                <span class="text-muted small me-1">Quick pick:</span>
                                <button type="button" class="leave-preset-btn" data-offset="0" data-days="1">Today (1d)</button>
                                <button type="button" class="leave-preset-btn" data-offset="1" data-days="1">Tomorrow (1d)</button>
                                <button type="button" class="leave-preset-btn" data-offset="0" data-days="2">2 Days</button>
                                <button type="button" class="leave-preset-btn" data-offset="0" data-days="3">3 Days</button>
                                <button type="button" class="leave-preset-btn" data-offset="0" data-days="5">5 Days</button>
                            </div>
                        </div>

                        {{-- Date Pickers + Days Preview --}}
                        <div class="row g-3 align-items-end">
                            <div class="col-md-5">
                                <label class="form-label fw-semibold small" for="fromDate">
                                    From Date <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="icon-base ti tabler-calendar-event"></i></span>
                                    <input type="text"
                                           name="from_date"
                                           id="fromDate"
                                           class="form-control flatpickr-input @error('from_date') is-invalid @enderror"
                                           placeholder="Select start date"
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
                                    To Date <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="icon-base ti tabler-calendar-due"></i></span>
                                    <input type="text"
                                           name="to_date"
                                           id="toDate"
                                           class="form-control flatpickr-input @error('to_date') is-invalid @enderror"
                                           placeholder="Select end date"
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
                                    <small class="text-muted" id="daysLabel" style="font-size: 0.72rem;">Days</small>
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
                                <h6 class="mb-0 fw-bold text-heading">Reason &amp; Supporting Document</h6>
                                <small class="text-muted">Provide context for the reviewer and attach any proof if applicable</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-body pt-4">

                        {{-- Reason --}}
                        <div class="mb-4">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <label class="form-label app-form-label mb-0" for="reasonField">
                                    Detailed Reason <span class="required-mark">*</span>
                                </label>
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach([
                                        'Fever / Illness' => 'Suffering from fever and doctor has advised rest for recovery.',
                                        'Medical Checkup' => 'Scheduled medical appointment and checkup.',
                                        'Family Function' => 'Need to attend an important family ceremony out of town.',
                                        'Personal Work' => 'Urgent personal/family work that requires my presence.',
                                    ] as $chipLabel => $chipText)
                                        <button type="button"
                                                class="btn btn-xs btn-label-secondary rounded-pill reason-chip"
                                                data-reason="{{ $chipText }}"
                                                title="Insert template">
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
                                      placeholder="Describe the reason for leave clearly. For medical leave, briefly mention the condition or consultation details.">{{ old('reason') }}</textarea>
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
                                    Supporting Document
                                </label>
                                <span id="docRequiredBadge" class="badge bg-label-warning d-none">
                                    <i class="icon-base ti tabler-alert-circle me-1"></i>Required for selected type
                                </span>
                                <span id="docOptionalBadge" class="badge bg-label-secondary">Optional</span>
                            </div>

                            <div class="leave-dropzone p-4 text-center position-relative @error('document') has-error @enderror" id="dropZone">
                                <div id="dropZoneContent">
                                    <span class="avatar avatar-md mx-auto mb-2">
                                        <span class="avatar-initial rounded-circle bg-label-primary">
                                            <i class="icon-base ti tabler-cloud-upload fs-4"></i>
                                        </span>
                                    </span>
                                    <p class="fw-semibold mb-1 text-heading">
                                        Drag &amp; drop file here or <span class="text-primary text-decoration-underline">browse</span>
                                    </p>
                                    <p class="text-muted small mb-0">PDF, JPG, JPEG, or PNG · Maximum 2 MB</p>
                                    <small class="text-muted">(e.g., doctor's prescription, medical certificate, invitation card)</small>
                                </div>

                                <div id="filePreviewContent" class="d-none">
                                    <div class="d-flex align-items-center justify-content-between gap-3 text-start flex-wrap">
                                        <div class="d-flex align-items-center gap-3 min-w-0">
                                            <img id="fileImageThumb" src="" alt="Preview" class="leave-doc-thumb d-none">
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
                                                <i class="icon-base ti tabler-refresh me-1"></i>Replace
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger" id="removeFile" title="Remove file">
                                                <i class="icon-base ti tabler-trash me-1"></i>Remove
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
                        Submit Leave Application
                    </button>
                    <a href="{{ route('tenant.leave.index') }}" class="btn btn-outline-secondary btn-lg px-4 app-btn">
                        Cancel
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
                                <i class="icon-base ti tabler-clipboard-check me-2 text-primary"></i>Application Summary
                            </h6>
                            <span class="badge bg-label-warning rounded-pill">Draft</span>
                        </div>
                        <div class="card-body pt-3">
                            <div class="leave-summary-row">
                                <span class="text-muted">Applicant</span>
                                <span class="fw-semibold text-end text-heading" id="summaryApplicant">
                                    @if($isStudentPortal)
                                        {{ $studentProfile->full_name }}
                                    @elseif($isStaff)
                                        {{ $staffProfile?->full_name ?? $authUser?->name }}
                                    @else
                                        Not selected
                                    @endif
                                </span>
                            </div>
                            <div class="leave-summary-row">
                                <span class="text-muted">Category</span>
                                <span class="fw-semibold text-end" id="summaryLeaveType">
                                    <span class="text-muted fw-normal">Not selected</span>
                                </span>
                            </div>
                            <div class="leave-summary-row">
                                <span class="text-muted">Date Range</span>
                                <span class="fw-semibold text-end text-heading" id="summaryDates">
                                    <span class="text-muted fw-normal">Select dates</span>
                                </span>
                            </div>
                            <div class="leave-summary-row">
                                <span class="text-muted">Total Duration</span>
                                <span class="fw-bold text-primary text-end" id="summaryDays">—</span>
                            </div>
                            <div class="leave-summary-row">
                                <span class="text-muted">Attachment</span>
                                <span class="text-end" id="summaryAttachment">
                                    <span class="badge bg-label-secondary">Optional</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Role-Aware Guidelines --}}
                    <div class="{{ $sidebarCardClass }}">
                        <div class="card-header app-card-header-bordered">
                            <h6 class="mb-0 fw-bold text-heading">
                                <i class="icon-base ti tabler-info-circle me-2 text-primary"></i>Leave Guidelines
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
                                            Staff leave applications are reviewed and approved by the School Administrator.
                                        @elseif($isAdmin)
                                            Applications submitted here are recorded as Pending and can be approved immediately from the details page.
                                        @else
                                            Student leave requests are reviewed by the Class Teacher or School Administrator.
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
                                        Leave types marked <strong>Doc req.</strong> (such as Medical Leave) require a supporting document (PDF/image, max 2 MB).
                                    </small>
                                </li>
                                <li class="d-flex gap-2 mb-3">
                                    <span class="avatar avatar-xs flex-shrink-0 mt-1">
                                        <span class="avatar-initial rounded-circle bg-label-info">
                                            <i class="icon-base ti tabler-clock" style="font-size: 0.72rem;"></i>
                                        </span>
                                    </span>
                                    <small class="text-muted">
                                        Pending applications can be cancelled anytime before they are approved or rejected.
                                    </small>
                                </li>
                                <li class="d-flex gap-2">
                                    <span class="avatar avatar-xs flex-shrink-0 mt-1">
                                        <span class="avatar-initial rounded-circle bg-label-danger">
                                            <i class="icon-base ti tabler-alert-triangle" style="font-size: 0.72rem;"></i>
                                        </span>
                                    </span>
                                    <small class="text-muted">
                                        Accurate dates and clear reasons help speed up approval and attendance adjustments.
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
                placeholder: $el.data('placeholder') || 'Select...',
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
                summaryApplicant.innerHTML = '<span class="text-muted fw-normal">Not selected</span>';
                return;
            }
            const sel = document.getElementById(t === 'student' ? 'studentSelect' : 'staffSelect');
            const opt = sel && sel.selectedOptions ? sel.selectedOptions[0] : null;
            if (opt && opt.value) {
                summaryApplicant.textContent = opt.dataset.label || opt.textContent.trim();
            } else {
                summaryApplicant.innerHTML = '<span class="text-muted fw-normal">Select ' + t + '</span>';
            }
        } else if (isParent) {
            const checkedChild = document.querySelector('.parent-child-radio:checked');
            if (checkedChild) {
                summaryApplicant.textContent = checkedChild.dataset.label || 'Selected child';
            } else {
                summaryApplicant.innerHTML = '<span class="text-muted fw-normal">Select child</span>';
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
                availableCountBadge.textContent = visibleTypes + ' ' + (visibleTypes === 1 ? 'type' : 'types');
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
                badge.textContent = left + ' / ' + max + 'd left';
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
            daysLabel.textContent = diff === 1 ? 'Day' : 'Days';
            daysPreviewBox.classList.add('has-days');

            const fromFmt = f.toLocaleDateString('en-IN', { day: 'numeric', month: 'short' });
            const toFmt = t.toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' });
            summaryDates.textContent = diff === 1 ? toFmt : (fromFmt + ' → ' + toFmt);
            summaryDays.textContent = diff + (diff === 1 ? ' Day' : ' Days');
        } else {
            daysCount.textContent = '—';
            daysLabel.textContent = 'Days';
            daysPreviewBox.classList.remove('has-days');
            summaryDates.innerHTML = '<span class="text-muted fw-normal">Select dates</span>';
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
                'This request (' + diff + ' days) exceeds your remaining ' +
                checkedType.dataset.name + ' balance (' + remaining + ' of ' + maxDays + ' days left this year).';
            durationWarningBox.classList.remove('d-none');
        } else if (diff > maxDays) {
            durationWarningText.textContent =
                'Requested duration (' + diff + ' days) exceeds the annual limit (' + maxDays + ' days/year) for this category.';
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
            summaryAttachment.innerHTML = '<span class="badge bg-label-success"><i class="icon-base ti tabler-check me-1"></i>Attached</span>';
        } else if (requiresDoc) {
            summaryAttachment.innerHTML = '<span class="badge bg-label-warning">Required</span>';
        } else {
            summaryAttachment.innerHTML = '<span class="badge bg-label-secondary">Optional</span>';
        }
    }

    function onLeaveTypeChange(radio) {
        if (!radio) {
            docRequiredBadge.classList.add('d-none');
            docOptionalBadge.classList.remove('d-none');
            leaveTypeAlert.classList.add('d-none');
            summaryLeaveType.innerHTML = '<span class="text-muted fw-normal">Not selected</span>';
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

        let msg = radio.dataset.name + ': Maximum ' + maxDays + ' days/year';
        if (!isAdmin) {
            msg += ' (' + remaining + ' days remaining this year)';
        }
        if (requiresDoc) {
            msg += ' · Supporting document required.';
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
                title: 'Unsupported file format',
                text: 'Please upload a PDF, JPG, JPEG, or PNG file.',
                confirmButtonText: 'OK',
                customClass: { confirmButton: 'btn btn-primary' },
                buttonsStyling: false
            });
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            Swal.fire({
                icon: 'error',
                title: 'File too large',
                text: 'Maximum allowed file size is 2 MB.',
                confirmButtonText: 'OK',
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
                errorMsg = 'Please select whether the leave is for a student or staff member.';
                focusTarget = document.getElementById('applicantTypeStudent');
            } else {
                const sel = document.getElementById(type === 'student' ? 'studentSelect' : 'staffSelect');
                if (!sel || !sel.value) {
                    errorMsg = 'Please select the ' + type + ' applying for leave.';
                    focusTarget = sel;
                }
            }
        } else if (isParent) {
            const checkedChild = document.querySelector('.parent-child-radio:checked');
            if (!checkedChild) {
                errorMsg = 'Please select a child for this leave application.';
                focusTarget = document.getElementById('parentChildCards');
            }
        }

        const checkedType = document.querySelector('.leave-type-radio:checked');
        if (!errorMsg && !checkedType) {
            errorMsg = 'Please choose a leave category.';
            focusTarget = document.getElementById('leaveTypeCards');
        }

        if (!errorMsg && (!fpFrom.selectedDates[0] || !fpTo.selectedDates[0])) {
            errorMsg = 'Please select both From Date and To Date.';
            focusTarget = document.getElementById('fromDate');
        }

        if (!errorMsg && (!reasonField || !reasonField.value.trim())) {
            errorMsg = 'Please enter a reason for this leave request.';
            focusTarget = reasonField;
        }

        if (!errorMsg && checkedType?.dataset.requiresDoc === '1' && (!fileInput.files || fileInput.files.length === 0)) {
            errorMsg = 'This leave category requires a supporting document (PDF or image).';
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
                title: 'Missing Information',
                text: errorMsg,
                confirmButtonText: 'OK',
                customClass: { confirmButton: 'btn btn-primary' },
                buttonsStyling: false
            });
            return;
        }

        // Apply loading spinner only after validation passes
        if (submitBtn && !submitBtn.disabled) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Submitting…';
        }
    });
});
</script>
@endpush
