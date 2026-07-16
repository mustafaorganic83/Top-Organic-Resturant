<?php

namespace App\Services;

use App\Models\WaitingList;
use App\Models\Customer;
use App\Models\RestaurantTable;
use App\Services\NotificationService;
use App\Services\TableAssignmentService;
use Illuminate\Support\Facades\DB;

class WaitingListService
{
    public function __construct(
        protected NotificationService $notificationService,
        protected TableAssignmentService $tableAssignmentService
    ) {}

    /**
     * Add customer to waiting list
     */
    public function addToWaitingList(array $data): WaitingList
    {
        return DB::transaction(function () use ($data) {
            // Find or create customer
            $customer = null;
            if (!empty($data['customer_phone'])) {
                $customer = Customer::firstOrCreate(
                    ['phone' => $data['customer_phone']],
                    [
                        'name' => $data['customer_name'],
                        'tenant_id' => tenant('id'),
                        'restaurant_id' => $data['restaurant_id'],
                    ]
                );
            }

            // Get next position in queue
            $position = $this->getNextQueuePosition($data['branch_id']);

            // Generate queue number
            $queueNumber = $this->generateQueueNumber($data['branch_id']);

            // Estimate wait time
            $estimatedWaitMinutes = $this->estimateWaitTime(
                $data['branch_id'],
                $data['party_size'],
                $data['area_preference'] ?? 'any'
            );

            // Create waiting list entry
            $waitingEntry = WaitingList::create([
                'tenant_id' => tenant('id'),
                'restaurant_id' => $data['restaurant_id'],
                'branch_id' => $data['branch_id'],
                'queue_number' => $queueNumber,
                'position' => $position,
                'customer_id' => $customer?->id,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'party_size' => $data['party_size'],
                'area_preference' => $data['area_preference'] ?? 'any',
                'special_requests' => $data['special_requests'] ?? null,
                'joined_at' => now(),
                'estimated_wait_minutes' => $estimatedWaitMinutes,
                'estimated_ready_at' => now()->addMinutes($estimatedWaitMinutes),
                'status' => 'waiting',
                'created_by' => auth()->id(),
            ]);

            // Send confirmation SMS
            if ($data['send_sms'] ?? true) {
                $this->notificationService->sendWaitingListConfirmation($waitingEntry);
            }

            return $waitingEntry;
        });
    }

    /**
     * Mark waiting list entry as ready
     */
    public function markAsReady(string $waitingListId, ?string $tableId = null): WaitingList
    {
        return DB::transaction(function () use ($waitingListId, $tableId) {
            $entry = WaitingList::findOrFail($waitingListId);

            $entry->update([
                'status' => 'ready',
                'status_changed_at' => now(),
                'assigned_table_id' => $tableId,
            ]);

            // Notify customer
            $this->notificationService->sendWaitingListReady($entry);

            $entry->update([
                'notified_at' => now(),
                'sms_sent' => true,
            ]);

            return $entry;
        });
    }

    /**
     * Mark as seated
     */
    public function markAsSeated(string $waitingListId, string $tableId): WaitingList
    {
        return DB::transaction(function () use ($waitingListId, $tableId) {
            $entry = WaitingList::findOrFail($waitingListId);

            $entry->update([
                'status' => 'seated',
                'seated_at' => now(),
                'assigned_table_id' => $tableId,
                'assigned_by' => auth()->id(),
            ]);

            // Update table status
            $table = RestaurantTable::find($tableId);
            $table?->update(['status' => 'occupied']);

            // Update positions for remaining entries
            $this->updateQueuePositions($entry->branch_id);

            return $entry;
        });
    }

    /**
     * Remove from waiting list
     */
    public function removeFromWaitingList(string $waitingListId, string $reason = 'left'): WaitingList
    {
        return DB::transaction(function () use ($waitingListId, $reason) {
            $entry = WaitingList::findOrFail($waitingListId);

            $entry->update([
                'status' => $reason === 'no_show' ? 'no_show' : 'cancelled',
            ]);

            // Update positions
            $this->updateQueuePositions($entry->branch_id);

            return $entry;
        });
    }

    /**
     * Get next position in queue
     */
    protected function getNextQueuePosition(string $branchId): int
    {
        return WaitingList::where('branch_id', $branchId)
            ->where('status', 'waiting')
            ->max('position') + 1 ?? 1;
    }

    /**
     * Generate queue number
     */
    protected function generateQueueNumber(string $branchId): string
    {
        $prefix = 'Q';
        $date = now()->format('ymd');
        $sequence = str_pad(
            WaitingList::where('branch_id', $branchId)
                ->whereDate('created_at', today())
                ->count() + 1,
            3,
            '0',
            STR_PAD_LEFT
        );
        
        return "{$prefix}-{$date}-{$sequence}";
    }

    /**
     * Estimate wait time
     */
    protected function estimateWaitTime(string $branchId, int $partySize, string $areaPreference): int
    {
        // Count parties ahead in queue
        $partiesAhead = WaitingList::where('branch_id', $branchId)
            ->where('status', 'waiting')
            ->count();

        // Get average table turnover time (default 90 minutes)
        $avgTurnoverTime = 90;

        // Check current availability
        $table = $this->tableAssignmentService->findBestTable(
            $branchId,
            $partySize,
            now(),
            $areaPreference
        );

        if ($table) {
            // Table available now
            return 5;
        }

        // Estimate based on parties ahead and turnover time
        $estimatedMinutes = ($partiesAhead * 15) + 15; // 15 min per party + base wait

        return min($estimatedMinutes, 120); // Cap at 2 hours
    }

    /**
     * Update queue positions after removal
     */
    protected function updateQueuePositions(string $branchId): void
    {
        $waitingEntries = WaitingList::where('branch_id', $branchId)
            ->where('status', 'waiting')
            ->orderBy('joined_at')
            ->get();

        $position = 1;
        foreach ($waitingEntries as $entry) {
            $entry->update(['position' => $position++]);
        }
    }

    /**
     * Auto-assign tables to waiting list
     */
    public function autoAssignTables(string $branchId): int
    {
        $assigned = 0;

        $waitingEntries = WaitingList::where('branch_id', $branchId)
            ->where('status', 'waiting')
            ->orderBy('position')
            ->get();

        foreach ($waitingEntries as $entry) {
            $table = $this->tableAssignmentService->findBestTable(
                $branchId,
                $entry->party_size,
                now(),
                $entry->area_preference
            );

            if ($table) {
                $this->markAsReady($entry->id, $table->id);
                $assigned++;
            }
        }

        return $assigned;
    }

    /**
     * Get current queue status
     */
    public function getQueueStatus(string $branchId): array
    {
        $waiting = WaitingList::where('branch_id', $branchId)
            ->where('status', 'waiting')
            ->orderBy('position')
            ->get();

        return [
            'total_waiting' => $waiting->count(),
            'average_wait_time' => $waiting->avg('estimated_wait_minutes') ?? 0,
            'longest_wait' => $waiting->max('estimated_wait_minutes') ?? 0,
            'entries' => $waiting,
        ];
    }
}
