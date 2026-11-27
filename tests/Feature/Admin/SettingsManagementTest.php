<?php

namespace Tests\Feature\Admin;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_the_shop_settings(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('SETTINGS');

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), [
                'shop_name' => 'BarberSync Manila',
                'open_time' => '08:30',
                'close_time' => '20:00',
                'slot_minutes' => '45',
                'cancel_cutoff_hours' => '4',
                'auto_confirm' => '1',
            ])
            ->assertRedirect(route('admin.settings.index'));

        $this->assertSame('BarberSync Manila', Setting::get('shop_name'));
        $this->assertSame('08:30', Setting::get('open_time'));
        $this->assertSame('20:00', Setting::get('close_time'));
        $this->assertSame(45, Setting::integer('slot_minutes'));
        $this->assertSame(4, Setting::integer('cancel_cutoff_hours'));
        $this->assertTrue(Setting::boolean('auto_confirm'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'settings.updated']);
    }

    public function test_closing_time_must_be_after_opening_time(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), [
                'shop_name' => 'BarberSync',
                'open_time' => '19:00',
                'close_time' => '09:00',
                'slot_minutes' => '30',
                'cancel_cutoff_hours' => '2',
                'auto_confirm' => '0',
            ])
            ->assertSessionHasErrors('close_time');

        $this->assertNull(Setting::get('shop_name'));
    }

    public function test_staff_cannot_change_settings(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('admin.settings.index'))->assertForbidden();
        $this->actingAs($staff)->put(route('admin.settings.update'), [])->assertForbidden();
    }
}
