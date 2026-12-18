@extends('layouts.tenant')

@section('title', __('transport.hero.route_detail_title', ['code' => $route->route_code, 'name' => $route->displayName()]))

@section('content')
@php
    use App\Helpers\Helpers;
    $currency = Helpers::currencySymbol();
    $cap = (int) ($route->vehicle?->seating_capacity ?? 0);
    $occ = $route->activeAllocations->count();
@endphp
<div class="container-xxl flex-grow-1 container-p-y">

    <x-hero-banner
        gradient="success"
        :badge="$route->route_code"
        badgeIcon="route"
        :title="$route->displayName()"
        :subtitle="__('transport.hero.route_detail_subtitle')"
    >
        <div class="d-flex flex-wrap gap-2">
            <span class="app-hero-pill" style="text-transform:none;letter-spacing:0;">
                <i class="ti tabler-bus"></i>
                {{ $route->vehicle ? $route->vehicle->vehicle_code . ' (' . $route->vehicle->registration_number . ')' : 'No Vehicle Assigned' }}
            </span>
            <span class="app-hero-pill" style="text-transform:none;letter-spacing:0;">
                <i class="ti tabler-armchair"></i>
                {{ $occ }} / {{ $cap ?: '∞' }} Seats Occupied
            </span>
        </div>

        <x-slot:actions>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('tenant.transport.routes') }}"
                   class="btn fw-semibold px-3"
                   style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                    <i class="ti tabler-arrow-left me-1"></i> Back
                </a>
                <a href="{{ route('tenant.transport.routes.manifest', $route) }}" target="_blank"
                   class="btn fw-semibold px-3"
                   style="background: #fff; color: #0f766e; border-radius: .75rem; border: none;">
                    <i class="ti tabler-printer me-1"></i> {{ __('transport.actions.print_manifest') }}
                </a>
            </div>
        </x-slot:actions>
    </x-hero-banner>

    @include('tenant.transport._nav_bar')

    <div class="row g-4">
        {{-- Stops Management --}}
        <div class="col-12 col-xl-7">
            <x-card title="Ordered Stops &amp; Zone Fares" icon="map-pin" bordered class="h-100">
                <x-slot:actions>
                    @if($canManage)
                        <button type="button" class="btn btn-sm btn-primary rounded-pill" data-bs-toggle="modal" data-bs-target="#addStopModal">
                            <i class="ti tabler-plus me-1"></i> {{ __('transport.actions.add_stop') }}
                        </button>
                    @endif
                </x-slot:actions>

                @if($route->stops->isEmpty())
                    <x-empty-state
                        icon="map-pin-off"
                        color="secondary"
                        compact
                        title="No Stops Added Yet"
                        description="Add boarding stops with pickup/drop timings and stop-wise monthly fares."
                    />
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Stop &amp; Landmark</th>
                                    <th>Morning Pickup</th>
                                    <th>Afternoon Drop</th>
                                    <th class="text-end">Monthly Fee</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($route->stops as $stop)
                                    <tr>
                                        <td><span class="badge bg-label-primary rounded-pill">{{ $stop->sort_order }}</span></td>
                                        <td>
                                            <div class="fw-semibold text-heading">{{ $stop->displayName() }}</div>
                                            @if($stop->landmark)
                                                <div class="small text-muted">{{ $stop->landmark }}</div>
                                            @endif
                                        </td>
                                        <td class="small tabular-nums">{{ $stop->pickup_time ?: '—' }}</td>
                                        <td class="small tabular-nums">{{ $stop->drop_time ?: '—' }}</td>
                                        <td class="text-end fw-semibold tabular-nums">
                                            {{ $currency }}{{ number_format($stop->effectiveFee(), 0) }}
                                        </td>
                                        <td class="text-end text-nowrap">
                                            @if($canManage)
                                                <button type="button"
                                                        class="btn btn-sm btn-icon btn-outline-warning js-edit-stop-btn"
                                                        data-action="{{ route('tenant.transport.stops.update', $stop) }}"
                                                        data-stop="{{ json_encode($stop->only(['name', 'name_hi', 'landmark', 'sort_order', 'pickup_time', 'drop_time', 'distance_km', 'monthly_fee', 'is_active'])) }}">
                                                    <i class="ti tabler-edit"></i>
                                                </button>
                                                <form action="{{ route('tenant.transport.stops.destroy', $stop) }}" method="POST" class="d-inline"
                                                      onsubmit="return confirm('Delete stop {{ $stop->name }}?');">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-icon btn-outline-danger">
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
                @endif
            </x-card>
        </div>

        {{-- Crew & Commuters Summary --}}
        <div class="col-12 col-xl-5 d-flex flex-column gap-4">
            <x-card title="Assigned Crew &amp; Schedule" icon="steering-wheel" bordered>
                <div class="row g-3 small">
                    <div class="col-6">
                        <div class="text-muted text-uppercase fw-semibold" style="font-size:.7rem;">Driver</div>
                        <div class="fw-bold text-heading mt-1">{{ $route->driver?->displayName() ?? 'Unassigned' }}</div>
                        <div class="text-muted">{{ $route->driver?->phone ?? '—' }}</div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted text-uppercase fw-semibold" style="font-size:.7rem;">Attendant / Helper</div>
                        <div class="fw-bold text-heading mt-1">{{ $route->attendant?->displayName() ?? 'Unassigned' }}</div>
                        <div class="text-muted">{{ $route->attendant?->phone ?? '—' }}</div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted text-uppercase fw-semibold" style="font-size:.7rem;">Morning Start</div>
                        <div class="fw-semibold text-heading mt-1">{{ $route->morning_start_time ?: '—' }}</div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted text-uppercase fw-semibold" style="font-size:.7rem;">Afternoon Departure</div>
                        <div class="fw-semibold text-heading mt-1">{{ $route->afternoon_departure_time ?: '—' }}</div>
                    </div>
                </div>
            </x-card>

            <x-card title="Assigned Commuters ({{ $occ }})" icon="users" bordered>
                <x-slot:actions>
                    <a href="{{ route('tenant.transport.allocations', ['route_id' => $route->id]) }}" class="small fw-semibold text-primary text-decoration-none">
                        Manage All
                    </a>
                </x-slot:actions>
                @if($route->activeAllocations->isEmpty())
                    <x-empty-state icon="user-off" color="secondary" compact title="No Commuters Assigned" />
                @else
                    <div class="table-responsive" style="max-height: 360px;">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Passenger</th>
                                    <th>Stop</th>
                                    <th>Pass</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($route->activeAllocations as $alloc)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold small text-heading">{{ $alloc->passengerName() }}</div>
                                            <div class="small text-muted">{{ $alloc->passengerContext() }}</div>
                                        </td>
                                        <td class="small">{{ $alloc->pickupStop?->displayName() ?? '—' }}</td>
                                        <td><span class="badge bg-label-primary font-monospace">{{ $alloc->pass_number }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </div>
    </div>
</div>

@if($canManage)
<div class="modal fade" id="addStopModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('tenant.transport.routes.stops.store', $route) }}" id="addStopForm" class="modal-content" novalidate>
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="ti tabler-map-pin-plus me-2 text-primary"></i>{{ __('transport.actions.add_stop') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger py-2 px-3 small js-modal-validation-error d-none mb-3" role="alert"></div>
                @include('tenant.transport.partials._stop_form_fields', ['prefix' => 'create_stop_', 'defaultFee' => $route->default_monthly_fee, 'defaultOrder' => ($route->stops->max('sort_order') ?? 0) + 1])
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('transport.actions.cancel') }}</button>
                <button type="submit" class="btn btn-primary">{{ __('transport.actions.save') }}</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="editStopModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="" id="editStopForm" class="modal-content" novalidate>
            @csrf @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="ti tabler-edit me-2 text-warning"></i>Edit Stop</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger py-2 px-3 small js-modal-validation-error d-none mb-3" role="alert"></div>
                @include('tenant.transport.partials._stop_form_fields', ['prefix' => 'edit_stop_', 'defaultFee' => $route->default_monthly_fee, 'defaultOrder' => 1])
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('transport.actions.cancel') }}</button>
                <button type="submit" class="btn btn-primary">{{ __('transport.actions.update') }}</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
