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

class MonthlyFinancialSummaryExport implements FromCollection, WithColumnWidths, WithHeadings, WithStyles, WithTitle
{
    use HasStyledReportSheet;

    /**
     * @param  array<string, mixed>  $report
     */
    public function __construct(protected array $report) {}

    public function title(): string
    {
        return 'Monthly Financial Summary';
    }

    public function headings(): array
    {
        return [
            'Month',
            'Receipts',
            'Cash (₹)',
            'UPI (₹)',
            'Bank / Online (₹)',
            'Cheque / DD (₹)',
            'Total Collected (₹)',
            'Demand Billed (₹)',
            'Demand Pending (₹)',
        ];
    }

    public function collection(): Collection
    {
        /** @var Collection<int, array<string, mixed>> $rows */
        $rows = $this->report['rows'];
        $summary = $this->report['summary'];

        $exportRows = $rows->map(fn (array $row): array => [
            $row['month_label'],
            (int) $row['receipt_count'],
            (float) $row['cash'],
            (float) $row['upi'],
            (float) $row['bank_online'],
            (float) $row['cheque_dd'],
            (float) $row['total_collected'],
            (float) $row['demand_expected'],
            (float) $row['demand_balance'],
        ]);

        $exportRows->push([
            'TOTAL ('.$this->report['periodLabel'].')',
            (int) $summary['receipt_count'],
            (float) $summary['cash'],
            (float) $summary['upi'],
            (float) $summary['bank_online'],
            (float) $summary['cheque_dd'],
            (float) $summary['total_collected'],
            (float) $summary['demand_expected'],
            (float) $summary['demand_balance'],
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
            'A' => 24,
            'B' => 12,
            'C' => 16,
            'D' => 16,
            'E' => 18,
            'F' => 16,
            'G' => 18,
            'H' => 18,
            'I' => 18,
        ];
    }
}
