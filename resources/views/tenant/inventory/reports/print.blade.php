@extends('layouts.print', ['orientation' => 'landscape'])

@section('title', $reportTitle)

@section('toolbar')
@php $rows = $report['rows'] ?? collect(); @endphp
    <div class="print-toolbar-group">
        <strong>{{ $reportTitle }}</strong>
        <span class="text-muted">({{ $rows->count() }})</span>
    </div>
    <div class="print-toolbar-end">
        <button type="button" onclick="window.print()" class="print-btn print-btn-brand">{{ __('inventory.actions.print_report') }}</button>
    </div>
@endsection

@section('sheet')
@php
    $sch = \App\Models\SchoolSettings::current();
    $rows = $report['rows'] ?? collect();
@endphp
<div style="padding: 22px;">
    <div style="display:flex; justify-content:space-between; border-bottom:2px solid var(--brand); padding-bottom:12px; margin-bottom:16px;">
        <div>
            <h2 style="margin:0 0 4px;">{{ $sch?->school_name ?? 'School' }}</h2>
            <div class="text-muted">{{ __('inventory.hero.reports_title') }} — {{ $reportTitle }}</div>
        </div>
        <div class="text-end text-muted">
            <div>{{ now()->format('d M Y, h:i A') }}</div>
            @if($filters['from_date'] || $filters['to_date'])
                <div>{{ $filters['from_date'] ?: '…' }} → {{ $filters['to_date'] ?: '…' }}</div>
            @endif
        </div>
    </div>

    <table style="width:100%; border-collapse:collapse; font-size:12px;">
        <thead>
            <tr style="background:#f8fafc; border-bottom:2px solid #cbd5e1;">
                @if($tab === 'valuation')
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.sku') }}</th>
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.item') }}</th>
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.category') }}</th>
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.store') }}</th>
                    <th style="padding:7px; text-align:right;">{{ __('inventory.table.on_hand') }}</th>
                    <th style="padding:7px; text-align:right;">{{ __('inventory.table.avg_cost') }}</th>
                    <th style="padding:7px; text-align:right;">{{ __('inventory.table.valuation') }}</th>
                    <th style="padding:7px; text-align:center;">{{ __('inventory.table.status') }}</th>
                @elseif($tab === 'ledger')
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.movement_number') }}</th>
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.date') }}</th>
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.item') }}</th>
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.store') }}</th>
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.type') }}</th>
                    <th style="padding:7px; text-align:right;">{{ __('inventory.table.qty') }}</th>
                    <th style="padding:7px; text-align:right;">{{ __('inventory.table.balance_after') }}</th>
                    <th style="padding:7px; text-align:right;">{{ __('inventory.table.total_amount') }}</th>
                @elseif($tab === 'reorder')
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.sku') }}</th>
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.item') }}</th>
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.category') }}</th>
                    <th style="padding:7px; text-align:right;">{{ __('inventory.table.on_hand') }}</th>
                    <th style="padding:7px; text-align:right;">{{ __('inventory.table.reorder_level') }}</th>
                    <th style="padding:7px; text-align:right;">{{ __('inventory.table.deficit') }}</th>
                    <th style="padding:7px; text-align:right;">{{ __('inventory.table.est_cost') }}</th>
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.vendor') }}</th>
                @elseif($tab === 'consumption')
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.issue_number') }}</th>
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.issue_date') }}</th>
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.store') }}</th>
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.recipient') }}</th>
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.item') }}</th>
                    <th style="padding:7px; text-align:right;">{{ __('inventory.table.pending_return') }}</th>
                    <th style="padding:7px; text-align:right;">{{ __('inventory.table.total_amount') }}</th>
                    <th style="padding:7px; text-align:center;">{{ __('inventory.table.status') }}</th>
                @elseif($tab === 'procurement')
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.grn_number') }}</th>
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.received_date') }}</th>
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.po_number') }}</th>
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.vendor') }}</th>
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.store') }}</th>
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.invoice') }}</th>
                    <th style="padding:7px; text-align:right;">{{ __('inventory.table.total_amount') }}</th>
                @else
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.asset_tag') }}</th>
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.item') }}</th>
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.store') }}</th>
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.serial_no') }}</th>
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.custodian') }}</th>
                    <th style="padding:7px; text-align:left;">{{ __('inventory.table.warranty') }}</th>
                    <th style="padding:7px; text-align:right;">{{ __('inventory.forms.purchase_cost') }}</th>
                    <th style="padding:7px; text-align:center;">{{ __('inventory.table.status') }}</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $row)
                <tr style="border-bottom:1px solid #e2e8f0;">
                    @if($tab === 'valuation')
                        <td style="padding:6px;">{{ $row['sku'] }}</td>
                        <td style="padding:6px;">{{ $row['item_name'] }}</td>
                        <td style="padding:6px;">{{ $row['category_name'] }}</td>
                        <td style="padding:6px;">{{ $row['store_name'] }}</td>
                        <td style="padding:6px; text-align:right;">{{ number_format($row['quantity_on_hand'], 2) }} {{ $row['unit'] }}</td>
                        <td style="padding:6px; text-align:right;">{{ $row['avg_unit_cost_formatted'] }}</td>
                        <td style="padding:6px; text-align:right;" class="fw-bold">{{ $row['total_value_formatted'] }}</td>
                        <td style="padding:6px; text-align:center;">{{ $row['status_label'] }}</td>
                    @elseif($tab === 'ledger')
                        <td style="padding:6px;">{{ $row['movement_number'] }}</td>
                        <td style="padding:6px;">{{ $row['movement_date_formatted'] }}</td>
                        <td style="padding:6px;">{{ $row['item_name'] }}</td>
                        <td style="padding:6px;">{{ $row['store_name'] }}</td>
                        <td style="padding:6px;">{{ $row['movement_type_label'] }}</td>
                        <td style="padding:6px; text-align:right;">{{ $row['direction'] === 'in' ? '+' : '−' }}{{ number_format($row['quantity'], 2) }} {{ $row['unit'] }}</td>
                        <td style="padding:6px; text-align:right;">{{ number_format($row['balance_after'], 2) }}</td>
                        <td style="padding:6px; text-align:right;">{{ $row['total_cost_formatted'] }}</td>
                    @elseif($tab === 'reorder')
                        <td style="padding:6px;">{{ $row['sku'] }}</td>
                        <td style="padding:6px;">{{ $row['item_name'] }}</td>
                        <td style="padding:6px;">{{ $row['category_name'] }}</td>
                        <td style="padding:6px; text-align:right;">{{ number_format($row['on_hand'], 2) }} {{ $row['unit'] }}</td>
                        <td style="padding:6px; text-align:right;">{{ number_format($row['reorder_level'], 2) }}</td>
                        <td style="padding:6px; text-align:right;">{{ number_format($row['deficit'], 2) }}</td>
                        <td style="padding:6px; text-align:right;" class="fw-bold">{{ $row['estimated_cost_formatted'] }}</td>
                        <td style="padding:6px;">{{ $row['vendor_name'] }}</td>
                    @elseif($tab === 'consumption')
                        <td style="padding:6px;">{{ $row['issue_number'] }}</td>
                        <td style="padding:6px;">{{ $row['issue_date_formatted'] }}</td>
                        <td style="padding:6px;">{{ $row['store_name'] }}</td>
                        <td style="padding:6px;">{{ $row['recipient'] }}</td>
                        <td style="padding:6px;">{{ $row['items_summary'] }}</td>
                        <td style="padding:6px; text-align:right;">{{ number_format($row['pending_return_qty'], 2) }}</td>
                        <td style="padding:6px; text-align:right;" class="fw-bold">{{ $row['total_value_formatted'] }}</td>
                        <td style="padding:6px; text-align:center;">{{ $row['status_label'] }}</td>
                    @elseif($tab === 'procurement')
                        <td style="padding:6px;">{{ $row['grn_number'] }}</td>
                        <td style="padding:6px;">{{ $row['received_date_formatted'] }}</td>
                        <td style="padding:6px;">{{ $row['po_number'] }}</td>
                        <td style="padding:6px;">{{ $row['vendor_name'] }}</td>
                        <td style="padding:6px;">{{ $row['store_name'] }}</td>
                        <td style="padding:6px;">{{ $row['invoice_number'] }}</td>
                        <td style="padding:6px; text-align:right;" class="fw-bold">{{ $row['total_amount_formatted'] }}</td>
                    @else
                        <td style="padding:6px;">{{ $row['asset_tag'] }}</td>
                        <td style="padding:6px;">{{ $row['item_name'] }}</td>
                        <td style="padding:6px;">{{ $row['store_name'] }}</td>
                        <td style="padding:6px;">{{ $row['serial_number'] }}</td>
                        <td style="padding:6px;">{{ $row['custodian'] }}</td>
                        <td style="padding:6px;">{{ $row['warranty_expiry'] }}</td>
                        <td style="padding:6px; text-align:right;" class="fw-bold">{{ $row['purchase_cost_formatted'] }}</td>
                        <td style="padding:6px; text-align:center;">{{ $row['status_label'] }}</td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
