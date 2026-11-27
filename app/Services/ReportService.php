<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Carbon;

class ReportService
{
    public const TYPES = [
        'sales' => 'Sales Report',
        'appointments' => 'Appointments Report',
        'barbers' => 'Barber Performance & Commissions',
        'customers' => 'Customer List',
    ];

    /**
     * Build the report payload for screen rendering, PDF export, and Excel export.
     *
     * @return array<string, mixed>
     */
    public function generate(string $type, Carbon $from, Carbon $to): array
    {
        $type = array_key_exists($type, self::TYPES) ? $type : 'sales';

        return match ($type) {
            'appointments' => $this->appointmentsReport($from, $to),
            'barbers' => $this->barbersReport($from, $to),
            'customers' => $this->customersReport($from, $to),
            default => $this->salesReport($from, $to),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function salesReport(Carbon $from, Carbon $to): array
    {
        $payments = Payment::query()
            ->whereBetween('paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderByDesc('paid_at')
            ->get();

        $grouped = $payments->groupBy(fn (Payment $p) => $p->paid_at->toDateString());

        // Newest date first for table
        $rows = $grouped->keys()
            ->sortDesc()
            ->values()
            ->map(function (string $date) use ($grouped): array {
                $items = $grouped[$date];
                $sales = round((float) $items->sum('amount'), 2);
                $commission = round((float) $items->sum('commission_amount'), 2);
                $net = round($sales - $commission, 2);

                return [
                    'date' => $date,
                    'date_label' => Carbon::parse($date)->format('M j'),
                    'transactions' => $items->count(),
                    'sales' => $sales,
                    'commission' => $commission,
                    'net' => $net,
                ];
            })
            ->all();

        $totalTransactions = count($payments);
        $totalSales = round((float) $payments->sum('amount'), 2);
        $totalCommission = round((float) $payments->sum('commission_amount'), 2);
        $totalNet = round($totalSales - $totalCommission, 2);
        $commissionPercent = $totalSales > 0 ? (int) round(($totalCommission / $totalSales) * 100) : 0;

        // Oldest date first for Chart.js
        $chronological = array_reverse($rows);

        return [
            'type' => 'sales',
            'title' => self::TYPES['sales'],
            'from' => $from,
            'to' => $to,
            'rows' => $rows,
            'totals' => [
                'transactions' => $totalTransactions,
                'sales' => $totalSales,
                'commission' => $totalCommission,
                'net' => $totalNet,
                'commission_percent' => $commissionPercent,
            ],
            'chart' => [
                'labels' => array_column($chronological, 'date_label'),
                'sales' => array_column($chronological, 'sales'),
                'commission' => array_column($chronological, 'commission'),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function appointmentsReport(Carbon $from, Carbon $to): array
    {
        $appointments = Appointment::query()
            ->whereDate('appointment_date', '>=', $from->toDateString())
            ->whereDate('appointment_date', '<=', $to->toDateString())
            ->orderByDesc('appointment_date')
            ->get();

        $grouped = $appointments->groupBy(fn (Appointment $a) => $a->appointment_date->toDateString());

        $rows = $grouped->keys()
            ->sortDesc()
            ->values()
            ->map(function (string $date) use ($grouped): array {
                $items = $grouped[$date];

                return [
                    'date' => $date,
                    'date_label' => Carbon::parse($date)->format('M j'),
                    'total' => $items->count(),
                    'pending' => $items->where('status', AppointmentStatus::Pending)->count(),
                    'confirmed' => $items->where('status', AppointmentStatus::Confirmed)->count(),
                    'in_progress' => $items->where('status', AppointmentStatus::InProgress)->count(),
                    'completed' => $items->where('status', AppointmentStatus::Completed)->count(),
                    'cancelled' => $items->where('status', AppointmentStatus::Cancelled)->count(),
                    'no_show' => $items->where('status', AppointmentStatus::NoShow)->count(),
                ];
            })
            ->all();

        $totals = [
            'total' => $appointments->count(),
            'pending' => $appointments->where('status', AppointmentStatus::Pending)->count(),
            'confirmed' => $appointments->where('status', AppointmentStatus::Confirmed)->count(),
            'in_progress' => $appointments->where('status', AppointmentStatus::InProgress)->count(),
            'completed' => $appointments->where('status', AppointmentStatus::Completed)->count(),
            'cancelled' => $appointments->where('status', AppointmentStatus::Cancelled)->count(),
            'no_show' => $appointments->where('status', AppointmentStatus::NoShow)->count(),
        ];

        return [
            'type' => 'appointments',
            'title' => self::TYPES['appointments'],
            'from' => $from,
            'to' => $to,
            'rows' => $rows,
            'totals' => $totals,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function barbersReport(Carbon $from, Carbon $to): array
    {
        $barbers = Barber::query()->with('user')->orderBy('id')->get();

        $appointments = Appointment::query()
            ->whereDate('appointment_date', '>=', $from->toDateString())
            ->whereDate('appointment_date', '<=', $to->toDateString())
            ->get();

        $payments = Payment::query()
            ->with('appointment')
            ->whereBetween('paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->get();

        $rows = $barbers->map(function (Barber $barber) use ($appointments, $payments): array {
            $barberAppointments = $appointments->where('barber_id', $barber->id);
            $activeBookings = $barberAppointments
                ->whereNotIn('status', [AppointmentStatus::Cancelled, AppointmentStatus::NoShow])
                ->count();
            $completed = $barberAppointments->where('status', AppointmentStatus::Completed)->count();

            $barberPayments = $payments->filter(fn (Payment $p) => $p->appointment?->barber_id === $barber->id);
            $sales = round((float) $barberPayments->sum('amount'), 2);
            $commission = round((float) $barberPayments->sum('commission_amount'), 2);
            $net = round($sales - $commission, 2);

            return [
                'name' => $barber->user->name,
                'specialty' => $barber->specialty ?: '—',
                'commission_rate' => (float) $barber->commission_rate,
                'bookings' => $activeBookings,
                'completed' => $completed,
                'sales' => $sales,
                'commission' => $commission,
                'net' => $net,
            ];
        })->all();

        $totals = [
            'bookings' => array_sum(array_column($rows, 'bookings')),
            'completed' => array_sum(array_column($rows, 'completed')),
            'sales' => round(array_sum(array_column($rows, 'sales')), 2),
            'commission' => round(array_sum(array_column($rows, 'commission')), 2),
            'net' => round(array_sum(array_column($rows, 'net')), 2),
        ];

        return [
            'type' => 'barbers',
            'title' => self::TYPES['barbers'],
            'from' => $from,
            'to' => $to,
            'rows' => $rows,
            'totals' => $totals,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function customersReport(Carbon $from, Carbon $to): array
    {
        $customers = User::query()
            ->where('role', UserRole::Customer)
            ->orderBy('name')
            ->get();

        $appointments = Appointment::query()
            ->with('payment')
            ->whereNotNull('customer_id')
            ->whereDate('appointment_date', '>=', $from->toDateString())
            ->whereDate('appointment_date', '<=', $to->toDateString())
            ->get();

        $rows = $customers->map(function (User $customer) use ($appointments): array {
            $custAppts = $appointments->where('customer_id', $customer->id);
            $visits = $custAppts
                ->whereNotIn('status', [AppointmentStatus::Cancelled, AppointmentStatus::NoShow])
                ->count();
            $completed = $custAppts->where('status', AppointmentStatus::Completed)->count();
            $spent = round((float) $custAppts->sum(fn (Appointment $a) => (float) ($a->payment?->amount ?? 0)), 2);
            $lastDate = $custAppts->sortByDesc('appointment_date')->first()?->appointment_date?->format('M j, Y') ?? '—';

            return [
                'name' => $customer->name,
                'phone' => $customer->phone ?? '—',
                'email' => $customer->email,
                'visits' => $visits,
                'completed' => $completed,
                'spent' => $spent,
                'last_visit' => $lastDate,
            ];
        })->all();

        $totals = [
            'customers' => count($rows),
            'visits' => array_sum(array_column($rows, 'visits')),
            'completed' => array_sum(array_column($rows, 'completed')),
            'spent' => round(array_sum(array_column($rows, 'spent')), 2),
        ];

        return [
            'type' => 'customers',
            'title' => self::TYPES['customers'],
            'from' => $from,
            'to' => $to,
            'rows' => $rows,
            'totals' => $totals,
        ];
    }
}
