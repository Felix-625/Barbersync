<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admins_cannot_access_audit_logs(): void
    {
        $staff = User::factory()->staff()->create();
        $barber = User::factory()->barber()->create();
        $customer = User::factory()->customer()->create();

        $this->actingAs($staff)->get(route('admin.audit-logs.index'))->assertForbidden();
        $this->actingAs($barber)->get(route('admin.audit-logs.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.audit-logs.index'))->assertForbidden();
    }

    public function test_admin_can_view_audit_logs(): void
    {
        $admin = User::factory()->admin()->create();

        AuditLog::query()->create([
            'user_id' => $admin->id,
            'action' => 'inventory.stock_adjusted',
            'details' => ['product' => 'Pomade', 'old_qty' => 10, 'new_qty' => 15],
            'created_at' => now(),
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.audit-logs.index'));

        $response->assertOk()
            ->assertSee('AUDIT LOGS')
            ->assertSee('inventory.stock_adjusted')
            ->assertSee('Pomade');
    }

    public function test_can_filter_audit_logs_by_action_and_search(): void
    {
        $admin = User::factory()->admin()->create();

        AuditLog::query()->create([
            'user_id' => $admin->id,
            'action' => 'appointment.confirmed',
            'details' => ['appointment_id' => 101],
            'created_at' => now(),
        ]);

        AuditLog::query()->create([
            'user_id' => $admin->id,
            'action' => 'payment.recorded',
            'details' => ['amount' => 500],
            'created_at' => now(),
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.audit-logs.index', ['action' => 'appointment.confirmed']));

        $response->assertOk()
            ->assertSee('appointment.confirmed')
            ->assertDontSee('amount: 500');

        $searchResponse = $this->actingAs($admin)
            ->get(route('admin.audit-logs.index', ['q' => 'payment.recorded']));

        $searchResponse->assertOk()
            ->assertSee('amount: 500')
            ->assertDontSee('appointment_id: 101');
    }
}
