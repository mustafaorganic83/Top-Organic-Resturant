<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Quotation extends Model
{
    use HasFactory, SoftDeletes;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'rfq_id',
        'supplier_id',
        'tenant_id',
        'quotation_number',
        'submission_date',
        'valid_until',
        'total_amount',
        'currency',
        'tax_percentage',
        'tax_amount',
        'discount_percentage',
        'discount_amount',
        'grand_total',
        'delivery_days',
        'payment_terms',
        'terms_and_conditions',
        'status',
        'rank',
        'evaluation_score',
        'document_url',
        'notes',
        'rejection_reason',
    ];

    protected $casts = [
        'submission_date' => 'date',
        'valid_until' => 'date',
        'total_amount' => 'decimal:2',
        'tax_percentage' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'discount_percentage' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'delivery_days' => 'integer',
        'rank' => 'integer',
        'evaluation_score' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
            if (empty($model->quotation_number)) {
                $model->quotation_number = self::generateQuotationNumber();
            }
        });

        static::created(function ($model) {
            $model->rfq->updateQuotationsCount();
        });
    }

    public static function generateQuotationNumber(): string
    {
        $year = now()->format('Y');
        $lastQuotation = self::whereYear('created_at', $year)
            ->latest('created_at')
            ->first();
        $number = $lastQuotation ? intval(substr($lastQuotation->quotation_number, -5)) + 1 : 1;
        return "QUO-{$year}-" . str_pad($number, 5, '0', STR_PAD_LEFT);
    }

    // ============================================
    // RELATIONSHIPS
    // ============================================

    public function rfq(): BelongsTo
    {
        return $this->belongsTo(RFQ::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class);
    }

    // ============================================
    // SCOPES
    // ============================================

    public function scopeBySupplier($query, $supplierId)
    {
        return $query->where('supplier_id', $supplierId);
    }

    public function scopeAccepted($query)
    {
        return $query->where('status', 'accepted');
    }

    public function scopeValid($query)
    {
        return $query->where('valid_until', '>=', now()->toDateString());
    }

    // ============================================
    // HELPER METHODS
    // ============================================

    public function calculateTotals(): void
    {
        $subtotal = $this->items->sum('subtotal');
        $discountAmount = $subtotal * ($this->discount_percentage / 100);
        $afterDiscount = $subtotal - $discountAmount;
        $taxAmount = $afterDiscount * ($this->tax_percentage / 100);
        $grandTotal = $afterDiscount + $taxAmount;

        $this->update([
            'total_amount' => $subtotal,
            'discount_amount' => $discountAmount,
            'tax_amount' => $taxAmount,
            'grand_total' => $grandTotal,
        ]);
    }

    public function isValid(): bool
    {
        return $this->valid_until->isFuture();
    }

    public function accept(): bool
    {
        if ($this->status !== 'submitted' && $this->status !== 'under_review') {
            return false;
        }

        $this->update(['status' => 'accepted']);
        return true;
    }

    public function reject(string $reason): bool
    {
        $this->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
        ]);
        return true;
    }

    public function evaluateScore(): float
    {
        // Simple scoring: price (50%), delivery time (30%), supplier rating (20%)
        $priceScore = $this->calculatePriceScore();
        $deliveryScore = $this->calculateDeliveryScore();
        $supplierScore = $this->supplier->performance_score ?? 0;

        $totalScore = ($priceScore * 0.5) + ($deliveryScore * 0.3) + ($supplierScore * 0.2);
        
        $this->update(['evaluation_score' => $totalScore]);
        return $totalScore;
    }

    private function calculatePriceScore(): float
    {
        $allQuotations = Quotation::where('rfq_id', $this->rfq_id)->get();
        $minPrice = $allQuotations->min('grand_total');
        $maxPrice = $allQuotations->max('grand_total');
        
        if ($maxPrice == $minPrice) return 100;
        
        // Lower price = higher score
        return 100 - (($this->grand_total - $minPrice) / ($maxPrice - $minPrice) * 100);
    }

    private function calculateDeliveryScore(): float
    {
        if (!$this->delivery_days) return 50;
        
        // Shorter delivery = higher score
        if ($this->delivery_days <= 7) return 100;
        if ($this->delivery_days <= 14) return 80;
        if ($this->delivery_days <= 30) return 60;
        return 40;
    }
}
