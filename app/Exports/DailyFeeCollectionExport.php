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

class DailyFeeCollectionExport implements FromCollection, WithColumnWidths, WithHeadings, WithStyles, WithTitle
{
    use HasStyledReportSheet;

    /**
     * @param  array<string, mixed>  $report
     */
    public function __construct(protected array $report) {}

    public function title(): string
    {
        return 'Daily Fee Collection';
    }

    public function headings(): array
    {
        return [
            'Receipt No.',
            'Date',
            'Admission No.',
            'Student Name',
            'Class',
            'Section',
            'Fee Heads',
            'Payment Mode',
            'Reference',
            'Collected By',
            'Amount (₹)',
        ];
    }

    public function collection(): Collection
    {
        /** @var Collection<int, array<string, mixed>> $rows */
        $rows = $this->report['rows'];
        $summary = $this->report['summary'];

        $exportRows = $rows->map(function (array $row): array {
            $student = $row['student'];

            return [
                $row['receipt_number'],
                $row['collection_date']?->format('d/m/Y') ?? '—',
                $student?->admission_number ?? '—',
                $student?->full_name ?? '—',
                $student?->class?->name ?? '—',
                $student?->section?->name ?? '—',
                $row['head_summary'],
                strtoupper(str_replace('_', ' ', (string) $row['payment_mode'])),
                filled($row['payment_reference']) ? $row['payment_reference'] : '—',
                $row['collected_by'],
                (float) $row['filtered_amount'],
            ];
        });

        $exportRows->push([
            'TOTAL',
            '',
            '',
            '',
            '',
            '',
            $summary['receipt_count'].' Receipt(s)',
            'Cash: '.$summary['cash_total'].' | UPI: '.$summary['upi_total'].' | Bank/Online: '.$summary['bank_total'].' | Cheque/DD: '.$summary['cheque_total'],
            '',
            '',
            (float) $summary['grand_total'],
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
            'A' => 20,
            'B' => 14,
            'C' => 16,
            'D' => 24,
            'E' => 14,
            'F' => 12,
            'G' => 28,
            'H' => 18,
            'I' => 20,
            'J' => 20,
            'K' => 16,
        ];
    }
}
