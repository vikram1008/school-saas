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

class InventoryLedgerExport implements FromCollection, WithColumnWidths, WithHeadings, WithStyles, WithTitle
{
    use HasStyledReportSheet;

    /**
     * @param  array<string, mixed>  $report
     */
    public function __construct(protected array $report) {}

    public function title(): string
    {
        return 'Stock Ledger';
    }

    public function headings(): array
    {
        return [
            'Movement No.',
            'Date',
            'SKU',
            'Item Name',
            'Store',
            'Type',
            'Direction',
            'Quantity',
            'Unit',
            'Unit Cost',
            'Total Cost',
            'Balance After',
            'Reference',
            'Recorded By',
            'Notes',
        ];
    }

    public function collection(): Collection
    {
        /** @var Collection<int, array<string, mixed>> $rows */
        $rows = $this->report['rows'];

        return $rows->map(fn (array $row): array => [
            $row['movement_number'],
            $row['movement_date_formatted'],
            $row['sku'],
            $row['item_name'],
            $row['store_name'],
            $row['movement_type_label'],
            strtoupper((string) $row['direction']),
            (float) $row['quantity'],
            $row['unit'],
            (float) $row['unit_cost'],
            (float) $row['total_cost'],
            (float) $row['balance_after'],
            $row['reference_code'],
            $row['created_by_name'],
            $row['notes'],
        ]);
    }

    public function styles(Worksheet $sheet): array
    {
        return $this->headerRowStyle(1);
    }

    public function columnWidths(): array
    {
        return [
            'A' => 18,
            'B' => 14,
            'C' => 14,
            'D' => 26,
            'E' => 20,
            'F' => 18,
            'G' => 10,
            'H' => 12,
            'I' => 10,
            'J' => 12,
            'K' => 14,
            'L' => 14,
            'M' => 18,
            'N' => 18,
            'O' => 28,
        ];
    }
}
