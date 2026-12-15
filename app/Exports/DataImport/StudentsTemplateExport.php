<?php

namespace App\Exports\DataImport;

use App\Services\DataImport\Handlers\StudentImportHandler;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class StudentsTemplateExport implements WithMultipleSheets
{
    public function __construct(protected StudentImportHandler $handler) {}

    public function sheets(): array
    {
        $ref = $this->handler->referenceData();
        $activeYear = $ref['active_year'] ?? (now()->year.'-'.(now()->year + 1));
        $firstClass = $ref['classes'][0]['name'] ?? 'Class 1';
        $firstSection = $ref['classes'][0]['sections'][0] ?? 'A';
        $secondClass = $ref['classes'][1]['name'] ?? $firstClass;
        $secondSection = $ref['classes'][1]['sections'][0] ?? $firstSection;

        $headings = array_keys($this->handler->columnSchema());

        $sampleRows = [
            [
                'ADM-2026-001', 'SR-1001', 'Rahul', 'Sharma', 'राहुल', 'शर्मा',
                'male', '15/08/2014', '01/04/2026', $activeYear, $firstClass, $firstSection,
                'active', 'general', 'B+', '123456789012',
                '9876543210', '9876543210', 'rahul.family@example.com',
                'Suresh Sharma', 'सुरेश शर्मा', '9812345678', 'Business',
                'Priya Sharma', 'प्रिया शर्मा', '9898765432',
                '', '', '',
                '12 Civil Lines', 'Jaipur', 'Rajasthan', '302001',
            ],
            [
                'ADM-2026-002', 'SR-1002', 'Ananya', 'Verma', 'अनन्या', 'वर्मा',
                'female', '20/03/2013', '01/04/2026', $activeYear, $secondClass, $secondSection,
                'active', 'obc', 'A+', '234567890123',
                '9765432109', '9765432109', 'ananya.family@example.com',
                'Ramesh Verma', 'रमेश वर्मा', '9823456789', 'Service',
                'Sunita Verma', 'सुनीता वर्मा', '9845678901',
                '', '', '',
                '45 Shastri Nagar', 'Jodhpur', 'Rajasthan', '342001',
            ],
        ];

        return [
            new TemplateDataSheet('Students Template', $headings, $sampleRows),
            new TemplateInstructionsSheet($this->handler),
        ];
    }
}
