<?php

namespace App\Traits;

use App\Models\WorkflowInstance;
use App\Services\WorkflowEngine;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Trait to add workflow capabilities to any model
 * 
 * Usage:
 * class PurchaseRequest extends Model {
 *     use HasWorkflow;
 * }
 * 
 * Then:
 * $purchaseRequest->submitForApproval();
 * $purchaseRequest->currentWorkflow();
 * $purchaseRequest->workflowHistory();
 */
trait HasWorkflow
{
    /**
     * Get all workflow instances for this entity
     */
    public function workflows(): MorphMany
    {
        return $this->morphMany(WorkflowInstance::class, 'workflowable');
    }

    /**
     * Get current active workflow
     */
    public function currentWorkflow(): ?WorkflowInstance
    {
        return $this->workflows()
            ->whereIn('status', ['pending', 'in_progress'])
            ->latest()
            ->first();
    }

    /**
     * Get workflow history
     */
    public function workflowHistory()
    {
        return $this->workflows()
            ->whereIn('status', ['approved', 'rejected', 'cancelled'])
            ->with('approvals')
            ->latest()
            ->get();
    }

    /**
     * Submit entity for approval workflow
     */
    public function submitForApproval(?string $templateId = null, ?string $requesterId = null): WorkflowInstance
    {
        // Check if already has pending workflow
        if ($this->currentWorkflow()) {
            throw new \Exception('Entity already has an active workflow');
        }

        $engine = app(WorkflowEngine::class);
        $instance = $engine->startWorkflow($this, $templateId, $requesterId);

        // Update entity status
        if ($this->hasAttribute('status')) {
            $this->update(['status' => 'pending_approval']);
        }

        return $instance;
    }

    /**
     * Check if entity requires workflow approval
     */
    public function requiresApproval(): bool
    {
        return !$this->currentWorkflow() || !$this->currentWorkflow()->isCompleted();
    }

    /**
     * Check if entity is approved
     */
    public function isApproved(): bool
    {
        $workflow = $this->workflows()
            ->where('status', 'approved')
            ->latest()
            ->first();

        return $workflow !== null;
    }

    /**
     * Check if entity is rejected
     */
    public function isRejected(): bool
    {
        $workflow = $this->workflows()
            ->where('status', 'rejected')
            ->latest()
            ->first();

        return $workflow !== null;
    }

    /**
     * Get approval progress
     */
    public function getApprovalProgress(): array
    {
        $workflow = $this->currentWorkflow();

        if (!$workflow) {
            return [
                'status' => 'not_submitted',
                'progress' => 0,
                'current_level' => 0,
                'total_levels' => 0,
            ];
        }

        return [
            'status' => $workflow->status,
            'progress' => $workflow->getProgressPercentage(),
            'current_level' => $workflow->current_level,
            'total_levels' => $workflow->template->getLevelCount(),
            'current_approver' => $workflow->currentApprover?->name,
            'submitted_at' => $workflow->submitted_at,
            'due_at' => $workflow->due_at,
        ];
    }

    /**
     * Cancel current workflow
     */
    public function cancelWorkflow(string $reason): bool
    {
        $workflow = $this->currentWorkflow();

        if (!$workflow) {
            return false;
        }

        $engine = app(WorkflowEngine::class);
        return $engine->cancelWorkflow($workflow->id, $reason);
    }

    /**
     * Hook: Called when workflow is approved
     * Override this in your model to define custom behavior
     */
    public function onWorkflowApproved(WorkflowInstance $workflow): void
    {
        // Default behavior: update status to approved
        if ($this->hasAttribute('status')) {
            $this->update(['status' => 'approved']);
        }

        // You can override this method in your model:
        // public function onWorkflowApproved(WorkflowInstance $workflow): void
        // {
        //     $this->update(['status' => 'approved', 'approved_at' => now()]);
        //     // Custom logic here
        // }
    }

    /**
     * Hook: Called when workflow is rejected
     */
    public function onWorkflowRejected(WorkflowInstance $workflow): void
    {
        if ($this->hasAttribute('status')) {
            $this->update(['status' => 'rejected']);
        }
    }

    /**
     * Check if model has attribute
     */
    private function hasAttribute(string $attribute): bool
    {
        return array_key_exists($attribute, $this->attributes) || 
               in_array($attribute, $this->fillable);
    }
}
