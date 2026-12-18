@extends('layouts.tenant')

@section('title', __('transport.hero.vehicles_title'))

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
    ])
@endsection

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    <x-hero-banner
        gradient="primary"
        :badge="__('transport.hero.badge')"
        badgeIcon="bus"
        :title="__('transport.hero.vehicles_title')"
        :subtitle="__('transport.hero.vehicles_subtitle')"
    >
        <x-slot:actions>
            @if($canManage)
                <button type="button" class="btn fw-semibold px-3"
                        style="background: #fff; color: #4338ca; border-radius: .75rem; border: none;"
                        data-bs-toggle="modal" data-bs-target="#createVehicleModal">
                    <i class="ti tabler-plus me-1"></i> {{ __('transport.actions.add_vehicle') }}
                </button>
            @endif
        </x-slot:actions>
    </x-hero-banner>

    @include('tenant.transport._nav_bar')

    {{-- Filters --}}
    <x-card bordered class="mb-4">
        <form method="GET" action="{{ route('tenant.transport.vehicles') }}" class="row g-3 align-items-end">
            <div class="col-sm-6 col-md-3">
                <label class="form-label small fw-semibold">Vehicle Type</label>
                <select name="vehicle_type" class="form-select">
                    <option value="">All Types</option>
                    @foreach($vehicleTypes as $key => $label)
                        <option value="{{ $key }}" {{ $filters['type'] === $key ? 'selected' : '' }}>{{ $label }}</option>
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
                <button type="submit" class="btn btn-primary">
                    <i class="ti tabler-filter me-1"></i> {{ __('transport.actions.filter') }}
                </button>
                <a href="{{ route('tenant.transport.vehicles') }}" class="btn btn-outline-secondary">
                    <i class="ti tabler-x me-1"></i> {{ __('transport.actions.reset') }}
                </a>
            </div>
        </form>
    </x-card>

    {{-- Fleet DataTable --}}
    <div class="card app-card border">
        <div class="card-datatable pt-0">
            <table id="vehiclesTable" class="datatables-basic table table-hover align-middle">
                <thead>
                    <tr>
                        <th></th>
                        <th>Vehicle</th>
                        <th>Type &amp; Fuel</th>
                        <th class="text-center">Capacity</th>
                        <th>Odometer</th>
                        <th>Compliance &amp; Safety</th>
                        <th class="text-center">Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($vehicles as $v)
                        @php
                            $issues = $v->complianceIssues(30);
                            $expiredCount = collect($issues)->where('state', 'expired')->count();
                            $expiringCount = collect($issues)->where('state', 'expiring')->count();
                            $stMeta = $statusMeta[$v->status] ?? ['label' => ucfirst($v->status), 'color' => 'secondary'];
                        @endphp
                        <tr>
                            <td></td>
                            <td>
                                <div class="fw-bold text-heading">
                                    <span class="badge bg-label-primary me-1">{{ $v->vehicle_code }}</span>
                                    {{ $v->registration_number }}
                                </div>
                                <div class="small text-muted">{{ $v->name ?: ($v->make_model ?: '—') }}</div>
                            </td>
                            <td>
                                <span class="fw-semibold small text-heading">{{ $vehicleTypes[$v->vehicle_type] ?? ucfirst($v->vehicle_type) }}</span>
                                <div class="small text-muted text-uppercase">{{ $fuelTypes[$v->fuel_type] ?? $v->fuel_type }}</div>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-label-info rounded-pill">{{ $v->seating_capacity }} seats</span>
                                <div class="small text-muted mt-1">{{ $v->routes_count }} {{ Str::plural('route', $v->routes_count) }}</div>
                            </td>
                            <td class="small tabular-nums">
                                <div class="fw-semibold">{{ number_format($v->current_odometer) }} km</div>
                                @if($v->gps_device_id)
                                    <span class="badge bg-label-success" style="font-size:.68rem;"><i class="ti tabler-gps me-1"></i>GPS</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1 mb-1">
                                    @if($expiredCount > 0)
                                        <span class="badge bg-danger rounded-pill">{{ $expiredCount }} Expired</span>
                                    @elseif($expiringCount > 0)
                                        <span class="badge bg-warning rounded-pill">{{ $expiringCount }} Expiring</span>
                                    @else
                                        <span class="badge bg-label-success rounded-pill">Compliant</span>
                                    @endif
                                    @if($v->has_cctv)<span class="badge bg-label-secondary" style="font-size:.68rem;">CCTV</span>@endif
                                    @if($v->has_speed_governor)<span class="badge bg-label-secondary" style="font-size:.68rem;">Gov</span>@endif
                                </div>
                                <div class="small text-muted">
                                    Ins: {{ $v->insurance_expiry_date ? $v->insurance_expiry_date->format('d M Y') : '—' }}
                                    · PUC: {{ $v->pollution_expiry_date ? $v->pollution_expiry_date->format('d M Y') : '—' }}
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-label-{{ $stMeta['color'] }} rounded-pill">{{ $stMeta['label'] }}</span>
                            </td>
                            <td class="text-end text-nowrap">
                                @if($canManage)
                                    <button type="button"
                                            class="btn btn-sm btn-icon btn-outline-warning js-edit-vehicle-btn"
                                            title="Edit Vehicle"
                                            data-action="{{ route('tenant.transport.vehicles.update', $v) }}"
                                            data-vehicle="{{ json_encode($v->only(['vehicle_code', 'registration_number', 'name', 'vehicle_type', 'make_model', 'seating_capacity', 'fuel_type', 'current_odometer', 'gps_device_id', 'gps_tracking_url', 'insurance_provider', 'insurance_policy_number', 'status', 'notes', 'has_cctv', 'has_first_aid', 'has_fire_extinguisher', 'has_speed_governor'])) }}"
                                            data-dates="{{ json_encode([
                                                'insurance_expiry_date' => $v->insurance_expiry_date?->toDateString(),
                                                'fitness_expiry_date' => $v->fitness_expiry_date?->toDateString(),
                                                'pollution_expiry_date' => $v->pollution_expiry_date?->toDateString(),
                                                'permit_expiry_date' => $v->permit_expiry_date?->toDateString(),
                                                'road_tax_expiry_date' => $v->road_tax_expiry_date?->toDateString(),
                                            ]) }}">
                                        <i class="ti tabler-edit"></i>
                                    </button>
                                    <form action="{{ route('tenant.transport.vehicles.destroy', $v) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Delete vehicle {{ $v->vehicle_code }}?');">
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
{{-- Create Vehicle Modal --}}
<div class="modal fade" id="createVehicleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="POST" action="{{ route('tenant.transport.vehicles.store') }}" id="createVehicleForm" class="modal-content" novalidate>
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="ti tabler-bus me-2 text-primary"></i>{{ __('transport.actions.add_vehicle') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger py-2 px-3 small js-modal-validation-error d-none mb-3" role="alert"></div>
                @include('tenant.transport.partials._vehicle_form_fields', ['prefix' => 'create_', 'vehicleCodeDefault' => $nextVehicleCode])
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('transport.actions.cancel') }}</button>
                <button type="submit" class="btn btn-primary"><i class="ti tabler-device-floppy me-1"></i>{{ __('transport.actions.save') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- Edit Vehicle Modal --}}
