<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

class WorkflowInstance extends Model
{
    use HasFactory, SoftDeletes;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'tenant_id',
        'workflow_template_id',
        'workflowable_type',
        'workflowable_id',
        'status',
        'current_level',
        'current_approver_id',
        'requester_id',
        'submitted_at',
        'completed_at',
        'completed_by',
        'completion_notes',
        'data_snapshot',
        'due_at',
        'is_escalated',
        'escalation_count',
    ];

    protected $casts = [
        'current_level' => 'integer',
        'submitted_at' => 'datetime',
        'completed_at' => 'datetime',
        'due_at' => 'datetime',
        'data_snapshot' => 'array',
        'is_escalated' => 'boolean',
        'escalation_count' => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
            if (empty($model->submitted_at)) {
                $model->submitted_at = now();
            }
        });
    }

    // ============================================
    // RELATIONSHIPS
    // ============================================

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(WorkflowTemplate::class, 'workflow_template_id');
    }

    public function workflowable(): MorphTo
    {
        return $this->morphTo();
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function currentApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_approver_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(WorkflowApproval::class)->orderBy('level_number')->orderBy('sequence');
    }

    public function history(): HasMany
    {
        return $this->hasMany(WorkflowHistory::class)->orderBy('created_at');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(WorkflowNotification::class);
    }

    public function escalations(): HasMany
    {
        return $this->hasMany(WorkflowEscalation::class);
    }

    // ============================================
    // SCOPES
    // ============================================

    public function scopePending($query)
    {
        return $query->whereIn('status', ['pending', 'in_progress']);
    }

    public function scopeByApprover($query, string $approverId)
    {
        return $query->whereHas('approvals', function ($q) use ($approverId) {
            $q->where('approver_id', $approverId)
              ->where('status', 'pending');
        });
    }

    public function scopeOverdue($query)
    {
        return $query->where('due_at', '<', now())
            ->whereIn('status', ['pending', 'in_progress']);
    }

    // ============================================
    // HELPER METHODS
    // ============================================

    public function isPending(): bool
    {
        return in_array($this->status, ['pending', 'in_progress']);
    }

    public function isCompleted(): bool
    {
        return in_array($this->status, ['approved', 'rejected', 'cancelled', 'expired']);
    }

    public function isOverdue(): bool
    {
        return $this->due_at && $this->due_at->isPast() && $this->isPending();
    }

    public function getCurrentApprovals()
    {
        return $this->approvals()
            ->where('level_number', $this->current_level)
            ->where('status', 'pending')
            ->get();
    }

    public function getPendingApprovers(): array
    {
        return $this->getCurrentApprovals()->pluck('approver_id')->toArray();
    }

    public function getProgressPercentage(): float
    {
        $totalLevels = $this->template->getLevelCount();
        if ($totalLevels === 0) return 0;
        
        $completedLevels = $this->approvals()
            ->whereIn('status', ['approved', 'skipped'])
            ->distinct('level_number')
            ->count();
        
        return ($completedLevels / $totalLevels) * 100;
    }

    public function logHistory(string $action, ?string $description = null, ?array $metadata = null): void
    {
        $this->history()->create([
            'user_id' => auth()->id(),
            'action' => $action,
            'description' => $description ?? $action,
            'metadata' => $metadata,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
