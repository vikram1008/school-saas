<?php

namespace App\Http\Controllers\Tenant;

use App\Exports\DailyFeeCollectionExport;
use App\Exports\FeeCollectionSummaryExport;
use App\Exports\FeeDefaultersExport;
use App\Exports\MonthlyFinancialSummaryExport;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Services\FeeReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FeeReportController extends Controller
{
    use TenantAuthorization;

    public function __construct(protected FeeReportService $reportService) {}

    public function index(Request $request): View|JsonResponse
    {
        $this->tenantUser()->authorizePermission('can_view_fee_reports');

        $filters = $this->reportService->resolveFilters($request->all());

        if ($request->ajax() || $request->has('draw')) {
            return $this->dataTableResponse($request, $filters);
        }

        $report = match ($filters['tab']) {
            'summary' => $this->reportService->buildSummaryReport($filters),
            'defaulters' => $this->reportService->buildDefaultersStats($filters),
            'monthly' => $this->reportService->buildMonthlyReport($filters),
            default => $this->reportService->buildDailyStats($filters),
        };

        return view('tenant.fees.reports.index', [
            'filters' => $filters,
            'report' => $report,
            'tab' => $filters['tab'],
        ]);
    }

    /**
     * Render the dedicated Fee Metrics & Analytics dashboard (or JSON for AJAX requests).
     */
    public function metrics(Request $request): View|JsonResponse
    {
        $this->tenantUser()->authorizePermission('can_view_fee_reports');

        $filters = $this->reportService->resolveFilters($request->all(), 'metrics');
        $metrics = $this->reportService->buildMetricsDashboard($filters);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json($metrics);
        }

        return view('tenant.fees.reports.metrics', [
            'filters' => $filters,
            'metrics' => $metrics,
        ]);
    }

    /**
     * Serve dynamic JSON metrics payload for quick-filter updates.
     */
    public function metricsData(Request $request): JsonResponse
    {
        $this->tenantUser()->authorizePermission('can_view_fee_reports');

        $filters = $this->reportService->resolveFilters($request->all(), 'metrics');

        return response()->json($this->reportService->buildMetricsDashboard($filters));
    }

    public function print(Request $request): View
    {
        $this->tenantUser()->authorizePermission('can_view_fee_reports');

        $filters = $this->reportService->resolveFilters($request->all());
        $report = $this->buildFullReportData($filters);

        return view('tenant.fees.reports.print', [
            'filters' => $filters,
            'report' => $report,
            'tab' => $filters['tab'],
            'reportTitle' => $this->reportTitle($filters['tab']),
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $this->tenantUser()->authorizePermission('can_view_fee_reports');

        $filters = $this->reportService->resolveFilters($request->all());
        $report = $this->buildFullReportData($filters);

        $format = strtolower((string) $request->input('format', 'xlsx')) === 'csv' ? 'csv' : 'xlsx';
        $writerType = $format === 'csv' ? ExcelFormat::CSV : ExcelFormat::XLSX;

        $export = match ($filters['tab']) {
            'summary' => new FeeCollectionSummaryExport($report),
            'defaulters' => new FeeDefaultersExport($report),
            'monthly' => new MonthlyFinancialSummaryExport($report),
            default => new DailyFeeCollectionExport($report),
        };

        $filename = 'fee_report_'.$filters['tab'].'_'.now()->format('Y_m_d_His').'.'.$format;

        return Excel::download($export, $filename, $writerType);
    }

    /**
     * Serve server-side DataTables JSON payload for paginated fee reports.
     *
     * @param  array<string, mixed>  $filters
     */
    protected function dataTableResponse(Request $request, array $filters): JsonResponse
    {
        $orderColumnIndex = $request->integer('order.0.column', 2);
        $orderDir = (string) $request->input('order.0.dir', 'desc');
        $columns = $request->input('columns', []);
        $orderCol = is_array($columns) && isset($columns[$orderColumnIndex]['data'])
            ? (string) $columns[$orderColumnIndex]['data']
            : '';

        $dtParams = [
            'start' => $request->integer('start', 0),
            'length' => $request->integer('length', 20),
            'search' => (string) $request->input('search.value', ''),
            'order_col' => $orderCol,
            'order_dir' => $orderDir,
            'overdue_only' => $request->boolean('overdue_only'),
        ];

        $payload = match ($filters['tab']) {
            'defaulters' => $this->reportService->paginateDefaultersDataTable($filters, $dtParams),
            default => $this->reportService->paginateDailyDataTable($filters, $dtParams),
        };

        return response()->json([
            'draw' => $request->integer('draw', 1),
            'recordsTotal' => $payload['recordsTotal'],
            'recordsFiltered' => $payload['recordsFiltered'],
            'data' => $payload['data'],
        ]);
    }

    /**
     * Build full (unpaginated) dataset for print and spreadsheet exports.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    protected function buildFullReportData(array $filters): array
    {
        return match ($filters['tab']) {
            'summary' => $this->reportService->buildSummaryReport($filters),
            'defaulters' => $this->reportService->buildDefaultersReport($filters),
            'monthly' => $this->reportService->buildMonthlyReport($filters),
            default => $this->reportService->buildDailyReport($filters),
        };
    }

    protected function reportTitle(string $tab): string
    {
        return match ($tab) {
            'summary' => __('fees.reports.print.title_summary'),
            'defaulters' => __('fees.reports.print.title_defaulters'),
            'monthly' => __('fees.reports.print.title_monthly'),
            default => __('fees.reports.print.title_daily'),
        };
    }
}
