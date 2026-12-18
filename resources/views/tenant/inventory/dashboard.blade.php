@extends('layouts.tenant')

@section('title', __('inventory.hero.dashboard_title'))

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/apex-charts/apex-charts.scss',
        'resources/assets/vendor/libs/select2/select2.scss',
    ])
@endsection

@section('vendor-script')
    @vite([
        'resources/assets/vendor/libs/apex-charts/apexcharts.js',
        'resources/assets/vendor/libs/select2/select2.js',
    ])
@endsection

@section('page-style')
<style>
    .inv-hero { overflow: visible !important; }
    .inv-preset-btn {
        font-size: 0.75rem;
        font-weight: 600;
        padding: 0.25rem 0.65rem;
        border-radius: 50rem;
    }
    .inv-loading {
        opacity: 0.62;
        transition: opacity 0.18s ease;
    }
    .inv-kpi-grid .card-body { padding: 1.05rem 1.15rem; }
    .inv-kpi-grid .app-stat-icon-wrap {
        width: 44px;
        height: 44px;
        font-size: 1.25rem;
        flex-shrink: 0;
    }
    .inv-kpi-grid .app-stat-value {
        font-size: clamp(1.1rem, 1.3vw, 1.4rem);
        line-height: 1.25;
        white-space: nowrap;
    }
    .inv-legend-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.42rem 0;
        border-bottom: 1px dashed var(--app-border-subtle, rgba(148, 163, 184, 0.22));
        font-size: 0.82rem;
    }
    .inv-legend-row:last-child { border-bottom: 0; padding-bottom: 0; }
    .inv-dot { width: 9px; height: 9px; border-radius: 50%; flex-shrink: 0; }
    .inv-abc-pill {
        border: 1px solid var(--app-border-subtle, rgba(148, 163, 184, 0.25));
        border-radius: 0.75rem;
        padding: 0.5rem 0.75rem;
        background: var(--app-surface-subtle, rgba(148, 163, 184, 0.06));
    }
</style>
@endsection

@section('content')
@php
    $currency = \App\Helpers\Helpers::currencySymbol();
    $kpis = $dashboard['kpis'];
    $hasStarterSetup = $filters['stores']->isNotEmpty() && $filters['categories']->isNotEmpty();
@endphp

