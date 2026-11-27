<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_users_can_authenticate_using_their_email(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'login' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_email_login_is_case_insensitive(): void
    {
        $user = User::factory()->create(['email' => 'juan.santos@example.com']);

        $this->post('/login', [
            'login' => 'Juan.Santos@Example.com',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'login' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_deactivated_accounts_can_not_sign_in(): void
    {
        $user = User::factory()->inactive()->create();

        $response = $this->from('/login')->post('/login', [
            'login' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('login');
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_dashboard_sends_each_role_to_its_home(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/dashboard')
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs(User::factory()->staff()->create())
            ->get('/dashboard')
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs(User::factory()->barber()->create())
            ->get('/dashboard')
            ->assertRedirect(route('admin.appointments.index'));

        $this->actingAs(User::factory()->create())
            ->get('/dashboard')
            ->assertRedirect(route('home'));
    }

    public function test_role_home_routes_resolve_for_every_role(): void
    {
        foreach (UserRole::cases() as $role) {
            $this->assertTrue(Route::has($role->homeRoute()));
        }
    }
}
