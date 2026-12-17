@extends('layouts.tenant')

@section('title', __('inventory.hero.reports_title'))

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
        'resources/assets/vendor/libs/select2/select2.scss',
    ])
@endsection

@section('vendor-script')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
        'resources/assets/vendor/libs/select2/select2.js',
    ])
@endsection

@section('page-style')
<style>
    .inv-reports-hero { overflow: visible !important; z-index: 20; }
    .inv-reports-hero .dropdown-menu { z-index: 1060; }
    .inv-report-tab-card {
        border: 1px solid var(--app-border-subtle);
        border-radius: var(--app-radius-xl);
        background: var(--app-surface-bg);
        padding: 0.9rem 1rem;
        transition: var(--app-transition-base);
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 0.85rem;
        height: 100%;
        width: 100%;
        min-width: 0;
        overflow: hidden;
        box-shadow: var(--app-shadow-subtle);
    }
    .inv-report-tab-card:hover {
        transform: translateY(-2px);
        box-shadow: var(--app-shadow-hover);
        border-color: rgba(115, 103, 240, 0.45);
    }
    .inv-report-tab-card.is-active {
        border-color: #7367f0;
        background: linear-gradient(135deg, rgba(115, 103, 240, 0.1) 0%, rgba(115, 103, 240, 0.02) 100%);
        box-shadow: 0 6px 18px rgba(115, 103, 240, 0.15);
    }
    .inv-report-tab-icon {
        width: 40px;
        height: 40px;
        border-radius: 0.75rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
    }
</style>
@endsection

@section('content')
@php
    $currency = \App\Helpers\Helpers::currencySymbol();
    $tabMeta = [
        'valuation' => ['label' => __('inventory.reports.tabs.valuation'), 'desc' => __('inventory.reports.tabs.valuation_desc'), 'icon' => 'packages', 'color' => 'primary'],
        'ledger' => ['label' => __('inventory.reports.tabs.ledger'), 'desc' => __('inventory.reports.tabs.ledger_desc'), 'icon' => 'history', 'color' => 'info'],
        'reorder' => ['label' => __('inventory.reports.tabs.reorder'), 'desc' => __('inventory.reports.tabs.reorder_desc'), 'icon' => 'alert-triangle', 'color' => 'danger'],
        'consumption' => ['label' => __('inventory.reports.tabs.consumption'), 'desc' => __('inventory.reports.tabs.consumption_desc'), 'icon' => 'arrows-exchange', 'color' => 'warning'],
        'procurement' => ['label' => __('inventory.reports.tabs.procurement'), 'desc' => __('inventory.reports.tabs.procurement_desc'), 'icon' => 'truck-delivery', 'color' => 'success'],
        'assets' => ['label' => __('inventory.reports.tabs.assets'), 'desc' => __('inventory.reports.tabs.assets_desc'), 'icon' => 'device-desktop', 'color' => 'secondary'],
    ];

    $baseFilterQuery = array_filter([
        'from_date' => $filters['from_date'],
        'to_date' => $filters['to_date'],
        'store_id' => $filters['store_id'],
        'category_id' => $filters['category_id'],
        'vendor_id' => $filters['vendor_id'],
        'movement_type' => $filters['movement_type'],
        'item_type' => $filters['item_type'],
    ], static fn ($v) => $v !== null && $v !== '');

    $currentQuery = array_merge(['tab' => $tab], $baseFilterQuery);
    $summary = $report['summary'] ?? [];
@endphp

