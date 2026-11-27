<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Service;
use App\Models\Setting;
use App\Support\Time;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AvailabilityService
{
    /**
     * How many days ahead the public booking strip runs.
     */
    public const HORIZON_DAYS = 28;

    public function openMinutes(): int
    {
        return Time::toMinutes(Setting::get('open_time', '09:00'));
    }

    public function closeMinutes(): int
    {
        return Time::toMinutes(Setting::get('close_time', '19:00'));
    }

    public function slotMinutes(): int
    {
        return max(5, Setting::integer('slot_minutes', 30));
    }

    /**
     * The next HORIZON_DAYS trading days, flagged with whether any chair works.
     *
     * @return array<int, array{date: string, weekday: string, day: int, month: string, month_year: string, open: bool, today: bool}>
     */
    public function days(?Barber $barber = null): array
    {
        $barbers = $this->eligibleBarbers($barber);
        $open = $this->openMinutes();
        $close = $this->closeMinutes();
        $start = today();
        $days = [];

        for ($offset = 0; $offset < self::HORIZON_DAYS; $offset++) {
            $date = $start->copy()->addDays($offset);
            $weekday = $date->dayOfWeek;

            $works = $barbers->contains(
                fn (Barber $candidate) => $candidate->schedules->contains(
                    fn ($schedule) => (int) $schedule->day_of_week === $weekday
                        && Time::toMinutes($schedule->end_time) > Time::toMinutes($schedule->start_time),
                ),
            );

            $days[] = [
                'date' => $date->toDateString(),
                'weekday' => $date->format('D'),
                'day' => $date->day,
                'month' => $date->format('M'),
                'month_year' => $date->format('F Y'),
                'open' => $works && $open < $close,
                'today' => $offset === 0,
            ];
        }

        return $days;
    }

    /**
     * Every shop-grid slot for a date, with availability and the chair that would take it.
     *
     * Walk-in mode ($includeStarted) keeps a slot open until it has actually ended,
     * so the desk can check somebody in a few minutes after the grid time.
     *
     * @return array<int, array{start: string, end: string, label: string, available: bool, barber_id: int|null}>
     */
    public function slots(Service $service, ?Barber $barber, CarbonInterface|string $date, bool $includeStarted = false): array
    {
        $day = $this->normaliseDate($date);

        if (! $this->isWithinHorizon($day)) {
            return [];
        }

        $barbers = $this->eligibleBarbers($barber, $day);

        if ($barbers->isEmpty() || $service->duration_minutes < 1) {
            return [];
        }

        $open = $this->openMinutes();
        $close = $this->closeMinutes();
        $step = $this->slotMinutes();
        $duration = (int) $service->duration_minutes;

        $appointments = Appointment::query()
            ->whereDate('appointment_date', $day)
            ->reservingSlot()
            ->get(['barber_id', 'start_time', 'end_time'])
            ->groupBy('barber_id');

        $isToday = $day->isSameDay(today());
        $nowMinutes = $isToday ? (now()->hour * 60) + now()->minute : null;

        $slots = [];

        for ($start = $open; $start + $duration <= $close; $start += $step) {
            $end = $start + $duration;
            $freeBarber = null;

            $timeIsOpen = $nowMinutes === null
                || ($includeStarted ? $end > $nowMinutes : $start > $nowMinutes);

            if ($timeIsOpen) {
                foreach ($barbers as $candidate) {
                    if ($this->barberIsFree(
                        $candidate,
                        $day->dayOfWeek,
                        $start,
                        $end,
                        $appointments->get($candidate->id, collect()),
                    )) {
                        $freeBarber = $candidate;
                        break;
                    }
                }
            }

            $slots[] = [
                'start' => $this->clock($start),
                'end' => $this->clock($end),
                'label' => Time::display($this->clock($start)),
                'available' => $freeBarber !== null,
                'barber_id' => $freeBarber?->id,
            ];
        }

        return $slots;
    }

    /**
     * Pick the first chair that can take this service at the requested time.
     */
    public function firstAvailableBarber(Service $service, CarbonInterface|string $date, string $start, bool $includeStarted = false): ?Barber
    {
        $day = $this->normaliseDate($date);
        $slot = collect($this->slots($service, null, $day, $includeStarted))
            ->firstWhere('start', $this->normaliseClock($start));

        if (! $slot || ! $slot['available'] || ! $slot['barber_id']) {
            return null;
        }

        return Barber::query()->find($slot['barber_id']);
    }

    public function isSlotFree(Barber $barber, Service $service, CarbonInterface|string $date, string $start, bool $includeStarted = false): bool
    {
        $day = $this->normaliseDate($date);
        $slot = collect($this->slots($service, $barber, $day, $includeStarted))
            ->firstWhere('start', $this->normaliseClock($start));

        return (bool) ($slot['available'] ?? false);
    }

    public function isWithinHorizon(CarbonInterface|string $date): bool
    {
        $day = $this->normaliseDate($date);

        return $day->greaterThanOrEqualTo(today())
            && $day->lessThanOrEqualTo(today()->addDays(self::HORIZON_DAYS - 1));
    }

    /**
     * @return Collection<int, Barber>
     */
    public function eligibleBarbers(?Barber $barber = null, ?CarbonInterface $date = null): Collection
    {
        $query = Barber::query()
            ->with(['user', 'schedules', 'breaks'])
            ->where('is_active', true)
            ->whereHas('user', fn ($user) => $user->where('is_active', true));

        if ($barber !== null) {
            $query->whereKey($barber->getKey());
        }

        if ($date !== null) {
            $query->whereHas('schedules', fn ($schedule) => $schedule->where('day_of_week', $date->dayOfWeek));
        }

        return $query->orderBy('id')->get();
    }

    /**
     * @param  Collection<int, Appointment>  $appointments
     */
    private function barberIsFree(Barber $barber, int $weekday, int $start, int $end, Collection $appointments): bool
    {
        $schedule = $barber->schedules->firstWhere('day_of_week', $weekday);

        if ($schedule === null) {
            return false;
        }

        if ($start < Time::toMinutes($schedule->start_time) || $end > Time::toMinutes($schedule->end_time)) {
            return false;
        }

        foreach ($barber->breaks->where('day_of_week', $weekday) as $break) {
            if ($this->overlaps($start, $end, Time::toMinutes($break->start_time), Time::toMinutes($break->end_time))) {
                return false;
            }
        }

        foreach ($appointments as $appointment) {
            if ($this->overlaps(
                $start,
                $end,
                Time::toMinutes($appointment->start_time),
                Time::toMinutes($appointment->end_time),
            )) {
                return false;
            }
        }

        return true;
    }

    private function overlaps(int $start, int $end, int $otherStart, int $otherEnd): bool
    {
        return $start < $otherEnd && $end > $otherStart;
    }

    private function normaliseDate(CarbonInterface|string $date): Carbon
    {
        return ($date instanceof CarbonInterface ? $date->copy() : Carbon::parse($date))->startOfDay();
    }

    private function normaliseClock(string $value): string
    {
        return $this->clock(Time::toMinutes($value));
    }

    private function clock(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
