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

class InventoryAssetsExport implements FromCollection, WithColumnWidths, WithHeadings, WithStyles, WithTitle
{
    use HasStyledReportSheet;

    /**
     * @param  array<string, mixed>  $report
     */
    public function __construct(protected array $report) {}

    public function title(): string
    {
        return 'Fixed Asset Register';
    }

    public function headings(): array
    {
        return [
            'Asset Tag',
            'Item Name',
            'Category',
            'Store',
            'Serial Number',
            'Purchase Date',
            'Purchase Cost',
            'Warranty Expiry',
            'Custodian / Location',
            'Condition',
            'Status',
        ];
    }

    public function collection(): Collection
    {
        /** @var Collection<int, array<string, mixed>> $rows */
        $rows = $this->report['rows'];
        $summary = $this->report['summary'];

        $exportRows = $rows->map(fn (array $row): array => [
            $row['asset_tag'],
            $row['item_name'],
            $row['category_name'],
            $row['store_name'],
            $row['serial_number'],
            $row['purchase_date'],
            (float) $row['purchase_cost'],
            $row['warranty_expiry'],
            $row['custodian'],
            $row['condition_label'],
            $row['status_label'],
        ]);

        $exportRows->push([
            'TOTAL',
            $summary['total_assets'].' Assets',
            '',
            '',
            '',
            '',
            (float) $summary['total_value'],
            '',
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
            'A' => 16,
            'B' => 26,
            'C' => 20,
            'D' => 20,
            'E' => 18,
            'F' => 14,
            'G' => 14,
            'H' => 16,
            'I' => 24,
            'J' => 16,
            'K' => 14,
        ];
    }
}
