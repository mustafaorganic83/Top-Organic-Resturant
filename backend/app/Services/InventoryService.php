<?php

namespace App\Services;

use App\Models\Warehouse;
use App\Models\InventoryItem;
use App\Models\StockLevel;
use App\Models\StockBatch;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class InventoryService
{
    /**
     * Receive stock (purchase/transfer in)
     */
    public function receiveStock(array $data): StockMovement
    {
        return DB::transaction(function () use ($data) {
            $warehouse = Warehouse::findOrFail($data['warehouse_id']);
            $item = InventoryItem::findOrFail($data['inventory_item_id']);

            // Create movement
            $movement = StockMovement::create([
                'tenant_id' => tenant('id'),
                'warehouse_id' => $warehouse->id,
                'inventory_item_id' => $item->id,
                'movement_number' => $this->generateMovementNumber('RCV'),
                'type' => $data['type'] ?? 'receipt',
                'movement_date' => $data['movement_date'] ?? today(),
                'quantity' => $data['quantity'],
                'unit' => $data['unit'] ?? $item->base_unit,
                'quantity_base' => $this->convertToBaseUnit($data['quantity'], $data['unit'] ?? $item->base_unit, $item),
                'unit_cost' => $data['unit_cost'] ?? 0,
                'total_cost' => ($data['quantity'] * ($data['unit_cost'] ?? 0)),
                'batch_number' => $data['batch_number'] ?? null,
                'location_id' => $data['location_id'] ?? null,
                'purchase_order_id' => $data['purchase_order_id'] ?? null,
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => 'completed',
                'created_by' => auth()->id(),
            ]);

            // Create or update batch if tracking
            if ($warehouse->track_batches || $item->track_batches) {
                $this->createOrUpdateBatch($warehouse, $item, $movement, $data);
            }

            // Update stock level
            $this->updateStockLevel($warehouse->id, $item->id, $movement->quantity_base, 'increase');

            // Update average cost
            $this->updateAverageCost($item, $data['unit_cost'] ?? 0, $movement->quantity_base);

            return $movement;
        });
    }

    /**
     * Issue stock (consumption/sale/transfer out)
     */
    public function issueStock(array $data): StockMovement
    {
        return DB::transaction(function () use ($data) {
            $warehouse = Warehouse::findOrFail($data['warehouse_id']);
            $item = InventoryItem::findOrFail($data['inventory_item_id']);

            $quantityBase = $this->convertToBaseUnit($data['quantity'], $data['unit'] ?? $item->base_unit, $item);

            // Check stock availability
            if (!$warehouse->allow_negative_stock) {
                $this->checkStockAvailability($warehouse->id, $item->id, $quantityBase);
            }

            // Determine cost based on costing method
            $unitCost = $this->calculateIssueCost($item, $warehouse, $quantityBase);

            // Create movement
            $movement = StockMovement::create([
                'tenant_id' => tenant('id'),
                'warehouse_id' => $warehouse->id,
                'inventory_item_id' => $item->id,
                'movement_number' => $this->generateMovementNumber('ISS'),
                'type' => $data['type'] ?? 'issue',
                'movement_date' => $data['movement_date'] ?? today(),
                'quantity' => $data['quantity'],
                'unit' => $data['unit'] ?? $item->base_unit,
                'quantity_base' => $quantityBase,
                'unit_cost' => $unitCost,
                'total_cost' => $quantityBase * $unitCost,
                'order_id' => $data['order_id'] ?? null,
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => 'completed',
                'created_by' => auth()->id(),
            ]);

            // Issue from batches using FIFO/FEFO
            if ($warehouse->track_batches || $item->track_batches) {
                $this->issueFromBatches($warehouse, $item, $quantityBase, $movement);
            }

            // Update stock level
            $this->updateStockLevel($warehouse->id, $item->id, $quantityBase, 'decrease');

            return $movement;
        });
    }

    /**
     * Create or update batch
     */
    protected function createOrUpdateBatch(Warehouse $warehouse, InventoryItem $item, StockMovement $movement, array $data): StockBatch
    {
        $batchNumber = $data['batch_number'] ?? $this->generateBatchNumber();

        $batch = StockBatch::firstOrCreate([
            'warehouse_id' => $warehouse->id,
            'inventory_item_id' => $item->id,
            'batch_number' => $batchNumber,
        ], [
            'manufacturing_date' => $data['manufacturing_date'] ?? null,
            'expiry_date' => $data['expiry_date'] ?? null,
            'location_id' => $data['location_id'] ?? null,
            'unit_cost' => $data['unit_cost'] ?? 0,
            'purchase_order_id' => $data['purchase_order_id'] ?? null,
            'supplier_id' => $data['supplier_id'] ?? null,
        ]);

        // Update batch quantities
        $batch->increment('quantity', $movement->quantity_base);
        $batch->available_quantity = $batch->quantity - $batch->reserved_quantity;
        $batch->total_cost = $batch->quantity * $batch->unit_cost;

        // Calculate shelf life
        if ($batch->expiry_date) {
            $batch->shelf_life_remaining_days = now()->diffInDays($batch->expiry_date, false);
        }

        $batch->save();

        return $batch;
    }

    /**
     * Issue from batches using FIFO or FEFO
     */
    protected function issueFromBatches(Warehouse $warehouse, InventoryItem $item, float $quantity, StockMovement $movement): void
    {
        $remainingQuantity = $quantity;

        // Get batches based on method
        $batches = $item->track_expiry
            ? $this->getBatchesFEFO($warehouse->id, $item->id)
            : $this->getBatchesFIFO($warehouse->id, $item->id);

        foreach ($batches as $batch) {
            if ($remainingQuantity <= 0) break;

            $issueQuantity = min($batch->available_quantity, $remainingQuantity);

            // Decrease batch quantity
            $batch->decrement('quantity', $issueQuantity);
            $batch->available_quantity = $batch->quantity - $batch->reserved_quantity;
            $batch->total_cost = $batch->quantity * $batch->unit_cost;
            $batch->save();

            $remainingQuantity -= $issueQuantity;
        }
    }

    /**
     * Get batches using FIFO (First In First Out)
     */
    protected function getBatchesFIFO(string $warehouseId, string $itemId)
    {
        return StockBatch::where('warehouse_id', $warehouseId)
            ->where('inventory_item_id', $itemId)
            ->where('status', 'active')
            ->where('available_quantity', '>', 0)
            ->orderBy('created_at')
            ->get();
    }

    /**
     * Get batches using FEFO (First Expired First Out)
     */
    protected function getBatchesFEFO(string $warehouseId, string $itemId)
    {
        return StockBatch::where('warehouse_id', $warehouseId)
            ->where('inventory_item_id', $itemId)
            ->where('status', 'active')
            ->where('available_quantity', '>', 0)
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '>', now())
            ->orderBy('expiry_date')
            ->get();
    }

    /**
     * Adjust stock (variance from physical count)
     */
    public function adjustStock(array $data): StockMovement
    {
        return DB::transaction(function () use ($data) {
            $warehouse = Warehouse::findOrFail($data['warehouse_id']);
            $item = InventoryItem::findOrFail($data['inventory_item_id']);

            $quantityBase = $this->convertToBaseUnit($data['quantity'], $data['unit'] ?? $item->base_unit, $item);

            // Create movement
            $movement = StockMovement::create([
                'tenant_id' => tenant('id'),
                'warehouse_id' => $warehouse->id,
                'inventory_item_id' => $item->id,
                'movement_number' => $this->generateMovementNumber('ADJ'),
                'type' => 'adjustment',
                'movement_date' => $data['movement_date'] ?? today(),
                'quantity' => $data['quantity'],
                'unit' => $data['unit'] ?? $item->base_unit,
                'quantity_base' => $quantityBase,
                'unit_cost' => $data['unit_cost'] ?? $item->average_cost,
                'total_cost' => $quantityBase * ($data['unit_cost'] ?? $item->average_cost),
                'adjustment_id' => $data['adjustment_id'] ?? null,
                'count_id' => $data['count_id'] ?? null,
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => 'completed',
                'created_by' => auth()->id(),
            ]);

            // Update stock level
            $operation = $quantityBase >= 0 ? 'increase' : 'decrease';
            $this->updateStockLevel($warehouse->id, $item->id, abs($quantityBase), $operation);

            return $movement;
        });
    }

    /**
     * Record stock consumption (recipe-based)
     */
    public function recordConsumption(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $movements = [];

            foreach ($data['items'] as $item) {
                $movements[] = $this->issueStock([
                    'warehouse_id' => $data['warehouse_id'],
                    'inventory_item_id' => $item['inventory_item_id'],
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'] ?? null,
                    'type' => 'consumption',
                    'order_id' => $data['order_id'] ?? null,
                    'reference' => $data['reference'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ]);
            }

            return $movements;
        });
    }

    /**
     * Get available batches for item (FIFO/FEFO)
     */
    public function getAvailableBatches(string $warehouseId, string $itemId): array
    {
        $item = InventoryItem::findOrFail($itemId);
        $warehouse = Warehouse::findOrFail($warehouseId);

        // Use FEFO if item tracks expiry, otherwise FIFO
        $batches = $item->track_expiry
            ? $this->getBatchesFEFO($warehouseId, $itemId)
            : $this->getBatchesFIFO($warehouseId, $itemId);

        return $batches->map(function ($batch) {
            return [
                'id' => $batch->id,
                'batch_number' => $batch->batch_number,
                'expiry_date' => $batch->expiry_date,
                'available_quantity' => $batch->available_quantity,
                'unit_cost' => $batch->unit_cost,
                'shelf_life_remaining_days' => $batch->shelf_life_remaining_days,
            ];
        })->toArray();
    }

    /**
     * Update stock level
     */
    protected function updateStockLevel(string $warehouseId, string $itemId, float $quantity, string $operation): void
    {
        $stockLevel = StockLevel::firstOrCreate([
            'warehouse_id' => $warehouseId,
            'inventory_item_id' => $itemId,
        ]);

        if ($operation === 'increase') {
            $stockLevel->increment('quantity', $quantity);
        } else {
            $stockLevel->decrement('quantity', $quantity);
        }

        $stockLevel->available_quantity = $stockLevel->quantity - $stockLevel->reserved_quantity;
        $stockLevel->last_movement_at = now();

        // Update total value
        $item = InventoryItem::find($itemId);
        if ($item) {
            $stockLevel->total_value = $stockLevel->quantity * $item->average_cost;
            $stockLevel->average_cost = $item->average_cost;
        }

        $stockLevel->save();
    }

    /**
     * Update average cost
     */
    protected function updateAverageCost(InventoryItem $item, float $newCost, float $newQuantity): void
    {
        $currentValue = $item->average_cost * $this->getTotalStock($item->id);
        $newValue = $newCost * $newQuantity;
        $totalQuantity = $this->getTotalStock($item->id) + $newQuantity;

        if ($totalQuantity > 0) {
            $item->average_cost = ($currentValue + $newValue) / $totalQuantity;
            $item->last_purchase_cost = $newCost;
            $item->save();
        }
    }

    /**
     * Calculate issue cost based on costing method
     */
    protected function calculateIssueCost(InventoryItem $item, Warehouse $warehouse, float $quantity): float
    {
        return match ($item->costing_method) {
            'fifo' => $this->calculateFIFOCost($warehouse->id, $item->id, $quantity),
            'specific' => 0, // Will be specified per batch
            default => $item->average_cost,
        };
    }

    /**
     * Calculate FIFO cost
     */
    protected function calculateFIFOCost(string $warehouseId, string $itemId, float $quantity): float
    {
        $batches = $this->getBatchesFIFO($warehouseId, $itemId);
        $remainingQty = $quantity;
        $totalCost = 0;

        foreach ($batches as $batch) {
            if ($remainingQty <= 0) break;

            $qtyFromBatch = min($batch->available_quantity, $remainingQty);
            $totalCost += $qtyFromBatch * $batch->unit_cost;
            $remainingQty -= $qtyFromBatch;
        }

        return $quantity > 0 ? $totalCost / $quantity : 0;
    }

    protected function convertToBaseUnit(float $quantity, string $unit, InventoryItem $item): float
    {
        // Simple conversion - enhance based on your needs
        return $quantity;
    }

    protected function checkStockAvailability(string $warehouseId, string $itemId, float $quantity): void
    {
        $stockLevel = StockLevel::where('warehouse_id', $warehouseId)
            ->where('inventory_item_id', $itemId)
            ->first();

        if (!$stockLevel || $stockLevel->available_quantity < $quantity) {
            throw new \Exception('Insufficient stock available');
        }
    }

    protected function getTotalStock(string $itemId): float
    {
        return StockLevel::where('inventory_item_id', $itemId)->sum('quantity');
    }

    protected function generateMovementNumber(string $prefix): string
    {
        return $prefix . '-' . now()->format('Ymd') . '-' . str_pad(StockMovement::whereDate('created_at', today())->count() + 1, 4, '0', STR_PAD_LEFT);
    }

    protected function generateBatchNumber(): string
    {
        return 'BATCH-' . now()->format('YmdHis');
    }
}
