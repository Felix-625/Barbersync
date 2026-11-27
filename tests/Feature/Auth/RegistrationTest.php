<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')->assertOk();
    }

    public function test_new_users_register_as_customers(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();

        $user = User::query()->where('email', 'test@example.com')->firstOrFail();

        $this->assertSame(UserRole::Customer, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertNull($user->phone);

        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_registration_cannot_choose_a_privileged_role(): void
    {
        $this->post('/register', [
            'name' => 'Sneaky User',
            'email' => 'sneaky@example.com',
            'phone' => '0917 123 4567',
            'role' => 'admin',
            'is_active' => false,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $user = User::query()->where('email', 'sneaky@example.com')->firstOrFail();

        $this->assertSame(UserRole::Customer, $user->role);
        $this->assertTrue($user->is_active);
    }

    public function test_mobile_numbers_are_normalised_and_stored_as_digits(): void
    {
        $this->post('/register', [
            'name' => 'Phone User',
            'email' => 'phone@example.com',
            'phone' => '+63 917 123 4567',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'phone@example.com',
            'phone' => '09171234567',
        ]);
    }

    public function test_mobile_numbers_must_be_unique(): void
    {
        User::factory()->create(['phone' => '09171234567']);

        $response = $this->from('/register')->post('/register', [
            'name' => 'Phone User',
            'email' => 'phone@example.com',
            'phone' => '09171234567',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors('phone');
        $this->assertGuest();
    }

    public function test_invalid_mobile_numbers_are_rejected(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Phone User',
            'email' => 'phone@example.com',
            'phone' => '12345',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors('phone');
    }
}
