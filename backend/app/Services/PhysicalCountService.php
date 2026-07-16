<?php

namespace App\Services;

use App\Models\PhysicalCount;
use App\Models\PhysicalCountItem;
use App\Models\Warehouse;
use App\Models\InventoryItem;
use App\Models\StockLevel;
use Illuminate\Support\Facades\DB;

class PhysicalCountService
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    /**
     * Create new physical count
     */
    public function createCount(array $data): PhysicalCount
    {
        return DB::transaction(function () use ($data) {
            $warehouse = Warehouse::findOrFail($data['warehouse_id']);

            $count = PhysicalCount::create([
                'tenant_id' => tenant('id'),
                'warehouse_id' => $warehouse->id,
                'count_number' => $this->generateCountNumber(),
                'type' => $data['type'] ?? 'cycle',
                'count_date' => $data['count_date'] ?? today(),
                'scheduled_date' => $data['scheduled_date'] ?? null,
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            // Add items to count
            if ($data['type'] === 'full') {
                $this->addAllItemsToCount($count);
            } elseif (isset($data['items'])) {
                $this->addSelectedItemsToCount($count, $data['items']);
            }

            return $count;
        });
    }

    /**
     * Add all warehouse items to count
     */
    protected function addAllItemsToCount(PhysicalCount $count): void
    {
        $stockLevels = StockLevel::where('warehouse_id', $count->warehouse_id)
            ->with('inventoryItem')
            ->get();

        foreach ($stockLevels as $stockLevel) {
            PhysicalCountItem::create([
                'count_id' => $count->id,
                'inventory_item_id' => $stockLevel->inventory_item_id,
                'expected_quantity' => $stockLevel->quantity,
                'expected_value' => $stockLevel->total_value,
            ]);
        }

        $count->total_items = $stockLevels->count();
        $count->save();
    }

    /**
     * Add selected items to count
     */
    protected function addSelectedItemsToCount(PhysicalCount $count, array $itemIds): void
    {
        foreach ($itemIds as $itemId) {
            $stockLevel = StockLevel::where('warehouse_id', $count->warehouse_id)
                ->where('inventory_item_id', $itemId)
                ->first();

            PhysicalCountItem::create([
                'count_id' => $count->id,
                'inventory_item_id' => $itemId,
                'expected_quantity' => $stockLevel->quantity ?? 0,
                'expected_value' => $stockLevel->total_value ?? 0,
            ]);
        }

        $count->total_items = count($itemIds);
        $count->save();
    }

    /**
     * Record counted quantity for item
     */
    public function recordCount(string $countId, string $itemId, array $data): PhysicalCountItem
    {
        $count = PhysicalCount::findOrFail($countId);
        
        if (!in_array($count->status, ['draft', 'in_progress'])) {
            throw new \Exception('Count is not in editable state');
        }

        $item = PhysicalCountItem::where('count_id', $countId)
            ->where('inventory_item_id', $itemId)
            ->firstOrFail();

        $item->update([
            'counted_quantity' => $data['counted_quantity'],
            'counted_value' => $data['counted_value'] ?? ($data['counted_quantity'] * $item->inventoryItem->average_cost),
            'variance_quantity' => $data['counted_quantity'] - $item->expected_quantity,
            'variance_value' => ($data['counted_value'] ?? ($data['counted_quantity'] * $item->inventoryItem->average_cost)) - $item->expected_value,
            'variance_percentage' => $item->expected_quantity > 0 
                ? (($data['counted_quantity'] - $item->expected_quantity) / $item->expected_quantity) * 100 
                : 0,
            'has_variance' => abs($data['counted_quantity'] - $item->expected_quantity) > 0.01,
            'variance_reason' => $data['variance_reason'] ?? null,
            'notes' => $data['notes'] ?? null,
            'is_counted' => true,
            'counted_at' => now(),
            'counted_by' => auth()->id(),
        ]);

        // Update count status if this is the first item
        if ($count->status === 'draft') {
            $count->start();
        }

        return $item->fresh();
    }

    /**
     * Complete the physical count
     */
    public function completeCount(string $countId): PhysicalCount
    {
        return DB::transaction(function () use ($countId) {
            $count = PhysicalCount::findOrFail($countId);

            if ($count->status !== 'in_progress') {
                throw new \Exception('Count must be in progress to complete');
            }

            $count->complete();

            return $count;
        });
    }

    /**
     * Approve and apply adjustments
     */
    public function approveAndApply(string $countId, ?string $notes = null): PhysicalCount
    {
        return DB::transaction(function () use ($countId, $notes) {
            $count = PhysicalCount::findOrFail($countId);

            if ($count->status !== 'completed') {
                throw new \Exception('Count must be completed before approval');
            }

            // Create adjustments for items with variance
            $itemsWithVariance = $count->getItemsWithVariance();

            foreach ($itemsWithVariance as $item) {
                $this->inventoryService->adjustStock([
                    'warehouse_id' => $count->warehouse_id,
                    'inventory_item_id' => $item->inventory_item_id,
                    'quantity' => $item->variance_quantity,
                    'unit' => $item->inventoryItem->base_unit,
                    'unit_cost' => $item->inventoryItem->average_cost,
                    'count_id' => $count->id,
                    'reference' => "Physical Count: {$count->count_number}",
                    'notes' => $item->variance_reason,
                ]);
            }

            // Approve the count
            $count->approve($notes);

            // Update last count date
            $stockLevels = StockLevel::where('warehouse_id', $count->warehouse_id)
                ->whereIn('inventory_item_id', $count->items()->pluck('inventory_item_id'))
                ->get();

            foreach ($stockLevels as $stockLevel) {
                $stockLevel->last_count_at = now();
                $stockLevel->save();
            }

            return $count;
        });
    }

    /**
     * Get items due for cycle count
     */
    public function getItemsDueForCycleCount(string $warehouseId, int $daysSinceLastCount = 90): array
    {
        $stockLevels = StockLevel::where('warehouse_id', $warehouseId)
            ->with('inventoryItem')
            ->where(function ($query) use ($daysSinceLastCount) {
                $query->whereNull('last_count_at')
                    ->orWhere('last_count_at', '<=', now()->subDays($daysSinceLastCount));
            })
            ->get();

        return $stockLevels->map(function ($stockLevel) {
            return [
                'item_id' => $stockLevel->inventory_item_id,
                'item_code' => $stockLevel->inventoryItem->code,
                'item_name' => $stockLevel->inventoryItem->name,
                'current_quantity' => $stockLevel->quantity,
                'last_count_date' => $stockLevel->last_count_at?->format('Y-m-d'),
                'days_since_count' => $stockLevel->last_count_at 
                    ? now()->diffInDays($stockLevel->last_count_at) 
                    : null,
            ];
        })->toArray();
    }

    /**
     * Generate variance report
     */
    public function generateVarianceReport(string $countId): array
    {
        $count = PhysicalCount::with(['items.inventoryItem'])->findOrFail($countId);
        $itemsWithVariance = $count->getItemsWithVariance();

        return [
            'count_number' => $count->count_number,
            'count_date' => $count->count_date->format('Y-m-d'),
            'total_items' => $count->total_items,
            'counted_items' => $count->counted_items,
            'items_with_variance' => $itemsWithVariance->count(),
            'total_variance_value' => $count->total_variance_value,
            'variance_percentage' => $count->getVariancePercentage(),
            'items' => $itemsWithVariance->map(function ($item) {
                return [
                    'item_code' => $item->inventoryItem->code,
                    'item_name' => $item->inventoryItem->name,
                    'expected' => $item->expected_quantity,
                    'counted' => $item->counted_quantity,
                    'variance_qty' => $item->variance_quantity,
                    'variance_value' => $item->variance_value,
                    'variance_percentage' => $item->variance_percentage,
                    'reason' => $item->variance_reason,
                ];
            }),
        ];
    }

    protected function generateCountNumber(): string
    {
        return 'CNT-' . now()->format('Ymd') . '-' . str_pad(
            PhysicalCount::whereDate('created_at', today())->count() + 1,
            4,
            '0',
            STR_PAD_LEFT
        );
    }
}
