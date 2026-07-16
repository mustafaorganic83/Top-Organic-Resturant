<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Tenant;
use App\Models\Restaurant;
use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\MenuItem;
use App\Models\KitchenStation;
use App\Models\KitchenDisplay;
use App\Models\KitchenQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class KitchenManagementTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $tenant;
    protected $restaurant;
    protected $branch;
    protected $station;
    protected $display;

    protected function setUp(): void
    {
        parent::setUp();

        // Create test data
        $this->tenant = Tenant::factory()->create();
        $this->restaurant = Restaurant::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->branch = Branch::factory()->create(['restaurant_id' => $this->restaurant->id]);
        $this->user = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'restaurant_id' => $this->restaurant->id,
        ]);

        $this->station = KitchenStation::factory()->create([
            'tenant_id' => $this->tenant->id,
            'restaurant_id' => $this->restaurant->id,
            'branch_id' => $this->branch->id,
        ]);

        $this->display = KitchenDisplay::factory()->create([
            'tenant_id' => $this->tenant->id,
            'restaurant_id' => $this->restaurant->id,
            'branch_id' => $this->branch->id,
        ]);

        $this->actingAs($this->user);
    }

    /** @test */
    public function it_can_send_order_to_kitchen()
    {
        $order = Order::factory()->create([
            'tenant_id' => $this->tenant->id,
            'restaurant_id' => $this->restaurant->id,
            'branch_id' => $this->branch->id,
        ]);

        $orderItem = OrderItem::factory()->create([
            'order_id' => $order->id,
        ]);

        $response = $this->postJson("/api/kitchen/orders/{$order->id}/send");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'queue_items',
                ],
            ]);

        $this->assertDatabaseHas('kitchen_queue', [
            'order_id' => $order->id,
            'status' => 'pending',
        ]);
    }

    /** @test */
    public function it_can_bump_order_through_workflow()
    {
        $queueItem = KitchenQueue::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'kitchen_station_id' => $this->station->id,
            'status' => 'pending',
        ]);

        $response = $this->postJson("/api/kitchen/queue/{$queueItem->id}/bump");

        $response->assertStatus(200);

        $this->assertDatabaseHas('kitchen_queue', [
            'id' => $queueItem->id,
            'status' => 'preparing',
        ]);
    }

    /** @test */
    public function it_follows_complete_workflow_cycle()
    {
        $queueItem = KitchenQueue::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'status' => 'pending',
        ]);

        // Pending -> Preparing
        $this->postJson("/api/kitchen/queue/{$queueItem->id}/bump");
        $this->assertDatabaseHas('kitchen_queue', ['id' => $queueItem->id, 'status' => 'preparing']);

        $queueItem->refresh();

        // Preparing -> Cooking
        $this->postJson("/api/kitchen/queue/{$queueItem->id}/bump");
        $this->assertDatabaseHas('kitchen_queue', ['id' => $queueItem->id, 'status' => 'cooking']);

        $queueItem->refresh();

        // Cooking -> Ready
        $this->postJson("/api/kitchen/queue/{$queueItem->id}/bump");
        $this->assertDatabaseHas('kitchen_queue', ['id' => $queueItem->id, 'status' => 'ready']);

        $queueItem->refresh();

        // Ready -> Served
        $this->postJson("/api/kitchen/queue/{$queueItem->id}/bump");
        $this->assertDatabaseHas('kitchen_queue', ['id' => $queueItem->id, 'status' => 'served']);
    }

    /** @test */
    public function it_can_assign_chef_to_queue_item()
    {
        $chef = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role' => 'chef',
        ]);

        $queueItem = KitchenQueue::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
        ]);

        $response = $this->postJson("/api/kitchen/queue/{$queueItem->id}/assign-chef", [
            'chef_id' => $chef->id,
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('kitchen_queue', [
            'id' => $queueItem->id,
            'assigned_chef_id' => $chef->id,
        ]);
    }

    /** @test */
    public function it_can_change_priority()
    {
        $queueItem = KitchenQueue::factory()->create([
            'tenant_id' => $this->tenant->id,
            'priority' => 'normal',
        ]);

        $response = $this->putJson("/api/kitchen/queue/{$queueItem->id}/priority", [
            'priority' => 'urgent',
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('kitchen_queue', [
            'id' => $queueItem->id,
            'priority' => 'urgent',
        ]);
    }

    /** @test */
    public function it_can_get_pending_queue()
    {
        KitchenQueue::factory()->count(3)->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'status' => 'pending',
        ]);

        $response = $this->getJson('/api/kitchen/queue/pending');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    /** @test */
    public function it_can_register_display()
    {
        $response = $this->postJson('/api/kitchen/public/displays/register', [
            'device_name' => 'Kitchen Display 1',
            'device_fingerprint' => 'unique-fingerprint-123',
            'branch_id' => $this->branch->id,
            'assigned_stations' => [$this->station->id],
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'display_id',
                    'device_name',
                ],
            ]);
    }

    /** @test */
    public function it_detects_delayed_orders()
    {
        $queueItem = KitchenQueue::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'status' => 'preparing',
            'queued_at' => now()->subMinutes(30), // 30 minutes ago
            'estimated_prep_time' => 15, // Should have been done in 15 minutes
        ]);

        $response = $this->getJson('/api/kitchen/delayed');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }
}
