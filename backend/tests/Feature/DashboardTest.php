<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_returns_expected_shape_for_super_admin(): void
    {
        $this->seedRoles();
        $admin = $this->createSuperAdmin();
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/dashboard');

        $response->assertOk()->assertJsonStructure([
            'totals' => [
                'orders_today', 'revenue_today', 'customers_today', 'avg_order_value',
                'orders_pending', 'low_stock_items', 'active_kitchen_orders', 'active_deliveries',
            ],
            'trends' => ['orders_change', 'revenue_change', 'customers_change', 'aov_change'],
            'sales_chart',
            'hourly_chart',
            'top_items',
            'order_types',
            'recent_orders',
        ]);

        $this->assertCount(7, $response->json('sales_chart'));
        $this->assertGreaterThanOrEqual(1, count($response->json('hourly_chart')));
    }

    public function test_dashboard_aggregates_today_orders(): void
    {
        $this->seedRoles();
        $restaurant = $this->createRestaurant();
        $branch = $this->createBranch($restaurant);
        $admin = $this->createSuperAdmin();

        Order::create([
            'restaurant_id' => $restaurant->id,
            'branch_id' => $branch->id,
            'order_number' => 'ORD-T1',
            'type' => Order::TYPE_DINE_IN,
            'status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_PAID,
            'subtotal' => 100, 'tax_amount' => 15, 'total' => 115,
        ]);
        Order::create([
            'restaurant_id' => $restaurant->id,
            'branch_id' => $branch->id,
            'order_number' => 'ORD-T2',
            'type' => Order::TYPE_TAKEAWAY,
            'status' => Order::STATUS_NEW,
            'payment_status' => Order::PAYMENT_PENDING,
            'subtotal' => 50, 'tax_amount' => 7.5, 'total' => 57.5,
        ]);
        Order::create([
            'restaurant_id' => $restaurant->id,
            'branch_id' => $branch->id,
            'order_number' => 'ORD-T3',
            'type' => Order::TYPE_DELIVERY,
            'status' => Order::STATUS_CANCELLED,
            'payment_status' => Order::PAYMENT_REFUNDED,
            'subtotal' => 200, 'tax_amount' => 30, 'total' => 230,
        ]);

        Sanctum::actingAs($admin);
        $data = $this->getJson('/api/dashboard')->assertOk()->json();

        $this->assertSame(3, $data['totals']['orders_today']);
        $this->assertSame(172.5, $data['totals']['revenue_today']); // 115 + 57.5 (excludes cancelled)
        $this->assertSame(1, $data['totals']['orders_pending']);

        $types = collect($data['order_types'])->pluck('count', 'type');
        $this->assertSame(1, $types['dine_in']);
        $this->assertSame(1, $types['takeaway']);
        $this->assertSame(1, $types['delivery']);
    }

    public function test_dashboard_top_items_ranks_by_quantity(): void
    {
        $this->seedRoles();
        $restaurant = $this->createRestaurant();
        $branch = $this->createBranch($restaurant);
        $admin = $this->createSuperAdmin();

        $burger = $this->createMenuItem($restaurant, ['name' => 'برغر', 'price' => 5000]);
        $pizza = $this->createMenuItem($restaurant, ['name' => 'بيتزا', 'price' => 8000]);

        $order = Order::create([
            'restaurant_id' => $restaurant->id,
            'branch_id' => $branch->id,
            'order_number' => 'ORD-X1',
            'type' => Order::TYPE_DINE_IN,
            'status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_PAID,
            'subtotal' => 0, 'total' => 0,
        ]);
        OrderItem::create(['order_id' => $order->id, 'menu_item_id' => $burger->id, 'name' => 'برغر', 'quantity' => 10, 'unit_price' => 5000, 'total' => 50000]);
        OrderItem::create(['order_id' => $order->id, 'menu_item_id' => $pizza->id, 'name' => 'بيتزا', 'quantity' => 3, 'unit_price' => 8000, 'total' => 24000]);
        OrderItem::create(['order_id' => $order->id, 'menu_item_id' => $burger->id, 'name' => 'برغر', 'quantity' => 2, 'unit_price' => 5000, 'total' => 10000]);

        Sanctum::actingAs($admin);
        $top = $this->getJson('/api/dashboard')->assertOk()->json('top_items');

        $this->assertNotEmpty($top);
        $this->assertSame('برغر', $top[0]['name']);
        $this->assertSame(12, $top[0]['quantity']);
        $this->assertEquals(60000, $top[0]['revenue']);
    }

    public function test_dashboard_requires_authentication(): void
    {
        $this->getJson('/api/dashboard')->assertStatus(401);
    }
}
