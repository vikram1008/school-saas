<?php

namespace App\Http\Controllers\Tenant;

use App\Exports\TransportSummaryExport;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Services\TransportReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TransportReportController extends Controller
{
    use TenantAuthorization;

    public function __construct(protected TransportReportService $reportService) {}

    public function index(Request $request): View|JsonResponse
    {
        $this->tenantUser()->authorizeAnyPermission('can_view_transport', 'can_manage_transport');

        $filters = $this->reportService->resolveFilters($request->all());
        $analytics = $this->reportService->buildAnalyticsDashboard($filters);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json($analytics);
        }

        return view('tenant.transport.reports', [
            'filters' => $filters,
            'analytics' => $analytics,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $this->tenantUser()->authorizeAnyPermission('can_view_transport', 'can_manage_transport');

        $filters = $this->reportService->resolveFilters($request->all());

        return response()->json($this->reportService->buildAnalyticsDashboard($filters));
    }

    public function print(Request $request): View
    {
        $this->tenantUser()->authorizeAnyPermission('can_view_transport', 'can_manage_transport');

        $filters = $this->reportService->resolveFilters($request->all());
        $analytics = $this->reportService->buildAnalyticsDashboard($filters);

        return view('tenant.transport.reports-print', [
            'filters' => $filters,
            'analytics' => $analytics,
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $this->tenantUser()->authorizeAnyPermission('can_view_transport', 'can_manage_transport');

        $filters = $this->reportService->resolveFilters($request->all());
        $analytics = $this->reportService->buildAnalyticsDashboard($filters);

        $format = strtolower((string) $request->input('format', 'xlsx')) === 'csv' ? 'csv' : 'xlsx';
        $writerType = $format === 'csv' ? ExcelFormat::CSV : ExcelFormat::XLSX;
        $filename = 'transport_analytics_'.now()->format('Y_m_d_His').'.'.$format;

        return Excel::download(new TransportSummaryExport($analytics), $filename, $writerType);
    }
}
