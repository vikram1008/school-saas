<?php

namespace App\Exports\DataImport;

use App\Services\DataImport\Handlers\FeeBalanceImportHandler;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class FeeBalancesTemplateExport implements WithMultipleSheets
{
    public function __construct(protected FeeBalanceImportHandler $handler) {}

    public function sheets(): array
    {
        $ref = $this->handler->referenceData();
        $activeYear = $ref['active_year'] ?? (now()->year.'-'.(now()->year + 1));
        $firstHead = $ref['fee_heads'][0] ?? 'Tuition Fee';
        $secondHead = $ref['fee_heads'][1] ?? $firstHead;

        $headings = array_keys($this->handler->columnSchema());

        $sampleRows = [
            [
                'ADM-2026-001', $activeYear, $firstHead, 'Opening Balance ('.$activeYear.')',
                '12000', '2000', '0', '10/04/2026', 'partial', '',
            ],
            [
                'ADM-2026-002', $activeYear, $secondHead, 'Opening Balance ('.$activeYear.')',
                '5000', '0', '0', '10/04/2026', 'pending', '',
            ],
        ];

        return [
            new TemplateDataSheet('Fee Balances Template', $headings, $sampleRows),
            new TemplateInstructionsSheet($this->handler),
        ];
    }
}
