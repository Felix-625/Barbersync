<?php

namespace Tests\Feature\Admin;

use App\Models\Barber;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminScreensTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_phase_three_screen_renders_for_the_owner(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@barbersync.test')->firstOrFail();
        $customer = User::query()->where('email', 'juan.santos@barbersync.test')->firstOrFail();
        $service = Service::query()->firstOrFail();
        $barber = Barber::query()->firstOrFail();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('DASHBOARD');

        $this->actingAs($admin)->get(route('admin.services.index'))->assertOk()->assertSee('SERVICES');
        $this->actingAs($admin)->get(route('admin.services.create'))->assertOk()->assertSee('NEW SERVICE');
        $this->actingAs($admin)->get(route('admin.services.edit', $service))->assertOk()->assertSee('EDIT SERVICE');

        $this->actingAs($admin)->get(route('admin.barbers.index'))->assertOk()->assertSee('BARBERS');
        $this->actingAs($admin)->get(route('admin.barbers.create'))->assertOk()->assertSee('NEW BARBER');
        $this->actingAs($admin)->get(route('admin.barbers.edit', $barber))->assertOk()->assertSee('EDIT BARBER');

        $this->actingAs($admin)->get(route('admin.customers.index'))->assertOk()->assertSee('CUSTOMERS');
        $this->actingAs($admin)->get(route('admin.customers.show', $customer))->assertOk()->assertSee($customer->name);

        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee('USERS & ROLES');
        $this->actingAs($admin)->get(route('admin.users.create'))->assertOk()->assertSee('NEW TEAM ACCOUNT');
        $this->actingAs($admin)->get(route('admin.users.edit', $admin))->assertOk()->assertSee('EDIT ACCOUNT');

        $this->actingAs($admin)->get(route('admin.settings.index'))->assertOk()->assertSee('SETTINGS');
        $this->actingAs($admin)->get(route('admin.search.index', ['q' => 'Juan']))->assertOk()->assertSee('Juan Santos');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('scheduled for Phase');
    }
}
