@extends('layouts.tenant')

@section('title', __('transport.hero.staff_title'))

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
    ])
@endsection

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    <x-hero-banner
        gradient="info"
        :badge="__('transport.hero.badge')"
        badgeIcon="steering-wheel"
        :title="__('transport.hero.staff_title')"
        :subtitle="__('transport.hero.staff_subtitle')"
    >
        <x-slot:actions>
            @if($canManage)
                <button type="button" class="btn fw-semibold px-3"
                        style="background: #fff; color: #0369a1; border-radius: .75rem; border: none;"
                        data-bs-toggle="modal" data-bs-target="#createCrewModal">
                    <i class="ti tabler-plus me-1"></i> {{ __('transport.actions.add_staff') }}
                </button>
            @endif
        </x-slot:actions>
    </x-hero-banner>

    @include('tenant.transport._nav_bar')

    {{-- Filters --}}
    <x-card bordered class="mb-4">
        <form method="GET" action="{{ route('tenant.transport.staff') }}" class="row g-3 align-items-end">
            <div class="col-sm-6 col-md-3">
                <label class="form-label small fw-semibold">Crew Role</label>
                <select name="role" class="form-select">
                    <option value="">All Roles</option>
                    @foreach($roleLabels as $key => $label)
                        <option value="{{ $key }}" {{ $filters['role'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-md-3">
                <label class="form-label small fw-semibold">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    @foreach($statusMeta as $key => $meta)
                        <option value="{{ $key }}" {{ $filters['status'] === $key ? 'selected' : '' }}>{{ $meta['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="ti tabler-filter me-1"></i>{{ __('transport.actions.filter') }}</button>
                <a href="{{ route('tenant.transport.staff') }}" class="btn btn-outline-secondary"><i class="ti tabler-x me-1"></i>{{ __('transport.actions.reset') }}</a>
            </div>
        </form>
    </x-card>

    <div class="card app-card border">
        <div class="card-datatable pt-0">
            <table id="transportStaffTable" class="datatables-basic table table-hover align-middle">
                <thead>
                    <tr>
                        <th></th>
                        <th>Crew Member</th>
                        <th>Role</th>
                        <th>Contact</th>
                        <th>License &amp; Verification</th>
                        <th class="text-center">Assigned Routes</th>
                        <th class="text-center">Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($crew as $member)
                        @php
                            $stMeta = $statusMeta[$member->status] ?? ['label' => ucfirst($member->status), 'color' => 'secondary'];
                            $routesCount = (int) $member->driver_routes_count + (int) $member->attendant_routes_count;
                        @endphp
                        <tr>
                            <td></td>
                            <td>
                                <div class="fw-bold text-heading">{{ $member->displayName() }}</div>
                                <div class="small text-muted">
                                    {{ $member->employee_code ?: 'External Crew' }}
                                    @if($member->staffProfile)
                                        · <span class="badge bg-label-info" style="font-size:.68rem;">Linked Staff</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-label-{{ $member->role === 'driver' ? 'primary' : ($member->role === 'attendant' ? 'info' : 'warning') }}">
                                    {{ $roleLabels[$member->role] ?? ucfirst($member->role) }}
                                </span>
                            </td>
                            <td class="small">
                                <div class="fw-semibold">{{ $member->phone }}</div>
                                @if($member->emergency_phone)
                                    <div class="text-muted">SOS: {{ $member->emergency_phone }}</div>
                                @endif
                            </td>
                            <td class="small">
                                @if($member->license_number)
                                    <div class="font-monospace fw-semibold">{{ $member->license_number }} ({{ $member->license_type ?: 'TR' }})</div>
                                    @if($member->license_expiry_date)
                                        <span class="badge bg-label-{{ $member->isLicenseExpired() ? 'danger' : ($member->isLicenseExpiring() ? 'warning' : 'success') }}" style="font-size:.7rem;">
                                            Exp: {{ $member->license_expiry_date->format('d M Y') }}
                                        </span>
                                    @endif
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                                @if($member->police_verified)
                                    <span class="badge bg-label-success ms-1" style="font-size:.68rem;">Police Verified</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge bg-label-secondary rounded-pill">{{ $routesCount }}</span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-label-{{ $stMeta['color'] }} rounded-pill">{{ $stMeta['label'] }}</span>
                            </td>
                            <td class="text-end text-nowrap">
                                @if($canManage)
                                    <button type="button"
                                            class="btn btn-sm btn-icon btn-outline-warning js-edit-crew-btn"
                                            title="Edit Crew Member"
                                            data-action="{{ route('tenant.transport.staff.update', $member) }}"
                                            data-crew="{{ json_encode($member->only(['staff_profile_id', 'role', 'employee_code', 'name', 'name_hi', 'phone', 'emergency_phone', 'address', 'license_number', 'license_type', 'badge_number', 'police_verified', 'status', 'notes'])) }}"
                                            data-dates="{{ json_encode([
                                                'license_expiry_date' => $member->license_expiry_date?->toDateString(),
                                                'police_verification_date' => $member->police_verification_date?->toDateString(),
                                                'joining_date' => $member->joining_date?->toDateString(),
                                            ]) }}">
                                        <i class="ti tabler-edit"></i>
                                    </button>
                                    <form action="{{ route('tenant.transport.staff.destroy', $member) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Remove {{ $member->name }}?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-icon btn-outline-danger" title="Delete">
                                            <i class="ti tabler-trash"></i>
                                        </button>
                                    </form>
                                @else
                                    <span class="text-muted small">View Only</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@if($canManage)
<div class="modal fade" id="createCrewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="POST" action="{{ route('tenant.transport.staff.store') }}" id="createCrewForm" class="modal-content" novalidate>
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="ti tabler-steering-wheel me-2 text-primary"></i>{{ __('transport.actions.add_staff') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger py-2 px-3 small js-modal-validation-error d-none mb-3" role="alert"></div>
                @include('tenant.transport.partials._staff_form_fields', ['prefix' => 'create_crew_'])
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('transport.actions.cancel') }}</button>
                <button type="submit" class="btn btn-primary"><i class="ti tabler-device-floppy me-1"></i>{{ __('transport.actions.save') }}</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="editCrewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="POST" action="" id="editCrewForm" class="modal-content" novalidate>
            @csrf @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="ti tabler-edit me-2 text-warning"></i>Edit Crew Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger py-2 px-3 small js-modal-validation-error d-none mb-3" role="alert"></div>
                @include('tenant.transport.partials._staff_form_fields', ['prefix' => 'edit_crew_'])
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('transport.actions.cancel') }}</button>
                <button type="submit" class="btn btn-primary"><i class="ti tabler-device-floppy me-1"></i>{{ __('transport.actions.update') }}</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@section('vendor-script')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
    ])
