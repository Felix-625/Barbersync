<?php

namespace Database\Seeders;

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\BarberBreak;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use App\Support\Time;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;

class HistorySeeder extends Seeder
{
    /**
     * The service rotation is deterministic so reseeding the same day is safe.
     *
     * @var list<string>
     */
    private array $serviceRotation = [
        'Regular Haircut',
        'Hair + Beard',
        'Regular Haircut',
        'Hair Color',
        'Beard Trim',
        'Hair + Beard',
        'Shave',
        'Regular Haircut',
        'Hair + Beard',
        'Hair Color',
    ];

    /**
     * Seed four previous trading days of completed, paid appointments.
     */
    public function run(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $services = Service::query()->get()->keyBy('name');
        $customers = User::query()
            ->where('role', 'customer')
            ->orderBy('id')
            ->get();

        $barbers = Barber::query()
            ->with(['user', 'schedules', 'breaks'])
            ->where('is_active', true)
            ->get()
            ->sortBy(fn (Barber $barber) => array_search($barber->user->name, ['Mark', 'Leo', 'Ryan'], true))
            ->values();

        $tradingDays = collect(range(1, 10))
            ->map(fn (int $daysAgo) => today()->subDays($daysAgo))
            ->reject(fn (CarbonInterface $date) => $date->dayOfWeek === 0)
            ->take(4)
            ->values();

        $targets = [18, 16, 20, 17];

        foreach ($tradingDays as $index => $date) {
            $this->seedDay(
                $date,
                $targets[$index],
                $barbers,
                $services,
                $customers,
                $admin,
            );
        }
    }

    /**
     * @param  Collection<int, Barber>  $barbers
     * @param  Collection<string, Service>  $services
     * @param  Collection<int, User>  $customers
     */
    private function seedDay(
        CarbonInterface $date,
        int $target,
        Collection $barbers,
        Collection $services,
        Collection $customers,
        User $admin,
    ): void {
        $dayOfWeek = (int) $date->dayOfWeek;

        $available = $barbers
            ->filter(fn (Barber $barber) => $barber->schedules->contains('day_of_week', $dayOfWeek))
            ->values();

        if ($available->isEmpty() || $customers->isEmpty()) {
            return;
        }

        $cursors = [];
        $exhausted = [];

        foreach ($available as $barber) {
            $schedule = $barber->schedules->firstWhere('day_of_week', $dayOfWeek);
            $cursors[$barber->id] = Time::toMinutes($schedule->start_time);
            $exhausted[$barber->id] = false;
        }

        $produced = 0;
        $attempts = 0;

        while ($produced < $target && $attempts < 500) {
            $attempts++;

            $candidates = $available
                ->reject(fn (Barber $barber) => $exhausted[$barber->id])
                ->sortBy(fn (Barber $barber) => $cursors[$barber->id])
                ->values();

            if ($candidates->isEmpty()) {
                break;
            }

            $barber = $candidates->first();
            $schedule = $barber->schedules->firstWhere('day_of_week', $dayOfWeek);
            $closeMinutes = Time::toMinutes($schedule->end_time);

            $serviceName = $this->serviceRotation[($produced + $date->dayOfYear) % count($this->serviceRotation)];
            $service = $services[$serviceName];

            $breaks = $barber->breaks
                ->where('day_of_week', $dayOfWeek)
                ->sortBy('start_time')
                ->values();

            $start = $this->avoidBreaks($cursors[$barber->id], $service->duration_minutes, $breaks);
            $end = $start + $service->duration_minutes;

            if ($end > $closeMinutes) {
                $exhausted[$barber->id] = true;

                continue;
            }

            $customer = $customers[($produced + $date->dayOfYear) % $customers->count()];
            $isWalkIn = ($produced + 1) % 6 === 0;

            $startTime = Time::fromMinutes($start);
            $endTime = Time::fromMinutes($end);

            $appointment = Appointment::query()
                ->where('barber_id', $barber->id)
                ->whereDate('appointment_date', $date)
                ->where('start_time', $startTime)
                ->first();

            $attributes = [
                'customer_id' => $isWalkIn ? null : $customer->id,
                'walk_in_name' => $isWalkIn ? 'Walk-in' : null,
                'end_time' => $endTime,
                'status' => AppointmentStatus::Completed,
                'source' => $isWalkIn ? AppointmentSource::WalkIn : AppointmentSource::Online,
                'notes' => null,
            ];

            if ($appointment === null) {
                $appointment = Appointment::create($attributes + [
                    'barber_id' => $barber->id,
                    'appointment_date' => $date->toDateString(),
                    'start_time' => $startTime,
                ]);
            } else {
                $appointment->update($attributes);
            }

            $appointment->lines()->delete();
            $appointment->services()->attach($service->id, ['price' => $service->price]);

            $sequence = $produced + 1;
            $method = [PaymentMethod::Cash, PaymentMethod::Gcash, PaymentMethod::Card][($produced + $date->dayOfYear) % 3];

            Payment::updateOrCreate(
                ['appointment_id' => $appointment->id],
                [
                    'receipt_no' => 'BS-'.$date->format('Ymd').'-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
                    'amount' => $service->price,
                    'discount' => 0,
                    'method' => $method,
                    'reference_no' => $method === PaymentMethod::Gcash
                        ? 'GC-'.$date->format('Ymd').'-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT)
                        : null,
                    'commission_amount' => round((float) $service->price * ((float) $barber->commission_rate / 100), 2),
                    'recorded_by' => $admin->id,
                    'paid_at' => $date->copy()->setTimeFromTimeString(Time::fromMinutes($end)),
                ],
            );

            $cursors[$barber->id] = (int) (ceil($end / 30) * 30);
            $produced++;
        }
    }

    /**
     * @param  Collection<int, BarberBreak>  $breaks
     */
    private function avoidBreaks(int $start, int $duration, Collection $breaks): int
    {
        $moved = true;
        $guard = 0;

        while ($moved && $guard < 6) {
            $moved = false;
            $guard++;
            $end = $start + $duration;

            foreach ($breaks as $break) {
                $breakStart = Time::toMinutes($break->start_time);
                $breakEnd = Time::toMinutes($break->end_time);

                if ($start < $breakEnd && $end > $breakStart) {
                    $start = $breakEnd;
                    $moved = true;

                    break;
                }
            }
        }

        return $start;
    }
}
