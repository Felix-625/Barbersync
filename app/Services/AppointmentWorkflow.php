<?php

namespace App\Services;

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Exceptions\InvalidTransitionException;
use App\Models\Appointment;
use App\Models\User;

class AppointmentWorkflow
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly AppointmentNotificationService $notifications,
    ) {}

    /**
     * @return array<int, AppointmentStatus>
     */
    public function allowedTransitions(Appointment $appointment, ?User $actor = null): array
    {
        if ($actor?->isBarber()) {
            if ($actor->barber && $appointment->barber_id === $actor->barber->id) {
                // Barbers may only move to in_progress
                if (in_array($appointment->status, [AppointmentStatus::Pending, AppointmentStatus::Confirmed], true)) {
                    return [AppointmentStatus::InProgress];
                }
            }

            return [];
        }

        return match ($appointment->status) {
            AppointmentStatus::Pending => array_values(array_filter([
                AppointmentStatus::Confirmed,
                $appointment->isWalkIn() ? AppointmentStatus::InProgress : null,
                AppointmentStatus::Cancelled,
            ])),
            AppointmentStatus::Confirmed => [
                AppointmentStatus::InProgress,
                AppointmentStatus::Cancelled,
                AppointmentStatus::NoShow,
            ],
            default => [],
        };
    }

    /**
     * Legacy helper or fallback for status-based lookup.
     *
     * @return array<int, AppointmentStatus>
     */
    public function allowedFrom(AppointmentStatus $status, ?Appointment $appointment = null, ?User $actor = null): array
    {
        if ($appointment !== null) {
            return $this->allowedTransitions($appointment, $actor);
        }

        return match ($status) {
            AppointmentStatus::Pending => [
                AppointmentStatus::Confirmed,
                AppointmentStatus::Cancelled,
            ],
            AppointmentStatus::Confirmed => [
                AppointmentStatus::InProgress,
                AppointmentStatus::Cancelled,
                AppointmentStatus::NoShow,
            ],
            default => [],
        };
    }

    public function canTransition(Appointment $appointment, AppointmentStatus $to, ?User $actor = null): bool
    {
        return in_array($to, $this->allowedTransitions($appointment, $actor), true);
    }

    public function transition(Appointment $appointment, AppointmentStatus $to, ?User $actor = null): Appointment
    {
        $from = $appointment->status;

        if ($to === AppointmentStatus::Completed) {
            throw new InvalidTransitionException('Appointments can only be completed by saving a payment.');
        }

        if ($actor?->isBarber()) {
            if (! $actor->barber || $appointment->barber_id !== $actor->barber->id) {
                throw new InvalidTransitionException('Barbers may only update their own appointments.');
            }

            if ($to !== AppointmentStatus::InProgress) {
                throw new InvalidTransitionException('Barbers may only start appointments (move to in progress).');
            }
        }

        if (! $this->canTransition($appointment, $to, $actor)) {
            throw InvalidTransitionException::from($from, $to);
        }

        $appointment->update(['status' => $to]);

        $this->audit->log('appointment.status_changed', [
            'appointment_id' => $appointment->id,
            'from' => $from->value,
            'to' => $to->value,
            'barber_id' => $appointment->barber_id,
            'date' => $appointment->appointment_date->toDateString(),
            'start_time' => $appointment->start_time,
        ], $actor);

        if ($to === AppointmentStatus::Confirmed) {
            $this->notifications->sendConfirmation($appointment);
        }

        return $appointment;
    }

    /**
     * Complete an appointment when payment is saved (Phase 6).
     */
    public function markCompleted(Appointment $appointment, ?User $actor = null): Appointment
    {
        $from = $appointment->status;

        if ($from !== AppointmentStatus::InProgress) {
            throw new InvalidTransitionException('Only appointments in progress can be marked completed.');
        }

        $appointment->update(['status' => AppointmentStatus::Completed]);

        $this->audit->log('appointment.status_changed', [
            'appointment_id' => $appointment->id,
            'from' => $from->value,
            'to' => AppointmentStatus::Completed->value,
            'barber_id' => $appointment->barber_id,
            'date' => $appointment->appointment_date->toDateString(),
            'start_time' => $appointment->start_time,
        ], $actor);

        return $appointment;
    }
}
