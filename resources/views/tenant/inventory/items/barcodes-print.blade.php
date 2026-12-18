@extends('layouts.print')

@section('title', __('inventory.actions.print_barcodes'))

@section('print-styles')
<style>
    .inv-barcode-sheet { padding: 20px; }
    .barcode-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
    }
    .barcode-sticker {
        border: 1px dashed #cbd5e1;
        border-radius: 8px;
        padding: 10px 12px;
        text-align: center;
        break-inside: avoid;
        background: #fff;
    }
    .barcode-sticker svg { max-width: 100%; height: auto; }
</style>
@endsection

@section('toolbar')
    <div class="print-toolbar-group">
        <strong>{{ __('inventory.actions.print_barcodes') }}</strong>
        <span class="text-muted">({{ $labels->count() }})</span>
    </div>
    <div class="print-toolbar-end">
        <button type="button" onclick="window.print()" class="print-btn print-btn-brand">
            {{ __('inventory.actions.print_report') }}
        </button>
    </div>
@endsection

@section('sheet')
<div class="inv-barcode-sheet">
    <div class="barcode-grid">
        @forelse($labels as $entry)
            @php $item = $entry['item']; @endphp
            <div class="barcode-sticker">
                <div class="fw-bold" style="font-size: 12px; margin-bottom: 2px;">{{ $item->localized('name') }}</div>
                <div class="text-muted" style="font-size: 10px; margin-bottom: 6px;">
                    {{ $item->sku }} · {{ $item->category?->localized('name') ?? '—' }}
                </div>
                <div>{!! $entry['svg'] !!}</div>
            </div>
        @empty
            <div class="text-muted">{{ __('inventory.messages.empty_items') }}</div>
        @endforelse
    </div>
</div>
@endsection
