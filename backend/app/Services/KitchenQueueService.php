<?php

namespace App\Services;

use App\Models\KitchenQueue;
use App\Models\KitchenStation;
use App\Models\User;
use App\Events\KitchenOrderUpdated;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class KitchenQueueService
{
    /**
     * Get pending queue items
     */
    public function getPendingQueue(string $stationId = null): Collection
    {
        $query = KitchenQueue::with(['order', 'orderItem.menuItem', 'kitchenStation'])
            ->where('status', 'pending');

        if ($stationId) {
            $query->where('kitchen_station_id', $stationId);
        }

        return $query->orderByRaw("FIELD(priority, 'urgent', 'high', 'normal', 'low')")
            ->orderBy('queued_at')
            ->get();
    }

    /**
     * Get preparing queue items
     */
    public function getPreparingQueue(string $stationId = null, string $chefId = null): Collection
    {
        $query = KitchenQueue::with(['order', 'orderItem.menuItem', 'assignedChef'])
            ->where('status', 'preparing');

        if ($stationId) {
            $query->where('kitchen_station_id', $stationId);
        }

        if ($chefId) {
            $query->where('assigned_to_chef_id', $chefId);
        }

        return $query->orderBy('started_at')->get();
    }

    /**
     * Get cooking queue items
     */
    public function getCookingQueue(string $stationId = null): Collection
    {
        $query = KitchenQueue::with(['order', 'orderItem.menuItem', 'assignedChef'])
            ->where('status', 'cooking');

        if ($stationId) {
            $query->where('kitchen_station_id', $stationId);
        }

        return $query->orderBy('cooking_at')->get();
    }

    /**
     * Get ready queue items
     */
    public function getReadyQueue(string $stationId = null): Collection
    {
        $query = KitchenQueue::with(['order', 'orderItem.menuItem'])
            ->where('status', 'ready');

        if ($stationId) {
            $query->where('kitchen_station_id', $stationId);
        }

        return $query->orderBy('ready_at')->get();
    }

    /**
     * Get served items (for history/reporting)
     */
    public function getServedItems(string $branchId, ?int $hours = 24): Collection
    {
        return KitchenQueue::with(['order', 'orderItem.menuItem', 'assignedChef'])
            ->where('branch_id', $branchId)
            ->where('status', 'served')
            ->where('served_at', '>=', now()->subHours($hours))
            ->orderBy('served_at', 'desc')
            ->get();
    }

    /**
     * Assign chef to queue item
     */
    public function assignChef(string $queueItemId, string $chefId): KitchenQueue
    {
        return DB::transaction(function () use ($queueItemId, $chefId) {
            $queueItem = KitchenQueue::findOrFail($queueItemId);
            
            $queueItem->update([
                'assigned_to_chef_id' => $chefId,
                'assigned_at' => now(),
            ]);

            // If still pending, move to preparing
            if ($queueItem->status === 'pending') {
                $queueItem->update([
                    'status' => 'preparing',
                    'started_at' => now(),
                ]);
            }

            broadcast(new KitchenOrderUpdated($queueItem->branch_id, collect([$queueItem])));

            return $queueItem;
        });
    }

    /**
     * Unassign chef from queue item
     */
    public function unassignChef(string $queueItemId): KitchenQueue
    {
        $queueItem = KitchenQueue::findOrFail($queueItemId);
        
        $queueItem->update([
            'assigned_to_chef_id' => null,
            'assigned_at' => null,
        ]);

        broadcast(new KitchenOrderUpdated($queueItem->branch_id, collect([$queueItem])));

        return $queueItem;
    }

    /**
     * Change priority of queue item
     */
    public function changePriority(string $queueItemId, string $priority): KitchenQueue
    {
        $queueItem = KitchenQueue::findOrFail($queueItemId);
        
        $queueItem->update(['priority' => $priority]);

        // Re-sequence queue
        $this->resequenceQueue($queueItem->kitchen_station_id);

        broadcast(new KitchenOrderUpdated($queueItem->branch_id, collect([$queueItem])));

        return $queueItem;
    }

    /**
     * Re-sequence queue items by priority
     */
    protected function resequenceQueue(string $stationId): void
    {
        $queueItems = KitchenQueue::where('kitchen_station_id', $stationId)
            ->whereIn('status', ['pending', 'preparing'])
            ->orderByRaw("FIELD(priority, 'urgent', 'high', 'normal', 'low')")
            ->orderBy('queued_at')
            ->get();

        $sequence = 1;
        foreach ($queueItems as $item) {
            $item->update(['sequence_number' => $sequence++]);
        }
    }

    /**
     * Move queue item to different station
     */
    public function moveToStation(string $queueItemId, string $newStationId): KitchenQueue
    {
        return DB::transaction(function () use ($queueItemId, $newStationId) {
            $queueItem = KitchenQueue::findOrFail($queueItemId);
            $oldStationId = $queueItem->kitchen_station_id;

            $queueItem->update([
                'kitchen_station_id' => $newStationId,
                'sequence_number' => $this->getNextSequenceNumber($newStationId),
            ]);

            // Re-sequence both old and new station queues
            $this->resequenceQueue($oldStationId);
            $this->resequenceQueue($newStationId);

            broadcast(new KitchenOrderUpdated($queueItem->branch_id, collect([$queueItem])));

            return $queueItem;
        });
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
     * Cancel queue item
     */
    public function cancelQueueItem(string $queueItemId, string $reason = null): KitchenQueue
    {
        return DB::transaction(function () use ($queueItemId, $reason) {
            $queueItem = KitchenQueue::findOrFail($queueItemId);
            
            $queueItem->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'chef_notes' => $reason,
            ]);

            // Update order item
            $queueItem->orderItem->update(['status' => 'cancelled']);

            broadcast(new KitchenOrderUpdated($queueItem->branch_id, collect([$queueItem])));

            return $queueItem;
        });
    }

    /**
     * Get delayed items
     */
    public function getDelayedItems(string $branchId): Collection
    {
        return KitchenQueue::with(['order', 'orderItem.menuItem', 'kitchenStation'])
            ->where('branch_id', $branchId)
            ->where('is_delayed', true)
            ->whereIn('status', ['pending', 'preparing', 'cooking'])
            ->orderBy('delay_seconds', 'desc')
            ->get();
    }

    /**
     * Update delay status for items
     */
    public function updateDelayStatuses(string $branchId): void
    {
        $queueItems = KitchenQueue::where('branch_id', $branchId)
            ->whereIn('status', ['pending', 'preparing', 'cooking'])
            ->get();

        foreach ($queueItems as $item) {
            $expectedCompletionTime = $item->queued_at->addMinutes($item->estimated_prep_time_minutes);
            $now = now();

            if ($now->gt($expectedCompletionTime)) {
                $delaySeconds = $now->diffInSeconds($expectedCompletionTime);
                
                $item->update([
                    'is_delayed' => true,
                    'delay_seconds' => $delaySeconds,
                ]);
            } else {
                $item->update([
                    'is_delayed' => false,
                    'delay_seconds' => 0,
                ]);
            }
        }
    }
}
