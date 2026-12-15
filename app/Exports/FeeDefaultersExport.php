<?php

namespace App\Exports;

use App\Exports\Concerns\HasStyledReportSheet;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class FeeDefaultersExport implements FromCollection, WithColumnWidths, WithHeadings, WithStyles, WithTitle
{
    use HasStyledReportSheet;

    /**
     * @param  array<string, mixed>  $report
     */
    public function __construct(protected array $report) {}

    public function title(): string
    {
        return 'Pending Dues & Defaulters';
    }

    public function headings(): array
    {
        return [
            'Admission No.',
            'Student Name',
            'Class',
            'Section',
            'Pending Demands',
            'Earliest Due Date',
            'Pending Fee Heads',
            'Expected (₹)',
            'Paid (₹)',
            'Balance Due (₹)',
            'Overdue Balance (₹)',
        ];
    }

    public function collection(): Collection
    {
        /** @var Collection<int, array<string, mixed>> $rows */
        $rows = $this->report['rows'];
        $summary = $this->report['summary'];

        $exportRows = $rows->map(fn (array $row): array => [
            $row['admission_number'],
            $row['student_name'],
            $row['class_name'],
            $row['section_name'],
            (int) $row['pending_demands_count'],
            $row['earliest_due_date']?->format('d/m/Y') ?? '—',
            $row['pending_heads'] ?: '—',
            (float) $row['expected_amount'],
            (float) $row['paid_amount'],
            (float) $row['balance_amount'],
            (float) $row['overdue_balance'],
        ]);

        $exportRows->push([
            'TOTAL',
            $summary['defaulter_count'].' Student(s)',
            '',
            '',
            '',
            '',
            '',
            (float) $summary['total_expected'],
            (float) $summary['total_paid'],
            (float) $summary['total_balance'],
            (float) $summary['total_overdue_balance'],
        ]);

        return $exportRows;
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = $this->report['rows']->count() + 2;

        return $this->headerRowStyle(1) + [
            $lastRow => ['font' => ['bold' => true]],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 18,
            'B' => 24,
            'C' => 14,
            'D' => 12,
            'E' => 16,
            'F' => 16,
            'G' => 30,
            'H' => 16,
            'I' => 16,
            'J' => 16,
            'K' => 18,
        ];
    }
}
