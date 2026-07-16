<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\KitchenQueue;
use App\Models\KitchenStation;
use App\Models\KitchenDisplay;
use App\Models\KitchenTimer;
use App\Events\KitchenOrderUpdated;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class KitchenDisplayService
{
    /**
     * Send order to kitchen
     */
    public function sendToKitchen(Order $order): Collection
    {
        return DB::transaction(function () use ($order) {
            $queueItems = collect([]);

            foreach ($order->items as $orderItem) {
                // Determine kitchen station
                $station = $this->determineKitchenStation($orderItem);
                
                if (!$station) {
                    continue; // Skip items with no kitchen station
                }

                // Create kitchen queue item
                $queueItem = KitchenQueue::create([
                    'tenant_id' => $order->tenant_id,
                    'branch_id' => $order->branch_id,
                    'order_id' => $order->id,
                    'order_item_id' => $orderItem->id,
                    'kitchen_station_id' => $station->id,
                    'queue_number' => $this->generateQueueNumber(),
                    'sequence_number' => $this->getNextSequenceNumber($station->id),
                    'priority' => $this->calculatePriority($order, $orderItem),
                    'status' => 'pending',
                    'estimated_prep_time_minutes' => $orderItem->prep_time ?? $station->default_prep_time_minutes,
                    'queued_at' => now(),
                    'special_instructions' => $orderItem->notes,
                    'created_by' => auth()->id(),
                ]);

                $queueItems->push($queueItem);

                // Auto-print to kitchen printer if enabled
                if ($station->auto_print) {
                    $this->printKitchenTicket($queueItem);
                }
            }

            // Update order status
            $order->update(['status' => 'confirmed']);

            // Broadcast to kitchen displays
            broadcast(new KitchenOrderUpdated($order->branch_id, $queueItems));

            return $queueItems;
        });
    }

    /**
     * Determine kitchen station for order item
     */
    protected function determineKitchenStation(OrderItem $orderItem): ?KitchenStation
    {
        // Get station from menu item
        $stationCode = $orderItem->menuItem->kitchen_station ?? null;
        
        if (!$stationCode) {
            return null;
        }

        return KitchenStation::where('code', $stationCode)
            ->where('branch_id', $orderItem->order->branch_id)
            ->where('is_active', true)
            ->first();
    }

    /**
     * Calculate order priority
     */
    protected function calculatePriority(Order $order, OrderItem $orderItem): string
    {
        // VIP customers get high priority
        if ($order->customer && $order->customer->is_vip) {
            return 'high';
        }

        // Delivery orders get higher priority
        if ($order->type === 'delivery') {
            return 'high';
        }

        // Large orders (groups) get normal priority
        if ($order->guest_count > 6) {
            return 'normal';
        }

        // Quick items get low priority
        if (($orderItem->prep_time ?? 15) < 10) {
            return 'low';
        }

        return 'normal';
    }

    /**
     * Get next sequence number for station
     */
    protected function getNextSequenceNumber(string $stationId): int
    {
        return KitchenQueue::where('kitchen_station_id', $stationId)
            ->whereIn('status', ['pending', 'preparing', 'cooking'])
            ->max('sequence_number') + 1;
    }

    /**
     * Generate queue number
     */
    protected function generateQueueNumber(): string
    {
        $today = now()->format('Ymd');
        $sequence = KitchenQueue::whereDate('created_at', today())->count() + 1;
        return "KQ-{$today}-" . str_pad($sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Get queue for display
     */
    public function getQueueForDisplay(string $displayId, array $filters = []): Collection
    {
        $display = KitchenDisplay::findOrFail($displayId);

        $query = KitchenQueue::with(['order', 'orderItem.menuItem', 'kitchenStation', 'assignedChef'])
            ->where('branch_id', $display->branch_id);

        // Filter by assigned stations
        if ($display->display_mode === 'station' && $display->assigned_stations) {
            $query->whereIn('kitchen_station_id', $display->assigned_stations);
        }

        // Filter by status
        $statuses = $filters['statuses'] ?? ['pending', 'preparing', 'cooking', 'ready'];
        $query->whereIn('status', $statuses);

        // Order by priority and queued time
        $query->orderByRaw("FIELD(priority, 'urgent', 'high', 'normal', 'low')")
            ->orderBy('queued_at');

        return $query->get();
    }

    /**
     * Bump order to next status
     */
    public function bumpOrder(string $queueItemId, string $userId): KitchenQueue
    {
        return DB::transaction(function () use ($queueItemId, $userId) {
            $queueItem = KitchenQueue::findOrFail($queueItemId);
            
            $previousStatus = $queueItem->status;
            $newStatus = $this->getNextStatus($previousStatus);

            $now = now();
            $updates = [
                'previous_status' => $previousStatus,
                'status' => $newStatus,
                'bumped_by' => $userId,
                'bumped_at' => $now,
            ];

            // Update timestamps based on new status
            match ($newStatus) {
                'preparing' => $updates['started_at'] = $now,
                'cooking' => $updates['cooking_at'] = $now,
                'ready' => $updates['ready_at'] = $now,
                'served' => $updates['served_at'] = $now,
                default => null,
            };

            // Calculate durations
            if ($newStatus === 'ready' && $queueItem->started_at) {
                $updates['prep_duration_seconds'] = $now->diffInSeconds($queueItem->started_at);
            }

            if ($newStatus === 'served' && $queueItem->queued_at) {
                $updates['total_duration_seconds'] = $now->diffInSeconds($queueItem->queued_at);
            }

            $queueItem->update($updates);

            // Update order item status
            $this->updateOrderItemStatus($queueItem);

            // Broadcast update
            broadcast(new KitchenOrderUpdated($queueItem->branch_id, collect([$queueItem])));

            return $queueItem;
        });
    }

    /**
     * Get next status in workflow
     */
    protected function getNextStatus(string $currentStatus): string
    {
        return match ($currentStatus) {
            'pending' => 'preparing',
            'preparing' => 'cooking',
            'cooking' => 'ready',
            'ready' => 'served',
            default => $currentStatus,
        };
    }

    /**
     * Update order item status based on kitchen queue
     */
    protected function updateOrderItemStatus(KitchenQueue $queueItem): void
    {
        $status = match ($queueItem->status) {
            'pending' => 'pending',
            'preparing', 'cooking' => 'preparing',
            'ready' => 'ready',
            'served' => 'completed',
            default => 'pending',
        };

        $queueItem->orderItem->update(['status' => $status]);

        // Check if all items for order are complete
        $this->checkOrderCompletion($queueItem->order);
    }

    /**
     * Check if order is fully completed
     */
    protected function checkOrderCompletion(Order $order): void
    {
        $allCompleted = $order->items()->where('status', '!=', 'completed')->count() === 0;
        
        if ($allCompleted) {
            $order->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);
        }
    }

    /**
     * Print kitchen ticket (placeholder for actual printing)
     */
    protected function printKitchenTicket(KitchenQueue $queueItem): void
    {
        // TODO: Implement actual kitchen printer integration
        // This would use ESC/POS commands to print to network printer
        
        $queueItem->update([
            'printed' => true,
            'printed_at' => now(),
            'print_count' => $queueItem->print_count + 1,
        ]);
    }
}
