<?php

namespace Tests\Feature;

use App\Models\IntegrationSetting;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\PaymentIntent;
use App\Services\Notifications\NotificationManager;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class IntegrationsTest extends TestCase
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

    public function test_integrations_index_returns_available_providers(): void
    {
        [, , $owner] = $this->makeTenant();
        Sanctum::actingAs($owner);

        $resp = $this->getJson('/api/integrations');
        $resp->assertOk()
            ->assertJsonStructure(['settings', 'available' => ['whatsapp', 'sms', 'payment'], 'events']);
    }

    public function test_update_setting_persists_provider_and_config(): void
    {
        [$restaurant, , $owner] = $this->makeTenant();
        Sanctum::actingAs($owner);

        $resp = $this->putJson('/api/integrations/whatsapp', [
            'provider' => 'log',
            'is_active' => true,
            'events' => ['order.created', 'order.ready'],
        ]);
        $resp->assertOk();
        $this->assertDatabaseHas('integration_settings', [
            'restaurant_id' => $restaurant->id,
            'channel' => 'whatsapp',
            'provider' => 'log',
            'is_active' => 1,
        ]);
    }

    public function test_update_setting_rejects_unknown_provider(): void
    {
        [, , $owner] = $this->makeTenant();
        Sanctum::actingAs($owner);
        $this->putJson('/api/integrations/whatsapp', ['provider' => 'pigeon'])
            ->assertStatus(422);
    }

    public function test_test_endpoint_dispatches_via_log_provider(): void
    {
        [$restaurant, , $owner] = $this->makeTenant();
        Sanctum::actingAs($owner);
        $resp = $this->postJson('/api/integrations/sms/test', [
            'to' => '+9647700000000', 'message' => 'hello',
        ]);
        $resp->assertOk()->assertJsonPath('success', true);
        $this->assertDatabaseHas('notification_logs', [
            'restaurant_id' => $restaurant->id,
            'channel' => 'sms', 'provider' => 'log', 'status' => 'sent',
        ]);
    }

    public function test_notification_manager_records_failure_when_provider_disabled_event(): void
    {
        [$restaurant] = $this->makeTenant();
        IntegrationSetting::create([
            'restaurant_id' => $restaurant->id, 'channel' => 'sms',
            'provider' => 'log', 'is_active' => true, 'events' => ['order.completed'],
        ]);
        /** @var NotificationManager $manager */
        $manager = app(NotificationManager::class);
        $result = $manager->sendSms($restaurant->id, '+1', 'hi', ['event' => 'order.created']);
        $this->assertFalse($result->success);
    }

    public function test_order_created_event_triggers_log_notification_for_customer(): void
    {
        [$restaurant, $branch, $owner] = $this->makeTenant();
        $menu = $this->createMenuItem($restaurant, ['price' => 5000]);
        Sanctum::actingAs($owner);

        $this->postJson('/api/orders', [
            'branch_id' => $branch->id,
            'type' => Order::TYPE_TAKEAWAY,
            'customer_name' => 'زيد', 'customer_phone' => '+9647710000000',
            'items' => [['menu_item_id' => $menu->id, 'quantity' => 1]],
        ])->assertCreated();

        $this->assertDatabaseHas('notification_logs', [
            'restaurant_id' => $restaurant->id,
            'channel' => 'whatsapp', 'event' => 'order.created', 'status' => 'sent',
            'recipient' => '+9647710000000',
        ]);
    }

    public function test_payment_checkout_creates_intent_with_log_gateway(): void
    {
        [$restaurant, $branch, $owner] = $this->makeTenant();
        $menu = $this->createMenuItem($restaurant, ['price' => 5000]);
        Sanctum::actingAs($owner);
        $order = $this->postJson('/api/orders', [
            'branch_id' => $branch->id, 'type' => Order::TYPE_TAKEAWAY,
            'items' => [['menu_item_id' => $menu->id, 'quantity' => 2]],
        ])->assertCreated()->json();

        $resp = $this->postJson("/api/payments/orders/{$order['id']}/checkout", []);
        $resp->assertCreated()->assertJsonStructure(['reference', 'checkout_url', 'status']);
        $this->assertDatabaseHas('payment_intents', [
            'order_id' => $order['id'], 'provider' => 'log', 'status' => 'pending',
        ]);
    }

    public function test_payment_webhook_marks_intent_paid_and_creates_payment(): void
    {
        [$restaurant, $branch, $owner] = $this->makeTenant();
        $menu = $this->createMenuItem($restaurant, ['price' => 5000]);
        Sanctum::actingAs($owner);
        $order = $this->postJson('/api/orders', [
            'branch_id' => $branch->id, 'type' => Order::TYPE_TAKEAWAY,
            'items' => [['menu_item_id' => $menu->id, 'quantity' => 1]],
        ])->assertCreated()->json();
        $intent = app(PaymentGatewayManager::class)->createCheckout(Order::find($order['id']));

        $resp = $this->postJson('/api/webhooks/payments/log', [
            'reference' => $intent->reference,
            'status' => PaymentIntent::STATUS_PAID,
            'amount' => $intent->amount,
        ]);
        $resp->assertOk();
        $this->assertDatabaseHas('payment_intents', ['id' => $intent->id, 'status' => 'paid']);
        $this->assertDatabaseHas('payments', ['order_id' => $order['id'], 'reference' => $intent->reference]);
    }
}
