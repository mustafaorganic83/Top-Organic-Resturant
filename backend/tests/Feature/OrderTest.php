<?php

namespace Tests\Feature;

use App\Events\OrderCreated;
use App\Events\OrderUpdated;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Event::fake([OrderCreated::class, OrderUpdated::class]);
    }

    protected function makeTenant(): array
    {
        $this->seedRoles();
        $restaurant = $this->createRestaurant();
        $branch = $this->createBranch($restaurant);
        $owner = $this->createUser(
            ['restaurant_id' => $restaurant->id, 'name' => 'مالك'],
            'restaurant_owner',
            $branch
        );
        return [$restaurant, $branch, $owner];
    }

    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/orders')->assertStatus(401);
    }

    public function test_index_returns_paginated_orders_for_tenant(): void
    {
        [$restaurant, $branch, $owner] = $this->makeTenant();
        Order::create([
            'restaurant_id' => $restaurant->id, 'branch_id' => $branch->id,
            'order_number' => 'O1', 'type' => Order::TYPE_DINE_IN,
            'status' => Order::STATUS_NEW, 'payment_status' => Order::PAYMENT_PENDING,
            'subtotal' => 100, 'total' => 115,
        ]);

        Sanctum::actingAs($owner);
        $response = $this->getJson('/api/orders');
        $response->assertOk()->assertJsonStructure(['data', 'current_page', 'total']);
        $this->assertSame(1, $response->json('total'));
    }

    public function test_store_creates_order_and_computes_totals(): void
    {
        [$restaurant, $branch, $owner] = $this->makeTenant();
        $burger = $this->createMenuItem($restaurant, ['name' => 'برغر', 'price' => 5000]);
        $pizza = $this->createMenuItem($restaurant, ['name' => 'بيتزا', 'price' => 8000]);

        Sanctum::actingAs($owner);
        $payload = [
            'branch_id' => $branch->id,
            'type' => Order::TYPE_TAKEAWAY,
            'items' => [
                ['menu_item_id' => $burger->id, 'quantity' => 2],
                ['menu_item_id' => $pizza->id, 'quantity' => 1],
            ],
        ];
        $response = $this->postJson('/api/orders', $payload)->assertCreated();

        $this->assertSame(Order::STATUS_NEW, $response->json('status'));
        $this->assertSame(Order::PAYMENT_PENDING, $response->json('payment_status'));
        $this->assertEquals(18000, (float) $response->json('subtotal')); // 5000*2 + 8000
        $this->assertEquals(2700, (float) $response->json('tax_amount')); // 15%
        $this->assertEquals(20700, (float) $response->json('total'));
        $this->assertCount(2, $response->json('items'));
    }

    public function test_store_validates_items_required(): void
    {
        [$restaurant, $branch, $owner] = $this->makeTenant();
        Sanctum::actingAs($owner);
        $this->postJson('/api/orders', [
            'branch_id' => $branch->id,
            'type' => Order::TYPE_DINE_IN,
            'items' => [],
        ])->assertStatus(422)->assertJsonValidationErrors(['items']);
    }

    public function test_update_status_transitions_order_to_completed(): void
    {
        [$restaurant, $branch, $owner] = $this->makeTenant();
        $item = $this->createMenuItem($restaurant);

        Sanctum::actingAs($owner);
        $created = $this->postJson('/api/orders', [
            'branch_id' => $branch->id,
            'type' => Order::TYPE_TAKEAWAY,
            'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
        ])->assertCreated()->json();

        $response = $this->patchJson("/api/orders/{$created['id']}/status", [
            'status' => Order::STATUS_COMPLETED,
        ])->assertOk();

        $this->assertSame(Order::STATUS_COMPLETED, $response->json('status'));
        $this->assertNotNull(Order::find($created['id'])->completed_at);
    }

    public function test_add_payment_marks_order_as_paid(): void
    {
        [$restaurant, $branch, $owner] = $this->makeTenant();
        $item = $this->createMenuItem($restaurant, ['price' => 10000]);

        Sanctum::actingAs($owner);
        $created = $this->postJson('/api/orders', [
            'branch_id' => $branch->id,
            'type' => Order::TYPE_TAKEAWAY,
            'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
        ])->assertCreated()->json();

        $response = $this->postJson("/api/orders/{$created['id']}/payments", [
            'amount' => $created['total'],
            'method' => 'cash',
        ])->assertCreated();

        $this->assertSame(Order::PAYMENT_PAID, $response->json('order.payment_status'));
        $this->assertEquals($created['total'], (float) $response->json('order.paid_amount'));
    }

    public function test_destroy_rejects_completed_orders(): void
    {
        [$restaurant, $branch, $owner] = $this->makeTenant();
        $order = Order::create([
            'restaurant_id' => $restaurant->id, 'branch_id' => $branch->id,
            'order_number' => 'O-DONE', 'type' => Order::TYPE_DINE_IN,
            'status' => Order::STATUS_COMPLETED, 'payment_status' => Order::PAYMENT_PAID,
            'subtotal' => 100, 'total' => 115,
        ]);

        Sanctum::actingAs($owner);
        $this->deleteJson("/api/orders/{$order->id}")->assertStatus(422);
        $this->assertNotNull(Order::find($order->id));
    }
}
