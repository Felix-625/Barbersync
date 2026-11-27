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

class AvailabilityTest extends TestCase
{
    use RefreshDatabase;

    private Service $service;

    private Barber $barber;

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
    }

    public function test_slots_follow_shop_hours_and_the_service_duration(): void
    {
        $availability = app(AvailabilityService::class);

        $slots = $availability->slots($this->service, $this->barber, '2026-11-30');

        $this->assertCount(20, $slots);
        $this->assertSame('09:00', $slots[0]['start']);
        $this->assertSame('09:30', $slots[0]['end']);
        $this->assertSame('9:00 AM', $slots[0]['label']);
        $this->assertTrue($slots[0]['available']);
        $this->assertSame('18:30', $slots[19]['start']);
        $this->assertSame('19:00', $slots[19]['end']);

        $this->service->update(['duration_minutes' => 60]);

        $longSlots = $availability->slots($this->service->refresh(), $this->barber, '2026-11-30');

        $this->assertCount(19, $longSlots);
        $this->assertSame('09:00', $longSlots[0]['start']);
        $this->assertSame('18:00', $longSlots[18]['start']);
        $this->assertSame('19:00', $longSlots[18]['end']);
    }

    public function test_a_saved_break_removes_the_slots_it_covers(): void
    {
        $this->barber->breaks()->create([
            'day_of_week' => 1,
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
        ]);

        $slots = collect(app(AvailabilityService::class)->slots($this->service, $this->barber->refresh(), '2026-11-30'))
            ->keyBy('start');

        $this->assertTrue($slots['09:30']['available']);
        $this->assertFalse($slots['10:00']['available']);
        $this->assertFalse($slots['10:30']['available']);
        $this->assertTrue($slots['11:00']['available']);
    }

    public function test_existing_appointments_block_overlapping_slots_but_cancelled_ones_do_not(): void
    {
        $appointment = Appointment::factory()
            ->for($this->barber)
            ->confirmed()
            ->create([
                'appointment_date' => '2026-11-30',
                'start_time' => '10:00:00',
                'end_time' => '10:30:00',
            ]);

        $availability = app(AvailabilityService::class);

        $slots = collect($availability->slots($this->service, $this->barber, '2026-11-30'))->keyBy('start');

        $this->assertTrue($slots['09:30']['available']);
        $this->assertFalse($slots['10:00']['available']);
        $this->assertTrue($slots['10:30']['available']);

        $appointment->update(['status' => AppointmentStatus::Cancelled]);

        $slots = collect($availability->slots($this->service, $this->barber->refresh(), '2026-11-30'))->keyBy('start');

        $this->assertTrue($slots['10:00']['available']);
    }

    public function test_a_barber_with_no_shift_that_day_has_no_slots(): void
    {
        $availability = app(AvailabilityService::class);

        // 2026-12-06 is a Sunday and no chair works Sundays in this fixture.
        $this->assertSame([], $availability->slots($this->service, $this->barber, '2026-12-06'));
    }

    public function test_any_barber_slots_stay_open_when_one_chair_is_free(): void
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

        $availability = app(AvailabilityService::class);
        $slot = collect($availability->slots($this->service, null, '2026-11-30'))->firstWhere('start', '09:00');

        $this->assertTrue($slot['available']);
        $this->assertSame($second->id, $slot['barber_id']);

        Appointment::factory()
            ->for($second)
            ->confirmed()
            ->create([
                'appointment_date' => '2026-11-30',
                'start_time' => '09:00:00',
                'end_time' => '09:30:00',
            ]);

        $slot = collect($availability->slots($this->service, null, '2026-11-30'))->firstWhere('start', '09:00');

        $this->assertFalse($slot['available']);
    }

    public function test_slots_that_already_passed_today_are_unavailable(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 12:15:00'));

        $slots = collect(app(AvailabilityService::class)->slots($this->service, $this->barber, '2026-11-30'))
            ->keyBy('start');

        $this->assertFalse($slots['12:00']['available']);
        $this->assertTrue($slots['12:30']['available']);
    }

    public function test_dates_outside_the_booking_horizon_return_no_slots(): void
    {
        $availability = app(AvailabilityService::class);

        $this->assertSame([], $availability->slots(
            $this->service,
            $this->barber,
            today()->addDays(AvailabilityService::HORIZON_DAYS)->toDateString(),
        ));

        // The last bookable week still returns slots (a Friday inside the horizon).
        $this->assertNotSame([], $availability->slots(
            $this->service,
            $this->barber,
            today()->addDays(AvailabilityService::HORIZON_DAYS - 3)->toDateString(),
        ));
    }

    public function test_inactive_barbers_and_accounts_are_not_bookable(): void
    {
        $availability = app(AvailabilityService::class);

        $this->barber->update(['is_active' => false]);
        $this->assertSame([], $availability->slots($this->service, $this->barber->refresh(), '2026-11-30'));

        $this->barber->update(['is_active' => true]);
        $this->barber->user->update(['is_active' => false]);
        $this->assertSame([], $availability->slots($this->service, $this->barber->refresh(), '2026-11-30'));
    }

    public function test_the_slot_endpoint_returns_the_grid_and_validates_the_service(): void
    {
        $this->getJson(route('booking.slots', [
            'service_id' => $this->service->id,
            'barber_id' => $this->barber->id,
            'date' => '2026-11-30',
        ]))
            ->assertOk()
            ->assertJsonCount(20, 'slots')
            ->assertJsonPath('slots.0.start', '09:00')
            ->assertJsonPath('slots.0.label', '9:00 AM')
            ->assertJsonPath('slots.0.available', true);

        $this->service->update(['is_active' => false]);

        $this->getJson(route('booking.slots', [
            'service_id' => $this->service->id,
            'date' => '2026-11-30',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('service_id');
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
