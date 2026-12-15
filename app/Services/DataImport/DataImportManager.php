<?php

namespace App\Services\DataImport;

use App\Models\ImportBatch;
use App\Models\ImportBatchRow;
use App\Models\TenantUser;
use App\Services\ActivityLogger;
use App\Services\DataImport\Handlers\AbstractImportHandler;
use App\Services\DataImport\Handlers\FeeBalanceImportHandler;
use App\Services\DataImport\Handlers\StaffImportHandler;
use App\Services\DataImport\Handlers\StudentImportHandler;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\BaseReader;

class DataImportManager
{
    public const MAX_IMPORT_ROWS = 5000;

    public const SYNC_COMMIT_THRESHOLD = 50;

    public const DEFAULT_CHUNK_SIZE = 25;

    /** @var array<string, AbstractImportHandler> */
    private array $handlers = [];

    public function __construct(
        StudentImportHandler $studentHandler,
        StaffImportHandler $staffHandler,
        FeeBalanceImportHandler $feeBalanceHandler,
    ) {
        foreach ([$studentHandler, $staffHandler, $feeBalanceHandler] as $handler) {
            $this->handlers[$handler->type()] = $handler;
        }
    }

    public function handler(string $type): AbstractImportHandler
    {
        if (! isset($this->handlers[$type])) {
            abort(404, "Unsupported import type \"{$type}\".");
        }

        return $this->handlers[$type];
    }

    /**
     * All handlers registered in display order.
     *
     * @return Collection<string, AbstractImportHandler>
     */
    public function allHandlers(): Collection
    {
        return collect($this->handlers);
    }

    /**
     * Handlers enabled for this school and authorized for the given user.
     *
     * @return Collection<string, AbstractImportHandler>
     */
    public function availableForUser(TenantUser $user): Collection
    {
        return $this->allHandlers()->filter(
            fn (AbstractImportHandler $handler): bool => $handler->isModuleEnabled() && $handler->userCanAccess($user)
        );
    }

    /**
     * Authorize the user for a given import type (also enforcing school module availability).
     */
    public function authorizeType(TenantUser $user, string $type): AbstractImportHandler
    {
        $handler = $this->handler($type);

        if (! $handler->isModuleEnabled()) {
            abort(403, "{$handler->label()} import is unavailable because the required module is disabled for this school.");
        }

        if (! $handler->userCanAccess($user)) {
            abort(403, "You don't have permission to import {$handler->label()}.");
        }

        return $handler;
    }

