<?php

namespace App\Exports;

use App\Models\FeeCollection;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class FeeCollectionsExport implements FromQuery, WithColumnWidths, WithHeadings, WithMapping, WithStyles, WithTitle
{
    public function __construct(
        protected ?string $startDate = null,
        protected ?string $endDate = null,
        protected ?string $paymentMode = null,
        protected ?string $classId = null,
    ) {}

    public function title(): string
    {
        return 'Fee Collections';
    }

    public function query(): Builder
    {
        $query = FeeCollection::with(['student.class', 'student.section', 'collectedBy'])
            ->latest('collection_date')
            ->latest('id');

        if ($this->startDate) {
            $query->whereDate('collection_date', '>=', $this->startDate);
        }

        if ($this->endDate) {
            $query->whereDate('collection_date', '<=', $this->endDate);
        }

        if ($this->paymentMode) {
            $query->where('payment_mode', $this->paymentMode);
        }

        if ($this->classId) {
            $classId = $this->classId;
            $query->whereHas('student', fn ($q) => $q->where('class_id', $classId));
        }

        return $query;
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
            'Payment Mode',
            'Transaction / Cheque Ref',
            'Amount Paid (₹)',
            'Collected By',
            'Remarks',
        ];
    }

    /** @param FeeCollection $row */
    public function map($row): array
    {
        return [
            $row->receipt_number,
            $row->collection_date?->format('d/m/Y'),
            $row->student?->admission_number,
            $row->student?->full_name,
            $row->student?->class?->name,
            $row->student?->section?->name,
            strtoupper(str_replace('_', ' ', $row->payment_mode ?? '')),
            filled($row->payment_reference) ? $row->payment_reference : '—',
            (float) $row->total_amount,
            $row->collectedBy?->name ?? 'System',
            filled($row->notes) ? $row->notes : '—',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '7367F0'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'CCCCCC'],
                    ],
                ],
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 20, // Receipt No
            'B' => 14, // Date
            'C' => 18, // Admission No
            'D' => 24, // Student Name
            'E' => 14, // Class
            'F' => 12, // Section
            'G' => 16, // Payment Mode
            'H' => 25, // Ref
            'I' => 18, // Amount
            'J' => 20, // Collector
            'K' => 30, // Remarks
        ];
    }
}
