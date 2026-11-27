<?php

namespace App\Services;

use App\Contracts\SmsSender;
use App\Enums\AppointmentStatus;
use App\Mail\AppointmentConfirmedMail;
use App\Mail\AppointmentReminderMail;
use App\Models\Appointment;
use App\Models\Setting;
use App\Support\Time;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class AppointmentNotificationService
{
    public function __construct(private readonly SmsSender $sms) {}

    /**
     * Send confirmation email and SMS when an appointment becomes confirmed.
     */
    public function sendConfirmation(Appointment $appointment): void
    {
        $appointment->loadMissing(['customer', 'barber.user', 'services']);

        $customer = $appointment->customer;
        if (! $customer) {
            return;
        }

        if ($customer->email) {
            Mail::to($customer->email)->send(new AppointmentConfirmedMail($appointment));
        }

        if ($customer->phone) {
            $shopName = Setting::get('shop_name', 'BarberSync');
            $date = $appointment->appointment_date->format('M j, Y');
            $time = Time::display($appointment->start_time);
            $barber = $appointment->barber?->user?->name ?? 'your barber';

            $this->sms->send(
                $customer->phone,
                "{$shopName}: Your booking for {$appointment->serviceNames()} with {$barber} on {$date} at {$time} is confirmed."
            );
        }
    }

    /**
     * Send reminder email and SMS for an upcoming confirmed appointment.
     */
    public function sendReminder(Appointment $appointment): void
    {
        $appointment->loadMissing(['customer', 'barber.user', 'services']);

        $customer = $appointment->customer;
        if (! $customer) {
            return;
        }

        if ($customer->email) {
            Mail::to($customer->email)->send(new AppointmentReminderMail($appointment));
        }

        if ($customer->phone) {
            $shopName = Setting::get('shop_name', 'BarberSync');
            $time = Time::display($appointment->start_time);
            $barber = $appointment->barber?->user?->name ?? 'your barber';

            $this->sms->send(
                $customer->phone,
                "{$shopName} Reminder: Your {$appointment->serviceNames()} appointment with {$barber} starts today at {$time}."
            );
        }
    }

    /**
     * Find and notify confirmed appointments starting within ~2 hours that haven't been reminded yet.
     */
    public function sendDueReminders(?CarbonInterface $now = null): int
    {
        $now = $now ? Carbon::parse($now) : now();
        $windowEnd = $now->copy()->addHours(2)->addMinutes(15);

        $candidates = Appointment::query()
            ->with(['customer', 'barber.user', 'services'])
            ->where('status', AppointmentStatus::Confirmed->value)
            ->whereNull('reminded_at')
            ->whereDate('appointment_date', '>=', $now->copy()->startOfDay()->toDateString())
            ->whereDate('appointment_date', '<=', $windowEnd->copy()->startOfDay()->toDateString())
            ->get();

        $sent = 0;

        foreach ($candidates as $candidate) {
            $startsAt = $candidate->startsAt();

            if ($startsAt->lte($now) || $startsAt->gt($windowEnd)) {
                continue;
            }

            $claimed = DB::transaction(function () use ($candidate, $now): ?Appointment {
                $locked = Appointment::query()
                    ->with(['customer', 'barber.user', 'services'])
                    ->lockForUpdate()
                    ->find($candidate->id);

                if (! $locked || $locked->reminded_at !== null || $locked->status !== AppointmentStatus::Confirmed) {
                    return null;
                }

                $locked->update(['reminded_at' => $now]);

                return $locked;
            });

            if ($claimed) {
                $this->sendReminder($claimed);
                $sent++;
            }
        }

        return $sent;
    }
}
