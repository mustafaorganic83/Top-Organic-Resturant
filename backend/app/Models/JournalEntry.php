<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class JournalEntry extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'restaurant_id',
        'branch_id',
        'entry_number',
        'entry_type',
        'entry_date',
        'fiscal_year_id',
        'fiscal_period_id',
        'source_type',
        'source_id',
        'source_model',
        'description',
        'notes',
        'reference',
        'total_debit',
        'total_credit',
        'currency',
        'status',
        'posted_at',
        'posted_by',
        'voided_at',
        'voided_by',
        'void_reason',
        'is_recurring',
        'recurring_template_id',
        'requires_approval',
        'approved_at',
        'approved_by',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'entry_date' => 'date',
        'total_debit' => 'decimal:2',
        'total_credit' => 'decimal:2',
        'posted_at' => 'datetime',
        'voided_at' => 'datetime',
        'is_recurring' => 'boolean',
        'requires_approval' => 'boolean',
        'approved_at' => 'datetime',
    ];

    // ==========================================
    // RELATIONSHIPS
    // ==========================================

    public function lines(): HasMany
    {
        return $this->hasMany(JournalEntryLine::class);
    }

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(FiscalYear::class);
    }

    public function fiscalPeriod(): BelongsTo
    {
        return $this->belongsTo(FiscalPeriod::class);
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    // ==========================================
    // SCOPES
    // ==========================================

    public function scopePosted($query)
    {
        return $query->where('status', 'posted');
    }

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    public function scopeByPeriod($query, $startDate, $endDate)
    {
        return $query->whereBetween('entry_date', [$startDate, $endDate]);
    }

    public function scopeBySource($query, string $sourceType)
    {
        return $query->where('source_type', $sourceType);
    }

    // ==========================================
    // METHODS
    // ==========================================

    /**
     * Check if entry is balanced
     */
    public function isBalanced(): bool
    {
        return abs($this->total_debit - $this->total_credit) < 0.01;
    }

    /**
     * Post the journal entry
     */
    public function post(): bool
    {
        if ($this->status === 'posted') {
            return false;
        }

        if (!$this->isBalanced()) {
            throw new \Exception('Journal entry is not balanced');
        }

        $this->status = 'posted';
        $this->posted_at = now();
        $this->posted_by = auth()->id();
        $this->save();

        // Update account balances
        foreach ($this->lines as $line) {
            $line->account->updateBalance();
        }

        return true;
    }

    /**
     * Void the journal entry
     */
    public function void(string $reason): bool
    {
        if ($this->status !== 'posted') {
            return false;
        }

        $this->status = 'voided';
        $this->voided_at = now();
        $this->voided_by = auth()->id();
        $this->void_reason = $reason;
        $this->save();

        // Update account balances
        foreach ($this->lines as $line) {
            $line->account->updateBalance();
        }

        return true;
    }

    /**
     * Calculate totals from lines
     */
    public function calculateTotals(): void
    {
        $this->total_debit = $this->lines()->sum('debit');
        $this->total_credit = $this->lines()->sum('credit');
        $this->save();
    }
}
