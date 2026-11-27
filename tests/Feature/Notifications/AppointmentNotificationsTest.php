<?php

namespace Tests\Feature\Notifications;

use App\Contracts\SmsSender;
use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Mail\AppointmentConfirmedMail;
use App\Mail\AppointmentReminderMail;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingService;
use App\Services\Sms\LogSmsSender;
use App\Services\Sms\SemaphoreSmsSender;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AppointmentNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_sms_sender_defaults_to_log_driver_and_switches_to_semaphore(): void
    {
        config(['services.sms.driver' => 'log']);
        $this->assertInstanceOf(LogSmsSender::class, app(SmsSender::class));

        config(['services.sms.driver' => 'semaphore']);
        $this->assertInstanceOf(SemaphoreSmsSender::class, app(SmsSender::class));
    }

    public function test_log_sms_sender_writes_to_log(): void
    {
        Log::shouldReceive('info')
            ->once()
            ->withArgs(function (string $message, array $context): bool {
                return str_contains($message, '[SMS]')
                    && $context['to'] === '09171234567'
                    && str_contains($context['message'], 'Hello');
            });

        app(LogSmsSender::class)->send('09171234567', 'Hello');
    }

    public function test_semaphore_sms_sender_posts_to_semaphore_api(): void
    {
        Http::fake([
            'https://api.semaphore.co/api/v4/messages' => Http::response(['message_id' => 123], 200),
        ]);

        config([
            'services.sms.driver' => 'semaphore',
            'services.semaphore.api_key' => 'test-secret-key',
            'services.semaphore.sender_name' => 'BarberSync',
        ]);

        app(SmsSender::class)->send('09171234567', 'Confirmed!');

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://api.semaphore.co/api/v4/messages'
                && $request['apikey'] === 'test-secret-key'
                && $request['number'] === '09171234567'
                && $request['message'] === 'Confirmed!'
                && $request['sendername'] === 'BarberSync';
        });
    }

    public function test_confirming_pending_appointment_sends_confirmation_email_and_sms(): void
    {
        Mail::fake();

        $sentSms = [];
        $this->app->instance(SmsSender::class, new class($sentSms) implements SmsSender {
            public function __construct(public array &$sent) {}

            public function send(string $to, string $message): void
            {
                $this->sent[] = ['to' => $to, 'message' => $message];
            }
        });

        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
        $customer = User::query()->where('role', UserRole::Customer)->whereNotNull('phone')->firstOrFail();
        $barber = Barber::query()->firstOrFail();
        $service = Service::query()->firstOrFail();

        $appointment = Appointment::query()->create([
            'customer_id' => $customer->id,
            'barber_id' => $barber->id,
            'appointment_date' => today()->addDays(2),
            'start_time' => '14:00',
            'end_time' => '14:30',
            'source' => AppointmentSource::Online,
            'status' => AppointmentStatus::Pending,
        ]);
        $appointment->services()->attach($service->id, ['price' => $service->price]);

        $this->actingAs($admin)
            ->patch(route('admin.appointments.status', $appointment), [
                'status' => AppointmentStatus::Confirmed->value,
            ])
            ->assertSessionHas('success');

        Mail::assertSent(AppointmentConfirmedMail::class, function (AppointmentConfirmedMail $mail) use ($customer): bool {
            return $mail->hasTo($customer->email);
        });

        $this->assertCount(1, $sentSms);
        $this->assertEquals($customer->phone, $sentSms[0]['to']);
        $this->assertStringContainsString('confirmed', strtolower($sentSms[0]['message']));
    }

    public function test_auto_confirm_online_booking_sends_confirmation_immediately(): void
    {
        Mail::fake();

        $sentSms = [];
        $this->app->instance(SmsSender::class, new class($sentSms) implements SmsSender {
            public function __construct(public array &$sent) {}

            public function send(string $to, string $message): void
            {
                $this->sent[] = ['to' => $to, 'message' => $message];
            }
        });

        Setting::query()->updateOrCreate(['key' => 'auto_confirm'], ['value' => '1']);

        $customer = User::query()->where('role', UserRole::Customer)->whereNotNull('phone')->firstOrFail();
        $barber = Barber::query()->firstOrFail();
        $service = Service::query()->firstOrFail();

        // Pick a weekday when barber works
        $date = today()->addDays(2);
        if ($date->dayOfWeek === Carbon::SUNDAY) {
            $date = $date->addDay();
        }

        $appointment = app(BookingService::class)->book(
            $customer,
            $service,
            $barber,
            $date->toDateString(),
            '14:00',
        );

        $this->assertEquals(AppointmentStatus::Confirmed, $appointment->status);

        Mail::assertSent(AppointmentConfirmedMail::class, fn ($mail) => $mail->hasTo($customer->email));
        $this->assertCount(1, $sentSms);
        $this->assertEquals($customer->phone, $sentSms[0]['to']);
    }

    public function test_pending_online_booking_does_not_send_confirmation(): void
    {
        Mail::fake();

        Setting::query()->updateOrCreate(['key' => 'auto_confirm'], ['value' => '0']);

        $customer = User::query()->where('role', UserRole::Customer)->firstOrFail();
        $barber = Barber::query()->firstOrFail();
        $service = Service::query()->firstOrFail();

        $date = today()->addDays(2);
        if ($date->dayOfWeek === Carbon::SUNDAY) {
            $date = $date->addDay();
        }

        $appointment = app(BookingService::class)->book(
            $customer,
            $service,
            $barber,
            $date->toDateString(),
            '15:00',
        );

        $this->assertEquals(AppointmentStatus::Pending, $appointment->status);
        Mail::assertNothingSent();
    }

    public function test_reminder_command_sends_once_for_confirmed_appointments_about_two_hours_before(): void
    {
        Mail::fake();

        $sentSms = [];
        $this->app->instance(SmsSender::class, new class($sentSms) implements SmsSender {
            public function __construct(public array &$sent) {}

            public function send(string $to, string $message): void
            {
                $this->sent[] = ['to' => $to, 'message' => $message];
            }
        });

        Carbon::setTestNow(Carbon::parse('2026-11-27 10:00:00', 'Asia/Manila'));

        $customer = User::query()->where('role', UserRole::Customer)->whereNotNull('phone')->firstOrFail();
        $barber = Barber::query()->firstOrFail();
        $service = Service::query()->firstOrFail();

        // Mark any seeded appointments as already reminded so we control exact candidates
        Appointment::query()->update(['reminded_at' => now()]);

        // 1. Confirmed appointment in 2 hours (12:00) -> SHOULD remind
        $due = Appointment::query()->create([
            'customer_id' => $customer->id,
            'barber_id' => $barber->id,
            'appointment_date' => today(),
            'start_time' => '12:00',
            'end_time' => '12:30',
            'source' => AppointmentSource::Online,
            'status' => AppointmentStatus::Confirmed,
        ]);
        $due->services()->attach($service->id, ['price' => $service->price]);

        // 2. Confirmed appointment in 4 hours (14:00) -> TOO EARLY
        $later = Appointment::query()->create([
            'customer_id' => $customer->id,
            'barber_id' => $barber->id,
            'appointment_date' => today(),
            'start_time' => '14:00',
            'end_time' => '14:30',
            'source' => AppointmentSource::Online,
            'status' => AppointmentStatus::Confirmed,
        ]);
        $later->services()->attach($service->id, ['price' => $service->price]);

        // 3. Pending appointment in 2 hours (12:00 on another barber) -> NOT confirmed
        $barber2 = Barber::query()->where('id', '!=', $barber->id)->firstOrFail();
        $pending = Appointment::query()->create([
            'customer_id' => $customer->id,
            'barber_id' => $barber2->id,
            'appointment_date' => today(),
            'start_time' => '12:00',
            'end_time' => '12:30',
            'source' => AppointmentSource::Online,
            'status' => AppointmentStatus::Pending,
        ]);
        $pending->services()->attach($service->id, ['price' => $service->price]);

        // First run: sends 1 reminder
        $this->artisan('appointments:send-reminders')
            ->expectsOutputToContain('Sent 1 appointment reminder(s).')
            ->assertSuccessful();

        Mail::assertSent(AppointmentReminderMail::class, 1);
        Mail::assertSent(AppointmentReminderMail::class, fn ($mail) => $mail->appointment->id === $due->id);
        $this->assertCount(1, $sentSms);
        $this->assertNotNull($due->fresh()->reminded_at);
        $this->assertNull($later->fresh()->reminded_at);
        $this->assertNull($pending->fresh()->reminded_at);

        // Second run: does NOT duplicate
        $this->artisan('appointments:send-reminders')
            ->expectsOutputToContain('Sent 0 appointment reminder(s).')
            ->assertSuccessful();

        Mail::assertSent(AppointmentReminderMail::class, 1);
        $this->assertCount(1, $sentSms);

        Carbon::setTestNow();
    }
}
