<?php

namespace App\Mail;

use App\Models\Appointment;
use App\Models\Setting;
use App\Support\Time;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AppointmentReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $shopName;

    public function __construct(public readonly Appointment $appointment)
    {
        $this->appointment->loadMissing(['customer', 'barber.user', 'services']);
        $this->shopName = Setting::get('shop_name', 'BarberSync');
    }

    public function envelope(): Envelope
    {
        $time = Time::display($this->appointment->start_time);

        return new Envelope(
            subject: "Appointment Reminder — {$this->shopName} at {$time}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.appointment-reminder',
        );
    }
}
