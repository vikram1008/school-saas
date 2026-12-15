@extends('layouts.tenant')

@section('title', __('fees.metrics.page_title'))

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/apex-charts/apex-charts.scss',
    ])
@endsection

@section('vendor-script')
    @vite([
        'resources/assets/vendor/libs/apex-charts/apexcharts.js',
    ])
@endsection

@section('page-style')
<style>
    .fee-metrics-hero {
        overflow: visible !important;
    }

    .fee-preset-btn {
        font-size: 0.75rem;
        font-weight: 600;
        padding: 0.25rem 0.65rem;
        border-radius: 50rem;
    }

    .fee-trend-toggle .btn {
        font-size: 0.78rem;
        font-weight: 600;
        padding: 0.3rem 0.85rem;
    }

    .fee-metrics-loading {
        opacity: 0.62;
        transition: opacity 0.18s ease;
    }

    .fee-mode-legend-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.42rem 0;
        border-bottom: 1px dashed var(--app-border-subtle, rgba(148, 163, 184, 0.22));
        font-size: 0.83rem;
    }

    .fee-mode-legend-row:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }

    .fee-mode-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .fee-kpi-grid .card-body {
        padding: 1.1rem 1.15rem;
    }

    .fee-kpi-grid .app-stat-icon-wrap {
        width: 44px;
        height: 44px;
        font-size: 1.25rem;
        flex-shrink: 0;
    }

    .fee-kpi-grid .app-stat-value {
        font-size: clamp(1.12rem, 1.35vw, 1.45rem);
        line-height: 1.25;
        white-space: nowrap;
    }

    .fee-kpi-grid .app-stat-label {
        font-size: 0.84rem;
        margin-bottom: 0.25rem;
    }
</style>
@endsection

@section('content')
@php
    $currency = \App\Helpers\Helpers::currencySymbol();
    $kpis = $metrics['kpis'];
    $charts = $metrics['charts'];
    $canCollect = (bool) auth('tenant')->user()?->hasPermission('can_collect_fees');
    $totalCases = (int) ($kpis['waived_count'] ?? 0) + (int) ($kpis['concessions_count'] ?? 0);
@endphp

