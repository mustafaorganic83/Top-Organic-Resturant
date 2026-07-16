<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class StockBatch extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'warehouse_id',
        'inventory_item_id',
        'location_id',
        'batch_number',
        'serial_number',
        'manufacturing_date',
        'expiry_date',
        'shelf_life_remaining_days',
        'quantity',
        'reserved_quantity',
        'available_quantity',
        'unit_cost',
        'total_cost',
        'purchase_order_id',
        'supplier_id',
        'status',
        'notes',
    ];

    protected $casts = [
        'manufacturing_date' => 'date',
        'expiry_date' => 'date',
        'shelf_life_remaining_days' => 'integer',
        'quantity' => 'decimal:4',
        'reserved_quantity' => 'decimal:4',
        'available_quantity' => 'decimal:4',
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

    public function location(): BelongsTo
    {
        return $this->belongsTo(WarehouseLocation::class, 'location_id');
    }

    // ==========================================
    // SCOPES
    // ==========================================

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeAvailable($query)
    {
        return $query->where('available_quantity', '>', 0);
    }

    public function scopeExpiring($query, int $days = 30)
    {
        return $query->whereNotNull('expiry_date')
            ->where('expiry_date', '<=', now()->addDays($days))
            ->where('expiry_date', '>', now());
    }

    public function scopeExpired($query)
    {
        return $query->whereNotNull('expiry_date')
            ->where('expiry_date', '<=', now());
    }

    public function scopeFIFO($query)
    {
        return $query->orderBy('created_at');
    }

    public function scopeFEFO($query)
    {
        return $query->whereNotNull('expiry_date')
            ->orderBy('expiry_date');
    }

    // ==========================================
    // METHODS
    // ==========================================

    /**
     * Check if batch is expired
     */
    public function isExpired(): bool
    {
        if (!$this->expiry_date) {
            return false;
        }

        return $this->expiry_date->isPast();
    }

    /**
     * Check if batch is expiring soon
     */
    public function isExpiringSoon(int $days = 30): bool
    {
        if (!$this->expiry_date) {
            return false;
        }

        return $this->expiry_date->between(now(), now()->addDays($days));
    }

    /**
     * Get expiry status
     */
    public function getExpiryStatus(): string
    {
        if (!$this->expiry_date) {
            return 'no_expiry';
        }

        if ($this->isExpired()) {
            return 'expired';
        }

        $daysUntilExpiry = now()->diffInDays($this->expiry_date, false);

        if ($daysUntilExpiry <= 7) {
            return 'critical'; // Expires in 7 days or less
        } elseif ($daysUntilExpiry <= 30) {
            return 'warning'; // Expires in 30 days or less
        }

        return 'good';
    }

    /**
     * Update shelf life remaining
     */
    public function updateShelfLife(): void
    {
        if ($this->expiry_date) {
            $this->shelf_life_remaining_days = now()->diffInDays($this->expiry_date, false);
            $this->save();
        }
    }

    /**
     * Mark as expired
     */
    public function markAsExpired(): void
    {
        $this->status = 'expired';
        $this->save();
    }
}
