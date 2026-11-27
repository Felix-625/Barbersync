<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_cannot_manage_services(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('admin.services.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.services.create'))->assertForbidden();
        $this->actingAs($staff)->post(route('admin.services.store'), [])->assertForbidden();
    }

    public function test_admin_can_create_edit_and_toggle_a_service(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.services.index'))
            ->assertOk()
            ->assertSee('SERVICES');

        $this->actingAs($admin)
            ->post(route('admin.services.store'), [
                'name' => 'Hot Towel Shave',
                'description' => 'A close shave with a hot towel finish.',
                'price' => '180',
                'duration_minutes' => '25',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.services.index'));

        $service = Service::query()->where('name', 'Hot Towel Shave')->firstOrFail();

        $this->assertSame('180.00', $service->price);
        $this->assertSame(25, $service->duration_minutes);
        $this->assertTrue($service->is_active);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'service.created',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.services.update', $service), [
                'name' => 'Hot Towel Shave',
                'description' => 'Updated copy.',
                'price' => '200',
                'duration_minutes' => '30',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.services.index'));

        $service->refresh();

        $this->assertSame('200.00', $service->price);
        $this->assertSame(30, $service->duration_minutes);
        $this->assertDatabaseHas('audit_logs', ['action' => 'service.updated']);

        $this->actingAs($admin)
            ->patch(route('admin.services.toggle', $service))
            ->assertRedirect(route('admin.services.index'));

        $this->assertFalse($service->refresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'service.toggled']);
    }

    public function test_service_validation_blocks_duplicate_names_and_bad_durations(): void
    {
        $admin = User::factory()->admin()->create();
        Service::factory()->create(['name' => 'Regular Haircut']);

        $this->actingAs($admin)
            ->post(route('admin.services.store'), [
                'name' => 'Regular Haircut',
                'price' => '-10',
                'duration_minutes' => '1',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors(['name', 'price', 'duration_minutes']);

        $this->assertDatabaseCount('services', 1);
        $this->assertSame(0, AuditLog::query()->where('action', 'service.created')->count());
    }
}