@include('tenant.transport.partials._datatable_init')
<script>
document.addEventListener('DOMContentLoaded', () => {
    window.attachTransportModalValidation(document.getElementById('addStopForm'));
    window.attachTransportModalValidation(document.getElementById('editStopForm'));
    if (typeof flatpickr === 'function') {
        document.querySelectorAll('.js-time-picker').forEach((el) => {
            if (!el._flatpickr) {
                flatpickr(el, { enableTime: true, noCalendar: true, dateFormat: 'H:i', time_24hr: true, allowInput: true });
            }
        });
    }

    const editModalEl = document.getElementById('editStopModal');
    const editForm = document.getElementById('editStopForm');
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.js-edit-stop-btn');
        if (!btn || !editModalEl || !editForm) return;
        const data = JSON.parse(btn.dataset.stop || '{}');
        editForm.action = btn.dataset.action;

        Object.entries(data).forEach(([k, val]) => {
            const el = document.getElementById('edit_stop_' + k);
            if (!el) return;
            if (el.type === 'checkbox') el.checked = Boolean(val);
            else if (el._flatpickr) val ? el._flatpickr.setDate(val, true) : el._flatpickr.clear();
            else el.value = val ?? '';
        });

        bootstrap.Modal.getOrCreateInstance(editModalEl).show();
    });
});
</script>
@endpush
