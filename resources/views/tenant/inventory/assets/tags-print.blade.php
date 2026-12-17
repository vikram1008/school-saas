@extends('layouts.print')

@section('title', __('inventory.actions.print_asset_tags'))

@section('print-styles')
<style>
    .inv-asset-tag-sheet { padding: 20px; }
    .asset-tag-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
    }
    .asset-tag-card {
        border: 1px dashed #cbd5e1;
        border-radius: 8px;
        padding: 10px 12px;
        text-align: center;
        break-inside: avoid;
        background: #fff;
    }
    .asset-tag-card svg { max-width: 100%; height: auto; }
</style>
@endsection

@section('toolbar')
    <div class="print-toolbar-group">
        <strong>{{ __('inventory.actions.print_asset_tags') }}</strong>
        <span class="text-muted">({{ $tags->count() }})</span>
    </div>
    <div class="print-toolbar-end">
        <button type="button" onclick="window.print()" class="print-btn print-btn-brand">
            {{ __('inventory.actions.print_report') }}
        </button>
    </div>
@endsection

@section('sheet')
<div class="inv-asset-tag-sheet">
    <div class="asset-tag-grid">
        @forelse($tags as $entry)
            @php $asset = $entry['asset']; @endphp
            <div class="asset-tag-card">
                <div class="fw-bold" style="font-size: 12px;">{{ $asset->item?->localized('name') }}</div>
                <div class="text-muted" style="font-size: 10px; margin-bottom: 6px;">
                    {{ $asset->store?->localized('name') }} {{ $asset->serial_number ? '· SN: '.$asset->serial_number : '' }}
                </div>
                <div>{!! $entry['svg'] !!}</div>
            </div>
        @empty
            <div class="text-muted">{{ __('inventory.messages.empty_assets') }}</div>
        @endforelse
    </div>
</div>
@endsection
