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

class InventoryReorderExport implements FromCollection, WithColumnWidths, WithHeadings, WithStyles, WithTitle
{
    use HasStyledReportSheet;

    /**
     * @param  array<string, mixed>  $report
     */
    public function __construct(protected array $report) {}

    public function title(): string
    {
        return 'Low Stock & Reorder';
    }

    public function headings(): array
    {
        return [
            'SKU',
            'Item Name',
            'Category',
            'Unit',
            'On Hand Qty',
            'Reorder Level',
            'Suggested Order Qty',
            'Std Unit Cost',
            'Est. Reorder Cost',
            'Preferred Vendor',
            'Vendor Phone',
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
            $row['unit'],
            (float) $row['on_hand'],
            (float) $row['reorder_level'],
            (float) $row['deficit'],
            (float) $row['standard_cost'],
            (float) $row['estimated_cost'],
            $row['vendor_name'],
            $row['vendor_phone'],
            $row['status_label'],
        ]);

        $exportRows->push([
            'TOTAL',
            $summary['alert_items'].' Items',
            '',
            '',
            '',
            '',
            '',
            '',
            (float) $summary['estimated_reorder_budget'],
            '',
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
            'A' => 14,
            'B' => 26,
            'C' => 22,
            'D' => 10,
            'E' => 12,
            'F' => 14,
            'G' => 18,
            'H' => 14,
            'I' => 16,
            'J' => 22,
            'K' => 16,
            'L' => 16,
        ];
    }
}
