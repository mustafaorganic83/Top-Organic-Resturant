<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockLevel extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'warehouse_id',
        'inventory_item_id',
        'location_id',
        'quantity',
        'reserved_quantity',
        'available_quantity',
        'total_value',
        'average_cost',
        'last_movement_at',
        'last_count_at',
    ];

    protected $casts = [
        'quantity' => 'decimal:4',
        'reserved_quantity' => 'decimal:4',
        'available_quantity' => 'decimal:4',
        'total_value' => 'decimal:2',
        'average_cost' => 'decimal:4',
        'last_movement_at' => 'datetime',
        'last_count_at' => 'datetime',
    ];

    // ==========================================
    // RELATIONSHIPS
    // ==========================================

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(WarehouseLocation::class, 'location_id');
    }

    // ==========================================
    // SCOPES
    // ==========================================

    public function scopeAvailable($query)
    {
        return $query->where('available_quantity', '>', 0);
    }

    public function scopeLowStock($query)
    {
        return $query->whereHas('inventoryItem', function ($q) {
            $q->whereColumn('stock_levels.quantity', '<=', 'inventory_items.minimum_stock');
        });
    }

    public function scopeByWarehouse($query, string $warehouseId)
    {
        return $query->where('warehouse_id', $warehouseId);
    }

    // ==========================================
    // METHODS
    // ==========================================

    /**
     * Check if stock is low
     */
    public function isLow(): bool
    {
        if (!$this->inventoryItem) {
            return false;
        }

        return $this->quantity <= $this->inventoryItem->minimum_stock;
    }

    /**
     * Check if stock needs reorder
     */
    public function needsReorder(): bool
    {
        if (!$this->inventoryItem) {
            return false;
        }

        return $this->quantity <= $this->inventoryItem->reorder_point;
    }

    /**
     * Get stock status
     */
    public function getStatus(): string
    {
        if ($this->quantity <= 0) {
            return 'out_of_stock';
        }

        if ($this->isLow()) {
            return 'low_stock';
        }

        if ($this->needsReorder()) {
            return 'reorder_needed';
        }

        if ($this->inventoryItem && $this->quantity >= $this->inventoryItem->maximum_stock) {
            return 'overstock';
        }

        return 'in_stock';
    }
}
