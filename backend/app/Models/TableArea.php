<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TableArea extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'restaurant_id',
        'branch_id',
        'floor_plan_id',
        'name',
        'name_en',
        'type',
        'description',
        'smoking_allowed',
        'requires_reservation',
        'is_premium',
        'minimum_spend',
        'area_charge',
        'max_capacity',
        'total_tables',
        'total_seats',
        'position',
        'color',
        'icon',
        'is_active',
        'sort_order',
        'created_by',
    ];

    protected $casts = [
        'smoking_allowed' => 'boolean',
        'requires_reservation' => 'boolean',
        'is_premium' => 'boolean',
        'minimum_spend' => 'decimal:2',
        'area_charge' => 'decimal:2',
        'max_capacity' => 'integer',
        'total_tables' => 'integer',
        'total_seats' => 'integer',
        'position' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    // ==========================================
    // RELATIONSHIPS
    // ==========================================

    public function floorPlan(): BelongsTo
    {
        return $this->belongsTo(FloorPlan::class);
    }

    public function tables(): HasMany
    {
        return $this->hasMany(RestaurantTable::class, 'area_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'area_id');
    }

    // ==========================================
    // SCOPES
    // ==========================================

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function scopeByBranch($query, string $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    public function scopeIndoor($query)
    {
        return $query->where('type', 'indoor');
    }

    public function scopeOutdoor($query)
    {
        return $query->where('type', 'outdoor');
    }

    public function scopeVip($query)
    {
        return $query->where('type', 'vip');
    }

    public function scopePrivate($query)
    {
        return $query->where('type', 'private');
    }

    public function scopePremium($query)
    {
        return $query->where('is_premium', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    // ==========================================
    // METHODS
    // ==========================================

    /**
     * Update area statistics
     */
    public function updateStatistics(): void
    {
        $this->update([
            'total_tables' => $this->tables()->count(),
            'total_seats' => $this->tables()->sum('max_capacity'),
        ]);
    }

    /**
     * Get available tables
     */
    public function getAvailableTables(int $partySize = null)
    {
        $query = $this->tables()->where('status', 'available')->active();

        if ($partySize) {
            $query->where('max_capacity', '>=', $partySize)
                  ->where('min_capacity', '<=', $partySize);
        }

        return $query->get();
    }

    /**
     * Check if area has capacity
     */
    public function hasCapacity(int $partySize): bool
    {
        return $this->getAvailableTables($partySize)->isNotEmpty();
    }

    /**
     * Get area utilization percentage
     */
    public function getUtilizationPercentage(): float
    {
        $total = $this->tables()->count();
        
        if ($total === 0) {
            return 0;
        }

        $occupied = $this->tables()->whereIn('status', ['occupied', 'reserved'])->count();

        return round(($occupied / $total) * 100, 2);
    }

    /**
     * Get localized name
     */
    public function getLocalizedName(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();

        if ($locale === 'en' && $this->name_en) {
            return $this->name_en;
        }

        return $this->name;
    }
}
