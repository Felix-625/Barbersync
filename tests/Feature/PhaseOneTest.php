<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseOneTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_screens_are_available(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('FRESH CUTS')
            ->assertSee('ZERO WAIT');

        $this->get('/services')->assertOk();
        $this->get('/book')->assertOk();
        $this->get('/styleguide')->assertOk();
    }

    public function test_registered_customers_see_their_home(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertOk()
            ->assertSee('NOTHING BOOKED YET');
    }

    public function test_management_roles_are_redirected_away_from_the_customer_home(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/')
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs(User::factory()->barber()->create())
            ->get('/')
            ->assertRedirect(route('admin.appointments.index'));
    }

    public function test_admin_seeder_creates_an_active_owner(): void
    {
        $this->seed(AdminUserSeeder::class);

        $admin = User::query()->where('email', 'admin@barbersync.test')->firstOrFail();

        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertSame('09170000001', $admin->phone);

        $this->post('/login', [
            'login' => 'admin@barbersync.test',
            'password' => 'ChangeMe123!',
        ]);

        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_seeder_is_idempotent(): void
    {
        $this->seed(AdminUserSeeder::class);
        $this->seed(AdminUserSeeder::class);

        $this->assertSame(1, User::query()->where('email', 'admin@barbersync.test')->count());
    }
}
