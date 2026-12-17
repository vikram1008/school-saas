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

class InventoryProcurementExport implements FromCollection, WithColumnWidths, WithHeadings, WithStyles, WithTitle
{
    use HasStyledReportSheet;

    /**
     * @param  array<string, mixed>  $report
     */
    public function __construct(protected array $report) {}

    public function title(): string
    {
        return 'Procurement & GRNs';
    }

    public function headings(): array
    {
        return [
            'GRN No.',
            'Received Date',
            'Receipt Type',
            'PO No.',
            'Vendor',
            'Store',
            'Invoice No.',
            'Line Items',
            'Subtotal',
            'Tax Amount',
            'Total Amount',
        ];
    }

    public function collection(): Collection
    {
        /** @var Collection<int, array<string, mixed>> $rows */
        $rows = $this->report['rows'];
        $summary = $this->report['summary'];

        $exportRows = $rows->map(fn (array $row): array => [
            $row['grn_number'],
            $row['received_date_formatted'],
            $row['receipt_type_label'],
            $row['po_number'],
            $row['vendor_name'],
            $row['store_name'],
            $row['invoice_number'],
            (int) $row['items_count'],
            (float) $row['subtotal'],
            (float) $row['tax_amount'],
            (float) $row['total_amount'],
        ]);

        $exportRows->push([
            'TOTAL',
            '',
            '',
            '',
            '',
            '',
            '',
            $summary['total_grns'].' GRNs',
            '',
            (float) $summary['total_tax'],
            (float) $summary['total_spend'],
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
            'C' => 18,
            'D' => 16,
            'E' => 24,
            'F' => 20,
            'G' => 16,
            'H' => 12,
            'I' => 14,
            'J' => 14,
            'K' => 16,
        ];
    }
}
