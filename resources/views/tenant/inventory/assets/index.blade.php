@extends('layouts.tenant')

@section('title', __('inventory.hero.assets_title'))

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
    ])
@endsection

@section('vendor-script')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
    ])
@endsection

@section('content')
@php $currency = \App\Helpers\Helpers::currencySymbol(); @endphp

<div class="container-xxl flex-grow-1 container-p-y">
    <x-hero-banner
        gradient="info"
        :badge="__('inventory.hero.assets_badge')"
        badgeIcon="device-desktop"
        :title="__('inventory.hero.assets_title')"
        :subtitle="__('inventory.hero.assets_subtitle')"
    >
        <x-slot:actions>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('tenant.inventory.assets.tags') }}" target="_blank"
                   class="btn fw-semibold px-3"
                   style="background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.32); color: #fff; border-radius: .75rem;">
                    <i class="ti tabler-barcode me-1"></i> {{ __('inventory.actions.print_asset_tags') }}
                </a>
                @if($canManage)
                    <button type="button" class="btn fw-semibold px-3 shadow-sm"
                            style="background: #fff; color: #0369a1; border-radius: .75rem; border: none;"
                            data-bs-toggle="modal" data-bs-target="#createAssetModal">
                        <i class="ti tabler-plus me-1"></i> {{ __('inventory.actions.register_asset') }}
                    </button>
                @endif
            </div>
        </x-slot:actions>
    </x-hero-banner>

    @include('tenant.inventory.partials._alerts')
    @include('tenant.inventory.partials._subnav')

    <x-card bordered class="mb-4">
        <form method="GET" action="{{ route('tenant.inventory.assets.index') }}" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label app-form-label">{{ __('inventory.filters.store') }}</label>
                <select name="store_id" class="form-select">
                    <option value="">{{ __('inventory.filters.all_stores') }}</option>
                    @foreach($stores as $st)
                        <option value="{{ $st->id }}" {{ (int) $filters['store_id'] === $st->id ? 'selected' : '' }}>{{ $st->localized('name') }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label app-form-label">{{ __('inventory.forms.status') }}</label>
                <select name="status" class="form-select">
                    <option value="">{{ __('inventory.filters.all_health') }}</option>
                    @foreach($statuses as $k => $lbl)
                        <option value="{{ $k }}" {{ $filters['status'] === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100">{{ __('inventory.filters.apply') }}</button>
                <a href="{{ route('tenant.inventory.assets.index') }}" class="btn btn-outline-secondary">
                    <i class="ti tabler-refresh"></i>
                </a>
            </div>
        </form>
    </x-card>

    <div class="card border-0 shadow-sm" style="border-radius: 1rem;">
        @if($assets->isEmpty())
            <div class="card-body">
                <x-empty-state icon="device-desktop-off" color="info" compact :title="__('inventory.messages.empty_assets')" />
            </div>
        @else
            <div class="card-datatable pt-0">
                <table id="invAssetsTable" class="datatables-basic table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th></th>
                            <th>{{ __('inventory.table.asset_tag') }}</th>
                            <th>{{ __('inventory.table.item') }}</th>
                            <th>{{ __('inventory.table.store') }}</th>
                            <th>{{ __('inventory.table.serial_no') }}</th>
                            <th>{{ __('inventory.table.custodian') }}</th>
                            <th>{{ __('inventory.table.warranty') }}</th>
                            <th class="text-end">{{ __('inventory.forms.purchase_cost') }}</th>
                            <th class="text-center">{{ __('inventory.table.condition') }}</th>
                            <th class="text-center">{{ __('inventory.table.status') }}</th>
                            <th class="text-end">{{ __('inventory.table.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($assets as $asset)
                            <tr>
                                <td></td>
                                <td><span class="badge bg-label-secondary font-monospace">{{ $asset->asset_tag }}</span></td>
                                <td>
                                    <div class="fw-semibold text-heading">{{ $asset->item?->localized('name') }}</div>
                                    <small class="text-muted">{{ $asset->item?->category?->localized('name') }}</small>
                                </td>
                                <td>{{ $asset->store?->localized('name') }}</td>
                                <td class="font-monospace small">{{ $asset->serial_number ?: '—' }}</td>
                                <td>
                                    <div>{{ $asset->assignedStaff?->full_name ?? '—' }}</div>
                                    @if($asset->assigned_location)<small class="text-muted">{{ $asset->assigned_location }}</small>@endif
                                </td>
                                <td>
                                    @if($asset->warranty_expiry)
                                        <div>{{ $asset->warranty_expiry->format('d M Y') }}</div>
                                        @if($asset->isWarrantyExpired())
                                            <span class="badge bg-label-danger" style="font-size:0.68rem;">{{ __('inventory.labels.warranty_expired') }}</span>
                                        @elseif($asset->isWarrantyExpiringSoon())
                                            <span class="badge bg-label-warning" style="font-size:0.68rem;">{{ __('inventory.labels.warranty_expiring') }}</span>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="text-end tabular-nums fw-semibold">{{ $currency }}{{ number_format((float) $asset->purchase_cost, 2) }}</td>
                                <td class="text-center">{{ $conditions[$asset->condition] ?? $asset->condition }}</td>
                                <td class="text-center">
                                    <span class="badge bg-label-{{ $asset->statusBadgeColor() }} rounded-pill">
                                        {{ $statuses[$asset->status] ?? $asset->status }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('tenant.inventory.assets.tags', ['ids' => $asset->id]) }}" target="_blank"
                                           class="btn btn-sm btn-icon btn-label-secondary rounded-pill" title="{{ __('inventory.actions.print_asset_tags') }}">
                                            <i class="ti tabler-barcode"></i>
                                        </a>
                                        @if($canManage)
                                            <button type="button" class="btn btn-sm btn-icon btn-label-primary rounded-pill js-edit-asset"
                                                    data-bs-toggle="modal" data-bs-target="#editAssetModal"
                                                    data-asset='@json($asset)'
                                                    data-action="{{ route('tenant.inventory.assets.update', $asset) }}">
                                                <i class="ti tabler-edit"></i>
                                            </button>
                                            <form method="POST" action="{{ route('tenant.inventory.assets.destroy', $asset) }}"
                                                  onsubmit="return confirm('{{ __('inventory.messages.confirm_delete') }}');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-icon btn-label-danger rounded-pill">
                                                    <i class="ti tabler-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

@if($canManage)
    <x-modal id="createAssetModal" :title="__('inventory.actions.register_asset')" size="lg">
        <form method="POST" action="{{ route('tenant.inventory.assets.store') }}" id="createAssetForm">
            @csrf
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.asset_tag') }}</label>
                    <input type="text" name="asset_tag" class="form-control" value="{{ $nextAssetTag }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.item') }} *</label>
                    <select name="item_id" class="form-select" required>
                        @foreach($assetItems as $it)
                            <option value="{{ $it->id }}">{{ $it->sku }} — {{ $it->localized('name') }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.store') }} *</label>
                    <select name="store_id" class="form-select" required>
                        @foreach($stores as $st)
                            <option value="{{ $st->id }}" {{ $st->is_default ? 'selected' : '' }}>{{ $st->localized('name') }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.serial_number') }}</label>
                    <input type="text" name="serial_number" class="form-control">
                </div>
                <div class="col-md-4">
                    <x-date-picker name="purchase_date" id="assetPurchaseDate" :label="__('inventory.forms.purchase_date')" />
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.purchase_cost') }}</label>
                    <input type="number" step="0.01" min="0" name="purchase_cost" class="form-control" value="0">
                </div>
                <div class="col-md-4">
                    <x-date-picker name="warranty_expiry" id="assetWarrantyDate" :label="__('inventory.forms.warranty_expiry')" />
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.assigned_staff') }}</label>
                    <select name="assigned_staff_id" class="form-select">
                        <option value="">—</option>
                        @foreach($staffList as $stf)
                            <option value="{{ $stf->id }}">{{ $stf->full_name }} ({{ $stf->employee_code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.assigned_location') }}</label>
                    <input type="text" name="assigned_location" class="form-control" placeholder="e.g. Computer Lab 1">
                </div>
                <div class="col-md-6">
                    <label class="form-label app-form-label">{{ __('inventory.forms.condition') }} *</label>
                    <select name="condition" class="form-select" required>
                        @foreach($conditions as $k => $lbl)
                            <option value="{{ $k }}" {{ $k === 'good' ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label app-form-label">{{ __('inventory.forms.status') }} *</label>
                    <select name="status" class="form-select" required>
                        @foreach($statuses as $k => $lbl)
                            <option value="{{ $k }}">{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label app-form-label">{{ __('inventory.forms.notes') }}</label>
                    <textarea name="notes" rows="2" class="form-control"></textarea>
                </div>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('inventory.actions.cancel') }}</button>
            <button type="submit" form="createAssetForm" class="btn btn-primary">{{ __('inventory.actions.save') }}</button>
        </x-slot:footer>
    </x-modal>

    <x-modal id="editAssetModal" :title="__('inventory.actions.edit')" size="lg">
        <form method="POST" action="" id="editAssetForm">
            @csrf @method('PUT')
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.store') }} *</label>
                    <select name="store_id" id="editAssetStore" class="form-select" required>
                        @foreach($stores as $st)
                            <option value="{{ $st->id }}">{{ $st->localized('name') }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.serial_number') }}</label>
                    <input type="text" name="serial_number" id="editAssetSerial" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.purchase_cost') }}</label>
                    <input type="number" step="0.01" min="0" name="purchase_cost" id="editAssetCost" class="form-control">
                </div>
                <div class="col-md-6">
                    <x-date-picker name="purchase_date" id="editAssetPurchaseDate" :label="__('inventory.forms.purchase_date')" />
                </div>
                <div class="col-md-6">
                    <x-date-picker name="warranty_expiry" id="editAssetWarrantyDate" :label="__('inventory.forms.warranty_expiry')" />
                </div>
                <div class="col-md-6">
                    <label class="form-label app-form-label">{{ __('inventory.forms.assigned_staff') }}</label>
                    <select name="assigned_staff_id" id="editAssetStaff" class="form-select">
                        <option value="">—</option>
                        @foreach($staffList as $stf)
                            <option value="{{ $stf->id }}">{{ $stf->full_name }} ({{ $stf->employee_code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label app-form-label">{{ __('inventory.forms.assigned_location') }}</label>
                    <input type="text" name="assigned_location" id="editAssetLocation" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label app-form-label">{{ __('inventory.forms.condition') }} *</label>
                    <select name="condition" id="editAssetCondition" class="form-select" required>
                        @foreach($conditions as $k => $lbl)
                            <option value="{{ $k }}">{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label app-form-label">{{ __('inventory.forms.status') }} *</label>
                    <select name="status" id="editAssetStatus" class="form-select" required>
                        @foreach($statuses as $k => $lbl)
                            <option value="{{ $k }}">{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label app-form-label">{{ __('inventory.forms.notes') }}</label>
                    <textarea name="notes" id="editAssetNotes" rows="2" class="form-control"></textarea>
                </div>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('inventory.actions.cancel') }}</button>
            <button type="submit" form="editAssetForm" class="btn btn-primary">{{ __('inventory.actions.update') }}</button>
        </x-slot:footer>
    </x-modal>
@endif
@endsection

@section('page-script')
@include('tenant.inventory.partials._datatable-init')
<script>
document.addEventListener('DOMContentLoaded', () => {
    window.initInventoryDataTable('#invAssetsTable', {
        title: @json(__('inventory.menu.assets')),
        count: {{ $assets->count() }},
        ordering: false,
        columnDefs: [{ targets: 10, orderable: false, searchable: false }],
    });

    const setDate = (id, val) => {
        const el = document.getElementById(id);
        if (!el) return;
        const iso = val ? String(val).slice(0, 10) : '';
        if (el._flatpickr) {
            iso ? el._flatpickr.setDate(iso, false) : el._flatpickr.clear();
        } else {
            el.value = iso;
        }
    };

    document.querySelectorAll('.js-edit-asset').forEach((btn) => {
        btn.addEventListener('click', () => {
            const a = JSON.parse(btn.dataset.asset || '{}');
            document.getElementById('editAssetForm').action = btn.dataset.action;
            document.getElementById('editAssetStore').value = a.store_id || '';
            document.getElementById('editAssetSerial').value = a.serial_number || '';
            document.getElementById('editAssetCost').value = a.purchase_cost ?? 0;
            setDate('editAssetPurchaseDate', a.purchase_date);
            setDate('editAssetWarrantyDate', a.warranty_expiry);
            document.getElementById('editAssetStaff').value = a.assigned_staff_id || '';
            document.getElementById('editAssetLocation').value = a.assigned_location || '';
            document.getElementById('editAssetCondition').value = a.condition || 'good';
            document.getElementById('editAssetStatus').value = a.status || 'available';
            document.getElementById('editAssetNotes').value = a.notes || '';
        });
    });
});
</script>
@endsection
