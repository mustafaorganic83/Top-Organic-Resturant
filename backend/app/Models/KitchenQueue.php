<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KitchenQueue extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'kitchen_queue';

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'order_id',
        'order_item_id',
        'kitchen_station_id',
        'queue_number',
        'sequence_number',
        'priority',
        'status',
        'previous_status',
        'assigned_to_chef_id',
        'assigned_at',
        'estimated_prep_time_minutes',
        'queued_at',
        'started_at',
        'cooking_at',
        'ready_at',
        'served_at',
        'cancelled_at',
        'prep_duration_seconds',
        'cook_duration_seconds',
        'total_duration_seconds',
        'is_delayed',
        'delay_seconds',
        'delay_reason',
        'special_instructions',
        'chef_notes',
        'printed',
        'printed_at',
        'print_count',
        'bumped_by',
        'bumped_at',
        'created_by',
    ];

    protected $casts = [
        'queued_at' => 'datetime',
        'started_at' => 'datetime',
        'cooking_at' => 'datetime',
        'ready_at' => 'datetime',
        'served_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'assigned_at' => 'datetime',
        'printed_at' => 'datetime',
        'bumped_at' => 'datetime',
        'is_delayed' => 'boolean',
        'printed' => 'boolean',
        'sequence_number' => 'integer',
        'estimated_prep_time_minutes' => 'integer',
        'prep_duration_seconds' => 'integer',
        'cook_duration_seconds' => 'integer',
        'total_duration_seconds' => 'integer',
        'delay_seconds' => 'integer',
        'print_count' => 'integer',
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

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function kitchenStation(): BelongsTo
    {
        return $this->belongsTo(KitchenStation::class);
    }

    public function assignedChef(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_chef_id');
    }

    public function timers(): HasMany
    {
        return $this->hasMany(KitchenTimer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function bumper(): BelongsTo
    {
        return $this->belongsTo(User::class, 'bumped_by');
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopePreparing($query)
    {
        return $query->where('status', 'preparing');
    }

    public function scopeCooking($query)
    {
        return $query->where('status', 'cooking');
    }

    public function scopeReady($query)
    {
        return $query->where('status', 'ready');
    }

    public function scopeServed($query)
    {
        return $query->where('status', 'served');
    }

    public function scopeDelayed($query)
    {
        return $query->where('is_delayed', true);
    }

    public function scopeByStation($query, string $stationId)
    {
        return $query->where('kitchen_station_id', $stationId);
    }

    public function scopeByChef($query, string $chefId)
    {
        return $query->where('assigned_to_chef_id', $chefId);
    }

    public function scopeByPriority($query, string $priority)
    {
        return $query->where('priority', $priority);
    }

    public function scopeOrderedByPriority($query)
    {
        return $query->orderByRaw("FIELD(priority, 'urgent', 'high', 'normal', 'low')")
            ->orderBy('queued_at');
    }

    // Helper Methods
    public function getElapsedMinutes(): int
    {
        return $this->queued_at->diffInMinutes(now());
    }

    public function isOverdue(): bool
    {
        return $this->getElapsedMinutes() > $this->estimated_prep_time_minutes;
    }

    public function getRemainingMinutes(): int
    {
        $remaining = $this->estimated_prep_time_minutes - $this->getElapsedMinutes();
        return max(0, $remaining);
    }
}
