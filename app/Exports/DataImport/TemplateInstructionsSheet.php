<?php

namespace App\Exports\DataImport;

use App\Exports\Concerns\HasStyledReportSheet;
use App\Services\DataImport\Handlers\AbstractImportHandler;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TemplateInstructionsSheet implements FromArray, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    use HasStyledReportSheet;

    public function __construct(protected AbstractImportHandler $handler) {}

    public function title(): string
    {
        return 'Instructions & Values';
    }

    public function headings(): array
    {
        return [
            'Column Header',
            'Required?',
            'Allowed Values / Format',
            'School Reference Notes',
        ];
    }

    public function array(): array
    {
        $rows = [];
        $ref = $this->handler->referenceData();

        foreach ($this->handler->columnSchema() as $key => $meta) {
            $allowed = isset($meta['options'])
                ? implode(', ', array_keys($meta['options']))
                : ($meta['placeholder'] ?? 'Text / Standard format');

            $note = match ($key) {
                'academic_year' => ! empty($ref['academic_years'])
                    ? 'Available: '.implode(', ', $ref['academic_years']).($ref['active_year'] ? " (Active: {$ref['active_year']})" : '')
                    : 'Create an Academic Year first if needed.',
                'class' => ! empty($ref['classes'])
                    ? 'Active Year Classes: '.implode(', ', array_column($ref['classes'], 'name'))
                    : 'Match existing Class name.',
                'section' => ! empty($ref['classes'])
                    ? collect($ref['classes'])->filter(fn ($c) => $c['sections'] !== [])->map(fn ($c) => "{$c['name']}: ".implode('/', $c['sections']))->implode(' | ')
                    : 'Match Section belonging to Class.',
                'fee_head' => ! empty($ref['fee_heads'])
                    ? 'Active Fee Heads: '.implode(', ', $ref['fee_heads'])
                    : 'Match existing Fee Head name.',
                'staff_type' => 'teaching, non_teaching, administrative',
                'role' => 'If blank, derived from staff_type & designation.',
                default => $meta['group'] ?? 'General',
            };

            $rows[] = [
                $key,
                ! empty($meta['required']) ? 'REQUIRED' : 'Optional',
                $allowed,
                $note,
            ];
        }

        $rows[] = ['', '', '', ''];
        $rows[] = ['NOTE', 'IMPORTANT', 'Replace or delete sample rows on Sheet 1 before uploading.', 'Accepted files: .xlsx, .xls, .csv (max 2,500 rows).'];

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        return $this->headerRowStyle(1);
    }
}