<div class="container-xxl flex-grow-1 container-p-y" id="feeMetricsPage">

    {{-- Executive Hero Banner --}}
    <x-hero-banner
        class="fee-metrics-hero"
        gradient="success"
        :badge="__('fees.metrics.badge')"
        badgeIcon="chart-area-line"
        :title="__('fees.metrics.title')"
        :subtitle="__('fees.metrics.subtitle')"
    >
        <div class="d-flex flex-wrap gap-2">
            <span class="app-hero-pill" style="text-transform: none; letter-spacing: 0;">
                <i class="ti tabler-calendar-event"></i>
                {{ __('fees.metrics.session_label') }}: <strong id="heroSessionLabel">{{ $metrics['filters']['academic_year_label'] }}</strong>
            </span>
            <span class="app-hero-pill" style="text-transform: none; letter-spacing: 0;">
                <i class="ti tabler-currency-rupee"></i>
                {{ __('fees.metrics.filtered_collection') }}: <strong id="heroFilteredCollection">{{ $currency }}{{ number_format($kpis['period_collection'], 2) }}</strong>
            </span>
            <span class="app-hero-pill {{ $metrics['filters']['class_id'] ? '' : 'd-none' }}" id="heroClassPill" style="text-transform: none; letter-spacing: 0;">
                <i class="ti tabler-school"></i>
                {{ __('fees.metrics.class_label') }}: <strong id="heroClassLabel">{{ $metrics['filters']['class_label'] }}</strong>
            </span>
        </div>

        <x-slot:actions>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="{{ route('tenant.fees.reports.index') }}"
                   class="btn fw-semibold px-3 text-nowrap"
                   style="background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.32); color: #fff; border-radius: .75rem;">
                    <i class="ti tabler-report-money me-1"></i> {{ __('fees.nav.reports') }}
                </a>
                <a href="{{ route('tenant.fees.collections.index') }}"
                   class="btn fw-semibold px-3 text-nowrap"
                   style="background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.32); color: #fff; border-radius: .75rem;">
                    <i class="ti tabler-list-details me-1"></i> {{ __('fees.nav.collections') }}
                </a>
                @if($canCollect)
                    <a href="{{ route('tenant.fees.collections.create') }}"
                       class="btn fw-semibold px-3 shadow-sm text-nowrap"
                       style="background: #fff; color: #0f766e; border-radius: .75rem; border: none; font-weight: 700;">
                        <i class="ti tabler-cash me-1"></i> {{ __('fees.nav.collect_fee') }}
                    </a>
                @endif
            </div>
        </x-slot:actions>
    </x-hero-banner>

    {{-- Quick Filters --}}
    <x-card :title="__('fees.metrics.filters_title')" icon="adjustments-horizontal" bordered class="mb-4">
        <x-slot:actions>
            <span id="metricsLoadingBadge" class="badge bg-label-primary rounded-pill d-none">
                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true" style="width: 0.7rem; height: 0.7rem;"></span>
                {{ __('fees.metrics.updating') }}
            </span>
            <div class="d-flex flex-wrap gap-1 align-items-center">
                <span class="text-muted small me-1 d-none d-md-inline">{{ __('fees.metrics.quick_dates') }}</span>
                <button type="button" class="btn btn-outline-secondary fee-preset-btn" data-metrics-preset="today">{{ __('fees.metrics.today') }}</button>
                <button type="button" class="btn btn-outline-secondary fee-preset-btn" data-metrics-preset="week">{{ __('fees.metrics.last_7_days') }}</button>
                <button type="button" class="btn btn-outline-secondary fee-preset-btn" data-metrics-preset="month">{{ __('fees.metrics.this_month') }}</button>
                <button type="button" class="btn btn-outline-secondary fee-preset-btn" data-metrics-preset="clear">{{ __('fees.metrics.all_dates') }}</button>
                <button type="button" id="metricsResetBtn" class="btn btn-outline-danger fee-preset-btn ms-1" title="{{ __('fees.metrics.reset_title') }}">
                    <i class="ti tabler-refresh me-1"></i>{{ __('fees.metrics.reset') }}
                </button>
            </div>
        </x-slot:actions>

        <form id="feeMetricsFilterForm" method="GET" action="{{ route('tenant.fees.metrics.index') }}">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-sm-6 col-lg-3">
                    <label class="form-label app-form-label" for="metricsAcademicYear">{{ __('fees.metrics.academic_year') }}</label>
                    <select name="academic_year_id" id="metricsAcademicYear" class="form-select">
                        <option value="all" {{ $filters['academic_year_id'] === 'all' ? 'selected' : '' }}>{{ __('fees.metrics.all_academic_years') }}</option>
                        @foreach($filters['academicYears'] as $year)
                            <option value="{{ $year->id }}" {{ (string) $filters['academic_year_id'] === (string) $year->id ? 'selected' : '' }}>
                                {{ $year->name }}{{ $year->is_active ? ' ' . __('fees.metrics.active_suffix') : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <x-date-picker
                        name="from_date"
                        id="metricsFromDate"
                        :label="__('fees.metrics.from_date')"
                        :value="$filters['from_date']"
                        :placeholder="__('fees.metrics.from_date_placeholder')"
                    />
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <x-date-picker
                        name="to_date"
                        id="metricsToDate"
                        :label="__('fees.metrics.to_date')"
                        :value="$filters['to_date']"
                        :placeholder="__('fees.metrics.to_date_placeholder')"
                    />
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <label class="form-label app-form-label" for="metricsClassId">{{ __('fees.metrics.class_label') }}</label>
                    <select name="class_id" id="metricsClassId" class="form-select">
                        <option value="">{{ __('fees.metrics.all_classes') }}</option>
                        @foreach($filters['classes'] as $class)
                            <option value="{{ $class->id }}" {{ (int) $filters['class_id'] === $class->id ? 'selected' : '' }}>
                                {{ $class->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </form>
    </x-card>

    {{-- KPI Summary Cards --}}
    <div id="metricsDashboardBody">
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xxl-5 g-3 mb-4 fee-kpi-grid">
            <div class="col">
                <x-stat-card
                    :title="__('fees.metrics.kpi_today_title')"
                    :value="$currency . number_format($kpis['today_collection'], 2)"
                    icon="cash"
                    color="success"
                    :badge="__('fees.metrics.rcpts_badge', ['count' => $kpis['today_receipts']])"
                    :subtitle="__('fees.metrics.kpi_today_sub', ['date' => today()->format('d M Y')])"
                    data-kpi="today"
                />
            </div>
            <div class="col">
                <x-stat-card
                    :title="__('fees.metrics.kpi_month_title')"
                    :value="$currency . number_format($kpis['month_collection'], 2)"
                    icon="calendar-stats"
                    color="primary"
                    :badge="__('fees.metrics.rcpts_badge', ['count' => $kpis['month_receipts']])"
                    :subtitle="__('fees.metrics.kpi_month_sub', ['month' => now()->locale(app()->getLocale())->translatedFormat('F Y')])"
                    data-kpi="month"
                />
            </div>
            <div class="col">
                <x-stat-card
                    :title="__('fees.metrics.kpi_pending_title')"
                    :value="$currency . number_format($kpis['pending_dues'], 2)"
                    icon="alert-triangle"
                    color="danger"
                    :badge="__('fees.metrics.students_badge', ['count' => $kpis['defaulter_students']])"
                    :subtitle="__('fees.metrics.kpi_pending_sub', ['amount' => $currency . number_format($kpis['overdue_dues'], 2)])"
                    data-kpi="pending"
                />
            </div>
            <div class="col">
                <x-stat-card
                    :title="__('fees.metrics.kpi_rate_title')"
                    :value="number_format($kpis['collection_rate'], 1) . '%'"
                    icon="percentage"
                    color="info"
                    :badge="__('fees.metrics.kpi_rate_badge')"
                    :subtitle="__('fees.metrics.kpi_rate_sub', ['paid' => $currency . number_format($kpis['demand_paid'], 0), 'expected' => $currency . number_format($kpis['demand_expected'], 0)])"
                    data-kpi="rate"
                >
                    <div class="progress" style="height: 6px; border-radius: 50rem;">
                        <div class="progress-bar bg-info" id="kpiRateBar" style="width: {{ min(100, max(0, $kpis['collection_rate'])) }}%; border-radius: 50rem;"></div>
                    </div>
                </x-stat-card>
            </div>
            <div class="col">
                <x-stat-card
                    :title="__('fees.metrics.kpi_waivers_title')"
                    :value="$currency . number_format($kpis['waivers_total'], 2)"
                    icon="discount"
                    color="warning"
                    :badge="__('fees.metrics.cases_badge', ['count' => $totalCases])"
                    :subtitle="__('fees.metrics.kpi_waivers_sub', ['waived' => $currency . number_format($kpis['waived_amount'], 0), 'conc' => $currency . number_format($kpis['concession_amount'], 0)])"
                    data-kpi="waivers"
                />
            </div>
        </div>

        {{-- Row 1: Collection Trend + Payment Mode Breakdown --}}
        <div class="row g-4 mb-4">
            <div class="col-12 col-xl-8">
                <x-card :title="__('fees.metrics.trend_title')" :subtitle="$charts['trend']['daily']['period_label']" icon="chart-area-line" bordered class="h-100">
                    <x-slot:actions>
                        <div class="btn-group btn-group-sm fee-trend-toggle" role="group" aria-label="{{ __('fees.metrics.trend_granularity_aria') }}">
                            <button type="button" class="btn btn-primary active" data-trend-mode="daily">{{ __('fees.metrics.trend_daily') }}</button>
                            <button type="button" class="btn btn-outline-primary" data-trend-mode="monthly">{{ __('fees.metrics.trend_monthly') }}</button>
                        </div>
                    </x-slot:actions>

                    <div id="feeTrendChart" style="min-height: 310px;"></div>
                    <div id="feeTrendEmpty" class="d-none py-4">
                        <x-empty-state icon="chart-line" color="secondary" compact :title="__('fees.metrics.trend_empty')" />
                    </div>
                </x-card>
            </div>

            <div class="col-12 col-xl-4">
                <x-card :title="__('fees.metrics.payment_mode_title')" :subtitle="__('fees.metrics.payment_mode_subtitle')" icon="chart-donut" bordered class="h-100">
                    <div id="paymentModeChart" style="min-height: 245px;"></div>
                    <div id="paymentModeEmpty" class="d-none py-4">
                        <x-empty-state icon="wallet-off" color="secondary" compact :title="__('fees.metrics.payment_mode_empty')" />
                    </div>
                    <div id="paymentModeLegendList" class="mt-2 pt-2 border-top"></div>
                </x-card>
            </div>
        </div>

        {{-- Row 2: Class Collection vs Pending + Fee-Head Revenue --}}
        <div class="row g-4">
            <div class="col-12 col-xl-7">
                <x-card :title="__('fees.metrics.class_comparison_title')" :subtitle="__('fees.metrics.class_comparison_subtitle')" icon="chart-bar" bordered class="h-100">
                    <div id="classComparisonChart" style="min-height: 320px;"></div>
                    <div id="classComparisonEmpty" class="d-none py-4">
                        <x-empty-state icon="school-off" color="secondary" compact :title="__('fees.metrics.class_comparison_empty')" />
                    </div>
                </x-card>
            </div>

            <div class="col-12 col-xl-5">
                <x-card :title="__('fees.metrics.fee_heads_title')" :subtitle="__('fees.metrics.fee_heads_subtitle')" icon="tags" bordered class="h-100">
                    <div id="feeHeadChart" style="min-height: 320px;"></div>
                    <div id="feeHeadEmpty" class="d-none py-4">
                        <x-empty-state icon="tags-off" color="secondary" compact :title="__('fees.metrics.fee_heads_empty')" />
                    </div>
                </x-card>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const currency = @json($currency);
    const i18n = @json(__('fees.metrics.js'));
    const dataUrl = @json(route('tenant.fees.metrics.data', [], false));
    const pageUrl = @json(route('tenant.fees.metrics.index', [], false));
    const defaultAcademicYearId = @json((string) ($filters['activeYear']?->id ?? 'all'));
    let currentMetrics = @json($metrics);
    let currentTrendMode = 'daily';
    let abortController = null;

    function t(key, params = {}) {
        let str = (i18n && i18n[key]) ? String(i18n[key]) : String(key);
        Object.keys(params).forEach(function (k) {
            str = str.replaceAll(':' + k, String(params[k]));
        });
        return str;
    }

    const palette = ['#10b981', '#7367f0', '#00cfe8', '#ff9f43', '#ea5455', '#64748b'];

    const academicYearEl = document.getElementById('metricsAcademicYear');
    const fromDateEl = document.getElementById('metricsFromDate');
    const toDateEl = document.getElementById('metricsToDate');
    const classEl = document.getElementById('metricsClassId');
    const resetBtn = document.getElementById('metricsResetBtn');
    const loadingBadge = document.getElementById('metricsLoadingBadge');
    const dashboardBody = document.getElementById('metricsDashboardBody');

    function formatCurrency(val, decimals = 2) {
        return currency + Number(val || 0).toLocaleString('en-IN', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals,
        });
    }

    function formatLocalYmd(date) {
        const y = date.getFullYear();
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        return y + '-' + m + '-' + d;
    }

    function setDateValue(el, val) {
        if (!el) return;
        if (el._flatpickr) {
            val ? el._flatpickr.setDate(val, false) : el._flatpickr.clear(false);
        } else {
            el.value = val || '';
        }
        const clearBtn = document.querySelector('.js-date-clear[data-target="' + el.id + '"]');
        if (clearBtn) {
            clearBtn.classList.toggle('d-none', !val);
        }
    }

    // ── Chart Instances ────────────────────────────────────────────
    let trendChart = null;
    let modeChart = null;
    let classChart = null;
    let headChart = null;

    function toggleChartVisibility(chartElId, emptyElId, hasData) {
        const chartEl = document.getElementById(chartElId);
        const emptyEl = document.getElementById(emptyElId);
        if (chartEl) chartEl.classList.toggle('d-none', !hasData);
        if (emptyEl) emptyEl.classList.toggle('d-none', hasData);
    }

    function renderTrendChart(metrics) {
        if (typeof ApexCharts === 'undefined') return;
        const trend = metrics.charts?.trend || {};
        const modeData = currentTrendMode === 'monthly' ? (trend.monthly || {}) : (trend.daily || {});
        const labels = modeData.labels || [];

        const trendCardSubtitle = document.querySelector('#feeTrendChart')?.closest('.card')?.querySelector('.card-subtitle');
        if (trendCardSubtitle && modeData.period_label) {
            trendCardSubtitle.textContent = modeData.period_label;
        }

        let series = [];
        let hasData = false;

        if (currentTrendMode === 'monthly') {
            const collected = modeData.collected || [];
            const billed = modeData.billed || [];
            hasData = labels.length > 0 && (collected.some(v => v > 0) || billed.some(v => v > 0));
            series = [
                { name: t('series_collected'), data: collected },
                { name: t('series_billed'), data: billed },
            ];
        } else {
            const amounts = modeData.amounts || [];
            hasData = labels.length > 0 && amounts.some(v => v > 0);
            series = [
                { name: t('series_collection'), data: amounts },
            ];
        }

        toggleChartVisibility('feeTrendChart', 'feeTrendEmpty', hasData);
        if (!hasData) {
            if (trendChart) {
                trendChart.destroy();
                trendChart = null;
            }
            return;
        }

        const options = {
            chart: { type: 'area', height: 310, toolbar: { show: false }, fontFamily: 'inherit', zoom: { enabled: false } },
            series: series,
            colors: currentTrendMode === 'monthly' ? ['#10b981', '#7367f0'] : ['#10b981'],
            stroke: { curve: 'smooth', width: 2.5 },
            fill: {
                type: 'gradient',
                gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.05, stops: [0, 95, 100] }
            },
            dataLabels: { enabled: false },
            xaxis: {
                categories: labels,
                tickAmount: currentTrendMode === 'daily' ? Math.min(10, labels.length) : undefined,
                labels: { rotate: -25 }
            },
            yaxis: {
                labels: { formatter: (val) => formatCurrency(val, 0) }
            },
            legend: { position: 'top' },
            grid: { borderColor: 'rgba(148, 163, 184, 0.16)', strokeDashArray: 4 },
            tooltip: {
                y: { formatter: (val) => formatCurrency(val, 2) }
            }
        };

        if (trendChart) {
            trendChart.updateOptions(options, true, true);
        } else {
            trendChart = new ApexCharts(document.getElementById('feeTrendChart'), options);
            trendChart.render();
        }
    }

    function renderPaymentModeChart(metrics) {
        if (typeof ApexCharts === 'undefined') return;
        const pm = metrics.charts?.payment_modes || {};
        const labels = pm.labels || [];
        const amounts = pm.amounts || [];
        const counts = pm.counts || [];
        const hasData = labels.length > 0 && amounts.some(v => v > 0);

        toggleChartVisibility('paymentModeChart', 'paymentModeEmpty', hasData);
        const legendEl = document.getElementById('paymentModeLegendList');

        if (!hasData) {
            if (modeChart) {
                modeChart.destroy();
                modeChart = null;
            }
            if (legendEl) legendEl.innerHTML = '';
            return;
        }

        const options = {
            chart: { type: 'donut', height: 245, fontFamily: 'inherit' },
            labels: labels,
            series: amounts,
            colors: palette,
            legend: { show: false },
            dataLabels: { enabled: true, formatter: (val) => Math.round(val) + '%' },
            plotOptions: {
                pie: {
                    donut: {
                        size: '68%',
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: t('donut_total'),
                                formatter: () => formatCurrency(pm.total || 0, 0)
                            }
                        }
                    }
                }
            },
            tooltip: {
                y: { formatter: (val) => formatCurrency(val, 2) }
            }
        };

        if (modeChart) {
            modeChart.updateOptions(options, true, true);
        } else {
            modeChart = new ApexCharts(document.getElementById('paymentModeChart'), options);
            modeChart.render();
        }

        if (legendEl) {
            legendEl.innerHTML = labels.map(function (label, idx) {
                const color = palette[idx % palette.length];
                const amt = formatCurrency(amounts[idx] || 0, 2);
                const cnt = counts[idx] || 0;
                return '<div class="fee-mode-legend-row">'
                    + '<div class="d-flex align-items-center gap-2">'
                    + '<span class="fee-mode-dot" style="background:' + color + ';"></span>'
                    + '<span class="fw-semibold text-heading">' + label + '</span>'
                    + '<span class="text-muted">(' + cnt + ')</span>'
                    + '</div>'
                    + '<span class="fw-bold text-heading">' + amt + '</span>'
                    + '</div>';
            }).join('');
        }
    }

    function renderClassComparisonChart(metrics) {
        if (typeof ApexCharts === 'undefined') return;
        const cc = metrics.charts?.class_comparison || {};
        const labels = cc.labels || [];
        const collected = cc.collected || [];
        const pending = cc.pending || [];
        const hasData = labels.length > 0 && (collected.some(v => v > 0) || pending.some(v => v > 0));

        toggleChartVisibility('classComparisonChart', 'classComparisonEmpty', hasData);
        if (!hasData) {
            if (classChart) {
                classChart.destroy();
                classChart = null;
            }
            return;
        }

        const options = {
            chart: { type: 'bar', height: 320, toolbar: { show: false }, fontFamily: 'inherit' },
            series: [
                { name: t('series_collected'), data: collected },
                { name: t('series_pending'), data: pending },
            ],
            colors: ['#10b981', '#ea5455'],
            xaxis: { categories: labels },
            yaxis: {
                labels: { formatter: (val) => formatCurrency(val, 0) }
            },
            plotOptions: {
                bar: { borderRadius: 5, columnWidth: '54%' }
            },
            dataLabels: { enabled: false },
            legend: { position: 'top' },
            grid: { borderColor: 'rgba(148, 163, 184, 0.16)', strokeDashArray: 4 },
            tooltip: {
                y: { formatter: (val) => formatCurrency(val, 2) }
            }
        };

        if (classChart) {
            classChart.updateOptions(options, true, true);
        } else {
            classChart = new ApexCharts(document.getElementById('classComparisonChart'), options);
            classChart.render();
        }
    }

    function renderFeeHeadChart(metrics) {
        if (typeof ApexCharts === 'undefined') return;
        const fh = metrics.charts?.fee_heads || {};
        const labels = fh.labels || [];
        const amounts = fh.amounts || [];
        const shares = fh.shares || [];
        const hasData = labels.length > 0 && amounts.some(v => v > 0);

        toggleChartVisibility('feeHeadChart', 'feeHeadEmpty', hasData);
        if (!hasData) {
            if (headChart) {
                headChart.destroy();
                headChart = null;
            }
            return;
        }

        const chartHeight = Math.max(300, labels.length * 42);
        const options = {
            chart: { type: 'bar', height: chartHeight, toolbar: { show: false }, fontFamily: 'inherit' },
            series: [{ name: t('series_revenue'), data: amounts }],
            colors: ['#7367f0'],
            plotOptions: {
                bar: { horizontal: true, borderRadius: 5, barHeight: '58%', distributed: true }
            },
            dataLabels: {
                enabled: true,
                textAnchor: 'start',
                offsetX: 6,
                style: { fontSize: '11px', colors: ['#475569'] },
                formatter: function (val, opts) {
                    const share = shares[opts.dataPointIndex] ?? 0;
                    return formatCurrency(val, 0) + ' (' + share + '%)';
                }
            },
            xaxis: {
                categories: labels,
                labels: { formatter: (val) => formatCurrency(val, 0) }
            },
            legend: { show: false },
            grid: { borderColor: 'rgba(148, 163, 184, 0.16)', strokeDashArray: 4 },
            tooltip: {
                y: { formatter: (val) => formatCurrency(val, 2) }
            }
        };

        if (headChart) {
            headChart.updateOptions(options, true, true);
        } else {
            headChart = new ApexCharts(document.getElementById('feeHeadChart'), options);
            headChart.render();
        }
    }

    function updateKpiCard(key, valueText, badgeText, subtitleText) {
        const card = document.querySelector('[data-kpi="' + key + '"]');
        if (!card) return;
        const valEl = card.querySelector('.app-stat-value');
        const badgeEl = card.querySelector('.badge');
        const subEl = card.querySelector('.small.text-muted');
        if (valEl) valEl.textContent = valueText;
        if (badgeEl && badgeText !== undefined) badgeEl.textContent = badgeText;
        if (subEl && subtitleText !== undefined) subEl.textContent = subtitleText;
    }

    function syncClassesDropdown(classes, selectedClassId) {
        if (!classEl || !Array.isArray(classes)) return;
        const currentVal = selectedClassId ? String(selectedClassId) : '';
        classEl.innerHTML = '';
        const allOpt = document.createElement('option');
        allOpt.value = '';
        allOpt.textContent = t('all_classes');
        classEl.appendChild(allOpt);
        classes.forEach(function (cls) {
            const opt = document.createElement('option');
            opt.value = cls.id;
            opt.textContent = cls.name;
            if (String(cls.id) === currentVal) {
                opt.selected = true;
            }
            classEl.appendChild(opt);
        });
    }

    function applyMetricsPayload(metrics) {
        currentMetrics = metrics;
        const kpis = metrics.kpis || {};
        const filters = metrics.filters || {};

        // Hero pills
        const heroSession = document.getElementById('heroSessionLabel');
        const heroFiltered = document.getElementById('heroFilteredCollection');
        const heroClassPill = document.getElementById('heroClassPill');
        const heroClassLabel = document.getElementById('heroClassLabel');
        if (heroSession) heroSession.textContent = filters.academic_year_label || t('all_academic_years');
        if (heroFiltered) heroFiltered.textContent = formatCurrency(kpis.period_collection || 0, 2);
        if (heroClassPill && heroClassLabel) {
            heroClassLabel.textContent = filters.class_label || t('all_classes');
            heroClassPill.classList.toggle('d-none', !filters.class_id);
        }

        // KPI cards
        updateKpiCard(
            'today',
            formatCurrency(kpis.today_collection || 0, 2),
            t('rcpts_badge', { count: kpis.today_receipts || 0 })
        );
        updateKpiCard(
            'month',
            formatCurrency(kpis.month_collection || 0, 2),
            t('rcpts_badge', { count: kpis.month_receipts || 0 })
        );
        updateKpiCard(
            'pending',
            formatCurrency(kpis.pending_dues || 0, 2),
            t('students_badge', { count: kpis.defaulter_students || 0 }),
            t('overdue_sub', { amount: formatCurrency(kpis.overdue_dues || 0, 2) })
        );
        updateKpiCard(
            'rate',
            Number(kpis.collection_rate || 0).toFixed(1) + '%',
            t('rate_badge'),
            t('rate_sub', {
                paid: formatCurrency(kpis.demand_paid || 0, 0),
                expected: formatCurrency(kpis.demand_expected || 0, 0),
            })
        );
        const rateBar = document.getElementById('kpiRateBar');
        if (rateBar) {
            const pct = Math.min(100, Math.max(0, Number(kpis.collection_rate || 0)));
            rateBar.style.width = pct + '%';
        }

        const totalCases = (Number(kpis.waived_count || 0) + Number(kpis.concessions_count || 0));
        updateKpiCard(
            'waivers',
            formatCurrency(kpis.waivers_total || 0, 2),
            t('cases_badge', { count: totalCases }),
            t('waivers_sub', {
                waived: formatCurrency(kpis.waived_amount || 0, 0),
                conc: formatCurrency(kpis.concession_amount || 0, 0),
            })
        );

        syncClassesDropdown(metrics.classes, filters.class_id);

        renderTrendChart(metrics);
        renderPaymentModeChart(metrics);
        renderClassComparisonChart(metrics);
        renderFeeHeadChart(metrics);
    }

    async function refreshMetrics(resetClassOnYearChange = false) {
        if (resetClassOnYearChange && classEl) {
            classEl.value = '';
        }

        const params = new URLSearchParams();
        if (academicYearEl?.value) params.set('academic_year_id', academicYearEl.value);
        if (fromDateEl?.value) params.set('from_date', fromDateEl.value);
        if (toDateEl?.value) params.set('to_date', toDateEl.value);
        if (classEl?.value) params.set('class_id', classEl.value);

        const queryString = params.toString();
        const nextBrowserUrl = queryString ? (pageUrl + '?' + queryString) : pageUrl;
        window.history.replaceState({}, '', nextBrowserUrl);

        if (abortController) {
            abortController.abort();
        }
        abortController = new AbortController();

        if (loadingBadge) loadingBadge.classList.remove('d-none');
        if (dashboardBody) dashboardBody.classList.add('fee-metrics-loading');

        try {
            const response = await fetch(dataUrl + (queryString ? '?' + queryString : ''), {
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: abortController.signal,
            });

            if (!response.ok) {
                throw new Error(t('load_error'));
            }

            const payload = await response.json();
            applyMetricsPayload(payload);
        } catch (err) {
            if (err.name !== 'AbortError') {
                console.error(err);
            }
        } finally {
            if (loadingBadge) loadingBadge.classList.add('d-none');
            if (dashboardBody) dashboardBody.classList.remove('fee-metrics-loading');
        }
    }

    // Initial render
    applyMetricsPayload(currentMetrics);

    // Trend granularity toggle
    document.querySelectorAll('[data-trend-mode]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            currentTrendMode = this.dataset.trendMode === 'monthly' ? 'monthly' : 'daily';
            document.querySelectorAll('[data-trend-mode]').forEach(function (other) {
                const isActive = other === btn;
                other.classList.toggle('btn-primary', isActive);
                other.classList.toggle('active', isActive);
                other.classList.toggle('btn-outline-primary', !isActive);
            });
            renderTrendChart(currentMetrics);
        });
    });

    // Quick Filter Listeners
    if (academicYearEl) {
        academicYearEl.addEventListener('change', function () {
            refreshMetrics(true);
        });
    }

    if (classEl) {
        classEl.addEventListener('change', function () {
            refreshMetrics(false);
        });
    }

    [fromDateEl, toDateEl].forEach(function (inputEl) {
        if (!inputEl) return;
        inputEl.addEventListener('change', function () {
            refreshMetrics(false);
        });
        const clearBtn = document.querySelector('.js-date-clear[data-target="' + inputEl.id + '"]');
        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                setTimeout(function () {
                    refreshMetrics(false);
                }, 0);
            });
        }
    });

    document.querySelectorAll('[data-metrics-preset]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const preset = this.dataset.metricsPreset;
            const today = new Date();
            let fromStr = '';
            let toStr = '';

            if (preset === 'today') {
                fromStr = formatLocalYmd(today);
                toStr = fromStr;
            } else if (preset === 'week') {
                const start = new Date(today);
                start.setDate(today.getDate() - 6);
                fromStr = formatLocalYmd(start);
                toStr = formatLocalYmd(today);
            } else if (preset === 'month') {
                const start = new Date(today.getFullYear(), today.getMonth(), 1);
                fromStr = formatLocalYmd(start);
                toStr = formatLocalYmd(today);
            }

            setDateValue(fromDateEl, fromStr);
            setDateValue(toDateEl, toStr);
            refreshMetrics(false);
        });
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            if (academicYearEl) academicYearEl.value = defaultAcademicYearId;
            setDateValue(fromDateEl, '');
            setDateValue(toDateEl, '');
            if (classEl) classEl.value = '';
            refreshMetrics(false);
        });
    }
});
</script>
@endpush
