<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_receptionist_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Desk Staff',
                'email' => 'desk@barbersync.test',
                'phone' => '09175550000',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => 'staff',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.users.index'));

        $staff = User::query()->where('email', 'desk@barbersync.test')->firstOrFail();

        $this->assertSame(UserRole::Staff, $staff->role);
        $this->assertTrue($staff->is_active);
        $this->assertTrue(Hash::check('password123', $staff->password));
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.created']);
    }

    public function test_users_screen_only_creates_owner_or_receptionist_accounts(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Sneaky Customer',
                'email' => 'sneaky@barbersync.test',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => 'customer',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'sneaky@barbersync.test']);
    }

    public function test_the_primary_owner_cannot_be_deactivated_or_demoted(): void
    {
        $owner = User::factory()->admin()->create(['name' => 'Owner']);

        $this->actingAs($owner)
            ->patch(route('admin.users.toggle', $owner))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrors('user');

        $this->assertTrue($owner->refresh()->is_active);

        $this->actingAs($owner)
            ->put(route('admin.users.update', $owner), [
                'name' => 'Owner',
                'email' => $owner->email,
                'phone' => null,
                'password' => '',
                'password_confirmation' => '',
                'role' => 'staff',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('role');

        $this->assertSame(UserRole::Admin, $owner->refresh()->role);
    }

    public function test_another_owner_can_be_deactivated_when_one_owner_remains(): void
    {
        $owner = User::factory()->admin()->create(['name' => 'Primary Owner']);
        $secondOwner = User::factory()->admin()->create(['name' => 'Second Owner']);

        $this->actingAs($owner)
            ->patch(route('admin.users.toggle', $secondOwner))
            ->assertRedirect(route('admin.users.index'));

        $this->assertTrue($owner->refresh()->is_active);
        $this->assertFalse($secondOwner->refresh()->is_active);
    }

    public function test_staff_cannot_open_user_management(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.users.create'))->assertForbidden();
    }
}
