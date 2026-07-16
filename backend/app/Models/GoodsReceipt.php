<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class GoodsReceipt extends Model
{
    use HasFactory, SoftDeletes;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'purchase_order_id',
        'supplier_id',
        'grn_number',
        'received_date',
        'delivery_note_number',
        'vehicle_number',
        'driver_name',
        'received_by',
        'inspected_by',
        'status',
        'inspection_status',
        'inspection_notes',
        'rejection_reason',
        'quality_checks',
        'invoice_received',
        'invoice_number',
        'invoice_amount',
        'notes',
        'photos',
    ];

    protected $casts = [
        'received_date' => 'datetime',
        'quality_checks' => 'array',
        'invoice_received' => 'boolean',
        'invoice_amount' => 'decimal:2',
        'photos' => 'array',
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
            if (empty($model->grn_number)) {
                $model->grn_number = self::generateGRNNumber();
            }
        });
    }

    public static function generateGRNNumber(): string
    {
        $year = now()->format('Y');
        $month = now()->format('m');
        $lastGRN = self::whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->latest('created_at')
            ->first();
        $number = $lastGRN ? intval(substr($lastGRN->grn_number, -4)) + 1 : 1;
        return "GRN-{$year}{$month}-" . str_pad($number, 4, '0', STR_PAD_LEFT);
    }

    // ============================================
    // RELATIONSHIPS
    // ============================================

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }

    public function receivedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function inspectedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }

    // ============================================
    // SCOPES
    // ============================================

    public function scopePendingInspection($query)
    {
        return $query->where('inspection_status', 'pending');
    }

    public function scopeByPurchaseOrder($query, $poId)
    {
        return $query->where('purchase_order_id', $poId);
    }

    // ============================================
    // HELPER METHODS
    // ============================================

    public function startInspection(string $inspectorId): bool
    {
        if ($this->inspection_status !== 'pending') {
            return false;
        }

        $this->update([
            'inspection_status' => 'in_progress',
            'inspected_by' => $inspectorId,
        ]);

        return true;
    }

    public function completeInspection(string $result, ?string $notes = null): bool
    {
        if ($this->inspection_status !== 'in_progress') {
            return false;
        }

        $this->update([
            'inspection_status' => $result, // passed or failed
            'inspection_notes' => $notes,
        ]);

        if ($result === 'passed') {
            $this->accept();
        } elseif ($result === 'failed') {
            $this->reject($notes);
        }

        return true;
    }

    public function accept(): void
    {
        $this->update(['status' => 'accepted']);

        // Add items to inventory
        foreach ($this->items as $item) {
            if ($item->accepted_quantity > 0) {
                $item->addToInventory();
            }
        }

        // Update PO status
        $this->purchaseOrder->updateReceivingStatus();
    }

    public function reject(?string $reason = null): void
    {
        $this->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
        ]);

        // Update PO status
        $this->purchaseOrder->updateReceivingStatus();
    }

    public function partiallyAccept(): void
    {
        $this->update(['status' => 'partially_accepted']);
        
        // Add accepted items to inventory
        foreach ($this->items as $item) {
            if ($item->accepted_quantity > 0) {
                $item->addToInventory();
            }
        }

        // Update PO status
        $this->purchaseOrder->updateReceivingStatus();
    }

    public function getTotalAcceptedQuantity(): float
    {
        return $this->items->sum('accepted_quantity');
    }

    public function getTotalRejectedQuantity(): float
    {
        return $this->items->sum('rejected_quantity');
    }

    public function getAcceptanceRate(): float
    {
        $total = $this->items->sum('received_quantity');
        $accepted = $this->getTotalAcceptedQuantity();
        
        return $total > 0 ? ($accepted / $total) * 100 : 0;
    }
}