<div class="modal fade" id="editVehicleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="POST" action="" id="editVehicleForm" class="modal-content" novalidate>
            @csrf @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="ti tabler-edit me-2 text-warning"></i>Edit Vehicle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger py-2 px-3 small js-modal-validation-error d-none mb-3" role="alert"></div>
                @include('tenant.transport.partials._vehicle_form_fields', ['prefix' => 'edit_', 'vehicleCodeDefault' => ''])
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
    const tableEl = document.getElementById('vehiclesTable');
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
            language: { searchPlaceholder: 'Search vehicles...' }
        });
    }

    const editModalEl = document.getElementById('editVehicleModal');
    const editForm = document.getElementById('editVehicleForm');
    window.attachTransportModalValidation(document.getElementById('createVehicleForm'));
    window.attachTransportModalValidation(editForm);
    const setField = (id, val) => {
        const el = document.getElementById(id);
        if (!el) return;
        if (el.type === 'checkbox') {
            el.checked = Boolean(val);
        } else {
            el.value = val ?? '';
        }
    };
    const setDateField = (id, val) => {
        const el = document.getElementById(id);
        if (!el) return;
        if (el._flatpickr) {
            val ? el._flatpickr.setDate(val, true) : el._flatpickr.clear();
        } else {
            el.value = val || '';
        }
    };

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.js-edit-vehicle-btn');
        if (!btn || !editModalEl || !editForm) return;
        const data = JSON.parse(btn.dataset.vehicle || '{}');
        const dates = JSON.parse(btn.dataset.dates || '{}');
        editForm.action = btn.dataset.action;

        Object.entries(data).forEach(([k, val]) => setField('edit_' + k, val));
        Object.entries(dates).forEach(([k, val]) => setDateField('edit_' + k, val));

        bootstrap.Modal.getOrCreateInstance(editModalEl).show();
    });
});
</script>
@endpush
