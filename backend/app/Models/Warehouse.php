<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Warehouse extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'restaurant_id',
        'branch_id',
        'code',
        'name',
        'name_en',
        'type',
        'description',
        'address',
        'city',
        'phone',
        'manager_id',
        'is_main',
        'allow_negative_stock',
        'track_batches',
        'track_expiry',
        'settings',
        'is_active',
        'sort_order',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_main' => 'boolean',
        'allow_negative_stock' => 'boolean',
        'track_batches' => 'boolean',
        'track_expiry' => 'boolean',
        'settings' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    // ==========================================
    // RELATIONSHIPS
    // ==========================================

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function locations(): HasMany
    {
        return $this->hasMany(WarehouseLocation::class);
    }

    public function stockLevels(): HasMany
    {
        return $this->hasMany(StockLevel::class);
    }

    public function stockBatches(): HasMany
    {
        return $this->hasMany(StockBatch::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function transfersFrom(): HasMany
    {
        return $this->hasMany(StockTransfer::class, 'from_warehouse_id');
    }

    public function transfersTo(): HasMany
    {
        return $this->hasMany(StockTransfer::class, 'to_warehouse_id');
    }

    public function physicalCounts(): HasMany
    {
        return $this->hasMany(PhysicalCount::class);
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(StockAdjustment::class);
    }

    // ==========================================
    // SCOPES
    // ==========================================

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByBranch($query, string $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function scopeCentral($query)
    {
        return $query->where('type', 'central');
    }

    public function scopeMain($query)
    {
        return $query->where('is_main', true);
    }

    // ==========================================
    // METHODS
    // ==========================================

    /**
     * Get total stock value
     */
    public function getTotalStockValue(): float
    {
        return $this->stockLevels()->sum('total_value');
    }

    /**
     * Get total items count
     */
    public function getTotalItemsCount(): int
    {
        return $this->stockLevels()->where('quantity', '>', 0)->count();
    }

    /**
     * Get low stock items
     */
    public function getLowStockItems()
    {
        return $this->stockLevels()
            ->with('inventoryItem')
            ->whereHas('inventoryItem', function ($query) {
                $query->whereColumn('stock_levels.quantity', '<=', 'inventory_items.minimum_stock');
            })
            ->get();
    }

    /**
     * Get items nearing expiry
     */
    public function getItemsNearingExpiry(int $days = 30)
    {
        return $this->stockBatches()
            ->with('inventoryItem')
            ->where('status', 'active')
            ->where('quantity', '>', 0)
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<=', now()->addDays($days))
            ->orderBy('expiry_date')
            ->get();
    }

    /**
     * Check if item is in stock
     */
    public function hasStock(string $itemId, float $quantity = 0): bool
    {
        $stock = $this->stockLevels()
            ->where('inventory_item_id', $itemId)
            ->first();

        if (!$stock) {
            return false;
        }

        return $stock->available_quantity >= $quantity;
    }
}
