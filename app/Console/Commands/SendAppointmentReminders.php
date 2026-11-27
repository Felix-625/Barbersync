<?php

namespace App\Console\Commands;

use App\Services\AppointmentNotificationService;
use Illuminate\Console\Command;

class SendAppointmentReminders extends Command
{
    protected $signature = 'appointments:send-reminders';

    protected $description = 'Send email and SMS reminders for confirmed appointments starting in about 2 hours';

    public function handle(AppointmentNotificationService $notifications): int
    {
        $sent = $notifications->sendDueReminders();

        $this->info("Sent {$sent} appointment reminder(s).");

        return self::SUCCESS;
    }
}
