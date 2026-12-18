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

class InventoryValuationExport implements FromCollection, WithColumnWidths, WithHeadings, WithStyles, WithTitle
{
    use HasStyledReportSheet;

    /**
     * @param  array<string, mixed>  $report
     */
    public function __construct(protected array $report) {}

    public function title(): string
    {
        return 'Stock Valuation';
    }

    public function headings(): array
    {
        return [
            'SKU',
            'Item Name',
            'Category',
            'Store',
            'Type',
            'Unit',
            'On Hand Qty',
            'Issued Out Qty',
            'Avg Unit Cost',
            'Total Valuation',
            'Status',
        ];
    }

    public function collection(): Collection
    {
        /** @var Collection<int, array<string, mixed>> $rows */
        $rows = $this->report['rows'];
        $summary = $this->report['summary'];

        $exportRows = $rows->map(fn (array $row): array => [
            $row['sku'],
            $row['item_name'],
            $row['category_name'],
            $row['store_name'],
            $row['item_type_label'],
            $row['unit'],
            (float) $row['quantity_on_hand'],
            (float) $row['issued_out_quantity'],
            (float) $row['avg_unit_cost'],
            (float) $row['total_value'],
            $row['status_label'],
        ]);

        $exportRows->push([
            'TOTAL',
            '',
            '',
            '',
            '',
            '',
            (float) $summary['total_qty'],
            (float) $summary['total_issued_out'],
            '',
            (float) $summary['total_value'],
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
            'A' => 14,
            'B' => 28,
            'C' => 22,
            'D' => 22,
            'E' => 14,
            'F' => 10,
            'G' => 14,
            'H' => 14,
            'I' => 14,
            'J' => 16,
            'K' => 16,
        ];
    }
}
