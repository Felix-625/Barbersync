<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Appointment Reminder</title>
</head>
<body style="margin:0;padding:24px;background:#EDEDED;font-family:Arial,Helvetica,sans-serif;color:#000000;">
    <div style="max-width:560px;margin:0 auto;background:#FFFFFF;border-radius:16px;border:1px solid #E3E0D0;padding:32px;">
        <p style="margin:0 0 8px;font-size:11px;letter-spacing:0.16em;text-transform:uppercase;color:#7A7A7A;">
            {{ $shopName }}
        </p>
        <h1 style="margin:0 0 16px;font-size:24px;letter-spacing:0.02em;text-transform:uppercase;">
            Appointment Reminder
        </h1>
        <p style="margin:0 0 20px;font-size:14px;line-height:1.6;">
            Hi {{ $appointment->customerName() }}, this is a friendly reminder that your appointment is coming up soon.
        </p>

        <div style="background:#E6E2D1;border-radius:12px;padding:16px 20px;margin-bottom:20px;font-size:14px;line-height:1.7;">
            <div><strong>Service:</strong> {{ $appointment->serviceNames() }}</div>
            <div><strong>Barber:</strong> {{ $appointment->barber?->user?->name ?? 'Assigned Barber' }}</div>
            <div><strong>Date:</strong> {{ $appointment->appointment_date->format('l, F j, Y') }}</div>
            <div><strong>Time:</strong> {{ \App\Support\Time::display($appointment->start_time) }}</div>
        </div>

        <p style="margin:0;font-size:12px;color:#7A7A7A;">
            Please arrive a few minutes early. See you soon!
        </p>
    </div>
</body>
</html>
