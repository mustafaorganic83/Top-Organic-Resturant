<?php

namespace App\Listeners;

use App\Events\OrderCreated;
use App\Events\OrderUpdated;
use App\Models\Order;
use App\Services\Notifications\NotificationManager;
use App\Services\Notifications\OrderMessageBuilder;

class SendOrderNotifications
{
    public function __construct(
        protected NotificationManager $manager,
        protected OrderMessageBuilder $builder,
    ) {}

    public function handleCreated(OrderCreated $event): void
    {
        $this->dispatch($event->order, 'order.created');
    }

    public function handleUpdated(OrderUpdated $event): void
    {
        $order = $event->order;
        $this->dispatch($order, 'order.'.$order->status);
    }

    protected function dispatch(Order $order, string $event): void
    {
        $events = (array) config('integrations.events', []);
        $targets = $events[$event] ?? [];
        if (empty($targets)) return;

        $order->loadMissing('restaurant', 'customer');
        $message = $this->builder->build($order, $event);
        $phone = $order->customer_phone ?: $order->customer?->phone;
        if (!$phone) return;

        $meta = [
            'event' => $event,
            'branch_id' => $order->branch_id,
            'related_type' => Order::class,
            'related_id' => $order->id,
            'payload' => ['order_number' => $order->order_number, 'status' => $order->status],
        ];
        foreach ($targets as $target) {
            [$channel] = explode('.', $target);
            match ($channel) {
                'whatsapp' => $this->manager->sendWhatsApp($order->restaurant_id, $phone, $message, $meta),
                'sms' => $this->manager->sendSms($order->restaurant_id, $phone, $message, $meta),
                default => null,
            };
        }
    }
}
