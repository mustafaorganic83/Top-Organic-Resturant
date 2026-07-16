<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class WorkflowApproval extends Model
{
    use HasFactory;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'workflow_instance_id',
        'workflow_level_id',
        'level_number',
        'sequence',
        'approver_id',
        'is_delegated',
        'delegated_from',
        'status',
        'assigned_at',
        'actioned_at',
        'comments',
        'rejection_reason',
        'digital_signature_id',
        'signature_ip',
        'signature_user_agent',
        'notification_count',
        'last_notified_at',
        'due_at',
        'is_overdue',
    ];

    protected $casts = [
        'level_number' => 'integer',
        'sequence' => 'integer',
        'is_delegated' => 'boolean',
        'assigned_at' => 'datetime',
        'actioned_at' => 'datetime',
        'last_notified_at' => 'datetime',
        'due_at' => 'datetime',
        'is_overdue' => 'boolean',
        'notification_count' => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
            if (empty($model->assigned_at)) {
                $model->assigned_at = now();
            }
        });
    }

    // ============================================
    // RELATIONSHIPS
    // ============================================

    public function instance(): BelongsTo
    {
        return $this->belongsTo(WorkflowInstance::class, 'workflow_instance_id');
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(WorkflowLevel::class, 'workflow_level_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function delegatedFrom(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delegated_from');
    }

    public function digitalSignature(): BelongsTo
    {
        return $this->belongsTo(DigitalSignature::class);
    }

    // ============================================
    // SCOPES
    // ============================================

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeByApprover($query, string $approverId)
    {
        return $query->where('approver_id', $approverId);
    }

    public function scopeOverdue($query)
    {
        return $query->where('due_at', '<', now())
            ->where('status', 'pending');
    }

    // ============================================
    // HELPER METHODS
    // ============================================

    public function approve(?string $comments = null, ?string $signatureData = null): bool
    {
        if ($this->status !== 'pending') {
            return false;
        }

        $this->update([
            'status' => 'approved',
            'actioned_at' => now(),
            'comments' => $comments,
        ]);

        // Handle digital signature if provided
        if ($signatureData && $this->instance->template->require_digital_signature) {
            $this->createDigitalSignature($signatureData);
        }

        // Log history
        $this->instance->logHistory('approved', "Level {$this->level_number} approved by " . $this->approver->name);

        return true;
    }

    public function reject(string $reason, ?string $comments = null): bool
    {
        if ($this->status !== 'pending') {
            return false;
        }

        $this->update([
            'status' => 'rejected',
            'actioned_at' => now(),
            'rejection_reason' => $reason,
            'comments' => $comments,
        ]);

        // Log history
        $this->instance->logHistory('rejected', "Level {$this->level_number} rejected by " . $this->approver->name, [
            'reason' => $reason
        ]);

        return true;
    }

    public function delegate(string $delegateId, ?string $reason = null): bool
    {
        if ($this->status !== 'pending') {
            return false;
        }

        // Create new approval for delegate
        $delegatedApproval = $this->replicate();
        $delegatedApproval->approver_id = $delegateId;
        $delegatedApproval->is_delegated = true;
        $delegatedApproval->delegated_from = $this->approver_id;
        $delegatedApproval->save();

        // Mark this as delegated
        $this->update(['status' => 'delegated']);

        // Log history
        $this->instance->logHistory('delegated', "Delegated from {$this->approver->name} to delegate", [
            'reason' => $reason
        ]);

        return true;
    }

    private function createDigitalSignature(string $signatureData): void
    {
        $signature = DigitalSignature::create([
            'user_id' => $this->approver_id,
            'signature_data' => $signatureData,
            'signed_document_type' => WorkflowApproval::class,
            'signed_document_id' => $this->id,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'signed_at' => now(),
        ]);

        $this->update(['digital_signature_id' => $signature->id]);
    }

    public function incrementNotificationCount(): void
    {
        $this->increment('notification_count');
        $this->update(['last_notified_at' => now()]);
    }

    public function checkOverdue(): void
    {
        if ($this->due_at && $this->due_at->isPast() && $this->status === 'pending') {
            $this->update(['is_overdue' => true]);
        }
    }
}
