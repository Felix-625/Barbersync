<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/admin/appointments')->assertRedirect(route('login'));
        $this->get('/my-appointments')->assertRedirect(route('login'));
    }

    public function test_customers_can_not_open_management_pages(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)->get('/admin')->assertForbidden();
        $this->actingAs($customer)->get('/admin/appointments')->assertForbidden();
        $this->actingAs($customer)->get('/admin/customers')->assertForbidden();
    }

    public function test_only_customers_can_open_my_appointments(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/my-appointments')
            ->assertOk();

        $this->actingAs(User::factory()->staff()->create())
            ->get('/my-appointments')
            ->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->get('/my-appointments')
            ->assertForbidden();
    }

    public function test_staff_can_open_their_modules_only(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get('/admin')->assertOk();
        $this->actingAs($staff)->get('/admin/appointments')->assertOk();
        $this->actingAs($staff)->get('/admin/customers')->assertOk();
        $this->actingAs($staff)->get('/admin/payments')->assertOk();
        $this->actingAs($staff)->get('/admin/inventory')->assertOk();

        $this->actingAs($staff)->get('/admin/barbers')->assertForbidden();
        $this->actingAs($staff)->get('/admin/services')->assertForbidden();
        $this->actingAs($staff)->get('/admin/reports')->assertForbidden();
        $this->actingAs($staff)->get('/admin/users')->assertForbidden();
        $this->actingAs($staff)->get('/admin/settings')->assertForbidden();
    }

    public function test_barbers_only_see_the_appointments_screen(): void
    {
        $barber = User::factory()->barber()->create();

        $response = $this->actingAs($barber)->get('/admin/appointments');

        $response
            ->assertOk()
            ->assertSee('APPOINTMENTS')
            ->assertDontSee('Users &amp; Roles', false)
            ->assertDontSee('Settings');

        $this->actingAs($barber)->get('/admin')->assertForbidden();
        $this->actingAs($barber)->get('/admin/payments')->assertForbidden();
        $this->actingAs($barber)->get('/admin/settings')->assertForbidden();
    }

    public function test_only_the_owner_can_open_owner_modules(): void
    {
        $admin = User::factory()->admin()->create();

        foreach ([
            'admin.dashboard',
            'admin.appointments.index',
            'admin.barbers.index',
            'admin.services.index',
            'admin.customers.index',
            'admin.payments.index',
            'admin.products.index',
            'admin.reports.index',
            'admin.users.index',
            'admin.settings.index',
            'admin.search.index',
        ] as $name) {
            $this->actingAs($admin)->get(route($name))->assertOk();
        }
    }

    public function test_deactivated_sessions_are_ended(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_deactivated_sessions_are_ended_even_on_public_pages(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_staff_sidebar_hides_owner_only_links(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Payments')
            ->assertDontSee('Users &amp; Roles', false)
            ->assertDontSee('Settings');
    }
}
