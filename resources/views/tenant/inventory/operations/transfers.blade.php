@extends('layouts.tenant')

@section('title', __('inventory.hero.transfers_title'))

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
<div class="container-xxl flex-grow-1 container-p-y">
    <x-hero-banner
        gradient="info"
        :badge="__('inventory.hero.transfers_badge')"
        badgeIcon="transfer"
        :title="__('inventory.hero.transfers_title')"
        :subtitle="__('inventory.hero.transfers_subtitle')"
    >
        @if($canManage)
            <x-slot:actions>
                <button type="button" class="btn fw-semibold px-3 shadow-sm"
                        style="background: #fff; color: #0369a1; border-radius: .75rem; border: none;"
                        data-bs-toggle="modal" data-bs-target="#createTransferModal">
                    <i class="ti tabler-plus me-1"></i> {{ __('inventory.actions.transfer_stock') }}
                </button>
            </x-slot:actions>
        @endif
    </x-hero-banner>

    @include('tenant.inventory.partials._alerts')
    @include('tenant.inventory.partials._subnav')

    <div class="card border-0 shadow-sm" style="border-radius: 1rem;">
        @if($transfers->isEmpty())
            <div class="card-body">
                <x-empty-state icon="transfer" color="info" compact :title="__('inventory.messages.empty_transfers')" />
            </div>
        @else
            <div class="card-datatable pt-0">
                <table id="invTransfersTable" class="datatables-basic table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th></th>
                            <th>{{ __('inventory.table.transfer_number') }}</th>
                            <th>{{ __('inventory.table.transfer_date') }}</th>
                            <th>{{ __('inventory.table.from_to') }}</th>
                            <th>{{ __('inventory.table.item') }}</th>
                            <th>{{ __('inventory.labels.created_by') }}</th>
                            <th>{{ __('inventory.forms.notes') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($transfers as $trf)
                            <tr>
                                <td></td>
                                <td class="fw-semibold font-monospace">{{ $trf->transfer_number }}</td>
                                <td>{{ $trf->transfer_date?->format('d M Y') }}</td>
                                <td>
                                    <span class="fw-semibold">{{ $trf->fromStore?->localized('name') }}</span>
                                    <i class="ti tabler-arrow-right mx-1 text-primary"></i>
                                    <span class="fw-semibold text-primary">{{ $trf->toStore?->localized('name') }}</span>
                                </td>
                                <td class="small">
                                    {{ $trf->items->map(fn($li) => ($li->item?->localized('name') ?? 'Item') . ' × ' . (float) $li->quantity)->implode(', ') }}
                                </td>
                                <td>{{ $trf->creator?->name ?? '—' }}</td>
                                <td class="small text-muted">{{ $trf->notes ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

@if($canManage)
    <x-modal id="createTransferModal" :title="__('inventory.actions.transfer_stock')" size="lg">
        <form method="POST" action="{{ route('tenant.inventory.transfers.store') }}" id="createTransferForm">
            @csrf
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.from_store') }} *</label>
                    <select name="from_store_id" id="trfFromStore" class="form-select" required>
                        @foreach($stores as $st)
                            <option value="{{ $st->id }}" {{ $st->is_default ? 'selected' : '' }}>{{ $st->localized('name') }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.to_store') }} *</label>
                    <select name="to_store_id" id="trfToStore" class="form-select" required>
                        @foreach($stores as $st)
                            <option value="{{ $st->id }}" {{ !$st->is_default ? 'selected' : '' }}>{{ $st->localized('name') }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <x-date-picker name="transfer_date" id="trfDate" :label="__('inventory.forms.transfer_date')" :defaultToday="true" required />
                </div>
            </div>

            <div class="table-responsive border rounded-3 mb-3">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 55%;">{{ __('inventory.forms.item') }}</th>
                            <th style="width: 20%;">{{ __('inventory.labels.available_stock') }}</th>
                            <th style="width: 20%;">{{ __('inventory.forms.quantity') }}</th>
                            <th style="width: 5%;"></th>
                        </tr>
                    </thead>
                    <tbody id="trfLinesBody"></tbody>
                </table>
            </div>

            <div class="mb-3">
                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" id="addTrfLineBtn">
                    <i class="ti tabler-plus me-1"></i> {{ __('inventory.actions.add_line') }}
                </button>
            </div>

            <div>
                <label class="form-label app-form-label">{{ __('inventory.forms.notes') }}</label>
                <textarea name="notes" rows="2" class="form-control"></textarea>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('inventory.actions.cancel') }}</button>
            <button type="submit" form="createTransferForm" class="btn btn-info">{{ __('inventory.actions.transfer_stock') }}</button>
        </x-slot:footer>
    </x-modal>
@endif
@endsection

@section('page-script')
@include('tenant.inventory.partials._datatable-init')
@php
    $transferItemsPayload = $items->map(fn ($i) => [
        'id' => $i->id,
        'label' => $i->sku . ' — ' . $i->localized('name') . ' (' . $i->unit . ')',
    ])->values();
@endphp
<script>
document.addEventListener('DOMContentLoaded', () => {
    window.initInventoryDataTable('#invTransfersTable', {
        title: @json(__('inventory.menu.transfers')),
        count: {{ $transfers->count() }},
        ordering: false,
    });

    const stockLookupUrl = @json(route('tenant.inventory.store-stock-lookup'));
    const items = @json($transferItemsPayload);
    let storeStocks = {};
    let idxCounter = 0;

    const fromSelect = document.getElementById('trfFromStore');
    const body = document.getElementById('trfLinesBody');

    function refreshAvail() {
        body?.querySelectorAll('tr').forEach((tr) => {
            const sel = tr.querySelector('.trf-item');
            const badge = tr.querySelector('.trf-avail');
            if (!badge) return;
            if (!sel?.value) { badge.textContent = '—'; return; }
            const qty = Number(storeStocks[sel.value]?.qty ?? 0);
            badge.textContent = qty.toFixed(2);
            badge.className = 'badge rounded-pill trf-avail bg-label-' + (qty > 0 ? 'success' : 'danger');
        });
    }

    function loadSourceStock() {
        if (!fromSelect?.value) return;
        fetch(stockLookupUrl + '?store_id=' + encodeURIComponent(fromSelect.value))
            .then(r => r.json())
            .then(d => { storeStocks = d.stocks || {}; refreshAvail(); });
    }

    function addLine() {
        if (!body) return;
        const idx = idxCounter++;
        const opts = items.map(i => `<option value="${i.id}">${i.label}</option>`).join('');
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><select name="items[${idx}][item_id]" class="form-select form-select-sm trf-item" required><option value="">{{ __('inventory.labels.select_item') }}</option>${opts}</select></td>
            <td><span class="badge bg-label-secondary rounded-pill trf-avail">—</span></td>
            <td><input type="number" step="0.01" min="0.01" name="items[${idx}][quantity]" class="form-control form-control-sm" value="1" required></td>
            <td><button type="button" class="btn btn-xs btn-icon btn-label-danger trf-remove"><i class="ti tabler-x"></i></button></td>
        `;
        body.appendChild(tr);
        tr.querySelector('.trf-item').addEventListener('change', refreshAvail);
        tr.querySelector('.trf-remove').addEventListener('click', () => tr.remove());
        refreshAvail();
    }

    fromSelect?.addEventListener('change', loadSourceStock);
    document.getElementById('addTrfLineBtn')?.addEventListener('click', addLine);
    if (body && body.children.length === 0) addLine();
    loadSourceStock();
});
</script>
@endsection
