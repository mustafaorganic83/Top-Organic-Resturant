<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KitchenPerformanceMetrics extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'kitchen_station_id',
        'chef_id',
        'metric_date',
        'total_orders',
        'completed_orders',
        'cancelled_orders',
        'avg_prep_time_minutes',
        'avg_cook_time_minutes',
        'avg_total_time_minutes',
        'fastest_time_minutes',
        'slowest_time_minutes',
        'on_time_orders',
        'delayed_orders',
        'on_time_percentage',
        'avg_delay_minutes',
        'quality_issues',
        'remakes',
        'customer_complaints',
        'items_per_hour',
        'peak_concurrent_orders',
    ];

    protected $casts = [
        'metric_date' => 'date',
        'total_orders' => 'integer',
        'completed_orders' => 'integer',
        'cancelled_orders' => 'integer',
        'on_time_orders' => 'integer',
        'delayed_orders' => 'integer',
        'quality_issues' => 'integer',
        'remakes' => 'integer',
        'customer_complaints' => 'integer',
        'peak_concurrent_orders' => 'integer',
        'avg_prep_time_minutes' => 'decimal:2',
        'avg_cook_time_minutes' => 'decimal:2',
        'avg_total_time_minutes' => 'decimal:2',
        'fastest_time_minutes' => 'decimal:2',
        'slowest_time_minutes' => 'decimal:2',
        'on_time_percentage' => 'decimal:2',
        'avg_delay_minutes' => 'decimal:2',
        'items_per_hour' => 'decimal:2',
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

    public function kitchenStation(): BelongsTo
    {
        return $this->belongsTo(KitchenStation::class);
    }

    public function chef(): BelongsTo
    {
        return $this->belongsTo(User::class, 'chef_id');
    }

    // Scopes
    public function scopeByBranch($query, string $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    public function scopeByStation($query, string $stationId)
    {
        return $query->where('kitchen_station_id', $stationId);
    }

    public function scopeByChef($query, string $chefId)
    {
        return $query->where('chef_id', $chefId);
    }

    public function scopeForDate($query, string $date)
    {
        return $query->where('metric_date', $date);
    }

    public function scopeDateRange($query, string $startDate, string $endDate)
    {
        return $query->whereBetween('metric_date', [$startDate, $endDate]);
    }
}
