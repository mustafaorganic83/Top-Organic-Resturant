<?php

namespace App\Events;

use App\Models\KitchenTimer;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class KitchenTimerAlert implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public KitchenTimer $timer
    ) {}

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): Channel
    {
        $branchId = $this->timer->kitchenQueue->branch_id;
        return new Channel('kitchen.' . $branchId);
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'timer.alert';
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'timer_id' => $this->timer->id,
            'name' => $this->timer->name,
            'remaining_seconds' => $this->timer->remaining_seconds,
            'queue_item' => [
                'id' => $this->timer->kitchenQueue->id,
                'order_number' => $this->timer->kitchenQueue->order->order_number,
                'item_name' => $this->timer->orderItem->name,
            ],
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