<div class="container-xxl flex-grow-1 container-p-y" id="inventoryAnalyticsPage">

    {{-- Hero Banner --}}
    <x-hero-banner
        class="inv-hero"
        gradient="primary"
        :badge="__('inventory.hero.badge')"
        badgeIcon="packages"
        :title="__('inventory.hero.dashboard_title')"
        :subtitle="__('inventory.hero.dashboard_subtitle')"
    >
        <div class="d-flex flex-wrap gap-2">
            <span class="app-hero-pill" style="text-transform: none; letter-spacing: 0;">
                <i class="ti tabler-building-warehouse"></i>
                {{ __('inventory.filters.store') }}: <strong id="heroStoreLabel">{{ $dashboard['filters']['store_label'] }}</strong>
            </span>
            <span class="app-hero-pill" style="text-transform: none; letter-spacing: 0;">
                <i class="ti tabler-tags"></i>
                {{ __('inventory.filters.category') }}: <strong id="heroCategoryLabel">{{ $dashboard['filters']['category_label'] }}</strong>
            </span>
        </div>

        <x-slot:actions>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="{{ route('tenant.inventory.reports.index') }}"
                   class="btn fw-semibold px-3 text-nowrap"
                   style="background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.32); color: #fff; border-radius: .75rem;">
                    <i class="ti tabler-report-analytics me-1"></i> {{ __('inventory.menu.reports') }}
                </a>
                @if($canManage)
                    <a href="{{ route('tenant.inventory.issues.index') }}"
                       class="btn fw-semibold px-3 text-nowrap"
                       style="background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.32); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-arrows-exchange me-1"></i> {{ __('inventory.actions.issue_stock') }}
                    </a>
                    <a href="{{ route('tenant.inventory.purchase-orders.index') }}"
                       class="btn fw-semibold px-3 shadow-sm text-nowrap"
                       style="background: #fff; color: #4f46e5; border-radius: .75rem; border: none; font-weight: 700;">
                        <i class="ti tabler-plus me-1"></i> {{ __('inventory.actions.create_po') }}
                    </a>
                @endif
            </div>
        </x-slot:actions>
    </x-hero-banner>

    @include('tenant.inventory.partials._alerts')
    @include('tenant.inventory.partials._subnav')

    @if($canManage && ! $hasStarterSetup)
        <div class="card border-start border-4 border-primary mb-4">
            <div class="card-body d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3 py-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="avatar-initial rounded bg-label-primary" style="width:44px;height:44px;display:flex;align-items:center;justify-content:center;">
                        <i class="ti tabler-sparkles text-primary fs-4"></i>
                    </span>
                    <div>
                        <h6 class="mb-0 fw-bold">{{ __('inventory.actions.seed_starter') }}</h6>
                        <small class="text-muted">{{ __('inventory.hero.stores_subtitle') }}</small>
                    </div>
                </div>
                <form method="POST" action="{{ route('tenant.inventory.seed-starter') }}">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3">
                        <i class="ti tabler-wand me-1"></i> {{ __('inventory.actions.seed_starter') }}
                    </button>
                </form>
            </div>
        </div>
    @endif

    {{-- Interactive Filters (Flatpickr + Select2) --}}
    <x-card :title="__('inventory.filters.title')" icon="adjustments-horizontal" bordered class="mb-4">
        <x-slot:actions>
            <span id="invLoadingBadge" class="badge bg-label-primary rounded-pill d-none">
                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true" style="width: 0.7rem; height: 0.7rem;"></span>
                {{ __('inventory.filters.updating') }}
            </span>
            <div class="d-flex flex-wrap gap-1 align-items-center">
                <span class="text-muted small me-1 d-none d-md-inline">{{ __('inventory.filters.quick_dates') }}</span>
                <button type="button" class="btn btn-outline-secondary inv-preset-btn" data-inv-preset="today">{{ __('inventory.filters.today') }}</button>
                <button type="button" class="btn btn-outline-secondary inv-preset-btn" data-inv-preset="week">{{ __('inventory.filters.last_7_days') }}</button>
                <button type="button" class="btn btn-outline-secondary inv-preset-btn" data-inv-preset="month">{{ __('inventory.filters.this_month') }}</button>
                <button type="button" class="btn btn-outline-secondary inv-preset-btn" data-inv-preset="quarter">{{ __('inventory.filters.this_quarter') }}</button>
                <button type="button" class="btn btn-outline-secondary inv-preset-btn" data-inv-preset="clear">{{ __('inventory.filters.all_dates') }}</button>
                <button type="button" id="invResetBtn" class="btn btn-outline-danger inv-preset-btn ms-1">
                    <i class="ti tabler-refresh me-1"></i>{{ __('inventory.filters.reset') }}
                </button>
            </div>
        </x-slot:actions>

        <form id="invAnalyticsFilterForm" method="GET" action="{{ route('tenant.inventory.dashboard') }}" data-no-loading="true">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-sm-6 col-lg-2">
                    <x-date-picker
                        name="from_date"
                        id="invFromDate"
                        :label="__('inventory.filters.from_date')"
                        :value="$filters['from_date']"
                        :placeholder="__('inventory.filters.from_placeholder')"
                    />
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <x-date-picker
                        name="to_date"
                        id="invToDate"
                        :label="__('inventory.filters.to_date')"
                        :value="$filters['to_date']"
                        :placeholder="__('inventory.filters.to_placeholder')"
                    />
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <label class="form-label app-form-label" for="invStoreId">{{ __('inventory.filters.store') }}</label>
                    <select name="store_id" id="invStoreId" class="form-select inv-select2">
                        <option value="">{{ __('inventory.filters.all_stores') }}</option>
                        @foreach($filters['stores'] as $store)
                            <option value="{{ $store->id }}" {{ (int) $filters['store_id'] === $store->id ? 'selected' : '' }}>
                                {{ $store->localized('name') }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <label class="form-label app-form-label" for="invCategoryId">{{ __('inventory.filters.category') }}</label>
                    <select name="category_id" id="invCategoryId" class="form-select inv-select2">
                        <option value="">{{ __('inventory.filters.all_categories') }}</option>
                        @foreach($filters['categories'] as $cat)
                            <option value="{{ $cat->id }}" {{ (int) $filters['category_id'] === $cat->id ? 'selected' : '' }}>
                                {{ $cat->localized('name') }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <label class="form-label app-form-label" for="invItemType">{{ __('inventory.filters.item_type') }}</label>
                    <select name="item_type" id="invItemType" class="form-select">
                        <option value="">{{ __('inventory.filters.all_types') }}</option>
                        <option value="consumable" {{ $filters['item_type'] === 'consumable' ? 'selected' : '' }}>{{ __('inventory.item_types.consumable') }}</option>
                        <option value="fixed_asset" {{ $filters['item_type'] === 'fixed_asset' ? 'selected' : '' }}>{{ __('inventory.item_types.fixed_asset') }}</option>
                    </select>
                </div>
            </div>
        </form>
    </x-card>

    <div id="invAnalyticsBody">
        {{-- KPI Summary Strip --}}
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xxl-5 g-3 mb-4 inv-kpi-grid">
            <div class="col">
                <x-stat-card
                    :title="__('inventory.stats.total_valuation')"
                    :value="$currency . number_format($kpis['total_valuation'], 2)"
                    icon="packages"
                    color="primary"
                    :badge="__('inventory.stats.skus_badge', ['count' => $kpis['active_skus']])"
                    :subtitle="__('inventory.stats.qty_on_hand_sub', ['qty' => number_format($kpis['total_on_hand_qty'], 0)])"
                    data-inv-kpi="valuation"
                />
            </div>
            <div class="col">
                <x-stat-card
                    :title="__('inventory.stats.low_stock_alerts')"
                    :value="$kpis['alert_skus_count']"
                    icon="alert-triangle"
                    color="danger"
                    :badge="__('inventory.stats.out_of_stock_badge', ['count' => $kpis['out_of_stock_count']])"
                    :subtitle="__('inventory.stats.low_stock_sub', ['low' => $kpis['low_stock_count'], 'healthy' => $kpis['healthy_count']])"
                    data-inv-kpi="alerts"
                />
            </div>
            <div class="col">
                <x-stat-card
                    :title="__('inventory.stats.period_inward')"
                    :value="$currency . number_format($kpis['inward_value'], 2)"
                    icon="truck-delivery"
                    color="success"
                    :badge="__('inventory.stats.inward_count_badge', ['count' => $kpis['inward_count']])"
                    :subtitle="__('inventory.stats.open_po_sub', ['count' => $kpis['open_po_count'], 'amount' => $currency . number_format($kpis['open_po_value'], 0)])"
                    data-inv-kpi="inward"
                />
            </div>
            <div class="col">
                <x-stat-card
                    :title="__('inventory.stats.period_issues')"
                    :value="$currency . number_format($kpis['issue_value'], 2)"
                    icon="arrows-exchange"
                    color="warning"
                    :badge="__('inventory.stats.issues_count_badge', ['count' => $kpis['issue_count']])"
                    :subtitle="__('inventory.stats.pending_returnables_sub', ['pending' => $kpis['pending_returnables_count'], 'overdue' => $kpis['overdue_returnables_count']])"
                    data-inv-kpi="issues"
                />
            </div>
            <div class="col">
                <x-stat-card
                    :title="__('inventory.stats.fixed_assets')"
                    :value="$currency . number_format($kpis['asset_total_value'], 2)"
                    icon="device-desktop"
                    color="info"
                    :badge="__('inventory.stats.assets_count_badge', ['count' => $kpis['asset_total_count']])"
                    :subtitle="__('inventory.stats.warranty_sub', ['count' => $kpis['warranty_expiring_count']])"
                    data-inv-kpi="assets"
                />
            </div>
        </div>

        {{-- Row 1: Stock Movement Trend + Valuation by Category --}}
        <div class="row g-4 mb-4">
            <div class="col-12 col-xl-8">
                <x-card :title="__('inventory.charts.trend_title')" :subtitle="$dashboard['charts']['trend']['daily']['period_label']" icon="chart-area-line" bordered class="h-100">
                    <x-slot:actions>
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-primary active" data-trend-mode="daily">{{ __('inventory.charts.trend_daily') }}</button>
                            <button type="button" class="btn btn-outline-primary" data-trend-mode="monthly">{{ __('inventory.charts.trend_monthly') }}</button>
                        </div>
                    </x-slot:actions>
                    <div id="invTrendChart" style="min-height: 310px;"></div>
                    <div id="invTrendEmpty" class="d-none py-4">
                        <x-empty-state icon="chart-line" color="secondary" compact :title="__('inventory.charts.trend_empty')" />
                    </div>
                </x-card>
            </div>
            <div class="col-12 col-xl-4">
                <x-card :title="__('inventory.charts.category_title')" :subtitle="__('inventory.charts.category_subtitle')" icon="chart-donut" bordered class="h-100">
                    <div id="invCategoryChart" style="min-height: 240px;"></div>
                    <div id="invCategoryEmpty" class="d-none py-4">
                        <x-empty-state icon="tags-off" color="secondary" compact :title="__('inventory.charts.category_empty')" />
                    </div>
                    <div id="invCategoryLegend" class="mt-2 pt-2 border-top"></div>
                </x-card>
            </div>
        </div>

        {{-- Row 2: Store Distribution + ABC Analysis & Top Items --}}
        <div class="row g-4 mb-4">
            <div class="col-12 col-xl-6">
                <x-card :title="__('inventory.charts.store_title')" :subtitle="__('inventory.charts.store_subtitle')" icon="building-warehouse" bordered class="h-100">
                    <div id="invStoreChart" style="min-height: 300px;"></div>
                    <div id="invStoreEmpty" class="d-none py-4">
                        <x-empty-state icon="building-off" color="secondary" compact :title="__('inventory.charts.store_empty')" />
                    </div>
                </x-card>
            </div>
            <div class="col-12 col-xl-6">
                <x-card :title="__('inventory.charts.abc_title')" :subtitle="__('inventory.charts.abc_subtitle')" icon="chart-bar" bordered class="h-100">
                    <div class="row g-2 mb-3" id="invAbcSummaryRow">
                        @foreach(['A' => 'primary', 'B' => 'info', 'C' => 'secondary'] as $abcKey => $abcColor)
                            @php $abcData = $dashboard['charts']['abc_top_items']['abc_summary'][$abcKey]; @endphp
                            <div class="col-4">
                                <div class="inv-abc-pill">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="badge bg-label-{{ $abcColor }}">{{ $abcKey }}</span>
                                        <span class="fw-bold small" data-abc-count="{{ $abcKey }}">{{ $abcData['count'] }}</span>
                                    </div>
                                    <div class="text-muted mt-1" style="font-size: 0.72rem;">{{ __('inventory.charts.abc_class_' . strtolower($abcKey)) }}</div>
                                    <div class="fw-semibold small text-heading" data-abc-val="{{ $abcKey }}">{{ $currency }}{{ number_format($abcData['value'], 0) }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div id="invAbcChart" style="min-height: 245px;"></div>
                    <div id="invAbcEmpty" class="d-none py-4">
                        <x-empty-state icon="box-off" color="secondary" compact :title="__('inventory.charts.abc_empty')" />
                    </div>
                </x-card>
            </div>
        </div>

        {{-- Row 3: Vendor Procurement Spend + Stock Health --}}
        <div class="row g-4 mb-4">
            <div class="col-12 col-xl-7">
                <x-card :title="__('inventory.charts.vendor_title')" :subtitle="__('inventory.charts.vendor_subtitle')" icon="building-store" bordered class="h-100">
                    <div id="invVendorChart" style="min-height: 280px;"></div>
                    <div id="invVendorEmpty" class="d-none py-4">
                        <x-empty-state icon="truck-off" color="secondary" compact :title="__('inventory.charts.vendor_empty')" />
                    </div>
                </x-card>
            </div>
            <div class="col-12 col-xl-5">
                <x-card :title="__('inventory.charts.health_title')" :subtitle="__('inventory.charts.health_subtitle')" icon="heartbeat" bordered class="h-100">
                    <div id="invHealthChart" style="min-height: 250px;"></div>
                    <div id="invHealthEmpty" class="d-none py-4">
                        <x-empty-state icon="box-off" color="secondary" compact :title="__('inventory.charts.health_empty')" />
                    </div>
                </x-card>
            </div>
        </div>

        {{-- Row 4: Operational Watchlists --}}
        <div class="row g-4">
            <div class="col-12 col-lg-4">
                <x-card :title="__('inventory.charts.low_stock_panel')" icon="alert-triangle" bordered class="h-100">
                    <x-slot:actions>
                        <a href="{{ route('tenant.inventory.reports.index', ['tab' => 'reorder']) }}" class="btn btn-xs btn-label-danger rounded-pill">
                            {{ __('inventory.actions.view') }}
                        </a>
                    </x-slot:actions>
                    <div id="invLowStockList"></div>
                </x-card>
            </div>
            <div class="col-12 col-lg-4">
                <x-card :title="__('inventory.charts.overdue_panel')" icon="clock-exclamation" bordered class="h-100">
                    <x-slot:actions>
                        <a href="{{ route('tenant.inventory.issues.index', ['issue_type' => 'returnable']) }}" class="btn btn-xs btn-label-warning rounded-pill">
                            {{ __('inventory.actions.view') }}
                        </a>
                    </x-slot:actions>
                    <div id="invOverdueList"></div>
                </x-card>
            </div>
            <div class="col-12 col-lg-4">
                <x-card :title="__('inventory.charts.recent_movements_panel')" icon="history" bordered class="h-100">
                    <x-slot:actions>
                        <a href="{{ route('tenant.inventory.reports.index', ['tab' => 'ledger']) }}" class="btn btn-xs btn-label-primary rounded-pill">
                            {{ __('inventory.actions.view') }}
                        </a>
                    </x-slot:actions>
                    <div id="invRecentMovementsList"></div>
                </x-card>
            </div>
        </div>
    </div>
</div>
@endsection

@section('page-script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const currency = @json($currency);
    const dataUrl = @json(route('tenant.inventory.metrics.data'));
    const i18n = {
        seriesInward: @json(__('inventory.charts.series_inward')),
        seriesOutward: @json(__('inventory.charts.series_outward')),
        donutTotal: @json(__('inventory.charts.donut_total')),
        emptyAlerts: @json(__('inventory.messages.empty_alerts')),
        emptyOverdue: @json(__('inventory.messages.empty_overdue')),
        trendEmpty: @json(__('inventory.charts.trend_empty')),
        skusBadge: @json(__('inventory.stats.skus_badge', ['count' => ':count'])),
        qtySub: @json(__('inventory.stats.qty_on_hand_sub', ['qty' => ':qty'])),
        outBadge: @json(__('inventory.stats.out_of_stock_badge', ['count' => ':count'])),
        lowSub: @json(__('inventory.stats.low_stock_sub', ['low' => ':low', 'healthy' => ':healthy'])),
        inwardBadge: @json(__('inventory.stats.inward_count_badge', ['count' => ':count'])),
        openPoSub: @json(__('inventory.stats.open_po_sub', ['count' => ':count', 'amount' => ':amount'])),
        issuesBadge: @json(__('inventory.stats.issues_count_badge', ['count' => ':count'])),
        pendingSub: @json(__('inventory.stats.pending_returnables_sub', ['pending' => ':pending', 'overdue' => ':overdue'])),
        assetsBadge: @json(__('inventory.stats.assets_count_badge', ['count' => ':count'])),
        warrantySub: @json(__('inventory.stats.warranty_sub', ['count' => ':count'])),
        overdueBadge: @json(__('inventory.issue_statuses.overdue')),
        outBadgeText: @json(__('inventory.health.out_of_stock')),
        lowBadgeText: @json(__('inventory.health.low_stock')),
    };

    const palette = ['#7367f0', '#28c76f', '#00cfe8', '#ff9f43', '#ea5455', '#826af9', '#20c997'];
    let currentDashboard = @json($dashboard);
    let trendMode = 'daily';
    let charts = { trend: null, category: null, store: null, abc: null, vendor: null, health: null };

    if (window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) {
        window.jQuery('.inv-select2').select2({ width: '100%' }).on('change', function () {
            fetchDashboard();
        });
    } else {
        document.getElementById('invStoreId')?.addEventListener('change', fetchDashboard);
        document.getElementById('invCategoryId')?.addEventListener('change', fetchDashboard);
    }

    document.getElementById('invItemType')?.addEventListener('change', fetchDashboard);
    document.getElementById('invFromDate')?.addEventListener('change', fetchDashboard);
    document.getElementById('invToDate')?.addEventListener('change', fetchDashboard);

    const fmtCurrency = (val, dec = 2) => {
        const num = Number(val || 0);
        return currency + num.toLocaleString('en-IN', { minimumFractionDigits: dec, maximumFractionDigits: dec });
    };

    const escapeHtml = (v) => String(v ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    const toggleEmpty = (chartId, emptyId, hasData) => {
        document.getElementById(chartId)?.classList.toggle('d-none', !hasData);
        document.getElementById(emptyId)?.classList.toggle('d-none', hasData);
    };

    function renderOrUpdate(key, elId, options) {
        const el = document.getElementById(elId);
        if (!el || typeof ApexCharts === 'undefined') return;
        if (charts[key]) {
            charts[key].updateOptions(options, true, true);
        } else {
            charts[key] = new ApexCharts(el, options);
            charts[key].render();
        }
    }

    function destroyChart(key) {
        if (charts[key]) {
            charts[key].destroy();
            charts[key] = null;
        }
    }

    function renderTrend(data) {
        const trend = data.charts?.trend || {};
        const modeObj = trendMode === 'monthly' ? (trend.monthly || {}) : (trend.daily || {});
        const labels = modeObj.labels || [];
        const inward = modeObj.inward || [];
        const outward = modeObj.outward || [];
        const hasData = labels.length > 0 && (inward.some(v => v > 0) || outward.some(v => v > 0));

        const subEl = document.querySelector('#invTrendChart')?.closest('.card')?.querySelector('.card-subtitle');
        if (subEl && modeObj.period_label) subEl.textContent = modeObj.period_label;

        toggleEmpty('invTrendChart', 'invTrendEmpty', hasData);
        if (!hasData) { destroyChart('trend'); return; }

        renderOrUpdate('trend', 'invTrendChart', {
            chart: { type: 'area', height: 310, toolbar: { show: false }, fontFamily: 'inherit', zoom: { enabled: false } },
            series: [
                { name: i18n.seriesInward, data: inward },
                { name: i18n.seriesOutward, data: outward },
            ],
            colors: ['#28c76f', '#ff9f43'],
            stroke: { curve: 'smooth', width: 2.5 },
            fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.04 } },
            dataLabels: { enabled: false },
            xaxis: { categories: labels, tickAmount: trendMode === 'daily' ? Math.min(10, labels.length) : undefined, labels: { rotate: -20 } },
            yaxis: { labels: { formatter: (val) => fmtCurrency(val, 0) } },
            legend: { position: 'top' },
            grid: { borderColor: 'rgba(148, 163, 184, 0.16)', strokeDashArray: 4 },
            tooltip: { y: { formatter: (val) => fmtCurrency(val, 2) } },
        });
    }

    function renderCategory(data) {
        const cat = data.charts?.category_valuation || {};
        const labels = cat.labels || [];
        const values = cat.values || [];
        const skus = cat.skus || [];
        const hasData = labels.length > 0 && values.some(v => v > 0);
        const legendEl = document.getElementById('invCategoryLegend');

        toggleEmpty('invCategoryChart', 'invCategoryEmpty', hasData);
        if (!hasData) {
            destroyChart('category');
            if (legendEl) legendEl.innerHTML = '';
            return;
        }

        renderOrUpdate('category', 'invCategoryChart', {
            chart: { type: 'donut', height: 240, fontFamily: 'inherit' },
            labels: labels,
            series: values,
            colors: palette,
            legend: { show: false },
            dataLabels: { enabled: true, formatter: (val) => Math.round(val) + '%' },
            plotOptions: {
                pie: {
                    donut: {
                        size: '68%',
                        labels: {
                            show: true,
                            total: { show: true, label: i18n.donutTotal, formatter: () => fmtCurrency(cat.total || 0, 0) }
                        }
                    }
                }
            },
            tooltip: { y: { formatter: (val) => fmtCurrency(val, 2) } }
        });

        if (legendEl) {
            legendEl.innerHTML = labels.map((lbl, idx) => `
                <div class="inv-legend-row">
                    <div class="d-flex align-items-center gap-2">
                        <span class="inv-dot" style="background:${palette[idx % palette.length]}"></span>
                        <span class="fw-semibold text-heading">${escapeHtml(lbl)}</span>
                        <span class="text-muted">(${skus[idx] || 0})</span>
                    </div>
                    <span class="fw-bold text-heading">${fmtCurrency(values[idx] || 0, 2)}</span>
                </div>
            `).join('');
        }
    }

    function renderStore(data) {
        const st = data.charts?.store_distribution || {};
        const labels = st.labels || [];
        const values = st.values || [];
        const hasData = labels.length > 0 && values.some(v => v > 0);

        toggleEmpty('invStoreChart', 'invStoreEmpty', hasData);
        if (!hasData) { destroyChart('store'); return; }

        renderOrUpdate('store', 'invStoreChart', {
            chart: { type: 'bar', height: 300, toolbar: { show: false }, fontFamily: 'inherit' },
            series: [{ name: i18n.donutTotal, data: values }],
            colors: ['#7367f0'],
            plotOptions: { bar: { borderRadius: 6, columnWidth: '48%', distributed: true } },
            legend: { show: false },
            dataLabels: { enabled: false },
            xaxis: { categories: labels },
            yaxis: { labels: { formatter: (val) => fmtCurrency(val, 0) } },
            grid: { borderColor: 'rgba(148, 163, 184, 0.16)', strokeDashArray: 4 },
            tooltip: { y: { formatter: (val) => fmtCurrency(val, 2) } },
        });
    }

    function renderAbc(data) {
        const abc = data.charts?.abc_top_items || {};
        const summary = abc.abc_summary || {};
        ['A', 'B', 'C'].forEach((k) => {
            const cEl = document.querySelector(`[data-abc-count="${k}"]`);
            const vEl = document.querySelector(`[data-abc-val="${k}"]`);
            if (cEl) cEl.textContent = summary[k]?.count ?? 0;
            if (vEl) vEl.textContent = fmtCurrency(summary[k]?.value ?? 0, 0);
        });

        const labels = abc.labels || [];
        const values = abc.values || [];
        const hasData = labels.length > 0 && values.some(v => v > 0);

        toggleEmpty('invAbcChart', 'invAbcEmpty', hasData);
        if (!hasData) { destroyChart('abc'); return; }

        renderOrUpdate('abc', 'invAbcChart', {
            chart: { type: 'bar', height: 245, toolbar: { show: false }, fontFamily: 'inherit' },
            series: [{ name: i18n.donutTotal, data: values }],
            colors: ['#00cfe8'],
            plotOptions: { bar: { horizontal: true, borderRadius: 5, barHeight: '58%' } },
            dataLabels: { enabled: false },
            xaxis: { categories: labels, labels: { formatter: (val) => fmtCurrency(val, 0) } },
            grid: { borderColor: 'rgba(148, 163, 184, 0.16)', strokeDashArray: 4 },
            tooltip: { y: { formatter: (val) => fmtCurrency(val, 2) } },
        });
    }

    function renderVendor(data) {
        const vn = data.charts?.vendor_spend || {};
        const labels = vn.labels || [];
        const values = vn.values || [];
        const hasData = labels.length > 0 && values.some(v => v > 0);

        toggleEmpty('invVendorChart', 'invVendorEmpty', hasData);
        if (!hasData) { destroyChart('vendor'); return; }

        renderOrUpdate('vendor', 'invVendorChart', {
            chart: { type: 'bar', height: 280, toolbar: { show: false }, fontFamily: 'inherit' },
            series: [{ name: i18n.seriesInward, data: values }],
            colors: ['#28c76f'],
            plotOptions: { bar: { horizontal: true, borderRadius: 5, barHeight: '55%' } },
            dataLabels: { enabled: false },
            xaxis: { categories: labels, labels: { formatter: (val) => fmtCurrency(val, 0) } },
            grid: { borderColor: 'rgba(148, 163, 184, 0.16)', strokeDashArray: 4 },
            tooltip: { y: { formatter: (val) => fmtCurrency(val, 2) } },
        });
    }

    function renderHealth(data) {
        const hl = data.charts?.stock_health || {};
        const labels = hl.labels || [];
        const counts = hl.counts || [];
        const hasData = counts.some(c => c > 0);

        toggleEmpty('invHealthChart', 'invHealthEmpty', hasData);
        if (!hasData) { destroyChart('health'); return; }

        renderOrUpdate('health', 'invHealthChart', {
            chart: { type: 'donut', height: 260, fontFamily: 'inherit' },
            labels: labels,
            series: counts,
            colors: ['#28c76f', '#ff9f43', '#ea5455'],
            legend: { position: 'bottom' },
            dataLabels: { enabled: true },
            plotOptions: { pie: { donut: { size: '65%' } } },
        });
    }

    function updateKpisAndAlerts(data) {
        const k = data.kpis || {};
        const setCard = (attr, val, badge, sub) => {
            const card = document.querySelector(`[data-inv-kpi="${attr}"]`);
            if (!card) return;
            const vEl = card.querySelector('.app-stat-value');
            const bEl = card.querySelector('.badge');
            const sEl = card.querySelector('.text-muted');
            if (vEl) vEl.textContent = val;
            if (bEl && badge !== null) bEl.textContent = badge;
            if (sEl && sub !== null) sEl.textContent = sub;
        };

        setCard('valuation', fmtCurrency(k.total_valuation, 2), i18n.skusBadge.replace(':count', k.active_skus ?? 0), i18n.qtySub.replace(':qty', Number(k.total_on_hand_qty || 0).toLocaleString('en-IN')));
        setCard('alerts', String(k.alert_skus_count ?? 0), i18n.outBadge.replace(':count', k.out_of_stock_count ?? 0), i18n.lowSub.replace(':low', k.low_stock_count ?? 0).replace(':healthy', k.healthy_count ?? 0));
        setCard('inward', fmtCurrency(k.inward_value, 2), i18n.inwardBadge.replace(':count', k.inward_count ?? 0), i18n.openPoSub.replace(':count', k.open_po_count ?? 0).replace(':amount', fmtCurrency(k.open_po_value, 0)));
        setCard('issues', fmtCurrency(k.issue_value, 2), i18n.issuesBadge.replace(':count', k.issue_count ?? 0), i18n.pendingSub.replace(':pending', k.pending_returnables_count ?? 0).replace(':overdue', k.overdue_returnables_count ?? 0));
        setCard('assets', fmtCurrency(k.asset_total_value, 2), i18n.assetsBadge.replace(':count', k.asset_total_count ?? 0), i18n.warrantySub.replace(':count', k.warranty_expiring_count ?? 0));

        const heroStore = document.getElementById('heroStoreLabel');
        const heroCat = document.getElementById('heroCategoryLabel');
        if (heroStore && data.filters?.store_label) heroStore.textContent = data.filters.store_label;
        if (heroCat && data.filters?.category_label) heroCat.textContent = data.filters.category_label;

        const alerts = data.alerts || {};
        const lowEl = document.getElementById('invLowStockList');
        if (lowEl) {
            const rows = alerts.low_stock_items || [];
            lowEl.innerHTML = rows.length ? rows.map((r) => `
                <div class="inv-legend-row">
                    <div>
                        <div class="fw-semibold text-heading">${escapeHtml(r.name)}</div>
                        <small class="text-muted">${escapeHtml(r.sku)} · ${escapeHtml(r.category)}</small>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-label-${r.status === 'out_of_stock' ? 'danger' : 'warning'} rounded-pill">
                            ${r.qty} / ${r.reorder_level} ${escapeHtml(r.unit)}
                        </span>
                    </div>
                </div>
            `).join('') : `<p class="text-muted small mb-0">${escapeHtml(i18n.emptyAlerts)}</p>`;
        }

        const overdueEl = document.getElementById('invOverdueList');
        if (overdueEl) {
            const rows = alerts.overdue_returnables || [];
            overdueEl.innerHTML = rows.length ? rows.map((r) => `
                <div class="inv-legend-row">
                    <div>
                        <div class="fw-semibold text-heading">${escapeHtml(r.issue_number)} · ${escapeHtml(r.recipient)}</div>
                        <small class="text-muted">${escapeHtml(r.store)} · ${escapeHtml(r.expected_return_date)}</small>
                    </div>
                    <span class="badge bg-label-${r.is_overdue ? 'danger' : 'warning'} rounded-pill">
                        ${r.is_overdue ? escapeHtml(i18n.overdueBadge) : escapeHtml(r.status)}
                    </span>
                </div>
            `).join('') : `<p class="text-muted small mb-0">${escapeHtml(i18n.emptyOverdue)}</p>`;
        }

        const movEl = document.getElementById('invRecentMovementsList');
        if (movEl) {
            const rows = alerts.recent_movements || [];
            movEl.innerHTML = rows.length ? rows.map((m) => `
                <div class="inv-legend-row">
                    <div>
                        <div class="fw-semibold text-heading">${escapeHtml(m.item)}</div>
                        <small class="text-muted">${escapeHtml(m.type_label)} · ${escapeHtml(m.date)}</small>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-label-${m.direction === 'in' ? 'success' : 'primary'} rounded-pill">
                            ${m.direction === 'in' ? '+' : '−'}${m.quantity} ${escapeHtml(m.unit)}
                        </span>
                    </div>
                </div>
            `).join('') : `<p class="text-muted small mb-0">${escapeHtml(i18n.trendEmpty)}</p>`;
        }
    }

    function renderAll(data) {
        currentDashboard = data;
        updateKpisAndAlerts(data);
        renderTrend(data);
        renderCategory(data);
        renderStore(data);
        renderAbc(data);
        renderVendor(data);
        renderHealth(data);
    }

    function fetchDashboard() {
        const form = document.getElementById('invAnalyticsFilterForm');
        if (!form) return;
        const params = new URLSearchParams(new FormData(form));
        document.getElementById('invLoadingBadge')?.classList.remove('d-none');
        document.getElementById('invAnalyticsBody')?.classList.add('inv-loading');

        fetch(dataUrl + '?' + params.toString(), {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(data => {
            renderAll(data);
        })
        .finally(() => {
            document.getElementById('invLoadingBadge')?.classList.add('d-none');
            document.getElementById('invAnalyticsBody')?.classList.remove('inv-loading');
        });
    }

    document.querySelectorAll('[data-trend-mode]').forEach((btn) => {
        btn.addEventListener('click', () => {
            trendMode = btn.dataset.trendMode;
            document.querySelectorAll('[data-trend-mode]').forEach((b) => {
                b.classList.toggle('btn-primary', b === btn);
                b.classList.toggle('active', b === btn);
                b.classList.toggle('btn-outline-primary', b !== btn);
            });
            renderTrend(currentDashboard);
        });
    });

    const formatIso = (d) => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    const setPicker = (id, val) => {
        const el = document.getElementById(id);
        if (!el) return;
        if (el._flatpickr) {
            val ? el._flatpickr.setDate(val, false) : el._flatpickr.clear();
        } else {
            el.value = val || '';
        }
    };

    document.querySelectorAll('[data-inv-preset]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const now = new Date();
            let from = '', to = formatIso(now);
            const preset = btn.dataset.invPreset;
            if (preset === 'today') {
                from = to;
            } else if (preset === 'week') {
                const d = new Date(now); d.setDate(d.getDate() - 6);
                from = formatIso(d);
            } else if (preset === 'month') {
                from = formatIso(new Date(now.getFullYear(), now.getMonth(), 1));
            } else if (preset === 'quarter') {
                const qStartMonth = Math.floor(now.getMonth() / 3) * 3;
                from = formatIso(new Date(now.getFullYear(), qStartMonth, 1));
            } else if (preset === 'clear') {
                from = ''; to = '';
            }
            setPicker('invFromDate', from);
            setPicker('invToDate', to);
            fetchDashboard();
        });
    });

    document.getElementById('invResetBtn')?.addEventListener('click', () => {
        setPicker('invFromDate', '');
        setPicker('invToDate', '');
        if (window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) {
            window.jQuery('#invStoreId').val('').trigger('change.select2');
            window.jQuery('#invCategoryId').val('').trigger('change.select2');
        } else {
            document.getElementById('invStoreId').value = '';
            document.getElementById('invCategoryId').value = '';
        }
        document.getElementById('invItemType').value = '';
        fetchDashboard();
    });

    renderAll(currentDashboard);
});
</script>
@endsection