    /**
     * Step 1: Parse uploaded Excel/CSV file, validate & detect collisions, and stage rows without committing.
     *
     * @param  array<string, mixed>  $options
     */
    public function stageUpload(
        TenantUser $user,
        string $type,
        UploadedFile $file,
        array $options = []
    ): ImportBatch {
        $handler = $this->authorizeType($user, $type);

        $parsedRows = $this->parseSpreadsheet($file, $handler);
        $evaluatedRows = $handler->evaluateBatch($parsedRows, $options);

        return DB::connection('tenant')->transaction(function () use ($user, $type, $file, $options, $evaluatedRows): ImportBatch {
            $batch = ImportBatch::create([
                'type' => $type,
                'created_by' => $user->id,
                'original_filename' => $file->getClientOriginalName(),
                'file_size' => $file->getSize(),
                'status' => ImportBatch::STATUS_STAGED,
                'options' => $options,
                'total_rows' => count($evaluatedRows),
                'valid_rows' => count(array_filter($evaluatedRows, fn (array $r): bool => $r['validation_status'] === ImportBatchRow::VALIDATION_VALID)),
                'collision_rows' => count(array_filter($evaluatedRows, fn (array $r): bool => $r['validation_status'] === ImportBatchRow::VALIDATION_COLLISION)),
                'error_rows' => count(array_filter($evaluatedRows, fn (array $r): bool => $r['validation_status'] === ImportBatchRow::VALIDATION_ERROR)),
            ]);

            $now = now();
            $insertPayload = [];
            foreach ($evaluatedRows as $row) {
                $insertPayload[] = [
                    'import_batch_id' => $batch->id,
                    'row_number' => $row['row_number'],
                    'raw_data' => json_encode($row['raw_data'], JSON_THROW_ON_ERROR),
                    'normalized_data' => json_encode($row['normalized_data'], JSON_THROW_ON_ERROR),
                    'validation_status' => $row['validation_status'],
                    'errors' => json_encode($row['errors'], JSON_THROW_ON_ERROR),
                    'collisions' => json_encode($row['collisions'], JSON_THROW_ON_ERROR),
                    'matched_model_type' => $row['matched_model_type'],
                    'matched_model_id' => $row['matched_model_id'],
                    'can_update' => $row['can_update'],
                    'can_create_on_collision' => $row['can_create_on_collision'],
                    'resolution' => $row['resolution'],
                    'execution_status' => ImportBatchRow::EXEC_PENDING,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($insertPayload, 250) as $chunk) {
                ImportBatchRow::insert($chunk);
            }

            return $batch->fresh();
        });
    }

    /**
     * Edit a staged row (Fix action) and re-validate the entire batch so intra-file collisions update accurately.
     *
     * @param  array<string, mixed>  $updatedFields
     */
    public function updateRowAndRevalidate(ImportBatch $batch, ImportBatchRow $row, array $updatedFields): ImportBatchRow
    {
        if ($batch->hasStartedCommit()) {
            throw ValidationException::withMessages([
                'batch' => 'This import batch has already started committing and cannot be edited.',
            ]);
        }

        $handler = $this->handler($batch->type);
        $allowedKeys = array_keys($handler->columnSchema());

        $merged = $row->normalized_data ?? [];
        foreach ($allowedKeys as $key) {
            if (array_key_exists($key, $updatedFields)) {
                $val = $updatedFields[$key];
                $merged[$key] = is_string($val) ? (trim($val) !== '' ? trim($val) : null) : $val;
            }
        }

        $row->update([
            'normalized_data' => $merged,
            // If user edited a previously error/excluded row, clear resolution so re-evaluation picks 'create'/'skip' cleanly
            'resolution' => $row->isError() ? '' : $row->resolution,
        ]);

        $this->revalidateBatch($batch);

        return $row->fresh();
    }

    /**
     * Re-run validation and collision checks for all rows in a staged batch using chunked reads & dirty-only writes.
     */
    public function revalidateBatch(ImportBatch $batch): ImportBatch
    {
        $handler = $this->handler($batch->type);
        $input = [];

        $batch->rows()
            ->reorder()
            ->orderBy('id')
            ->select(['id', 'row_number', 'raw_data', 'normalized_data', 'resolution'])
            ->chunkById(250, function (Collection $chunk) use (&$input): void {
                foreach ($chunk as $r) {
                    $input[] = [
                        'row_number' => $r->row_number,
                        'data' => $r->normalized_data ?? $r->raw_data ?? [],
                        'current_resolution' => $r->resolution !== '' ? $r->resolution : null,
                    ];
                }
            });

        usort($input, static fn (array $a, array $b): int => $a['row_number'] <=> $b['row_number']);

        $evaluated = $handler->evaluateBatch($input, $batch->options ?? []);
        $evaluatedByRowNumber = [];
        foreach ($evaluated as $item) {
            $evaluatedByRowNumber[(int) $item['row_number']] = $item;
        }
        unset($evaluated, $input);

        DB::connection('tenant')->transaction(function () use ($batch, $evaluatedByRowNumber): void {
            $batch->rows()
                ->reorder()
                ->orderBy('id')
                ->chunkById(250, function (Collection $chunk) use ($evaluatedByRowNumber): void {
                    foreach ($chunk as $model) {
                        $item = $evaluatedByRowNumber[(int) $model->row_number] ?? null;
                        if ($item === null) {
                            continue;
                        }

                        $nextAttributes = [
                            'normalized_data' => $item['normalized_data'],
                            'validation_status' => $item['validation_status'],
                            'errors' => $item['errors'],
                            'collisions' => $item['collisions'],
                            'matched_model_type' => $item['matched_model_type'],
                            'matched_model_id' => $item['matched_model_id'],
                            'can_update' => $item['can_update'],
                            'can_create_on_collision' => $item['can_create_on_collision'],
                            'resolution' => $item['resolution'],
                        ];

                        $changed = $model->validation_status !== $nextAttributes['validation_status']
                            || $model->matched_model_type !== $nextAttributes['matched_model_type']
                            || (int) ($model->matched_model_id ?? 0) !== (int) ($nextAttributes['matched_model_id'] ?? 0)
                            || (bool) $model->can_update !== (bool) $nextAttributes['can_update']
                            || (bool) $model->can_create_on_collision !== (bool) $nextAttributes['can_create_on_collision']
                            || $model->resolution !== $nextAttributes['resolution']
                            || ($model->errors ?? []) !== $nextAttributes['errors']
                            || ($model->collisions ?? []) !== $nextAttributes['collisions']
                            || ($model->normalized_data ?? []) !== $nextAttributes['normalized_data'];

                        if ($changed) {
                            $model->update($nextAttributes);
                        }
                    }
                });

            $batch->recalculateCounts();
        });

        return $batch->fresh();
    }

    /**
     * Apply per-row resolutions and/or set-based bulk resolution updates on a staged batch.
     *
     * @param  array<int|string, string>  $rowResolutions
     */
    public function applyResolutions(ImportBatch $batch, array $rowResolutions = [], ?string $bulkAction = null): ImportBatch
    {
        if ($batch->hasStartedCommit()) {
            throw ValidationException::withMessages([
                'batch' => 'This import batch has already been finalized or started committing.',
            ]);
        }

        DB::connection('tenant')->transaction(function () use ($batch, $rowResolutions, $bulkAction): void {
            if ($bulkAction !== null) {
                $baseQuery = fn () => $batch->rows()->reorder();

                match ($bulkAction) {
                    'skip_collisions' => $baseQuery()
                        ->where('validation_status', ImportBatchRow::VALIDATION_COLLISION)
                        ->update(['resolution' => ImportBatchRow::RESOLUTION_SKIP]),
                    'update_collisions' => $baseQuery()
                        ->where('validation_status', ImportBatchRow::VALIDATION_COLLISION)
                        ->where('can_update', true)
                        ->update(['resolution' => ImportBatchRow::RESOLUTION_UPDATE]),
                    'create_contact_collisions' => $baseQuery()
                        ->where('validation_status', ImportBatchRow::VALIDATION_COLLISION)
                        ->where('can_create_on_collision', true)
                        ->update(['resolution' => ImportBatchRow::RESOLUTION_CREATE]),
                    'exclude_collisions' => $baseQuery()
                        ->where('validation_status', ImportBatchRow::VALIDATION_COLLISION)
                        ->update(['resolution' => ImportBatchRow::RESOLUTION_EXCLUDE]),
                    'exclude_errors' => $baseQuery()
                        ->where('validation_status', ImportBatchRow::VALIDATION_ERROR)
                        ->update(['resolution' => ImportBatchRow::RESOLUTION_EXCLUDE]),
                    'reset_defaults' => $this->resetDefaultResolutionsBulk($batch),
                    default => null,
                };
            }

            if ($rowResolutions !== []) {
                $targetIds = array_values(array_unique(array_map('intval', array_keys($rowResolutions))));
                $targetRows = $batch->rows()
                    ->reorder()
                    ->whereIn('id', $targetIds)
                    ->get();

                foreach ($targetRows as $row) {
                    $requested = (string) ($rowResolutions[$row->id] ?? $rowResolutions[(string) $row->id] ?? '');
                    if (! in_array($requested, $row->allowedResolutions(), true)) {
                        throw ValidationException::withMessages([
                            "resolutions.{$row->id}" => "Resolution \"{$requested}\" is not allowed for Row {$row->row_number}.",
                        ]);
                    }

                    if ($requested !== $row->resolution) {
                        $row->update(['resolution' => $requested]);
                    }
                }
            }
        });

        return $batch->fresh();
    }

    /**
     * Step 3 (Atomic Single Transaction): Commit valid/resolved rows inside a single tenant database transaction.
     *
     * @param  array<int|string, string>  $submittedResolutions
     */
    public function commitBatch(ImportBatch $batch, array $submittedResolutions = []): ImportBatch
    {
        if (! $batch->isStaged()) {
            throw ValidationException::withMessages([
                'batch' => 'This import batch has already been processed.',
            ]);
        }

        if ($submittedResolutions !== [] && ! $batch->hasStartedCommit()) {
            $this->applyResolutions($batch, $submittedResolutions);
        }

        $handler = $this->handler($batch->type);

        if (! ($batch->summary['chunk_prepared'] ?? false)) {
            $this->revalidateAndEnsureCommittable($batch);
            $batch->refresh();
        }

        $completedBatch = DB::connection('tenant')->transaction(function () use ($batch, $handler): ImportBatch {
            /** @var ImportBatch $lockedBatch */
            $lockedBatch = ImportBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();

            if (! $lockedBatch->isStaged()) {
                throw ValidationException::withMessages([
                    'batch' => 'This import batch was already committed.',
                ]);
            }

            $ignored = $this->bulkFinalizeIgnoredRows($lockedBatch);
            $createdCount = (int) $lockedBatch->created_count;
            $updatedCount = (int) $lockedBatch->updated_count;
            $skippedCount = (int) $lockedBatch->skipped_count + $ignored['skipped'];
            $excludedCount = (int) $lockedBatch->excluded_count + $ignored['excluded'];
            $credentials = is_array($lockedBatch->summary['created_credentials'] ?? null)
                ? $lockedBatch->summary['created_credentials']
                : [];

            $handler->beginCommitSession();
            try {
                $lockedBatch->rows()
                    ->reorder()
                    ->where('execution_status', ImportBatchRow::EXEC_PENDING)
                    ->whereIn('resolution', [ImportBatchRow::RESOLUTION_CREATE, ImportBatchRow::RESOLUTION_UPDATE])
                    ->orderBy('id')
                    ->chunkById(100, function (Collection $chunk) use ($handler, $lockedBatch, &$createdCount, &$updatedCount, &$credentials): void {
                        foreach ($chunk as $row) {
                            $result = $handler->commitRow($row, $lockedBatch->options ?? []);

                            $row->update([
                                'execution_status' => $result['execution_status'],
                                'execution_message' => $result['execution_message'],
                                'created_record_id' => $result['created_record_id'],
                                'created_credentials' => $result['created_credentials'],
                            ]);

                            if ($result['execution_status'] === ImportBatchRow::EXEC_CREATED) {
                                $createdCount++;
                                if (! empty($result['created_credentials'])) {
                                    $summary = $handler->rowPreviewSummary($row);
                                    $credentials[] = array_merge($result['created_credentials'], [
                                        'row_number' => $row->row_number,
                                        'name' => $summary['primary'],
                                    ]);
                                }
                            } elseif ($result['execution_status'] === ImportBatchRow::EXEC_UPDATED) {
                                $updatedCount++;
                            }
                        }
                    });
            } finally {
                $handler->endCommitSession();
            }

            $lockedBatch->update([
                'status' => ImportBatch::STATUS_COMPLETED,
                'created_count' => $createdCount,
                'updated_count' => $updatedCount,
                'skipped_count' => $skippedCount,
                'excluded_count' => $excludedCount,
                'committed_at' => now(),
                'summary' => [
                    'created_credentials' => $credentials,
                ],
            ]);

            return $lockedBatch->fresh();
        });

        $this->logCommitActivity($completedBatch, $handler);

        return $completedBatch;
    }

    /**
     * Step 3 (Chunked Heavy-Data Mode): Commit one bounded chunk per request without hitting PHP/HTTP timeouts.
     * Each chunk executes inside an atomic DB transaction and marks processed rows so progress is resumable and idempotent.
     *
     * @param  array<int|string, string>  $submittedResolutions
     * @return array{
     *     done: bool,
     *     chunk_size: int,
     *     processed_in_chunk: int,
     *     total_committable: int,
     *     processed_committable: int,
     *     remaining_committable: int,
     *     created_count: int,
     *     updated_count: int,
     *     skipped_count: int,
     *     excluded_count: int,
     *     progress_percent: int
     * }
     */
    public function processCommitChunk(
        ImportBatch $batch,
        array $submittedResolutions = [],
        int $chunkSize = self::DEFAULT_CHUNK_SIZE
    ): array {
        $chunkSize = max(1, min($chunkSize, 100));
        $handler = $this->handler($batch->type);

        if (! $batch->isStaged()) {
            $totalCommittable = (int) ($batch->created_count + $batch->updated_count);

            return [
                'done' => true,
                'chunk_size' => $chunkSize,
                'processed_in_chunk' => 0,
                'total_committable' => $totalCommittable,
                'processed_committable' => $totalCommittable,
                'remaining_committable' => 0,
                'created_count' => (int) $batch->created_count,
                'updated_count' => (int) $batch->updated_count,
                'skipped_count' => (int) $batch->skipped_count,
                'excluded_count' => (int) $batch->excluded_count,
                'progress_percent' => 100,
            ];
        }

        if (! ($batch->summary['chunk_prepared'] ?? false)) {
            if ($submittedResolutions !== [] && ! $batch->hasStartedCommit()) {
                $this->applyResolutions($batch, $submittedResolutions);
            }

            $this->revalidateAndEnsureCommittable($batch);
            $batch->refresh();

            DB::connection('tenant')->transaction(function () use ($batch): void {
                /** @var ImportBatch $lockedBatch */
                $lockedBatch = ImportBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();

                if (! $lockedBatch->isStaged() || ($lockedBatch->summary['chunk_prepared'] ?? false)) {
                    return;
                }

                $ignored = $this->bulkFinalizeIgnoredRows($lockedBatch);
                $totalCommittable = $lockedBatch->rows()
                    ->reorder()
                    ->where('execution_status', ImportBatchRow::EXEC_PENDING)
                    ->whereIn('resolution', [ImportBatchRow::RESOLUTION_CREATE, ImportBatchRow::RESOLUTION_UPDATE])
                    ->count();

                $summary = is_array($lockedBatch->summary) ? $lockedBatch->summary : [];
                $summary['chunk_prepared'] = true;
                $summary['total_committable'] = $totalCommittable;
                $summary['created_credentials'] = $summary['created_credentials'] ?? [];

                $lockedBatch->update([
                    'skipped_count' => (int) $lockedBatch->skipped_count + $ignored['skipped'],
                    'excluded_count' => (int) $lockedBatch->excluded_count + $ignored['excluded'],
                    'summary' => $summary,
                ]);
            });

            $batch->refresh();
        }

        $processedInChunk = 0;
        $justCompleted = false;

        /** @var ImportBatch $updatedBatch */
        $updatedBatch = DB::connection('tenant')->transaction(function () use ($batch, $handler, $chunkSize, &$processedInChunk, &$justCompleted): ImportBatch {
            /** @var ImportBatch $lockedBatch */
            $lockedBatch = ImportBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();

            if (! $lockedBatch->isStaged()) {
                return $lockedBatch;
            }

            $chunkRows = $lockedBatch->rows()
                ->reorder()
                ->where('execution_status', ImportBatchRow::EXEC_PENDING)
                ->whereIn('resolution', [ImportBatchRow::RESOLUTION_CREATE, ImportBatchRow::RESOLUTION_UPDATE])
                ->orderBy('id')
                ->limit($chunkSize)
                ->get();

            $createdInChunk = 0;
            $updatedInChunk = 0;
            $newCredentials = [];

            if ($chunkRows->isNotEmpty()) {
                $handler->beginCommitSession();
                try {
                    foreach ($chunkRows as $row) {
                        $result = $handler->commitRow($row, $lockedBatch->options ?? []);

                        $row->update([
                            'execution_status' => $result['execution_status'],
                            'execution_message' => $result['execution_message'],
                            'created_record_id' => $result['created_record_id'],
                            'created_credentials' => $result['created_credentials'],
                        ]);

                        $processedInChunk++;

                        if ($result['execution_status'] === ImportBatchRow::EXEC_CREATED) {
                            $createdInChunk++;
                            if (! empty($result['created_credentials'])) {
                                $summary = $handler->rowPreviewSummary($row);
                                $newCredentials[] = array_merge($result['created_credentials'], [
                                    'row_number' => $row->row_number,
                                    'name' => $summary['primary'],
                                ]);
                            }
                        } elseif ($result['execution_status'] === ImportBatchRow::EXEC_UPDATED) {
                            $updatedInChunk++;
                        }
                    }
                } finally {
                    $handler->endCommitSession();
                }
            }

            $remainingAfter = $lockedBatch->rows()
                ->reorder()
                ->where('execution_status', ImportBatchRow::EXEC_PENDING)
                ->whereIn('resolution', [ImportBatchRow::RESOLUTION_CREATE, ImportBatchRow::RESOLUTION_UPDATE])
                ->count();

            $summary = is_array($lockedBatch->summary) ? $lockedBatch->summary : [];
            $existingCreds = is_array($summary['created_credentials'] ?? null) ? $summary['created_credentials'] : [];
            $summary['created_credentials'] = array_merge($existingCreds, $newCredentials);

            $updates = [
                'created_count' => (int) $lockedBatch->created_count + $createdInChunk,
                'updated_count' => (int) $lockedBatch->updated_count + $updatedInChunk,
                'summary' => $summary,
            ];

            if ($remainingAfter === 0) {
                $updates['status'] = ImportBatch::STATUS_COMPLETED;
                $updates['committed_at'] = now();
                $justCompleted = true;
            }

            $lockedBatch->update($updates);

            return $lockedBatch->fresh();
        });

        if ($justCompleted) {
            $this->logCommitActivity($updatedBatch, $handler);
        }

        $totalCommittable = (int) ($updatedBatch->summary['total_committable'] ?? ($updatedBatch->created_count + $updatedBatch->updated_count));
        $processedTotal = (int) ($updatedBatch->created_count + $updatedBatch->updated_count);
        $remaining = $updatedBatch->isStaged() ? max(0, $totalCommittable - $processedTotal) : 0;

        return [
            'done' => ! $updatedBatch->isStaged(),
            'chunk_size' => $chunkSize,
            'processed_in_chunk' => $processedInChunk,
            'total_committable' => $totalCommittable,
            'processed_committable' => $processedTotal,
            'remaining_committable' => $remaining,
            'created_count' => (int) $updatedBatch->created_count,
            'updated_count' => (int) $updatedBatch->updated_count,
            'skipped_count' => (int) $updatedBatch->skipped_count,
            'excluded_count' => (int) $updatedBatch->excluded_count,
            'progress_percent' => $totalCommittable > 0
                ? (int) min(100, round(($processedTotal / $totalCommittable) * 100))
                : 100,
        ];
    }

    private function revalidateAndEnsureCommittable(ImportBatch $batch): void
    {
        $this->revalidateBatch($batch);

        $blockedRowNumbers = $batch->rows()
            ->reorder()
            ->whereIn('resolution', [ImportBatchRow::RESOLUTION_CREATE, ImportBatchRow::RESOLUTION_UPDATE])
            ->where(function ($query): void {
                $query->where('validation_status', ImportBatchRow::VALIDATION_ERROR)
                    ->orWhere(function ($q): void {
                        $q->where('resolution', ImportBatchRow::RESOLUTION_UPDATE)
                            ->where('can_update', false);
                    })
                    ->orWhere(function ($q): void {
                        $q->where('resolution', ImportBatchRow::RESOLUTION_CREATE)
                            ->where('validation_status', ImportBatchRow::VALIDATION_COLLISION)
                            ->where('can_create_on_collision', false);
                    });
            })
            ->orderBy('row_number')
            ->pluck('row_number')
            ->all();

        if ($blockedRowNumbers !== []) {
            $rowList = implode(', ', $blockedRowNumbers);
            throw ValidationException::withMessages([
                'commit' => "Live validation found unresolved issues or new collisions on row(s): {$rowList}. Please review the updated preview table before confirming.",
            ]);
        }
    }

    /**
     * @return array{skipped: int, excluded: int}
     */
    private function bulkFinalizeIgnoredRows(ImportBatch $lockedBatch): array
    {
        $skipped = $lockedBatch->rows()
            ->reorder()
            ->where('execution_status', ImportBatchRow::EXEC_PENDING)
            ->where('resolution', ImportBatchRow::RESOLUTION_SKIP)
            ->update([
                'execution_status' => ImportBatchRow::EXEC_SKIPPED,
                'execution_message' => 'Skipped due to collision or user choice.',
            ]);

        $excluded = $lockedBatch->rows()
            ->reorder()
            ->where('execution_status', ImportBatchRow::EXEC_PENDING)
            ->where(function ($query): void {
                $query->where('resolution', ImportBatchRow::RESOLUTION_EXCLUDE)
                    ->orWhere('validation_status', ImportBatchRow::VALIDATION_ERROR);
            })
            ->update([
                'execution_status' => ImportBatchRow::EXEC_EXCLUDED,
                'execution_message' => 'Excluded due to validation error or user choice.',
            ]);

        return [
            'skipped' => $skipped,
            'excluded' => $excluded,
        ];
    }

    private function resetDefaultResolutionsBulk(ImportBatch $batch): void
    {
        $batch->rows()
            ->reorder()
            ->where('validation_status', ImportBatchRow::VALIDATION_VALID)
            ->update(['resolution' => ImportBatchRow::RESOLUTION_CREATE]);

        $batch->rows()
            ->reorder()
            ->where('validation_status', ImportBatchRow::VALIDATION_COLLISION)
            ->update(['resolution' => ImportBatchRow::RESOLUTION_SKIP]);

        $batch->rows()
            ->reorder()
            ->where('validation_status', ImportBatchRow::VALIDATION_ERROR)
            ->update(['resolution' => ImportBatchRow::RESOLUTION_EXCLUDE]);
    }

    private function logCommitActivity(ImportBatch $completedBatch, AbstractImportHandler $handler): void
    {
        ActivityLogger::log(
            action: 'data_import.committed',
            description: "Completed {$handler->label()} import ({$completedBatch->original_filename}): {$completedBatch->created_count} created, {$completedBatch->updated_count} updated, {$completedBatch->skipped_count} skipped, {$completedBatch->excluded_count} excluded.",
            subject: $completedBatch,
            properties: [
                'batch_uuid' => $completedBatch->uuid,
                'type' => $completedBatch->type,
                'created_count' => $completedBatch->created_count,
                'updated_count' => $completedBatch->updated_count,
                'skipped_count' => $completedBatch->skipped_count,
                'excluded_count' => $completedBatch->excluded_count,
            ]
        );
    }

    /**
     * Read and normalize headers + data rows from an uploaded .xlsx, .xls, or .csv file.
     *
     * @return list<array{row_number: int, data: array<string, mixed>}>
     */
    protected function parseSpreadsheet(UploadedFile $file, AbstractImportHandler $handler): array
    {
        $path = $file->getRealPath();
        if (! $path || ! is_file($path)) {
            throw ValidationException::withMessages([
                'file' => 'Unable to read uploaded file.',
            ]);
        }

        try {
            $reader = IOFactory::createReaderForFile($path);
            if ($reader instanceof BaseReader) {
                $reader->setReadDataOnly(true);
            }
            $spreadsheet = $reader->load($path);
            $sheet = $spreadsheet->getSheet(0);
            $rawRows = $sheet->toArray(null, false, false, false);
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
        } catch (\Throwable $e) {
            throw ValidationException::withMessages([
                'file' => 'Could not parse spreadsheet file. Please ensure it is a valid .xlsx, .xls, or .csv file.',
            ]);
        }

        if ($rawRows === [] || count($rawRows) < 2) {
            throw ValidationException::withMessages([
                'file' => 'The uploaded file has no data rows. Please add at least one row below the header row.',
            ]);
        }

        $headerRow = array_shift($rawRows);
        $aliasMap = $handler->headerAliasMap();

        $columnIndexToKey = [];
        $foundKeys = [];

        foreach ($headerRow as $colIndex => $headerValue) {
            if ($headerValue === null || trim((string) $headerValue) === '') {
                continue;
            }
            $normalizedHeader = $handler->normalizeHeaderKey((string) $headerValue);
            $canonical = $aliasMap[$normalizedHeader] ?? $normalizedHeader;
            $columnIndexToKey[$colIndex] = $canonical;
            $foundKeys[] = $canonical;
        }

        $missingRequiredHeaders = array_values(array_diff($handler->requiredHeaderKeys(), $foundKeys));
        if ($missingRequiredHeaders !== []) {
            throw ValidationException::withMessages([
                'file' => 'Missing required column(s) for '.$handler->label().': '.implode(', ', $missingRequiredHeaders).'. Please download and use the official Excel template.',
            ]);
        }

        $parsed = [];
        foreach ($rawRows as $index => $cells) {
            $rowNumber = $index + 2;

            $isEmptyRow = true;
            foreach ($cells as $cell) {
                if ($cell !== null && trim((string) $cell) !== '') {
                    $isEmptyRow = false;
                    break;
                }
            }
            if ($isEmptyRow) {
                continue;
            }

            $assoc = [];
            foreach ($columnIndexToKey as $colIndex => $key) {
                $assoc[$key] = $cells[$colIndex] ?? null;
            }

            $parsed[] = [
                'row_number' => $rowNumber,
                'data' => $assoc,
            ];

            if (count($parsed) > self::MAX_IMPORT_ROWS) {
                throw ValidationException::withMessages([
                    'file' => 'File exceeds the maximum limit of '.number_format(self::MAX_IMPORT_ROWS).' rows per batch. Please split into smaller files.',
                ]);
            }
        }

        if ($parsed === []) {
            throw ValidationException::withMessages([
                'file' => 'The uploaded file contains only blank rows below the headers.',
            ]);
        }

        return $parsed;
    }
}
