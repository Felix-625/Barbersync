<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Payment;
use App\Models\User;
use App\Support\CaseInsensitive;
use Illuminate\Database\Eloquent\Collection;

class SearchService
{
    /**
     * Search customers, bookings and receipts in one pass.
     *
     * @return array{customers: Collection<int, User>, appointments: Collection<int, Appointment>, payments: Collection<int, Payment>}
     */
    public function search(string $term): array
    {
        $term = trim($term);

        if ($term === '') {
            return [
                'customers' => User::query()->whereRaw('1 = 0')->get(),
                'appointments' => Appointment::query()->whereRaw('1 = 0')->get(),
                'payments' => Payment::query()->whereRaw('1 = 0')->get(),
            ];
        }

        return [
            'customers' => $this->customers($term),
            'appointments' => $this->appointments($term),
            'payments' => $this->payments($term),
        ];
    }

    /**
     * @return Collection<int, User>
     */
    private function customers(string $term)
    {
        $operator = CaseInsensitive::operator();
        $like = CaseInsensitive::contains($term);

        return User::query()
            ->where('role', UserRole::Customer)
            ->where(function ($query) use ($operator, $like): void {
                $query->where('name', $operator, $like)
                    ->orWhere('email', $operator, $like)
                    ->orWhere('phone', $operator, $like);
            })
            ->withCount('appointments')
            ->orderBy('name')
            ->limit(8)
            ->get();
    }

    /**
     * @return Collection<int, Appointment>
     */
    private function appointments(string $term)
    {
        $operator = CaseInsensitive::operator();
        $like = CaseInsensitive::contains($term);

        return Appointment::query()
            ->with(['customer', 'barber.user', 'services', 'payment'])
            ->where(function ($query) use ($operator, $like, $term): void {
                $query->where('walk_in_name', $operator, $like)
                    ->orWhereHas('customer', fn ($customer) => $customer->where('name', $operator, $like))
                    ->orWhereHas('barber.user', fn ($barber) => $barber->where('name', $operator, $like))
                    ->orWhereHas('services', fn ($service) => $service->where('name', $operator, $like));

                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $term) === 1) {
                    $query->orWhereDate('appointment_date', $term);
                }
            })
            ->orderByDesc('appointment_date')
            ->orderByDesc('start_time')
            ->limit(10)
            ->get();
    }

    /**
     * @return Collection<int, Payment>
     */
    private function payments(string $term)
    {
        $operator = CaseInsensitive::operator();
        $like = CaseInsensitive::contains($term);

        return Payment::query()
            ->with(['appointment.customer', 'appointment.barber.user'])
            ->where(function ($query) use ($operator, $like): void {
                $query->where('receipt_no', $operator, $like)
                    ->orWhere('reference_no', $operator, $like);
            })
            ->orderByDesc('paid_at')
            ->limit(8)
            ->get();
    }
}
