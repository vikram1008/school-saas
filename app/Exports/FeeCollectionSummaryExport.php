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

class FeeCollectionSummaryExport implements FromCollection, WithColumnWidths, WithHeadings, WithStyles, WithTitle
{
    use HasStyledReportSheet;

    /**
     * @param  array<string, mixed>  $report
     */
    public function __construct(protected array $report) {}

    public function title(): string
    {
        return 'Fee Collection Summary';
    }

    public function headings(): array
    {
        return [
            'Section / Breakdown',
            'Category (Fee Head / Class)',
            'Frequency / Students',
            'Receipts / Items',
            'Cash / Share %',
            'UPI (₹)',
            'Bank / Online (₹)',
            'Cheque / DD (₹)',
            'Total Collected (₹)',
        ];
    }

    public function collection(): Collection
    {
        /** @var Collection<int, array<string, mixed>> $feeHeadRows */
        $feeHeadRows = $this->report['feeHeadRows'];
        /** @var Collection<int, array<string, mixed>> $classRows */
        $classRows = $this->report['classRows'];
        $summary = $this->report['summary'];

        $exportRows = collect();

        foreach ($feeHeadRows as $row) {
            $exportRows->push([
                'Fee Head Wise',
                $row['name'],
                $row['frequency'],
                $row['receipt_count'].' receipts / '.$row['item_count'].' items',
                $row['share_percent'].'%',
                '',
                '',
                '',
                (float) $row['total'],
            ]);
        }

        $exportRows->push([
            'Fee Head Total',
            'All Fee Heads',
            '',
            $summary['receipt_count'].' receipts',
            '100%',
            '',
            '',
            '',
            (float) $summary['grand_total'],
        ]);

        foreach ($classRows as $row) {
            $exportRows->push([
                'Class Wise',
                $row['class_name'],
                $row['student_count'].' students',
                $row['receipt_count'].' receipts',
                (float) $row['cash'],
                (float) $row['upi'],
                (float) $row['bank_online'],
                (float) $row['cheque_dd'],
                (float) $row['total'],
            ]);
        }

        $exportRows->push([
            'Class Total',
            'All Classes',
            $summary['student_count'].' students',
            $summary['receipt_count'].' receipts',
            (float) $classRows->sum('cash'),
            (float) $classRows->sum('upi'),
            (float) $classRows->sum('bank_online'),
            (float) $classRows->sum('cheque_dd'),
            (float) $summary['grand_total'],
        ]);

        return $exportRows;
    }

    public function styles(Worksheet $sheet): array
    {
        $headTotalRow = $this->report['feeHeadRows']->count() + 2;
        $classTotalRow = $headTotalRow + $this->report['classRows']->count() + 1;

        return $this->headerRowStyle(1) + [
            $headTotalRow => ['font' => ['bold' => true]],
            $classTotalRow => ['font' => ['bold' => true]],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 18,
            'B' => 28,
            'C' => 18,
            'D' => 22,
            'E' => 16,
            'F' => 14,
            'G' => 18,
            'H' => 16,
            'I' => 18,
        ];
    }
}
