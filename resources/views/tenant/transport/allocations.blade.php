@extends('layouts.tenant')

@section('title', __('transport.hero.allocations_title'))

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
    ])
@endsection

@section('page-style')
<style>
    .tr-passenger-picker {
        position: relative;
    }

    .tr-passenger-dropdown {
        position: absolute;
        top: calc(100% + 4px);
        left: 0;
        right: 0;
        z-index: 1090;
        display: none;
        max-height: 240px;
        overflow-y: auto;
        background-color: var(--bs-paper-bg, var(--bs-body-bg, #ffffff)) !important;
        border: 1px solid var(--bs-border-color, #dbdade);
        border-radius: 0.5rem;
        box-shadow: 0 0.5rem 1.5rem rgba(15, 23, 42, 0.18);
    }

    .tr-passenger-dropdown .list-group-item {
        background-color: var(--bs-paper-bg, var(--bs-body-bg, #ffffff));
        color: var(--bs-body-color, #444050);
        border-left: 0;
        border-right: 0;
        padding: 0.55rem 0.85rem;
        cursor: pointer;
    }

    .tr-passenger-dropdown .list-group-item:first-child {
        border-top: 0;
    }

    .tr-passenger-dropdown .list-group-item:last-child {
        border-bottom: 0;
    }

    .tr-passenger-dropdown .list-group-item:hover,
    .tr-passenger-dropdown .list-group-item:focus {
        background-color: rgba(var(--bs-primary-rgb, 115, 103, 240), 0.1);
        color: var(--bs-heading-color, #2f2b3d);
    }
</style>
@endsection

@section('content')
@php
    use App\Helpers\Helpers;
    $currency = Helpers::currencySymbol();
@endphp
<div class="container-xxl flex-grow-1 container-p-y">

    <x-hero-banner
        gradient="primary"
        :badge="__('transport.hero.badge')"
        badgeIcon="users-group"
        :title="__('transport.hero.allocations_title')"
        :subtitle="__('transport.hero.allocations_subtitle')"
    >
        <x-slot:actions>
            <div class="d-flex gap-2 flex-wrap">
                @if($canManage && $hasFeesModule && $transportFeeHead)
                    <button type="button" class="btn fw-semibold px-3 text-nowrap"
                            style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;"
                            data-bs-toggle="modal" data-bs-target="#generateTransportFeesModal">
                        <i class="ti tabler-receipt-rupee me-1"></i> {{ __('transport.actions.generate_demands') }}
                    </button>
                @endif
                @if($canManage)
                    <button type="button" class="btn fw-semibold px-3 text-nowrap"
                            style="background: #fff; color: #4338ca; border-radius: .75rem; border: none;"
                            data-bs-toggle="modal" data-bs-target="#createAllocationModal">
                        <i class="ti tabler-user-plus me-1"></i> {{ __('transport.actions.assign_commuter') }}
                    </button>
                @endif
            </div>
        </x-slot:actions>
    </x-hero-banner>

    @include('tenant.transport._nav_bar')

    {{-- Filters --}}
    <x-card bordered class="mb-4">
        <form method="GET" action="{{ route('tenant.transport.allocations') }}" class="row g-3 align-items-end">
            <div class="col-12 col-sm-6 col-md-4 col-xl-4 col-xxl-2">
                <label class="form-label small fw-semibold">Academic Year</label>
                <select name="academic_year_id" class="form-select">
                    <option value="all" {{ $selectedYearId === 'all' ? 'selected' : '' }}>All Years</option>
                    @foreach($academicYears as $year)
                        <option value="{{ $year->id }}" {{ (string) $selectedYearId === (string) $year->id ? 'selected' : '' }}>
                            {{ $year->name }}{{ $year->is_active ? ' (Active)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-4 col-xl-4 col-xxl-2">
                <label class="form-label small fw-semibold">Route</label>
                <select name="route_id" class="form-select">
                    <option value="">All Routes</option>
                    @foreach($routes as $r)
                        <option value="{{ $r->id }}" {{ (int) $filters['routeId'] === $r->id ? 'selected' : '' }}>
                            {{ $r->route_code }} — {{ $r->displayName() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-4 col-xl-4 col-xxl-2">
                <label class="form-label small fw-semibold">Passenger Type</label>
                <select name="passenger_type" class="form-select">
                    <option value="">All</option>
                    <option value="student" {{ $filters['passengerType'] === 'student' ? 'selected' : '' }}>Students</option>
                    <option value="staff" {{ $filters['passengerType'] === 'staff' ? 'selected' : '' }}>Staff</option>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-4 col-xl-4 col-xxl-2">
                <label class="form-label small fw-semibold">Class</label>
                <select name="class_id" class="form-select">
                    <option value="">All Classes</option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" {{ (int) $filters['classId'] === $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-4 col-xl-4 col-xxl-2">
                <label class="form-label small fw-semibold">Status</label>
                <select name="status" class="form-select">
                    <option value="all" {{ $filters['status'] === 'all' ? 'selected' : '' }}>All</option>
                    @foreach($statusMeta as $key => $meta)
                        <option value="{{ $key }}" {{ $filters['status'] === $key ? 'selected' : '' }}>{{ $meta['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-4 col-xl-4 col-xxl-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1 text-nowrap"><i class="ti tabler-filter me-1"></i>Filter</button>
                <a href="{{ route('tenant.transport.allocations') }}" class="btn btn-outline-secondary px-3 text-nowrap" title="Reset"><i class="ti tabler-x"></i></a>
            </div>
        </form>
    </x-card>

    {{-- Allocations DataTable --}}
    <div class="card app-card border">
        <div class="card-datatable pt-0">
            <table id="allocationsTable" class="datatables-basic table table-hover align-middle">
                <thead>
                    <tr>
                        <th></th>
                        <th>Pass No.</th>
                        <th>Commuter</th>
                        <th>Route &amp; Vehicle</th>
                        <th>Pickup / Drop Stop</th>
                        <th class="text-end">Monthly Fee</th>
                        <th class="text-center">Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($allocations as $alloc)
                        @php
                            $stMeta = $statusMeta[$alloc->status] ?? ['label' => ucfirst($alloc->status), 'color' => 'secondary'];
                        @endphp
                        <tr>
                            <td></td>
                            <td>
                                <span class="badge bg-label-primary font-monospace">{{ $alloc->pass_number }}</span>
                                @if($alloc->seat_number)
                                    <div class="small text-muted mt-1">Seat: {{ $alloc->seat_number }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="fw-bold text-heading">{{ $alloc->passengerName() }}</div>
                                <div class="small text-muted">
                                    <span class="badge bg-label-{{ $alloc->passenger_type === 'staff' ? 'info' : 'secondary' }} me-1" style="font-size:.65rem;">
                                        {{ ucfirst($alloc->passenger_type) }}
                                    </span>
                                    {{ $alloc->passengerCode() }} · {{ $alloc->passengerContext() }}
                                </div>
                            </td>
                            <td class="small">
                                <a href="{{ route('tenant.transport.routes.show', $alloc->transport_route_id) }}" class="fw-semibold text-heading text-decoration-none">
                                    {{ $alloc->route?->route_code }} — {{ $alloc->route?->displayName() }}
                                </a>
                                <div class="text-muted">{{ $alloc->route?->vehicle?->vehicle_code ?? 'No vehicle' }} · {{ $tripTypes[$alloc->trip_type] ?? $alloc->trip_type }}</div>
                            </td>
                            <td class="small">
                                <div><i class="ti tabler-arrow-up-circle text-success me-1"></i>{{ $alloc->pickupStop?->displayName() ?? 'Route Start' }} {{ $alloc->pickupStop?->pickup_time ? '(' . $alloc->pickupStop->pickup_time . ')' : '' }}</div>
                                @if($alloc->dropStop && $alloc->dropStop->id !== $alloc->pickupStop?->id)
                                    <div class="text-muted"><i class="ti tabler-arrow-down-circle text-info me-1"></i>{{ $alloc->dropStop->displayName() }}</div>
                                @endif
                            </td>
                            <td class="text-end tabular-nums">
                                <div class="fw-bold text-heading">{{ $currency }}{{ number_format($alloc->monthly_fee, 0) }}</div>
                                @if($alloc->passenger_type === 'student' && $hasFeesModule && $alloc->sync_fee_head)
                                    <span class="badge bg-label-success" style="font-size:.65rem;">Fee Synced</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge bg-label-{{ $stMeta['color'] }} rounded-pill">{{ $stMeta['label'] }}</span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('tenant.transport.allocations.pass', $alloc) }}" target="_blank" class="btn btn-sm btn-icon btn-outline-info" title="Print Bus Pass">
                                    <i class="ti tabler-id"></i>
                                </a>
                                @if($canManage)
                                    <button type="button"
                                            class="btn btn-sm btn-icon btn-outline-warning js-edit-alloc-btn"
                                            title="Edit Allocation"
                                            data-action="{{ route('tenant.transport.allocations.update', $alloc) }}"
                                            data-alloc="{{ json_encode([
                                                'passenger_name' => $alloc->passengerName(),
                                                'passenger_type' => $alloc->passenger_type,
                                                'transport_route_id' => $alloc->transport_route_id,
                                                'pickup_stop_id' => $alloc->pickup_stop_id,
                                                'drop_stop_id' => $alloc->drop_stop_id,
                                                'trip_type' => $alloc->trip_type,
                                                'seat_number' => $alloc->seat_number,
                                                'effective_from' => $alloc->effective_from?->toDateString(),
                                                'effective_to' => $alloc->effective_to?->toDateString(),
                                                'monthly_fee' => (float) $alloc->monthly_fee,
                                                'sync_fee_head' => (bool) $alloc->sync_fee_head,
                                                'status' => $alloc->status,
                                                'notes' => $alloc->notes,
                                            ]) }}">
                                        <i class="ti tabler-edit"></i>
                                    </button>
                                    <form action="{{ route('tenant.transport.allocations.destroy', $alloc) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Remove transport allocation {{ $alloc->pass_number }}?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-icon btn-outline-danger" title="Remove">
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
{{-- Assign Commuter Modal --}}
<div class="modal fade" id="createAllocationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="POST" action="{{ route('tenant.transport.allocations.store') }}" id="createAllocationForm" class="modal-content" novalidate>
            @csrf
            <input type="hidden" name="_modal" value="createAllocationModal">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="ti tabler-user-plus me-2 text-primary"></i>{{ __('transport.actions.assign_commuter') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger py-2 px-3 small js-modal-validation-error d-none mb-3" role="alert"></div>
                <div class="row g-3">
                    <div class="col-sm-4">
                        <label class="form-label small fw-semibold">Academic Year</label>
                        <select name="academic_year_id" class="form-select">
                            @foreach($academicYears as $year)
                                <option value="{{ $year->id }}" {{ $activeYear?->id === $year->id ? 'selected' : '' }}>{{ $year->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-semibold">Commuter Type <span class="text-danger">*</span></label>
                        <select name="passenger_type" id="createPassengerType" class="form-select" required>
                            <option value="student">Student</option>
                            <option value="staff">Staff</option>
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-semibold">Trip Direction</label>
                        <select name="trip_type" class="form-select">
                            @foreach($tripTypes as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-semibold" id="passengerSearchLabel" for="passengerSearchInput">Search Student <span class="text-danger">*</span></label>
                        <div class="tr-passenger-picker">
                            <input type="text" id="passengerSearchInput" class="form-control" placeholder="Type student name, father's name, or staff name..." autocomplete="off">
                            <input type="hidden" name="student_profile_id" id="createStudentId" value="{{ old('_modal') === 'createAllocationModal' ? old('student_profile_id') : '' }}">
                            <input type="hidden" name="staff_profile_id" id="createStaffId" value="{{ old('_modal') === 'createAllocationModal' ? old('staff_profile_id') : '' }}">
                            <div id="passengerSearchResults" class="list-group tr-passenger-dropdown"></div>
                        </div>
                        <div class="invalid-feedback" id="passengerSearchFeedback">Please choose a student or staff member from the dropdown list.</div>
                        <small class="text-muted" id="selectedPassengerHint">Select a passenger from the dropdown list.</small>
                    </div>

                    <div class="col-sm-8">
                        <label class="form-label small fw-semibold">Route <span class="text-danger">*</span></label>
                        <select name="transport_route_id" id="createAllocRoute" class="form-select js-route-select" data-prefix="create_" required>
                            <option value="">Select route...</option>
                            @foreach($routes as $r)
                                <option value="{{ $r->id }}">
                                    {{ $r->route_code }} — {{ $r->displayName() }} ({{ $r->active_riders_count }}/{{ $r->vehicle?->seating_capacity ?: '∞' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-semibold">Capacity Status</label>
                        <div id="create_capacity_badge" class="form-control bg-light text-muted small">Select route</div>
                    </div>

                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Pickup Stop</label>
                        <select name="pickup_stop_id" id="create_pickup_stop_id" class="form-select js-stop-select" data-fee-target="create_monthly_fee">
                            <option value="">Route default / campus</option>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Drop Stop (if different)</label>
                        <select name="drop_stop_id" id="create_drop_stop_id" class="form-select">
                            <option value="">Same as pickup stop</option>
                        </select>
                    </div>

                    <div class="col-sm-4">
                        <x-date-picker name="effective_from" id="create_alloc_effective_from" label="Effective From" :defaultToday="true" required />
                    </div>
                    <div class="col-sm-4">
                        <x-date-picker name="effective_to" id="create_alloc_effective_to" label="Effective Until" placeholder="Optional" />
                    </div>
                    <div class="col-sm-2">
                        <label class="form-label small fw-semibold">Seat No.</label>
                        <input type="text" name="seat_number" class="form-control" placeholder="12A">
                    </div>
                    <div class="col-sm-2">
                        <label class="form-label small fw-semibold">Monthly Fee</label>
                        <input type="number" step="0.01" min="0" name="monthly_fee" id="create_monthly_fee" class="form-control" value="0">
                    </div>

                    @if($hasFeesModule && $transportFeeHead)
                    <div class="col-sm-6">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="create_sync_fee_head" name="sync_fee_head" value="1" checked>
                            <label class="form-check-label small fw-semibold" for="create_sync_fee_head">
                                Sync to Fee Override ({{ $transportFeeHead->name }})
                            </label>
                        </div>
                    </div>
                    @endif
                    <div class="col-sm-6">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="create_allow_over_capacity" name="allow_over_capacity" value="1">
                            <label class="form-check-label small" for="create_allow_over_capacity">Allow over-capacity override</label>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-semibold">Notes</label>
                        <input type="text" name="notes" class="form-control" placeholder="Optional boarding instructions...">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('transport.actions.cancel') }}</button>
                <button type="submit" class="btn btn-primary">{{ __('transport.actions.save') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- Edit Allocation Modal --}}
<div class="modal fade" id="editAllocationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="POST" action="" id="editAllocationForm" class="modal-content" novalidate>
            @csrf @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="ti tabler-edit me-2 text-warning"></i>Edit Transport Allocation — <span id="editAllocPassengerLabel"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger py-2 px-3 small js-modal-validation-error d-none mb-3" role="alert"></div>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Route <span class="text-danger">*</span></label>
                        <select name="transport_route_id" id="edit_alloc_route_id" class="form-select js-route-select" data-prefix="edit_" required>
                            @foreach($routes as $r)
                                <option value="{{ $r->id }}">{{ $r->route_code }} — {{ $r->displayName() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-3">
                        <label class="form-label small fw-semibold">Trip Type</label>
                        <select name="trip_type" id="edit_alloc_trip_type" class="form-select">
                            @foreach($tripTypes as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-3">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" id="edit_alloc_status" class="form-select">
                            @foreach($statusMeta as $key => $meta)
                                <option value="{{ $key }}">{{ $meta['label'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Pickup Stop</label>
                        <select name="pickup_stop_id" id="edit_pickup_stop_id" class="form-select js-stop-select" data-fee-target="edit_alloc_monthly_fee">
                            <option value="">Route default</option>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Drop Stop</label>
                        <select name="drop_stop_id" id="edit_drop_stop_id" class="form-select">
                            <option value="">Same as pickup stop</option>
                        </select>
                    </div>

                    <div class="col-sm-4">
                        <x-date-picker name="effective_from" id="edit_alloc_effective_from" label="Effective From" required />
                    </div>
                    <div class="col-sm-4">
                        <x-date-picker name="effective_to" id="edit_alloc_effective_to" label="Effective Until" />
                    </div>
                    <div class="col-sm-2">
                        <label class="form-label small fw-semibold">Seat No.</label>
                        <input type="text" name="seat_number" id="edit_alloc_seat_number" class="form-control">
                    </div>
                    <div class="col-sm-2">
                        <label class="form-label small fw-semibold">Monthly Fee</label>
                        <input type="number" step="0.01" min="0" name="monthly_fee" id="edit_alloc_monthly_fee" class="form-control">
                    </div>

                    @if($hasFeesModule && $transportFeeHead)
                    <div class="col-sm-6">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="edit_alloc_sync_fee_head" name="sync_fee_head" value="1">
                            <label class="form-check-label small fw-semibold" for="edit_alloc_sync_fee_head">
                                Sync to Fee Override ({{ $transportFeeHead->name }})
                            </label>
                        </div>
                    </div>
                    @endif
                    <div class="col-sm-6">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="edit_allow_over_capacity" name="allow_over_capacity" value="1">
                            <label class="form-check-label small" for="edit_allow_over_capacity">Allow over-capacity override</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Notes</label>
                        <input type="text" name="notes" id="edit_alloc_notes" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('transport.actions.cancel') }}</button>
                <button type="submit" class="btn btn-primary">{{ __('transport.actions.update') }}</button>
            </div>
        </form>
    </div>
</div>

@if($hasFeesModule && $transportFeeHead)
{{-- Generate Transport Demands Modal --}}
<div class="modal fade" id="generateTransportFeesModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('tenant.transport.fees.generate-demands') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="ti tabler-receipt-rupee me-2 text-success"></i>{{ __('transport.actions.generate_demands') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">
                    Generates pending <strong>{{ $transportFeeHead->name }}</strong> demands idempotently for active student commuters with fee sync enabled.
                </p>
                <div class="row g-3">
                    <div class="col-12">
                        <x-date-picker name="billing_month" id="transportBillingMonth" label="Billing Month Date" :defaultToday="true" required helper="Any date within the target billing month." />
                    </div>
                    <div class="col-sm-8">
                        <label class="form-label small fw-semibold">Filter by Route (Optional)</label>
                        <select name="route_id" class="form-select">
                            <option value="">All Active Routes</option>
                            @foreach($routes as $r)
                                <option value="{{ $r->id }}">{{ $r->route_code }} — {{ $r->displayName() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-semibold">Due Day</label>
                        <input type="number" name="due_day" class="form-control" value="10" min="1" max="28">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('transport.actions.cancel') }}</button>
                <button type="submit" class="btn btn-success"><i class="ti tabler-player-play me-1"></i>Generate Demands</button>
            </div>
        </form>
    </div>
</div>
@endif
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
    const tableEl = document.getElementById('allocationsTable');
    if (tableEl) {
        window.initTransportDataTable(tableEl, {
            pageLength: 20,
            lengthMenu: [10, 20, 50, 100],
            order: [[1, 'desc']],
            columnDefs: [
                { targets: 0, className: 'control', orderable: false, searchable: false, responsivePriority: 1 },
                { targets: 7, orderable: false, searchable: false, responsivePriority: 2 }
            ],
            responsive: { details: { type: 'column', target: 0 } },
            language: { searchPlaceholder: 'Search commuters or pass...' }
        });
    }

    const searchUrl = {!! json_encode(route('tenant.transport.allocations.search-passengers', [], false)) !!};
    const routeStopsTpl = {!! json_encode(route('tenant.transport.routes.stops', '__ROUTE__', false)) !!};

    const escapeHtml = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const passengerTypeEl = document.getElementById('createPassengerType');
    const searchInputEl = document.getElementById('passengerSearchInput');
    const resultsBox = document.getElementById('passengerSearchResults');
    const studentIdEl = document.getElementById('createStudentId');
    const staffIdEl = document.getElementById('createStaffId');
    const searchLabelEl = document.getElementById('passengerSearchLabel');
    const hintEl = document.getElementById('selectedPassengerHint');

    let createRouteMeta = { capacity: 0, occupied: 0 };

    const clearPickedPassenger = () => {
        if (studentIdEl) studentIdEl.value = '';
        if (staffIdEl) staffIdEl.value = '';
        if (hintEl) hintEl.textContent = 'Select a passenger from the dropdown list.';
    };

    let searchTimer = null;
    const runPassengerSearch = async (query) => {
        if (!resultsBox || !passengerTypeEl) return;
        const type = passengerTypeEl.value;
        try {
            const res = await fetch(`${searchUrl}?type=${encodeURIComponent(type)}&q=${encodeURIComponent(query)}`);
            const json = await res.json();
            const items = Array.isArray(json.results) ? json.results : [];
            if (!items.length) {
                resultsBox.innerHTML = '<div class="list-group-item small text-muted">No matching commuters found</div>';
                resultsBox.style.display = 'block';
                return;
            }
            resultsBox.innerHTML = items.map((item) => {
                const title = item.name || item.text || '';
                const sub = item.subtitle || '';
                return `
                    <button type="button" class="list-group-item list-group-item-action text-start js-pick-passenger" data-id="${escapeHtml(item.id)}" data-text="${escapeHtml(item.text)}">
                        <div class="fw-semibold small text-heading">${escapeHtml(title)}</div>
                        ${sub ? `<div class="text-muted" style="font-size:.75rem;">${escapeHtml(sub)}</div>` : ''}
                    </button>
                `;
            }).join('');
            resultsBox.style.display = 'block';
        } catch (err) {
            console.error(err);
        }
    };

    if (passengerTypeEl) {
        passengerTypeEl.addEventListener('change', () => {
            clearPickedPassenger();
            if (searchInputEl) {
                searchInputEl.value = '';
                searchInputEl.classList.remove('is-invalid');
                searchInputEl.placeholder = passengerTypeEl.value === 'staff'
                    ? 'Type staff name or employee code...'
                    : "Type student name or father's name...";
            }
            if (resultsBox) resultsBox.style.display = 'none';
            if (searchLabelEl) {
                searchLabelEl.innerHTML = passengerTypeEl.value === 'staff'
                    ? 'Search Staff Member <span class="text-danger">*</span>'
                    : 'Search Student <span class="text-danger">*</span>';
            }
        });
    }

    if (searchInputEl) {
        searchInputEl.addEventListener('focus', () => runPassengerSearch(searchInputEl.value));
        searchInputEl.addEventListener('input', () => {
            clearPickedPassenger();
            searchInputEl.classList.remove('is-invalid');
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => runPassengerSearch(searchInputEl.value), 220);
        });
    }

    document.addEventListener('click', (e) => {
        const pick = e.target.closest('.js-pick-passenger');
        if (pick && passengerTypeEl) {
            if (passengerTypeEl.value === 'staff') {
                if (staffIdEl) staffIdEl.value = pick.dataset.id;
                if (studentIdEl) studentIdEl.value = '';
            } else {
                if (studentIdEl) studentIdEl.value = pick.dataset.id;
                if (staffIdEl) staffIdEl.value = '';
            }
            if (searchInputEl) {
                searchInputEl.value = pick.dataset.text;
                searchInputEl.classList.remove('is-invalid');
                searchInputEl.classList.add('is-valid');
            }
            if (hintEl) hintEl.textContent = 'Selected: ' + pick.dataset.text;
            if (resultsBox) resultsBox.style.display = 'none';
            return;
        }
        if (resultsBox && !e.target.closest('#passengerSearchInput') && !e.target.closest('#passengerSearchResults')) {
            resultsBox.style.display = 'none';
        }
    });

    async function loadRouteStops(routeId, prefix, selectedPickup = null, selectedDrop = null) {
        const pickupSelect = document.getElementById(prefix + 'pickup_stop_id');
        const dropSelect = document.getElementById(prefix + 'drop_stop_id');
        const capBadge = document.getElementById(prefix + 'capacity_badge');
        if (!routeId) {
            if (prefix === 'create_') createRouteMeta = { capacity: 0, occupied: 0 };
            if (pickupSelect) pickupSelect.innerHTML = '<option value="">Route default</option>';
            if (dropSelect) dropSelect.innerHTML = '<option value="">Same as pickup stop</option>';
            if (capBadge) capBadge.textContent = 'Select route';
            return;
        }
        const res = await fetch(routeStopsTpl.replace('__ROUTE__', encodeURIComponent(routeId)));
        const data = await res.json();
        if (prefix === 'create_') {
            createRouteMeta = { capacity: Number(data.capacity || 0), occupied: Number(data.occupied || 0) };
        }
        if (capBadge) {
            const capText = data.capacity > 0 ? `${data.occupied} / ${data.capacity} seats occupied` : `${data.occupied} assigned`;
            capBadge.textContent = capText;
            capBadge.classList.toggle('text-danger', data.capacity > 0 && data.occupied >= data.capacity);
            capBadge.classList.toggle('text-muted', !(data.capacity > 0 && data.occupied >= data.capacity));
        }

        const buildOpts = (emptyLabel, selectedVal) => {
            let html = `<option value="" data-fee="${data.default_monthly_fee || 0}">${emptyLabel}</option>`;
            (data.stops || []).forEach(stop => {
                const sel = String(selectedVal || '') === String(stop.id) ? 'selected' : '';
                const timing = stop.pickup_time ? ` (${stop.pickup_time})` : '';
                html += `<option value="${stop.id}" data-fee="${stop.monthly_fee}" ${sel}>${escapeHtml(stop.name)}${escapeHtml(timing)}</option>`;
            });
            return html;
        };

        if (pickupSelect) pickupSelect.innerHTML = buildOpts('Route default / campus', selectedPickup);
        if (dropSelect) dropSelect.innerHTML = buildOpts('Same as pickup stop', selectedDrop);

        if (prefix === 'create_') {
            const feeEl = document.getElementById('create_monthly_fee');
            if (feeEl) feeEl.value = data.default_monthly_fee || 0;
        }
    }

    document.querySelectorAll('.js-route-select').forEach((sel) => {
        sel.addEventListener('change', () => loadRouteStops(sel.value, sel.dataset.prefix));
    });

    document.querySelectorAll('.js-stop-select').forEach((sel) => {
        sel.addEventListener('change', () => {
            const opt = sel.options[sel.selectedIndex];
            const feeInput = document.getElementById(sel.dataset.feeTarget);
            if (opt && feeInput && opt.dataset.fee !== undefined) {
                feeInput.value = opt.dataset.fee;
            }
        });
    });

    const createForm = document.getElementById('createAllocationForm');
    if (createForm) {
        window.attachTransportModalValidation(createForm, () => {
            const type = passengerTypeEl?.value || 'student';
            const pickedId = type === 'staff' ? (staffIdEl?.value || '') : (studentIdEl?.value || '');
            if (!pickedId) {
                if (searchInputEl) {
                    searchInputEl.classList.remove('is-valid');
                    searchInputEl.classList.add('is-invalid');
                }
                return type === 'staff'
                    ? 'Please search and select a staff member from the dropdown list.'
                    : 'Please search and select a student from the dropdown list.';
            }

            const overCapCheck = document.getElementById('create_allow_over_capacity');
            if (
                createRouteMeta.capacity > 0
                && createRouteMeta.occupied >= createRouteMeta.capacity
                && !overCapCheck?.checked
            ) {
                return `Selected route is full (${createRouteMeta.occupied}/${createRouteMeta.capacity} seats occupied). Check "Allow over-capacity override" or select another route.`;
            }

            const fromDate = document.getElementById('create_alloc_effective_from')?.value;
            const toDate = document.getElementById('create_alloc_effective_to')?.value;
            if (fromDate && toDate && toDate < fromDate) {
                return 'Effective Until date cannot be earlier than Effective From date.';
            }

            return true;
        });
    }

    const editModalEl = document.getElementById('editAllocationModal');
    const editForm = document.getElementById('editAllocationForm');
    if (editForm) {
        window.attachTransportModalValidation(editForm, () => {
            const fromDate = document.getElementById('edit_alloc_effective_from')?.value;
            const toDate = document.getElementById('edit_alloc_effective_to')?.value;
            if (fromDate && toDate && toDate < fromDate) {
                return 'Effective Until date cannot be earlier than Effective From date.';
            }
            return true;
        });
    }

    const reopenModalId = {!! json_encode(old('_modal')) !!};
    if (reopenModalId && {!! json_encode($errors->any()) !!}) {
        const modalEl = document.getElementById(reopenModalId);
        if (modalEl) {
            const errBox = modalEl.querySelector('.js-modal-validation-error');
            if (errBox) {
                errBox.textContent = {!! json_encode($errors->first()) !!};
                errBox.classList.remove('d-none');
            }
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    }
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('.js-edit-alloc-btn');
        if (!btn || !editModalEl || !editForm) return;
        const data = JSON.parse(btn.dataset.alloc || '{}');
        editForm.action = btn.dataset.action;

        const labelEl = document.getElementById('editAllocPassengerLabel');
        if (labelEl) labelEl.textContent = data.passenger_name || '';

        const setEl = (id, val) => {
            const el = document.getElementById(id);
            if (!el) return;
            if (el.type === 'checkbox') el.checked = Boolean(val);
            else if (el._flatpickr) val ? el._flatpickr.setDate(val, true) : el._flatpickr.clear();
            else el.value = val ?? '';
        };

        setEl('edit_alloc_route_id', data.transport_route_id);
        setEl('edit_alloc_trip_type', data.trip_type);
        setEl('edit_alloc_status', data.status);
        setEl('edit_alloc_seat_number', data.seat_number);
        setEl('edit_alloc_effective_from', data.effective_from);
        setEl('edit_alloc_effective_to', data.effective_to);
        setEl('edit_alloc_monthly_fee', data.monthly_fee);
        setEl('edit_alloc_sync_fee_head', data.sync_fee_head);
        setEl('edit_alloc_notes', data.notes);

        await loadRouteStops(data.transport_route_id, 'edit_', data.pickup_stop_id, data.drop_stop_id);
        bootstrap.Modal.getOrCreateInstance(editModalEl).show();
    });
});
</script>
@endpush
