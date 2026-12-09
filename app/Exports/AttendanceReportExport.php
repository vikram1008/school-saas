<?php

namespace App\Exports;

use App\Models\StudentAttendance;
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

class AttendanceReportExport implements FromQuery, WithColumnWidths, WithHeadings, WithMapping, WithStyles, WithTitle
{
    /**
     * @param  list<int>|null  $allowedFullClassIds
     * @param  list<int>|null  $allowedSectionIds
     */
    public function __construct(
        protected ?string $date = null,
        protected ?string $classId = null,
        protected ?string $sectionId = null,
        protected ?array $allowedFullClassIds = null,
        protected ?array $allowedSectionIds = null,
    ) {}

    public function title(): string
    {
        return 'Attendance Register';
    }

    public function query()
    {
        $query = StudentAttendance::with(['studentProfile.class', 'studentProfile.section'])
            ->orderBy('date', 'desc');

        if ($this->date) {
            $query->whereDate('date', $this->date);
        }

        if ($this->classId) {
            $query->where('class_id', $this->classId);
        }

        if ($this->sectionId) {
            $query->where('section_id', $this->sectionId);
        }

        if ($this->allowedFullClassIds !== null || $this->allowedSectionIds !== null) {
            $fullClasses = $this->allowedFullClassIds ?? [];
            $sections = $this->allowedSectionIds ?? [];

            if ($fullClasses === [] && $sections === []) {
                $query->whereRaw('0 = 1');
            } else {
                $query->where(function (Builder $sub) use ($fullClasses, $sections): void {
                    if ($fullClasses !== []) {
                        $sub->whereIn('class_id', $fullClasses);
                    }
                    if ($sections !== []) {
                        $method = $fullClasses !== [] ? 'orWhereIn' : 'whereIn';
                        $sub->{$method}('section_id', $sections);
                    }
                });
            }
        }

        return $query;
    }

    public function headings(): array
    {
        return [
            'Date',
            'Admission No.',
            'Student Name',
            'Class',
            'Section',
            'Status',
            'Attendance Type',
            'Remarks',
        ];
    }

    /** @param StudentAttendance $row */
    public function map($row): array
    {
        return [
            $row->date?->format('d/m/Y') ?? (string) $row->date,
            $row->studentProfile?->admission_number,
            $row->studentProfile?->full_name,
            $row->studentProfile?->class?->name,
            $row->studentProfile?->section?->name,
            strtoupper($row->status ?? 'PRESENT'),
            ucwords(str_replace('_', ' ', $row->attendance_type ?? 'class_wise')),
            $row->remarks ?? '—',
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
            'A' => 14, // Date
            'B' => 18, // Admission No
            'C' => 24, // Name
            'D' => 14, // Class
            'E' => 12, // Section
            'F' => 14, // Status
            'G' => 18, // Type
            'H' => 25, // Remarks
        ];
    }
}
