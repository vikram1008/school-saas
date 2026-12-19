@php
    use Illuminate\Support\Facades\Storage;
    use Illuminate\Support\Facades\Auth;

    $canManageStudents = $canManageStudents ?? (bool) auth('tenant')->user()?->hasPermission('can_manage_students');
    $canCollectFees = $canCollectFees ?? false;
    $canViewFees = $canViewFees ?? false;
    $canViewBankDetails = $canViewBankDetails ?? ($canManageStudents || $canViewFees);
    $canMarkAttendance = $canMarkAttendance ?? false;
    $canViewAttendanceReports = $canViewAttendanceReports ?? false;
    $canViewAttendance = $canViewAttendance ?? false;
    $canViewResults = $canViewResults ?? false;
    $canViewTimetable = $canViewTimetable ?? false;
    $canManageLibrary = $canManageLibrary ?? false;
    $canManageTc = $canManageTc ?? false;
    $canViewParents = $canViewParents ?? false;
    $canViewContactInfo = $canViewContactInfo ?? (bool) (auth('tenant')->user()?->isSchoolAdmin() || auth('tenant')->user()?->hasPermission('can_view_student_contact_info'));
    $canViewLeaves = $canViewLeaves ?? false;
    $pendingDemands = $pendingDemands ?? collect();
    $recentFeeCollections = $recentFeeCollections ?? collect();
    $recentAttendance = $recentAttendance ?? collect();
    $examResults = $examResults ?? collect();
    $studentTcs = $studentTcs ?? collect();
    $libraryIssues = $libraryIssues ?? collect();
    $studentLeaves = $studentLeaves ?? collect();
@endphp
@extends('layouts.tenant')

@section('title', $student->localized_full_name.' - '.__('student.admin.profile_title'))

