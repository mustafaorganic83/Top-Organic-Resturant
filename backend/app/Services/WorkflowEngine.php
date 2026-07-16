<?php

namespace App\Services;

use App\Models\WorkflowTemplate;
use App\Models\WorkflowInstance;
use App\Models\WorkflowApproval;
use App\Models\WorkflowLevel;
use App\Models\WorkflowRule;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use JWadhams\JsonLogic;

class WorkflowEngine
{
    /**
     * Start a workflow for any entity
     */
    public function startWorkflow(
        Model $entity,
        ?string $templateId = null,
        ?string $requesterId = null
    ): WorkflowInstance {
        return DB::transaction(function () use ($entity, $templateId, $requesterId) {
            // Get workflow template
            $template = $this->getTemplateForEntity($entity, $templateId);
            
            if (!$template) {
                throw new \Exception('No workflow template found for this entity');
            }

            // Create workflow instance
            $instance = WorkflowInstance::create([
                'tenant_id' => $entity->tenant_id,
                'workflow_template_id' => $template->id,
                'workflowable_type' => get_class($entity),
                'workflowable_id' => $entity->id,
                'status' => 'pending',
                'current_level' => 1,
                'requester_id' => $requesterId ?? auth()->id(),
                'submitted_at' => now(),
                'data_snapshot' => $entity->toArray(),
            ]);

            // Set due date if escalation configured
            if ($template->escalation_hours) {
                $instance->update([
                    'due_at' => now()->addHours($template->escalation_hours)
                ]);
            }

            // Apply rules and create approval chain
            $this->createApprovalChain($instance);

            // Log submission
            $instance->logHistory('submitted', 'Workflow submitted for approval');

            // Send notifications to first level approvers
            $this->notifyApprovers($instance, 1);

            return $instance;
        });
    }

    /**
     * Get appropriate template for entity
     */
    private function getTemplateForEntity(Model $entity, ?string $templateId = null): ?WorkflowTemplate
    {
        if ($templateId) {
            return WorkflowTemplate::find($templateId);
        }

        // Get default template for this module
        $moduleType = $this->getModuleType($entity);
        
        return WorkflowTemplate::where('tenant_id', $entity->tenant_id)
            ->where('module_type', $moduleType)
            ->active()
            ->default()
            ->first();
    }

    /**
     * Determine module type from entity
     */
    private function getModuleType(Model $entity): string
    {
        $class = class_basename($entity);
        
        $mapping = [
            'PurchaseRequest' => 'purchases',
            'PurchaseOrder' => 'purchases',
            'Expense' => 'expenses',
            'LeaveRequest' => 'leaves',
            'Loan' => 'loans',
            'AssetRequest' => 'assets',
            'InventoryAdjustment' => 'inventory',
            'DiscountRequest' => 'discounts',
        ];

        return $mapping[$class] ?? strtolower($class);
    }

    /**
     * Create approval chain based on template and rules
     */
    private function createApprovalChain(WorkflowInstance $instance): void
    {
        $template = $instance->template;
        $levels = $template->levels;
        $data = $instance->data_snapshot;

        foreach ($levels as $level) {
            // Check if level should be skipped by rules
            if ($this->shouldSkipLevel($level, $data, $instance)) {
                continue;
            }

            // Get approvers for this level
            $approvers = $this->getApproversForLevel($level, $instance);

            // Create approval records
            $sequence = 1;
            foreach ($approvers as $approverId) {
                WorkflowApproval::create([
                    'workflow_instance_id' => $instance->id,
                    'workflow_level_id' => $level->id,
                    'level_number' => $level->level_number,
                    'sequence' => $sequence++,
                    'approver_id' => $approverId,
                    'status' => 'pending',
                    'due_at' => $level->sla_hours ? now()->addHours($level->sla_hours) : null,
                ]);
            }
        }

        // Set first approver
        $firstApproval = $instance->approvals()->where('level_number', 1)->first();
        if ($firstApproval) {
            $instance->update([
                'current_approver_id' => $firstApproval->approver_id
            ]);
        }
    }

    /**
     * Check if level should be skipped based on rules
     */
    private function shouldSkipLevel(WorkflowLevel $level, array $data, WorkflowInstance $instance): bool
    {
        if (!$level->has_conditions) {
            return false;
        }

        $rules = WorkflowRule::where('workflow_level_id', $level->id)
            ->where('action', 'skip_level')
            ->where('is_active', true)
            ->orderBy('priority', 'desc')
            ->get();

        foreach ($rules as $rule) {
            if ($this->evaluateRule($rule, $data)) {
                $instance->logHistory('rule_applied', "Level {$level->level_number} skipped by rule: {$rule->rule_name}");
                return true;
            }
        }

        return false;
    }

