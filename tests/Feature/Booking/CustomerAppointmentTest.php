<?php

namespace Tests\Feature\Booking;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Services\AvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CustomerAppointmentTest extends TestCase
{
    use RefreshDatabase;

    private Service $service;

    private Barber $barber;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-30 08:00:00'));

        Setting::set('open_time', '09:00');
        Setting::set('close_time', '19:00');
        Setting::set('slot_minutes', 30);
        Setting::set('cancel_cutoff_hours', 2);
        Setting::set('auto_confirm', 0);

        $this->service = Service::factory()->create([
            'name' => 'Regular Haircut',
            'price' => 150,
            'duration_minutes' => 30,
            'is_active' => true,
        ]);

        $this->barber = $this->makeBarber();
        $this->customer = User::factory()->create();
    }

    public function test_customers_see_upcoming_and_past_appointments(): void
    {
        $this->bookFor($this->customer, '2026-12-01', '10:00:00', '10:30:00', AppointmentStatus::Confirmed);
        $this->bookFor($this->customer, '2026-11-20', '14:00:00', '14:30:00', AppointmentStatus::Completed);

        $this->actingAs($this->customer)
            ->get(route('customer.appointments.index'))
            ->assertOk()
            ->assertSee('ON THE BOOK')
            ->assertSee('PAST VISITS')
            ->assertSee('Regular Haircut')
            ->assertSee('Confirmed')
            ->assertSee('Completed')
            ->assertSee('Cancel appointment');
    }

    public function test_a_customer_can_cancel_before_the_cutoff_and_frees_the_slot(): void
    {
        $appointment = $this->bookFor($this->customer, '2026-12-01', '10:00:00', '10:30:00');

        $this->actingAs($this->customer)
            ->from(route('customer.appointments.index'))
            ->patch(route('customer.appointments.cancel', $appointment))
            ->assertRedirect(route('customer.appointments.index'));

        $this->assertSame(AppointmentStatus::Cancelled, $appointment->refresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'appointment.cancelled']);

        $slot = collect(app(AvailabilityService::class)->slots($this->service, $this->barber, '2026-12-01'))
            ->firstWhere('start', '10:00');

        $this->assertTrue($slot['available']);
    }

    public function test_a_customer_cannot_cancel_inside_the_cutoff_window(): void
    {
        $appointment = $this->bookFor($this->customer, '2026-11-30', '09:00:00', '09:30:00');

        $this->actingAs($this->customer)
            ->from(route('customer.appointments.index'))
            ->patch(route('customer.appointments.cancel', $appointment))
            ->assertRedirect(route('customer.appointments.index'))
            ->assertSessionHas('error');

        $this->assertSame(AppointmentStatus::Confirmed, $appointment->refresh()->status);
    }

    public function test_completed_appointments_cannot_be_cancelled(): void
    {
        $appointment = $this->bookFor(
            $this->customer,
            '2026-11-20',
            '10:00:00',
            '10:30:00',
            AppointmentStatus::Completed,
        );

        $this->actingAs($this->customer)
            ->from(route('customer.appointments.index'))
            ->patch(route('customer.appointments.cancel', $appointment))
            ->assertRedirect(route('customer.appointments.index'))
            ->assertSessionHas('error');

        $this->assertSame(AppointmentStatus::Completed, $appointment->refresh()->status);
    }

    public function test_a_customer_cannot_cancel_another_customers_appointment(): void
    {
        $appointment = $this->bookFor(User::factory()->create(), '2026-12-01', '10:00:00', '10:30:00');

        $this->actingAs($this->customer)
            ->patch(route('customer.appointments.cancel', $appointment))
            ->assertForbidden();

        $this->assertSame(AppointmentStatus::Confirmed, $appointment->refresh()->status);
    }

    public function test_cancellation_is_limited_to_signed_in_customers(): void
    {
        $appointment = $this->bookFor($this->customer, '2026-12-01', '10:00:00', '10:30:00');

        $this->patch(route('customer.appointments.cancel', $appointment))
            ->assertRedirect(route('login'));

        $this->actingAs(User::factory()->staff()->create())
            ->patch(route('customer.appointments.cancel', $appointment))
            ->assertForbidden();

        $this->assertSame(AppointmentStatus::Confirmed, $appointment->refresh()->status);
    }

    public function test_the_page_closes_cancellation_inside_the_cutoff_window(): void
    {
        $this->bookFor($this->customer, '2026-11-30', '09:00:00', '09:30:00');

        $this->actingAs($this->customer)
            ->get(route('customer.appointments.index'))
            ->assertOk()
            ->assertSee('Cancellation closed')
            ->assertDontSee('Cancel appointment');
    }

    private function bookFor(
        User $customer,
        string $date,
        string $start,
        string $end,
        AppointmentStatus $status = AppointmentStatus::Confirmed,
    ): Appointment {
        $appointment = Appointment::factory()
            ->for($customer, 'customer')
            ->for($this->barber)
            ->create([
                'appointment_date' => $date,
                'start_time' => $start,
                'end_time' => $end,
                'status' => $status,
            ]);

        $appointment->services()->attach($this->service->id, ['price' => $this->service->price]);

        return $appointment->load(['barber.user', 'services', 'payment']);
    }

    private function makeBarber(): Barber
    {
        $user = User::factory()->barber()->create();
        $barber = Barber::factory()->for($user)->create(['is_active' => true]);

        foreach (range(1, 6) as $day) {
            $barber->schedules()->create([
                'day_of_week' => $day,
                'start_time' => '09:00:00',
                'end_time' => '19:00:00',
            ]);
        }

        return $barber;
    }
}
