<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_customers_can_sign_in_with_a_local_mobile_number(): void
    {
        $user = User::factory()->create(['phone' => '09171234567']);

        $this->post('/login', [
            'login' => '0917 123 4567',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_customers_can_sign_in_with_an_international_prefix(): void
    {
        $user = User::factory()->create(['phone' => '09171234567']);

        $this->post('/login', [
            'login' => '+63 917 123 4567',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_customers_can_sign_in_without_the_leading_zero(): void
    {
        $user = User::factory()->create(['phone' => '09171234567']);

        $this->post('/login', [
            'login' => '9171234567',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_unknown_numbers_do_not_authenticate(): void
    {
        User::factory()->create(['phone' => '09171234567']);

        $this->post('/login', [
            'login' => '09170000000',
            'password' => 'password',
        ]);

        $this->assertGuest();
    }

    public function test_non_email_non_phone_identifiers_do_not_authenticate(): void
    {
        User::factory()->create(['phone' => null]);

        $this->post('/login', [
            'login' => 'not-a-phone',
            'password' => 'password',
        ]);

        $this->assertGuest();
    }
}
