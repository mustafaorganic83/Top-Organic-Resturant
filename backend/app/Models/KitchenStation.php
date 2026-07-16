<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KitchenStation extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'restaurant_id',
        'branch_id',
        'name',
        'name_en',
        'code',
        'description',
        'type',
        'color',
        'icon',
        'sort_order',
        'max_concurrent_orders',
        'default_prep_time_minutes',
        'printer_name',
        'printer_ip',
        'printer_settings',
        'is_active',
        'auto_print',
        'created_by',
    ];

    protected $casts = [
        'printer_settings' => 'array',
        'is_active' => 'boolean',
        'auto_print' => 'boolean',
        'max_concurrent_orders' => 'integer',
        'default_prep_time_minutes' => 'integer',
        'sort_order' => 'integer',
    ];

    // Relationships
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

    public function queueItems(): HasMany
    {
        return $this->hasMany(KitchenQueue::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Scopes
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

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    // Helper Methods
    public function getCurrentLoad(): int
    {
        return $this->queueItems()
            ->whereIn('status', ['pending', 'preparing', 'cooking'])
            ->count();
    }

    public function isAtCapacity(): bool
    {
        return $this->getCurrentLoad() >= $this->max_concurrent_orders;
    }

    public function getLocalizedName(): string
    {
        return app()->getLocale() === 'ar' ? $this->name : ($this->name_en ?? $this->name);
    }
}
