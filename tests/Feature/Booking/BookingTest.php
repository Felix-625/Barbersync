<?php

namespace Tests\Feature\Booking;

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BookingTest extends TestCase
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

    public function test_a_customer_can_book_an_available_slot(): void
    {
        $this->actingAs($this->customer)
            ->post(route('booking.store'), $this->payload())
            ->assertRedirect(route('customer.appointments.index'));

        $appointment = Appointment::query()->firstOrFail();

        $this->assertSame($this->customer->id, $appointment->customer_id);
        $this->assertSame($this->barber->id, $appointment->barber_id);
        $this->assertSame(AppointmentStatus::Pending, $appointment->status);
        $this->assertSame(AppointmentSource::Online, $appointment->source);
        $this->assertStringStartsWith('09:30', (string) $appointment->end_time);
        $this->assertSame('Low fade, scissor cut on top', $appointment->notes);
        $this->assertSame('150.00', $appointment->services->first()->pivot->price);
        $this->assertDatabaseHas('audit_logs', ['action' => 'appointment.booked']);
    }

    public function test_auto_confirm_creates_a_confirmed_booking(): void
    {
        Setting::set('auto_confirm', 1);

        $this->actingAs($this->customer)
            ->post(route('booking.store'), $this->payload())
            ->assertRedirect(route('customer.appointments.index'));

        $this->assertSame(AppointmentStatus::Confirmed, Appointment::query()->firstOrFail()->status);
    }

    public function test_any_barber_books_the_first_free_chair(): void
    {
        $second = $this->makeBarber();

        Appointment::factory()
            ->for($this->barber)
            ->confirmed()
            ->create([
                'appointment_date' => '2026-11-30',
                'start_time' => '09:00:00',
                'end_time' => '09:30:00',
            ]);

        $this->actingAs($this->customer)
            ->post(route('booking.store'), $this->payload(['barber_id' => null]))
            ->assertRedirect(route('customer.appointments.index'));

        $this->assertSame($second->id, Appointment::query()->latest('id')->firstOrFail()->barber_id);
    }

    public function test_a_double_booking_is_rejected_and_only_one_appointment_exists(): void
    {
        $this->service->update(['duration_minutes' => 60]);

        $this->actingAs($this->customer)
            ->post(route('booking.store'), $this->payload(['start_time' => '09:00']))
            ->assertRedirect(route('customer.appointments.index'));

        $this->actingAs($this->customer)
            ->post(route('booking.store'), $this->payload(['start_time' => '09:30']))
            ->assertSessionHasErrors('start_time');

        $this->assertSame(1, Appointment::query()->count());
    }

    public function test_a_slot_outside_the_barbers_shift_is_rejected(): void
    {
        $barber = $this->makeBarber('10:00:00', '18:00:00');

        $this->actingAs($this->customer)
            ->post(route('booking.store'), $this->payload(['barber_id' => $barber->id, 'start_time' => '09:00']))
            ->assertSessionHasErrors('start_time');

        $this->assertSame(0, Appointment::query()->count());
    }

    public function test_guests_cannot_confirm_a_booking(): void
    {
        $this->post(route('booking.store'), $this->payload())
            ->assertRedirect(route('login'));

        $this->assertSame(0, Appointment::query()->count());
    }

    public function test_staff_and_barbers_cannot_book_as_customers(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->post(route('booking.store'), $this->payload())
            ->assertForbidden();

        $this->actingAs(User::factory()->barber()->create())
            ->post(route('booking.store'), $this->payload())
            ->assertForbidden();

        $this->assertSame(0, Appointment::query()->count());
    }

    public function test_booking_validation_rejects_inactive_services_and_bad_dates(): void
    {
        $inactive = Service::factory()->create(['is_active' => false]);

        $this->actingAs($this->customer)
            ->post(route('booking.store'), $this->payload(['service_id' => $inactive->id]))
            ->assertSessionHasErrors('service_id');

        $this->actingAs($this->customer)
            ->post(route('booking.store'), $this->payload(['appointment_date' => '2026-11-29']))
            ->assertSessionHasErrors('appointment_date');

        $this->actingAs($this->customer)
            ->post(route('booking.store'), $this->payload(['start_time' => '9am']))
            ->assertSessionHasErrors('start_time');

        $this->assertSame(0, Appointment::query()->count());
    }

    public function test_the_service_price_is_locked_on_the_appointment_line(): void
    {
        $this->actingAs($this->customer)
            ->post(route('booking.store'), $this->payload())
            ->assertRedirect(route('customer.appointments.index'));

        $this->service->update(['price' => 999]);

        $this->assertSame('150.00', Appointment::query()->firstOrFail()->services->first()->pivot->price);
    }

    public function test_the_booking_page_shows_live_services_and_barbers(): void
    {
        $this->get(route('booking.create'))
            ->assertOk()
            ->assertSee('CHOOSE A SERVICE')
            ->assertSee('Regular Haircut')
            ->assertSee($this->barber->user->name)
            ->assertSee('Sign in to confirm');

        $this->actingAs($this->customer)
            ->get(route('booking.create'))
            ->assertOk()
            ->assertSee('Confirm booking');

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('booking.create'))
            ->assertOk()
            ->assertSee('Management dashboard');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_replace([
            'service_id' => $this->service->id,
            'barber_id' => $this->barber->id,
            'appointment_date' => '2026-11-30',
            'start_time' => '09:00',
            'notes' => 'Low fade, scissor cut on top',
        ], $overrides);
    }

    private function makeBarber(string $start = '09:00:00', string $end = '19:00:00'): Barber
    {
        $user = User::factory()->barber()->create();
        $barber = Barber::factory()->for($user)->create(['is_active' => true]);

        foreach (range(1, 6) as $day) {
            $barber->schedules()->create([
                'day_of_week' => $day,
                'start_time' => $start,
                'end_time' => $end,
            ]);
        }

        return $barber;
    }
}
