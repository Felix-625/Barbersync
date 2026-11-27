<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Barber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BarberManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_barber_with_schedule_and_break(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.barbers.store'), $this->barberPayload())
            ->assertRedirect(route('admin.barbers.index'));

        $user = User::query()->where('email', 'new.barber@barbersync.test')->firstOrFail();
        $barber = $user->barber;

        $this->assertSame(UserRole::Barber, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertNotNull($barber);
        $this->assertSame('Fades & classic cuts', $barber->specialty);
        $this->assertSame('40.00', $barber->commission_rate);
        $this->assertSame(2, $barber->schedules()->count());
        $this->assertSame(1, $barber->breaks()->count());
        $this->assertDatabaseHas('barber_schedules', [
            'barber_id' => $barber->id,
            'day_of_week' => 1,
            'start_time' => '09:00:00',
            'end_time' => '19:00:00',
        ]);
        $this->assertDatabaseHas('barber_breaks', [
            'barber_id' => $barber->id,
            'day_of_week' => 1,
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
        ]);
    }

    public function test_schedule_and_break_validation_is_enforced(): void
    {
        $admin = User::factory()->admin()->create();

        $payload = $this->barberPayload();
        $payload['schedules'] = array_map(
            fn (array $row) => ['enabled' => '0', 'start_time' => $row['start_time'], 'end_time' => $row['end_time']],
            $payload['schedules'],
        );

        $this->actingAs($admin)
            ->post(route('admin.barbers.store'), $payload)
            ->assertSessionHasErrors('schedules');

        $this->assertDatabaseMissing('users', ['email' => 'new.barber@barbersync.test']);

        $payload = $this->barberPayload();
        $payload['breaks'] = [
            ['day_of_week' => '1', 'start_time' => '08:00', 'end_time' => '09:30'],
        ];

        $this->actingAs($admin)
            ->post(route('admin.barbers.store'), $payload)
            ->assertSessionHasErrors('breaks.0.start_time');

        $this->assertDatabaseMissing('users', ['email' => 'new.barber@barbersync.test']);
    }

    public function test_updating_a_barber_syncs_the_weekly_schedule(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->barber()->create(['name' => 'Mark']);
        $barber = Barber::factory()->for($user)->create();
        $barber->schedules()->create([
            'day_of_week' => 1,
            'start_time' => '09:00:00',
            'end_time' => '19:00:00',
        ]);

        $payload = $this->barberPayload([
            'name' => 'Mark',
            'email' => $user->email,
            'phone' => null,
            'password' => '',
            'password_confirmation' => '',
            'schedules' => [
                2 => ['enabled' => '1', 'start_time' => '10:00', 'end_time' => '18:00'],
                3 => ['enabled' => '1', 'start_time' => '10:00', 'end_time' => '18:00'],
            ],
            'breaks' => [],
        ]);

        $this->actingAs($admin)
            ->put(route('admin.barbers.update', $barber), $payload)
            ->assertRedirect(route('admin.barbers.index'));

        $barber->refresh()->load('schedules');

        $this->assertSame([2, 3], $barber->schedules->pluck('day_of_week')->all());
        $this->assertSame('10:00:00', $barber->schedules->first()->start_time);
        $this->assertSame('18:00:00', $barber->schedules->first()->end_time);
        $this->assertSame(0, $barber->breaks()->count());
    }

    public function test_toggling_a_barber_updates_the_barber_and_the_login_account(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->barber()->create();
        $barber = Barber::factory()->for($user)->create(['is_active' => true]);

        $this->actingAs($admin)
            ->patch(route('admin.barbers.toggle', $barber))
            ->assertRedirect(route('admin.barbers.index'));

        $this->assertFalse($barber->refresh()->is_active);
        $this->assertFalse($user->refresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'barber.toggled']);
    }

    public function test_staff_cannot_open_barber_management(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('admin.barbers.index'))->assertForbidden();
        $this->actingAs($staff)->post(route('admin.barbers.store'), [])->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function barberPayload(array $overrides = []): array
    {
        $schedules = [];

        foreach (range(0, 6) as $day) {
            $schedules[$day] = [
                'enabled' => '0',
                'start_time' => '09:00',
                'end_time' => '19:00',
            ];
        }

        $schedules[1] = ['enabled' => '1', 'start_time' => '09:00', 'end_time' => '19:00'];
        $schedules[6] = ['enabled' => '1', 'start_time' => '09:00', 'end_time' => '19:00'];

        return array_replace([
            'name' => 'New Barber',
            'email' => 'new.barber@barbersync.test',
            'phone' => '09171234567',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'specialty' => 'Fades & classic cuts',
            'commission_rate' => '40',
            'is_active' => '1',
            'schedules' => $schedules,
            'breaks' => [
                ['day_of_week' => '1', 'start_time' => '10:00', 'end_time' => '11:00'],
            ],
        ], $overrides);
    }
}
