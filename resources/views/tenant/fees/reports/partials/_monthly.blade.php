@php
    $currency = \App\Helpers\Helpers::currencySymbol();
    $summary = $report['summary'];
    $rows = $report['rows'];

    $monthLabels = $rows->pluck('short_label')->values()->all();
    $monthCollected = $rows->pluck('total_collected')->map(fn ($v) => round((float) $v, 2))->values()->all();
    $monthBilled = $rows->pluck('demand_expected')->map(fn ($v) => round((float) $v, 2))->values()->all();
@endphp

{{-- Executive KPI Cards --}}
<div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3 mb-4 fee-kpi-grid">
    <div class="col">
        <x-stat-card
            :title="__('fees.reports.monthly.annual_collection')"
            :value="$currency . number_format($summary['total_collected'], 2)"
            icon="cash"
            color="success"
            :badge="__('fees.metrics.rcpts_badge', ['count' => $summary['receipt_count']])"
            :subtitle="$report['periodLabel']"
        />
    </div>
    <div class="col">
        <x-stat-card
            :title="__('fees.reports.monthly.cash_and_upi')"
            :value="$currency . number_format($summary['cash'] + $summary['upi'], 2)"
            icon="wallet"
            color="primary"
            :badge="__('fees.reports.monthly.badge_counter_upi')"
            :subtitle="__('fees.reports.monthly.cash_upi_sub', ['cash' => $currency . number_format($summary['cash'], 0), 'upi' => $currency . number_format($summary['upi'], 0)])"
        />
    </div>
    <div class="col">
        <x-stat-card
            :title="__('fees.reports.monthly.bank_and_cheque')"
            :value="$currency . number_format($summary['bank_online'] + $summary['cheque_dd'], 2)"
            icon="building-bank"
            color="info"
            :badge="__('fees.reports.monthly.badge_banking')"
            :subtitle="__('fees.reports.monthly.bank_cheque_sub', ['bank' => $currency . number_format($summary['bank_online'], 0), 'cheque' => $currency . number_format($summary['cheque_dd'], 0)])"
        />
    </div>
    <div class="col">
        <x-stat-card
            :title="__('fees.reports.monthly.demands_billed_due')"
            :value="$currency . number_format($summary['demand_expected'], 2)"
            icon="file-invoice"
            color="warning"
            :badge="__('fees.reports.monthly.badge_receivables')"
            :subtitle="__('fees.reports.monthly.pending_sub', ['amount' => $currency . number_format($summary['demand_balance'], 2)])"
        />
    </div>
</div>

{{-- Academic Year Collection Trend Chart --}}
<x-card :title="__('fees.reports.monthly.chart_title')" :subtitle="__('fees.reports.monthly.chart_sub', ['period' => $report['periodLabel']])" icon="chart-line" bordered class="mb-4">
    <div id="monthlyFinancialChart" style="min-height: 290px;"></div>
</x-card>

{{-- Month-by-Month Breakdown Table --}}
<x-card :title="__('fees.reports.monthly.table_title')" :subtitle="__('fees.reports.monthly.table_sub', ['period' => $report['periodLabel'], 'count' => $rows->count()])" icon="calendar-stats" bordered>
    <div class="app-table-wrapper">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ __('fees.reports.monthly.col_month') }}</th>
                        <th class="text-center">{{ __('fees.reports.monthly.col_receipts') }}</th>
                        <th class="text-end">{{ __('fees.reports.monthly.col_cash') }}</th>
                        <th class="text-end">{{ __('fees.reports.monthly.col_upi') }}</th>
                        <th class="text-end">{{ __('fees.reports.monthly.col_bank_online') }}</th>
                        <th class="text-end">{{ __('fees.reports.monthly.col_cheque_dd') }}</th>
                        <th class="text-end">{{ __('fees.reports.monthly.col_total_collected') }}</th>
                        <th class="text-end">{{ __('fees.reports.monthly.col_demand_billed') }}</th>
                        <th class="text-end">{{ __('fees.reports.monthly.col_demand_pending') }}</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @foreach($rows as $row)
                        <tr class="{{ $row['total_collected'] <= 0 && $row['demand_expected'] <= 0 ? 'text-muted' : '' }}">
                            <td class="fw-semibold small">{{ $row['month_label'] }}</td>
                            <td class="text-center small">
                                @if($row['receipt_count'] > 0)
                                    <span class="badge bg-label-primary">{{ $row['receipt_count'] }}</span>
                                @else
                                    0
                                @endif
                            </td>
                            <td class="text-end small">{{ $currency }}{{ number_format($row['cash'], 2) }}</td>
                            <td class="text-end small">{{ $currency }}{{ number_format($row['upi'], 2) }}</td>
                            <td class="text-end small">{{ $currency }}{{ number_format($row['bank_online'], 2) }}</td>
                            <td class="text-end small">{{ $currency }}{{ number_format($row['cheque_dd'], 2) }}</td>
                            <td class="text-end fw-bold {{ $row['total_collected'] > 0 ? 'text-success' : 'text-muted' }} text-nowrap">
                                {{ $currency }}{{ number_format($row['total_collected'], 2) }}
                            </td>
                            <td class="text-end small text-nowrap">{{ $currency }}{{ number_format($row['demand_expected'], 2) }}</td>
                            <td class="text-end small {{ $row['demand_balance'] > 0 ? 'text-danger fw-semibold' : 'text-muted' }} text-nowrap">
                                {{ $currency }}{{ number_format($row['demand_balance'], 2) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="table-light">
                    <tr class="fw-bold">
                        <td>{{ __('fees.reports.monthly.total_period', ['period' => $report['periodLabel']]) }}</td>
                        <td class="text-center">{{ $summary['receipt_count'] }}</td>
                        <td class="text-end">{{ $currency }}{{ number_format($summary['cash'], 2) }}</td>
                        <td class="text-end">{{ $currency }}{{ number_format($summary['upi'], 2) }}</td>
                        <td class="text-end">{{ $currency }}{{ number_format($summary['bank_online'], 2) }}</td>
                        <td class="text-end">{{ $currency }}{{ number_format($summary['cheque_dd'], 2) }}</td>
                        <td class="text-end text-success">{{ $currency }}{{ number_format($summary['total_collected'], 2) }}</td>
                        <td class="text-end">{{ $currency }}{{ number_format($summary['demand_expected'], 2) }}</td>
                        <td class="text-end text-danger">{{ $currency }}{{ number_format($summary['demand_balance'], 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</x-card>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const chartEl = document.getElementById('monthlyFinancialChart');
    if (!chartEl || typeof ApexCharts === 'undefined') {
        return;
    }

    const currency = @json($currency);
    new ApexCharts(chartEl, {
        chart: { type: 'bar', height: 290, toolbar: { show: false }, fontFamily: 'inherit' },
        series: [
            { name: @json(__('fees.metrics.js.series_collected')), data: @json($monthCollected) },
            { name: @json(__('fees.metrics.js.series_billed')), data: @json($monthBilled) },
        ],
        colors: ['#28c76f', '#7367f0'],
        xaxis: { categories: @json($monthLabels) },
        plotOptions: { bar: { borderRadius: 5, columnWidth: '52%' } },
        dataLabels: { enabled: false },
        legend: { position: 'top' },
        yaxis: {
            labels: { formatter: (val) => currency + Number(val).toLocaleString('en-IN') }
        },
        tooltip: {
            y: { formatter: (val) => currency + Number(val).toLocaleString('en-IN', { minimumFractionDigits: 2 }) }
        }
    }).render();
});
</script>
@endpush
