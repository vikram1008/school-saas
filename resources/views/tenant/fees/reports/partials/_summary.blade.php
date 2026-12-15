@php
    $currency = \App\Helpers\Helpers::currencySymbol();
    $summary = $report['summary'];
    $feeHeadRows = $report['feeHeadRows'];
    $classRows = $report['classRows'];
    $grandTotal = (float) $summary['grand_total'];

    $headChartLabels = $feeHeadRows->pluck('name')->values()->all();
    $headChartValues = $feeHeadRows->pluck('total')->map(fn ($v) => round((float) $v, 2))->values()->all();

    $classChartLabels = $classRows->pluck('class_name')->values()->all();
    $classCashSeries = $classRows->pluck('cash')->map(fn ($v) => round((float) $v, 2))->values()->all();
    $classUpiSeries = $classRows->pluck('upi')->map(fn ($v) => round((float) $v, 2))->values()->all();
    $classBankSeries = $classRows->pluck('bank_online')->map(fn ($v) => round((float) $v, 2))->values()->all();
    $classChequeSeries = $classRows->pluck('cheque_dd')->map(fn ($v) => round((float) $v, 2))->values()->all();
@endphp

{{-- Executive KPI Cards --}}
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <x-stat-card
            title="Total Collected"
            :value="$currency . number_format($grandTotal, 2)"
            icon="cash"
            color="success"
            badge="Summary"
            subtitle="Across matched filters"
        />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card
            title="Total Receipts"
            :value="number_format($summary['receipt_count'])"
            icon="receipt"
            color="primary"
            :badge="$summary['student_count'] . ' students'"
            subtitle="Unique paying students"
        />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card
            title="Fee Heads Active"
            :value="number_format($summary['fee_head_count'])"
            icon="tags"
            color="info"
            badge="Categories"
            subtitle="Fee heads with collections"
        />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card
            title="Classes Covered"
            :value="number_format($summary['class_count'])"
            icon="building-community"
            color="warning"
            badge="Grades"
            subtitle="Classes with fee inflows"
        />
    </div>
</div>

{{-- Visual Charts --}}
@if($feeHeadRows->isNotEmpty() || $classRows->isNotEmpty())
<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <x-card title="Fee-Head Share" subtitle="Proportion of collections by fee head" icon="chart-donut" bordered class="h-100">
            <div id="feeHeadDonutChart" style="min-height: 290px;"></div>
        </x-card>
    </div>
    <div class="col-lg-7">
        <x-card title="Class-Wise Payment Mix" subtitle="Cash, UPI, Bank & Cheque split per class" icon="chart-bar" bordered class="h-100">
            <div id="classCollectionBarChart" style="min-height: 290px;"></div>
        </x-card>
    </div>
</div>
@endif

