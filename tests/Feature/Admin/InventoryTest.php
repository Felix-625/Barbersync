<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_barbers_and_customers_cannot_access_inventory(): void
    {
        $barber = User::factory()->barber()->create();
        $customer = User::factory()->customer()->create();

        $this->actingAs($barber)->get(route('admin.products.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.products.index'))->assertForbidden();
    }

    public function test_admin_and_staff_can_view_inventory(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();

        Product::factory()->create([
            'name' => 'Pomade Classic',
            'price' => 450,
            'stock_qty' => 10,
            'reorder_level' => 5,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('INVENTORY')
            ->assertSee('Pomade Classic');

        $this->actingAs($staff)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('INVENTORY')
            ->assertSee('Pomade Classic');
    }

    public function test_can_create_a_new_product_and_logs_audit(): void
    {
        $staff = User::factory()->staff()->create();

        $response = $this->actingAs($staff)
            ->post(route('admin.products.store'), [
                'name' => 'Beard Butter 80g',
                'price' => 350.50,
                'stock_qty' => 20,
                'reorder_level' => 4,
            ]);

        $response->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'name' => 'Beard Butter 80g',
            'price' => 350.50,
            'stock_qty' => 20,
            'reorder_level' => 4,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $staff->id,
            'action' => 'inventory.product_created',
        ]);
    }

    public function test_can_update_product_and_logs_audit(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create([
            'name' => 'Old Balm',
            'price' => 200,
            'stock_qty' => 15,
            'reorder_level' => 3,
        ]);

        $response = $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'name' => 'Updated Balm Deluxe',
                'price' => 280,
                'stock_qty' => 15,
                'reorder_level' => 5,
            ]);

        $response->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Updated Balm Deluxe',
            'price' => 280.00,
            'reorder_level' => 5,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'inventory.product_updated',
        ]);
    }

    public function test_can_adjust_stock_up_and_down_with_reason(): void
    {
        $staff = User::factory()->staff()->create();
        $product = Product::factory()->create([
            'name' => 'Styling Powder',
            'stock_qty' => 10,
        ]);

        // Add 5
        $this->actingAs($staff)
            ->post(route('admin.products.adjust', $product), [
                'type' => 'add',
                'amount' => 5,
                'reason' => 'Received stock delivery',
            ])
            ->assertRedirect(route('admin.products.index'));

        $this->assertSame(15, $product->fresh()->stock_qty);

        // Deduct 3
        $this->actingAs($staff)
            ->post(route('admin.products.adjust', $product), [
                'type' => 'subtract',
                'amount' => 3,
                'reason' => 'Damaged in transit',
            ])
            ->assertRedirect(route('admin.products.index'));

        $this->assertSame(12, $product->fresh()->stock_qty);

        // Set to 20
        $this->actingAs($staff)
            ->post(route('admin.products.adjust', $product), [
                'type' => 'set',
                'amount' => 20,
                'reason' => 'Full physical count audit',
            ])
            ->assertRedirect(route('admin.products.index'));

        $this->assertSame(20, $product->fresh()->stock_qty);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $staff->id,
            'action' => 'inventory.stock_adjusted',
        ]);
    }

    public function test_cannot_deduct_more_stock_than_available(): void
    {
        $staff = User::factory()->staff()->create();
        $product = Product::factory()->create([
            'stock_qty' => 4,
        ]);

        $response = $this->actingAs($staff)
            ->from(route('admin.products.index'))
            ->post(route('admin.products.adjust', $product), [
                'type' => 'subtract',
                'amount' => 10,
                'reason' => 'Accident',
            ]);

        $response->assertSessionHasErrors(['amount']);
        $this->assertSame(4, $product->fresh()->stock_qty);
    }

    public function test_low_stock_filtering_and_highlight(): void
    {
        $admin = User::factory()->admin()->create();

        $lowProduct = Product::factory()->create([
            'name' => 'Low Pomade',
            'stock_qty' => 2,
            'reorder_level' => 5,
        ]);

        $sufficientProduct = Product::factory()->create([
            'name' => 'Abundant Shampoo',
            'stock_qty' => 30,
            'reorder_level' => 5,
        ]);

        $this->assertTrue($lowProduct->isLowStock());
        $this->assertFalse($sufficientProduct->isLowStock());

        $response = $this->actingAs($admin)
            ->get(route('admin.products.index', ['stock_status' => 'low_stock']));

        $response->assertOk()
            ->assertSee('Low Pomade')
            ->assertDontSee('Abundant Shampoo')
            ->assertSee('Low stock');
    }
}
