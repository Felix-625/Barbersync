<?php

namespace Tests\Feature\Admin;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAndSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_search_customers_and_open_a_profile(): void
    {
        $staff = User::factory()->staff()->create();
        $customer = User::factory()->create([
            'name' => 'Juan Santos',
            'email' => 'juan.santos@barbersync.test',
            'phone' => '09170000101',
        ]);
        $service = Service::factory()->create(['name' => 'Regular Haircut', 'price' => 150]);
        $barber = Barber::factory()->create();
        $appointment = Appointment::factory()
            ->for($customer, 'customer')
            ->for($barber)
            ->completed()
            ->create();

        $appointment->services()->attach($service, ['price' => 150]);

        Payment::factory()->create([
            'appointment_id' => $appointment->id,
            'amount' => 150,
            'commission_amount' => 60,
            'recorded_by' => $staff->id,
        ]);

        $this->actingAs($staff)
            ->get(route('admin.customers.index', ['q' => 'JUAN']))
            ->assertOk()
            ->assertSee('Juan Santos')
            ->assertDontSee('NO CUSTOMERS FOUND');

        $this->actingAs($staff)
            ->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee('Juan Santos')
            ->assertSee('Regular Haircut')
            ->assertSee('₱150');
    }

    public function test_customer_profile_is_hidden_for_non_customer_records(): void
    {
        $staff = User::factory()->staff()->create();
        $barber = User::factory()->barber()->create();

        $this->actingAs($staff)
            ->get(route('admin.customers.show', $barber))
            ->assertNotFound();
    }

    public function test_global_search_finds_customers_appointments_and_receipts(): void
    {
        $staff = User::factory()->staff()->create();
        $customer = User::factory()->create([
            'name' => 'R. Dela Cruz',
            'email' => 'r.delacruz@barbersync.test',
        ]);
        $service = Service::factory()->create(['name' => 'Hair + Beard', 'price' => 230]);
        $barber = Barber::factory()->create();
        $appointment = Appointment::factory()
            ->for($customer, 'customer')
            ->for($barber)
            ->completed()
            ->create([
                'appointment_date' => '2026-11-26',
                'start_time' => '09:00:00',
                'end_time' => '10:00:00',
            ]);

        $appointment->services()->attach($service, ['price' => 230]);

        Payment::factory()->create([
            'appointment_id' => $appointment->id,
            'receipt_no' => 'BS-20261126-0001',
            'amount' => 230,
            'commission_amount' => 92,
            'recorded_by' => $staff->id,
        ]);

        $this->actingAs($staff)
            ->get(route('admin.search.index', ['q' => 'dela cruz']))
            ->assertOk()
            ->assertSee('R. Dela Cruz');

        $this->actingAs($staff)
            ->get(route('admin.search.index', ['q' => 'Hair + Beard']))
            ->assertOk()
            ->assertSee('MATCHING BOOKINGS')
            ->assertSee('Hair + Beard');

        $this->actingAs($staff)
            ->get(route('admin.search.index', ['q' => 'BS-20261126']))
            ->assertOk()
            ->assertSee('MATCHING PAYMENTS')
            ->assertSee('BS-20261126-0001');

        $this->actingAs($staff)
            ->get(route('admin.search.index', ['q' => '2026-11-26']))
            ->assertOk()
            ->assertSee('MATCHING BOOKINGS');
    }

    public function test_global_search_shows_an_instruction_state_without_a_query(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)
            ->get(route('admin.search.index'))
            ->assertOk()
            ->assertSee('SEARCH THE SHOP')
            ->assertSee('What is searched');
    }

    public function test_barbers_cannot_use_the_management_search_or_customer_book(): void
    {
        $barber = User::factory()->barber()->create();

        $this->actingAs($barber)->get(route('admin.search.index'))->assertForbidden();
        $this->actingAs($barber)->get(route('admin.customers.index'))->assertForbidden();
    }
}
