<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PurchaseRequest extends Model
{
    use HasFactory, SoftDeletes;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'tenant_id',
        'restaurant_id',
        'branch_id',
        'pr_number',
        'title',
        'description',
        'requested_date',
        'required_by_date',
        'priority',
        'request_type',
        'requested_by',
        'department_id',
        'status',
        'approved_by',
        'approved_at',
        'approval_notes',
        'rejection_reason',
        'estimated_total',
        'budget_code',
        'converted_to_po_id',
        'notes',
    ];

    protected $casts = [
        'requested_date' => 'date',
        'required_by_date' => 'date',
        'approved_at' => 'datetime',
        'estimated_total' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
            if (empty($model->pr_number)) {
                $model->pr_number = self::generatePRNumber();
            }
        });
    }

    public static function generatePRNumber(): string
    {
        $year = now()->format('Y');
        $month = now()->format('m');
        $lastPR = self::whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->latest('created_at')
            ->first();
        $number = $lastPR ? intval(substr($lastPR->pr_number, -4)) + 1 : 1;
        return "PR-{$year}{$month}-" . str_pad($number, 4, '0', STR_PAD_LEFT);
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

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseRequestItem::class);
    }

    public function requestedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'converted_to_po_id');
    }

    // ============================================
    // SCOPES
    // ============================================

    public function scopePendingApproval($query)
    {
        return $query->where('status', 'pending_approval');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeUrgent($query)
    {
        return $query->where('priority', 'urgent');
    }

    public function scopeByBranch($query, $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    // ============================================
    // HELPER METHODS
    // ============================================

    public function submitForApproval(): bool
    {
        if ($this->status !== 'draft') {
            return false;
        }

        $this->update(['status' => 'pending_approval']);
        return true;
    }

    public function approve(string $userId, ?string $notes = null): bool
    {
        if ($this->status !== 'pending_approval') {
            return false;
        }

        $this->update([
            'status' => 'approved',
            'approved_by' => $userId,
            'approved_at' => now(),
            'approval_notes' => $notes,
        ]);

        return true;
    }

    public function reject(string $reason): bool
    {
        if ($this->status !== 'pending_approval') {
            return false;
        }

        $this->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
        ]);

        return true;
    }

    public function convertToPurchaseOrder(string $supplierId): ?PurchaseOrder
    {
        if ($this->status !== 'approved') {
            return null;
        }

        $po = PurchaseOrder::create([
            'tenant_id' => $this->tenant_id,
            'restaurant_id' => $this->restaurant_id,
            'branch_id' => $this->branch_id,
            'supplier_id' => $supplierId,
            'purchase_request_id' => $this->id,
            'po_date' => now()->toDateString(),
            'delivery_date' => $this->required_by_date,
            'created_by' => auth()->id(),
        ]);

        // Copy items
        foreach ($this->items as $item) {
            $po->items()->create([
                'purchase_request_item_id' => $item->id,
                'inventory_item_id' => $item->inventory_item_id,
                'item_name' => $item->item_name,
                'description' => $item->description,
                'quantity' => $item->quantity,
                'unit' => $item->unit,
                'unit_price' => $item->estimated_unit_price,
                'subtotal' => $item->estimated_total,
                'total' => $item->estimated_total,
            ]);
        }

        $po->calculateTotals();

        $this->update(['converted_to_po_id' => $po->id]);

        return $po;
    }

    public function calculateEstimatedTotal(): void
    {
        $total = $this->items->sum('estimated_total');
        $this->update(['estimated_total' => $total]);
    }
}
