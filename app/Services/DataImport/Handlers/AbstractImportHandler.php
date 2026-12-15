<?php

namespace App\Services\DataImport\Handlers;

use App\Models\ImportBatchRow;
use App\Models\TenantUser;
use Carbon\Carbon;
use DateTime;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

abstract class AbstractImportHandler
{
    abstract public function type(): string;

    abstract public function label(): string;

    abstract public function description(): string;

    abstract public function icon(): string;

    abstract public function color(): string;

    abstract public function userCanAccess(TenantUser $user): bool;

    public function isModuleEnabled(): bool
    {
        return true;
    }

    /**
     * Column metadata for template headers, alias mapping, validation, Fix modal, and error export.
     *
     * @return array<string, array{
     *     label: string,
     *     required?: bool,
     *     aliases?: list<string>,
     *     input_type?: string,
     *     options?: array<string, string>,
     *     placeholder?: string,
     *     group?: string
     * }>
     */
    abstract public function columnSchema(): array;

    /**
     * Primary columns used to verify that the uploaded file matches this import template.
     *
     * @return list<string>
     */
    abstract public function requiredHeaderKeys(): array;

    /**
     * Preload database records into memory for O(1) validation and collision checks.
     *
     * @return array<string, mixed>
     */
    abstract public function buildLookupContext(array $options = []): array;

    /**
     * Evaluate all rows in a batch (validates fields + detects DB and intra-file collisions).
     *
     * @param  array<int, array{row_number: int, data: array<string, mixed>, current_resolution?: string}>  $rows
     * @param  array<string, mixed>  $options
     * @return array<int, array{
     *     row_number: int,
     *     raw_data: array<string, mixed>,
     *     normalized_data: array<string, mixed>,
     *     validation_status: string,
     *     errors: list<string>,
     *     collisions: list<array<string, mixed>>,
     *     matched_model_type: ?string,
     *     matched_model_id: ?int,
     *     can_update: bool,
     *     can_create_on_collision: bool,
     *     resolution: string
     * }>
     */
    abstract public function evaluateBatch(array $rows, array $options = []): array;

    /**
     * Execute a single row inside a database transaction.
     *
     * @return array{
     *     execution_status: string,
     *     execution_message: string,
     *     created_record_id: ?int,
     *     created_credentials: ?array<string, string>
     * }
     */
    abstract public function commitRow(ImportBatchRow $row, array $options = []): array;

    /**
     * Structured summary fields for preview & summary tables.
     *
     * @return array{primary: string, secondary: string, badges: list<array{label: string, color: string}>}
     */
    abstract public function rowPreviewSummary(ImportBatchRow $row): array;

    /**
     * Dynamic reference data for the template's Instructions sheet & Fix modal dropdown hints.
     *
     * @return array<string, mixed>
     */
    public function referenceData(): array
    {
        return [];
    }

    /**
     * Prepare optional per-commit lookup caches before processing multiple rows.
     */
    public function beginCommitSession(): void {}

    /**
     * Clear any per-commit lookup caches after finishing a commit transaction or chunk.
     */
    public function endCommitSession(): void {}

    /**
     * Build alias => canonical_key lookup table from columnSchema().
     *
     * @return array<string, string>
     */
    public function headerAliasMap(): array
    {
        $map = [];

        foreach ($this->columnSchema() as $canonical => $meta) {
            $map[$this->normalizeHeaderKey($canonical)] = $canonical;
            $map[$this->normalizeHeaderKey($meta['label'])] = $canonical;

            foreach ($meta['aliases'] ?? [] as $alias) {
                $map[$this->normalizeHeaderKey($alias)] = $canonical;
            }
        }

        return $map;
    }

    public function normalizeHeaderKey(string $header): string
    {
        $cleaned = preg_replace('/^\xEF\xBB\xBF/', '', $header) ?? $header;
        $cleaned = str_replace(['*', '(required)', '(optional)'], '', strtolower(trim($cleaned)));
        $cleaned = preg_replace('/[^a-z0-9]+/', '_', $cleaned) ?? $cleaned;

        return trim($cleaned, '_');
    }

    /**
     * Convert raw spreadsheet scalar into a clean trimmed string or null.
     */
    protected function cleanScalar(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_float($value) && floor($value) === $value) {
            $formatted = number_format($value, 0, '', '');

            return $formatted !== '' ? $formatted : null;
        }

        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * Normalize a row dictionary using canonical schema keys.
     *
     * @param  array<string, mixed>  $raw
     * @return array<string, ?string>
     */
    public function normalizeRowKeys(array $raw): array
    {
        $aliasMap = $this->headerAliasMap();
        $normalized = [];

        foreach ($this->columnSchema() as $key => $meta) {
            $normalized[$key] = null;
        }

        foreach ($raw as $key => $value) {
            $canonical = $aliasMap[$this->normalizeHeaderKey((string) $key)] ?? null;
            if ($canonical !== null) {
                $clean = $this->cleanScalar($value);
                if ($normalized[$canonical] === null || $clean !== null) {
                    $normalized[$canonical] = $clean;
                }
            }
        }

        return $normalized;
    }

