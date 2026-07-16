<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderCreated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Order $order) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('branch.' . $this->order->branch_id),
            new PrivateChannel('branch.' . $this->order->branch_id . '.kitchen'),
            new PrivateChannel('branch.' . $this->order->branch_id . '.pos'),
        ];
    }

    public function broadcastWith(): array
    {
        $this->order->loadMissing(['items', 'table:id,number', 'customer:id,name,phone']);
        return ['order' => $this->order];
    }

    public function broadcastAs(): string
    {
        return 'order.created';
    }
}