@section('page-style')
<style>
/* Prevent horizontal overflow and ensure clean tab wrapping */
.student-tabs-wrapper {
    overflow-x: visible !important;
}
.student-detail-nav {
    display: flex;
    flex-wrap: wrap !important;
    gap: 0.5rem;
}
.student-detail-nav .nav-link {
    border-radius: 0.65rem;
    padding: 0.5rem 0.9rem;
    font-size: 0.85rem;
    font-weight: 500;
    transition: all 0.15s ease;
    white-space: nowrap;
}
.student-detail-nav .nav-link.active {
    box-shadow: 0 4px 12px rgba(105, 108, 255, 0.25);
}
.info-label {
    font-size: 0.76rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-weight: 600;
    color: #8592a3;
    margin-bottom: 0.2rem;
}
.info-value {
    font-size: 0.92rem;
    font-weight: 600;
    color: #384551;
    margin-bottom: 0;
}
.credential-box {
    background: linear-gradient(145deg, #f8f9fa 0%, #eef1f6 100%);
    border: 1px solid #e0e5ed;
    border-radius: 0.85rem;
}
</style>
@endsection

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Breadcrumb & Quick Actions Header --}}
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb breadcrumb-style1 mb-1">
                    <li class="breadcrumb-item">
                        <a href="{{ route('tenant.dashboard') }}">{{ __('student.admin.home') }}</a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="{{ route('tenant.students.index') }}">{{ __('student.common.students') }}</a>
                    </li>
                    <li class="breadcrumb-item active">{{ $student->localized_full_name }}</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h4 class="fw-bold mb-0 text-dark">
                    {{ $student->localized_full_name }}
                </h4>
                <span class="badge bg-label-primary px-2.5 py-1">
                    {{ $student->class_section }}
                </span>
                <span class="badge bg-label-secondary px-2 py-1">
                    Adm: <strong>{{ $student->admission_number }}</strong>
                </span>
            </div>
        </div>

        {{-- Top Action Toolbar --}}
        <div class="d-flex align-items-center gap-2 flex-wrap">
            @if(auth('tenant')->user()?->hasPermission('can_manage_students'))
            <a href="{{ route('tenant.students.edit', $student) }}" class="btn btn-sm btn-primary">
                <i class="ti tabler-edit me-1"></i> {{ __('student.admin.edit_title') }}
            </a>
            @endif
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">
                <i class="ti tabler-printer me-1"></i> {{ __('student.admin.print') }}
            </button>
            @if(auth('tenant')->user()?->hasPermission('can_manage_students'))
            <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#changeStatusModal">
                <i class="ti tabler-refresh me-1"></i> {{ __('student.admin.change_enrollment_status') }}
            </button>
            <button type="button" class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#loginCredentialsModal">
                <i class="ti tabler-key me-1"></i> {{ __('student.admin.login_credentials') }}
            </button>
            @endif
            @if($canCollectFees)
                <a href="{{ route('tenant.fees.collections.create', ['student_id' => $student->id]) }}" class="btn btn-sm btn-success">
                    <i class="ti tabler-cash me-1"></i> {{ __('student.directory.collect_fee') }}
                </a>
            @endif
            @if($canViewFees)
                <a href="{{ route('tenant.fees.collections.ledger', ['student_id' => $student->id]) }}" class="btn btn-sm btn-outline-success">
                    <i class="ti tabler-receipt-2 me-1"></i> {{ __('student.admin.full_fee_ledger') }}
                </a>
            @endif
            @if($canManageTc)
                <a href="{{ route('tenant.students.tc.create', ['student_id' => $student->id]) }}" class="btn btn-sm btn-outline-primary">
                    <i class="ti tabler-certificate me-1"></i> {{ __('student.admin.issue_tc') }}
                </a>
            @endif
            @if(\App\Helpers\Helpers::hasModule('id_cards') && auth('tenant')->user()?->hasPermission('can_generate_id_cards'))
                <a href="{{ route('tenant.id-cards.students.print', $student) }}" target="_blank" class="btn btn-sm btn-outline-dark">
                    <i class="ti tabler-id me-1"></i> {{ __('id_cards.menu.print_id_card') }}
                </a>
            @endif
        </div>
    </div>

    {{-- Session Flash Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible d-flex align-items-center mb-4" role="alert">
            <i class="ti tabler-circle-check fs-4 me-2"></i>
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible d-flex align-items-center mb-4" role="alert">
            <i class="ti tabler-alert-circle fs-4 me-2"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(isset($errors) && $errors->any())
        <div class="alert alert-danger alert-dismissible d-flex align-items-center mb-4" role="alert">
            <i class="ti tabler-alert-circle fs-4 me-2"></i>
            <div>{{ $errors->first() }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4">

        {{-- LEFT COLUMN: PROFILE CARD & LOGIN DETAILS --}}
        <div class="col-xl-4 col-lg-5 col-md-12">

            {{-- Main Student Profile Card --}}
            <div class="card mb-4 border-0 shadow-xs">
                <div class="card-body pt-4">
                    {{-- Avatar & Identity --}}
                    <div class="text-center mb-3">
                        <div class="position-relative d-inline-block mb-3">
                            @if($student->photo)
                                <img src="{{ Storage::url($student->photo) }}"
                                     class="rounded-circle shadow-sm border border-3 border-light"
                                     width="110" height="110"
                                     style="object-fit:cover;"
                                     alt="{{ $student->localized_full_name }}">
                            @else
                                <div class="avatar avatar-xl mx-auto shadow-sm" style="width: 100px; height: 100px;">
                                    <span class="avatar-initial rounded-circle bg-label-primary fs-1 fw-bold border border-2 border-primary border-opacity-25">
                                        {{ strtoupper(mb_substr($student->localized('first_name'), 0, 1)) }}{{ strtoupper(mb_substr($student->localized('last_name'), 0, 1)) }}
                                    </span>
                                </div>
                            @endif
                        </div>

                        <h5 class="mb-1 fw-bold text-dark">{{ $student->localized_full_name }}</h5>

                        @php
                            $statusBadgeClass = match($student->status) {
                                'active'      => 'bg-success',
                                'inactive'    => 'bg-secondary',
                                'graduated'   => 'bg-info',
                                'transferred' => 'bg-warning',
                                'dropped'     => 'bg-danger',
                                default       => 'bg-secondary',
                            };
                        @endphp
                        <div class="d-flex align-items-center justify-content-center gap-2 mt-2">
                            <span class="badge rounded-pill {{ $statusBadgeClass }} px-3 py-1 text-uppercase fw-semibold" style="font-size: 0.72rem;">
                                &bull; {{ __('student.statuses.' . $student->status) }}
                            </span>
                            <span class="badge bg-label-primary rounded-pill px-2.5 py-1" style="font-size: 0.75rem;">
                                {{ $student->academicYear?->name ?? __('student.common.academic_year') }}
                            </span>
                        </div>
                    </div>

                    {{-- Quick Counter Badges (clickable tab shortcuts) --}}
                    <div class="row g-2 text-center py-2 px-1 mb-3 bg-light rounded-3">
                        @if($canViewAttendance)
                            <div class="col border-end">
                                <a href="#pane-attendance" class="text-decoration-none d-block" onclick="activateStudentTab('tab-attendance'); return false;" title="{{ __('student.admin.view_attendance_summary') }}">
                                    <small class="text-muted d-block" style="font-size: 0.7rem;">{{ __('student.show.attendance_short') }}</small>
                                    <span class="fw-bold text-dark fs-6">{{ $attendanceCount ?? 0 }}</span>
                                    <small class="text-primary d-block" style="font-size: 0.65rem;">days &rarr;</small>
                                </a>
                            </div>
                        @endif
                        @if($canViewFees)
                            <div class="col border-end">
                                <a href="#pane-fees" class="text-decoration-none d-block" onclick="activateStudentTab('tab-fees'); return false;" title="{{ __('student.admin.view_fees_receipts') }}">
                                    <small class="text-muted d-block" style="font-size: 0.7rem;">{{ __('student.show.fee_due_short') }}</small>
                                    <span class="fw-bold {{ ($feeBalance ?? 0) > 0 ? 'text-danger' : 'text-success' }} fs-6">
                                        ₹{{ number_format($feeBalance ?? 0) }}
                                    </span>
                                    <small class="text-primary d-block" style="font-size: 0.65rem;">ledger &rarr;</small>
                                </a>
                            </div>
                        @endif
                        <div class="col">
                            <a href="#pane-documents" class="text-decoration-none d-block" onclick="activateStudentTab('tab-documents'); return false;" title="{{ __('student.admin.view_documents') }}">
                                <small class="text-muted d-block" style="font-size: 0.7rem;">{{ __('student.show.documents_short') }}</small>
                                <span class="fw-bold text-primary fs-6">
                                    {{ $student->documents->where('is_verified', true)->count() }}/{{ $student->documents->count() }}
                                </span>
                                <small class="text-primary d-block" style="font-size: 0.65rem;">verified &rarr;</small>
                            </a>
                        </div>
                    </div>

                    <div class="border-top pt-3">
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="info-label">{{ __('student.admin.admission_number') }}</div>
                                <div class="info-value font-monospace text-primary">{{ $student->admission_number }}</div>
                            </div>
                            <div class="col-6">
                                <div class="info-label">{{ __('student.admin.sr_number') }}</div>
                                <div class="info-value">{{ $student->sr_number ?: '—' }}</div>
                            </div>
                            <div class="col-6">
                                <div class="info-label">{{ __('student.admin.class_section') }}</div>
                                <div class="info-value">{{ $student->class_section }}</div>
                            </div>
                            <div class="col-6">
                                <div class="info-label">{{ __('student.admin.roll_number') }}</div>
                                <div class="info-value">{{ $student->roll_number ?? '—' }}</div>
                            </div>
                            <div class="col-6">
                                <div class="info-label">{{ __('student.admin.gender') }}</div>
                                <div class="info-value text-capitalize">{{ $student->gender ?? '—' }}</div>
                            </div>
                            <div class="col-6">
                                <div class="info-label">{{ __('student.admin.blood_group') }}</div>
                                <div class="info-value">
                                    @if($student->blood_group)
                                        <span class="badge bg-label-danger rounded-pill">{{ $student->blood_group }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="info-label">{{ __('student.admin.date_of_birth') }}</div>
                                <div class="info-value">
                                    {{ $student->date_of_birth?->format('d M Y') ?? '—' }}
                                    @if($student->date_of_birth)
                                        <small class="text-muted fw-normal d-block">({{ $student->date_of_birth->age }} yrs)</small>
                                    @endif
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="info-label">{{ __('student.admin.category') }}</div>
                                <div class="info-value">
                                    <span class="badge bg-label-secondary">{{ strtoupper($student->category ?? 'GEN') }}</span>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="info-label">{{ __('student.admin.mobile') }}</div>
                                <div class="info-value">
                                    @if($student->phone)
                                        @if($canViewContactInfo)
                                            <a href="tel:{{ $student->phone }}" class="text-dark text-decoration-none">
                                                <i class="ti tabler-phone text-muted me-1"></i>{{ $student->phone }}
                                            </a>
                                        @else
                                            <span class="text-dark font-monospace">
                                                <i class="ti tabler-phone text-muted me-1"></i>{{ \App\Helpers\Helpers::maskPhone($student->phone) }}
                                            </span>
                                        @endif
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="info-label">{{ __('student.admin.whatsapp') }}</div>
                                <div class="info-value">
                                    @if($student->whatsapp)
                                        @if($canViewContactInfo)
                                            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $student->whatsapp) }}" target="_blank" class="text-success text-decoration-none">
                                                <i class="ti tabler-brand-whatsapp me-1"></i>{{ $student->whatsapp }}
                                            </a>
                                        @else
                                            <span class="text-muted font-monospace">
                                                <i class="ti tabler-brand-whatsapp me-1"></i>{{ \App\Helpers\Helpers::maskPhone($student->whatsapp) }}
                                            </span>
                                        @endif
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Social Tags --}}
                        <div class="d-flex align-items-center flex-wrap gap-1 mt-3">
                            @if($student->minority_status)
                                <span class="badge bg-label-info rounded-pill small">{{ __('student.admin.minority') }}</span>
                            @endif
                            @if($student->bpl_status)
                                <span class="badge bg-label-warning rounded-pill small">{{ __('student.admin.bpl_status') }}</span>
                            @endif
                            @if($student->cwsn_type)
                                <span class="badge bg-label-danger rounded-pill small" title="{{ $student->cwsn_type }}">{{ __('student.admin.cwsn') }}</span>
                            @endif
                        </div>
                    </div>

                    @if($canManageStudents)
                    {{-- Actions List --}}
                    <div class="border-top pt-3 mt-3 d-grid gap-2">
                        <a href="{{ route('tenant.students.edit', $student) }}" class="btn btn-outline-primary btn-sm">
                            <i class="ti tabler-edit me-1"></i> {{ __('student.admin.edit_title') }}
                        </a>
                        <button type="button" class="btn btn-outline-warning btn-sm" data-bs-toggle="modal" data-bs-target="#changeStatusModal">
                            <i class="ti tabler-refresh me-1"></i> {{ __('student.admin.change_enrollment_status') }}
                        </button>
                    </div>
                    @endif
                </div>
            </div>

            @if($canManageStudents)
            {{-- Portal Login Info Modal --}}
            @include('tenant.partials.login-credentials-modal', [
                'user' => $student->user,
                'portalLabel' => __('student.admin.student_portal_access'),
                'portalKey' => \App\Models\TenantUser::PORTAL_STUDENT,
                'personName' => $student->localized_full_name,
                'loginIdentifierLabel' => 'Login ID',
                'loginMobile' => null,
                'defaultPasswordNote' => __('student.admin.default_password_note'),
                'defaultPasswordValue' => $defaultStudentPassword,
                'canManage' => true,
                'resetRoute' => route('tenant.students.reset-password', $student),
                'resetDefaultInput' => null,
            ])
            @endif

            {{-- Module Quick Links Card --}}
            @if($canCollectFees || $canViewFees || $canMarkAttendance || $canViewAttendanceReports || $canViewResults || ($canViewTimetable && $student->class_id) || $canManageLibrary || $canManageTc || $canViewLeaves)
                <div class="card mb-4 border-0 shadow-xs">
                    <div class="card-header bg-transparent border-bottom py-3 d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <span class="avatar avatar-xs bg-label-primary rounded-circle p-1">
                                <i class="ti tabler-layout-grid"></i>
                            </span>
                            <h6 class="card-title mb-0 fw-semibold text-dark">{{ __('student.admin.module_links') }}</h6>
                        </div>
                    </div>
                    <div class="list-group list-group-flush">
                        @if($canCollectFees)
                            <a href="{{ route('tenant.fees.collections.create', ['student_id' => $student->id]) }}"
                               class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5">
                                <span class="small fw-medium text-dark">
                                    <i class="ti tabler-cash text-success me-2"></i>{{ __('student.directory.collect_fee') }}
                                </span>
                                <span class="badge bg-label-success rounded-pill" style="font-size: 0.7rem;">
                                    Due ₹{{ number_format($feeBalance ?? 0) }}
                                </span>
                            </a>
                        @endif
                        @if($canViewFees)
                            <a href="{{ route('tenant.fees.collections.ledger', ['student_id' => $student->id]) }}"
                               class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5">
                                <span class="small fw-medium text-dark">
                                    <i class="ti tabler-receipt-2 text-primary me-2"></i>{{ __('student.admin.fees_receipts') }}
                                </span>
                                <i class="ti tabler-chevron-right text-muted small"></i>
                            </a>
                        @endif
                        @if($canViewAttendanceReports)
                            <a href="{{ route('tenant.attendance.reports.students.monthly', array_filter(['class_id' => $student->class_id, 'section_id' => $student->section_id])) }}"
                               class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5">
                                <span class="small fw-medium text-dark">
                                    <i class="ti tabler-calendar-stats text-info me-2"></i>{{ __('student.admin.monthly_report') }}
                                </span>
                                <i class="ti tabler-chevron-right text-muted small"></i>
                            </a>
                        @endif
                        @if($canMarkAttendance)
                            <a href="{{ route('tenant.attendance.students.index', array_filter(['class_id' => $student->class_id, 'section_id' => $student->section_id])) }}"
                               class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5">
                                <span class="small fw-medium text-dark">
                                    <i class="ti tabler-calendar-check text-primary me-2"></i>{{ __('student.admin.mark_attendance') }}
                                </span>
                                <i class="ti tabler-chevron-right text-muted small"></i>
                            </a>
                        @endif
                        @if($canViewResults)
                            <a href="{{ route('tenant.results.report-cards.index', array_filter(['class_id' => $student->class_id, 'section_id' => $student->section_id])) }}"
                               class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5">
                                <span class="small fw-medium text-dark">
                                    <i class="ti tabler-report text-warning me-2"></i>{{ __('student.admin.class_results') }}
                                </span>
                                <i class="ti tabler-chevron-right text-muted small"></i>
                            </a>
                        @endif
                        @if($canViewTimetable && $student->class_id)
                            <a href="{{ route('tenant.timetable.print', array_filter(['class_id' => $student->class_id, 'section_id' => $student->section_id])) }}"
                               target="_blank"
                               class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5">
                                <span class="small fw-medium text-dark">
                                    <i class="ti tabler-clock text-secondary me-2"></i>{{ __('student.admin.class_timetable') }}
                                </span>
                                <i class="ti tabler-external-link text-muted small"></i>
                            </a>
                        @endif
                        @if($canManageLibrary)
                            <a href="{{ route('tenant.library.issues', ['search' => $student->localized_full_name]) }}"
                               class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5">
                                <span class="small fw-medium text-dark">
                                    <i class="ti tabler-book text-info me-2"></i>{{ __('student.admin.library_book_issues') }}
                                </span>
                                @if($libraryIssues->whereIn('status', ['issued', 'overdue'])->count() > 0)
                                    <span class="badge bg-label-warning rounded-pill" style="font-size: 0.7rem;">
                                        {{ $libraryIssues->whereIn('status', ['issued', 'overdue'])->count() }} active
                                    </span>
                                @else
                                    <i class="ti tabler-chevron-right text-muted small"></i>
                                @endif
                            </a>
                        @endif
                        @if($canViewLeaves)
                            <a href="{{ route('tenant.leave.index', ['applicant_type' => 'student']) }}"
                               class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5">
                                <span class="small fw-medium text-dark">
                                    <i class="ti tabler-calendar-off text-danger me-2"></i>{{ __('student.admin.leave_applications') }}
                                </span>
                                <i class="ti tabler-chevron-right text-muted small"></i>
                            </a>
                        @endif
                        @if($canManageTc)
                            @if($studentTcs->isNotEmpty())
                                @php $latestTc = $studentTcs->first(); @endphp
                                <a href="{{ route('tenant.students.tc.show', $latestTc) }}"
                                   class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5">
                                    <span class="small fw-medium text-dark">
                                        <i class="ti tabler-certificate text-primary me-2"></i>TC: {{ $latestTc->tc_number }}
                                    </span>
                                    <span class="badge bg-label-{{ $latestTc->status === 'issued' ? 'success' : 'secondary' }} rounded-pill" style="font-size: 0.7rem;">
                                        {{ __('student.tc.' . $latestTc->status) }}
                                    </span>
                                </a>
                            @else
                                <a href="{{ route('tenant.students.tc.create', ['student_id' => $student->id]) }}"
                                   class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2.5">
                                    <span class="small fw-medium text-dark">
                                        <i class="ti tabler-certificate text-primary me-2"></i>{{ __('student.admin.issue_tc') }}
                                    </span>
                                    <i class="ti tabler-chevron-right text-muted small"></i>
                                </a>
                            @endif
                        @endif
                    </div>
                </div>
            @endif

            {{-- Linked Parent Portal Accounts --}}
            @if($student->parents && $student->parents->count() > 0)
                <div class="card mb-4 border-0 shadow-xs">
                    <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center gap-2">
                            <span class="avatar avatar-xs bg-label-info rounded-circle p-1">
                                <i class="ti tabler-users"></i>
                            </span>
                            <h6 class="card-title mb-0 fw-semibold text-dark">{{ __('student.show.linked_parent_accounts') }}</h6>
                        </div>
                        <span class="badge bg-label-info rounded-pill small">{{ $student->parents->count() }}</span>
                    </div>
                    <div class="card-body p-3">
                        <ul class="list-unstyled mb-0">
                            @foreach($student->parents as $parent)
                                <li class="pb-2 mb-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            @if($canViewParents)
                                                <a href="{{ route('tenant.parents.show', $parent) }}" class="fw-semibold text-primary text-decoration-none d-block small">
                                                    {{ $parent->localized_full_name }}
                                                    <i class="ti tabler-arrow-up-right ms-1" style="font-size: 0.75rem;"></i>
                                                </a>
                                            @else
                                                <strong class="d-block text-dark small">{{ $parent->localized_full_name }}</strong>
                                            @endif
                                            <small class="text-muted">{{ \App\Support\LocaleManager::localizedValue($parent->pivot, 'relationship', __('student.admin.parent')) }}</small>
                                            @if($parent->user)
                                                @php $parentLoginDisplay = $parent->user->displayLoginId(); @endphp
                                                <code class="d-block small text-primary mt-1">{{ $canViewContactInfo ? $parentLoginDisplay : \App\Helpers\Helpers::maskLoginId($parentLoginDisplay) }}</code>
                                            @endif
                                        </div>
                                        <div>
                                            @if($parent->user)
                                                <span class="badge bg-label-success small rounded-pill">{{ __('student.show.portal_active') }}</span>
                                            @else
                                                <span class="badge bg-label-secondary small rounded-pill">{{ __('student.show.no_login') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

        </div>

        {{-- RIGHT COLUMN: TABBED PROFILE SECTIONS --}}
        <div class="col-xl-8 col-lg-7 col-md-12 student-tabs-wrapper">

            {{-- WRAPPING NAV PILLS (NO HORIZONTAL OVERFLOW) --}}
            <div class="bg-white p-2 rounded-3 shadow-xs mb-4 border">
                <ul class="nav nav-pills student-detail-nav" id="studentDetailTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tab-personal" data-bs-toggle="pill" data-bs-target="#pane-personal" type="button" role="tab">
                            <i class="ti tabler-user me-1"></i> {{ __('student.admin.personal_tab') }}
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-family" data-bs-toggle="pill" data-bs-target="#pane-family" type="button" role="tab">
                            <i class="ti tabler-users me-1"></i> {{ __('student.admin.family_tab') }}
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-address" data-bs-toggle="pill" data-bs-target="#pane-address" type="button" role="tab">
                            <i class="ti tabler-map-pin me-1"></i> {{ __('student.admin.address_tab') }}
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-academic" data-bs-toggle="pill" data-bs-target="#pane-academic" type="button" role="tab">
                            <i class="ti tabler-school me-1"></i> {{ __('student.admin.previous_school_tab') }}
                        </button>
                    </li>
                    @if($canViewBankDetails)
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-bank" data-bs-toggle="pill" data-bs-target="#pane-bank" type="button" role="tab">
                            <i class="ti tabler-building-bank me-1"></i> {{ __('student.admin.bank_tab') }}
                        </button>
                    </li>
                    @endif
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-subjects" data-bs-toggle="pill" data-bs-target="#pane-subjects" type="button" role="tab">
                            <i class="ti tabler-books me-1"></i> {{ __('student.admin.subjects_tab') }}
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-documents" data-bs-toggle="pill" data-bs-target="#pane-documents" type="button" role="tab">
                            <i class="ti tabler-file-text me-1"></i> {{ __('student.admin.documents_tab') }}
                            @if($student->documents->count() > 0)
                                <span class="badge bg-label-primary rounded-pill ms-1">
                                    {{ $student->documents->count() }}
                                </span>
                            @endif
                        </button>
                    </li>
                    @if($canManageStudents)
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-credentials" data-bs-toggle="pill" data-bs-target="#pane-credentials" type="button" role="tab">
                            <i class="ti tabler-key me-1"></i> {{ __('student.admin.login_access_tab') }}
                        </button>
                    </li>
                    @endif
                    @if($canViewFees)
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-fees" data-bs-toggle="pill" data-bs-target="#pane-fees" type="button" role="tab">
                                <i class="ti tabler-receipt-2 me-1"></i> {{ __('student.admin.fees_receipts') }}
                                @if(($feeBalance ?? 0) > 0)
                                    <span class="badge bg-label-danger rounded-pill ms-1">
                                        ₹{{ number_format($feeBalance) }}
                                    </span>
                                @endif
                            </button>
                        </li>
                    @endif
                    @if($canViewAttendance)
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-attendance" data-bs-toggle="pill" data-bs-target="#pane-attendance" type="button" role="tab">
                                <i class="ti tabler-calendar-check me-1"></i> {{ __('student.nav.attendance') }}
                                @if($attendanceStats)
                                    <span class="badge bg-label-{{ $attendanceStats['percentage'] >= 75 ? 'success' : 'warning' }} rounded-pill ms-1">
                                        {{ $attendanceStats['percentage'] }}%
                                    </span>
                                @endif
                            </button>
                        </li>
                    @endif
                    @if($canViewResults)
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-results" data-bs-toggle="pill" data-bs-target="#pane-results" type="button" role="tab">
                                <i class="ti tabler-report me-1"></i> {{ __('student.nav.results') }}
                                @if($examResults->isNotEmpty())
                                    <span class="badge bg-label-primary rounded-pill ms-1">
                                        {{ $examResults->count() }}
                                    </span>
                                @endif
                            </button>
                        </li>
                    @endif
                    @if($canViewTransport ?? false)
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-transport" data-bs-toggle="pill" data-bs-target="#pane-transport" type="button" role="tab">
                                <i class="ti tabler-bus me-1"></i> {{ __('transport.menu.short') }}
                                @if($transportAllocation ?? null)
                                    <span class="badge bg-label-success rounded-pill ms-1">
                                        {{ $transportAllocation->route?->route_code ?? __('student.statuses.active') }}
                                    </span>
                                @endif
                            </button>
                        </li>
                    @endif
                </ul>
            </div>

            {{-- TAB CONTENT --}}
            <div class="tab-content p-0" id="studentDetailTabContent">

                {{-- 1. TAB: Personal Details --}}
                <div class="tab-pane fade show active" id="pane-personal" role="tabpanel">
                    <div class="card border-0 shadow-xs mb-4">
                        <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-xs bg-label-primary rounded-circle p-1">
                                    <i class="ti tabler-user"></i>
                                </span>
                                <h6 class="card-title mb-0 fw-semibold">{{ __('student.admin.personal_information') }}</h6>
                            </div>
                            @if($canManageStudents)
                            <a href="{{ route('tenant.students.edit', $student) }}" class="btn btn-xs btn-outline-primary rounded-pill">
                                <i class="ti tabler-edit me-1"></i> {{ __('student.admin.edit_title') }}
                            </a>
                            @endif
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-4">
                                <div class="col-sm-6">
                                    <div class="info-label">{{ __('student.admin.first_name_bilingual') }}</div>
                                    <div class="info-value">{{ $student->localized('first_name') }}</div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="info-label">{{ __('student.admin.last_name_bilingual') }}</div>
                                    <div class="info-value">{{ $student->localized('last_name', '—') }}</div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="info-label">{{ __('student.admin.dob_figures') }}</div>
                                    <div class="info-value">
                                        {{ $student->date_of_birth?->format('d M Y') ?? '—' }}
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="info-label">{{ __('student.admin.dob_words') }}</div>
                                    <div class="info-value">
                                        {{ $student->localized('dob_in_words', '—') }}
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="info-label">{{ __('student.admin.aadhaar') }}</div>
                                    <div class="info-value font-monospace">
                                        @if($student->aadhaar_number)
                                            XXXX XXXX {{ substr($student->aadhaar_number, -4) }}
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="info-label">{{ __('student.admin.jan_aadhaar') }}</div>
                                    <div class="info-value font-monospace">
                                        @if($student->jan_aadhaar_number)
                                            {{ ($canViewContactInfo || $canManageStudents) ? $student->jan_aadhaar_number : \App\Helpers\Helpers::maskPhone($student->jan_aadhaar_number) }}
                                        @else
                                            —
                                        @endif
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="info-label">{{ __('student.admin.identification_mark') }}</div>
                                    <div class="info-value">
                                        {{ $student->localized('identification_mark', __('student.admin.none')) }}
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="info-label">{{ __('student.admin.cwsn_category') }}</div>
                                    <div class="info-value">
                                        @if($student->cwsn_type)
                                            <span class="badge bg-label-danger">{{ $student->cwsn_type }}</span>
                                        @else
                                            <span class="text-muted">{{ __('student.admin.not_applicable') }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="info-label">{{ __('student.admin.contact_email') }}</div>
                                    <div class="info-value">
                                        {{ $student->email ? ($canViewContactInfo ? $student->email : \App\Helpers\Helpers::maskEmail($student->email)) : '—' }}
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="info-label">{{ __('student.admin.admission_date') }}</div>
                                    <div class="info-value">
                                        {{ $student->admission_date?->format('d M Y') ?? '—' }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2. TAB: Family Details --}}
                <div class="tab-pane fade" id="pane-family" role="tabpanel">
                    <div class="card border-0 shadow-xs mb-4">
                        <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-xs bg-label-success rounded-circle p-1">
                                    <i class="ti tabler-users"></i>
                                </span>
                                <h6 class="card-title mb-0 fw-semibold">{{ __('student.admin.family_details') }}</h6>
                            </div>
                            @if($canManageStudents)
                            <a href="{{ route('tenant.students.edit', $student) }}" class="btn btn-xs btn-outline-primary rounded-pill">
                                <i class="ti tabler-edit me-1"></i> {{ __('student.admin.edit_title') }}
                            </a>
                            @endif
                        </div>
                        <div class="card-body p-4">
                            @if($student->familyDetail)
                                {{-- Father Card --}}
                                <div class="p-3 mb-3 border rounded-3 bg-light bg-opacity-50">
                                    <div class="d-flex align-items-center gap-2 mb-3">
                                        <span class="badge bg-primary rounded-pill p-1">
                                            <i class="ti tabler-man"></i>
                                        </span>
                                        <h6 class="fw-bold mb-0 text-primary">{{ __('student.admin.father_name') }}</h6>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-sm-6">
                                            <div class="info-label">{{ __('student.admin.father_name') }}</div>
                                            <div class="info-value">
                                                {{ $student->familyDetail->localized('father_name', '—') }}
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="info-label">{{ __('student.admin.occupation') }}</div>
                                            <div class="info-value">{{ $student->familyDetail->father_occupation ?? '—' }}</div>
                                        </div>
                                        <div class="col-sm-4">
                                            <div class="info-label">{{ __('student.admin.mobile') }}</div>
                                            <div class="info-value font-monospace">
                                                {{ $student->familyDetail->father_mobile ? ($canViewContactInfo ? $student->familyDetail->father_mobile : \App\Helpers\Helpers::maskPhone($student->familyDetail->father_mobile)) : '—' }}
                                            </div>
                                        </div>
                                        <div class="col-sm-4">
                                            <div class="info-label">{{ __('student.admin.annual_income') }}</div>
                                            <div class="info-value">
                                                {{ \App\Models\StudentFamilyDetail::formatAnnualIncome($student->familyDetail->father_annual_income) }}
                                            </div>
                                        </div>
                                        <div class="col-sm-4">
                                            <div class="info-label">{{ __('student.admin.aadhaar') }}</div>
                                            <div class="info-value font-monospace">
                                                {{ $student->familyDetail->father_aadhaar ? 'XXXX '.substr($student->familyDetail->father_aadhaar, -4) : '—' }}
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Mother Card --}}
                                <div class="p-3 mb-3 border rounded-3 bg-light bg-opacity-50">
                                    <div class="d-flex align-items-center gap-2 mb-3">
                                        <span class="badge bg-danger rounded-pill p-1">
                                            <i class="ti tabler-woman"></i>
                                        </span>
                                        <h6 class="fw-bold mb-0 text-danger">{{ __('student.admin.mother_name') }}</h6>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-sm-6">
                                            <div class="info-label">{{ __('student.admin.mother_name') }}</div>
                                            <div class="info-value">
                                                {{ $student->familyDetail->localized('mother_name', '—') }}
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="info-label">{{ __('student.admin.occupation') }}</div>
                                            <div class="info-value">{{ $student->familyDetail->mother_occupation ?? '—' }}</div>
                                        </div>
                                        <div class="col-sm-4">
                                            <div class="info-label">{{ __('student.admin.mobile') }}</div>
                                            <div class="info-value font-monospace">
                                                {{ $student->familyDetail->mother_mobile ? ($canViewContactInfo ? $student->familyDetail->mother_mobile : \App\Helpers\Helpers::maskPhone($student->familyDetail->mother_mobile)) : '—' }}
                                            </div>
                                        </div>
                                        <div class="col-sm-4">
                                            <div class="info-label">{{ __('student.admin.annual_income') }}</div>
                                            <div class="info-value">
                                                {{ \App\Models\StudentFamilyDetail::formatAnnualIncome($student->familyDetail->mother_annual_income) }}
                                            </div>
                                        </div>
                                        <div class="col-sm-4">
                                            <div class="info-label">{{ __('student.admin.aadhaar') }}</div>
                                            <div class="info-value font-monospace">
                                                {{ $student->familyDetail->mother_aadhaar ? 'XXXX '.substr($student->familyDetail->mother_aadhaar, -4) : '—' }}
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Guardian Card (if filled) --}}
                                @if($student->familyDetail->localized('guardian_name'))
                                    <div class="p-3 border rounded-3 bg-light bg-opacity-50">
                                        <div class="d-flex align-items-center gap-2 mb-3">
                                            <span class="badge bg-secondary rounded-pill p-1">
                                                <i class="ti tabler-user-shield"></i>
                                            </span>
                                            <h6 class="fw-bold mb-0 text-secondary">{{ __('student.admin.guardian_name') }}</h6>
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-sm-6">
                                                <div class="info-label">{{ __('student.admin.guardian_name') }}</div>
                                                <div class="info-value">{{ $student->familyDetail->localized('guardian_name') }}</div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="info-label">{{ __('student.admin.guardian_relationship') }}</div>
                                                <div class="info-value">{{ $student->familyDetail->guardian_relationship ?? '—' }}</div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="info-label">{{ __('student.admin.mobile') }}</div>
                                                <div class="info-value font-monospace">{{ $student->familyDetail->guardian_mobile ? ($canViewContactInfo ? $student->familyDetail->guardian_mobile : \App\Helpers\Helpers::maskPhone($student->familyDetail->guardian_mobile)) : '—' }}</div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="info-label">{{ __('student.admin.occupation') }}</div>
                                                <div class="info-value">{{ $student->familyDetail->guardian_occupation ?? '—' }}</div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @else
                                <x-empty-state
                                    icon="user-off"
                                    color="secondary"
                                    compact
                                    :title="__('student.profile.no_family_details')"
                                />
                            @endif
                        </div>
                    </div>
                </div>

                {{-- 3. TAB: Address Details --}}
                <div class="tab-pane fade" id="pane-address" role="tabpanel">
                    <div class="card border-0 shadow-xs mb-4">
                        <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-xs bg-label-warning rounded-circle p-1">
                                    <i class="ti tabler-map-pin"></i>
                                </span>
                                <h6 class="card-title mb-0 fw-semibold">{{ __('student.profile.residential_address') }}</h6>
                            </div>
                            @if($canManageStudents)
                            <a href="{{ route('tenant.students.edit', $student) }}" class="btn btn-xs btn-outline-primary rounded-pill">
                                <i class="ti tabler-edit me-1"></i> {{ __('student.admin.edit_title') }}
                            </a>
                            @endif
                        </div>
                        <div class="card-body p-4">
                            @php
                                $studentAddress = $student->relationLoaded('address')
                                    ? $student->getRelation('address')
                                    : $student->address()->first();
                            @endphp
                            @if(! $canViewContactInfo)
                                <x-empty-state
                                    icon="shield-lock"
                                    color="secondary"
                                    compact
                                    :title="__('student.admin.address_hidden')"
                                    :description="__('student.admin.address_hidden_help')"
                                />
                            @elseif($studentAddress)
                                <div class="row g-4">
                                    {{-- Permanent Address --}}
                                    <div class="col-md-6">
                                        <div class="p-3 border rounded-3 h-100 bg-light bg-opacity-25">
                                            <h6 class="fw-bold text-dark mb-3 d-flex align-items-center gap-1">
                                                <i class="ti tabler-home text-primary"></i> {{ __('student.admin.permanent_address') }}
                                            </h6>
                                            <p class="mb-1 fw-medium text-dark">
                                                {{ $studentAddress->localized('perm_house_no') }} {{ $studentAddress->localized('perm_street') }}
                                            </p>
                                            <p class="text-muted small mb-1">
                                                {{ $studentAddress->localized('perm_village_city') }}, {{ $studentAddress->localized('perm_tehsil') }}
                                            </p>
                                            <p class="text-muted small mb-0">
                                                {{ $studentAddress->localized('perm_district') }}, {{ $studentAddress->localized('perm_state') }} - <strong>{{ $studentAddress->perm_pincode }}</strong>
                                            </p>
                                        </div>
                                    </div>

                                    {{-- Correspondence Address --}}
                                    <div class="col-md-6">
                                        <div class="p-3 border rounded-3 h-100 bg-light bg-opacity-25">
                                            <h6 class="fw-bold text-dark mb-3 d-flex align-items-center gap-1">
                                                <i class="ti tabler-mail-fast text-info"></i> {{ __('student.admin.correspondence_address') }}
                                            </h6>
                                            @if($studentAddress->same_as_permanent)
                                                <span class="badge bg-label-info mb-2">{{ __('student.show.same_as_permanent') }}</span>
                                                <p class="mb-1 fw-medium text-dark">
                                                    {{ $studentAddress->localized('perm_house_no') }} {{ $studentAddress->localized('perm_street') }}
                                                </p>
                                                <p class="text-muted small mb-0">
                                                    {{ $studentAddress->localized('perm_village_city') }}, {{ $studentAddress->localized('perm_district') }} - {{ $studentAddress->perm_pincode }}
                                                </p>
                                            @else
                                                <p class="mb-1 fw-medium text-dark">
                                                    {{ $studentAddress->localized('corr_house_no') }} {{ $studentAddress->localized('corr_street') }}
                                                </p>
                                                <p class="text-muted small mb-0">
                                                    {{ $studentAddress->localized('corr_village_city') }}, {{ $studentAddress->localized('corr_district') }} - {{ $studentAddress->corr_pincode }}
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @else
                                <x-empty-state
                                    icon="map-pin-off"
                                    color="secondary"
                                    compact
                                    :title="__('student.profile.no_address')"
                                />
                            @endif
                        </div>
                    </div>
                </div>

                {{-- 4. TAB: Previous School History --}}
                <div class="tab-pane fade" id="pane-academic" role="tabpanel">
                    <div class="card border-0 shadow-xs mb-4">
                        <div class="card-header bg-transparent border-bottom py-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-xs bg-label-primary rounded-circle p-1">
                                    <i class="ti tabler-school"></i>
                                </span>
                                <h6 class="card-title mb-0 fw-semibold">{{ __('student.admin.previous_school') }}</h6>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            @if($student->academicHistory && $student->academicHistory->previous_school_name)
                                <div class="row g-4">
                                    <div class="col-sm-6">
                                        <div class="info-label">{{ __('student.admin.previous_school_name') }}</div>
                                        <div class="info-value">{{ $student->academicHistory->previous_school_name }}</div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="info-label">{{ __('student.admin.school_type') }}</div>
                                        <div class="info-value">{{ $student->academicHistory->previous_school_type ? __('student.admin.' . $student->academicHistory->previous_school_type) : '—' }}</div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="info-label">{{ __('student.admin.last_class') }}</div>
                                        <div class="info-value">{{ $student->academicHistory->last_class_attended ?? '—' }}</div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="info-label">{{ __('student.admin.result') }}</div>
                                        <div class="info-value">{{ $student->academicHistory->last_result ? __('student.admin.' . $student->academicHistory->last_result) : '—' }}</div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="info-label">{{ __('student.admin.percentage_grade') }}</div>
                                        <div class="info-value">{{ $student->academicHistory->percentage_grade ?? '—' }}</div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="info-label">{{ __('student.admin.tc_number') }}</div>
                                        <div class="info-value font-monospace">{{ $student->academicHistory->tc_number ?? '—' }}</div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="info-label">{{ __('student.admin.tc_issue_date') }}</div>
                                        <div class="info-value">{{ $student->academicHistory->tc_issue_date?->format('d M Y') ?? '—' }}</div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="info-label">{{ __('student.admin.medium') }}</div>
                                        <div class="info-value">{{ $student->academicHistory->medium_of_instruction ? __('student.admin.' . $student->academicHistory->medium_of_instruction) : '—' }}</div>
                                    </div>
                                </div>
                            @else
                                <x-empty-state
                                    icon="school-off"
                                    color="secondary"
                                    compact
                                    :title="__('student.profile.no_previous_school')"
                                />
                            @endif
                        </div>
                    </div>
                </div>

                @if($canViewBankDetails)
                {{-- 5. TAB: Bank Details --}}
                <div class="tab-pane fade" id="pane-bank" role="tabpanel">
                    <div class="card border-0 shadow-xs mb-4">
                        <div class="card-header bg-transparent border-bottom py-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-xs bg-label-info rounded-circle p-1">
                                    <i class="ti tabler-building-bank"></i>
                                </span>
                                <h6 class="card-title mb-0 fw-semibold">{{ __('student.admin.bank_details') }}</h6>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            @if($student->bankDetail && $student->bankDetail->account_number)
                                <div class="row g-4">
                                    <div class="col-sm-6">
                                        <div class="info-label">{{ __('student.admin.bank_name') }}</div>
                                        <div class="info-value">{{ $student->bankDetail->bank_name ?? '—' }}</div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="info-label">{{ __('student.admin.branch') }}</div>
                                        <div class="info-value">{{ $student->bankDetail->bank_branch ?? '—' }}</div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="info-label">{{ __('student.admin.account_number') }}</div>
                                        <div class="info-value font-monospace text-primary fs-6">{{ $student->bankDetail->account_number }}</div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="info-label">{{ __('student.admin.ifsc_code') }}</div>
                                        <div class="info-value font-monospace">{{ $student->bankDetail->ifsc_code ?? '—' }}</div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="info-label">{{ __('student.admin.account_holder_name') }}</div>
                                        <div class="info-value">{{ $student->bankDetail->account_holder_name ?? '—' }}</div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="info-label">{{ __('student.admin.account_holder') }}</div>
                                        <div class="info-value">{{ __('student.admin.' . ($student->bankDetail->account_holder ?? 'parent')) }}</div>
                                    </div>
                                </div>
                            @else
                                <x-empty-state
                                    icon="building-bank"
                                    color="secondary"
                                    compact
                                    :title="__('student.profile.no_bank_details')"
                                />
                            @endif
                        </div>
                    </div>
                </div>
                @endif

                {{-- 6. TAB: Subjects --}}
                <div class="tab-pane fade" id="pane-subjects" role="tabpanel">
                    <div class="card border-0 shadow-xs mb-4">
                        <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-xs bg-label-primary rounded-circle p-1">
                                    <i class="ti tabler-books"></i>
                                </span>
                                <h6 class="card-title mb-0 fw-semibold">{{ __('student.profile.enrolled_subjects') }}</h6>
                            </div>
                            @if($student->subjects?->stream && $student->subjects->stream !== 'na')
                                <span class="badge bg-label-primary rounded-pill">
                                    {{ __('student.profile.stream', ['stream' => __('student.profile.streams.' . $student->subjects->stream)]) }}
                                </span>
                            @endif
                        </div>
                        <div class="card-body p-4">
                            @if($student->subjects && $student->subjects->subject_1)
                                <div class="row g-3">
                                    @foreach(range(1, 5) as $i)
                                        @if($student->subjects->{"subject_{$i}"})
                                            <div class="col-sm-4">
                                                <div class="p-3 border rounded-3 text-center bg-light bg-opacity-50">
                                                    <span class="badge bg-label-secondary small mb-1">{{ __('student.common.subject') }} {{ $i }}</span>
                                                    <h6 class="fw-bold mb-0 text-dark">{{ $student->subjects->localized("subject_{$i}") }}</h6>
                                                </div>
                                            </div>
                                        @endif
                                    @endforeach
                                    @if($student->subjects->additional_subject)
                                        <div class="col-sm-4">
                                            <div class="p-3 border border-dashed rounded-3 text-center bg-light bg-opacity-25">
                                                <span class="badge bg-label-info small mb-1">{{ __('student.profile.additional_subject') }}</span>
                                                <h6 class="fw-bold mb-0 text-dark">{{ $student->subjects->localized('additional_subject') }}</h6>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @else
                                <x-empty-state
                                    icon="books-off"
                                    color="secondary"
                                    compact
                                    :title="__('student.profile.no_subjects')"
                                />
                            @endif
                        </div>
                    </div>
                </div>

                {{-- 7. TAB: Documents --}}
                <div class="tab-pane fade" id="pane-documents" role="tabpanel">
                    <div class="card border-0 shadow-xs mb-4">
                        <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-xs bg-label-danger rounded-circle p-1">
                                    <i class="ti tabler-file-text"></i>
                                </span>
                                <h6 class="card-title mb-0 fw-semibold">{{ __('student.admin.documents') }}</h6>
                            </div>
                            <span class="badge bg-label-primary rounded-pill">
                                {{ __('student.profile.uploaded_count', ['count' => $student->documents->count()]) }}
                            </span>
                        </div>
                        <div class="card-body p-4">
                            @php
                                $allTypes = \App\Models\StudentDocument::typeLabels();
                                $uploaded = $student->documents->keyBy('document_type');
                            @endphp
                            <div class="row g-3">
                                @foreach($allTypes as $type => $label)
                                    @php $doc = $uploaded->get($type); @endphp
                                    <div class="col-md-6">
                                        <div class="p-3 border rounded-3 d-flex align-items-center justify-content-between {{ $doc ? 'border-success bg-light bg-opacity-25' : 'bg-light bg-opacity-10' }}">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="avatar avatar-sm flex-shrink-0">
                                                    <span class="avatar-initial rounded-circle bg-label-{{ $doc ? ($doc->is_verified ? 'success' : 'info') : 'secondary' }}">
                                                        <i class="ti tabler-{{ $doc ? 'file-check' : 'file-off' }}"></i>
                                                    </span>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0 fw-semibold text-dark small">{{ $label }}</h6>
                                                    @if($doc)
                                                        <small class="text-muted d-block text-truncate" style="max-width: 170px;" title="{{ $doc->original_name }}">
                                                            {{ $doc->original_name }}
                                                        </small>
                                                        @if($doc->is_verified)
                                                            <span class="badge bg-label-success rounded-pill" style="font-size: 0.65rem;">
                                                                <i class="ti tabler-shield-check me-0.5"></i> {{ __('student.profile.verified') }}
                                                            </span>
                                                        @else
                                                            <span class="badge bg-label-warning rounded-pill" style="font-size: 0.65rem;">{{ __('student.profile.pending_verification') }}</span>
                                                        @endif
                                                    @else
                                                        <small class="text-muted">{{ __('student.profile.not_uploaded') }}</small>
                                                    @endif
                                                </div>
                                            </div>

                                            @if($doc)
                                                <div class="d-flex align-items-center gap-1">
                                                    <a href="{{ Storage::url($doc->file_path) }}" target="_blank" class="btn btn-sm btn-icon btn-outline-primary" title="{{ __('student.actions.view_details') }}">
                                                        <i class="ti tabler-eye"></i>
                                                    </a>
                                                    @if(auth('tenant')->user()?->hasPermission('can_manage_students'))
                                                    <form action="{{ route('tenant.students.documents.verify', $doc) }}" method="POST">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="btn btn-sm btn-icon btn-outline-{{ $doc->is_verified ? 'warning' : 'success' }}"
                                                                title="{{ $doc->is_verified ? __('student.admin.mark_unverified') : __('student.admin.mark_verified') }}">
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
                        </div>
                    </div>
                </div>

                @if($canManageStudents)
                {{-- 8. TAB: Login & Portal Credentials Details --}}
                <div class="tab-pane fade" id="pane-credentials" role="tabpanel">
                    <div class="card border-0 shadow-xs mb-4">
                        <div class="card-header bg-transparent border-bottom py-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-xs bg-label-primary rounded-circle p-1">
                                    <i class="ti tabler-key"></i>
                                </span>
                                <h6 class="card-title mb-0 fw-semibold">{{ __('student.admin.portal_security') }}</h6>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            @if($student->user)
                                <div class="row g-4">
                                    <div class="col-sm-6">
                                        <div class="info-label">{{ __('student.admin.login_id') }}</div>
                                        <div class="info-value font-monospace text-primary fs-6">{{ $student->user->displayLoginId() }}</div>
                                        <small class="text-muted">{{ __('student.admin.student_login_help') }}</small>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="info-label">{{ __('student.admin.account_status') }}</div>
                                        <div class="info-value">
                                            <span class="badge rounded-pill {{ $student->user->is_active ? 'bg-success' : 'bg-danger' }}">
                                                {{ $student->user->is_active ? __('student.admin.active_login_enabled') : __('student.admin.account_suspended') }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="info-label">{{ __('student.admin.default_password') }}</div>
                                        <div class="info-value font-monospace text-dark">
                                            {{ $defaultStudentPassword }}
                                        </div>
                                        <small class="text-muted">{{ __('student.admin.default_password_help') }}</small>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="info-label">{{ __('student.admin.account_created_at') }}</div>
                                        <div class="info-value">{{ $student->user->created_at?->format('d M Y, h:i A') ?? '—' }}</div>
                                    </div>
                                </div>

                                <div class="alert alert-primary d-flex align-items-start gap-2 mt-4 mb-3">
                                    <i class="ti tabler-info-circle fs-5 mt-0.5"></i>
                                    <div class="small">
                                        <strong>{{ __('student.admin.portal_url') }}</strong>
                                        {{ __('student.admin.student_login_help') }}
                                        <code>{{ route('tenant.student.dashboard') }}</code>
                                        {{ __('student.admin.portal_url_help') }}
                                    </div>
                                </div>

                                <div class="d-flex align-items-center gap-2 mt-3">
                                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#resetPasswordModal">
                                        <i class="ti tabler-refresh me-1"></i> {{ __('student.admin.reset_student_password') }}
                                    </button>
                                </div>
                            @else
                                <x-empty-state
                                    icon="user-off"
                                    color="secondary"
                                    compact
                                    :title="__('student.admin.no_login_account')"
                                    :description="__('student.admin.no_login_account_description')"
                                >
                                    <x-slot:action>
                                        <form action="{{ route('tenant.students.reset-password', $student) }}" method="POST">
                                            @csrf
                                            <x-button type="submit" variant="primary" size="sm" icon="user-plus">
                                                {{ __('student.admin.create_login_account') }}
                                            </x-button>
                                        </form>
                                    </x-slot:action>
                                </x-empty-state>
                            @endif
                        </div>
                    </div>
                </div>
                @endif

                {{-- 9. TAB: Fees & Receipts Overview --}}
                @if($canViewFees)
                    <div class="tab-pane fade" id="pane-fees" role="tabpanel">
                        <div class="card border-0 shadow-xs mb-4">
                            <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar avatar-xs bg-label-success rounded-circle p-1">
                                        <i class="ti tabler-receipt-2"></i>
                                    </span>
                                    <h6 class="card-title mb-0 fw-semibold">{{ __('student.admin.fee_overview') }}</h6>
                                </div>
                                <div class="d-flex gap-2 flex-wrap">
                                    @if($canCollectFees)
                                        <a href="{{ route('tenant.fees.collections.create', ['student_id' => $student->id]) }}" class="btn btn-xs btn-success">
                                            <i class="ti tabler-cash me-1"></i> {{ __('student.directory.collect_fee') }}
                                        </a>
                                    @endif
                                    <a href="{{ route('tenant.fees.collections.ledger', ['student_id' => $student->id]) }}" class="btn btn-xs btn-outline-primary">
                                        <i class="ti tabler-file-text me-1"></i> {{ __('student.admin.full_fee_ledger') }}
                                    </a>
                                </div>
                            </div>
                            <div class="card-body p-4">
                                <div class="row g-3 mb-4">
                                    <div class="col-4">
                                        <div class="border rounded-3 p-3 text-center bg-light">
                                            <small class="text-muted d-block">{{ __('student.show.total_due') }}</small>
                                            <h5 class="fw-bold mb-0 text-dark">₹{{ number_format($feeSummary['total_due'] ?? 0, 2) }}</h5>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="border rounded-3 p-3 text-center bg-light">
                                            <small class="text-muted d-block">{{ __('student.show.total_paid') }}</small>
                                            <h5 class="fw-bold mb-0 text-success">₹{{ number_format($feeSummary['total_paid'] ?? 0, 2) }}</h5>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="border rounded-3 p-3 text-center bg-light">
                                            <small class="text-muted d-block">{{ __('student.show.balance') }}</small>
                                            <h5 class="fw-bold mb-0 {{ ($feeSummary['total_balance'] ?? 0) > 0 ? 'text-danger' : 'text-success' }}">
                                                ₹{{ number_format($feeSummary['total_balance'] ?? 0, 2) }}
                                            </h5>
                                        </div>
                                    </div>
                                </div>

                                <h6 class="fw-semibold text-dark mb-2 small text-uppercase">{{ __('student.show.pending_demands') }}</h6>
                                @if($pendingDemands->isNotEmpty())
                                    <div class="table-responsive border rounded mb-4">
                                        <table class="table table-sm mb-0 align-middle">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>{{ __('student.show.fee_head') }}</th>
                                                    <th>{{ __('student.show.period') }}</th>
                                                    <th class="text-end">{{ __('student.fees.amount_due') }}</th>
                                                    <th class="text-end">{{ __('student.show.balance') }}</th>
                                                    <th class="text-center">{{ __('student.show.status') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($pendingDemands as $demand)
                                                    <tr>
                                                        <td class="fw-medium">{{ $demand->feeHead?->localized('name', __('student.portal.dashboard.fee_head')) ?? __('student.portal.dashboard.fee_head') }}</td>
                                                        <td class="small text-muted">{{ $demand->period_label }}</td>
                                                        <td class="text-end small">₹{{ number_format($demand->amount_due, 2) }}</td>
                                                        <td class="text-end fw-semibold text-danger">₹{{ number_format($demand->balance, 2) }}</td>
                                                        <td class="text-center">
                                                            <span class="badge bg-label-{{ $demand->status === 'overdue' ? 'danger' : 'warning' }} small">
                                                                {{ __('student.statuses.' . $demand->status) }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <p class="text-muted small mb-4">{{ __('student.show.no_pending_demands') }}</p>
                                @endif

                                <h6 class="fw-semibold text-dark mb-2 small text-uppercase">{{ __('student.show.recent_receipts') }}</h6>
                                @if($recentFeeCollections->isNotEmpty())
                                    <div class="table-responsive border rounded">
                                        <table class="table table-sm mb-0 align-middle">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>{{ __('student.show.receipt_no') }}</th>
                                                    <th>{{ __('student.show.date') }}</th>
                                                    <th>{{ __('student.show.particulars') }}</th>
                                                    <th class="text-end">{{ __('student.show.amount') }}</th>
                                                    <th class="text-center">{{ __('student.show.receipt') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($recentFeeCollections as $col)
                                                    <tr>
                                                        <td class="font-monospace small fw-semibold">{{ $col->receipt_number }}</td>
                                                        <td class="small text-muted">{{ $col->collection_date?->format('d M Y') }}</td>
                                                        <td class="small">
                                                            {{ $col->items->map(fn ($item) => $item->display_name)->filter()->implode(', ') ?: __('student.admin.fee_payment') }}
                                                        </td>
                                                        <td class="text-end fw-semibold text-success">₹{{ number_format($col->total_amount, 2) }}</td>
                                                        <td class="text-center">
                                                            <div class="d-inline-flex gap-1">
                                                                <a href="{{ route('tenant.fees.receipt', $col) }}" target="_blank" class="btn btn-xs btn-outline-primary" title="{{ __('student.admin.print_receipt') }}">
                                                                    <i class="ti tabler-printer"></i>
                                                                </a>
                                                                @if(auth('tenant')->user()?->isSchoolAdmin())
                                                                    <a href="{{ route('tenant.fees.collections.edit', $col) }}" class="btn btn-xs btn-outline-warning" title="{{ __('student.admin.edit_fee_receipt') }}">
                                                                        <i class="ti tabler-edit"></i>
                                                                    </a>
                                                                @endif
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <p class="text-muted small mb-0">{{ __('student.show.no_fee_payments') }}</p>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                {{-- 10. TAB: Attendance Overview --}}
                @if($canViewAttendance)
                    <div class="tab-pane fade" id="pane-attendance" role="tabpanel">
                        <div class="card border-0 shadow-xs mb-4">
                            <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar avatar-xs bg-label-info rounded-circle p-1">
                                        <i class="ti tabler-calendar-check"></i>
                                    </span>
                                    <h6 class="card-title mb-0 fw-semibold">{{ __('student.show.attendance_summary') }}</h6>
                                </div>
                                <div class="d-flex gap-2 flex-wrap">
                                    @if($canMarkAttendance)
                                        <a href="{{ route('tenant.attendance.students.index', array_filter(['class_id' => $student->class_id, 'section_id' => $student->section_id])) }}" class="btn btn-xs btn-primary">
                                            <i class="ti tabler-check me-1"></i> {{ __('student.admin.mark_attendance') }}
                                        </a>
                                    @endif
                                    @if($canViewAttendanceReports)
                                        <a href="{{ route('tenant.attendance.reports.students.monthly', array_filter(['class_id' => $student->class_id, 'section_id' => $student->section_id])) }}" class="btn btn-xs btn-outline-info">
                                            <i class="ti tabler-chart-pie me-1"></i> {{ __('student.admin.monthly_report') }}
                                        </a>
                                    @endif
                                </div>
                            </div>
                            <div class="card-body p-4">
                                @if($attendanceStats)
                                    <div class="row g-3 mb-4">
                                        <div class="col-6 col-sm-3">
                                            <div class="border rounded-3 p-3 text-center bg-light">
                                                <small class="text-muted d-block">{{ __('student.admin.attendance_percentage') }}</small>
                                                <h5 class="fw-bold mb-0 {{ $attendanceStats['percentage'] >= 75 ? 'text-success' : 'text-danger' }}">
                                                    {{ $attendanceStats['percentage'] }}%
                                                </h5>
                                            </div>
                                        </div>
                                        <div class="col-6 col-sm-3">
                                            <div class="border rounded-3 p-3 text-center bg-light">
                                                <small class="text-muted d-block">{{ __('student.show.present') }}</small>
                                                <h5 class="fw-bold mb-0 text-success">{{ $attendanceStats['present'] }}</h5>
                                            </div>
                                        </div>
                                        <div class="col-6 col-sm-3">
                                            <div class="border rounded-3 p-3 text-center bg-light">
                                                <small class="text-muted d-block">{{ __('student.show.absent') }}</small>
                                                <h5 class="fw-bold mb-0 text-danger">{{ $attendanceStats['absent'] }}</h5>
                                            </div>
                                        </div>
                                        <div class="col-6 col-sm-3">
                                            <div class="border rounded-3 p-3 text-center bg-light">
                                                <small class="text-muted d-block">{{ __('student.show.late_leave') }}</small>
                                                <h5 class="fw-bold mb-0 text-warning">{{ $attendanceStats['late'] + $attendanceStats['half_day'] + $attendanceStats['leave'] }}</h5>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                <h6 class="fw-semibold text-dark mb-2 small text-uppercase">{{ __('student.show.recent_attendance') }}</h6>
                                @if($recentAttendance->isNotEmpty())
                                    <div class="table-responsive border rounded mb-3">
                                        <table class="table table-sm mb-0 align-middle">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>{{ __('student.show.date') }}</th>
                                                    <th>{{ __('student.show.status') }}</th>
                                                    <th>{{ __('student.show.remarks') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($recentAttendance as $att)
                                                    @php
                                                        $attBadge = match ($att->status) {
                                                            'present' => 'success',
                                                            'absent' => 'danger',
                                                            'late', 'half_day' => 'warning',
                                                            'leave' => 'info',
                                                            default => 'secondary',
                                                        };
                                                    @endphp
                                                    <tr>
                                                        <td class="small fw-medium">{{ $att->date?->format('d M Y') }}</td>
                                                        <td>
                                                            <span class="badge bg-label-{{ $attBadge }} small text-capitalize">
                                                                {{ __('student.statuses.' . $att->status) }}
                                                            </span>
                                                        </td>
                                                        <td class="small text-muted">{{ $att->remarks ?: '—' }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <p class="text-muted small mb-0">{{ __('student.show.no_attendance') }}</p>
                                @endif

                                @if($canViewLeaves && $studentLeaves->isNotEmpty())
                                    <h6 class="fw-semibold text-dark mb-2 mt-4 small text-uppercase">{{ __('student.show.recent_leave_requests') }}</h6>
                                    <div class="table-responsive border rounded">
                                        <table class="table table-sm mb-0 align-middle">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>{{ __('student.show.type') }}</th>
                                                    <th>{{ __('student.show.dates') }}</th>
                                                    <th>{{ __('student.show.days') }}</th>
                                                    <th>{{ __('student.show.status') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($studentLeaves as $leave)
                                                    <tr>
                                                        <td class="small fw-medium">{{ $leave->leaveType?->localized('name', __('student.nav.leave')) ?? __('student.nav.leave') }}</td>
                                                        <td class="small text-muted">
                                                            {{ $leave->from_date?->format('d M') }} — {{ $leave->to_date?->format('d M Y') }}
                                                        </td>
                                                        <td class="small">{{ $leave->total_days }}</td>
                                                        <td>
                                                            <span class="badge bg-label-{{ $leave->status === 'approved' ? 'success' : ($leave->status === 'rejected' ? 'danger' : 'warning') }} small">
                                                                {{ __('student.statuses.' . $leave->status) }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                {{-- 11. TAB: Exam Results & Report Cards --}}
                @if($canViewResults)
                    <div class="tab-pane fade" id="pane-results" role="tabpanel">
                        <div class="card border-0 shadow-xs mb-4">
                            <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar avatar-xs bg-label-warning rounded-circle p-1">
                                        <i class="ti tabler-report"></i>
                                    </span>
                                    <h6 class="card-title mb-0 fw-semibold">{{ __('student.admin.exams_report_cards') }}</h6>
                                </div>
                                <a href="{{ route('tenant.results.report-cards.index', array_filter(['class_id' => $student->class_id, 'section_id' => $student->section_id])) }}" class="btn btn-xs btn-outline-primary">
                                    <i class="ti tabler-list me-1"></i> {{ __('student.admin.class_results_report_cards') }}
                                </a>
                            </div>
                            <div class="card-body p-4">
                                @if($examResults->isNotEmpty())
                                    <div class="table-responsive border rounded">
                                        <table class="table table-sm mb-0 align-middle">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>{{ __('student.show.exam') }}</th>
                                                    <th class="text-center">{{ __('student.show.marks') }}</th>
                                                    <th class="text-center">%</th>
                                                    <th class="text-center">{{ __('student.show.grade') }}</th>
                                                    <th class="text-center">{{ __('student.show.result') }}</th>
                                                    <th class="text-center">{{ __('student.show.report_card') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($examResults as $entry)
                                                    @php
                                                        $exam = $entry['exam'];
                                                        $res = $entry['result'];
                                                    @endphp
                                                    <tr>
                                                        <td>
                                                            <div class="fw-semibold small text-dark">{{ $exam->localized('name') }}</div>
                                                            @if($exam->start_date)
                                                                <small class="text-muted">{{ $exam->start_date->format('d M Y') }}</small>
                                                            @endif
                                                        </td>
                                                        <td class="text-center small fw-semibold">
                                                            {{ $res['total_marks'] }} / {{ $res['total_max'] }}
                                                        </td>
                                                        <td class="text-center small fw-semibold">
                                                            {{ $res['overall_pct'] }}%
                                                        </td>
                                                        <td class="text-center">
                                                            <span class="badge bg-label-{{ $res['overall_grade']->color ?? 'secondary' }} small">
                                                                {{ $res['overall_grade']?->grade ?? '—' }}
                                                            </span>
                                                        </td>
                                                        <td class="text-center">
                                                            <span class="badge bg-label-{{ $res['overall_passed'] ? 'success' : 'danger' }} small">
                                                                {{ $res['overall_passed'] ? __('student.portal.results.pass') : __('student.portal.results.fail') }}
                                                            </span>
                                                        </td>
                                                        <td class="text-center">
                                                            <a href="{{ route('tenant.results.report-cards.print', $student) }}?exam_id={{ $exam->id }}"
                                                               target="_blank"
                                                               class="btn btn-xs btn-outline-primary">
                                                                <i class="ti tabler-printer me-1"></i> {{ __('student.admin.print') }}
                                                            </a>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <x-empty-state
                                        icon="report-off"
                                        color="secondary"
                                        compact
                                        :title="__('student.admin.no_exam_results')"
                                        :description="__('student.admin.no_exam_details')"
                                    />
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                @if($canViewTransport ?? false)
                    <div class="tab-pane fade" id="pane-transport" role="tabpanel">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <h6 class="fw-bold mb-0 text-heading d-flex align-items-center gap-2">
                                <i class="ti tabler-bus text-warning"></i> {{ __('student.admin.transport_bus_pass') }}
                            </h6>
                            <div class="d-flex flex-wrap gap-2">
                                @if($transportAllocation ?? null)
                                    <a href="{{ route('tenant.transport.allocations.pass', $transportAllocation) }}"
                                       target="_blank"
                                       class="btn btn-sm btn-outline-primary rounded-pill">
                                        <i class="ti tabler-printer me-1"></i> {{ __('transport.actions.print_pass') }}
                                    </a>
                                @endif
                                @if($canManageTransport ?? false)
                                    <a href="{{ route('tenant.transport.allocations', ['passenger_type' => 'student']) }}"
                                       class="btn btn-sm btn-outline-warning rounded-pill">
                                        <i class="ti tabler-settings me-1"></i> {{ __('student.admin.manage_allocations') }}
                                    </a>
                                @endif
                            </div>
                        </div>

                        @include('tenant.transport._portal_transport_details', ['allocation' => $transportAllocation ?? null])
                    </div>
                @endif

            </div>
        </div>

    </div>
</div>

@if($canManageStudents)
{{-- Change Status Modal --}}
<div class="modal fade" id="changeStatusModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <form action="{{ route('tenant.students.status', $student) }}" method="POST">
                @csrf
                @method('PATCH')
                <div class="modal-header border-bottom py-3">
                    <h5 class="modal-title fs-6 fw-bold">{{ __('student.admin.change_enrollment_status') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <label class="form-label fw-semibold">{{ __('student.admin.new_status') }}</label>
                    <select name="status" class="form-select">
                        @foreach(['active', 'inactive', 'graduated', 'transferred', 'dropped'] as $k)
                            <option value="{{ $k }}" {{ $student->status === $k ? 'selected' : '' }}>
                                {{ __('student.statuses.' . $k) }}
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted d-block mt-2">
                        {{ __('student.admin.changing_status_help') }}
                    </small>
                </div>
                <div class="modal-footer border-top py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('student.show.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary">{{ __('student.admin.update_status') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Reset Password Modal --}}
<div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <form action="{{ route('tenant.students.reset-password', $student) }}" method="POST">
                @csrf
                <div class="modal-header border-bottom py-3">
                    <h5 class="modal-title fs-6 fw-bold">
                        <i class="ti tabler-key me-1 text-primary"></i> {{ __('student.admin.reset_password') }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-info small mb-3">
                        <i class="ti tabler-info-circle me-1"></i>
                        {{ __('student.admin.leave_blank_password') }}
                        <code class="d-block text-dark mt-1">{{ $defaultStudentPassword }}</code>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold small">{{ __('student.admin.new_custom_password') }} <span class="text-muted fw-normal">{{ __('student.admin.password_optional') }}</span></label>
                        <input type="text" name="password" id="studentResetPassword"
                               class="form-control form-control-sm"
                               placeholder="{{ __('student.admin.password_placeholder') }}"
                               minlength="6">
                        <div class="form-text small">{{ __('student.admin.password_minimum') }}</div>
                    </div>
                </div>
                <div class="modal-footer border-top py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('student.show.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="ti tabler-check me-1"></i> {{ __('student.admin.save_password') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@push('scripts')
<script>
function activateStudentTab(tabId) {
    const tabBtn = document.getElementById(tabId);
    if (!tabBtn || typeof bootstrap === 'undefined' || !bootstrap.Tab) {
        return;
    }
    bootstrap.Tab.getOrCreateInstance(tabBtn).show();
    document.getElementById('studentDetailTabs')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

document.addEventListener('DOMContentLoaded', function () {
    const params = new URLSearchParams(window.location.search);
    const requestedTab = params.get('tab');
    if (requestedTab) {
        activateStudentTab('tab-' + requestedTab);
    }
});
</script>
@endpush
@endsection