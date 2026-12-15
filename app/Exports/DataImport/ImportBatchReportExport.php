<?php

namespace App\Exports\DataImport;

use App\Exports\Concerns\HasStyledReportSheet;
use App\Models\ImportBatch;
use App\Models\ImportBatchRow;
use App\Services\DataImport\Handlers\AbstractImportHandler;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ImportBatchReportExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles, WithTitle
{
    use HasStyledReportSheet;

    public function __construct(
        protected ImportBatch $batch,
        protected AbstractImportHandler $handler,
        protected string $scope = 'issues', // 'issues' | 'all'
    ) {}

    public function title(): string
    {
        return $this->scope === 'all' ? 'Import Summary Report' : 'Import Issues Report';
    }

    public function collection(): Collection
    {
        $query = $this->batch->rows()->orderBy('row_number');

        if ($this->scope !== 'all') {
            $query->where(function ($q): void {
                $q->whereIn('execution_status', [
                    ImportBatchRow::EXEC_FAILED,
                    ImportBatchRow::EXEC_EXCLUDED,
                    ImportBatchRow::EXEC_SKIPPED,
                ])->orWhereIn('validation_status', [
                    ImportBatchRow::VALIDATION_ERROR,
                    ImportBatchRow::VALIDATION_COLLISION,
                ]);
            });
        }

        return $query->get();
    }

    public function headings(): array
    {
        $schemaHeadings = array_keys($this->handler->columnSchema());

        $base = [
            'excel_row',
            'validation_status',
            'resolution',
            'execution_status',
            'issue_or_result_details',
        ];

        if ($this->scope === 'all') {
            $base[] = 'generated_login_id';
            $base[] = 'initial_password';
        }

        return array_merge($base, $schemaHeadings);
    }

    /**
     * @param  ImportBatchRow  $row
     */
    public function map($row): array
    {
        $details = [];
        if (! empty($row->errors)) {
            $details[] = 'Errors: '.implode('; ', $row->errors);
        }
        if (! empty($row->collisions)) {
            $collisionMsgs = array_map(
                static fn (array $c): string => (string) ($c['summary'] ?? ''),
                $row->collisions
            );
            $details[] = 'Collisions: '.implode('; ', array_filter($collisionMsgs));
        }
        if (! empty($row->execution_message)) {
            $details[] = $row->execution_message;
        }

        $data = $row->normalized_data ?? $row->raw_data ?? [];
        $mapped = [
            $row->row_number,
            $row->validation_status,
            $row->resolution,
            $row->execution_status,
            $this->sanitizeFormulaText(implode(' | ', $details)),
        ];

        if ($this->scope === 'all') {
            $creds = is_array($row->created_credentials) ? $row->created_credentials : [];
            $mapped[] = $this->sanitizeFormulaText($creds['identifier'] ?? '');
            $mapped[] = $this->sanitizeFormulaText($creds['default_password'] ?? '');
        }

        foreach (array_keys($this->handler->columnSchema()) as $key) {
            $mapped[] = $this->sanitizeFormulaText($data[$key] ?? '');
        }

        return $mapped;
    }

    public function styles(Worksheet $sheet): array
    {
        return $this->headerRowStyle(1);
    }

    private function sanitizeFormulaText(mixed $value): string
    {
        $text = (string) $value;
        if ($text !== '' && ! is_numeric($text) && preg_match('/^[=+\-@\t\r]/', $text)) {
            return "'".$text;
        }

        return $text;
    }
}
