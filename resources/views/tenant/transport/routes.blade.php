@extends('layouts.tenant')

@section('title', __('transport.hero.routes_title'))

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
    ])
@endsection

@section('content')
@php
    use App\Helpers\Helpers;
    $currency = Helpers::currencySymbol();
@endphp
<div class="container-xxl flex-grow-1 container-p-y">

    <x-hero-banner
        gradient="success"
        :badge="__('transport.hero.badge')"
        badgeIcon="route"
        :title="__('transport.hero.routes_title')"
        :subtitle="__('transport.hero.routes_subtitle')"
    >
        <x-slot:actions>
            @if($canManage)
                <button type="button" class="btn fw-semibold px-3"
                        style="background: #fff; color: #0f766e; border-radius: .75rem; border: none;"
                        data-bs-toggle="modal" data-bs-target="#createRouteModal">
                    <i class="ti tabler-plus me-1"></i> {{ __('transport.actions.add_route') }}
                </button>
            @endif
        </x-slot:actions>
    </x-hero-banner>

    @include('tenant.transport._nav_bar')

    <div class="card app-card border">
        <div class="card-datatable pt-0">
            <table id="routesTable" class="datatables-basic table table-hover align-middle">
                <thead>
                    <tr>
                        <th></th>
                        <th>Route</th>
                        <th>Vehicle &amp; Crew</th>
                        <th>Schedule</th>
                        <th class="text-center">Stops</th>
                        <th class="text-center">Riders / Cap.</th>
                        <th class="text-end">Default Fare</th>
                        <th class="text-center">Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($routes as $route)
                        @php
                            $stMeta = $statusMeta[$route->status] ?? ['label' => ucfirst($route->status), 'color' => 'secondary'];
                            $cap = (int) ($route->vehicle?->seating_capacity ?? 0);
                            $occ = (int) ($route->active_riders_count ?? 0);
                        @endphp
                        <tr>
                            <td></td>
                            <td>
                                <a href="{{ route('tenant.transport.routes.show', $route) }}" class="fw-bold text-heading text-decoration-none">
                                    <span class="badge bg-label-primary me-1">{{ $route->route_code }}</span>
                                    {{ $route->displayName() }}
                                </a>
                                <div class="small text-muted">
                                    {{ $route->start_point ?: 'Start' }} → {{ $route->end_point ?: 'School' }}
                                    @if($route->distance_km) · {{ $route->distance_km }} km @endif
                                </div>
                            </td>
                            <td class="small">
                                <div class="fw-semibold text-heading">{{ $route->vehicle?->vehicle_code ?? 'Unassigned' }} {{ $route->vehicle ? '(' . $route->vehicle->registration_number . ')' : '' }}</div>
                                <div class="text-muted">
                                    Driver: {{ $route->driver?->displayName() ?? '—' }}
                                    @if($route->attendant) · Attendant: {{ $route->attendant->displayName() }} @endif
                                </div>
                            </td>
                            <td class="small text-nowrap">
                                <div><i class="ti tabler-sun text-warning me-1"></i>{{ $route->morning_start_time ?: '—' }}</div>
                                <div><i class="ti tabler-sunset-2 text-info me-1"></i>{{ $route->afternoon_departure_time ?: '—' }}</div>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-label-info rounded-pill">{{ $route->stops_count }}</span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-label-{{ $cap > 0 && $occ >= $cap ? 'danger' : 'success' }} rounded-pill">
                                    {{ $occ }} / {{ $cap ?: '∞' }}
                                </span>
                            </td>
                            <td class="text-end fw-semibold tabular-nums">{{ $currency }}{{ number_format($route->default_monthly_fee, 0) }}/mo</td>
                            <td class="text-center">
                                <span class="badge bg-label-{{ $stMeta['color'] }} rounded-pill">{{ $stMeta['label'] }}</span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('tenant.transport.routes.show', $route) }}" class="btn btn-sm btn-outline-primary rounded-pill px-2" title="Manage Stops">
                                    <i class="ti tabler-map-pin me-1"></i>Stops
                                </a>
                                <a href="{{ route('tenant.transport.routes.manifest', $route) }}" target="_blank" class="btn btn-sm btn-icon btn-outline-secondary" title="Print Manifest">
                                    <i class="ti tabler-printer"></i>
                                </a>
                                @if($canManage)
                                    <button type="button"
                                            class="btn btn-sm btn-icon btn-outline-warning js-edit-route-btn"
                                            title="Edit Route"
                                            data-action="{{ route('tenant.transport.routes.update', $route) }}"
                                            data-route="{{ json_encode($route->only(['route_code', 'name', 'name_hi', 'vehicle_id', 'driver_id', 'attendant_id', 'start_point', 'end_point', 'morning_start_time', 'afternoon_departure_time', 'distance_km', 'default_monthly_fee', 'status', 'description'])) }}">
                                        <i class="ti tabler-edit"></i>
                                    </button>
                                    <form action="{{ route('tenant.transport.routes.destroy', $route) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Delete route {{ $route->route_code }}?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-icon btn-outline-danger" title="Delete">
                                            <i class="ti tabler-trash"></i>
                                        </button>
                                    </form>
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
<div class="modal fade" id="createRouteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="POST" action="{{ route('tenant.transport.routes.store') }}" id="createRouteForm" class="modal-content" novalidate>
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="ti tabler-route me-2 text-primary"></i>{{ __('transport.actions.add_route') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger py-2 px-3 small js-modal-validation-error d-none mb-3" role="alert"></div>
                @include('tenant.transport.partials._route_form_fields', ['prefix' => 'create_route_', 'routeCodeDefault' => $nextRouteCode])
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('transport.actions.cancel') }}</button>
                <button type="submit" class="btn btn-primary"><i class="ti tabler-device-floppy me-1"></i>{{ __('transport.actions.save') }}</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="editRouteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="POST" action="" id="editRouteForm" class="modal-content" novalidate>
            @csrf @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="ti tabler-edit me-2 text-warning"></i>Edit Route</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger py-2 px-3 small js-modal-validation-error d-none mb-3" role="alert"></div>
                @include('tenant.transport.partials._route_form_fields', ['prefix' => 'edit_route_', 'routeCodeDefault' => ''])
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
    const tableEl = document.getElementById('routesTable');
    if (tableEl) {
        window.initTransportDataTable(tableEl, {
            pageLength: 15,
            lengthMenu: [10, 15, 25, 50, 100],
            order: [[1, 'asc']],
            columnDefs: [
                { targets: 0, className: 'control', orderable: false, searchable: false, responsivePriority: 1 },
                { targets: 8, orderable: false, searchable: false, responsivePriority: 2 }
            ],
            responsive: { details: { type: 'column', target: 0 } },
            language: { searchPlaceholder: 'Search routes...' }
        });
    }

    window.attachTransportModalValidation(document.getElementById('createRouteForm'));
    window.attachTransportModalValidation(document.getElementById('editRouteForm'));

    if (typeof flatpickr === 'function') {
        document.querySelectorAll('.js-time-picker').forEach((el) => {
            if (!el._flatpickr) {
                flatpickr(el, { enableTime: true, noCalendar: true, dateFormat: 'H:i', time_24hr: true, allowInput: true });
            }
        });
    }

    const editModalEl = document.getElementById('editRouteModal');
    const editForm = document.getElementById('editRouteForm');

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.js-edit-route-btn');
        if (!btn || !editModalEl || !editForm) return;
        const data = JSON.parse(btn.dataset.route || '{}');
        editForm.action = btn.dataset.action;

        Object.entries(data).forEach(([k, val]) => {
            const el = document.getElementById('edit_route_' + k);
            if (!el) return;
            if (el._flatpickr) {
                val ? el._flatpickr.setDate(val, true) : el._flatpickr.clear();
            } else {
                el.value = val ?? '';
            }
        });

        bootstrap.Modal.getOrCreateInstance(editModalEl).show();
    });
});
</script>
@endpush
