<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class RFQ extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'rfqs';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'tenant_id',
        'restaurant_id',
        'branch_id',
        'rfq_number',
        'title',
        'description',
        'issue_date',
        'submission_deadline',
        'opened_at',
        'status',
        'invited_suppliers',
        'quotations_received',
        'created_by',
        'awarded_to_supplier_id',
        'cancellation_reason',
    ];

    protected $casts = [
        'invited_suppliers' => 'array',
        'issue_date' => 'date',
        'submission_deadline' => 'date',
        'opened_at' => 'datetime',
        'quotations_received' => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
            if (empty($model->rfq_number)) {
                $model->rfq_number = self::generateRFQNumber();
            }
        });
    }

    public static function generateRFQNumber(): string
    {
        $year = now()->format('Y');
        $month = now()->format('m');
        $lastRFQ = self::whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->latest('created_at')
            ->first();
        $number = $lastRFQ ? intval(substr($lastRFQ->rfq_number, -4)) + 1 : 1;
        return "RFQ-{$year}{$month}-" . str_pad($number, 4, '0', STR_PAD_LEFT);
    }

    // ============================================
    // RELATIONSHIPS
    // ============================================

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(RFQItem::class);
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class);
    }

    public function awardedSupplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'awarded_to_supplier_id');
    }

    // ============================================
    // SCOPES
    // ============================================

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['issued', 'in_review']);
    }

    public function scopeByTenant($query, $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    // ============================================
    // HELPER METHODS
    // ============================================

    public function isOpen(): bool
    {
        return $this->status === 'issued' && 
               $this->submission_deadline->isFuture();
    }

    public function isClosed(): bool
    {
        return in_array($this->status, ['awarded', 'cancelled']);
    }

    public function canReceiveQuotations(): bool
    {
        return $this->status === 'issued' && 
               $this->submission_deadline->isFuture();
    }

    public function getTotalEstimatedValue(): float
    {
        return $this->items->sum(function($item) {
            return $item->quantity * ($item->estimated_unit_price ?? 0);
        });
    }

    public function getInvitedSuppliers(): array
    {
        if (empty($this->invited_suppliers)) {
            return [];
        }
        return Supplier::whereIn('id', $this->invited_suppliers)->get()->toArray();
    }

    public function updateQuotationsCount(): void
    {
        $this->update([
            'quotations_received' => $this->quotations()->count()
        ]);
    }

    public function awardToSupplier(string $supplierId): bool
    {
        $quotation = $this->quotations()
            ->where('supplier_id', $supplierId)
            ->where('status', 'accepted')
            ->first();

        if (!$quotation) {
            return false;
        }

        $this->update([
            'status' => 'awarded',
            'awarded_to_supplier_id' => $supplierId,
        ]);

        // Update all other quotations to rejected
        $this->quotations()
            ->where('supplier_id', '!=', $supplierId)
            ->update(['status' => 'rejected']);

        return true;
    }
}
