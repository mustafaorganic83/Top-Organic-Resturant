<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhysicalCount extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'warehouse_id',
        'count_number',
        'type',
        'count_date',
        'scheduled_date',
        'status',
        'started_at',
        'completed_at',
        'approved_at',
        'total_items',
        'counted_items',
        'total_variance_quantity',
        'total_variance_value',
        'notes',
        'approval_notes',
        'created_by',
        'counted_by',
        'approved_by',
    ];

    protected $casts = [
        'count_date' => 'date',
        'scheduled_date' => 'date',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'approved_at' => 'datetime',
        'total_items' => 'integer',
        'counted_items' => 'integer',
        'total_variance_quantity' => 'decimal:4',
        'total_variance_value' => 'decimal:2',
    ];

    // ==========================================
    // RELATIONSHIPS
    // ==========================================

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PhysicalCountItem::class, 'count_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function counter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counted_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // ==========================================
    // SCOPES
    // ==========================================

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function scopePending($query)
    {
        return $query->whereIn('status', ['draft', 'in_progress']);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    // ==========================================
    // METHODS
    // ==========================================

    /**
     * Start the count
     */
    public function start(): void
    {
        $this->status = 'in_progress';
        $this->started_at = now();
        $this->save();
    }

    /**
     * Complete the count
     */
    public function complete(): void
    {
        $this->status = 'completed';
        $this->completed_at = now();
        $this->calculateTotals();
        $this->save();
    }

    /**
     * Approve the count
     */
    public function approve(?string $notes = null): void
    {
        $this->status = 'approved';
        $this->approved_at = now();
        $this->approved_by = auth()->id();
        $this->approval_notes = $notes;
        $this->save();
    }

    /**
     * Calculate totals from items
     */
    public function calculateTotals(): void
    {
        $this->total_items = $this->items()->count();
        $this->counted_items = $this->items()->where('is_counted', true)->count();
        $this->total_variance_quantity = $this->items()->sum('variance_quantity');
        $this->total_variance_value = $this->items()->sum('variance_value');
    }

    /**
     * Get variance percentage
     */
    public function getVariancePercentage(): float
    {
        $expectedValue = $this->items()->sum('expected_value');
        
        if ($expectedValue == 0) {
            return 0;
        }

        return ($this->total_variance_value / $expectedValue) * 100;
    }

    /**
     * Check if has significant variance
     */
    public function hasSignificantVariance(float $threshold = 5.0): bool
    {
        return abs($this->getVariancePercentage()) > $threshold;
    }

    /**
     * Get items with variance
     */
    public function getItemsWithVariance()
    {
        return $this->items()->where('has_variance', true)->get();
    }
}
