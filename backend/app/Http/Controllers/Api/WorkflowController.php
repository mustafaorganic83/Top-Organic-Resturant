<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\WorkflowEngine;
use App\Models\WorkflowTemplate;
use App\Models\WorkflowInstance;
use App\Models\WorkflowApproval;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class WorkflowController extends Controller
{
    public function __construct(
        private WorkflowEngine $workflowEngine
    ) {}

    // ============================================
    // TEMPLATES MANAGEMENT
    // ============================================

    public function getTemplates(Request $request): JsonResponse
    {
        $query = WorkflowTemplate::where('tenant_id', $request->user()->tenant_id);

        if ($request->has('module_type')) {
            $query->where('module_type', $request->module_type);
        }

        $templates = $query->with('levels')->get();

        return response()->json([
            'success' => true,
            'data' => $templates,
        ]);
    }

    public function createTemplate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'module_type' => 'required|string',
            'description' => 'nullable|string',
            'require_all_approvals' => 'boolean',
            'allow_delegation' => 'boolean',
            'require_digital_signature' => 'boolean',
            'levels' => 'required|array|min:1',
            'levels.*.level_number' => 'required|integer',
            'levels.*.level_name' => 'required|string',
            'levels.*.approver_type' => 'required|string',
            'levels.*.approver_config' => 'required|array',
        ]);

        $template = WorkflowTemplate::create(array_merge(
            $validated,
            ['tenant_id' => $request->user()->tenant_id]
        ));

        foreach ($validated['levels'] as $levelData) {
            $template->levels()->create($levelData);
        }

        return response()->json([
            'success' => true,
            'message' => 'Workflow template created',
            'data' => $template->load('levels'),
        ], 201);
    }

    // ============================================
    // APPROVALS - USER ACTIONS
    // ============================================

    public function getPendingApprovals(Request $request): JsonResponse
    {
        $approvals = $this->workflowEngine->getPendingApprovalsForUser(
            $request->user()->id,
            $request->get('module_type')
        );

        return response()->json([
            'success' => true,
            'data' => $approvals,
        ]);
    }

    public function approve(Request $request, string $approvalId): JsonResponse
    {
        $validated = $request->validate([
            'comments' => 'nullable|string',
            'signature' => 'nullable|string', // Base64 signature
        ]);

        try {
            $this->workflowEngine->processApproval($approvalId, 'approve', $validated);

            return response()->json([
                'success' => true,
                'message' => 'Approval processed successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function reject(Request $request, string $approvalId): JsonResponse
    {
        $validated = $request->validate([
            'reason' => 'required|string',
            'comments' => 'nullable|string',
        ]);

        try {
            $this->workflowEngine->processApproval($approvalId, 'reject', $validated);

            return response()->json([
                'success' => true,
                'message' => 'Request rejected',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function delegate(Request $request, string $approvalId): JsonResponse
    {
        $validated = $request->validate([
            'delegate_id' => 'required|exists:users,id',
            'reason' => 'nullable|string',
        ]);

        try {
            $this->workflowEngine->processApproval($approvalId, 'delegate', $validated);

            return response()->json([
                'success' => true,
                'message' => 'Approval delegated successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    // ============================================
    // WORKFLOW INSTANCES
    // ============================================

    public function getWorkflowStatus(string $instanceId): JsonResponse
    {
        $instance = WorkflowInstance::with([
            'template',
            'approvals.approver',
            'approvals.level',
            'history',
            'requester'
        ])->findOrFail($instanceId);

        return response()->json([
            'success' => true,
            'data' => [
                'instance' => $instance,
                'progress' => $instance->getProgressPercentage(),
                'pending_approvers' => $instance->getPendingApprovers(),
            ],
        ]);
    }

    public function cancelWorkflow(Request $request, string $instanceId): JsonResponse
    {
        $validated = $request->validate([
            'reason' => 'required|string',
        ]);

        try {
            $this->workflowEngine->cancelWorkflow($instanceId, $validated['reason']);

            return response()->json([
                'success' => true,
                'message' => 'Workflow cancelled',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    // ============================================
    // DASHBOARD & STATISTICS
    // ============================================

    public function getDashboard(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $data = [
            'pending_my_approval' => WorkflowApproval::byApprover($userId)
                ->pending()
                ->count(),
            
            'my_pending_requests' => WorkflowInstance::where('requester_id', $userId)
                ->pending()
                ->count(),
            
            'overdue_approvals' => WorkflowApproval::byApprover($userId)
                ->overdue()
                ->count(),
            
            'recent_approvals' => WorkflowApproval::byApprover($userId)
                ->whereIn('status', ['approved', 'rejected'])
                ->with('instance.workflowable')
                ->latest('actioned_at')
                ->limit(10)
                ->get(),
        ];

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }
}
