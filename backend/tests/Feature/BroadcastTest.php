<?php

namespace Tests\Feature;

use App\Events\OrderCreated;
use App\Events\OrderUpdated;
use App\Models\MenuItem;
use App\Models\Order;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BroadcastTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_order_events_implement_should_broadcast(): void
    {
        $this->assertInstanceOf(ShouldBroadcast::class, new OrderCreated(new Order()));
        $this->assertInstanceOf(ShouldBroadcast::class, new OrderUpdated(new Order()));
    }

    public function test_order_updated_broadcasts_on_branch_kitchen_channel(): void
    {
        [$restaurant, $branch] = $this->makeTenant();
        $order = Order::create([
            'restaurant_id' => $restaurant->id, 'branch_id' => $branch->id,
            'order_number' => 'B1', 'type' => Order::TYPE_DINE_IN,
            'status' => Order::STATUS_NEW, 'payment_status' => Order::PAYMENT_PENDING,
            'subtotal' => 100, 'total' => 115,
        ]);

        $event = new OrderUpdated($order);
        $channels = collect($event->broadcastOn())->map(fn($c) => $c->name)->all();

        $this->assertContains("private-branch.{$branch->id}", $channels);
        $this->assertContains("private-branch.{$branch->id}.kitchen", $channels);
        $this->assertContains("private-branch.{$branch->id}.pos", $channels);
        $this->assertSame('order.updated', $event->broadcastAs());
    }

    public function test_status_update_dispatches_order_updated_event(): void
    {
        [$restaurant, $branch, $owner] = $this->makeTenant();
        $item = $this->createMenuItem($restaurant);
        Event::fake([OrderCreated::class, OrderUpdated::class]);

        Sanctum::actingAs($owner);
        $created = $this->postJson('/api/orders', [
            'type' => Order::TYPE_DINE_IN,
            'branch_id' => $branch->id,
            'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
        ])->json();

        $this->patchJson("/api/orders/{$created['id']}/status", ['status' => 'preparing'])
            ->assertOk();

        Event::assertDispatched(OrderUpdated::class, fn($e) => $e->order->id === $created['id']);
    }

    public function test_broadcast_auth_endpoint_authorizes_branch_member(): void
    {
        $this->useReverbBroadcaster();
        [, $branch, $owner] = $this->makeTenant();
        Sanctum::actingAs($owner);

        $resp = $this->postJson('/api/broadcasting/auth', [
            'socket_id' => '123.456',
            'channel_name' => "private-branch.{$branch->id}.kitchen",
        ]);
        $resp->assertOk()->assertJsonStructure(['auth']);
    }

    public function test_broadcast_auth_denies_unrelated_branch(): void
    {
        $this->useReverbBroadcaster();
        [, , $owner] = $this->makeTenant();
        $otherRestaurant = $this->createRestaurant(['slug' => 'other-'.uniqid(), 'email' => 'o@x.com']);
        $otherBranch = $this->createBranch($otherRestaurant);
        Sanctum::actingAs($owner);

        $resp = $this->postJson('/api/broadcasting/auth', [
            'socket_id' => '123.456',
            'channel_name' => "private-branch.{$otherBranch->id}.kitchen",
        ]);
        $resp->assertForbidden();
    }

    private function useReverbBroadcaster(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb' => [
                'driver' => 'reverb',
                'key' => 'restaurant-key',
                'secret' => 'restaurant-secret',
                'app_id' => 'restaurant-erp',
                'options' => ['host' => '127.0.0.1', 'port' => 8080, 'scheme' => 'http', 'useTLS' => false],
            ],
        ]);
        \Illuminate\Support\Facades\Broadcast::purge();
        require base_path('routes/channels.php');
    }
}
