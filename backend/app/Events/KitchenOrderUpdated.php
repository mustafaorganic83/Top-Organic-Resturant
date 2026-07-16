<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class KitchenOrderUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $branchId,
        public Collection $queueItems
    ) {}

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): Channel
    {
        return new Channel('kitchen.' . $this->branchId);
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'order.updated';
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'queue_items' => $this->queueItems->map(function ($item) {
                return [
                    'id' => $item->id,
                    'order_number' => $item->order->order_number,
                    'queue_number' => $item->queue_number,
                    'status' => $item->status,
                    'priority' => $item->priority,
                    'item_name' => $item->orderItem->name,
                    'quantity' => $item->orderItem->quantity,
                    'station' => $item->kitchenStation->name,
                    'special_instructions' => $item->special_instructions,
                    'queued_at' => $item->queued_at->toIso8601String(),
                    'elapsed_minutes' => $item->queued_at->diffInMinutes(now()),
                ];
            }),
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