    /**
     * Strictly parse Excel serial numbers or common string date formats into Y-m-d.
     *
     * @return array{valid: bool, value: ?string}
     */
    protected function parseDateStrict(mixed $raw): array
    {
        if ($raw === null || trim((string) $raw) === '') {
            return ['valid' => true, 'value' => null];
        }

        if (is_numeric($raw)) {
            $numeric = (float) $raw;
            if ($numeric > 0 && $numeric < 2958466) {
                try {
                    $dt = ExcelDate::excelToDateTimeObject($numeric);
                    $year = (int) $dt->format('Y');
                    if ($year >= 1900 && $year <= 2100) {
                        return ['valid' => true, 'value' => $dt->format('Y-m-d')];
                    }
                } catch (\Throwable) {
                    return ['valid' => false, 'value' => null];
                }
            }

            return ['valid' => false, 'value' => null];
        }

        $value = trim((string) $raw);

        foreach (['!Y-m-d', '!d/m/Y', '!d-m-Y', '!d.m.Y', '!m/d/Y', '!d M Y', '!d-M-Y'] as $format) {
            $dt = DateTime::createFromFormat($format, $value);
            $errors = DateTime::getLastErrors();
            $hasErrors = is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0);

            if ($dt !== false && ! $hasErrors) {
                $year = (int) $dt->format('Y');
                if ($year >= 1900 && $year <= 2100) {
                    return ['valid' => true, 'value' => $dt->format('Y-m-d')];
                }
            }
        }

        return ['valid' => false, 'value' => null];
    }

    /**
     * Normalize phone number for storage and digits-based collision matching.
     *
     * @return array{valid: bool, display: ?string, digits_key: ?string}
     */
    protected function normalizePhone(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return ['valid' => true, 'display' => null, 'digits_key' => null];
        }

        $trimmed = trim($raw);
        if (! preg_match('/^[+]?[0-9\s\-().]{7,20}$/', $trimmed)) {
            return ['valid' => false, 'display' => $trimmed, 'digits_key' => null];
        }

        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';
        if (strlen($digits) < 7 || strlen($digits) > 15) {
            return ['valid' => false, 'display' => $trimmed, 'digits_key' => null];
        }

        $digitsKey = strlen($digits) > 10 ? substr($digits, -10) : $digits;

        return ['valid' => true, 'display' => $trimmed, 'digits_key' => $digitsKey];
    }

    protected function normalizeLookupKey(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = preg_replace('/\s+/', ' ', mb_strtolower(trim($value))) ?? mb_strtolower(trim($value));

        return $clean !== '' ? $clean : null;
    }

    protected function normalizeEnumToken(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $token = Str::of($value)
            ->trim()
            ->lower()
            ->replace([' ', '-'], '_')
            ->value();

        return $token !== '' ? $token : null;
    }

    /**
     * Keep user's previously selected resolution if it remains allowed after re-validation.
     *
     * @param  list<string>  $allowed
     */
    protected function preserveOrDefaultResolution(?string $current, array $allowed, string $default): string
    {
        if ($current !== null && in_array($current, $allowed, true)) {
            return $current;
        }

        return $default;
    }

    /**
     * @return array<string, mixed>
     */
    protected function finalizeEvaluatedRow(
        int $rowNumber,
        array $rawData,
        array $normalizedData,
        array $errors,
        array $collisions,
        ?string $matchedModelType,
        ?int $matchedModelId,
        bool $canUpdate,
        bool $canCreateOnCollision,
        ?string $currentResolution = null
    ): array {
        if ($errors !== []) {
            $status = ImportBatchRow::VALIDATION_ERROR;
            $defaultResolution = ImportBatchRow::RESOLUTION_EXCLUDE;
            $allowed = [ImportBatchRow::RESOLUTION_EXCLUDE];
            $canUpdate = false;
            $canCreateOnCollision = false;
        } elseif ($collisions !== []) {
            $status = ImportBatchRow::VALIDATION_COLLISION;
            $defaultResolution = ImportBatchRow::RESOLUTION_SKIP;
            $allowed = [ImportBatchRow::RESOLUTION_SKIP];
            if ($canUpdate) {
                $allowed[] = ImportBatchRow::RESOLUTION_UPDATE;
            }
            if ($canCreateOnCollision) {
                $allowed[] = ImportBatchRow::RESOLUTION_CREATE;
            }
            $allowed[] = ImportBatchRow::RESOLUTION_EXCLUDE;
        } else {
            $status = ImportBatchRow::VALIDATION_VALID;
            $defaultResolution = ImportBatchRow::RESOLUTION_CREATE;
            $allowed = [ImportBatchRow::RESOLUTION_CREATE, ImportBatchRow::RESOLUTION_EXCLUDE];
        }

        return [
            'row_number' => $rowNumber,
            'raw_data' => $rawData,
            'normalized_data' => $normalizedData,
            'validation_status' => $status,
            'errors' => array_values(array_unique($errors)),
            'collisions' => $collisions,
            'matched_model_type' => $matchedModelType,
            'matched_model_id' => $matchedModelId,
            'can_update' => $canUpdate,
            'can_create_on_collision' => $canCreateOnCollision,
            'resolution' => $this->preserveOrDefaultResolution($currentResolution, $allowed, $defaultResolution),
        ];
    }

    protected function makeCollision(
        string $field,
        string $label,
        string $value,
        string $source,
        string $matchType,
        ?int $recordId,
        string $summary
    ): array {
        return [
            'field' => $field,
            'label' => $label,
            'value' => $value,
            'source' => $source, // 'database' | 'file'
            'match_type' => $matchType, // 'unique' | 'contact' | 'archived' | 'duplicate_in_file'
            'record_id' => $recordId,
            'summary' => $summary,
        ];
    }

    protected function isValidDateBeforeToday(string $ymd): bool
    {
        try {
            return Carbon::createFromFormat('Y-m-d', $ymd)?->startOfDay()->lt(now()->startOfDay()) ?? false;
        } catch (\Throwable) {
            return false;
        }
    }
}
