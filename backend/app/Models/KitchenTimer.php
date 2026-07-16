<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KitchenTimer extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'kitchen_queue_id',
        'order_item_id',
        'name',
        'duration_seconds',
        'type',
        'status',
        'started_at',
        'paused_at',
        'completed_at',
        'elapsed_seconds',
        'remaining_seconds',
        'alert_enabled',
        'alert_before_seconds',
        'alert_sent',
        'alert_sent_at',
        'created_by',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'paused_at' => 'datetime',
        'completed_at' => 'datetime',
        'alert_sent_at' => 'datetime',
        'duration_seconds' => 'integer',
        'elapsed_seconds' => 'integer',
        'remaining_seconds' => 'integer',
        'alert_before_seconds' => 'integer',
        'alert_enabled' => 'boolean',
        'alert_sent' => 'boolean',
    ];

    // Relationships
    public function kitchenQueue(): BelongsTo
    {
        return $this->belongsTo(KitchenQueue::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Scopes
    public function scopeRunning($query)
    {
        return $query->where('status', 'running');
    }

    public function scopePaused($query)
    {
        return $query->where('status', 'paused');
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['ready', 'running', 'paused']);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    // Helper Methods
    public function isRunning(): bool
    {
        return $this->status === 'running';
    }

    public function isPaused(): bool
    {
        return $this->status === 'paused';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function shouldSendAlert(): bool
    {
        return $this->alert_enabled 
            && !$this->alert_sent 
            && $this->remaining_seconds <= $this->alert_before_seconds
            && $this->remaining_seconds > 0;
    }

    public function getProgress(): float
    {
        if ($this->duration_seconds == 0) {
            return 0;
        }

        return ($this->elapsed_seconds / $this->duration_seconds) * 100;
    }
}
