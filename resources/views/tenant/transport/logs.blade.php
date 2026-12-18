@extends('layouts.tenant')

@section('title', __('transport.hero.logs_title'))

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
        gradient="dark"
        :badge="__('transport.hero.badge')"
        badgeIcon="gas-station"
        :title="__('transport.hero.logs_title')"
        :subtitle="__('transport.hero.logs_subtitle')"
    >
        <x-slot:actions>
            @if($canManage)
                <div class="d-flex gap-2 flex-wrap">
                    <button type="button" class="btn fw-semibold px-3"
                            style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;"
                            data-bs-toggle="modal" data-bs-target="#addMaintenanceModal">
                        <i class="ti tabler-tools me-1"></i> {{ __('transport.actions.log_maintenance') }}
                    </button>
                    <button type="button" class="btn fw-semibold px-3"
                            style="background: #fff; color: #0f172a; border-radius: .75rem; border: none;"
                            data-bs-toggle="modal" data-bs-target="#addFuelModal">
                        <i class="ti tabler-gas-station me-1"></i> {{ __('transport.actions.log_fuel') }}
                    </button>
                </div>
            @endif
        </x-slot:actions>
    </x-hero-banner>

    @include('tenant.transport._nav_bar')

    {{-- Filters --}}
    <x-card bordered class="mb-4">
        <form method="GET" action="{{ route('tenant.transport.logs') }}" class="row g-3 align-items-end">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="col-sm-6 col-md-3">
                <label class="form-label small fw-semibold">Vehicle</label>
                <select name="vehicle_id" class="form-select">
                    <option value="">All Vehicles</option>
                    @foreach($vehicles as $v)
                        <option value="{{ $v->id }}" {{ (int) $filters['vehicleId'] === $v->id ? 'selected' : '' }}>
                            {{ $v->vehicle_code }} — {{ $v->registration_number }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-md-3">
                <x-date-picker name="from_date" id="logsFromDate" label="From Date" :value="$filters['fromDate']" />
            </div>
            <div class="col-sm-6 col-md-3">
                <x-date-picker name="to_date" id="logsToDate" label="To Date" :value="$filters['toDate']" />
            </div>
            <div class="col-sm-6 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1"><i class="ti tabler-filter me-1"></i>Filter</button>
                <a href="{{ route('tenant.transport.logs', ['tab' => $tab]) }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </x-card>

    {{-- Tabs --}}
    <ul class="nav nav-pills mb-3 gap-2" role="tablist">
        <li class="nav-item">
            <button class="nav-link {{ $tab === 'fuel' ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#pane-fuel" type="button">
                <i class="ti tabler-gas-station me-1"></i> Fuel Logs ({{ $fuelLogs->count() }})
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link {{ $tab === 'maintenance' ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#pane-maintenance" type="button">
                <i class="ti tabler-tools me-1"></i> Maintenance &amp; Service ({{ $maintenanceLogs->count() }})
            </button>
        </li>
    </ul>

    <div class="tab-content p-0 bg-transparent shadow-none border-0" style="background: transparent; box-shadow: none;">
        {{-- Fuel Logs Tab --}}
        <div class="tab-pane fade {{ $tab === 'fuel' ? 'show active' : '' }}" id="pane-fuel">
            <div class="card border shadow-none">
                <div class="card-datatable pt-0">
                    <table id="fuelLogsTable" class="datatables-basic table table-hover align-middle">
                        <thead>
                            <tr>
                                <th></th>
                                <th>Date</th>
                                <th>Vehicle</th>
                                <th class="text-end">Qty (L)</th>
                                <th class="text-end">Rate</th>
                                <th class="text-end">Total Cost</th>
                                <th>Odometer &amp; Mileage</th>
                                <th>Station / Receipt</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($fuelLogs as $log)
                                @php $mileage = $log->mileageKmPerLiter(); @endphp
                                <tr>
                                    <td></td>
                                    <td class="text-nowrap small fw-semibold">{{ Helpers::formatDate($log->log_date) }}</td>
                                    <td>
                                        <span class="badge bg-label-primary">{{ $log->vehicle?->vehicle_code }}</span>
                                        <span class="small text-muted">{{ $log->vehicle?->registration_number }}</span>
                                    </td>
                                    <td class="text-end tabular-nums">{{ number_format($log->quantity_liters, 2) }} L</td>
                                    <td class="text-end tabular-nums">{{ $currency }}{{ number_format($log->rate_per_liter, 2) }}</td>
                                    <td class="text-end fw-bold tabular-nums">{{ $currency }}{{ number_format($log->total_cost, 2) }}</td>
                                    <td class="small">
                                        @if($log->odometer_km)
                                            <div>{{ number_format($log->odometer_km) }} km</div>
                                        @endif
                                        @if($mileage)
                                            <span class="badge bg-label-success">{{ $mileage }} km/L</span>
                                        @endif
                                    </td>
                                    <td class="small text-muted">
                                        {{ $log->fuel_station ?: '—' }}
                                        @if($log->receipt_number) · #{{ $log->receipt_number }} @endif
                                    </td>
                                    <td class="text-end">
                                        @if($canManage)
                                            <form action="{{ route('tenant.transport.logs.fuel.destroy', $log) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('Delete this fuel log?');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-icon btn-outline-danger"><i class="ti tabler-trash"></i></button>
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

        {{-- Maintenance Tab --}}
        <div class="tab-pane fade {{ $tab === 'maintenance' ? 'show active' : '' }}" id="pane-maintenance">
            <div class="card border shadow-none">
                <div class="card-datatable pt-0">
                    <table id="maintenanceLogsTable" class="datatables-basic table table-hover align-middle">
                        <thead>
                            <tr>
                                <th></th>
                                <th>Service Date</th>
                                <th>Vehicle</th>
                                <th>Category &amp; Work</th>
                                <th>Vendor / Invoice</th>
                                <th class="text-end">Cost</th>
                                <th>Next Due</th>
                                <th class="text-center">Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($maintenanceLogs as $m)
                                @php $mMeta = $maintStatusMeta[$m->status] ?? ['label' => ucfirst($m->status), 'color' => 'secondary']; @endphp
                                <tr>
                                    <td></td>
                                    <td class="text-nowrap small fw-semibold">{{ Helpers::formatDate($m->service_date) }}</td>
                                    <td>
                                        <span class="badge bg-label-primary">{{ $m->vehicle?->vehicle_code }}</span>
                                        <span class="small text-muted">{{ $m->vehicle?->registration_number }}</span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-heading small">{{ $m->title }}</div>
                                        <span class="badge bg-label-info" style="font-size:.68rem;">{{ $categories[$m->category] ?? ucfirst($m->category) }}</span>
                                    </td>
                                    <td class="small text-muted">
                                        {{ $m->vendor_name ?: '—' }}
                                        @if($m->invoice_number) · #{{ $m->invoice_number }} @endif
                                    </td>
                                    <td class="text-end fw-bold tabular-nums">{{ $currency }}{{ number_format($m->cost, 2) }}</td>
                                    <td class="small text-muted">
                                        {{ $m->next_service_date ? Helpers::formatDate($m->next_service_date) : '—' }}
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-label-{{ $mMeta['color'] }} rounded-pill">{{ $mMeta['label'] }}</span>
                                    </td>
                                    <td class="text-end">
                                        @if($canManage)
                                            <form action="{{ route('tenant.transport.logs.maintenance.destroy', $m) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('Delete this maintenance log?');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-icon btn-outline-danger"><i class="ti tabler-trash"></i></button>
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
    </div>
</div>

@if($canManage)
{{-- Log Fuel Modal --}}
<div class="modal fade" id="addFuelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('tenant.transport.logs.fuel.store') }}" id="addFuelForm" class="modal-content" novalidate>
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="ti tabler-gas-station me-2 text-primary"></i>{{ __('transport.actions.log_fuel') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger py-2 px-3 small js-modal-validation-error d-none mb-3" role="alert"></div>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Vehicle <span class="text-danger">*</span></label>
                        <select name="transport_vehicle_id" class="form-select" required>
                            @foreach($vehicles as $v)
                                <option value="{{ $v->id }}">{{ $v->vehicle_code }} — {{ $v->registration_number }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-3">
                        <x-date-picker name="log_date" id="fuelLogDate" label="Fill Date" :defaultToday="true" required />
                    </div>
                    <div class="col-sm-3">
                        <label class="form-label small fw-semibold">Fuel Type</label>
                        <select name="fuel_type" class="form-select">
                            @foreach($fuelTypes as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-3">
                        <label class="form-label small fw-semibold">Quantity (Liters) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.1" name="quantity_liters" id="fuelQtyInput" class="form-control" required>
                    </div>
                    <div class="col-sm-3">
                        <label class="form-label small fw-semibold">Rate / Liter <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.1" name="rate_per_liter" id="fuelRateInput" class="form-control" required>
                    </div>
                    <div class="col-sm-3">
                        <label class="form-label small fw-semibold">Total Cost</label>
                        <input type="number" step="0.01" min="0" name="total_cost" id="fuelTotalInput" class="form-control" placeholder="Auto-calculated">
                    </div>
                    <div class="col-sm-3">
                        <label class="form-label small fw-semibold">Odometer (km)</label>
                        <input type="number" min="0" name="odometer_km" class="form-control">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Fuel Station</label>
                        <input type="text" name="fuel_station" class="form-control">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Receipt / Slip No.</label>
                        <input type="text" name="receipt_number" class="form-control">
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

{{-- Log Maintenance Modal --}}
<div class="modal fade" id="addMaintenanceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('tenant.transport.logs.maintenance.store') }}" id="addMaintenanceForm" class="modal-content" novalidate>
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="ti tabler-tools me-2 text-warning"></i>{{ __('transport.actions.log_maintenance') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger py-2 px-3 small js-modal-validation-error d-none mb-3" role="alert"></div>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Vehicle <span class="text-danger">*</span></label>
                        <select name="transport_vehicle_id" class="form-select" required>
                            @foreach($vehicles as $v)
                                <option value="{{ $v->id }}">{{ $v->vehicle_code }} — {{ $v->registration_number }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-3">
                        <x-date-picker name="service_date" id="maintServiceDate" label="Service Date" :defaultToday="true" required />
                    </div>
                    <div class="col-sm-3">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" class="form-select">
                            @foreach($maintStatusMeta as $key => $meta)
                                <option value="{{ $key }}">{{ $meta['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-semibold">Category <span class="text-danger">*</span></label>
                        <select name="category" class="form-select" required>
                            @foreach($categories as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-8">
                        <label class="form-label small fw-semibold">Work / Service Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" required placeholder="e.g. 20,000km Oil & Brake Pad Service">
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-semibold">Cost <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" name="cost" class="form-control" value="0" required>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-semibold">Vendor / Workshop</label>
                        <input type="text" name="vendor_name" class="form-control">
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-semibold">Invoice No.</label>
                        <input type="text" name="invoice_number" class="form-control">
                    </div>
                    <div class="col-sm-6">
                        <x-date-picker name="next_service_date" id="maintNextDate" label="Next Service Due Date" />
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Odometer at Service (km)</label>
                        <input type="number" min="0" name="odometer_km" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Notes</label>
                        <textarea name="notes" rows="2" class="form-control"></textarea>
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
    ['fuelLogsTable', 'maintenanceLogsTable'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) {
            window.initTransportDataTable(el, {
                pageLength: 15,
                lengthMenu: [10, 15, 25, 50, 100],
                ordering: false,
                columnDefs: [
                    { targets: 0, className: 'control', orderable: false, searchable: false, responsivePriority: 1 },
                    { targets: 8, orderable: false, searchable: false, responsivePriority: 2 }
                ],
                responsive: { details: { type: 'column', target: 0 } },
                language: { searchPlaceholder: id === 'fuelLogsTable' ? 'Search fuel logs...' : 'Search service logs...' }
            });
        }
    });

    window.attachTransportModalValidation(document.getElementById('addFuelForm'));
    window.attachTransportModalValidation(document.getElementById('addMaintenanceForm'));

    const qtyEl = document.getElementById('fuelQtyInput');
    const rateEl = document.getElementById('fuelRateInput');
    const totalEl = document.getElementById('fuelTotalInput');
    const syncTotal = () => {
        const q = parseFloat(qtyEl?.value || '0');
        const r = parseFloat(rateEl?.value || '0');
        if (totalEl && q > 0 && r > 0) {
            totalEl.value = (q * r).toFixed(2);
        }
    };
    qtyEl?.addEventListener('input', syncTotal);
    rateEl?.addEventListener('input', syncTotal);
});
</script>
@endpush