{{-- Tables --}}
<div class="row g-4">
    <div class="col-lg-5">
        <x-card title="Fee-Head-Wise Totals" :subtitle="$feeHeadRows->count() . ' fee head(s)'" icon="tags" bordered class="h-100">
            <div class="app-table-wrapper">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Fee Head</th>
                                <th class="text-center">Rcpts</th>
                                <th style="width: 110px;">Share</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody class="table-border-bottom-0">
                            @forelse($feeHeadRows as $row)
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-heading small">{{ $row['name'] }}</div>
                                        <div class="text-muted" style="font-size: 0.74rem;">{{ $row['frequency'] }}</div>
                                    </td>
                                    <td class="text-center small">{{ $row['receipt_count'] }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height: 6px;">
                                                <div class="progress-bar bg-primary" style="width: {{ min(100, $row['share_percent']) }}%;"></div>
                                            </div>
                                            <span class="small text-muted" style="min-width: 36px;">{{ number_format($row['share_percent'], 0) }}%</span>
                                        </div>
                                    </td>
                                    <td class="text-end fw-bold text-success text-nowrap">{{ $currency }}{{ number_format($row['total'], 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="p-0">
                                        <x-empty-state icon="tags-off" color="secondary" compact title="No fee-head collections found." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if($feeHeadRows->isNotEmpty())
                            <tfoot class="table-light">
                                <tr class="fw-bold">
                                    <td>Total</td>
                                    <td class="text-center">{{ $summary['receipt_count'] }}</td>
                                    <td>100%</td>
                                    <td class="text-end text-success">{{ $currency }}{{ number_format($grandTotal, 2) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </x-card>
    </div>

    <div class="col-lg-7">
        <x-card title="Class-Wise Collection Totals" :subtitle="$classRows->count() . ' class(es)'" icon="building-community" bordered class="h-100">
            <div class="app-table-wrapper">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Class</th>
                                <th class="text-center">Students / Rcpts</th>
                                <th class="text-end">Cash</th>
                                <th class="text-end">UPI</th>
                                <th class="text-end">Bank / Online</th>
                                <th class="text-end">Cheque / DD</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody class="table-border-bottom-0">
                            @forelse($classRows as $row)
                                <tr>
                                    <td class="fw-semibold text-heading small">{{ $row['class_name'] }}</td>
                                    <td class="text-center small">
                                        <span class="badge bg-label-secondary">{{ $row['student_count'] }} / {{ $row['receipt_count'] }}</span>
                                    </td>
                                    <td class="text-end small">{{ $currency }}{{ number_format($row['cash'], 2) }}</td>
                                    <td class="text-end small">{{ $currency }}{{ number_format($row['upi'], 2) }}</td>
                                    <td class="text-end small">{{ $currency }}{{ number_format($row['bank_online'], 2) }}</td>
                                    <td class="text-end small">{{ $currency }}{{ number_format($row['cheque_dd'], 2) }}</td>
                                    <td class="text-end fw-bold text-success text-nowrap">{{ $currency }}{{ number_format($row['total'], 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="p-0">
                                        <x-empty-state icon="school-off" color="secondary" compact title="No class-wise collections found." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if($classRows->isNotEmpty())
                            <tfoot class="table-light">
                                <tr class="fw-bold">
                                    <td>Total</td>
                                    <td class="text-center">{{ $summary['student_count'] }} / {{ $summary['receipt_count'] }}</td>
                                    <td class="text-end">{{ $currency }}{{ number_format($classRows->sum('cash'), 2) }}</td>
                                    <td class="text-end">{{ $currency }}{{ number_format($classRows->sum('upi'), 2) }}</td>
                                    <td class="text-end">{{ $currency }}{{ number_format($classRows->sum('bank_online'), 2) }}</td>
                                    <td class="text-end">{{ $currency }}{{ number_format($classRows->sum('cheque_dd'), 2) }}</td>
                                    <td class="text-end text-success">{{ $currency }}{{ number_format($grandTotal, 2) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </x-card>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof ApexCharts === 'undefined') {
        return;
    }

    const currency = @json($currency);
    const headLabels = @json($headChartLabels);
    const headValues = @json($headChartValues);
    const donutEl = document.getElementById('feeHeadDonutChart');

    if (donutEl && headLabels.length > 0) {
        new ApexCharts(donutEl, {
            chart: { type: 'donut', height: 290, fontFamily: 'inherit' },
            labels: headLabels,
            series: headValues,
            colors: ['#7367f0', '#28c76f', '#00cfe8', '#ff9f43', '#ea5455', '#82868b'],
            legend: { position: 'bottom' },
            dataLabels: { enabled: true },
            plotOptions: {
                pie: {
                    donut: {
                        size: '65%',
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'Total',
                                formatter: function (w) {
                                    const sum = w.globals.seriesTotals.reduce((a, b) => a + b, 0);
                                    return currency + sum.toLocaleString('en-IN');
                                }
                            }
                        }
                    }
                }
            },
            tooltip: {
                y: { formatter: (val) => currency + Number(val).toLocaleString('en-IN', { minimumFractionDigits: 2 }) }
            }
        }).render();
    }

    const classLabels = @json($classChartLabels);
    const barEl = document.getElementById('classCollectionBarChart');
    if (barEl && classLabels.length > 0) {
        new ApexCharts(barEl, {
            chart: { type: 'bar', height: 290, stacked: true, toolbar: { show: false }, fontFamily: 'inherit' },
            series: [
                { name: 'Cash', data: @json($classCashSeries) },
                { name: 'UPI', data: @json($classUpiSeries) },
                { name: 'Bank / Online', data: @json($classBankSeries) },
                { name: 'Cheque / DD', data: @json($classChequeSeries) },
            ],
            colors: ['#7367f0', '#00cfe8', '#28c76f', '#ff9f43'],
            xaxis: { categories: classLabels },
            plotOptions: { bar: { borderRadius: 4, columnWidth: '48%' } },
            legend: { position: 'top' },
            dataLabels: { enabled: false },
            yaxis: {
                labels: { formatter: (val) => currency + Number(val).toLocaleString('en-IN') }
            },
            tooltip: {
                y: { formatter: (val) => currency + Number(val).toLocaleString('en-IN', { minimumFractionDigits: 2 }) }
            }
        }).render();
    }
});
</script>
@endpush
