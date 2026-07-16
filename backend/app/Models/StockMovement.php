<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'tenant_id',
        'warehouse_id',
        'inventory_item_id',
        'movement_number',
        'type',
        'movement_date',
        'reference',
        'quantity',
        'unit',
        'quantity_base',
        'batch_id',
        'batch_number',
        'location_id',
        'unit_cost',
        'total_cost',
        'purchase_order_id',
        'order_id',
        'transfer_id',
        'count_id',
        'adjustment_id',
        'from_warehouse_id',
        'to_warehouse_id',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'movement_date' => 'date',
        'quantity' => 'decimal:4',
        'quantity_base' => 'decimal:4',
        'unit_cost' => 'decimal:4',
        'total_cost' => 'decimal:2',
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

    public function batch(): BelongsTo
    {
        return $this->belongsTo(StockBatch::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(WarehouseLocation::class, 'location_id');
    }

    public function fromWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'from_warehouse_id');
    }

    public function toWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'to_warehouse_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ==========================================
    // SCOPES
    // ==========================================

    public function scopeByType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function scopeByWarehouse($query, string $warehouseId)
    {
        return $query->where('warehouse_id', $warehouseId);
    }

    public function scopeByDate($query, $startDate, $endDate = null)
    {
        $query->whereDate('movement_date', '>=', $startDate);
        
        if ($endDate) {
            $query->whereDate('movement_date', '<=', $endDate);
        }
        
        return $query;
    }

    public function scopeReceipts($query)
    {
        return $query->where('type', 'receipt');
    }

    public function scopeIssues($query)
    {
        return $query->where('type', 'issue');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    // ==========================================
    // METHODS
    // ==========================================

    /**
     * Check if movement is inbound
     */
    public function isInbound(): bool
    {
        return in_array($this->type, ['receipt', 'transfer_in', 'adjustment']);
    }

    /**
     * Check if movement is outbound
     */
    public function isOutbound(): bool
    {
        return in_array($this->type, ['issue', 'transfer_out', 'consumption', 'waste']);
    }
}
