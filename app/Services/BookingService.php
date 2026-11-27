<?php

namespace App\Services;

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Exceptions\CancellationNotAllowedException;
use App\Exceptions\SlotUnavailableException;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Support\Time;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BookingService
{
    public function __construct(
        private readonly AvailabilityService $availability,
        private readonly AuditLogger $audit,
        private readonly AppointmentNotificationService $notifications,
    ) {}

    /**
     * Create an online booking for a customer, locking the chair while it is checked.
     */
    public function book(
        User $customer,
        Service $service,
        ?Barber $barber,
        CarbonInterface|string $date,
        string $startTime,
        ?string $notes = null,
    ): Appointment {
        return $this->create(
            customer: $customer,
            walkInName: null,
            service: $service,
            barber: $barber,
            date: $date,
            startTime: $startTime,
            notes: $notes,
            source: AppointmentSource::Online,
            status: Setting::boolean('auto_confirm', false)
                ? AppointmentStatus::Confirmed
                : AppointmentStatus::Pending,
            includeStarted: false,
        );
    }

    /**
     * Create a walk-in booking from the desk. Walk-ins are confirmed on the spot and
     * may start a few minutes ago as long as the service has not already ended.
     */
    public function bookWalkIn(
        ?User $customer,
        ?string $walkInName,
        Service $service,
        ?Barber $barber,
        CarbonInterface|string $date,
        string $startTime,
        ?string $notes = null,
    ): Appointment {
        return $this->create(
            customer: $customer,
            walkInName: $walkInName,
            service: $service,
            barber: $barber,
            date: $date,
            startTime: $startTime,
            notes: $notes,
            source: AppointmentSource::WalkIn,
            status: AppointmentStatus::Pending,
            includeStarted: true,
        );
    }

    /**
     * Whether the customer may still cancel this appointment from the website.
     */
    public function canCancel(Appointment $appointment): bool
    {
        if (! in_array($appointment->status, [AppointmentStatus::Pending, AppointmentStatus::Confirmed], true)) {
            return false;
        }

        return now()
            ->addHours($this->cutoffHours())
            ->lessThanOrEqualTo($appointment->startsAt());
    }

    public function cancel(Appointment $appointment): Appointment
    {
        if (! in_array($appointment->status, [AppointmentStatus::Pending, AppointmentStatus::Confirmed], true)) {
            throw CancellationNotAllowedException::status();
        }

        if (! $this->canCancel($appointment)) {
            throw CancellationNotAllowedException::cutoff($this->cutoffHours());
        }

        $appointment->update(['status' => AppointmentStatus::Cancelled]);

        $this->audit->log('appointment.cancelled', [
            'appointment_id' => $appointment->id,
            'customer_id' => $appointment->customer_id,
            'barber_id' => $appointment->barber_id,
            'date' => $appointment->appointment_date->toDateString(),
            'start_time' => $appointment->start_time,
        ]);

        return $appointment;
    }

    public function cutoffHours(): int
    {
        return max(0, Setting::integer('cancel_cutoff_hours', 2));
    }

    private function create(
        ?User $customer,
        ?string $walkInName,
        Service $service,
        ?Barber $barber,
        CarbonInterface|string $date,
        string $startTime,
        ?string $notes,
        AppointmentSource $source,
        AppointmentStatus $status,
        bool $includeStarted,
    ): Appointment {
        $day = ($date instanceof CarbonInterface ? $date->copy() : Carbon::parse($date))->startOfDay();
        $start = Time::toMinutes($startTime);
        $end = $start + (int) $service->duration_minutes;
        $nowMinutes = (now()->hour * 60) + now()->minute;

        if (! $this->availability->isWithinHorizon($day)) {
            throw SlotUnavailableException::make();
        }

        if ($start < $this->availability->openMinutes() || $end > $this->availability->closeMinutes()) {
            throw SlotUnavailableException::make();
        }

        if ($day->isToday() && ($includeStarted ? $end <= $nowMinutes : $start <= $nowMinutes)) {
            throw SlotUnavailableException::make();
        }

        $appointment = DB::transaction(function () use (
            $customer,
            $walkInName,
            $service,
            $barber,
            $day,
            $start,
            $end,
            $notes,
            $source,
            $status,
            $includeStarted,
        ): Appointment {
            $chosen = $barber ?? $this->availability->firstAvailableBarber(
                $service,
                $day,
                $this->clock($start),
                $includeStarted,
            );

            if ($chosen === null) {
                throw SlotUnavailableException::make();
            }

            $chosen = Barber::query()->lockForUpdate()->find($chosen->id);

            if ($chosen === null || ! $this->availability->isSlotFree(
                $chosen,
                $service,
                $day,
                $this->clock($start),
                $includeStarted,
            )) {
                throw SlotUnavailableException::make();
            }

            try {
                $appointment = Appointment::query()->create([
                    'customer_id' => $customer?->id,
                    'walk_in_name' => $customer === null ? $walkInName : null,
                    'barber_id' => $chosen->id,
                    'appointment_date' => $day->toDateString(),
                    'start_time' => $this->clock($start),
                    'end_time' => $this->clock($end),
                    'status' => $status,
                    'source' => $source,
                    'notes' => $notes,
                ]);
            } catch (QueryException $exception) {
                if ($this->isOverlapViolation($exception)) {
                    throw SlotUnavailableException::make();
                }

                throw $exception;
            }

            $appointment->services()->attach($service->id, ['price' => $service->price]);

            $this->audit->log(
                $source === AppointmentSource::WalkIn ? 'appointment.walk_in_created' : 'appointment.booked',
                [
                    'appointment_id' => $appointment->id,
                    'customer_id' => $customer?->id,
                    'walk_in_name' => $appointment->walk_in_name,
                    'barber_id' => $chosen->id,
                    'service_id' => $service->id,
                    'date' => $day->toDateString(),
                    'start_time' => $this->clock($start),
                    'end_time' => $this->clock($end),
                    'price' => $service->price,
                ],
                $customer,
            );

            return $appointment->fresh(['services', 'barber.user', 'customer']);
        });

        if ($appointment->status === AppointmentStatus::Confirmed) {
            $this->notifications->sendConfirmation($appointment);
        }

        return $appointment;
    }

    private function isOverlapViolation(QueryException $exception): bool
    {
        return (string) $exception->getCode() === '23P01'
            || str_contains($exception->getMessage(), 'appointments_no_overlap');
    }

    private function clock(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
