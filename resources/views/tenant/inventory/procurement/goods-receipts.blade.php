@extends('layouts.tenant')

@section('title', __('inventory.hero.grn_title'))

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
        gradient="success"
        :badge="__('inventory.hero.grn_badge')"
        badgeIcon="truck-delivery"
        :title="__('inventory.hero.grn_title')"
        :subtitle="__('inventory.hero.grn_subtitle')"
    >
        @if($canManage)
            <x-slot:actions>
                <button type="button" class="btn fw-semibold px-3 shadow-sm"
                        style="background: #fff; color: #0f766e; border-radius: .75rem; border: none;"
                        data-bs-toggle="modal" data-bs-target="#createGrnModal">
                    <i class="ti tabler-plus me-1"></i> {{ __('inventory.actions.record_grn') }}
                </button>
            </x-slot:actions>
        @endif
    </x-hero-banner>

    @include('tenant.inventory.partials._alerts')
    @include('tenant.inventory.partials._subnav')

    <div class="card border-0 shadow-sm" style="border-radius: 1rem;">
        @if($receipts->isEmpty())
            <div class="card-body">
                <x-empty-state icon="truck-off" color="success" compact :title="__('inventory.messages.empty_grn')" />
            </div>
        @else
            <div class="card-datatable pt-0">
                <table id="invGrnTable" class="datatables-basic table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th></th>
                            <th>{{ __('inventory.table.grn_number') }}</th>
                            <th>{{ __('inventory.table.received_date') }}</th>
                            <th>{{ __('inventory.forms.receipt_type') }}</th>
                            <th>{{ __('inventory.table.po_number') }}</th>
                            <th>{{ __('inventory.table.vendor') }}</th>
                            <th>{{ __('inventory.table.store') }}</th>
                            <th>{{ __('inventory.table.invoice') }}</th>
                            <th class="text-end">{{ __('inventory.table.total_amount') }}</th>
                            <th class="text-end">{{ __('inventory.table.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($receipts as $grn)
                            <tr>
                                <td></td>
                                <td class="fw-semibold font-monospace">{{ $grn->grn_number }}</td>
                                <td>{{ $grn->received_date?->format('d M Y') }}</td>
                                <td>
                                    <span class="badge bg-label-info rounded-pill">{{ $receiptTypes[$grn->receipt_type] ?? $grn->receipt_type }}</span>
                                </td>
                                <td>
                                    @if($grn->purchaseOrder)
                                        <a href="{{ route('tenant.inventory.purchase-orders.show', $grn->purchaseOrder) }}" class="font-monospace">
                                            {{ $grn->purchaseOrder->po_number }}
                                        </a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>{{ $grn->vendor?->name ?? '—' }}</td>
                                <td>{{ $grn->store?->localized('name') ?? '—' }}</td>
                                <td>{{ $grn->invoice_number ?: '—' }}</td>
                                <td class="text-end fw-bold tabular-nums">{{ $currency }}{{ number_format((float) $grn->total_amount, 2) }}</td>
                                <td class="text-end">
                                    <a href="{{ route('tenant.inventory.grns.print', $grn) }}" target="_blank"
                                       class="btn btn-sm btn-icon btn-label-secondary rounded-pill" title="{{ __('inventory.actions.print_grn') }}">
                                        <i class="ti tabler-printer"></i>
                                    </a>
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
    <x-modal id="createGrnModal" :title="__('inventory.actions.record_grn')" size="xl">
        <form method="POST" action="{{ route('tenant.inventory.grns.store') }}" id="createGrnForm">
            @csrf
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.purchase_order') }}</label>
                    <select name="purchase_order_id" id="grnPoSelect" class="form-select">
                        <option value="">{{ __('inventory.labels.select_po') }}</option>
                        @foreach($receivableOrders as $rPo)
                            <option value="{{ $rPo->id }}" {{ (int) $preselectedPoId === $rPo->id ? 'selected' : '' }}>
                                {{ $rPo->po_number }} — {{ $rPo->vendor?->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4" id="grnReceiptTypeCol">
                    <label class="form-label app-form-label">{{ __('inventory.forms.receipt_type') }}</label>
                    <select name="receipt_type" id="grnReceiptType" class="form-select">
                        <option value="direct_purchase">{{ __('inventory.receipt_types.direct_purchase') }}</option>
                        <option value="opening_stock">{{ __('inventory.receipt_types.opening_stock') }}</option>
                        <option value="donation">{{ __('inventory.receipt_types.donation') }}</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.store') }} *</label>
                    <select name="store_id" id="grnStoreSelect" class="form-select" required>
                        @foreach($stores as $st)
                            <option value="{{ $st->id }}" {{ $st->is_default ? 'selected' : '' }}>{{ $st->localized('name') }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.vendor') }}</label>
                    <select name="vendor_id" id="grnVendorSelect" class="form-select">
                        <option value="">—</option>
                        @foreach($vendors as $vnd)
                            <option value="{{ $vnd->id }}">{{ $vnd->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <x-date-picker name="received_date" id="grnReceivedDate" :label="__('inventory.forms.received_date')" :defaultToday="true" required />
                </div>
                <div class="col-md-3">
                    <label class="form-label app-form-label">{{ __('inventory.forms.invoice_number') }}</label>
                    <input type="text" name="invoice_number" class="form-control">
                </div>
                <div class="col-md-2">
                    <x-date-picker name="invoice_date" id="grnInvoiceDate" :label="__('inventory.forms.invoice_date')" />
                </div>
            </div>

            <div class="table-responsive border rounded-3 mb-3">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 40%;">{{ __('inventory.forms.item') }}</th>
                            <th style="width: 16%;">{{ __('inventory.forms.quantity') }}</th>
                            <th style="width: 18%;">{{ __('inventory.forms.unit_cost') }}</th>
                            <th style="width: 12%;">{{ __('inventory.table.tax') }} %</th>
                            <th class="text-end" style="width: 10%;">{{ __('inventory.table.line_total') }}</th>
                            <th style="width: 4%;"></th>
                        </tr>
                    </thead>
                    <tbody id="grnLinesBody"></tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" id="addGrnLineBtn">
                    <i class="ti tabler-plus me-1"></i> {{ __('inventory.actions.add_line') }}
                </button>
                <div>
                    <span class="text-muted small me-2">{{ __('inventory.labels.grand_total') }}:</span>
                    <strong class="fs-5 text-success" id="grnGrandTotal">{{ $currency }}0.00</strong>
                </div>
            </div>

            <div>
                <label class="form-label app-form-label">{{ __('inventory.forms.notes') }}</label>
                <textarea name="notes" rows="2" class="form-control"></textarea>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('inventory.actions.cancel') }}</button>
            <button type="submit" form="createGrnForm" class="btn btn-success">{{ __('inventory.actions.save') }}</button>
        </x-slot:footer>
    </x-modal>
@endif
@endsection

@section('page-script')
@include('tenant.inventory.partials._datatable-init')
@php
    $grnItemsPayload = $items->map(fn ($i) => [
        'id' => $i->id,
        'label' => $i->sku . ' — ' . $i->localized('name') . ' (' . $i->unit . ')',
        'cost' => (float) $i->standard_cost,
        'tax' => (float) $i->tax_rate,
    ])->values();
    $grnPoMapPayload = $receivableOrders->keyBy('id')->map(fn ($po) => [
        'store_id' => $po->store_id,
        'vendor_id' => $po->vendor_id,
        'items' => $po->items->map(fn ($li) => [
            'po_item_id' => $li->id,
            'item_id' => $li->item_id,
            'label' => ($li->item?->sku ?? '') . ' — ' . ($li->item?->localized('name') ?? ''),
            'pending_qty' => $li->pendingQty(),
            'unit_price' => (float) $li->unit_price,
            'tax_rate' => (float) $li->tax_rate,
        ])->filter(fn ($li) => $li['pending_qty'] > 0)->values(),
    ]);
@endphp
<script>
document.addEventListener('DOMContentLoaded', () => {
    window.initInventoryDataTable('#invGrnTable', {
        title: @json(__('inventory.menu.grns')),
        count: {{ $receipts->count() }},
        ordering: false,
        columnDefs: [{ targets: 9, orderable: false, searchable: false }],
    });

    const currency = @json($currency);
    const items = @json($grnItemsPayload);
    const poMap = @json($grnPoMapPayload);

    const body = document.getElementById('grnLinesBody');
    const poSelect = document.getElementById('grnPoSelect');
    const storeSelect = document.getElementById('grnStoreSelect');
    const vendorSelect = document.getElementById('grnVendorSelect');
    const addBtn = document.getElementById('addGrnLineBtn');
    const receiptTypeCol = document.getElementById('grnReceiptTypeCol');
    let lineIdx = 0;

    function recalcGrn() {
        let total = 0;
        body?.querySelectorAll('tr').forEach((tr) => {
            const qty = parseFloat(tr.querySelector('.grn-qty')?.value || 0);
            const cost = parseFloat(tr.querySelector('.grn-cost')?.value || 0);
            const tax = parseFloat(tr.querySelector('.grn-tax')?.value || 0);
            const line = qty * cost * (1 + tax / 100);
            total += line;
            const out = tr.querySelector('.grn-line-total');
            if (out) out.textContent = currency + line.toFixed(2);
        });
        const gEl = document.getElementById('grnGrandTotal');
        if (gEl) gEl.textContent = currency + total.toFixed(2);
    }

    function addDirectLine() {
        if (!body) return;
        const idx = lineIdx++;
        const opts = items.map(i => `<option value="${i.id}" data-cost="${i.cost}" data-tax="${i.tax}">${i.label}</option>`).join('');
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><select name="items[${idx}][item_id]" class="form-select form-select-sm grn-item" required><option value="">{{ __('inventory.labels.select_item') }}</option>${opts}</select></td>
            <td><input type="number" step="0.01" min="0.01" name="items[${idx}][quantity]" class="form-control form-control-sm grn-qty" value="1" required></td>
            <td><input type="number" step="0.01" min="0" name="items[${idx}][unit_cost]" class="form-control form-control-sm grn-cost" value="0" required></td>
            <td><input type="number" step="0.01" min="0" max="100" name="items[${idx}][tax_rate]" class="form-control form-control-sm grn-tax" value="0"></td>
            <td class="text-end fw-semibold grn-line-total">${currency}0.00</td>
            <td><button type="button" class="btn btn-xs btn-icon btn-label-danger grn-remove"><i class="ti tabler-x"></i></button></td>
        `;
        body.appendChild(tr);

        tr.querySelector('.grn-item').addEventListener('change', function () {
            const sel = this.options[this.selectedIndex];
            if (sel && sel.value) {
                tr.querySelector('.grn-cost').value = sel.dataset.cost || 0;
                tr.querySelector('.grn-tax').value = sel.dataset.tax || 0;
                recalcGrn();
            }
        });
        tr.querySelectorAll('.grn-qty, .grn-cost, .grn-tax').forEach(el => el.addEventListener('input', recalcGrn));
        tr.querySelector('.grn-remove').addEventListener('click', () => { tr.remove(); recalcGrn(); });
        recalcGrn();
    }

    function applyPoSelection() {
        if (!body || !poSelect) return;
        const poId = poSelect.value;
        body.innerHTML = '';
        lineIdx = 0;

        if (poId && poMap[poId]) {
            const po = poMap[poId];
            if (storeSelect) storeSelect.value = po.store_id;
            if (vendorSelect) vendorSelect.value = po.vendor_id || '';
            receiptTypeCol?.classList.add('d-none');
            addBtn?.classList.add('d-none');

            po.items.forEach((li) => {
                const idx = lineIdx++;
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>
                        <input type="hidden" name="items[${idx}][purchase_order_item_id]" value="${li.po_item_id}">
                        <input type="hidden" name="items[${idx}][item_id]" value="${li.item_id}">
                        <span class="fw-semibold small">${li.label}</span>
                        <div class="text-muted" style="font-size:0.72rem;">Pending: ${li.pending_qty}</div>
                    </td>
                    <td><input type="number" step="0.01" min="0" max="${li.pending_qty}" name="items[${idx}][quantity]" class="form-control form-control-sm grn-qty" value="${li.pending_qty}" required></td>
                    <td><input type="number" step="0.01" min="0" name="items[${idx}][unit_cost]" class="form-control form-control-sm grn-cost" value="${li.unit_price}" required></td>
                    <td><input type="number" step="0.01" min="0" max="100" name="items[${idx}][tax_rate]" class="form-control form-control-sm grn-tax" value="${li.tax_rate}"></td>
                    <td class="text-end fw-semibold grn-line-total">${currency}0.00</td>
                    <td></td>
                `;
                body.appendChild(tr);
                tr.querySelectorAll('.grn-qty, .grn-cost, .grn-tax').forEach(el => el.addEventListener('input', recalcGrn));
            });
            recalcGrn();
        } else {
            receiptTypeCol?.classList.remove('d-none');
            addBtn?.classList.remove('d-none');
            addDirectLine();
        }
    }

    addBtn?.addEventListener('click', addDirectLine);
    poSelect?.addEventListener('change', applyPoSelection);
    applyPoSelection();

    @if($preselectedPoId > 0)
        const grnModalEl = document.getElementById('createGrnModal');
        if (grnModalEl && window.bootstrap) {
            new window.bootstrap.Modal(grnModalEl).show();
        }
    @endif
});
</script>
@endsection
