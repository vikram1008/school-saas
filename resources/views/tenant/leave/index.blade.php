@extends('layouts.tenant')

@section('title', __('leave.index.title'))

@section('content')
@php
    $isStudentPortal = auth('tenant')->user()?->isStudent() && isset($studentProfile) && $studentProfile;
@endphp
<div class="{{ $isStudentPortal ? 'stu-portal' : '' }}">

    @if($isStudentPortal)
        @include('tenant.students.partials.portal-header', ['student' => $studentProfile, 'activeYear' => $activeYear ?? null])

        <div class="card stu-card mb-4">
            <div class="card-body py-3 px-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                <div>
                    <h5 class="mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                        <i class="icon-base ti tabler-calendar-off text-primary fs-4"></i>
                        <span>{{ __('leave.index.my_applications') }}</span>
                    </h5>
                    <p class="mb-0 text-muted small">{{ __('leave.index.description_student') }}</p>
                </div>
                <a href="{{ route('tenant.leave.create') }}" class="btn btn-primary rounded-pill px-4 flex-shrink-0 shadow-sm">
                    <i class="icon-base ti tabler-plus me-1"></i> {{ __('leave.index.apply') }}
                </a>
            </div>
        </div>
    @else
        {{-- Hero Banner --}}
        <div class="card mb-4" style="background: linear-gradient(135deg, #e14f82 0%, #f06292 55%, #f48fb1 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
            <span style="position: absolute; width: 240px; height: 240px; border-radius: 50%; background: rgba(255,255,255,.1); top: -60px; right: -50px; pointer-events: none;"></span>
            <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.07); bottom: -35px; left: 40px; pointer-events: none;"></span>
            <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                    <div>
                        <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                            <i class="ti tabler-calendar-off" style="font-size:.85rem;"></i>
                            {{ __('leave.index.title') }}
                        </span>
                        <h4 class="mb-1" style="color:#fff; font-weight:700;">
                            @if($role === 'admin') {{ __('leave.index.title') }}
                            @elseif($role === 'staff') {{ __('leave.index.my_leave') }}
                            @elseif($role === 'parent') {{ __('leave.index.child_applications') }}
                            @else {{ __('leave.index.my_applications') }}
                            @endif
                        </h4>
                        <p class="mb-0" style="color:rgba(255,255,255,.85);">
                            @if($role === 'admin') {{ __('leave.index.description_admin') }}
                            @elseif($role === 'staff') {{ __('leave.index.description_staff') }}
                            @elseif($role === 'parent') {{ __('leave.index.description_parent') }}
                            @else {{ __('leave.index.description_student') }}
                            @endif
                        </p>
                    </div>
                    <a href="{{ route('tenant.leave.create') }}"
                       class="btn fw-bold px-4 flex-shrink-0"
                       style="background: #fff; color: #e14f82; border-radius: .75rem; border: none;">
                        <i class="ti tabler-plus me-1"></i> {{ __('leave.index.apply') }}
                    </a>
                </div>
            </div>
        </div>
    @endif

    {{-- Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible mb-4">
            <i class="icon-base ti tabler-circle-check me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('leave.create.close') }}"></button>
        </div>
    @endif
    @if($errors->has('error'))
        <div class="alert alert-danger alert-dismissible mb-4">
            <i class="icon-base ti tabler-alert-circle me-2"></i>{{ $errors->first('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('leave.create.close') }}"></button>
        </div>
    @endif

    {{-- Stats Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card h-100 {{ $isStudentPortal ? 'stu-kpi-card' : 'border-0 shadow-sm' }}">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-primary">
                                <i class="icon-base ti tabler-clipboard-list"></i>
                            </span>
                        </div>
                        <span class="badge bg-label-primary">{{ __('leave.index.total') }}</span>
                    </div>
                    <h3 class="fw-bold mb-0">{{ $stats['total'] }}</h3>
                    <p class="text-muted small mb-0">{{ __('leave.index.total_applications') }}</p>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100 {{ $isStudentPortal ? 'stu-kpi-card' : 'border-0 shadow-sm' }}">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-warning">
                                <i class="icon-base ti tabler-clock-hour-4"></i>
                            </span>
                        </div>
                        <span class="badge bg-label-warning">{{ __('leave.index.pending') }}</span>
                    </div>
                    <h3 class="fw-bold mb-0">{{ $stats['pending'] }}</h3>
                    <p class="text-muted small mb-0">{{ __('leave.index.awaiting_approval') }}</p>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100 {{ $isStudentPortal ? 'stu-kpi-card' : 'border-0 shadow-sm' }}">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-success">
                                <i class="icon-base ti tabler-calendar-check"></i>
                            </span>
                        </div>
                        <span class="badge bg-label-success">{{ __('leave.index.approved') }}</span>
                    </div>
                    <h3 class="fw-bold mb-0">{{ $stats['approved'] }}</h3>
                    <p class="text-muted small mb-0">{{ __('leave.index.approved') }}</p>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100 {{ $isStudentPortal ? 'stu-kpi-card' : 'border-0 shadow-sm' }}">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-danger">
                                <i class="icon-base ti tabler-calendar-x"></i>
                            </span>
                        </div>
                        <span class="badge bg-label-danger">{{ __('leave.index.rejected') }}</span>
                    </div>
                    <h3 class="fw-bold mb-0">{{ $stats['rejected'] }}</h3>
                    <p class="text-muted small mb-0">{{ __('leave.index.rejected') }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════ --}}
    {{-- ADMIN VIEW --}}
    {{-- ══════════════════════════════════════════════════════════════ --}}
    @if($role === 'admin')
        {{-- Filters --}}
        <div class="card mb-4 border-0 shadow-sm">
            <div class="card-body">
                <form method="GET" action="{{ route('tenant.leave.index') }}" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">{{ __('leave.index.status') }}</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="">{{ __('leave.index.all_statuses') }}</option>
                            <option value="pending"   @selected(request('status') === 'pending')>{{ __('leave.status.pending') }}</option>
                            <option value="approved"  @selected(request('status') === 'approved')>{{ __('leave.status.approved') }}</option>
                            <option value="rejected"  @selected(request('status') === 'rejected')>{{ __('leave.status.rejected') }}</option>
                            <option value="cancelled" @selected(request('status') === 'cancelled')>{{ __('leave.status.cancelled') }}</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">{{ __('leave.index.applicant_type') }}</label>
                        <select name="applicant_type" class="form-select form-select-sm">
                            <option value="">{{ __('leave.index.all') }}</option>
                            <option value="student" @selected(request('applicant_type') === 'student')>{{ __('leave.index.students') }}</option>
                            <option value="staff"   @selected(request('applicant_type') === 'staff')>{{ __('leave.index.staff') }}</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">{{ __('leave.index.leave_type') }}</label>
                        <select name="type" class="form-select form-select-sm">
                            <option value="">{{ __('leave.index.all_types') }}</option>
                            @foreach($leaveTypes as $lt)
                                <option value="{{ $lt->id }}" @selected(request('type') == $lt->id)>{{ $lt->localized('name') }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm flex-fill">
                                <i class="icon-base ti tabler-filter me-1"></i>{{ __('leave.index.filter') }}
                            </button>
                            <a href="{{ route('tenant.leave.index') }}" class="btn btn-outline-secondary btn-sm">
                                <i class="icon-base ti tabler-x"></i>
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- All Leaves Table --}}
        <div class="card border-0 shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center border-0 bg-transparent">
                <h5 class="mb-0"><i class="icon-base ti tabler-list me-2 text-primary"></i>{{ __('leave.index.all_applications') }}</h5>
                <span class="badge bg-label-primary">{{ $leaves->total() }} {{ __('leave.index.total') }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>{{ __('leave.index.applicant') }}</th>
                            <th>{{ __('leave.index.leave_type') }}</th>
                            <th>{{ __('leave.index.duration') }}</th>
                            <th>{{ __('leave.index.days') }}</th>
                            <th>{{ __('leave.index.applied_on') }}</th>
                            <th class="text-center">{{ __('leave.index.status') }}</th>
                            <th class="text-center">{{ __('leave.index.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($leaves as $leave)
                            <tr>
                                <td><small class="text-muted">#{{ $leave->id }}</small></td>
                                <td>
                                    @if($leave->applicant_type === 'student')
                                        @php $p = $leave->studentProfile; @endphp
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="avatar avatar-sm">
                                                <span class="avatar-initial rounded-circle bg-label-info">
                                                    {{ strtoupper(substr($p?->first_name ?? 'S', 0, 1)) }}
                                                </span>
                                            </div>
                                            <div>
                                                <p class="fw-semibold mb-0 small">{{ $p?->full_name ?? '—' }}</p>
                                                <p class="text-muted mb-0" style="font-size:11px">
                                                    {{ __('leave.index.student') }} · {{ $p?->class?->name }} {{ $p?->section?->name }}
                                                    @if($leave->applied_by_parent)
                                                        <span class="badge bg-label-secondary ms-1" style="font-size:10px">{{ __('leave.index.by_parent') }}</span>
                                                    @else
                                                        <span class="badge bg-label-info ms-1" style="font-size:10px">{{ __('leave.index.by_student') }}</span>
                                                    @endif
                                                </p>
                                            </div>
                                        </div>
                                    @else
                                        @php $p = $leave->staffProfile; @endphp
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="avatar avatar-sm">
                                                <span class="avatar-initial rounded-circle bg-label-warning">
                                                    {{ strtoupper(substr($p?->first_name ?? 'S', 0, 1)) }}
                                                </span>
                                            </div>
                                            <div>
                                                <p class="fw-semibold mb-0 small">{{ $p?->full_name ?? '—' }}</p>
                                                <p class="text-muted mb-0" style="font-size:11px">{{ __('leave.index.staff') }} · {{ $p?->designation ?? '—' }}</p>
                                            </div>
                                        </div>
                                    @endif
                                </td>
                                <td><span class="badge bg-label-primary">{{ $leave->leaveType?->localized('name') }}</span></td>
                                <td class="small">
                                    {{ $leave->from_date->format('d M Y') }}<br>
                                    <span class="text-muted">{{ __('leave.table.to') }} {{ $leave->to_date->format('d M Y') }}</span>
                                </td>
                                <td><span class="fw-bold">{{ $leave->total_days }}</span><small class="text-muted"> {{ trans_choice('leave.days', $leave->total_days, ['count' => $leave->total_days]) }}</small></td>
                                <td class="small text-muted">{{ $leave->created_at->format('d M Y') }}</td>
                                <td class="text-center">
                                    <span class="badge bg-label-{{ $leave->statusColor() }}">{{ $leave->statusLabel() }}</span>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center gap-1">
                                        <a href="{{ route('tenant.leave.show', $leave) }}" class="btn btn-sm btn-icon btn-outline-primary" title="{{ __('leave.index.view') }}">
                                            <i class="icon-base ti tabler-eye"></i>
                                        </a>
                                        @if($leave->isPending())
                                            <form method="POST" action="{{ route('tenant.leave.approve', $leave) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-icon btn-outline-success" title="{{ __('leave.index.approve') }}"
                                                    data-swal-confirm data-message="{{ __('leave.index.approve') }}?">
                                                    <i class="icon-base ti tabler-check"></i>
                                                </button>
                                            </form>
                                            <button type="button" class="btn btn-sm btn-icon btn-outline-danger" title="{{ __('leave.index.reject') }}"
                                                data-bs-toggle="modal" data-bs-target="#rejectModal{{ $leave->id }}">
                                                <i class="icon-base ti tabler-x"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>

                            {{-- Reject Modal --}}
                            @if($leave->isPending())
                            <div class="modal fade" id="rejectModal{{ $leave->id }}" tabindex="-1">
                                <div class="modal-dialog modal-sm">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">{{ __('leave.index.reject_leave') }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST" action="{{ route('tenant.leave.reject', $leave) }}">
                                            @csrf
                                            <div class="modal-body">
                                                <label class="form-label">{{ __('leave.index.rejection_reason') }} <span class="text-danger">*</span></label>
                                                <textarea name="rejection_reason" class="form-control" rows="3" required
                                                    placeholder="{{ __('leave.index.rejection_placeholder') }}"></textarea>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">{{ __('leave.index.cancel') }}</button>
                                                <button type="submit" class="btn btn-danger btn-sm">{{ __('leave.index.reject') }}</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            @endif
                        @empty
                            <tr>
                                <td colspan="8" class="p-0">
                                    @php $hasLeaveFilters = request('status') || request('applicant_type') || request('type'); @endphp
                                    <x-empty-state
                                        icon="calendar-off"
                                        color="secondary"
                                        :title="__('leave.index.no_applications')"
                                        :description="$hasLeaveFilters
                                            ? __('leave.index.no_filtered_applications')
                                            : __('leave.index.no_applications_description')"
                                    >
                                        <x-slot:action>
                                            @if($hasLeaveFilters)
                                                <x-button href="{{ route('tenant.leave.index') }}" variant="outline-secondary" size="sm" icon="x" class="rounded-pill px-4">
                                                    {{ __('leave.index.clear_filters') }}
                                                </x-button>
                                            @else
                                                <x-button href="{{ route('tenant.leave.create') }}" variant="primary" size="sm" icon="plus" class="rounded-pill px-4">
                                                    {{ __('leave.index.apply') }}
                                                </x-button>
                                            @endif
                                        </x-slot:action>
                                    </x-empty-state>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($leaves->hasPages())
                <div class="card-footer border-0 bg-transparent">
                    {{ $leaves->links() }}
                </div>
            @endif
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════ --}}
    {{-- STAFF VIEW --}}
    {{-- ══════════════════════════════════════════════════════════════ --}}
    @if($role === 'staff')
        @if($pendingStudentLeaves->isNotEmpty())
        {{-- Pending approvals section --}}
        <div class="card mb-4 border-0 shadow-sm border-start border-warning" style="border-left: 4px solid #ff9f43 !important;">
            <div class="card-header d-flex justify-content-between align-items-center border-0 bg-transparent">
                <h5 class="mb-0 text-warning">
                    <i class="icon-base ti tabler-clock-exclamation me-2"></i>
                    {{ __('leave.index.pending_approvals', ['count' => $pendingStudentLeaves->count()]) }}
                </h5>
                <span class="badge bg-warning text-dark">{{ __('leave.index.requires_action') }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('leave.index.student') }}</th>
                            <th>{{ __('leave.index.leave_type') }}</th>
                            <th>{{ __('leave.index.duration') }}</th>
                            <th>{{ __('leave.index.days') }}</th>
                            <th>{{ __('leave.index.reason') }}</th>
                            <th class="text-center">{{ __('leave.index.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pendingStudentLeaves as $leave)
                            <tr>
                                <td>
                                    <p class="fw-semibold mb-0 small">{{ $leave->studentProfile?->full_name }}</p>
                                    <p class="text-muted mb-0" style="font-size:11px">
                                        {{ $leave->studentProfile?->class?->name }} {{ $leave->studentProfile?->section?->name }}
                                        @if($leave->applied_by_parent)
                                            · <span class="text-muted">{{ __('leave.index.by_parent') }}</span>
                                        @else
                                            · <span class="text-info">{{ __('leave.index.by_student') }}</span>
                                        @endif
                                    </p>
                                </td>
                                <td><span class="badge bg-label-primary">{{ $leave->leaveType?->localized('name') }}</span></td>
                                <td class="small">
                                    {{ $leave->from_date->format('d M') }} – {{ $leave->to_date->format('d M Y') }}
                                </td>
                                <td><strong>{{ $leave->total_days }}</strong> <small class="text-muted">{{ trans_choice('leave.days', $leave->total_days, ['count' => $leave->total_days]) }}</small></td>
                                <td class="small text-muted">{{ Str::limit($leave->reason, 50) }}</td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center gap-1">
                                        <a href="{{ route('tenant.leave.show', $leave) }}" class="btn btn-sm btn-icon btn-outline-primary" title="{{ __('leave.index.view') }}">
                                            <i class="icon-base ti tabler-eye"></i>
                                        </a>
                                        <form method="POST" action="{{ route('tenant.leave.approve', $leave) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-icon btn-outline-success" title="{{ __('leave.index.approve') }}"
                                                data-swal-confirm data-message="{{ __('leave.index.approve') }}: {{ $leave->studentProfile?->first_name }}?">
                                                <i class="icon-base ti tabler-check"></i>
                                            </button>
                                        </form>
                                        <button type="button" class="btn btn-sm btn-icon btn-outline-danger" title="{{ __('leave.index.reject') }}"
                                            data-bs-toggle="modal" data-bs-target="#staffRejectModal{{ $leave->id }}">
                                            <i class="icon-base ti tabler-x"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            {{-- Reject Modal --}}
                            <div class="modal fade" id="staffRejectModal{{ $leave->id }}" tabindex="-1">
                                <div class="modal-dialog modal-sm">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">{{ __('leave.index.reject_leave') }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST" action="{{ route('tenant.leave.reject', $leave) }}">
                                            @csrf
                                            <div class="modal-body">
                                                <p class="small text-muted mb-2">{{ __('leave.index.rejecting_for') }} <strong>{{ $leave->studentProfile?->first_name }}</strong></p>
                                                <label class="form-label small">{{ __('leave.index.reason') }} <span class="text-danger">*</span></label>
                                                <textarea name="rejection_reason" class="form-control" rows="3" required></textarea>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">{{ __('leave.index.cancel') }}</button>
                                                <button type="submit" class="btn btn-danger btn-sm">{{ __('leave.index.reject') }}</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- My Leave History --}}
        <div class="card border-0 shadow-sm">
            <div class="card-header border-0 bg-transparent">
                <h5 class="mb-0"><i class="icon-base ti tabler-history me-2 text-primary"></i>{{ __('leave.index.my_history') }}</h5>
            </div>
            @include('tenant.leave._leave_table', ['leaves' => $myLeaves, 'showApprover' => true, 'showCancelBtn' => true])
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════ --}}
    {{-- PARENT / STUDENT VIEW --}}
    {{-- ══════════════════════════════════════════════════════════════ --}}
    @if($role === 'parent' || $role === 'student')
        <div class="card {{ $isStudentPortal ? 'stu-card overflow-hidden' : 'border-0 shadow-sm' }}">
            <div class="card-header border-bottom bg-transparent py-3 px-4">
                <h5 class="mb-0 fw-bold text-heading">
                    <i class="icon-base ti tabler-history me-2 text-primary"></i>
                    {{ $role === 'parent' ? __('leave.index.leave_applications') : __('leave.index.my_history') }}
                </h5>
            </div>
            @include('tenant.leave._leave_table', ['leaves' => $leaves, 'showApprover' => true, 'showCancelBtn' => true])
        </div>
    @endif

</div>
@endsection
