<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChefShift extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'chef_id',
        'kitchen_station_id',
        'started_at',
        'ended_at',
        'is_active',
        'orders_completed',
        'avg_prep_time_minutes',
        'quality_issues',
        'breaks',
        'total_break_minutes',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'is_active' => 'boolean',
        'orders_completed' => 'integer',
        'quality_issues' => 'integer',
        'total_break_minutes' => 'integer',
        'avg_prep_time_minutes' => 'decimal:2',
        'breaks' => 'array',
    ];

    // Relationships
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function chef(): BelongsTo
    {
        return $this->belongsTo(User::class, 'chef_id');
    }

    public function kitchenStation(): BelongsTo
    {
        return $this->belongsTo(KitchenStation::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByChef($query, string $chefId)
    {
        return $query->where('chef_id', $chefId);
    }

    public function scopeByBranch($query, string $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    // Helper Methods
    public function getDurationMinutes(): int
    {
        $end = $this->ended_at ?? now();
        return $this->started_at->diffInMinutes($end);
    }

    public function getWorkingMinutes(): int
    {
        return $this->getDurationMinutes() - $this->total_break_minutes;
    }

    public function addBreak(array $breakData): void
    {
        $breaks = $this->breaks ?? [];
        $breaks[] = $breakData;
        
        $this->update([
            'breaks' => $breaks,
            'total_break_minutes' => collect($breaks)->sum('duration_minutes'),
        ]);
    }
}
