<?php

namespace App\Http\Controllers\Tenant;

use App\Exports\DataImport\FeeBalancesTemplateExport;
use App\Exports\DataImport\ImportBatchReportExport;
use App\Exports\DataImport\StaffTemplateExport;
use App\Exports\DataImport\StudentsTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Http\Requests\Tenant\DataImport\CommitImportRequest;
use App\Http\Requests\Tenant\DataImport\StoreImportUploadRequest;
use App\Http\Requests\Tenant\DataImport\UpdateImportResolutionsRequest;
use App\Http\Requests\Tenant\DataImport\UpdateImportRowRequest;
use App\Models\ImportBatch;
use App\Models\ImportBatchRow;
use App\Services\DataImport\DataImportManager;
use App\Services\DataImport\Handlers\AbstractImportHandler;
use App\Services\DataImport\Handlers\FeeBalanceImportHandler;
use App\Services\DataImport\Handlers\StaffImportHandler;
use App\Services\DataImport\Handlers\StudentImportHandler;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DataImportController extends Controller
{
    use TenantAuthorization;

    public function __construct(protected DataImportManager $importManager) {}

    public function index(Request $request): View
    {
        $user = $this->tenantUser();
        $availableHandlers = $this->importManager->availableForUser($user);

        if ($availableHandlers->isEmpty()) {
            abort(403, __('data_import.messages.unauthorized_center'));
        }

        $requestedType = $request->query('type');
        if (is_string($requestedType) && $requestedType !== '') {
            if ($this->importManager->allHandlers()->has($requestedType)) {
                $this->importManager->authorizeType($user, $requestedType);
                $activeType = $requestedType;
            } else {
                $activeType = (string) $availableHandlers->keys()->first();
            }
        } else {
            $activeType = (string) $availableHandlers->keys()->first();
        }

        $activeHandler = $availableHandlers->get($activeType);

        $recentBatches = ImportBatch::with('creator:id,name')
            ->whereIn('type', $availableHandlers->keys()->all())
            ->when(! $user->isSchoolAdmin(), fn ($q) => $q->where('created_by', $user->id))
            ->latest('id')
            ->take(10)
            ->get();

        return view('tenant.data-import.index', [
            'availableHandlers' => $availableHandlers,
            'activeType' => $activeType,
            'activeHandler' => $activeHandler,
            'recentBatches' => $recentBatches,
        ]);
    }

    public function template(string $type): BinaryFileResponse
    {
        $handler = $this->importManager->authorizeType($this->tenantUser(), $type);

        $export = match ($type) {
            ImportBatch::TYPE_STUDENTS => new StudentsTemplateExport($handler instanceof StudentImportHandler ? $handler : app(StudentImportHandler::class)),
            ImportBatch::TYPE_STAFF => new StaffTemplateExport($handler instanceof StaffImportHandler ? $handler : app(StaffImportHandler::class)),
            ImportBatch::TYPE_FEE_BALANCES => new FeeBalancesTemplateExport($handler instanceof FeeBalanceImportHandler ? $handler : app(FeeBalanceImportHandler::class)),
            default => abort(404),
        };

        return Excel::download($export, "{$type}-import-template.xlsx");
    }

    public function upload(StoreImportUploadRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $batch = $this->importManager->stageUpload(
            user: $this->tenantUser(),
            type: $validated['type'],
            file: $request->file('file'),
        );

        return redirect()
            ->route('tenant.data-import.show', $batch)
            ->with('success', __('data_import.messages.staged_success', ['count' => $batch->total_rows]));
    }

    public function show(Request $request, ImportBatch $batch): View|JsonResponse
    {
        $handler = $this->authorizeBatch($batch);
        $statusFilter = is_string($request->query('status')) ? $request->query('status') : 'all';

        $dtSearch = $request->input('search.value');
        $rawSearch = $request->query('search');
        $search = is_string($dtSearch) && trim($dtSearch) !== ''
            ? trim($dtSearch)
            : (is_string($rawSearch) ? trim($rawSearch) : '');

        $updatableCollisionsCount = $batch->rows()
            ->reorder()
            ->where('validation_status', ImportBatchRow::VALIDATION_COLLISION)
            ->where('can_update', true)
            ->count();

        $contactCollisionsCount = $batch->rows()
            ->reorder()
            ->where('validation_status', ImportBatchRow::VALIDATION_COLLISION)
            ->where('can_create_on_collision', true)
            ->count();

        $breakdown = $batch->resolutionBreakdown();

        if ($request->ajax() || $request->has('draw')) {
            return $this->rowsDataTableResponse(
                $request,
                $batch,
                $handler,
                $statusFilter,
                $search,
                $breakdown,
                $updatableCollisionsCount,
                $contactCollisionsCount
            );
        }

        $rowsQuery = $this->buildRowsQuery($batch, $statusFilter, $search);
        $rows = $rowsQuery->paginate(25)->withQueryString();

        if ($batch->isStaged()) {
            return view('tenant.data-import.preview', [
                'batch' => $batch,
                'handler' => $handler,
                'rows' => $rows,
                'breakdown' => $breakdown,
                'statusFilter' => $statusFilter,
                'search' => $search,
                'schema' => $handler->columnSchema(),
                'referenceData' => $handler->referenceData(),
                'updatableCollisionsCount' => $updatableCollisionsCount,
                'contactCollisionsCount' => $contactCollisionsCount,
            ]);
        }

        return view('tenant.data-import.summary', [
            'batch' => $batch,
            'handler' => $handler,
            'rows' => $rows,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'hasIssuesReport' => $batch->hasIssueReportRows(),
            'createdCredentials' => $batch->summary['created_credentials'] ?? [],
        ]);
    }

    public function updateRow(UpdateImportRowRequest $request, ImportBatch $batch, ImportBatchRow $row): JsonResponse|RedirectResponse
    {
        $handler = $this->authorizeBatch($batch);

        if ((int) $row->import_batch_id !== (int) $batch->id) {
            abort(404);
        }

        $updatedRow = $this->importManager->updateRowAndRevalidate(
            $batch,
            $row,
            $request->validated('fields')
        );

        $batch->refresh();

        if ($request->expectsJson()) {
            $updatableCollisionsCount = $batch->rows()
                ->reorder()
                ->where('validation_status', ImportBatchRow::VALIDATION_COLLISION)
                ->where('can_update', true)
                ->count();
            $contactCollisionsCount = $batch->rows()
                ->reorder()
                ->where('validation_status', ImportBatchRow::VALIDATION_COLLISION)
                ->where('can_create_on_collision', true)
                ->count();

            return response()->json([
                'ok' => true,
                'message' => __('data_import.messages.row_updated', ['row' => $updatedRow->row_number]),
                'row' => [
                    'id' => $updatedRow->id,
                    'validation_status' => $updatedRow->validation_status,
                    'errors' => $updatedRow->errors,
                    'collisions' => $updatedRow->collisions,
                    'resolution' => $updatedRow->resolution,
                    'summary' => $handler->rowPreviewSummary($updatedRow),
                ],
                'batch' => [
                    'total_rows' => $batch->total_rows,
                    'valid_rows' => $batch->valid_rows,
                    'collision_rows' => $batch->collision_rows,
                    'error_rows' => $batch->error_rows,
                    'updatable_collisions_count' => $updatableCollisionsCount,
                    'contact_collisions_count' => $contactCollisionsCount,
                    'breakdown' => $batch->resolutionBreakdown(),
                ],
            ]);
        }

        return redirect()
            ->route('tenant.data-import.show', $batch)
            ->with('success', __('data_import.messages.row_updated', ['row' => $updatedRow->row_number]));
    }

    public function updateResolutions(UpdateImportResolutionsRequest $request, ImportBatch $batch): JsonResponse|RedirectResponse
    {
        $this->authorizeBatch($batch);

        $validated = $request->validated();
        $updatedBatch = $this->importManager->applyResolutions(
            $batch,
            $validated['resolutions'] ?? [],
            $validated['bulk_action'] ?? null
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => __('data_import.messages.resolutions_updated'),
                'breakdown' => $updatedBatch->resolutionBreakdown(),
            ]);
        }

        return redirect()
            ->route('tenant.data-import.show', array_filter([
                'batch' => $updatedBatch,
                'status' => $request->input('filter_status'),
                'search' => $request->input('filter_search'),
                'page' => $request->input('page'),
            ]))
            ->with('success', __('data_import.messages.resolutions_updated'));
    }

    public function commit(CommitImportRequest $request, ImportBatch $batch): RedirectResponse
    {
        $this->authorizeBatch($batch);

        $completedBatch = $this->importManager->commitBatch(
            $batch,
            $request->validated('resolutions') ?? []
        );

        return redirect()
            ->route('tenant.data-import.show', $completedBatch)
            ->with('success', __('data_import.messages.committed_success', [
                'created' => $completedBatch->created_count,
                'updated' => $completedBatch->updated_count,
                'skipped' => $completedBatch->skipped_count,
                'excluded' => $completedBatch->excluded_count,
            ]));
    }

    public function commitChunk(CommitImportRequest $request, ImportBatch $batch): JsonResponse
    {
        $this->authorizeBatch($batch);

        $chunkSize = min(max($request->integer('chunk_size', DataImportManager::DEFAULT_CHUNK_SIZE), 5), 50);
        $progress = $this->importManager->processCommitChunk(
            $batch,
            $request->validated('resolutions') ?? [],
            $chunkSize
        );

        if ($progress['done']) {
            session()->flash('success', __('data_import.messages.committed_success', [
                'created' => $progress['created_count'],
                'updated' => $progress['updated_count'],
                'skipped' => $progress['skipped_count'],
                'excluded' => $progress['excluded_count'],
            ]));
        }

        return response()->json(array_merge($progress, [
            'redirect_url' => route('tenant.data-import.show', $batch),
        ]));
    }

    public function downloadReport(Request $request, ImportBatch $batch): BinaryFileResponse
    {
        $handler = $this->authorizeBatch($batch);
        $scope = $request->query('scope') === 'all' ? 'all' : 'issues';
        $filename = "import-{$batch->type}-{$scope}-".now()->format('Ymd-His').'.xlsx';

        return Excel::download(new ImportBatchReportExport($batch, $handler, $scope), $filename);
    }

    public function destroy(ImportBatch $batch): RedirectResponse
    {
        $this->authorizeBatch($batch);

        if ($batch->hasStartedCommit()) {
            return back()->withErrors([
                'batch' => __('data_import.messages.completed_cannot_delete'),
            ]);
        }

        $batch->delete();

        return redirect()
            ->route('tenant.data-import.index')
            ->with('success', __('data_import.messages.batch_discarded'));
    }

    /**
     * @return HasMany<ImportBatchRow, ImportBatch>
     */
    private function buildRowsQuery(ImportBatch $batch, string $statusFilter, string $search): HasMany
    {
        $rowsQuery = $batch->rows();

        if ($batch->isStaged()) {
            match ($statusFilter) {
                'valid' => $rowsQuery->where('validation_status', ImportBatchRow::VALIDATION_VALID),
                'collision' => $rowsQuery->where('validation_status', ImportBatchRow::VALIDATION_COLLISION),
                'error' => $rowsQuery->where('validation_status', ImportBatchRow::VALIDATION_ERROR),
                'excluded' => $rowsQuery->where('resolution', ImportBatchRow::RESOLUTION_EXCLUDE),
                default => null,
            };
        } else {
            match ($statusFilter) {
                'created' => $rowsQuery->where('execution_status', ImportBatchRow::EXEC_CREATED),
                'updated' => $rowsQuery->where('execution_status', ImportBatchRow::EXEC_UPDATED),
                'skipped' => $rowsQuery->where('execution_status', ImportBatchRow::EXEC_SKIPPED),
                'excluded' => $rowsQuery->whereIn('execution_status', [ImportBatchRow::EXEC_EXCLUDED, ImportBatchRow::EXEC_FAILED]),
                default => null,
            };
        }

        if ($search !== '') {
            $like = '%'.$search.'%';
            $rowsQuery->where(function ($q) use ($like, $search): void {
                $q->where('normalized_data', 'like', $like)
                    ->orWhere('execution_message', 'like', $like)
                    ->orWhere('errors', 'like', $like)
                    ->orWhere('collisions', 'like', $like);

                if (ctype_digit($search)) {
                    $q->orWhere('row_number', (int) $search);
                }
            });
        }

        return $rowsQuery;
    }

    /**
     * Build DataTables server-side JSON payload for Stage 2 preview or Stage 3 summary.
     *
     * @param  array{create: int, update: int, skip: int, exclude: int, committable: int}  $breakdown
     */
    private function rowsDataTableResponse(
        Request $request,
        ImportBatch $batch,
        AbstractImportHandler $handler,
        string $statusFilter,
        string $search,
        array $breakdown,
        int $updatableCollisionsCount,
        int $contactCollisionsCount
    ): JsonResponse {
        $recordsTotal = (int) $batch->rows()->reorder()->count();

        $filteredQuery = $this->buildRowsQuery($batch, $statusFilter, $search);
        $recordsFiltered = (int) (clone $filteredQuery)->reorder()->count();

        $orderColIndex = $request->input('order.0.column');
        $orderDir = strtolower((string) $request->input('order.0.dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        $orderColumn = $batch->isStaged()
            ? match ((string) $orderColIndex) {
                '2' => 'validation_status',
                '3' => 'resolution',
                default => 'row_number',
            }
        : match ((string) $orderColIndex) {
            '2' => 'execution_status',
            default => 'row_number',
        };

        $start = max(0, $request->integer('start', 0));
        $requestedLength = $request->integer('length', 25);
        $length = $requestedLength === -1 ? 100 : min(max($requestedLength, 1), 100);

        $rows = $filteredQuery
            ->reorder($orderColumn, $orderDir)
            ->when($orderColumn !== 'row_number', fn ($q) => $q->orderBy('row_number'))
            ->offset($start)
            ->limit($length)
            ->get();

        $data = $rows->map(function (ImportBatchRow $row) use ($batch, $handler): array {
            $collisions = $row->collisions ?? [];
            $collisionSummaries = array_values(array_map(
                static fn (array $c): string => (string) ($c['summary'] ?? ''),
                $collisions
            ));

            return [
                'id' => $row->id,
                'row_number' => $row->row_number,
                'summary' => $handler->rowPreviewSummary($row),
                'validation_status' => $row->validation_status,
                'errors' => $row->errors ?? [],
                'collisions' => $collisions,
                'collision_summaries' => $collisionSummaries,
                'resolution' => $row->resolution,
                'resolution_options' => $row->resolutionOptions(),
                'execution_status' => $row->execution_status,
                'execution_message' => $row->execution_message,
                'normalized_data' => $row->normalized_data ?? [],
                'update_url' => $batch->isStaged()
                    ? route('tenant.data-import.rows.update', [$batch, $row])
                    : null,
            ];
        })->values();

        return response()->json([
            'draw' => $request->integer('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
            'meta' => [
                'total_rows' => (int) $batch->total_rows,
                'valid_rows' => (int) $batch->valid_rows,
                'collision_rows' => (int) $batch->collision_rows,
                'error_rows' => (int) $batch->error_rows,
                'updatable_collisions_count' => $updatableCollisionsCount,
                'contact_collisions_count' => $contactCollisionsCount,
                'breakdown' => $breakdown,
                'created_count' => (int) $batch->created_count,
                'updated_count' => (int) $batch->updated_count,
                'skipped_count' => (int) $batch->skipped_count,
                'excluded_count' => (int) $batch->excluded_count,
            ],
        ]);
    }

    private function authorizeBatch(ImportBatch $batch): AbstractImportHandler
    {
        $user = $this->tenantUser();
        $handler = $this->importManager->authorizeType($user, $batch->type);

        if (! $user->isSchoolAdmin() && (int) $batch->created_by !== (int) $user->id) {
            abort(403, __('data_import.messages.unauthorized_batch'));
        }

        return $handler;
    }
}
