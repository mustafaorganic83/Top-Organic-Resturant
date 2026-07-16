<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\StockLevel;
use App\Models\Warehouse;
use Illuminate\Support\Collection;

class PurchaseRequestService
{
    /**
     * Generate purchase requests based on reorder points
     */
    public function generateAutoPurchaseRequests(?string $warehouseId = null): Collection
    {
        $query = StockLevel::with(['inventoryItem', 'warehouse'])
            ->whereHas('inventoryItem', function ($q) {
                $q->where('is_purchasable', true)
                    ->where('is_active', true);
            });

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        $stockLevels = $query->get();

        $requests = collect();

        foreach ($stockLevels as $stockLevel) {
            $item = $stockLevel->inventoryItem;

            // Check if stock is at or below reorder point
            if ($stockLevel->available_quantity <= $item->reorder_point) {
                $quantityNeeded = $this->calculateQuantityNeeded($stockLevel, $item);

                if ($quantityNeeded > 0) {
                    $requests->push([
                        'warehouse_id' => $stockLevel->warehouse_id,
                        'warehouse_name' => $stockLevel->warehouse->name,
                        'inventory_item_id' => $item->id,
                        'item_code' => $item->code,
                        'item_name' => $item->name,
                        'current_stock' => $stockLevel->available_quantity,
                        'minimum_stock' => $item->minimum_stock,
                        'maximum_stock' => $item->maximum_stock,
                        'reorder_point' => $item->reorder_point,
                        'reorder_quantity' => $item->reorder_quantity,
                        'recommended_quantity' => $quantityNeeded,
                        'unit' => $item->purchase_unit ?? $item->base_unit,
                        'estimated_cost' => $quantityNeeded * $item->last_purchase_cost,
                        'supplier_id' => $item->primary_supplier_id,
                        'lead_time_days' => $item->lead_time_days,
                        'expected_delivery' => now()->addDays($item->lead_time_days)->format('Y-m-d'),
                        'urgency' => $this->calculateUrgency($stockLevel, $item),
                    ]);
                }
            }
        }

        return $requests->sortByDesc('urgency');
    }

    /**
     * Calculate quantity needed to reach maximum stock
     */
    protected function calculateQuantityNeeded(StockLevel $stockLevel, InventoryItem $item): float
    {
        // Default: use configured reorder quantity
        if ($item->reorder_quantity > 0) {
            return $item->reorder_quantity;
        }

        // Otherwise, calculate to reach maximum stock
        if ($item->maximum_stock > 0) {
            return $item->maximum_stock - $stockLevel->available_quantity;
        }

        // Fallback: calculate to reach 2x minimum stock
        return ($item->minimum_stock * 2) - $stockLevel->available_quantity;
    }

    /**
     * Calculate urgency level (1-5, 5 being most urgent)
     */
    protected function calculateUrgency(StockLevel $stockLevel, InventoryItem $item): int
    {
        $availableStock = $stockLevel->available_quantity;
        $minimumStock = $item->minimum_stock;

        // Out of stock = Critical
        if ($availableStock <= 0) {
            return 5;
        }

        // Below 25% of minimum = Very High
        if ($availableStock <= ($minimumStock * 0.25)) {
            return 4;
        }

        // Below 50% of minimum = High
        if ($availableStock <= ($minimumStock * 0.50)) {
            return 3;
        }

        // Below 75% of minimum = Medium
        if ($availableStock <= ($minimumStock * 0.75)) {
            return 2;
        }

        // At or below minimum = Low
        return 1;
    }

    /**
     * Get items critical low stock
     */
    public function getCriticalLowStockItems(?string $warehouseId = null): Collection
    {
        $requests = $this->generateAutoPurchaseRequests($warehouseId);

        return $requests->filter(fn($r) => $r['urgency'] >= 4);
    }

    /**
     * Generate purchase request summary by supplier
     */
    public function generatePurchaseRequestBySupplier(?string $warehouseId = null): array
    {
        $requests = $this->generateAutoPurchaseRequests($warehouseId);

        $grouped = $requests->groupBy('supplier_id');

        return $grouped->map(function ($items, $supplierId) {
            return [
                'supplier_id' => $supplierId,
                'total_items' => $items->count(),
                'total_estimated_cost' => $items->sum('estimated_cost'),
                'items' => $items->toArray(),
            ];
        })->values()->toArray();
    }

    /**
     * Get forecast based on consumption patterns
     */
    public function getForecast(string $itemId, string $warehouseId, int $days = 30): array
    {
        // Get recent movements for consumption calculation
        $movements = \App\Models\StockMovement::where('warehouse_id', $warehouseId)
            ->where('inventory_item_id', $itemId)
            ->whereIn('type', ['issue', 'consumption'])
            ->where('movement_date', '>=', now()->subDays($days))
            ->orderBy('movement_date', 'desc')
            ->get();

        if ($movements->isEmpty()) {
            return [
                'daily_consumption' => 0,
                'forecast_days' => $days,
                'forecasted_consumption' => 0,
                'current_stock' => 0,
                'stock_out_date' => null,
                'reorder_recommended' => false,
            ];
        }

        $totalConsumed = $movements->sum('quantity_base');
        $dailyConsumption = $totalConsumed / $days;

        $currentStock = StockLevel::where('warehouse_id', $warehouseId)
            ->where('inventory_item_id', $itemId)
            ->value('available_quantity') ?? 0;

        $daysUntilStockOut = $dailyConsumption > 0 
            ? $currentStock / $dailyConsumption 
            : null;

        $item = InventoryItem::find($itemId);
        $reorderRecommended = $daysUntilStockOut && $daysUntilStockOut <= ($item->lead_time_days ?? 7);

        return [
            'daily_consumption' => round($dailyConsumption, 2),
            'forecast_days' => $days,
            'forecasted_consumption' => round($dailyConsumption * $days, 2),
            'current_stock' => $currentStock,
            'days_until_stock_out' => $daysUntilStockOut ? round($daysUntilStockOut, 1) : null,
            'stock_out_date' => $daysUntilStockOut ? now()->addDays($daysUntilStockOut)->format('Y-m-d') : null,
            'reorder_recommended' => $reorderRecommended,
        ];
    }
}
