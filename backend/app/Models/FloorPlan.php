<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FloorPlan extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'restaurant_id',
        'branch_id',
        'name',
        'name_en',
        'description',
        'floor_number',
        'width',
        'height',
        'background_image',
        'grid_settings',
        'design_data',
        'is_active',
        'sort_order',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'floor_number' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
        'grid_settings' => 'array',
        'design_data' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    // ==========================================
    // RELATIONSHIPS
    // ==========================================

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function areas(): HasMany
    {
        return $this->hasMany(TableArea::class);
    }

    public function tables(): HasMany
    {
        return $this->hasMany(RestaurantTable::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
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

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('floor_number');
    }

    // ==========================================
    // METHODS
    // ==========================================

    /**
     * Get total table count
     */
    public function getTotalTablesAttribute(): int
    {
        return $this->tables()->count();
    }

    /**
     * Get total capacity
     */
    public function getTotalCapacityAttribute(): int
    {
        return $this->tables()->sum('max_capacity');
    }

    /**
     * Get available tables count
     */
    public function getAvailableTablesCountAttribute(): int
    {
        return $this->tables()->where('status', 'available')->count();
    }

    /**
     * Get occupied tables count
     */
    public function getOccupiedTablesCountAttribute(): int
    {
        return $this->tables()->where('status', 'occupied')->count();
    }

    /**
     * Check if floor has capacity
     */
    public function hasCapacity(int $partySize): bool
    {
        $availableTables = $this->tables()
            ->where('status', 'available')
            ->where('max_capacity', '>=', $partySize)
            ->exists();

        return $availableTables;
    }

    /**
     * Get floor status summary
     */
    public function getStatusSummary(): array
    {
        $tables = $this->tables()->get();

        return [
            'total' => $tables->count(),
            'available' => $tables->where('status', 'available')->count(),
            'occupied' => $tables->where('status', 'occupied')->count(),
            'reserved' => $tables->where('status', 'reserved')->count(),
            'cleaning' => $tables->where('status', 'cleaning')->count(),
            'maintenance' => $tables->where('status', 'maintenance')->count(),
            'blocked' => $tables->where('status', 'blocked')->count(),
        ];
    }

    /**
     * Export floor plan design
     */
    public function exportDesign(): array
    {
        return [
            'floor_plan' => [
                'id' => $this->id,
                'name' => $this->name,
                'floor_number' => $this->floor_number,
                'dimensions' => [
                    'width' => $this->width,
                    'height' => $this->height,
                ],
                'grid_settings' => $this->grid_settings,
            ],
            'areas' => $this->areas()->active()->get()->map(function ($area) {
                return [
                    'id' => $area->id,
                    'name' => $area->name,
                    'type' => $area->type,
                    'position' => $area->position,
                    'color' => $area->color,
                ];
            }),
            'tables' => $this->tables()->active()->get()->map(function ($table) {
                return [
                    'id' => $table->id,
                    'number' => $table->table_number,
                    'shape' => $table->shape,
                    'capacity' => $table->max_capacity,
                    'position' => $table->position,
                ];
            }),
        ];
    }
}
