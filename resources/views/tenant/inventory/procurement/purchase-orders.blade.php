@extends('layouts.tenant')

@section('title', __('inventory.hero.po_title'))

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
        gradient="primary"
        :badge="__('inventory.hero.po_badge')"
        badgeIcon="file-invoice"
        :title="__('inventory.hero.po_title')"
        :subtitle="__('inventory.hero.po_subtitle')"
    >
        @if($canManage)
            <x-slot:actions>
                <button type="button" class="btn fw-semibold px-3 shadow-sm"
                        style="background: #fff; color: #4f46e5; border-radius: .75rem; border: none;"
                        data-bs-toggle="modal" data-bs-target="#createPoModal">
                    <i class="ti tabler-plus me-1"></i> {{ __('inventory.actions.create_po') }}
                </button>
            </x-slot:actions>
        @endif
    </x-hero-banner>

    @include('tenant.inventory.partials._alerts')
    @include('tenant.inventory.partials._subnav')

    {{-- Filters --}}
    <x-card bordered class="mb-4">
        <form method="GET" action="{{ route('tenant.inventory.purchase-orders.index') }}" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label app-form-label">{{ __('inventory.forms.status') }}</label>
                <select name="status" class="form-select">
                    <option value="">{{ __('inventory.filters.all_health') }}</option>
                    @foreach($statusLabels as $sKey => $sLabel)
                        <option value="{{ $sKey }}" {{ $filters['status'] === $sKey ? 'selected' : '' }}>{{ $sLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label app-form-label">{{ __('inventory.filters.vendor') }}</label>
                <select name="vendor_id" class="form-select">
                    <option value="">{{ __('inventory.filters.all_vendors') }}</option>
                    @foreach($vendors as $vnd)
                        <option value="{{ $vnd->id }}" {{ (int) $filters['vendor_id'] === $vnd->id ? 'selected' : '' }}>{{ $vnd->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100">{{ __('inventory.filters.apply') }}</button>
                <a href="{{ route('tenant.inventory.purchase-orders.index') }}" class="btn btn-outline-secondary">
                    <i class="ti tabler-refresh"></i>
                </a>
            </div>
        </form>
    </x-card>

    <div class="card border-0 shadow-sm" style="border-radius: 1rem;">
        @if($orders->isEmpty())
            <div class="card-body">
                <x-empty-state icon="file-off" color="primary" compact :title="__('inventory.messages.empty_po')" />
            </div>
        @else
            <div class="card-datatable pt-0">
                <table id="invPoTable" class="datatables-basic table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th></th>
                            <th>{{ __('inventory.table.po_number') }}</th>
                            <th>{{ __('inventory.table.order_date') }}</th>
                            <th>{{ __('inventory.table.vendor') }}</th>
                            <th>{{ __('inventory.table.store') }}</th>
                            <th class="text-center">{{ __('inventory.table.items_count') }}</th>
                            <th class="text-end">{{ __('inventory.table.total_amount') }}</th>
                            <th class="text-center">{{ __('inventory.table.status') }}</th>
                            <th class="text-end">{{ __('inventory.table.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($orders as $po)
                            <tr>
                                <td></td>
                                <td class="fw-semibold">
                                    <a href="{{ route('tenant.inventory.purchase-orders.show', $po) }}" class="text-heading text-decoration-none font-monospace">
                                        {{ $po->po_number }}
                                    </a>
                                </td>
                                <td>{{ $po->order_date?->format('d M Y') }}</td>
                                <td>{{ $po->vendor?->name ?? '—' }}</td>
                                <td>{{ $po->store?->localized('name') ?? '—' }}</td>
                                <td class="text-center">{{ $po->items_count }}</td>
                                <td class="text-end fw-bold tabular-nums">{{ $currency }}{{ number_format((float) $po->total_amount, 2) }}</td>
                                <td class="text-center">
                                    <span class="badge bg-label-{{ $po->statusBadgeColor() }} rounded-pill">
                                        {{ $statusLabels[$po->status] ?? $po->status }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('tenant.inventory.purchase-orders.show', $po) }}" class="btn btn-sm btn-label-primary rounded-pill px-3">
                                            <i class="ti tabler-eye me-1"></i> {{ __('inventory.actions.view') }}
                                        </a>
                                        <a href="{{ route('tenant.inventory.purchase-orders.print', $po) }}" target="_blank"
                                           class="btn btn-sm btn-icon btn-label-secondary rounded-pill" title="{{ __('inventory.actions.print_po') }}">
                                            <i class="ti tabler-printer"></i>
                                        </a>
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
    <x-modal id="createPoModal" :title="__('inventory.actions.create_po')" size="xl">
        <form method="POST" action="{{ route('tenant.inventory.purchase-orders.store') }}" id="createPoForm">
            @csrf
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.vendor') }} *</label>
                    <select name="vendor_id" class="form-select" required>
                        <option value="">{{ __('inventory.labels.select_vendor') }}</option>
                        @foreach($vendors as $vnd)
                            <option value="{{ $vnd->id }}">{{ $vnd->name }}</option>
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
                    <label class="form-label app-form-label">{{ __('inventory.forms.po_status') }}</label>
                    <select name="status" class="form-select">
                        <option value="ordered">{{ __('inventory.po_statuses.ordered') }}</option>
                        <option value="draft">{{ __('inventory.po_statuses.draft') }}</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <x-date-picker name="order_date" id="poOrderDate" :label="__('inventory.forms.order_date')" :defaultToday="true" required />
                </div>
                <div class="col-md-3">
                    <x-date-picker name="expected_date" id="poExpectedDate" :label="__('inventory.forms.expected_date')" />
                </div>
                <div class="col-md-3">
                    <label class="form-label app-form-label">{{ __('inventory.forms.discount_amount') }}</label>
                    <input type="number" step="0.01" min="0" name="discount_amount" id="poDiscount" class="form-control" value="0">
                </div>
                <div class="col-md-3">
                    <label class="form-label app-form-label">{{ __('inventory.forms.reference') }}</label>
                    <input type="text" name="reference" class="form-control" placeholder="Quote #">
                </div>
            </div>

            <div class="table-responsive border rounded-3 mb-3">
                <table class="table table-sm align-middle mb-0" id="poLinesTable">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 38%;">{{ __('inventory.forms.item') }}</th>
                            <th style="width: 16%;">{{ __('inventory.forms.quantity') }}</th>
                            <th style="width: 18%;">{{ __('inventory.table.unit_price') }}</th>
                            <th style="width: 12%;">{{ __('inventory.table.tax') }} %</th>
                            <th class="text-end" style="width: 12%;">{{ __('inventory.table.line_total') }}</th>
                            <th style="width: 4%;"></th>
                        </tr>
                    </thead>
                    <tbody id="poLinesBody"></tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" id="addPoLineBtn">
                    <i class="ti tabler-plus me-1"></i> {{ __('inventory.actions.add_line') }}
                </button>
                <div class="text-end">
                    <span class="text-muted small me-2">{{ __('inventory.labels.grand_total') }}:</span>
                    <strong class="fs-5 text-primary" id="poGrandTotal">{{ $currency }}0.00</strong>
                </div>
            </div>

            <div>
                <label class="form-label app-form-label">{{ __('inventory.forms.notes') }}</label>
                <textarea name="notes" rows="2" class="form-control"></textarea>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('inventory.actions.cancel') }}</button>
            <button type="submit" form="createPoForm" class="btn btn-primary">{{ __('inventory.actions.save') }}</button>
        </x-slot:footer>
    </x-modal>
@endif
@endsection

@section('page-script')
@include('tenant.inventory.partials._datatable-init')
@php
    $poItemsPayload = $items->map(fn ($i) => [
        'id' => $i->id,
        'label' => $i->sku . ' — ' . $i->localized('name') . ' (' . $i->unit . ')',
        'cost' => (float) $i->standard_cost,
        'tax' => (float) $i->tax_rate,
    ])->values();
@endphp
<script>
document.addEventListener('DOMContentLoaded', () => {
    window.initInventoryDataTable('#invPoTable', {
        title: @json(__('inventory.menu.purchase_orders')),
        count: {{ $orders->count() }},
        ordering: false,
        columnDefs: [{ targets: 8, orderable: false, searchable: false }],
    });

    const items = @json($poItemsPayload);
    const currency = @json($currency);
    const body = document.getElementById('poLinesBody');
    let lineIndex = 0;

    function recalcTotals() {
        let total = 0;
        body?.querySelectorAll('tr').forEach((tr) => {
            const qty = parseFloat(tr.querySelector('.po-qty')?.value || 0);
            const price = parseFloat(tr.querySelector('.po-price')?.value || 0);
            const tax = parseFloat(tr.querySelector('.po-tax')?.value || 0);
            const line = qty * price * (1 + tax / 100);
            total += line;
            const out = tr.querySelector('.po-line-total');
            if (out) out.textContent = currency + line.toFixed(2);
        });
        const disc = parseFloat(document.getElementById('poDiscount')?.value || 0);
        const grand = Math.max(0, total - disc);
        const gEl = document.getElementById('poGrandTotal');
        if (gEl) gEl.textContent = currency + grand.toFixed(2);
    }

    function addLine() {
        if (!body) return;
        const idx = lineIndex++;
        const opts = items.map(i => `<option value="${i.id}" data-cost="${i.cost}" data-tax="${i.tax}">${i.label}</option>`).join('');
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><select name="items[${idx}][item_id]" class="form-select form-select-sm po-item" required><option value="">{{ __('inventory.labels.select_item') }}</option>${opts}</select></td>
            <td><input type="number" step="0.01" min="0.01" name="items[${idx}][ordered_qty]" class="form-control form-control-sm po-qty" value="1" required></td>
            <td><input type="number" step="0.01" min="0" name="items[${idx}][unit_price]" class="form-control form-control-sm po-price" value="0" required></td>
            <td><input type="number" step="0.01" min="0" max="100" name="items[${idx}][tax_rate]" class="form-control form-control-sm po-tax" value="0"></td>
            <td class="text-end fw-semibold po-line-total">${currency}0.00</td>
            <td><button type="button" class="btn btn-xs btn-icon btn-label-danger po-remove"><i class="ti tabler-x"></i></button></td>
        `;
        body.appendChild(tr);

        tr.querySelector('.po-item').addEventListener('change', function () {
            const sel = this.options[this.selectedIndex];
            if (sel && sel.value) {
                tr.querySelector('.po-price').value = sel.dataset.cost || 0;
                tr.querySelector('.po-tax').value = sel.dataset.tax || 0;
                recalcTotals();
            }
        });
        tr.querySelectorAll('.po-qty, .po-price, .po-tax').forEach(el => el.addEventListener('input', recalcTotals));
        tr.querySelector('.po-remove').addEventListener('click', () => { tr.remove(); recalcTotals(); });
        recalcTotals();
    }

    document.getElementById('addPoLineBtn')?.addEventListener('click', addLine);
    document.getElementById('poDiscount')?.addEventListener('input', recalcTotals);
    if (body && body.children.length === 0) addLine();
});
</script>
@endsection
