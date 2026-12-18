<?php

namespace App\Http\Controllers\Tenant;

use App\Exports\Inventory\InventoryAssetsExport;
use App\Exports\Inventory\InventoryConsumptionExport;
use App\Exports\Inventory\InventoryLedgerExport;
use App\Exports\Inventory\InventoryProcurementExport;
use App\Exports\Inventory\InventoryReorderExport;
use App\Exports\Inventory\InventoryValuationExport;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\InventoryStockMovement;
use App\Services\InventoryReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class InventoryReportController extends Controller
{
    use TenantAuthorization;

    public function __construct(protected InventoryReportService $reportService) {}

    public function index(Request $request): View|JsonResponse
    {
        $this->tenantUser()->authorizeAnyPermission('can_view_inventory', 'can_manage_inventory');

        $filters = $this->reportService->resolveFilters($request->all());

        if ($request->ajax() || $request->has('draw')) {
            return $this->dataTableResponse($request, $filters);
        }

        $report = $this->reportService->buildReport($filters);

        return view('tenant.inventory.reports.index', [
            'filters' => $filters,
            'report' => $report,
            'tab' => $filters['tab'],
            'movementTypes' => InventoryStockMovement::typeLabels(),
        ]);
    }

    public function print(Request $request): View
    {
        $this->tenantUser()->authorizeAnyPermission('can_view_inventory', 'can_manage_inventory');

        $filters = $this->reportService->resolveFilters($request->all());
        $report = $this->reportService->buildReport($filters);

        return view('tenant.inventory.reports.print', [
            'filters' => $filters,
            'report' => $report,
            'tab' => $filters['tab'],
            'reportTitle' => __('inventory.reports.tabs.'.$filters['tab']),
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $this->tenantUser()->authorizeAnyPermission('can_view_inventory', 'can_manage_inventory');

        $filters = $this->reportService->resolveFilters($request->all());
        $report = $this->reportService->buildReport($filters);

        $format = strtolower((string) $request->input('format', 'xlsx')) === 'csv' ? 'csv' : 'xlsx';
        $writerType = $format === 'csv' ? ExcelFormat::CSV : ExcelFormat::XLSX;

        $export = match ($filters['tab']) {
            'ledger' => new InventoryLedgerExport($report),
            'reorder' => new InventoryReorderExport($report),
            'consumption' => new InventoryConsumptionExport($report),
            'procurement' => new InventoryProcurementExport($report),
            'assets' => new InventoryAssetsExport($report),
            default => new InventoryValuationExport($report),
        };

        $filename = 'inventory_report_'.$filters['tab'].'_'.now()->format('Y_m_d_His').'.'.$format;

        return Excel::download($export, $filename, $writerType);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function dataTableResponse(Request $request, array $filters): JsonResponse
    {
        $orderColumnIndex = $request->integer('order.0.column', 1);
        $orderDir = (string) $request->input('order.0.dir', 'desc');
        $columns = $request->input('columns', []);
        $orderCol = is_array($columns) && isset($columns[$orderColumnIndex]['data'])
            ? (string) $columns[$orderColumnIndex]['data']
            : '';

        $payload = $this->reportService->paginateDataTable($filters, [
            'start' => $request->integer('start', 0),
            'length' => $request->integer('length', 20),
            'search' => (string) $request->input('search.value', ''),
            'order_col' => $orderCol,
            'order_dir' => $orderDir,
        ]);

        return response()->json([
            'draw' => $request->integer('draw', 1),
            'recordsTotal' => $payload['recordsTotal'],
            'recordsFiltered' => $payload['recordsFiltered'],
            'data' => $payload['data'],
        ]);
    }
}
