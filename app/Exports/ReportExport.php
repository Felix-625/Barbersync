<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class ReportExport implements FromArray, WithHeadings, WithTitle
{
    /**
     * @param  array<string, mixed>  $report
     */
    public function __construct(private readonly array $report) {}

    public function title(): string
    {
        return substr($this->report['title'] ?? 'Report', 0, 31);
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return match ($this->report['type']) {
            'appointments' => ['Date', 'Total', 'Pending', 'Confirmed', 'In Progress', 'Completed', 'Cancelled', 'No-Show'],
            'barbers' => ['Barber', 'Specialty', 'Bookings', 'Completed', 'Total Sales (PHP)', 'Commission Rate (%)', 'Commission (PHP)', 'Net to Shop (PHP)'],
            'customers' => ['Customer', 'Mobile', 'Email', 'Visits', 'Completed', 'Total Spent (PHP)', 'Last Visit'],
            default => ['Date', 'Transactions', 'Total Sales (PHP)', 'Commission (PHP)', 'Net (PHP)'],
        };
    }

    /**
     * @return array<int, array<int, string|int|float>>
     */
    public function array(): array
    {
        $rows = $this->report['rows'] ?? [];
        $totals = $this->report['totals'] ?? [];

        return match ($this->report['type']) {
            'appointments' => $this->appointmentsRows($rows, $totals),
            'barbers' => $this->barbersRows($rows, $totals),
            'customers' => $this->customersRows($rows, $totals),
            default => $this->salesRows($rows, $totals),
        };
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, mixed>  $totals
     * @return array<int, array<int, string|int|float>>
     */
    private function salesRows(array $rows, array $totals): array
    {
        $data = array_map(fn (array $row) => [
            $row['date_label'],
            $row['transactions'],
            number_format($row['sales'], 2, '.', ''),
            number_format($row['commission'], 2, '.', ''),
            number_format($row['net'], 2, '.', ''),
        ], $rows);

        $data[] = [
            'Total',
            $totals['transactions'] ?? 0,
            number_format($totals['sales'] ?? 0, 2, '.', ''),
            number_format($totals['commission'] ?? 0, 2, '.', ''),
            number_format($totals['net'] ?? 0, 2, '.', ''),
        ];

        return $data;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, mixed>  $totals
     * @return array<int, array<int, string|int|float>>
     */
    private function appointmentsRows(array $rows, array $totals): array
    {
        $data = array_map(fn (array $row) => [
            $row['date_label'],
            $row['total'],
            $row['pending'],
            $row['confirmed'],
            $row['in_progress'],
            $row['completed'],
            $row['cancelled'],
            $row['no_show'],
        ], $rows);

        $data[] = [
            'Total',
            $totals['total'] ?? 0,
            $totals['pending'] ?? 0,
            $totals['confirmed'] ?? 0,
            $totals['in_progress'] ?? 0,
            $totals['completed'] ?? 0,
            $totals['cancelled'] ?? 0,
            $totals['no_show'] ?? 0,
        ];

        return $data;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, mixed>  $totals
     * @return array<int, array<int, string|int|float>>
     */
    private function barbersRows(array $rows, array $totals): array
    {
        $data = array_map(fn (array $row) => [
            $row['name'],
            $row['specialty'],
            $row['bookings'],
            $row['completed'],
            number_format($row['sales'], 2, '.', ''),
            number_format($row['commission_rate'], 2, '.', ''),
            number_format($row['commission'], 2, '.', ''),
            number_format($row['net'], 2, '.', ''),
        ], $rows);

        $data[] = [
            'Total',
            '',
            $totals['bookings'] ?? 0,
            $totals['completed'] ?? 0,
            number_format($totals['sales'] ?? 0, 2, '.', ''),
            '',
            number_format($totals['commission'] ?? 0, 2, '.', ''),
            number_format($totals['net'] ?? 0, 2, '.', ''),
        ];

        return $data;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, mixed>  $totals
     * @return array<int, array<int, string|int|float>>
     */
    private function customersRows(array $rows, array $totals): array
    {
        $data = array_map(fn (array $row) => [
            $row['name'],
            $row['phone'],
            $row['email'],
            $row['visits'],
            $row['completed'],
            number_format($row['spent'], 2, '.', ''),
            $row['last_visit'],
        ], $rows);

        $data[] = [
            'Total (' . ($totals['customers'] ?? 0) . ')',
            '',
            '',
            $totals['visits'] ?? 0,
            $totals['completed'] ?? 0,
            number_format($totals['spent'] ?? 0, 2, '.', ''),
            '',
        ];

        return $data;
    }
}
