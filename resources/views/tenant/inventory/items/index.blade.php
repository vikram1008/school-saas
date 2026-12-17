@extends('layouts.tenant')

@section('title', __('inventory.hero.items_title'))

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
        'resources/assets/vendor/libs/select2/select2.scss',
    ])
@endsection

@section('vendor-script')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
        'resources/assets/vendor/libs/select2/select2.js',
    ])
@endsection

@section('content')
@php
    $currency = \App\Helpers\Helpers::currencySymbol();
    $itemTypeLabels = \App\Models\InventoryCategory::itemTypeLabels();
@endphp
<div class="container-xxl flex-grow-1 container-p-y">
    <x-hero-banner
        gradient="primary"
        :badge="__('inventory.hero.items_badge')"
        badgeIcon="box"
        :title="__('inventory.hero.items_title')"
        :subtitle="__('inventory.hero.items_subtitle')"
    >
        <x-slot:actions>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('tenant.inventory.items.barcodes') }}" target="_blank"
                   class="btn fw-semibold px-3"
                   style="background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.32); color: #fff; border-radius: .75rem;">
                    <i class="ti tabler-barcode me-1"></i> {{ __('inventory.actions.print_barcodes') }}
                </a>
                @if($canManage)
                    <button type="button" class="btn fw-semibold px-3 shadow-sm"
                            style="background: #fff; color: #4f46e5; border-radius: .75rem; border: none;"
                            data-bs-toggle="modal" data-bs-target="#createItemModal">
                        <i class="ti tabler-plus me-1"></i> {{ __('inventory.actions.add_item') }}
                    </button>
                @endif
            </div>
        </x-slot:actions>
    </x-hero-banner>

    @include('tenant.inventory.partials._alerts')
    @include('tenant.inventory.partials._subnav')

    {{-- Filters --}}
    <x-card bordered class="mb-4">
        <form method="GET" action="{{ route('tenant.inventory.items.index') }}" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label app-form-label">{{ __('inventory.filters.category') }}</label>
                <select name="category_id" class="form-select">
                    <option value="">{{ __('inventory.filters.all_categories') }}</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ (int) $filters['category_id'] === $cat->id ? 'selected' : '' }}>
                            {{ $cat->localized('name') }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label app-form-label">{{ __('inventory.filters.store') }}</label>
                <select name="store_id" class="form-select">
                    <option value="">{{ __('inventory.filters.all_stores') }}</option>
                    @foreach($stores as $st)
                        <option value="{{ $st->id }}" {{ (int) $filters['store_id'] === $st->id ? 'selected' : '' }}>
                            {{ $st->localized('name') }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label app-form-label">{{ __('inventory.filters.item_type') }}</label>
                <select name="item_type" class="form-select">
                    <option value="">{{ __('inventory.filters.all_types') }}</option>
                    @foreach($itemTypeLabels as $typeKey => $typeLabel)
                        <option value="{{ $typeKey }}" {{ $filters['item_type'] === $typeKey ? 'selected' : '' }}>{{ $typeLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label app-form-label">{{ __('inventory.filters.health') }}</label>
                <select name="health" class="form-select">
                    <option value="">{{ __('inventory.filters.all_health') }}</option>
                    <option value="healthy" {{ $filters['health'] === 'healthy' ? 'selected' : '' }}>{{ __('inventory.health.healthy') }}</option>
                    <option value="low_stock" {{ $filters['health'] === 'low_stock' ? 'selected' : '' }}>{{ __('inventory.health.low_stock') }}</option>
                    <option value="out_of_stock" {{ $filters['health'] === 'out_of_stock' ? 'selected' : '' }}>{{ __('inventory.health.out_of_stock') }}</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100">{{ __('inventory.filters.apply') }}</button>
                <a href="{{ route('tenant.inventory.items.index') }}" class="btn btn-outline-secondary" title="{{ __('inventory.filters.reset') }}">
                    <i class="ti tabler-refresh"></i>
                </a>
            </div>
        </form>
    </x-card>

    {{-- Items DataTable --}}
    <div class="card border-0 shadow-sm" style="border-radius: 1rem;">
        @if($items->isEmpty())
            <div class="card-body">
                <x-empty-state icon="box-off" color="primary" compact :title="__('inventory.messages.empty_items')" />
            </div>
        @else
            <div class="card-datatable pt-0">
                <table id="inventoryItemsTable" class="datatables-basic table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th></th>
                            <th>{{ __('inventory.table.sku') }}</th>
                            <th>{{ __('inventory.table.item') }}</th>
                            <th>{{ __('inventory.table.category') }}</th>
                            <th>{{ __('inventory.table.type') }}</th>
                            <th class="text-end">{{ __('inventory.table.on_hand') }}</th>
                            <th class="text-end">{{ __('inventory.table.issued_out') }}</th>
                            <th class="text-end">{{ __('inventory.table.reorder_level') }}</th>
                            <th class="text-end">{{ __('inventory.table.valuation') }}</th>
                            <th class="text-center">{{ __('inventory.table.status') }}</th>
                            <th class="text-end">{{ __('inventory.table.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $item)
                            @php
                                $qty = $item->totalQuantity();
                                $issuedOut = round((float) $item->stocks->sum('issued_out_quantity'), 2);
                                $val = $item->totalValuation();
                                $healthKey = $item->stockHealthStatus();
                                $healthColor = match ($healthKey) {
                                    'out_of_stock' => 'danger',
                                    'low_stock' => 'warning',
                                    default => 'success',
                                };
                            @endphp
                            <tr>
                                <td></td>
                                <td>
                                    <span class="badge bg-label-secondary font-monospace">{{ $item->sku }}</span>
                                    @if($item->rack_location)
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ $item->rack_location }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-semibold text-heading">{{ $item->localized('name') }}</div>
                                    @if($item->preferredVendor)
                                        <small class="text-muted">{{ $item->preferredVendor->name }}</small>
                                    @endif
                                </td>
                                <td>{{ $item->category?->localized('name') ?? '—' }}</td>
                                <td>
                                    <span class="badge bg-label-{{ $item->item_type === 'fixed_asset' ? 'info' : 'primary' }} rounded-pill">
                                        {{ $itemTypeLabels[$item->item_type] ?? $item->item_type }}
                                    </span>
                                </td>
                                <td class="text-end fw-bold tabular-nums">
                                    {{ number_format($qty, 2) }} <small class="text-muted">{{ $item->unit }}</small>
                                    @if($item->stocks->count() > 1)
                                        <div class="text-muted" style="font-size: 0.7rem;">
                                            {{ $item->stocks->filter(fn($s) => $s->quantity_on_hand > 0)->map(fn($s) => ($s->store?->code ?? '') . ': ' . (float) $s->quantity_on_hand)->implode(' · ') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-end tabular-nums">{{ number_format($issuedOut, 2) }}</td>
                                <td class="text-end tabular-nums">{{ number_format((float) $item->reorder_level, 2) }}</td>
                                <td class="text-end fw-semibold tabular-nums">{{ $currency }}{{ number_format($val, 2) }}</td>
                                <td class="text-center">
                                    <span class="badge bg-label-{{ $healthColor }} rounded-pill">{{ __('inventory.health.' . $healthKey) }}</span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('tenant.inventory.items.barcodes', ['ids' => $item->id]) }}" target="_blank"
                                           class="btn btn-sm btn-icon btn-label-secondary rounded-pill" title="{{ __('inventory.actions.print_barcodes') }}">
                                            <i class="ti tabler-barcode"></i>
                                        </a>
                                        @if($canManage)
                                            <button type="button" class="btn btn-sm btn-icon btn-label-primary rounded-pill js-edit-item"
                                                    data-bs-toggle="modal" data-bs-target="#editItemModal"
                                                    data-item='@json($item)'
                                                    data-action="{{ route('tenant.inventory.items.update', $item) }}"
                                                    title="{{ __('inventory.actions.edit') }}">
                                                <i class="ti tabler-edit"></i>
                                            </button>
                                            <form method="POST" action="{{ route('tenant.inventory.items.destroy', $item) }}"
                                                  onsubmit="return confirm('{{ __('inventory.messages.confirm_delete') }}');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-icon btn-label-danger rounded-pill" title="{{ __('inventory.actions.delete') }}">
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
    {{-- Create Item Modal --}}
    <x-modal id="createItemModal" :title="__('inventory.actions.add_item')" size="lg">
        <form method="POST" action="{{ route('tenant.inventory.items.store') }}" id="createItemForm">
            @csrf
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.sku') }} <span class="text-danger">*</span></label>
                    <input type="text" name="sku" class="form-control" value="{{ old('sku', $nextSku) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.barcode') }}</label>
                    <input type="text" name="barcode" class="form-control" value="{{ old('barcode') }}" placeholder="Auto from SKU">
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.rack_location') }}</label>
                    <input type="text" name="rack_location" class="form-control" value="{{ old('rack_location') }}" placeholder="e.g. Rack A-3">
                </div>
                <div class="col-md-6">
                    <label class="form-label app-form-label">{{ __('inventory.forms.name') }} <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" data-hindi-target="#createItemNameHi" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label app-form-label">{{ __('inventory.forms.name_hi') }}</label>
                    <input type="text" name="name_hi" id="createItemNameHi" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.category') }} <span class="text-danger">*</span></label>
                    <select name="category_id" class="form-select inv-modal-select2" required>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->localized('name') }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.item_type') }} <span class="text-danger">*</span></label>
                    <select name="item_type" class="form-select" required>
                        @foreach($itemTypeLabels as $typeKey => $typeLabel)
                            <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.unit') }} <span class="text-danger">*</span></label>
                    <select name="unit" class="form-select" required>
                        @foreach($units as $uKey => $uLabel)
                            <option value="{{ $uKey }}">{{ $uLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.reorder_level') }} <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" name="reorder_level" class="form-control" value="5" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.standard_cost') }} <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" name="standard_cost" class="form-control" value="0" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.tax_rate') }}</label>
                    <input type="number" step="0.01" min="0" max="100" name="tax_rate" class="form-control" value="0">
                </div>
                <div class="col-md-6">
                    <label class="form-label app-form-label">{{ __('inventory.forms.preferred_vendor') }}</label>
                    <select name="preferred_vendor_id" class="form-select inv-modal-select2">
                        <option value="">—</option>
                        @foreach($vendors as $vnd)
                            <option value="{{ $vnd->id }}">{{ $vnd->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label app-form-label">{{ __('inventory.forms.opening_qty') }}</label>
                    <input type="number" step="0.01" min="0" name="opening_qty" class="form-control" value="0">
                </div>
                <div class="col-md-3">
                    <label class="form-label app-form-label">{{ __('inventory.forms.opening_store') }}</label>
                    <select name="opening_store_id" class="form-select">
                        <option value="">—</option>
                        @foreach($stores as $st)
                            <option value="{{ $st->id }}" {{ $st->is_default ? 'selected' : '' }}>{{ $st->localized('name') }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label app-form-label">{{ __('inventory.forms.description') }}</label>
                    <textarea name="description" rows="2" class="form-control"></textarea>
                </div>
                <div class="col-md-6">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="track_assets" value="1" id="createTrackAssets">
                        <label class="form-check-label" for="createTrackAssets">{{ __('inventory.forms.track_assets') }}</label>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="createItemActive" checked>
                        <label class="form-check-label" for="createItemActive">{{ __('inventory.forms.is_active') }}</label>
                    </div>
                </div>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('inventory.actions.cancel') }}</button>
            <button type="submit" form="createItemForm" class="btn btn-primary">{{ __('inventory.actions.save') }}</button>
        </x-slot:footer>
    </x-modal>

    {{-- Edit Item Modal --}}
    <x-modal id="editItemModal" :title="__('inventory.actions.edit')" size="lg">
        <form method="POST" action="" id="editItemForm">
            @csrf
            @method('PUT')
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.sku') }} <span class="text-danger">*</span></label>
                    <input type="text" name="sku" id="editItemSku" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.barcode') }}</label>
                    <input type="text" name="barcode" id="editItemBarcode" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.rack_location') }}</label>
                    <input type="text" name="rack_location" id="editItemRack" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label app-form-label">{{ __('inventory.forms.name') }} <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="editItemName" class="form-control" data-hindi-target="#editItemNameHi" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label app-form-label">{{ __('inventory.forms.name_hi') }}</label>
                    <input type="text" name="name_hi" id="editItemNameHi" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.category') }} <span class="text-danger">*</span></label>
                    <select name="category_id" id="editItemCategory" class="form-select" required>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->localized('name') }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.item_type') }} <span class="text-danger">*</span></label>
                    <select name="item_type" id="editItemType" class="form-select" required>
                        @foreach($itemTypeLabels as $typeKey => $typeLabel)
                            <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.unit') }} <span class="text-danger">*</span></label>
                    <select name="unit" id="editItemUnit" class="form-select" required>
                        @foreach($units as $uKey => $uLabel)
                            <option value="{{ $uKey }}">{{ $uLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.reorder_level') }} <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" name="reorder_level" id="editItemReorder" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.standard_cost') }} <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" name="standard_cost" id="editItemCost" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.tax_rate') }}</label>
                    <input type="number" step="0.01" min="0" max="100" name="tax_rate" id="editItemTax" class="form-control">
                </div>
                <div class="col-md-12">
                    <label class="form-label app-form-label">{{ __('inventory.forms.preferred_vendor') }}</label>
                    <select name="preferred_vendor_id" id="editItemVendor" class="form-select">
                        <option value="">—</option>
                        @foreach($vendors as $vnd)
                            <option value="{{ $vnd->id }}">{{ $vnd->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label app-form-label">{{ __('inventory.forms.description') }}</label>
                    <textarea name="description" id="editItemDesc" rows="2" class="form-control"></textarea>
                </div>
                <div class="col-md-6">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="track_assets" value="1" id="editItemTrackAssets">
                        <label class="form-check-label" for="editItemTrackAssets">{{ __('inventory.forms.track_assets') }}</label>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editItemActive">
                        <label class="form-check-label" for="editItemActive">{{ __('inventory.forms.is_active') }}</label>
                    </div>
                </div>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('inventory.actions.cancel') }}</button>
            <button type="submit" form="editItemForm" class="btn btn-primary">{{ __('inventory.actions.update') }}</button>
        </x-slot:footer>
    </x-modal>
@endif
@endsection

@section('page-script')
@include('tenant.inventory.partials._datatable-init')
<script>
document.addEventListener('DOMContentLoaded', function () {
    window.initInventoryDataTable('#inventoryItemsTable', {
        title: @json(__('inventory.menu.items')),
        count: {{ $items->count() }},
        order: [[2, 'asc']],
        columnDefs: [
            { targets: 1, responsivePriority: 2 },
            { targets: 2, responsivePriority: 1 },
            { targets: 5, responsivePriority: 2 },
            { targets: 9, responsivePriority: 3 },
            { targets: 10, orderable: false, searchable: false, responsivePriority: 1 },
        ],
    });

    if (window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) {
        const modalEl = document.getElementById('createItemModal');
        if (modalEl) {
            window.jQuery('#createItemModal .inv-modal-select2').select2({
                width: '100%',
                dropdownParent: window.jQuery(modalEl),
            });
        }
    }

    document.querySelectorAll('.js-edit-item').forEach((btn) => {
        btn.addEventListener('click', () => {
            const item = JSON.parse(btn.dataset.item || '{}');
            document.getElementById('editItemForm').action = btn.dataset.action;
            document.getElementById('editItemSku').value = item.sku || '';
            document.getElementById('editItemBarcode').value = item.barcode || '';
            document.getElementById('editItemRack').value = item.rack_location || '';
            document.getElementById('editItemName').value = item.name || '';
            document.getElementById('editItemNameHi').value = item.name_hi || '';
            document.getElementById('editItemCategory').value = item.category_id || '';
            document.getElementById('editItemType').value = item.item_type || 'consumable';
            document.getElementById('editItemUnit').value = item.unit || 'pcs';
            document.getElementById('editItemReorder').value = item.reorder_level ?? 0;
            document.getElementById('editItemCost').value = item.standard_cost ?? 0;
            document.getElementById('editItemTax').value = item.tax_rate ?? 0;
            document.getElementById('editItemVendor').value = item.preferred_vendor_id || '';
            document.getElementById('editItemDesc').value = item.description || '';
            document.getElementById('editItemTrackAssets').checked = Boolean(item.track_assets);
            document.getElementById('editItemActive').checked = Boolean(item.is_active);
        });
    });
});
</script>
@endsection
