<?php

namespace App\Exports\DataImport;

use App\Services\DataImport\Handlers\StaffImportHandler;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class StaffTemplateExport implements WithMultipleSheets
{
    public function __construct(protected StaffImportHandler $handler) {}

    public function sheets(): array
    {
        $headings = array_keys($this->handler->columnSchema());

        $sampleRows = [
            [
                'EMP-101', 'Meera', 'Sharma', 'मीरा', 'शर्मा',
                'teaching', 'teacher', 'TGT', 'टीजीटी शिक्षक', 'Mathematics',
                'female', '12/06/1990', '01/04/2024', 'full_time', 'active',
                '9876501234', '9876501234', 'meera.sharma@school.example', '', '',
                'M.Sc., B.Ed.', '6', '42000', 'O+',
                '123456789012', 'ABCDE1234F', 'Rakesh Sharma', '9811122233',
                'Jaipur', 'Rajasthan', '302001',
            ],
            [
                'EMP-102', 'Rajesh', 'Kumar', 'राजेश', 'कुमार',
                'non_teaching', 'accountant', 'Accountant', 'लेखाकार', 'Accounts',
                'male', '05/11/1988', '15/06/2023', 'full_time', 'active',
                '9823401234', '9823401234', 'rajesh.accounts@school.example', '', '',
                'M.Com.', '8', '35000', 'B+',
                '234567890123', 'FGHIJ5678K', 'Kavita Kumar', '9822233344',
                'Udaipur', 'Rajasthan', '313001',
            ],
        ];

        return [
            new TemplateDataSheet('Staff Template', $headings, $sampleRows),
            new TemplateInstructionsSheet($this->handler),
        ];
    }
}
