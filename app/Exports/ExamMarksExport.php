<?php

namespace App\Exports;

use App\Models\StudentMark;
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

class ExamMarksExport implements FromQuery, WithColumnWidths, WithHeadings, WithMapping, WithStyles, WithTitle
{
    /**
     * @param  list<int>|null  $allowedFullClassIds
     * @param  list<int>|null  $allowedSectionIds
     * @param  array<int, list<int>|null>|null  $allowedSubjectSections
     */
    public function __construct(
        protected int $examId,
        protected ?string $classId = null,
        protected ?string $subjectId = null,
        protected ?array $allowedFullClassIds = null,
        protected ?array $allowedSectionIds = null,
        protected ?array $allowedSubjectSections = null,
    ) {}

    public function title(): string
    {
        return 'Marks Register';
    }

    public function query()
    {
        $query = StudentMark::with(['student.class', 'student.section', 'examSubject', 'exam'])
            ->where('exam_id', $this->examId);

        if ($this->classId) {
            $classId = $this->classId;
            $query->whereHas('student', fn ($q) => $q->where('class_id', $classId));
        }

        if ($this->subjectId) {
            $query->where('exam_subject_id', $this->subjectId);
        }

        if ($this->allowedSubjectSections !== null) {
            if ($this->allowedSubjectSections === []) {
                $query->whereRaw('0 = 1');
            } else {
                $allowedSubjectSections = $this->allowedSubjectSections;
                $query->where(function (Builder $sub) use ($allowedSubjectSections): void {
                    foreach ($allowedSubjectSections as $examSubjectId => $sectionIds) {
                        $sub->orWhere(function (Builder $item) use ($examSubjectId, $sectionIds): void {
                            $item->where('exam_subject_id', $examSubjectId);
                            if ($sectionIds !== null) {
                                if ($sectionIds === []) {
                                    $item->whereRaw('0 = 1');
                                } else {
                                    $item->whereHas('student', fn (Builder $sq) => $sq->whereIn('section_id', $sectionIds));
                                }
                            }
                        });
                    }
                });
            }
        } elseif ($this->allowedFullClassIds !== null || $this->allowedSectionIds !== null) {
            $fullClasses = $this->allowedFullClassIds ?? [];
            $sections = $this->allowedSectionIds ?? [];

            if ($fullClasses === [] && $sections === []) {
                $query->whereRaw('0 = 1');
            } else {
                $query->whereHas('student', function (Builder $sub) use ($fullClasses, $sections): void {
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
            'Exam',
            'Admission No.',
            'Student Name',
            'Class',
            'Section',
            'Subject',
            'Max Marks',
            'Pass Marks',
            'Marks Obtained',
            'Status (Absent/Present)',
            'Grade',
            'Remarks',
        ];
    }

    /** @param StudentMark $row */
    public function map($row): array
    {
        return [
            $row->exam?->name,
            $row->student?->admission_number,
            $row->student?->full_name,
            $row->student?->class?->name,
            $row->student?->section?->name,
            $row->examSubject?->subject_name,
            $row->examSubject?->max_marks,
            $row->examSubject?->pass_marks,
            $row->is_absent ? 'ABSENT' : $row->marks_obtained,
            $row->is_absent ? 'Absent' : 'Present',
            $row->grade ?? '—',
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
            'A' => 20, // Exam
            'B' => 16, // Admission No
            'C' => 24, // Student Name
            'D' => 14, // Class
            'E' => 12, // Section
            'F' => 20, // Subject
            'G' => 12, // Max
            'H' => 12, // Pass
            'I' => 16, // Obtained
            'J' => 16, // Status
            'K' => 10, // Grade
            'L' => 25, // Remarks
        ];
    }
}
