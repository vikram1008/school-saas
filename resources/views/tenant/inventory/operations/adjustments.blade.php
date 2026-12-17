@extends('layouts.tenant')

@section('title', __('inventory.hero.adjustments_title'))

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
@php
    $currency = \App\Helpers\Helpers::currencySymbol();
    $typeLabels = \App\Models\InventoryStockMovement::typeLabels();
    $adjTypes = [
        'opening_stock' => $typeLabels['opening_stock'],
        'adjustment_in' => $typeLabels['adjustment_in'],
        'adjustment_out' => $typeLabels['adjustment_out'],
        'damaged' => $typeLabels['damaged'],
        'lost' => $typeLabels['lost'],
    ];
@endphp

<div class="container-xxl flex-grow-1 container-p-y">
    <x-hero-banner
        gradient="dark"
        :badge="__('inventory.hero.adjustments_badge')"
        badgeIcon="adjustments"
        :title="__('inventory.hero.adjustments_title')"
        :subtitle="__('inventory.hero.adjustments_subtitle')"
    >
        @if($canManage)
            <x-slot:actions>
                <button type="button" class="btn fw-semibold px-3 shadow-sm"
                        style="background: #fff; color: #0f172a; border-radius: .75rem; border: none;"
                        data-bs-toggle="modal" data-bs-target="#createAdjustmentModal">
                    <i class="ti tabler-plus me-1"></i> {{ __('inventory.actions.adjust_stock') }}
                </button>
            </x-slot:actions>
        @endif
    </x-hero-banner>

    @include('tenant.inventory.partials._alerts')
    @include('tenant.inventory.partials._subnav')

    <div class="card border-0 shadow-sm" style="border-radius: 1rem;">
        @if($adjustments->isEmpty())
            <div class="card-body">
                <x-empty-state icon="adjustments-off" color="secondary" compact :title="__('inventory.messages.empty_adjustments')" />
            </div>
        @else
            <div class="card-datatable pt-0">
                <table id="invAdjustmentsTable" class="datatables-basic table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th></th>
                            <th>{{ __('inventory.table.movement_number') }}</th>
                            <th>{{ __('inventory.table.date') }}</th>
                            <th>{{ __('inventory.table.item') }}</th>
                            <th>{{ __('inventory.table.store') }}</th>
                            <th>{{ __('inventory.table.type') }}</th>
                            <th class="text-end">{{ __('inventory.table.qty') }}</th>
                            <th class="text-end">{{ __('inventory.table.balance_after') }}</th>
                            <th class="text-end">{{ __('inventory.table.total_amount') }}</th>
                            <th>{{ __('inventory.forms.notes') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($adjustments as $mov)
                            <tr>
                                <td></td>
                                <td class="fw-semibold font-monospace">{{ $mov->movement_number }}</td>
                                <td>{{ $mov->movement_date?->format('d M Y') }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $mov->item?->localized('name') }}</div>
                                    <small class="text-muted">{{ $mov->item?->sku }}</small>
                                </td>
                                <td>{{ $mov->store?->localized('name') }}</td>
                                <td>
                                    <span class="badge bg-label-{{ $mov->badgeColor() }} rounded-pill">
                                        {{ $typeLabels[$mov->movement_type] ?? $mov->movement_type }}
                                    </span>
                                </td>
                                <td class="text-end fw-bold tabular-nums text-{{ $mov->direction === 'in' ? 'success' : 'danger' }}">
                                    {{ $mov->direction === 'in' ? '+' : '−' }}{{ number_format((float) $mov->quantity, 2) }} {{ $mov->item?->unit }}
                                </td>
                                <td class="text-end tabular-nums">{{ number_format((float) $mov->balance_after, 2) }}</td>
                                <td class="text-end tabular-nums">{{ $currency }}{{ number_format((float) $mov->total_cost, 2) }}</td>
                                <td class="small text-muted">{{ $mov->notes }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

@if($canManage)
    <x-modal id="createAdjustmentModal" :title="__('inventory.actions.adjust_stock')" size="lg">
        <form method="POST" action="{{ route('tenant.inventory.adjustments.store') }}" id="createAdjustmentForm">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label app-form-label">{{ __('inventory.forms.store') }} *</label>
                    <select name="store_id" class="form-select" required>
                        @foreach($stores as $st)
                            <option value="{{ $st->id }}" {{ $st->is_default ? 'selected' : '' }}>{{ $st->localized('name') }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label app-form-label">{{ __('inventory.forms.item') }} *</label>
                    <select name="item_id" id="adjItemSelect" class="form-select" required>
                        @foreach($items as $it)
                            <option value="{{ $it->id }}" data-cost="{{ (float) $it->standard_cost }}">
                                {{ $it->sku }} — {{ $it->localized('name') }} ({{ $it->unit }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label app-form-label">{{ __('inventory.forms.adjustment_type') }} *</label>
                    <select name="movement_type" id="adjTypeSelect" class="form-select" required>
                        @foreach($adjTypes as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <x-date-picker name="movement_date" id="adjDate" :label="__('inventory.forms.adjustment_date')" :defaultToday="true" required />
                </div>
                <div class="col-md-6">
                    <label class="form-label app-form-label">{{ __('inventory.forms.quantity') }} *</label>
                    <input type="number" step="0.01" min="0.01" name="quantity" class="form-control" required>
                </div>
                <div class="col-md-6" id="adjCostCol">
                    <label class="form-label app-form-label">{{ __('inventory.forms.unit_cost') }}</label>
                    <input type="number" step="0.01" min="0" name="unit_cost" id="adjUnitCost" class="form-control" value="0">
                </div>
                <div class="col-12">
                    <label class="form-label app-form-label">{{ __('inventory.forms.reason_required') }} *</label>
                    <textarea name="notes" rows="2" class="form-control" required placeholder="Physical audit count variance or damage details…"></textarea>
                </div>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('inventory.actions.cancel') }}</button>
            <button type="submit" form="createAdjustmentForm" class="btn btn-primary">{{ __('inventory.actions.save') }}</button>
        </x-slot:footer>
    </x-modal>
@endif
@endsection

@section('page-script')
@include('tenant.inventory.partials._datatable-init')
<script>
document.addEventListener('DOMContentLoaded', () => {
    window.initInventoryDataTable('#invAdjustmentsTable', {
        title: @json(__('inventory.menu.adjustments')),
        count: {{ $adjustments->count() }},
        ordering: false,
    });

    const typeEl = document.getElementById('adjTypeSelect');
    const costCol = document.getElementById('adjCostCol');
    const itemEl = document.getElementById('adjItemSelect');
    const costEl = document.getElementById('adjUnitCost');

    const syncType = () => {
        const inward = ['opening_stock', 'adjustment_in'].includes(typeEl?.value);
        costCol?.classList.toggle('d-none', !inward);
    };
    const syncCost = () => {
        const sel = itemEl?.options[itemEl.selectedIndex];
        if (sel && costEl) costEl.value = sel.dataset.cost || 0;
    };

    typeEl?.addEventListener('change', syncType);
    itemEl?.addEventListener('change', syncCost);
    syncType();
    syncCost();
});
</script>
@endsection