<div class="container-xxl flex-grow-1 container-p-y">
    <x-hero-banner
        class="inv-reports-hero"
        gradient="primary"
        :badge="__('inventory.hero.reports_badge')"
        badgeIcon="report-analytics"
        :title="__('inventory.hero.reports_title')"
        :subtitle="__('inventory.hero.reports_subtitle')"
    >
        <x-slot:actions>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="{{ route('tenant.inventory.dashboard') }}"
                   class="btn fw-semibold px-3 text-nowrap"
                   style="background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.32); color: #fff; border-radius: .75rem;">
                    <i class="ti tabler-chart-area-line me-1"></i> {{ __('inventory.menu.dashboard') }}
                </a>
                <div class="btn-group">
                    <button type="button"
                            class="btn fw-semibold px-3 dropdown-toggle text-nowrap"
                            data-bs-toggle="dropdown"
                            style="background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.32); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-download me-1"></i> {{ __('inventory.actions.export') }}
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end app-dropdown-menu">
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2"
                               href="{{ route('tenant.inventory.reports.export', array_merge($currentQuery, ['format' => 'xlsx'])) }}">
                                <i class="ti tabler-file-spreadsheet text-success"></i>
                                <span>{{ __('inventory.actions.export_xlsx') }}</span>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2"
                               href="{{ route('tenant.inventory.reports.export', array_merge($currentQuery, ['format' => 'csv'])) }}">
                                <i class="ti tabler-file-text text-info"></i>
                                <span>{{ __('inventory.actions.export_csv') }}</span>
                            </a>
                        </li>
                    </ul>
                </div>
                <a href="{{ route('tenant.inventory.reports.print', $currentQuery) }}"
                   target="_blank"
                   class="btn fw-semibold px-3 shadow-sm text-nowrap"
                   style="background: #fff; color: #4f46e5; border-radius: .75rem; border: none; font-weight: 700;">
                    <i class="ti tabler-printer me-1"></i> {{ __('inventory.actions.print_report') }}
                </a>
            </div>
        </x-slot:actions>
    </x-hero-banner>

    @include('tenant.inventory.partials._subnav')

    {{-- Report Tab Switcher --}}
    <div class="row g-3 mb-4">
        @foreach($tabMeta as $tabKey => $meta)
            <div class="col-12 col-sm-6 col-lg-4">
                <a href="{{ route('tenant.inventory.reports.index', array_merge($baseFilterQuery, ['tab' => $tabKey])) }}"
                   title="{{ $meta['label'] }} — {{ $meta['desc'] }}"
                   class="inv-report-tab-card {{ $tab === $tabKey ? 'is-active' : '' }}">
                    <span class="inv-report-tab-icon bg-label-{{ $meta['color'] }}">
                        <i class="ti tabler-{{ $meta['icon'] }} text-{{ $meta['color'] }}"></i>
                    </span>
                    <div class="min-w-0 flex-grow-1 overflow-hidden">
                        <div class="fw-bold text-heading small lh-sm text-truncate">{{ $meta['label'] }}</div>
                        <div class="text-muted text-truncate mt-1" style="font-size: 0.75rem;">{{ $meta['desc'] }}</div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    {{-- Filter Card --}}
    <x-card :title="__('inventory.filters.title')" icon="adjustments-horizontal" bordered class="mb-4">
        <form method="GET" action="{{ route('tenant.inventory.reports.index') }}" class="row g-3 align-items-end">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="col-md-2">
                <x-date-picker name="from_date" id="repFromDate" :label="__('inventory.filters.from_date')" :value="$filters['from_date']" />
            </div>
            <div class="col-md-2">
                <x-date-picker name="to_date" id="repToDate" :label="__('inventory.filters.to_date')" :value="$filters['to_date']" />
            </div>
            <div class="col-md-2">
                <label class="form-label app-form-label">{{ __('inventory.filters.store') }}</label>
                <select name="store_id" class="form-select rep-select2">
                    <option value="">{{ __('inventory.filters.all_stores') }}</option>
                    @foreach($filters['stores'] as $st)
                        <option value="{{ $st->id }}" {{ (int) $filters['store_id'] === $st->id ? 'selected' : '' }}>{{ $st->localized('name') }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label app-form-label">{{ __('inventory.filters.category') }}</label>
                <select name="category_id" class="form-select rep-select2">
                    <option value="">{{ __('inventory.filters.all_categories') }}</option>
                    @foreach($filters['categories'] as $cat)
                        <option value="{{ $cat->id }}" {{ (int) $filters['category_id'] === $cat->id ? 'selected' : '' }}>{{ $cat->localized('name') }}</option>
                    @endforeach
                </select>
            </div>
            @if(in_array($tab, ['reorder', 'procurement'], true))
                <div class="col-md-2">
                    <label class="form-label app-form-label">{{ __('inventory.filters.vendor') }}</label>
                    <select name="vendor_id" class="form-select rep-select2">
                        <option value="">{{ __('inventory.filters.all_vendors') }}</option>
                        @foreach($filters['vendors'] as $vnd)
                            <option value="{{ $vnd->id }}" {{ (int) $filters['vendor_id'] === $vnd->id ? 'selected' : '' }}>{{ $vnd->name }}</option>
                        @endforeach
                    </select>
                </div>
            @elseif($tab === 'ledger')
                <div class="col-md-2">
                    <label class="form-label app-form-label">{{ __('inventory.filters.movement_type') }}</label>
                    <select name="movement_type" class="form-select">
                        <option value="">{{ __('inventory.filters.all_movements') }}</option>
                        @foreach($movementTypes as $mKey => $mLbl)
                            <option value="{{ $mKey }}" {{ $filters['movement_type'] === $mKey ? 'selected' : '' }}>{{ $mLbl }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <div class="col-md-2">
                    <label class="form-label app-form-label">{{ __('inventory.filters.item_type') }}</label>
                    <select name="item_type" class="form-select">
                        <option value="">{{ __('inventory.filters.all_types') }}</option>
                        <option value="consumable" {{ $filters['item_type'] === 'consumable' ? 'selected' : '' }}>{{ __('inventory.item_types.consumable') }}</option>
                        <option value="fixed_asset" {{ $filters['item_type'] === 'fixed_asset' ? 'selected' : '' }}>{{ __('inventory.item_types.fixed_asset') }}</option>
                    </select>
                </div>
            @endif
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100">{{ __('inventory.filters.apply') }}</button>
                <a href="{{ route('tenant.inventory.reports.index', ['tab' => $tab]) }}" class="btn btn-outline-secondary">
                    <i class="ti tabler-refresh"></i>
                </a>
            </div>
        </form>
    </x-card>

    {{-- Tab KPI Strip --}}
    <div class="row g-3 mb-4">
        @if($tab === 'valuation')
            <div class="col-md-4"><x-stat-card :title="__('inventory.stats.total_valuation')" :value="$currency . number_format($summary['total_value'] ?? 0, 2)" icon="packages" color="primary" /></div>
            <div class="col-md-4"><x-stat-card :title="__('inventory.table.on_hand')" :value="number_format($summary['total_qty'] ?? 0, 2)" icon="box" color="success" /></div>
            <div class="col-md-4"><x-stat-card :title="__('inventory.table.issued_out')" :value="number_format($summary['total_issued_out'] ?? 0, 2)" icon="arrows-exchange" color="warning" /></div>
        @elseif($tab === 'ledger')
            <div class="col-md-4"><x-stat-card :title="__('inventory.reports.tabs.ledger')" :value="number_format($summary['total_movements'] ?? 0)" icon="history" color="info" /></div>
            <div class="col-md-4"><x-stat-card :title="__('inventory.charts.series_inward')" :value="$currency . number_format($summary['inward_value'] ?? 0, 2)" icon="arrow-down-left" color="success" /></div>
            <div class="col-md-4"><x-stat-card :title="__('inventory.charts.series_outward')" :value="$currency . number_format($summary['outward_value'] ?? 0, 2)" icon="arrow-up-right" color="warning" /></div>
        @elseif($tab === 'reorder')
            <div class="col-md-4"><x-stat-card :title="__('inventory.stats.low_stock_alerts')" :value="number_format($summary['alert_items'] ?? 0)" icon="alert-triangle" color="warning" /></div>
            <div class="col-md-4"><x-stat-card :title="__('inventory.health.out_of_stock')" :value="number_format($summary['out_of_stock_count'] ?? 0)" icon="box-off" color="danger" /></div>
            <div class="col-md-4"><x-stat-card :title="__('inventory.table.est_cost')" :value="$currency . number_format($summary['estimated_reorder_budget'] ?? 0, 2)" icon="currency-rupee" color="primary" /></div>
        @elseif($tab === 'consumption')
            <div class="col-md-4"><x-stat-card :title="__('inventory.menu.issues')" :value="number_format($summary['total_issues'] ?? 0)" icon="arrows-exchange" color="primary" /></div>
            <div class="col-md-4"><x-stat-card :title="__('inventory.table.pending_return')" :value="number_format($summary['returnable_pending'] ?? 0)" icon="clock" color="warning" /></div>
            <div class="col-md-4"><x-stat-card :title="__('inventory.table.total_amount')" :value="$currency . number_format($summary['total_value'] ?? 0, 2)" icon="cash" color="success" /></div>
        @elseif($tab === 'procurement')
            <div class="col-md-4"><x-stat-card :title="__('inventory.menu.grns')" :value="number_format($summary['total_grns'] ?? 0)" icon="truck-delivery" color="success" /></div>
            <div class="col-md-4"><x-stat-card :title="__('inventory.labels.tax_total')" :value="$currency . number_format($summary['total_tax'] ?? 0, 2)" icon="receipt-tax" color="info" /></div>
            <div class="col-md-4"><x-stat-card :title="__('inventory.table.spend')" :value="$currency . number_format($summary['total_spend'] ?? 0, 2)" icon="currency-rupee" color="primary" /></div>
        @else
            <div class="col-md-4"><x-stat-card :title="__('inventory.menu.assets')" :value="number_format($summary['total_assets'] ?? 0)" icon="device-desktop" color="info" /></div>
            <div class="col-md-4"><x-stat-card :title="__('inventory.asset_statuses.assigned')" :value="number_format($summary['assigned_count'] ?? 0)" icon="user-check" color="primary" /></div>
            <div class="col-md-4"><x-stat-card :title="__('inventory.table.valuation')" :value="$currency . number_format($summary['total_value'] ?? 0, 2)" icon="currency-rupee" color="success" /></div>
        @endif
    </div>

    {{-- Server-Side DataTable --}}
    <div class="card border-0 shadow-sm" style="border-radius: 1rem;">
        <div class="card-datatable pt-0">
            <table id="invReportTable" class="datatables-basic table table-hover align-middle mb-0 w-100">
                <thead>
                    @if($tab === 'valuation')
                        <tr>
                            <th></th>
                            <th>{{ __('inventory.table.sku') }}</th>
                            <th>{{ __('inventory.table.item') }}</th>
                            <th>{{ __('inventory.table.category') }}</th>
                            <th>{{ __('inventory.table.store') }}</th>
                            <th class="text-end">{{ __('inventory.table.on_hand') }}</th>
                            <th class="text-end">{{ __('inventory.table.avg_cost') }}</th>
                            <th class="text-end">{{ __('inventory.table.valuation') }}</th>
                            <th class="text-center">{{ __('inventory.table.status') }}</th>
                        </tr>
                    @elseif($tab === 'ledger')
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
                            <th>{{ __('inventory.table.reference') }}</th>
                        </tr>
                    @elseif($tab === 'reorder')
                        <tr>
                            <th></th>
                            <th>{{ __('inventory.table.sku') }}</th>
                            <th>{{ __('inventory.table.item') }}</th>
                            <th>{{ __('inventory.table.category') }}</th>
                            <th class="text-end">{{ __('inventory.table.on_hand') }}</th>
                            <th class="text-end">{{ __('inventory.table.reorder_level') }}</th>
                            <th class="text-end">{{ __('inventory.table.deficit') }}</th>
                            <th class="text-end">{{ __('inventory.table.est_cost') }}</th>
                            <th>{{ __('inventory.table.vendor') }}</th>
                            <th class="text-center">{{ __('inventory.table.status') }}</th>
                        </tr>
                    @elseif($tab === 'consumption')
                        <tr>
                            <th></th>
                            <th>{{ __('inventory.table.issue_number') }}</th>
                            <th>{{ __('inventory.table.issue_date') }}</th>
                            <th>{{ __('inventory.table.store') }}</th>
                            <th>{{ __('inventory.table.recipient') }}</th>
                            <th>{{ __('inventory.table.type') }}</th>
                            <th>{{ __('inventory.table.item') }}</th>
                            <th class="text-end">{{ __('inventory.table.pending_return') }}</th>
                            <th class="text-end">{{ __('inventory.table.total_amount') }}</th>
                            <th class="text-center">{{ __('inventory.table.status') }}</th>
                        </tr>
                    @elseif($tab === 'procurement')
                        <tr>
                            <th></th>
                            <th>{{ __('inventory.table.grn_number') }}</th>
                            <th>{{ __('inventory.table.received_date') }}</th>
                            <th>{{ __('inventory.table.type') }}</th>
                            <th>{{ __('inventory.table.po_number') }}</th>
                            <th>{{ __('inventory.table.vendor') }}</th>
                            <th>{{ __('inventory.table.store') }}</th>
                            <th>{{ __('inventory.table.invoice') }}</th>
                            <th class="text-end">{{ __('inventory.table.total_amount') }}</th>
                        </tr>
                    @else
                        <tr>
                            <th></th>
                            <th>{{ __('inventory.table.asset_tag') }}</th>
                            <th>{{ __('inventory.table.item') }}</th>
                            <th>{{ __('inventory.table.store') }}</th>
                            <th>{{ __('inventory.table.serial_no') }}</th>
                            <th>{{ __('inventory.table.custodian') }}</th>
                            <th>{{ __('inventory.table.warranty') }}</th>
                            <th class="text-end">{{ __('inventory.forms.purchase_cost') }}</th>
                            <th class="text-center">{{ __('inventory.table.status') }}</th>
                        </tr>
                    @endif
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@section('page-script')
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) {
        window.jQuery('.rep-select2').select2({ width: '100%' });
    }

    const tableEl = document.getElementById('invReportTable');
    if (!tableEl || typeof window.DataTable === 'undefined') return;

    const tab = @json($tab);
    const ajaxUrl = @json(route('tenant.inventory.reports.index', $currentQuery));
    const tabTitle = @json($tabMeta[$tab]['label']);

    const escapeHtml = (value) => String(value ?? '')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

    const columnsByTab = {
        valuation: [
            { data: null, defaultContent: '', orderable: false, searchable: false, className: 'control' },
            { data: 'sku', render: (d) => `<span class="badge bg-label-secondary font-monospace">${escapeHtml(d)}</span>` },
            { data: 'item_name', render: (d, _t, r) => `<div class="fw-semibold text-heading">${escapeHtml(d)}</div><small class="text-muted">${escapeHtml(r.item_type_label)}</small>` },
            { data: 'category_name' },
            { data: 'store_name' },
            { data: 'quantity_on_hand', className: 'text-end fw-semibold', render: (d, _t, r) => `${Number(d).toFixed(2)} ${escapeHtml(r.unit)}` },
            { data: 'avg_unit_cost_formatted', className: 'text-end' },
            { data: 'total_value_formatted', className: 'text-end fw-bold' },
            { data: 'status_label', className: 'text-center', render: (d, _t, r) => `<span class="badge bg-label-${r.status_key === 'out_of_stock' ? 'danger' : (r.status_key === 'low_stock' ? 'warning' : 'success')} rounded-pill">${escapeHtml(d)}</span>` },
        ],
        ledger: [
            { data: null, defaultContent: '', orderable: false, searchable: false, className: 'control' },
            { data: 'movement_number', render: (d) => `<span class="font-monospace fw-semibold">${escapeHtml(d)}</span>` },
            { data: 'movement_date_formatted' },
            { data: 'item_name', render: (d, _t, r) => `<div class="fw-semibold">${escapeHtml(d)}</div><small class="text-muted">${escapeHtml(r.sku)}</small>` },
            { data: 'store_name' },
            { data: 'movement_type_label', render: (d, _t, r) => `<span class="badge bg-label-${escapeHtml(r.badge_color)} rounded-pill">${escapeHtml(d)}</span>` },
            { data: 'quantity', className: 'text-end fw-bold', render: (d, _t, r) => `<span class="text-${r.direction === 'in' ? 'success' : 'danger'}">${r.direction === 'in' ? '+' : '−'}${Number(d).toFixed(2)} ${escapeHtml(r.unit)}</span>` },
            { data: 'balance_after', className: 'text-end', render: (d) => Number(d).toFixed(2) },
            { data: 'total_cost_formatted', className: 'text-end' },
            { data: 'reference_code', render: (d) => `<span class="font-monospace small">${escapeHtml(d)}</span>` },
        ],
        reorder: [
            { data: null, defaultContent: '', orderable: false, searchable: false, className: 'control' },
            { data: 'sku', render: (d) => `<span class="badge bg-label-secondary font-monospace">${escapeHtml(d)}</span>` },
            { data: 'item_name', render: (d) => `<span class="fw-semibold text-heading">${escapeHtml(d)}</span>` },
            { data: 'category_name' },
            { data: 'on_hand', className: 'text-end fw-bold text-danger', render: (d, _t, r) => `${Number(d).toFixed(2)} ${escapeHtml(r.unit)}` },
            { data: 'reorder_level', className: 'text-end', render: (d) => Number(d).toFixed(2) },
            { data: 'deficit', className: 'text-end fw-semibold text-primary', render: (d, _t, r) => `${Number(d).toFixed(2)} ${escapeHtml(r.unit)}` },
            { data: 'estimated_cost_formatted', className: 'text-end fw-bold' },
            { data: 'vendor_name' },
            { data: 'status_label', className: 'text-center', render: (d, _t, r) => `<span class="badge bg-label-${r.status_key === 'out_of_stock' ? 'danger' : 'warning'} rounded-pill">${escapeHtml(d)}</span>` },
        ],
        consumption: [
            { data: null, defaultContent: '', orderable: false, searchable: false, className: 'control' },
            { data: 'issue_number', render: (d) => `<span class="font-monospace fw-semibold">${escapeHtml(d)}</span>` },
            { data: 'issue_date_formatted' },
            { data: 'store_name' },
            { data: 'recipient', render: (d) => `<span class="fw-semibold">${escapeHtml(d)}</span>` },
            { data: 'issue_type_label' },
            { data: 'items_summary', render: (d) => `<span class="small">${escapeHtml(d)}</span>` },
            { data: 'pending_return_qty', className: 'text-end', render: (d) => Number(d).toFixed(2) },
            { data: 'total_value_formatted', className: 'text-end fw-bold' },
            { data: 'status_label', className: 'text-center', render: (d, _t, r) => `<span class="badge bg-label-${escapeHtml(r.badge_color)} rounded-pill">${escapeHtml(d)}</span>` },
        ],
        procurement: [
            { data: null, defaultContent: '', orderable: false, searchable: false, className: 'control' },
            { data: 'grn_number', render: (d) => `<span class="font-monospace fw-semibold">${escapeHtml(d)}</span>` },
            { data: 'received_date_formatted' },
            { data: 'receipt_type_label' },
            { data: 'po_number', render: (d) => `<span class="font-monospace">${escapeHtml(d)}</span>` },
            { data: 'vendor_name' },
            { data: 'store_name' },
            { data: 'invoice_number' },
            { data: 'total_amount_formatted', className: 'text-end fw-bold' },
        ],
        assets: [
            { data: null, defaultContent: '', orderable: false, searchable: false, className: 'control' },
            { data: 'asset_tag', render: (d) => `<span class="badge bg-label-secondary font-monospace">${escapeHtml(d)}</span>` },
            { data: 'item_name', render: (d, _t, r) => `<div class="fw-semibold">${escapeHtml(d)}</div><small class="text-muted">${escapeHtml(r.category_name)}</small>` },
            { data: 'store_name' },
            { data: 'serial_number', render: (d) => `<span class="font-monospace small">${escapeHtml(d)}</span>` },
            { data: 'custodian' },
            { data: 'warranty_expiry' },
            { data: 'purchase_cost_formatted', className: 'text-end fw-bold' },
            { data: 'status_label', className: 'text-center', render: (d, _t, r) => `<span class="badge bg-label-${escapeHtml(r.badge_color)} rounded-pill">${escapeHtml(d)}</span>` },
        ],
    };

    const titleEl = document.createElement('h5');
    titleEl.className = 'card-title mb-0 text-md-start text-center pb-md-0 pb-2';
    titleEl.textContent = tabTitle;

    new window.DataTable(tableEl, {
        processing: true,
        serverSide: true,
        ajax: ajaxUrl,
        columns: columnsByTab[tab] || columnsByTab.valuation,
        pageLength: 20,
        lengthMenu: [10, 20, 50, 100],
        order: [],
        layout: {
            top2Start: { rowClass: 'row card-header flex-column flex-md-row border-bottom mx-0 px-3', features: [titleEl] },
            topStart: { rowClass: 'row mx-0 px-3 my-0 justify-content-between border-bottom', features: [{ pageLength: { menu: [10, 20, 50, 100], text: '_MENU_' } }] },
            topEnd: { search: { placeholder: @json(__('inventory.labels.search_placeholder')) } },
            bottomStart: { rowClass: 'row mx-3 justify-content-between', features: ['info'] },
            bottomEnd: 'paging',
        },
        language: {
            paginate: {
                next: '<i class="icon-base ti tabler-chevron-right scaleX-n1-rtl icon-18px"></i>',
                previous: '<i class="icon-base ti tabler-chevron-left scaleX-n1-rtl icon-18px"></i>',
                first: '<i class="icon-base ti tabler-chevrons-left scaleX-n1-rtl icon-18px"></i>',
                last: '<i class="icon-base ti tabler-chevrons-right scaleX-n1-rtl icon-18px"></i>',
            }
        },
        responsive: {
            details: {
                type: 'column',
                target: 0,
            }
        }
    });
});
</script>
@endsection
