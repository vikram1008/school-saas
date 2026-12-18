@extends('layouts.tenant')

@section('title', __('transport.hero.reports_title'))

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/apex-charts/apex-charts.scss',
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
    ])
@endsection

@section('vendor-script')
    @vite([
        'resources/assets/vendor/libs/apex-charts/apexcharts.js',
        'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
    ])
@endsection

@section('page-style')
<style>
    .tr-preset-btn {
        font-size: 0.75rem;
        font-weight: 600;
        padding: 0.25rem 0.65rem;
        border-radius: 50rem;
    }
    .tr-loading {
        opacity: 0.62;
        transition: opacity 0.18s ease;
    }
    .tr-legend-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.42rem 0;
        border-bottom: 1px dashed rgba(148, 163, 184, 0.22);
        font-size: 0.83rem;
    }
    .tr-legend-row:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }
    .tr-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        flex-shrink: 0;
    }
</style>
@endsection

@section('content')
@php
    use App\Helpers\Helpers;
    $currency = Helpers::currencySymbol();
    $kpis = $analytics['kpis'];
@endphp
<div class="container-xxl flex-grow-1 container-p-y" id="transportReportsPage">

    <x-hero-banner
        gradient="info"
        :badge="__('transport.hero.badge')"
        badgeIcon="chart-area-line"
        :title="__('transport.hero.reports_title')"
        :subtitle="__('transport.hero.reports_subtitle')"
    >
        <div class="d-flex flex-wrap gap-2">
            <span class="app-hero-pill" style="text-transform:none;letter-spacing:0;">
                <i class="ti tabler-calendar-event"></i>
                <strong id="trHeroSession">{{ $analytics['filters']['academic_year_label'] }}</strong>
            </span>
            <span class="app-hero-pill" style="text-transform:none;letter-spacing:0;">
                <i class="ti tabler-users"></i>
                <strong id="trHeroRiders">{{ $kpis['total_riders'] }} / {{ $kpis['total_capacity'] }}</strong> Seats
            </span>
        </div>

        <x-slot:actions>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="{{ route('tenant.transport.reports.print') }}" target="_blank" id="trPrintLink"
                   class="btn fw-semibold px-3 text-nowrap"
                   style="background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.32); color: #fff; border-radius: .75rem;">
                    <i class="ti tabler-printer me-1"></i> {{ __('transport.actions.print_report') }}
                </a>
                <div class="dropdown">
                    <button class="btn fw-semibold px-3 dropdown-toggle text-nowrap" type="button" data-bs-toggle="dropdown"
                            style="background: #fff; color: #0369a1; border-radius: .75rem; border: none;">
                        <i class="ti tabler-download me-1"></i> Export
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li>
                            <a class="dropdown-item" href="{{ route('tenant.transport.reports.export', ['format' => 'xlsx']) }}" id="trExportXlsx">
                                <i class="ti tabler-file-spreadsheet me-2 text-success"></i>{{ __('transport.actions.export_excel') }}
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="{{ route('tenant.transport.reports.export', ['format' => 'csv']) }}" id="trExportCsv">
                                <i class="ti tabler-file-text me-2 text-info"></i>{{ __('transport.actions.export_csv') }}
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </x-slot:actions>
    </x-hero-banner>

    @include('tenant.transport._nav_bar')

    {{-- Filters --}}
    <x-card :title="__('transport.reports.filters_title')" icon="adjustments-horizontal" bordered class="mb-4">
        <x-slot:actions>
            <span id="trLoadingBadge" class="badge bg-label-primary rounded-pill d-none">
                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true" style="width:0.7rem;height:0.7rem;"></span>
                {{ __('transport.reports.updating') }}
            </span>
            <div class="d-flex flex-wrap gap-1 align-items-center">
                <span class="text-muted small me-1 d-none d-md-inline">{{ __('transport.reports.quick_dates') }}</span>
                <button type="button" class="btn btn-outline-secondary tr-preset-btn" data-tr-preset="today">{{ __('transport.reports.today') }}</button>
                <button type="button" class="btn btn-outline-secondary tr-preset-btn" data-tr-preset="week">{{ __('transport.reports.last_7_days') }}</button>
                <button type="button" class="btn btn-outline-secondary tr-preset-btn" data-tr-preset="month">{{ __('transport.reports.this_month') }}</button>
                <button type="button" class="btn btn-outline-secondary tr-preset-btn" data-tr-preset="clear">{{ __('transport.reports.all_dates') }}</button>
                <button type="button" id="trResetBtn" class="btn btn-outline-danger tr-preset-btn ms-1">
                    <i class="ti tabler-refresh me-1"></i>{{ __('transport.actions.reset') }}
                </button>
            </div>
        </x-slot:actions>

        <form id="transportAnalyticsFilterForm" method="GET" action="{{ route('tenant.transport.reports.index') }}">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-sm-6 col-lg-3">
                    <label class="form-label app-form-label" for="trAcademicYear">Academic Year</label>
                    <select name="academic_year_id" id="trAcademicYear" class="form-select">
                        <option value="all" {{ $filters['academic_year_id'] === 'all' ? 'selected' : '' }}>{{ __('transport.reports.all_academic_years') }}</option>
                        @foreach($filters['academicYears'] as $year)
                            <option value="{{ $year->id }}" {{ (string) $filters['academic_year_id'] === (string) $year->id ? 'selected' : '' }}>
                                {{ $year->name }}{{ $year->is_active ? ' (Active)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <x-date-picker name="from_date" id="trFromDate" label="From Date" :value="$filters['from_date']" />
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <x-date-picker name="to_date" id="trToDate" label="To Date" :value="$filters['to_date']" />
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <label class="form-label app-form-label" for="trRouteId">Route</label>
                    <select name="route_id" id="trRouteId" class="form-select">
                        <option value="">{{ __('transport.reports.all_routes') }}</option>
                        @foreach($filters['routes'] as $route)
                            <option value="{{ $route->id }}" {{ (int) $filters['route_id'] === $route->id ? 'selected' : '' }}>
                                {{ $route->route_code }} — {{ $route->displayName() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <label class="form-label app-form-label" for="trVehicleId">Vehicle</label>
                    <select name="vehicle_id" id="trVehicleId" class="form-select">
                        <option value="">{{ __('transport.reports.all_vehicles') }}</option>
                        @foreach($filters['vehicles'] as $vehicle)
                            <option value="{{ $vehicle->id }}" {{ (int) $filters['vehicle_id'] === $vehicle->id ? 'selected' : '' }}>
                                {{ $vehicle->vehicle_code }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </form>
    </x-card>

    <div id="trAnalyticsBody">
        {{-- KPI Cards --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <x-stat-card
                    :title="__('transport.stats.occupancy')"
                    :value="number_format($kpis['utilization_rate'], 1) . '%'"
                    icon="armchair"
                    color="primary"
                    :badge="$kpis['total_riders'] . '/' . $kpis['total_capacity'] . ' Seats'"
                    :subtitle="$kpis['student_riders'] . ' students · ' . $kpis['staff_riders'] . ' staff'"
                    data-tr-kpi="occupancy"
                />
            </div>
            <div class="col-6 col-lg-3">
                <x-stat-card
                    :title="__('transport.stats.fee_collected')"
                    :value="$currency . number_format($kpis['fee_collected'], 0)"
                    icon="cash"
                    color="success"
                    :badge="'Expected: ' . $currency . number_format($kpis['monthly_expected_revenue'], 0) . '/mo'"
                    :subtitle="'Pending: ' . $currency . number_format($kpis['fee_pending'], 0)"
                    data-tr-kpi="revenue"
                />
            </div>
            <div class="col-6 col-lg-3">
                <x-stat-card
                    :title="__('transport.stats.operating_cost')"
                    :value="$currency . number_format($kpis['total_operating_cost'], 0)"
                    icon="gas-station"
                    color="warning"
                    :badge="$kpis['avg_mileage'] > 0 ? $kpis['avg_mileage'] . ' km/L' : 'Fuel + Maint.'"
                    :subtitle="'Fuel: ' . $currency . number_format($kpis['fuel_cost'], 0) . ' · Maint: ' . $currency . number_format($kpis['maintenance_cost'], 0)"
                    data-tr-kpi="cost"
                />
            </div>
            <div class="col-6 col-lg-3">
                <x-stat-card
                    :title="__('transport.stats.compliance_alerts')"
                    :value="$kpis['compliance_alerts_count']"
                    icon="shield-exclamation"
                    :color="$kpis['expired_alerts_count'] > 0 ? 'danger' : 'info'"
                    :badge="$kpis['expired_alerts_count'] . ' Expired'"
                    :subtitle="'Net surplus: ' . $currency . number_format($kpis['net_balance'], 0)"
                    data-tr-kpi="compliance"
                />
            </div>
        </div>

        {{-- Row 1 Charts: Route Occupancy + Expense Breakdown --}}
        <div class="row g-4 mb-4">
            <div class="col-12 col-xl-8">
                <x-card :title="__('transport.reports.chart_occupancy_title')" :subtitle="__('transport.reports.chart_occupancy_sub')" icon="chart-bar" bordered class="h-100">
                    <div id="trOccupancyChart" style="min-height: 310px;"></div>
                    <div id="trOccupancyEmpty" class="d-none py-4">
                        <x-empty-state icon="bus-off" color="secondary" compact :title="__('transport.reports.empty_chart')" />
                    </div>
                </x-card>
            </div>
            <div class="col-12 col-xl-4">
                <x-card :title="__('transport.reports.chart_expenses_title')" :subtitle="__('transport.reports.chart_expenses_sub')" icon="chart-donut" bordered class="h-100">
                    <div id="trExpenseChart" style="min-height: 245px;"></div>
                    <div id="trExpenseEmpty" class="d-none py-4">
                        <x-empty-state icon="gas-station-off" color="secondary" compact :title="__('transport.reports.empty_chart')" />
                    </div>
                    <div id="trExpenseLegend" class="mt-2 pt-2 border-top"></div>
                </x-card>
            </div>
        </div>

        {{-- Row 2 Charts: Monthly Economics + Class Adoption --}}
        <div class="row g-4 mb-4">
            <div class="col-12 col-xl-7">
                <x-card :title="__('transport.reports.chart_economics_title')" :subtitle="__('transport.reports.chart_economics_sub')" icon="chart-area-line" bordered class="h-100">
                    <div id="trEconomicsChart" style="min-height: 310px;"></div>
                    <div id="trEconomicsEmpty" class="d-none py-4">
                        <x-empty-state icon="chart-line" color="secondary" compact :title="__('transport.reports.empty_chart')" />
                    </div>
                </x-card>
            </div>
            <div class="col-12 col-xl-5">
                <x-card :title="__('transport.reports.chart_classes_title')" :subtitle="__('transport.reports.chart_classes_sub')" icon="school" bordered class="h-100">
                    <div id="trClassChart" style="min-height: 310px;"></div>
                    <div id="trClassEmpty" class="d-none py-4">
                        <x-empty-state icon="school-off" color="secondary" compact :title="__('transport.reports.empty_chart')" />
                    </div>
                </x-card>
            </div>
        </div>

        {{-- Route Utilization DataTable --}}
        <x-card title="Route Utilization &amp; Fare Summary" icon="table" bordered>
            <div class="table-responsive">
                <table id="trRouteSummaryTable" class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Route</th>
                            <th>Vehicle</th>
                            <th>Driver</th>
                            <th class="text-center">Riders / Cap.</th>
                            <th class="text-center">Occupancy</th>
                            <th class="text-end">Expected Monthly Fare</th>
                        </tr>
                    </thead>
                    <tbody id="trRouteSummaryBody">
                        @foreach($analytics['route_summary'] as $row)
                            <tr>
                                <td class="fw-semibold">{{ $row['route_code'] }} · {{ $row['name'] }}</td>
                                <td class="small">{{ $row['vehicle_code'] }} ({{ $row['registration_number'] }})</td>
                                <td class="small">{{ $row['driver_name'] }}</td>
                                <td class="text-center">{{ $row['assigned'] }} / {{ $row['capacity'] ?: '—' }}</td>
                                <td class="text-center">
                                    <span class="badge bg-label-{{ $row['utilization'] >= 90 ? 'danger' : ($row['utilization'] >= 70 ? 'warning' : 'success') }} rounded-pill">
                                        {{ $row['utilization'] }}%
                                    </span>
                                </td>
                                <td class="text-end fw-bold tabular-nums">{{ $currency }}{{ number_format($row['expected_monthly_fee'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</div>
@endsection

@push('scripts')
@include('tenant.transport.partials._datatable_init')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const currency = {!! json_encode($currency) !!};
    const i18n = {!! json_encode(__('transport.reports.js')) !!};
    const dataUrl = {!! json_encode(route('tenant.transport.reports.data', [], false)) !!};
    const pageUrl = {!! json_encode(route('tenant.transport.reports.index', [], false)) !!};
    const printUrlBase = {!! json_encode(route('tenant.transport.reports.print', [], false)) !!};
    const exportUrlBase = {!! json_encode(route('tenant.transport.reports.export', [], false)) !!};
    const defaultYearId = {!! json_encode((string) ($filters['activeYear']?->id ?? 'all')) !!};

    let currentAnalytics = {!! json_encode($analytics) !!};
    let abortCtrl = null;

    const palette = ['#7367f0', '#28c76f', '#ff9f43', '#00cfe8', '#ea5455', '#64748b'];
    const fmt = (val, dec = 0) => currency + Number(val || 0).toLocaleString('en-IN', { minimumFractionDigits: dec, maximumFractionDigits: dec });

    const yearEl = document.getElementById('trAcademicYear');
    const fromEl = document.getElementById('trFromDate');
    const toEl = document.getElementById('trToDate');
    const routeEl = document.getElementById('trRouteId');
    const vehicleEl = document.getElementById('trVehicleId');
    const loadingBadge = document.getElementById('trLoadingBadge');
    const bodyEl = document.getElementById('trAnalyticsBody');

    let occChart = null, expChart = null, econChart = null, clsChart = null, summaryDt = null;

    const toggleEmpty = (chartId, emptyId, hasData) => {
        document.getElementById(chartId)?.classList.toggle('d-none', !hasData);
        document.getElementById(emptyId)?.classList.toggle('d-none', hasData);
    };

    const renderOccupancy = (data) => {
        if (typeof ApexCharts === 'undefined') return;
        const c = data.charts?.route_occupancy || {};
        const labels = c.labels || [];
        const assigned = c.assigned || [];
        const available = c.available || [];
        const hasData = labels.length > 0;
        toggleEmpty('trOccupancyChart', 'trOccupancyEmpty', hasData);
        if (!hasData) { if (occChart) { occChart.destroy(); occChart = null; } return; }

        const opts = {
            chart: { type: 'bar', height: 310, stacked: true, toolbar: { show: false }, fontFamily: 'inherit' },
            series: [
                { name: i18n.assigned, data: assigned },
                { name: i18n.available, data: available }
            ],
            colors: ['#7367f0', '#e2e8f0'],
            xaxis: { categories: labels },
            plotOptions: { bar: { borderRadius: 4, columnWidth: '48%' } },
            dataLabels: { enabled: false },
            legend: { position: 'top' },
            grid: { borderColor: 'rgba(148,163,184,0.16)', strokeDashArray: 4 }
        };
        if (occChart) occChart.updateOptions(opts, true, true);
        else { occChart = new ApexCharts(document.getElementById('trOccupancyChart'), opts); occChart.render(); }
    };

    const renderExpenses = (data) => {
        if (typeof ApexCharts === 'undefined') return;
        const c = data.charts?.expense_breakdown || {};
        const labels = c.labels || [];
        const amounts = c.amounts || [];
        const hasData = labels.length > 0 && amounts.some(v => v > 0);
        toggleEmpty('trExpenseChart', 'trExpenseEmpty', hasData);
        const legendEl = document.getElementById('trExpenseLegend');
        if (!hasData) {
            if (expChart) { expChart.destroy(); expChart = null; }
            if (legendEl) legendEl.innerHTML = '';
            return;
        }
        const opts = {
            chart: { type: 'donut', height: 245, fontFamily: 'inherit' },
            labels: labels,
            series: amounts,
            colors: palette,
            legend: { show: false },
            plotOptions: {
                pie: {
                    donut: {
                        size: '68%',
                        labels: {
                            show: true,
                            total: { show: true, label: i18n.total_expense, formatter: () => fmt(c.total || 0, 0) }
                        }
                    }
                }
            },
            tooltip: { y: { formatter: val => fmt(val, 2) } }
        };
        if (expChart) expChart.updateOptions(opts, true, true);
        else { expChart = new ApexCharts(document.getElementById('trExpenseChart'), opts); expChart.render(); }

        if (legendEl) {
            legendEl.innerHTML = labels.map((lbl, idx) => `
                <div class="tr-legend-row">
                    <div class="d-flex align-items-center gap-2">
                        <span class="tr-dot" style="background:${palette[idx % palette.length]}"></span>
                        <span class="fw-semibold text-heading">${lbl}</span>
                    </div>
                    <span class="fw-bold text-heading">${fmt(amounts[idx] || 0, 2)}</span>
                </div>
            `).join('');
        }
    };

    const renderEconomics = (data) => {
        if (typeof ApexCharts === 'undefined') return;
        const c = data.charts?.monthly_economics || {};
        const labels = c.labels || [];
        const fee = c.fee_collected || [];
        const fuel = c.fuel_cost || [];
        const maint = c.maintenance_cost || [];
        const hasData = labels.length > 0 && (fee.some(v => v > 0) || fuel.some(v => v > 0) || maint.some(v => v > 0));
        toggleEmpty('trEconomicsChart', 'trEconomicsEmpty', hasData);
        if (!hasData) { if (econChart) { econChart.destroy(); econChart = null; } return; }

        const opts = {
            chart: { type: 'area', height: 310, toolbar: { show: false }, fontFamily: 'inherit', zoom: { enabled: false } },
            series: [
                { name: i18n.fee_collected, data: fee },
                { name: i18n.fuel_cost, data: fuel },
                { name: i18n.maintenance_cost, data: maint }
            ],
            colors: ['#28c76f', '#ff9f43', '#ea5455'],
            stroke: { curve: 'smooth', width: 2.5 },
            fill: { type: 'gradient', gradient: { opacityFrom: 0.3, opacityTo: 0.05 } },
            dataLabels: { enabled: false },
            xaxis: { categories: labels },
            yaxis: { labels: { formatter: val => fmt(val, 0) } },
            legend: { position: 'top' },
            tooltip: { y: { formatter: val => fmt(val, 2) } },
            grid: { borderColor: 'rgba(148,163,184,0.16)', strokeDashArray: 4 }
        };
        if (econChart) econChart.updateOptions(opts, true, true);
        else { econChart = new ApexCharts(document.getElementById('trEconomicsChart'), opts); econChart.render(); }
    };

    const renderClassAdoption = (data) => {
        if (typeof ApexCharts === 'undefined') return;
        const c = data.charts?.class_adoption || {};
        const labels = c.labels || [];
        const counts = c.counts || [];
        const hasData = labels.length > 0 && counts.some(v => v > 0);
        toggleEmpty('trClassChart', 'trClassEmpty', hasData);
        if (!hasData) { if (clsChart) { clsChart.destroy(); clsChart = null; } return; }

        const opts = {
            chart: { type: 'bar', height: Math.max(280, labels.length * 36), toolbar: { show: false }, fontFamily: 'inherit' },
            series: [{ name: i18n.students, data: counts }],
            colors: ['#00cfe8'],
            plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '56%' } },
            xaxis: { categories: labels },
            dataLabels: { enabled: true },
            grid: { borderColor: 'rgba(148,163,184,0.16)', strokeDashArray: 4 }
        };
        if (clsChart) clsChart.updateOptions(opts, true, true);
        else { clsChart = new ApexCharts(document.getElementById('trClassChart'), opts); clsChart.render(); }
    };

    const updateKpi = (key, valueText, badgeText, subText) => {
        const card = document.querySelector(`[data-tr-kpi="${key}"]`);
        if (!card) return;
        const valEl = card.querySelector('.app-stat-value');
        const badgeEl = card.querySelector('.badge');
        const subEl = card.querySelector('.small.text-muted');
        if (valEl) valEl.textContent = valueText;
        if (badgeEl && badgeText !== undefined) badgeEl.textContent = badgeText;
        if (subEl && subText !== undefined) subEl.textContent = subText;
    };

    const renderRouteTable = (summary) => {
        const tbody = document.getElementById('trRouteSummaryBody');
        const tbl = document.getElementById('trRouteSummaryTable');
        if (!tbody || !tbl) return;
        if (summaryDt) { summaryDt.destroy(); summaryDt = null; }

        tbody.innerHTML = (summary || []).map(r => {
            const color = r.utilization >= 90 ? 'danger' : (r.utilization >= 70 ? 'warning' : 'success');
            return `<tr>
                <td class="fw-semibold">${r.route_code} · ${r.name}</td>
                <td class="small">${r.vehicle_code} (${r.registration_number})</td>
                <td class="small">${r.driver_name}</td>
                <td class="text-center">${r.assigned} / ${r.capacity || '—'}</td>
                <td class="text-center"><span class="badge bg-label-${color} rounded-pill">${r.utilization}%</span></td>
                <td class="text-end fw-bold tabular-nums">${fmt(r.expected_monthly_fee, 2)}</td>
            </tr>`;
        }).join('');

        if (typeof window.initTransportDataTable === 'function') {
            summaryDt = window.initTransportDataTable(tbl, {
                pageLength: 10,
                lengthMenu: [10, 15, 25, 50],
                ordering: true,
                inlineCard: true,
                language: { searchPlaceholder: 'Search routes...' }
            });
        } else if (typeof window.DataTable !== 'undefined') {
            summaryDt = new window.DataTable(tbl, { pageLength: 10, lengthMenu: [10, 15, 25, 50], ordering: true, language: { searchPlaceholder: 'Search routes...' } });
        }
    };

    const applyPayload = (data) => {
        currentAnalytics = data;
        const k = data.kpis || {};
        const f = data.filters || {};

        const hs = document.getElementById('trHeroSession');
        const hr = document.getElementById('trHeroRiders');
        if (hs) hs.textContent = f.academic_year_label || i18n.all_academic_years;
        if (hr) hr.textContent = `${k.total_riders || 0} / ${k.total_capacity || 0}`;

        updateKpi('occupancy', Number(k.utilization_rate || 0).toFixed(1) + '%', `${k.total_riders || 0}/${k.total_capacity || 0} Seats`, `${k.student_riders || 0} students · ${k.staff_riders || 0} staff`);
        updateKpi('revenue', fmt(k.fee_collected || 0, 0), `Expected: ${fmt(k.monthly_expected_revenue || 0, 0)}/mo`, `Pending: ${fmt(k.fee_pending || 0, 0)}`);
        updateKpi('cost', fmt(k.total_operating_cost || 0, 0), k.avg_mileage > 0 ? `${k.avg_mileage} km/L` : 'Fuel + Maint.', `Fuel: ${fmt(k.fuel_cost || 0, 0)} · Maint: ${fmt(k.maintenance_cost || 0, 0)}`);
        updateKpi('compliance', String(k.compliance_alerts_count || 0), `${k.expired_alerts_count || 0} Expired`, `Net surplus: ${fmt(k.net_balance || 0, 0)}`);

        renderOccupancy(data);
        renderExpenses(data);
        renderEconomics(data);
        renderClassAdoption(data);
        renderRouteTable(data.route_summary || []);
    };

    const buildParams = () => {
        const p = new URLSearchParams();
        if (yearEl?.value) p.set('academic_year_id', yearEl.value);
        if (fromEl?.value) p.set('from_date', fromEl.value);
        if (toEl?.value) p.set('to_date', toEl.value);
        if (routeEl?.value) p.set('route_id', routeEl.value);
        if (vehicleEl?.value) p.set('vehicle_id', vehicleEl.value);
        return p;
    };

    const syncActionLinks = (qs) => {
        const suffix = qs ? ('?' + qs) : '';
        const pl = document.getElementById('trPrintLink');
        const ex = document.getElementById('trExportXlsx');
        const ec = document.getElementById('trExportCsv');
        if (pl) pl.href = printUrlBase + suffix;
        if (ex) ex.href = exportUrlBase + (qs ? `?${qs}&format=xlsx` : '?format=xlsx');
        if (ec) ec.href = exportUrlBase + (qs ? `?${qs}&format=csv` : '?format=csv');
    };

    const refresh = async () => {
        const params = buildParams();
        const qs = params.toString();
        window.history.replaceState({}, '', qs ? (pageUrl + '?' + qs) : pageUrl);
        syncActionLinks(qs);

        if (abortCtrl) abortCtrl.abort();
        abortCtrl = new AbortController();
        loadingBadge?.classList.remove('d-none');
        bodyEl?.classList.add('tr-loading');

        try {
            const res = await fetch(dataUrl + (qs ? '?' + qs : ''), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: abortCtrl.signal
            });
            if (!res.ok) throw new Error(i18n.load_error);
            applyPayload(await res.json());
        } catch (err) {
            if (err.name !== 'AbortError') console.error(err);
        } finally {
            loadingBadge?.classList.add('d-none');
            bodyEl?.classList.remove('tr-loading');
        }
    };

    [yearEl, fromEl, toEl, routeEl, vehicleEl].forEach((el) => el?.addEventListener('change', refresh));

    const fmtYmd = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    const setDateVal = (el, val) => {
        if (!el) return;
        if (el._flatpickr) val ? el._flatpickr.setDate(val, false) : el._flatpickr.clear(false);
        else el.value = val || '';
        const cb = document.querySelector(`.js-date-clear[data-target="${el.id}"]`);
        if (cb) cb.classList.toggle('d-none', !val);
    };

    document.querySelectorAll('[data-tr-preset]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const today = new Date();
            const preset = btn.dataset.trPreset;
            if (preset === 'today') { setDateVal(fromEl, fmtYmd(today)); setDateVal(toEl, fmtYmd(today)); }
            else if (preset === 'week') { const s = new Date(today); s.setDate(today.getDate() - 6); setDateVal(fromEl, fmtYmd(s)); setDateVal(toEl, fmtYmd(today)); }
            else if (preset === 'month') { setDateVal(fromEl, fmtYmd(new Date(today.getFullYear(), today.getMonth(), 1))); setDateVal(toEl, fmtYmd(today)); }
            else { setDateVal(fromEl, ''); setDateVal(toEl, ''); }
            refresh();
        });
    });

    document.getElementById('trResetBtn')?.addEventListener('click', () => {
        if (yearEl) yearEl.value = defaultYearId;
        if (routeEl) routeEl.value = '';
        if (vehicleEl) vehicleEl.value = '';
        setDateVal(fromEl, '');
        setDateVal(toEl, '');
        refresh();
    });

    applyPayload(currentAnalytics);
    syncActionLinks(buildParams().toString());
});
</script>
@endpush
