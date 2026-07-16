<?php

namespace App\Services;

use App\Models\KitchenTimer;
use App\Models\KitchenQueue;
use App\Events\KitchenTimerAlert;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class KitchenTimerService
{
    /**
     * Create timer for queue item
     */
    public function createTimer(array $data): KitchenTimer
    {
        return KitchenTimer::create([
            'kitchen_queue_id' => $data['kitchen_queue_id'],
            'order_item_id' => $data['order_item_id'],
            'name' => $data['name'],
            'duration_seconds' => $data['duration_seconds'],
            'type' => $data['type'] ?? 'cook',
            'status' => 'ready',
            'alert_enabled' => $data['alert_enabled'] ?? true,
            'alert_before_seconds' => $data['alert_before_seconds'] ?? 60,
            'created_by' => auth()->id(),
        ]);
    }

    /**
     * Start timer
     */
    public function startTimer(string $timerId): KitchenTimer
    {
        $timer = KitchenTimer::findOrFail($timerId);
        
        $timer->update([
            'status' => 'running',
            'started_at' => now(),
            'remaining_seconds' => $timer->duration_seconds,
        ]);

        return $timer;
    }

    /**
     * Pause timer
     */
    public function pauseTimer(string $timerId): KitchenTimer
    {
        $timer = KitchenTimer::findOrFail($timerId);
        
        if ($timer->status !== 'running') {
            throw new \Exception('Timer is not running');
        }

        $elapsed = now()->diffInSeconds($timer->started_at);
        
        $timer->update([
            'status' => 'paused',
            'paused_at' => now(),
            'elapsed_seconds' => $elapsed,
            'remaining_seconds' => $timer->duration_seconds - $elapsed,
        ]);

        return $timer;
    }

    /**
     * Resume timer
     */
    public function resumeTimer(string $timerId): KitchenTimer
    {
        $timer = KitchenTimer::findOrFail($timerId);
        
        if ($timer->status !== 'paused') {
            throw new \Exception('Timer is not paused');
        }

        $timer->update([
            'status' => 'running',
            'started_at' => now()->subSeconds($timer->elapsed_seconds),
            'paused_at' => null,
        ]);

        return $timer;
    }

    /**
     * Complete timer
     */
    public function completeTimer(string $timerId): KitchenTimer
    {
        $timer = KitchenTimer::findOrFail($timerId);
        
        $timer->update([
            'status' => 'completed',
            'completed_at' => now(),
            'elapsed_seconds' => $timer->started_at ? now()->diffInSeconds($timer->started_at) : 0,
            'remaining_seconds' => 0,
        ]);

        return $timer;
    }

    /**
     * Cancel timer
     */
    public function cancelTimer(string $timerId): KitchenTimer
    {
        $timer = KitchenTimer::findOrFail($timerId);
        
        $timer->update([
            'status' => 'cancelled',
        ]);

        return $timer;
    }

    /**
     * Get active timers for queue item
     */
    public function getActiveTimers(string $queueItemId): Collection
    {
        return KitchenTimer::where('kitchen_queue_id', $queueItemId)
            ->whereIn('status', ['ready', 'running', 'paused'])
            ->orderBy('created_at')
            ->get();
    }

    /**
     * Get running timers for branch
     */
    public function getRunningTimers(string $branchId): Collection
    {
        return KitchenTimer::whereHas('kitchenQueue', function ($query) use ($branchId) {
                $query->where('branch_id', $branchId);
            })
            ->where('status', 'running')
            ->with(['kitchenQueue.orderItem.menuItem', 'kitchenQueue.order'])
            ->get();
    }

    /**
     * Update timer progress (called periodically)
     */
    public function updateTimerProgress(string $timerId): KitchenTimer
    {
        $timer = KitchenTimer::findOrFail($timerId);
        
        if ($timer->status !== 'running') {
            return $timer;
        }

        $elapsed = now()->diffInSeconds($timer->started_at);
        $remaining = max(0, $timer->duration_seconds - $elapsed);

        $timer->update([
            'elapsed_seconds' => $elapsed,
            'remaining_seconds' => $remaining,
        ]);

        // Check if timer is complete
        if ($remaining <= 0) {
            $this->completeTimer($timerId);
        }

        // Check if alert should be sent
        if ($timer->alert_enabled && 
            !$timer->alert_sent && 
            $remaining <= $timer->alert_before_seconds &&
            $remaining > 0) {
            $this->sendTimerAlert($timer);
        }

        return $timer;
    }

    /**
     * Send timer alert
     */
    protected function sendTimerAlert(KitchenTimer $timer): void
    {
        $timer->update([
            'alert_sent' => true,
            'alert_sent_at' => now(),
        ]);

        // Broadcast alert event
        broadcast(new KitchenTimerAlert($timer));
    }

    /**
     * Bulk update all running timers
     */
    public function updateAllRunningTimers(string $branchId): void
    {
        $runningTimers = $this->getRunningTimers($branchId);

        foreach ($runningTimers as $timer) {
            $this->updateTimerProgress($timer->id);
        }
    }

    /**
     * Create auto timer based on queue item
     */
    public function createAutoTimer(KitchenQueue $queueItem): ?KitchenTimer
    {
        // Get default prep time
        $prepTime = $queueItem->estimated_prep_time_minutes;
        
        if (!$prepTime) {
            return null;
        }

        return $this->createTimer([
            'kitchen_queue_id' => $queueItem->id,
            'order_item_id' => $queueItem->order_item_id,
            'name' => "Prep: {$queueItem->orderItem->name}",
            'duration_seconds' => $prepTime * 60,
            'type' => 'prep',
            'alert_before_seconds' => 120, // Alert 2 minutes before
        ]);
    }

    /**
     * Add time to timer (for delays)
     */
    public function addTime(string $timerId, int $additionalSeconds): KitchenTimer
    {
        $timer = KitchenTimer::findOrFail($timerId);
        
        $timer->update([
            'duration_seconds' => $timer->duration_seconds + $additionalSeconds,
            'remaining_seconds' => $timer->remaining_seconds + $additionalSeconds,
        ]);

        return $timer;
    }

    /**
     * Get timer statistics for period
     */
    public function getTimerStats(string $branchId, string $startDate, string $endDate): array
    {
        $timers = KitchenTimer::whereHas('kitchenQueue', function ($query) use ($branchId) {
                $query->where('branch_id', $branchId);
            })
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'completed')
            ->get();

        $totalTimers = $timers->count();
        $onTime = $timers->where('elapsed_seconds', '<=', function ($timer) {
            return $timer->duration_seconds;
        })->count();

        return [
            'total_timers' => $totalTimers,
            'on_time' => $onTime,
            'late' => $totalTimers - $onTime,
            'avg_elapsed_seconds' => $timers->avg('elapsed_seconds'),
            'avg_duration_seconds' => $timers->avg('duration_seconds'),
            'on_time_percentage' => $totalTimers > 0 ? ($onTime / $totalTimers) * 100 : 0,
        ];
    }
}
