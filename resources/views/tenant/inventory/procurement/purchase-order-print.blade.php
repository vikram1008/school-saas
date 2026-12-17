@extends('layouts.print')

@section('title', __('inventory.hero.po_detail_title', ['number' => $po->po_number]))

@section('toolbar')
    <div class="print-toolbar-group">
        <strong>{{ $po->po_number }}</strong>
    </div>
    <div class="print-toolbar-end">
        <button type="button" onclick="window.print()" class="print-btn print-btn-brand">{{ __('inventory.actions.print_po') }}</button>
    </div>
@endsection

@section('sheet')
@php
    $sch = \App\Models\SchoolSettings::current();
    $currency = \App\Helpers\Helpers::currencySymbol();
    $statusLabels = \App\Models\InventoryPurchaseOrder::statusLabels();
@endphp
<div style="padding: 26px;">
    <div style="display:flex; justify-content:space-between; border-bottom:2px solid var(--brand); padding-bottom:14px; margin-bottom:18px;">
        <div>
            <h2 style="margin:0 0 4px;">{{ $sch?->school_name ?? 'School' }}</h2>
            <div class="text-muted">{{ $sch?->address_line1 }} {{ $sch?->city }}</div>
        </div>
        <div class="text-end">
            <div style="font-size:18px; font-weight:700; color:var(--brand);">{{ __('inventory.menu.purchase_orders') }}</div>
            <div class="font-mono fw-bold">{{ $po->po_number }}</div>
            <div class="text-muted">{{ __('inventory.table.order_date') }}: {{ $po->order_date?->format('d M Y') }}</div>
        </div>
    </div>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:20px;">
        <div style="border:1px solid #e2e8f0; border-radius:8px; padding:12px;">
            <div class="text-muted" style="font-size:11px; text-transform:uppercase;">{{ __('inventory.forms.vendor') }}</div>
            <div class="fw-bold">{{ $po->vendor?->name }}</div>
            <div>{{ $po->vendor?->address }}</div>
            <div class="text-muted">{{ $po->vendor?->phone }} {{ $po->vendor?->gst_number ? '· GSTIN: '.$po->vendor->gst_number : '' }}</div>
        </div>
        <div style="border:1px solid #e2e8f0; border-radius:8px; padding:12px;">
            <div class="text-muted" style="font-size:11px; text-transform:uppercase;">{{ __('inventory.forms.store') }}</div>
            <div class="fw-bold">{{ $po->store?->localized('name') }}</div>
            <div class="text-muted">{{ $po->store?->location }}</div>
            <div class="text-muted">{{ __('inventory.table.status') }}: {{ $statusLabels[$po->status] ?? $po->status }}</div>
        </div>
    </div>

    <table style="width:100%; border-collapse:collapse; margin-bottom:18px;">
        <thead>
            <tr style="background:#f8fafc; border-bottom:2px solid #cbd5e1;">
                <th style="padding:8px; text-align:left;">#</th>
                <th style="padding:8px; text-align:left;">{{ __('inventory.table.item') }}</th>
                <th style="padding:8px; text-align:right;">{{ __('inventory.table.qty') }}</th>
                <th style="padding:8px; text-align:right;">{{ __('inventory.table.unit_price') }}</th>
                <th style="padding:8px; text-align:right;">{{ __('inventory.table.tax') }}</th>
                <th style="padding:8px; text-align:right;">{{ __('inventory.table.line_total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($po->items as $idx => $line)
                <tr style="border-bottom:1px solid #e2e8f0;">
                    <td style="padding:8px;">{{ $idx + 1 }}</td>
                    <td style="padding:8px;">{{ $line->item?->localized('name') }} ({{ $line->item?->sku }})</td>
                    <td style="padding:8px; text-align:right;">{{ number_format((float) $line->ordered_qty, 2) }} {{ $line->item?->unit }}</td>
                    <td style="padding:8px; text-align:right;">{{ $currency }}{{ number_format((float) $line->unit_price, 2) }}</td>
                    <td style="padding:8px; text-align:right;">{{ number_format((float) $line->tax_rate, 1) }}%</td>
                    <td style="padding:8px; text-align:right;" class="fw-semibold">{{ $currency }}{{ number_format((float) $line->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div style="display:flex; justify-content:flex-end;">
        <table style="width:280px; border-collapse:collapse;">
            <tr><td class="text-muted">{{ __('inventory.labels.subtotal') }}</td><td class="text-end">{{ $currency }}{{ number_format((float) $po->subtotal, 2) }}</td></tr>
            <tr><td class="text-muted">{{ __('inventory.labels.tax_total') }}</td><td class="text-end">{{ $currency }}{{ number_format((float) $po->tax_amount, 2) }}</td></tr>
            @if((float) $po->discount_amount > 0)
            <tr><td class="text-muted">{{ __('inventory.labels.discount') }}</td><td class="text-end">−{{ $currency }}{{ number_format((float) $po->discount_amount, 2) }}</td></tr>
            @endif
            <tr style="border-top:2px solid #0f172a; font-size:15px;"><td class="fw-bold" style="padding-top:6px;">{{ __('inventory.labels.grand_total') }}</td><td class="text-end fw-bold" style="padding-top:6px;">{{ $currency }}{{ number_format((float) $po->total_amount, 2) }}</td></tr>
        </table>
    </div>
</div>
@endsection
