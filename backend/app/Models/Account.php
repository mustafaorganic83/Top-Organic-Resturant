<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Account extends Model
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
        'category_id',
        'description',
        'sub_type',
        'parent_id',
        'level',
        'path',
        'normal_balance',
        'opening_balance',
        'current_balance',
        'opening_balance_date',
        'currency',
        'allow_multi_currency',
        'is_control_account',
        'is_reconcilable',
        'is_cost_center_required',
        'is_active',
        'is_system',
        'sort_order',
        'is_taxable',
        'default_tax_id',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'level' => 'integer',
        'opening_balance' => 'decimal:2',
        'current_balance' => 'decimal:2',
        'opening_balance_date' => 'date',
        'allow_multi_currency' => 'boolean',
        'is_control_account' => 'boolean',
        'is_reconcilable' => 'boolean',
        'is_cost_center_required' => 'boolean',
        'is_active' => 'boolean',
        'is_system' => 'boolean',
        'sort_order' => 'integer',
        'is_taxable' => 'boolean',
    ];

    // ==========================================
    // RELATIONSHIPS
    // ==========================================

    public function category(): BelongsTo
    {
        return $this->belongsTo(AccountCategory::class, 'category_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Account::class, 'parent_id');
    }

    public function journalEntryLines(): HasMany
    {
        return $this->hasMany(JournalEntryLine::class);
    }

    public function bankAccount(): HasMany
    {
        return $this->hasMany(BankAccount::class, 'gl_account_id');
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

    public function scopeBySubType($query, string $subType)
    {
        return $query->where('sub_type', $subType);
    }

    public function scopeParents($query)
    {
        return $query->whereNull('parent_id');
    }

    public function scopeControlAccounts($query)
    {
        return $query->where('is_control_account', true);
    }

    public function scopeReconcilable($query)
    {
        return $query->where('is_reconcilable', true);
    }

    // ==========================================
    // METHODS
    // ==========================================

    /**
     * Check if account is debit account
     */
    public function isDebit(): bool
    {
        return $this->normal_balance === 'debit';
    }

    /**
     * Check if account is credit account
     */
    public function isCredit(): bool
    {
        return $this->normal_balance === 'credit';
    }

    /**
     * Get account balance for period
     */
    public function getBalance($startDate = null, $endDate = null): float
    {
        $query = $this->journalEntryLines()
            ->whereHas('journalEntry', function ($q) use ($startDate, $endDate) {
                $q->where('status', 'posted');
                
                if ($startDate) {
                    $q->where('entry_date', '>=', $startDate);
                }
                
                if ($endDate) {
                    $q->where('entry_date', '<=', $endDate);
                }
            });

        $totalDebit = $query->sum('debit');
        $totalCredit = $query->sum('credit');

        return $this->isDebit() 
            ? ($totalDebit - $totalCredit) 
            : ($totalCredit - $totalDebit);
    }

    /**
     * Update current balance
     */
    public function updateBalance(): void
    {
        $this->current_balance = $this->opening_balance + $this->getBalance();
        $this->save();
    }

    /**
     * Check if account can be deleted
     */
    public function canDelete(): bool
    {
        // System accounts cannot be deleted
        if ($this->is_system) {
            return false;
        }

        // Accounts with transactions cannot be deleted
        if ($this->journalEntryLines()->exists()) {
            return false;
        }

        // Accounts with children cannot be deleted
        if ($this->children()->exists()) {
            return false;
        }

        return true;
    }
}
