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

        // Skip days that already hold their full quota of completed visits, so
        // re-running the seeder (e.g. on a redeploy) never piles up duplicates.
        $alreadyCompleted = Appointment::query()
            ->onDate($date)
            ->where('status', AppointmentStatus::Completed->value)
            ->count();

        if ($alreadyCompleted >= $target) {
            return;
        }

        $target -= $alreadyCompleted;

        // Slots already reserved on this day (e.g. the "today" board that was seeded
        // on an earlier day). New history must be placed around them, otherwise the
        // appointments_no_overlap constraint rejects the insert.
        $occupied = Appointment::query()
            ->onDate($date)
            ->reservingSlot()
            ->get(['barber_id', 'start_time', 'end_time'])
            ->groupBy('barber_id')
            ->map(fn ($rows) => $rows
                ->map(fn (Appointment $row) => [Time::toMinutes($row->start_time), Time::toMinutes($row->end_time)])
                ->all())
            ->all();

        // Receipt numbers are unique per day; continue after any that already exist.
        $receiptPrefix = 'BS-'.$date->format('Ymd').'-';
        $sequence = (int) Payment::query()
            ->where('receipt_no', 'like', $receiptPrefix.'%')
            ->pluck('receipt_no')
            ->map(fn (string $receipt) => (int) substr($receipt, -4))
            ->max();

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

            $blocked = array_merge(
                $breaks->map(fn (BarberBreak $break) => [
                    Time::toMinutes($break->start_time),
                    Time::toMinutes($break->end_time),
                ])->all(),
                $occupied[$barber->id] ?? [],
            );

            $start = $this->avoidBlocked($cursors[$barber->id], $service->duration_minutes, $blocked);
            $end = $start + $service->duration_minutes;

            if ($end > $closeMinutes) {
                $exhausted[$barber->id] = true;

                continue;
            }

            $customer = $customers[($produced + $date->dayOfYear) % $customers->count()];
            $isWalkIn = ($produced + 1) % 6 === 0;

            $startTime = Time::fromMinutes($start);
            $endTime = Time::fromMinutes($end);

            $appointment = Appointment::create([
                'customer_id' => $isWalkIn ? null : $customer->id,
                'walk_in_name' => $isWalkIn ? 'Walk-in' : null,
                'barber_id' => $barber->id,
                'appointment_date' => $date->toDateString(),
                'start_time' => $startTime,
                'end_time' => $endTime,
                'status' => AppointmentStatus::Completed,
                'source' => $isWalkIn ? AppointmentSource::WalkIn : AppointmentSource::Online,
                'notes' => null,
            ]);

            $occupied[$barber->id][] = [$start, $end];

            $appointment->services()->attach($service->id, ['price' => $service->price]);

            $sequence++;
            $method = [PaymentMethod::Cash, PaymentMethod::Gcash, PaymentMethod::Card][($produced + $date->dayOfYear) % 3];

            Payment::updateOrCreate(
                ['appointment_id' => $appointment->id],
                [
                    'receipt_no' => $receiptPrefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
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
     * Push a slot forward until it clears every blocked [start, end] range
     * (barber breaks and appointments that already exist), in minutes.
     *
     * @param  list<array{0: int, 1: int}>  $blocked
     */
    private function avoidBlocked(int $start, int $duration, array $blocked): int
    {
        usort($blocked, fn (array $a, array $b) => $a[0] <=> $b[0]);

        $moved = true;
        $guard = 0;

        while ($moved && $guard < 50) {
            $moved = false;
            $guard++;
            $end = $start + $duration;

            foreach ($blocked as [$blockStart, $blockEnd]) {
                if ($start < $blockEnd && $end > $blockStart) {
                    $start = $blockEnd;
                    $moved = true;

                    break;
                }
            }
        }

        return $start;
    }
}
