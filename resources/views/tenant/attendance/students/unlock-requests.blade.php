@extends('layouts.tenant')

@section('title', 'Attendance Unlock Requests')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <x-hero-banner
        title="Attendance Unlock Requests"
        subtitle="Review staff unlock requests and manage temporary past-date attendance unlocks."
        badge="Attendance Governance"
        badgeIcon="shield-lock"
        gradient="info"
    >
        <x-slot:actions>
            <button type="button"
                    class="btn fw-semibold px-3"
                    style="background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.32); color: #fff; border-radius: .75rem;"
                    data-bs-toggle="modal"
                    data-bs-target="#adminUnlockDateModal">
                <i class="icon-base ti tabler-lock-open me-1"></i> Unlock Date for Staff
            </button>
            <a href="{{ route('tenant.attendance.students.index') }}"
               class="btn fw-semibold px-3"
               style="background: rgba(255,255,255,.24); border: 1px solid rgba(255,255,255,.38); color: #fff; border-radius: .75rem;">
                <i class="icon-base ti tabler-arrow-left me-1"></i> Student Attendance
            </a>
        </x-slot:actions>
    </x-hero-banner>

    @if(session('success'))
        <x-alert color="success" class="mb-4">{{ session('success') }}</x-alert>
    @endif

    @if($errors->any())
        <x-alert color="danger" class="mb-4">{{ $errors->first() }}</x-alert>
    @endif

    {{-- Summary KPIs --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <x-stat-card
                title="Pending Requests"
                :value="$stats['pending']"
                icon="clock-hour-4"
                color="warning"
            />
        </div>
        <div class="col-6 col-md-3">
            <x-stat-card
                title="Active Approved"
                :value="$stats['active_approved']"
                icon="lock-open"
                color="success"
            />
        </div>
        <div class="col-6 col-md-3">
            <x-stat-card
                title="Rejected"
                :value="$stats['rejected']"
                icon="x"
                color="danger"
            />
        </div>
        <div class="col-6 col-md-3">
            <x-stat-card
                title="Active Date Unlocks"
                :value="$stats['active_date_unlocks']"
                icon="calendar-event"
                color="info"
            />
        </div>
    </div>

    {{-- Filters --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('tenant.attendance.students.unlock-requests.index') }}" data-no-loading="true" class="row g-3 align-items-end">
                <div class="col-sm-6 col-md-2">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="status" class="form-select">
                        <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="approved" {{ $status === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="rejected" {{ $status === 'rejected' ? 'selected' : '' }}>Rejected</option>
                        <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All</option>
                    </select>
                </div>
                <div class="col-sm-6 col-md-2">
                    <label class="form-label small fw-semibold">Class</label>
                    <select name="class_id" class="form-select">
                        <option value="">All Classes</option>
                        @foreach($classes as $cls)
                            <option value="{{ $cls->id }}" {{ (int) $classId === (int) $cls->id ? 'selected' : '' }}>
                                {{ $cls->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-md-3">
                    <label class="form-label small fw-semibold">Attendance Date</label>
                    <input type="text"
                           name="date"
                           id="unlockFilterDate"
                           class="form-control"
                           value="{{ $date }}"
                           placeholder="All dates"
                           autocomplete="off">
                </div>
                <div class="col-sm-6 col-md-3">
                    <label class="form-label small fw-semibold">Search Staff / Reason</label>
                    <input type="text" name="search" class="form-control" value="{{ $search }}" placeholder="Name or reason...">
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill text-nowrap">Filter</button>
                    <a href="{{ route('tenant.attendance.students.unlock-requests.index') }}" class="btn btn-outline-secondary text-nowrap" title="Reset filters">
                        Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Staff Unlock Requests Table --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h6 class="mb-0 fw-bold">Staff Unlock Requests</h6>

            @if($unlockRequests->contains(fn ($r) => $r->status === 'pending'))
            <form method="POST" action="{{ route('tenant.attendance.students.unlock-requests.bulk-review') }}" id="bulkReviewForm" data-no-loading="true" class="d-flex flex-wrap align-items-center gap-2">
                @csrf
                <input type="hidden" name="action" id="bulkActionInput" value="">
                <div id="bulkSelectedIdsContainer"></div>
                <select name="duration_hours" class="form-select form-select-sm" style="width: auto;">
                    <option value="12">12h</option>
                    <option value="24" selected>24h</option>
                    <option value="48">48h</option>
                    <option value="72">72h</option>
                </select>
                <button type="button" data-bulk-action="approve" class="btn btn-sm btn-success text-nowrap" id="bulkApproveBtn" disabled>
                    <i class="icon-base ti tabler-check me-1"></i> Approve Selected
                </button>
                <button type="button" data-bulk-action="reject" class="btn btn-sm btn-outline-danger text-nowrap" id="bulkRejectBtn" disabled>
                    <i class="icon-base ti tabler-x me-1"></i> Reject Selected
                </button>
            </form>
            @endif
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 36px;">
                            <input type="checkbox" class="form-check-input" id="selectAllPending">
                        </th>
                        <th>Staff</th>
                        <th>Attendance Date</th>
                        <th>Class / Section</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Reviewed / Expiry</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($unlockRequests as $req)
                    <tr>
                        <td>
                            @if($req->status === 'pending')
                                <input type="checkbox" class="form-check-input pending-request-checkbox" value="{{ $req->id }}">
                            @endif
                        </td>
                        <td>
                            <div class="fw-semibold small">{{ $req->requester?->name ?? 'Staff' }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">Requested {{ $req->created_at?->diffForHumans() }}</div>
                        </td>
                        <td class="small fw-semibold">{{ $req->date->format('d M Y') }}</td>
                        <td class="small">
                            {{ $req->schoolClass?->name ?? 'Class' }}
                            @if($req->section) - {{ $req->section->name }} @endif
                            <div class="text-muted" style="font-size: 0.75rem;">
                                {{ $req->attendance_type === 'subject_wise' ? 'Subject-wise' : 'Class-wise' }}
                                @if($req->period) ({{ $req->period->subject_name ?? 'P'.$req->period->period_number }}) @endif
                            </div>
                        </td>
                        <td class="small" style="max-width: 260px;">{{ $req->reason }}</td>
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
                            @elseif($req->reviewed_at)
                                {{ $req->reviewer?->name ?? 'Admin' }} · {{ $req->reviewed_at->diffForHumans() }}
                            @else
                                —
                            @endif
                            @if($req->admin_remarks)
                                <div class="text-muted" style="font-size: 0.75rem;">{{ $req->admin_remarks }}</div>
                            @endif
                        </td>
                        <td class="text-end">
                            @if($req->status === 'pending')
                                <div class="d-inline-flex gap-1 align-items-center">
                                    <form method="POST" action="{{ route('tenant.attendance.students.unlock-requests.review', $req) }}" class="d-inline-flex gap-1">
                                        @csrf
                                        <input type="hidden" name="action" value="approve">
                                        <select name="duration_hours" class="form-select form-select-sm" style="width: auto;">
                                            <option value="12">12h</option>
                                            <option value="24" selected>24h</option>
                                            <option value="48">48h</option>
                                            <option value="72">72h</option>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-success">Approve</button>
                                    </form>
                                    <form method="POST" action="{{ route('tenant.attendance.students.unlock-requests.review', $req) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="action" value="reject">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Reject</button>
                                    </form>
                                </div>
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="p-0">
                            <x-empty-state
                                icon="shield-lock"
                                title="No unlock requests found"
                                description="No attendance unlock requests match the selected filters."
                                compact
                            />
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($unlockRequests->hasPages())
            <div class="card-footer">{{ $unlockRequests->links() }}</div>
        @endif
    </div>

    {{-- Direct Date Unlocks Table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-bold">Direct Date Unlocks (School-Wide / Class-Wide)</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Scope</th>
                        <th>Reason</th>
                        <th>Unlocked By</th>
                        <th>Status / Expiry</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dateUnlocks as $unlock)
                    @php
                        $isActiveUnlock = $unlock->revoked_at === null && $unlock->expires_at->isFuture();
                    @endphp
                    <tr>
                        <td class="small fw-semibold">{{ $unlock->date->format('d M Y') }}</td>
                        <td class="small">
                            @if($unlock->schoolClass)
                                {{ $unlock->schoolClass->name }}@if($unlock->section) - {{ $unlock->section->name }}@endif
                            @else
                                All Classes
                            @endif
                        </td>
                        <td class="small text-muted">{{ $unlock->reason ?: '—' }}</td>
                        <td class="small">{{ $unlock->unlockedBy?->name ?? 'Admin' }}</td>
                        <td class="small">
                            @if($unlock->revoked_at)
                                <span class="badge bg-label-secondary">Revoked</span>
                            @elseif($unlock->expires_at->isFuture())
                                <span class="badge bg-label-success">Active</span>
                                <span class="text-muted ms-1">Expires {{ $unlock->expires_at->diffForHumans() }}</span>
                            @else
                                <span class="badge bg-label-secondary">Expired</span>
                            @endif
                        </td>
                        <td class="text-end">
                            @if($isActiveUnlock)
                                <form method="POST" action="{{ route('tenant.attendance.students.date-unlocks.revoke', $unlock) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">Revoke</button>
                                </form>
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="p-0">
                            <x-empty-state
                                icon="calendar-off"
                                title="No direct date unlocks"
                                description="Use Unlock Date for Staff above to grant school-wide or class-wide temporary access."
                                compact
                            />
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($dateUnlocks->hasPages())
            <div class="card-footer">{{ $dateUnlocks->links() }}</div>
        @endif
    </div>

</div>

{{-- Admin Direct Unlock Date Modal --}}
<x-modal id="adminUnlockDateModal" title="Unlock Attendance Date for Staff">
    <form method="POST" action="{{ route('tenant.attendance.students.date-unlocks.store') }}" id="adminUnlockDateForm">
        @csrf
        <div class="mb-3">
            <label class="form-label fw-semibold">Date</label>
            <input type="text"
                   name="date"
                   id="unlockModalDate"
                   class="form-control"
                   value="{{ now()->subDay()->toDateString() }}"
                   placeholder="Select date"
                   autocomplete="off"
                   required>
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold">Scope</label>
            <select name="class_id" class="form-select">
                <option value="">All Classes (School-wide)</option>
                @foreach($classes as $cls)
                    <option value="{{ $cls->id }}">{{ $cls->name }} only</option>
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
    </form>
    <x-slot:footer>
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" form="adminUnlockDateForm" class="btn btn-primary fw-semibold">Unlock Date</button>
    </x-slot:footer>
</x-modal>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof flatpickr === 'function') {
        flatpickr('#unlockFilterDate', {
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'D, d M Y',
            defaultDate: @json($date ?: null),
            maxDate: '{{ today()->toDateString() }}',
            allowInput: true,
        });

        flatpickr('#unlockModalDate', {
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'D, d M Y',
            defaultDate: '{{ now()->subDay()->toDateString() }}',
            maxDate: '{{ today()->toDateString() }}',
            allowInput: false,
        });
    }

    const bulkForm = document.getElementById('bulkReviewForm');
    const bulkActionInput = document.getElementById('bulkActionInput');
    const selectAll = document.getElementById('selectAllPending');
    const checkboxes = Array.from(document.querySelectorAll('.pending-request-checkbox'));
    const bulkApproveBtn = document.getElementById('bulkApproveBtn');
    const bulkRejectBtn = document.getElementById('bulkRejectBtn');
    const container = document.getElementById('bulkSelectedIdsContainer');

    function syncBulkSelection() {
        const selected = checkboxes.filter(cb => cb.checked).map(cb => cb.value);
        if (bulkApproveBtn) bulkApproveBtn.disabled = selected.length === 0;
        if (bulkRejectBtn) bulkRejectBtn.disabled = selected.length === 0;
        if (container) {
            container.innerHTML = selected
                .map(id => `<input type="hidden" name="request_ids[]" value="${id}">`)
                .join('');
        }
    }

    selectAll?.addEventListener('change', function () {
        checkboxes.forEach(cb => {
            cb.checked = selectAll.checked;
        });
        syncBulkSelection();
    });

    checkboxes.forEach(cb => cb.addEventListener('change', syncBulkSelection));

    [bulkApproveBtn, bulkRejectBtn].forEach(btn => {
        btn?.addEventListener('click', function () {
            syncBulkSelection();
            if (!bulkForm || !bulkActionInput) return;
            const action = btn.dataset.bulkAction;
            if (!action || checkboxes.filter(cb => cb.checked).length === 0) return;

            bulkActionInput.value = action;
            if (bulkApproveBtn) bulkApproveBtn.disabled = true;
            if (bulkRejectBtn) bulkRejectBtn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Please wait…';
            bulkForm.submit();
        });
    });
});
</script>
@endpush
@endsection