@endsection

@push('scripts')
@include('tenant.transport.partials._datatable_init')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const tableEl = document.getElementById('transportStaffTable');
    if (tableEl) {
        window.initTransportDataTable(tableEl, {
            pageLength: 15,
            lengthMenu: [10, 15, 25, 50, 100],
            order: [[1, 'asc']],
            columnDefs: [
                { targets: 0, className: 'control', orderable: false, searchable: false, responsivePriority: 1 },
                { targets: 7, orderable: false, searchable: false, responsivePriority: 2 }
            ],
            responsive: { details: { type: 'column', target: 0 } },
            language: { searchPlaceholder: 'Search drivers & crew...' }
        });
    }

    window.attachTransportModalValidation(document.getElementById('createCrewForm'));
    window.attachTransportModalValidation(document.getElementById('editCrewForm'));

    // Auto-fill fields when linking an existing School Staff profile
    document.querySelectorAll('.js-staff-profile-link').forEach((select) => {
        select.addEventListener('change', () => {
            const opt = select.options[select.selectedIndex];
            const prefix = select.dataset.prefix;
            if (!opt || !opt.value) return;
            const setVal = (field, value) => {
                const el = document.getElementById(prefix + field);
                if (el && value) el.value = value;
            };
            setVal('name', opt.dataset.name);
            setVal('name_hi', opt.dataset.nameHi);
            setVal('phone', opt.dataset.phone);
            setVal('employee_code', opt.dataset.code);
            if (opt.dataset.license) setVal('license_number', opt.dataset.license);
        });
    });

    const editModalEl = document.getElementById('editCrewModal');
    const editForm = document.getElementById('editCrewForm');

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.js-edit-crew-btn');
        if (!btn || !editModalEl || !editForm) return;
        const data = JSON.parse(btn.dataset.crew || '{}');
        const dates = JSON.parse(btn.dataset.dates || '{}');
        editForm.action = btn.dataset.action;

        Object.entries(data).forEach(([k, val]) => {
            const el = document.getElementById('edit_crew_' + k);
            if (!el) return;
            if (el.type === 'checkbox') el.checked = Boolean(val);
            else el.value = val ?? '';
        });

        Object.entries(dates).forEach(([k, val]) => {
            const el = document.getElementById('edit_crew_' + k);
            if (!el) return;
            if (el._flatpickr) val ? el._flatpickr.setDate(val, true) : el._flatpickr.clear();
            else el.value = val || '';
        });

        bootstrap.Modal.getOrCreateInstance(editModalEl).show();
    });
});
</script>
@endpush
