@extends('layouts.print')

@section('title', $issue->issue_number)

@section('toolbar')
    <div class="print-toolbar-group"><strong>{{ $issue->issue_number }}</strong></div>
    <div class="print-toolbar-end">
        <button type="button" onclick="window.print()" class="print-btn print-btn-brand">{{ __('inventory.actions.print_slip') }}</button>
    </div>
@endsection

@section('sheet')
@php
    $sch = \App\Models\SchoolSettings::current();
    $currency = \App\Helpers\Helpers::currencySymbol();
@endphp
<div style="padding: 26px;">
    <div style="display:flex; justify-content:space-between; border-bottom:2px solid var(--brand); padding-bottom:14px; margin-bottom:18px;">
        <div>
            <h2 style="margin:0 0 4px;">{{ $sch?->school_name ?? 'School' }}</h2>
            <div class="text-muted">{{ $sch?->address_line1 }} {{ $sch?->city }}</div>
        </div>
        <div class="text-end">
            <div style="font-size:18px; font-weight:700; color:var(--brand);">{{ __('inventory.hero.issues_title') }}</div>
            <div class="font-mono fw-bold">{{ $issue->issue_number }}</div>
            <div class="text-muted">{{ __('inventory.table.issue_date') }}: {{ $issue->issue_date?->format('d M Y') }}</div>
        </div>
    </div>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:20px;">
        <div style="border:1px solid #e2e8f0; border-radius:8px; padding:12px;">
            <div class="text-muted" style="font-size:11px; text-transform:uppercase;">{{ __('inventory.table.recipient') }}</div>
            <div class="fw-bold">{{ $issue->recipientDisplayName() }}</div>
            <div class="text-muted">{{ __('inventory.forms.purpose') }}: {{ $issue->purpose ?: '—' }}</div>
        </div>
        <div style="border:1px solid #e2e8f0; border-radius:8px; padding:12px;">
            <div class="text-muted" style="font-size:11px; text-transform:uppercase;">{{ __('inventory.forms.store') }}</div>
            <div class="fw-bold">{{ $issue->store?->localized('name') }}</div>
            <div class="text-muted">{{ __('inventory.forms.issue_type') }}: {{ __('inventory.issue_types.'.$issue->issue_type) }}</div>
            @if($issue->expected_return_date)
                <div class="text-muted">{{ __('inventory.forms.expected_return_date') }}: {{ $issue->expected_return_date->format('d M Y') }}</div>
            @endif
        </div>
    </div>

    <table style="width:100%; border-collapse:collapse; margin-bottom:24px;">
        <thead>
            <tr style="background:#f8fafc; border-bottom:2px solid #cbd5e1;">
                <th style="padding:8px; text-align:left;">#</th>
                <th style="padding:8px; text-align:left;">{{ __('inventory.table.item') }}</th>
                <th style="padding:8px; text-align:right;">{{ __('inventory.table.qty') }}</th>
                <th style="padding:8px; text-align:right;">{{ __('inventory.table.avg_cost') }}</th>
                <th style="padding:8px; text-align:right;">{{ __('inventory.table.line_total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($issue->items as $idx => $line)
                <tr style="border-bottom:1px solid #e2e8f0;">
                    <td style="padding:8px;">{{ $idx + 1 }}</td>
                    <td style="padding:8px;">{{ $line->item?->localized('name') }} ({{ $line->item?->sku }})</td>
                    <td style="padding:8px; text-align:right;">{{ number_format((float) $line->quantity, 2) }} {{ $line->item?->unit }}</td>
                    <td style="padding:8px; text-align:right;">{{ $currency }}{{ number_format((float) $line->unit_cost, 2) }}</td>
                    <td style="padding:8px; text-align:right;" class="fw-semibold">{{ $currency }}{{ number_format((float) $line->total_cost, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div style="display:flex; justify-content:space-between; margin-top:40px; padding-top:16px;">
        <div>
            <div class="text-muted" style="font-size:12px;">{{ __('inventory.labels.issued_by') }}: {{ $issue->issuer?->name ?? '—' }}</div>
        </div>
        <div style="text-align:right;">
            <div style="border-top:1px solid #94a3b8; width:180px; padding-top:4px; font-size:12px;">{{ __('inventory.table.recipient') }}</div>
        </div>
    </div>
</div>
@endsection
