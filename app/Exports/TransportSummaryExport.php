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

class TransportSummaryExport implements FromCollection, WithColumnWidths, WithHeadings, WithStyles, WithTitle
{
    use HasStyledReportSheet;

    /**
     * @param  array<string, mixed>  $analytics
     */
    public function __construct(protected array $analytics) {}

    public function title(): string
    {
        return 'Transport Analytics';
    }

    public function headings(): array
    {
        return [
            'Route Code',
            'Route Name',
            'Vehicle Code',
            'Registration No.',
            'Driver',
            'Driver Phone',
            'Capacity',
            'Assigned Riders',
            'Students',
            'Staff',
            'Available Seats',
            'Occupancy %',
            'Monthly Expected Fare',
            'Status',
        ];
    }

    public function collection(): Collection
    {
        $rows = collect($this->analytics['route_summary'] ?? []);
        $exportRows = collect();

        foreach ($rows as $row) {
            $exportRows->push([
                $row['route_code'],
                $row['name'],
                $row['vehicle_code'],
                $row['registration_number'],
                $row['driver_name'],
                $row['driver_phone'],
                (int) $row['capacity'],
                (int) $row['assigned'],
                (int) $row['students'],
                (int) $row['staff'],
                (int) $row['available'],
                ((float) $row['utilization']).'%',
                (float) $row['expected_monthly_fee'],
                ucfirst((string) $row['status']),
            ]);
        }

        $kpis = $this->analytics['kpis'] ?? [];
        $exportRows->push([
            'TOTAL',
            'All Filtered Routes',
            '',
            '',
            '',
            '',
            (int) ($kpis['total_capacity'] ?? 0),
            (int) ($kpis['total_riders'] ?? 0),
            (int) ($kpis['student_riders'] ?? 0),
            (int) ($kpis['staff_riders'] ?? 0),
            max(0, (int) ($kpis['total_capacity'] ?? 0) - (int) ($kpis['total_riders'] ?? 0)),
            ((float) ($kpis['utilization_rate'] ?? 0)).'%',
            (float) ($kpis['monthly_expected_revenue'] ?? 0),
            '',
        ]);

        return $exportRows;
    }

    public function styles(Worksheet $sheet): array
    {
        $totalRow = count($this->analytics['route_summary'] ?? []) + 2;

        return $this->headerRowStyle(1) + [
            $totalRow => ['font' => ['bold' => true]],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 14,
            'B' => 28,
            'C' => 14,
            'D' => 18,
            'E' => 22,
            'F' => 16,
            'G' => 12,
            'H' => 15,
            'I' => 12,
            'J' => 10,
            'K' => 15,
            'L' => 14,
            'M' => 22,
            'N' => 12,
        ];
    }
}