    /**
     * Get approvers for a specific level
     */
    private function getApproversForLevel(WorkflowLevel $level, WorkflowInstance $instance): array
    {
        $config = $level->approver_config;

        switch ($level->approver_type) {
            case 'specific_user':
                return [$config['user_id']];

            case 'position':
                return User::where('position_id', $config['position_id'])
                    ->where('tenant_id', $instance->tenant_id)
                    ->pluck('id')
                    ->toArray();

            case 'department':
                return User::where('department_id', $config['department_id'])
                    ->where('is_department_head', true)
                    ->pluck('id')
                    ->toArray();

            case 'role':
                return User::role($config['role_name'])
                    ->where('tenant_id', $instance->tenant_id)
                    ->pluck('id')
                    ->toArray();

            case 'reporting_manager':
                $requester = $instance->requester;
                return $requester->manager_id ? [$requester->manager_id] : [];

            default:
                return [];
        }
    }

    /**
     * Evaluate a rule using JSONLogic
     */
    private function evaluateRule(WorkflowRule $rule, array $data): bool
    {
        try {
            $jsonLogic = new JsonLogic();
            return $jsonLogic->apply($rule->conditions, $data);
        } catch (\Exception $e) {
            \Log::error('Workflow rule evaluation failed', [
                'rule_id' => $rule->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Process approval action
     */
    public function processApproval(
        string $approvalId,
        string $action, // approve, reject, delegate
        ?array $data = []
    ): bool {
        return DB::transaction(function () use ($approvalId, $action, $data) {
            $approval = WorkflowApproval::findOrFail($approvalId);
            $instance = $approval->instance;

            // Check if user is authorized
            if (!$this->canUserApprove($approval, auth()->id())) {
                throw new \Exception('User not authorized to approve this request');
            }

            // Process action
            switch ($action) {
                case 'approve':
                    $approval->approve($data['comments'] ?? null, $data['signature'] ?? null);
                    return $this->moveToNextLevel($instance);

                case 'reject':
                    $approval->reject($data['reason'], $data['comments'] ?? null);
                    return $this->rejectWorkflow($instance);

                case 'delegate':
                    return $approval->delegate($data['delegate_id'], $data['reason'] ?? null);

                default:
                    throw new \Exception('Invalid action');
            }
        });
    }

    /**
     * Check if user can approve
     */
    private function canUserApprove(WorkflowApproval $approval, string $userId): bool
    {
        // Direct approver
        if ($approval->approver_id === $userId) {
            return true;
        }

        // Check delegation
        $delegation = WorkflowDelegation::where('delegator_id', $approval->approver_id)
            ->where('delegate_id', $userId)
            ->where('is_active', true)
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->first();

        return $delegation !== null;
    }

    /**
     * Move workflow to next level
     */
    private function moveToNextLevel(WorkflowInstance $instance): bool
    {
        $currentLevel = $instance->current_level;

        // Check if all approvals for current level are complete
        $pendingCount = $instance->approvals()
            ->where('level_number', $currentLevel)
            ->where('status', 'pending')
            ->count();

        if ($pendingCount > 0) {
            // Still waiting for other approvals in this level
            return true;
        }

        // All approved, move to next level
        $nextLevel = $instance->approvals()
            ->where('level_number', '>', $currentLevel)
            ->where('status', 'pending')
            ->orderBy('level_number')
            ->first();

        if (!$nextLevel) {
            // No more levels, workflow approved
            return $this->completeWorkflow($instance, 'approved');
        }

        // Move to next level
        $instance->update([
            'current_level' => $nextLevel->level_number,
            'current_approver_id' => $nextLevel->approver_id,
            'status' => 'in_progress',
        ]);

        $instance->logHistory('level_changed', "Moved to level {$nextLevel->level_number}");

        // Notify next level approvers
        $this->notifyApprovers($instance, $nextLevel->level_number);

        return true;
    }

    /**
     * Reject workflow
     */
    private function rejectWorkflow(WorkflowInstance $instance): bool
    {
        $instance->update([
            'status' => 'rejected',
            'completed_at' => now(),
            'completed_by' => auth()->id(),
        ]);

        // Notify requester
        $this->notifyWorkflowComplete($instance, 'rejected');

        return true;
    }

    /**
     * Complete workflow
     */
    private function completeWorkflow(WorkflowInstance $instance, string $status): bool
    {
        $instance->update([
            'status' => $status,
            'completed_at' => now(),
            'completed_by' => auth()->id(),
        ]);

        $instance->logHistory('completed', "Workflow {$status}");

        // Notify requester and all participants
        $this->notifyWorkflowComplete($instance, $status);

        // Trigger entity update if approved
        if ($status === 'approved') {
            $this->updateEntityStatus($instance);
        }

        return true;
    }

    /**
     * Update entity status when workflow approved
     */
    private function updateEntityStatus(WorkflowInstance $instance): void
    {
        $entity = $instance->workflowable;

        if (method_exists($entity, 'onWorkflowApproved')) {
            $entity->onWorkflowApproved($instance);
        } else {
            // Default: update status to approved
            if ($entity->hasAttribute('status')) {
                $entity->update(['status' => 'approved']);
            }
        }
    }

    /**
     * Send notifications to approvers
     */
    private function notifyApprovers(WorkflowInstance $instance, int $level): void
    {
        $approvals = $instance->approvals()
            ->where('level_number', $level)
            ->where('status', 'pending')
            ->get();

        foreach ($approvals as $approval) {
            app(WorkflowNotificationService::class)->sendApprovalRequest($approval);
        }
    }

    /**
     * Notify workflow completion
     */
    private function notifyWorkflowComplete(WorkflowInstance $instance, string $status): void
    {
        app(WorkflowNotificationService::class)->sendWorkflowCompleted($instance, $status);
    }

    /**
     * Handle escalation
     */
    public function handleEscalation(WorkflowInstance $instance): bool
    {
        $overdue = $instance->approvals()
            ->where('status', 'pending')
            ->where('due_at', '<', now())
            ->get();

        foreach ($overdue as $approval) {
            $this->escalateApproval($approval);
        }

        return true;
    }

    /**
     * Escalate specific approval
     */
    private function escalateApproval(WorkflowApproval $approval): void
    {
        $level = $approval->level;
        $instance = $approval->instance;

        // Get escalation target (e.g., manager's manager)
        $escalationTarget = $this->getEscalationTarget($approval);

        if (!$escalationTarget) {
            return;
        }

        // Create escalation record
        WorkflowEscalation::create([
            'workflow_instance_id' => $instance->id,
            'workflow_approval_id' => $approval->id,
            'escalation_level' => $instance->escalation_count + 1,
            'escalated_from' => $approval->approver_id,
            'escalated_to' => $escalationTarget,
            'escalated_at' => now(),
            'escalation_reason' => 'timeout',
        ]);

        $instance->increment('escalation_count');
        $instance->update(['is_escalated' => true]);

        // Notify escalation target
        app(WorkflowNotificationService::class)->sendEscalationNotification($approval, $escalationTarget);

        $instance->logHistory('escalated', "Escalated to higher authority due to timeout");
    }

    /**
     * Get escalation target
     */
    private function getEscalationTarget(WorkflowApproval $approval): ?string
    {
        $approver = $approval->approver;

        // Try to get reporting manager
        if ($approver->manager_id) {
            return $approver->manager_id;
        }

        // Fallback: get department head
        if ($approver->department_id) {
            $head = User::where('department_id', $approver->department_id)
                ->where('is_department_head', true)
                ->where('id', '!=', $approver->id)
                ->first();

            return $head?->id;
        }

        return null;
    }

    /**
     * Cancel workflow
     */
    public function cancelWorkflow(string $instanceId, string $reason): bool
    {
        $instance = WorkflowInstance::findOrFail($instanceId);

        if ($instance->isCompleted()) {
            throw new \Exception('Cannot cancel completed workflow');
        }

        $instance->update([
            'status' => 'cancelled',
            'completed_at' => now(),
            'completion_notes' => $reason,
        ]);

        $instance->logHistory('cancelled', "Workflow cancelled: {$reason}");

        return true;
    }

    /**
     * Get pending approvals for user
     */
    public function getPendingApprovalsForUser(string $userId, ?string $moduleType = null)
    {
        $query = WorkflowApproval::where('approver_id', $userId)
            ->where('status', 'pending')
            ->with(['instance.workflowable', 'instance.requester']);

        if ($moduleType) {
            $query->whereHas('instance.template', function ($q) use ($moduleType) {
                $q->where('module_type', $moduleType);
            });
        }

        return $query->orderBy('assigned_at')->get();
    }
}

