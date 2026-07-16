<?php

namespace App\Services;

use App\Models\StockBatch;
use App\Models\InventoryItem;
use App\Models\Warehouse;
use Illuminate\Support\Collection;

class BatchExpiryService
{
    /**
     * Get all batches expiring within specified days
     */
    public function getBatchesExpiringSoon(int $days = 30, ?string $warehouseId = null): Collection
    {
        $query = StockBatch::with(['inventoryItem', 'warehouse'])
            ->active()
            ->available()
            ->expiring($days);

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        return $query->get()->map(function ($batch) {
            return [
                'id' => $batch->id,
                'batch_number' => $batch->batch_number,
                'item_name' => $batch->inventoryItem->name,
                'item_code' => $batch->inventoryItem->code,
                'warehouse_name' => $batch->warehouse->name,
                'expiry_date' => $batch->expiry_date->format('Y-m-d'),
                'days_until_expiry' => now()->diffInDays($batch->expiry_date, false),
                'quantity' => $batch->available_quantity,
                'unit' => $batch->inventoryItem->base_unit,
                'value' => $batch->total_cost,
                'expiry_status' => $batch->getExpiryStatus(),
            ];
        });
    }

    /**
     * Get all expired batches
     */
    public function getExpiredBatches(?string $warehouseId = null): Collection
    {
        $query = StockBatch::with(['inventoryItem', 'warehouse'])
            ->active()
            ->expired();

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        return $query->get();
    }

    /**
     * Mark expired batches
     */
    public function markExpiredBatches(): int
    {
        $expiredBatches = StockBatch::active()
            ->expired()
            ->get();

        $count = 0;
        foreach ($expiredBatches as $batch) {
            $batch->markAsExpired();
            $count++;
        }

        return $count;
    }

    /**
     * Update shelf life for all batches
     */
    public function updateAllShelfLives(): int
    {
        $batches = StockBatch::active()
            ->whereNotNull('expiry_date')
            ->get();

        $count = 0;
        foreach ($batches as $batch) {
            $batch->updateShelfLife();
            $count++;
        }

        return $count;
    }

    /**
     * Get expiry alerts grouped by urgency
     */
    public function getExpiryAlerts(?string $warehouseId = null): array
    {
        $query = StockBatch::with(['inventoryItem', 'warehouse'])
            ->active()
            ->available()
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '>', now());

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        $batches = $query->get();

        return [
            'critical' => $batches->filter(fn($b) => $b->getExpiryStatus() === 'critical')->values(),
            'warning' => $batches->filter(fn($b) => $b->getExpiryStatus() === 'warning')->values(),
            'good' => $batches->filter(fn($b) => $b->getExpiryStatus() === 'good')->values(),
        ];
    }

    /**
     * Get items with no batch tracking but should have it
     */
    public function getItemsNeedingBatchTracking(): Collection
    {
        return InventoryItem::where('type', 'raw_material')
            ->where('track_batches', false)
            ->where('track_expiry', false)
            ->get();
    }

    /**
     * Suggest FEFO order for item
     */
    public function suggestFEFOOrder(string $itemId, string $warehouseId, float $requiredQuantity): array
    {
        $batches = StockBatch::where('inventory_item_id', $itemId)
            ->where('warehouse_id', $warehouseId)
            ->active()
            ->available()
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '>', now())
            ->orderBy('expiry_date')
            ->get();

        $allocation = [];
        $remaining = $requiredQuantity;

        foreach ($batches as $batch) {
            if ($remaining <= 0) break;

            $allocatedQty = min($batch->available_quantity, $remaining);
            
            $allocation[] = [
                'batch_id' => $batch->id,
                'batch_number' => $batch->batch_number,
                'expiry_date' => $batch->expiry_date->format('Y-m-d'),
                'allocated_quantity' => $allocatedQty,
                'unit_cost' => $batch->unit_cost,
                'days_until_expiry' => now()->diffInDays($batch->expiry_date, false),
            ];

            $remaining -= $allocatedQty;
        }

        return [
            'requested_quantity' => $requiredQuantity,
            'allocated_quantity' => $requiredQuantity - $remaining,
            'shortage' => $remaining > 0 ? $remaining : 0,
            'allocation' => $allocation,
        ];
    }

    /**
     * Generate expiry report
     */
    public function generateExpiryReport(?string $warehouseId = null): array
    {
        $critical = $this->getBatchesExpiringSoon(7, $warehouseId);
        $warning = $this->getBatchesExpiringSoon(30, $warehouseId)->filter(
            fn($b) => $b['days_until_expiry'] > 7
        );
        $expired = $this->getExpiredBatches($warehouseId);

        return [
            'summary' => [
                'critical_count' => $critical->count(),
                'critical_value' => $critical->sum('value'),
                'warning_count' => $warning->count(),
                'warning_value' => $warning->sum('value'),
                'expired_count' => $expired->count(),
                'expired_value' => $expired->sum('total_cost'),
            ],
            'critical_items' => $critical,
            'warning_items' => $warning,
            'expired_items' => $expired,
            'generated_at' => now()->toDateTimeString(),
        ];
    }
}
