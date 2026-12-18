@extends('layouts.tenant')

@section('title', __('inventory.hero.po_detail_title', ['number' => $po->po_number]))

@section('content')
@php
    $currency = \App\Helpers\Helpers::currencySymbol();
    $statusLabels = \App\Models\InventoryPurchaseOrder::statusLabels();
@endphp
<div class="container-xxl flex-grow-1 container-p-y">
    <x-hero-banner
        gradient="primary"
        :badge="$statusLabels[$po->status] ?? $po->status"
        badgeIcon="file-invoice"
        :title="__('inventory.hero.po_detail_title', ['number' => $po->po_number])"
        :subtitle="($po->vendor?->name ?? '') . ' · ' . ($po->store?->localized('name') ?? '')"
    >
        <x-slot:actions>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('tenant.inventory.purchase-orders.index') }}"
                   class="btn fw-semibold px-3"
                   style="background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.32); color: #fff; border-radius: .75rem;">
                    <i class="ti tabler-arrow-left me-1"></i> {{ __('inventory.actions.back') }}
                </a>
                <a href="{{ route('tenant.inventory.purchase-orders.print', $po) }}" target="_blank"
                   class="btn fw-semibold px-3"
                   style="background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.32); color: #fff; border-radius: .75rem;">
                    <i class="ti tabler-printer me-1"></i> {{ __('inventory.actions.print_po') }}
                </a>
                @if($canManage && $po->canReceive())
                    <a href="{{ route('tenant.inventory.grns.index', ['po_id' => $po->id]) }}"
                       class="btn fw-semibold px-3 shadow-sm"
                       style="background: #fff; color: #4f46e5; border-radius: .75rem; border: none;">
                        <i class="ti tabler-truck-delivery me-1"></i> {{ __('inventory.actions.receive_against_po') }}
                    </a>
                @endif
            </div>
        </x-slot:actions>
    </x-hero-banner>

    @include('tenant.inventory.partials._alerts')
    @include('tenant.inventory.partials._subnav')

    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <x-card :title="__('inventory.menu.items')" icon="list-details" bordered>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('inventory.table.item') }}</th>
                                <th class="text-end">{{ __('inventory.table.ordered_qty') }}</th>
                                <th class="text-end">{{ __('inventory.table.received_qty') }}</th>
                                <th class="text-end">{{ __('inventory.table.pending_qty') }}</th>
                                <th class="text-end">{{ __('inventory.table.unit_price') }}</th>
                                <th class="text-end">{{ __('inventory.table.tax') }}</th>
                                <th class="text-end">{{ __('inventory.table.line_total') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($po->items as $line)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $line->item?->localized('name') }}</div>
                                        <small class="text-muted">{{ $line->item?->sku }}</small>
                                    </td>
                                    <td class="text-end tabular-nums">{{ number_format((float) $line->ordered_qty, 2) }} {{ $line->item?->unit }}</td>
                                    <td class="text-end text-success tabular-nums">{{ number_format((float) $line->received_qty, 2) }}</td>
                                    <td class="text-end text-warning fw-semibold tabular-nums">{{ number_format($line->pendingQty(), 2) }}</td>
                                    <td class="text-end tabular-nums">{{ $currency }}{{ number_format((float) $line->unit_price, 2) }}</td>
                                    <td class="text-end tabular-nums">{{ number_format((float) $line->tax_rate, 1) }}%</td>
                                    <td class="text-end fw-bold tabular-nums">{{ $currency }}{{ number_format((float) $line->line_total, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="6" class="text-end fw-semibold">{{ __('inventory.labels.subtotal') }}</td>
                                <td class="text-end fw-semibold">{{ $currency }}{{ number_format((float) $po->subtotal, 2) }}</td>
                            </tr>
                            <tr>
                                <td colspan="6" class="text-end fw-semibold">{{ __('inventory.labels.tax_total') }}</td>
                                <td class="text-end fw-semibold">{{ $currency }}{{ number_format((float) $po->tax_amount, 2) }}</td>
                            </tr>
                            @if((float) $po->discount_amount > 0)
                            <tr>
                                <td colspan="6" class="text-end fw-semibold">{{ __('inventory.labels.discount') }}</td>
                                <td class="text-end text-danger">−{{ $currency }}{{ number_format((float) $po->discount_amount, 2) }}</td>
                            </tr>
                            @endif
                            <tr>
                                <td colspan="6" class="text-end fw-bold fs-6">{{ __('inventory.labels.grand_total') }}</td>
                                <td class="text-end fw-bold fs-6 text-primary">{{ $currency }}{{ number_format((float) $po->total_amount, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </x-card>
        </div>

        <div class="col-lg-4">
            <x-card :title="__('inventory.hero.po_badge')" icon="info-circle" bordered class="mb-4">
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">{{ __('inventory.table.order_date') }}</span>
                    <span class="fw-semibold">{{ $po->order_date?->format('d M Y') }}</span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">{{ __('inventory.table.expected_date') }}</span>
                    <span class="fw-semibold">{{ $po->expected_date?->format('d M Y') ?? '—' }}</span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">{{ __('inventory.labels.created_by') }}</span>
                    <span class="fw-semibold">{{ $po->creator?->name ?? '—' }}</span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">{{ __('inventory.labels.approved_by') }}</span>
                    <span class="fw-semibold">{{ $po->approver?->name ?? '—' }}</span>
                </div>
                @if($po->notes)
                    <div class="pt-2">
                        <small class="text-muted d-block">{{ __('inventory.forms.notes') }}</small>
                        <div class="small">{{ $po->notes }}</div>
                    </div>
                @endif

                @if($canManage)
                    <div class="d-flex flex-column gap-2 mt-3">
                        @if($po->canApprove())
                            <form method="POST" action="{{ route('tenant.inventory.purchase-orders.approve', $po) }}">
                                @csrf
                                <button type="submit" class="btn btn-success w-100">
                                    <i class="ti tabler-check me-1"></i> {{ __('inventory.actions.approve_po') }}
                                </button>
                            </form>
                        @endif
                        @if($po->canCancel())
                            <form method="POST" action="{{ route('tenant.inventory.purchase-orders.cancel', $po) }}"
                                  onsubmit="return confirm('{{ __('inventory.messages.confirm_cancel_po') }}');">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger w-100">
                                    <i class="ti tabler-x me-1"></i> {{ __('inventory.actions.cancel_po') }}
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </x-card>

            @if($po->goodsReceipts->isNotEmpty())
                <x-card :title="__('inventory.menu.grns')" icon="truck-delivery" bordered>
                    @foreach($po->goodsReceipts as $grn)
                        <div class="d-flex justify-content-between align-items-center py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                            <div>
                                <div class="fw-semibold font-monospace">{{ $grn->grn_number }}</div>
                                <small class="text-muted">{{ $grn->received_date?->format('d M Y') }}</small>
                            </div>
                            <div class="text-end">
                                <div class="fw-bold">{{ $currency }}{{ number_format((float) $grn->total_amount, 2) }}</div>
                                <a href="{{ route('tenant.inventory.grns.print', $grn) }}" target="_blank" class="small">{{ __('inventory.actions.print_grn') }}</a>
                            </div>
                        </div>
                    @endforeach
                </x-card>
            @endif
        </div>
    </div>
</div>
@endsection
