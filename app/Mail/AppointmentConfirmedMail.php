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

class AppointmentConfirmedMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $shopName;

    public int $cancelCutoffHours;

    public function __construct(public readonly Appointment $appointment)
    {
        $this->appointment->loadMissing(['customer', 'barber.user', 'services']);
        $this->shopName = Setting::get('shop_name', 'BarberSync');
        $this->cancelCutoffHours = Setting::integer('cancel_cutoff_hours', 2);
    }

    public function envelope(): Envelope
    {
        $date = $this->appointment->appointment_date->format('M j, Y');
        $time = Time::display($this->appointment->start_time);

        return new Envelope(
            subject: "Booking Confirmed — {$this->shopName} ({$date} at {$time})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.appointment-confirmed',
        );
    }
}
