<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    protected function makeTenant(): array
    {
        $this->seedRoles();
        $restaurant = $this->createRestaurant();
        $branch = $this->createBranch($restaurant);
        $owner = $this->createUser(
            ['restaurant_id' => $restaurant->id],
            'restaurant_owner',
            $branch
        );
        return [$restaurant, $branch, $owner];
    }

    public function test_items_index_requires_authentication(): void
    {
        $this->getJson('/api/inventory/items')->assertStatus(401);
    }

    public function test_can_create_inventory_item(): void
    {
        [$restaurant, , $owner] = $this->makeTenant();

        Sanctum::actingAs($owner);
        $response = $this->postJson('/api/inventory/items', [
            'name' => 'طماطم',
            'category' => 'خضروات',
            'unit' => 'kg',
            'cost_per_unit' => 1500,
            'reorder_level' => 10,
        ])->assertCreated();

        $this->assertSame('طماطم', $response->json('name'));
        $this->assertSame($restaurant->id, $response->json('restaurant_id'));
    }

    public function test_items_index_returns_only_tenant_items(): void
    {
        [$restaurant, , $owner] = $this->makeTenant();
        $other = $this->createRestaurant(['slug' => 'other-'.uniqid()]);

        InventoryItem::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'دجاج', 'category' => 'لحوم', 'unit' => 'kg',
            'cost_per_unit' => 5000, 'is_active' => true,
        ]);
        InventoryItem::create([
            'restaurant_id' => $other->id,
            'name' => 'لحم', 'category' => 'لحوم', 'unit' => 'kg',
            'cost_per_unit' => 9000, 'is_active' => true,
        ]);

        Sanctum::actingAs($owner);
        $response = $this->getJson('/api/inventory/items')->assertOk();
        $this->assertSame(1, $response->json('total'));
        $this->assertSame('دجاج', $response->json('data.0.name'));
    }

    public function test_adjust_creates_movement_and_updates_stock(): void
    {
        [$restaurant, $branch, $owner] = $this->makeTenant();
        $item = InventoryItem::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'أرز', 'category' => 'حبوب', 'unit' => 'kg',
            'cost_per_unit' => 2000, 'reorder_level' => 5, 'is_active' => true,
        ]);

        Sanctum::actingAs($owner);
        $this->postJson('/api/inventory/adjust', [
            'branch_id' => $branch->id,
            'inventory_item_id' => $item->id,
            'type' => 'purchase',
            'quantity' => 20,
            'unit_cost' => 2000,
        ])->assertOk();

        $inv = Inventory::where('branch_id', $branch->id)
            ->where('inventory_item_id', $item->id)->first();
        $this->assertNotNull($inv);
        $this->assertEquals(20, (float) $inv->quantity);

        $movement = InventoryMovement::where('inventory_id', $inv->id)->first();
        $this->assertNotNull($movement);
        $this->assertSame('purchase', $movement->type);
        $this->assertEquals(20, (float) $movement->quantity);
        $this->assertEquals(40000, (float) $movement->total_cost);
    }

    public function test_low_stock_returns_items_below_reorder_level(): void
    {
        [$restaurant, $branch, $owner] = $this->makeTenant();
        $low = InventoryItem::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'زيت', 'category' => 'سوائل', 'unit' => 'L',
            'cost_per_unit' => 3000, 'reorder_level' => 10, 'is_active' => true,
        ]);
        $ok = InventoryItem::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'سكر', 'category' => 'مواد جافة', 'unit' => 'kg',
            'cost_per_unit' => 1000, 'reorder_level' => 5, 'is_active' => true,
        ]);

        Inventory::create(['branch_id' => $branch->id, 'inventory_item_id' => $low->id, 'quantity' => 2]);
        Inventory::create(['branch_id' => $branch->id, 'inventory_item_id' => $ok->id, 'quantity' => 50]);

        Sanctum::actingAs($owner);
        $response = $this->getJson('/api/inventory/low-stock')->assertOk();
        $ids = collect($response->json())->pluck('inventory_item_id')->all();

        $this->assertContains($low->id, $ids);
        $this->assertNotContains($ok->id, $ids);
    }
}
