<?php

namespace App\Exports\Inventory;

use App\Exports\Concerns\HasStyledReportSheet;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class InventoryConsumptionExport implements FromCollection, WithColumnWidths, WithHeadings, WithStyles, WithTitle
{
    use HasStyledReportSheet;

    /**
     * @param  array<string, mixed>  $report
     */
    public function __construct(protected array $report) {}

    public function title(): string
    {
        return 'Issues & Consumption';
    }

    public function headings(): array
    {
        return [
            'Issue No.',
            'Date',
            'Store',
            'Recipient',
            'Issue Type',
            'Items',
            'Total Qty',
            'Pending Return Qty',
            'Total Value',
            'Expected Return',
            'Status',
        ];
    }

    public function collection(): Collection
    {
        /** @var Collection<int, array<string, mixed>> $rows */
        $rows = $this->report['rows'];
        $summary = $this->report['summary'];

        $exportRows = $rows->map(fn (array $row): array => [
            $row['issue_number'],
            $row['issue_date_formatted'],
            $row['store_name'],
            $row['recipient'],
            $row['issue_type_label'],
            $row['items_summary'],
            (float) $row['total_qty'],
            (float) $row['pending_return_qty'],
            (float) $row['total_value'],
            $row['expected_return_date'],
            $row['status_label'],
        ]);

        $exportRows->push([
            'TOTAL',
            '',
            '',
            '',
            '',
            $summary['total_issues'].' Issues',
            '',
            '',
            (float) $summary['total_value'],
            '',
            '',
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
            'A' => 16,
            'B' => 14,
            'C' => 20,
            'D' => 24,
            'E' => 14,
            'F' => 36,
            'G' => 12,
            'H' => 18,
            'I' => 14,
            'J' => 16,
            'K' => 18,
        ];
    }
}
