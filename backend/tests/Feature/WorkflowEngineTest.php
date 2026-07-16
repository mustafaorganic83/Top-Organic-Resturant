<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\WorkflowTemplate;
use App\Models\WorkflowInstance;
use App\Models\WorkflowApproval;
use App\Models\WorkflowLevel;
use App\Models\PurchaseOrder;
use App\Services\WorkflowEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;

class WorkflowEngineTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private User $manager;
    private User $director;
    private WorkflowTemplate $template;
    private WorkflowEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();

        // Create test users
        $this->user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'user@test.com',
        ]);

        $this->manager = User::factory()->create([
            'name' => 'Manager',
            'email' => 'manager@test.com',
        ]);

        $this->director = User::factory()->create([
            'name' => 'Director',
            'email' => 'director@test.com',
        ]);

        // Create workflow template
        $this->template = WorkflowTemplate::create([
            'tenant_id' => $this->user->tenant_id,
            'module_type' => 'purchases',
            'template_name' => 'Purchase Approval',
            'require_all_approvals' => true,
            'allow_delegation' => true,
            'is_active' => true,
            'is_default' => true,
        ]);

        // Create 2 levels
        WorkflowLevel::create([
            'workflow_template_id' => $this->template->id,
            'level_number' => 1,
            'level_name' => 'Manager Approval',
            'approver_type' => 'specific_user',
            'approver_config' => ['user_id' => $this->manager->id],
            'sla_hours' => 24,
        ]);

        WorkflowLevel::create([
            'workflow_template_id' => $this->template->id,
            'level_number' => 2,
            'level_name' => 'Director Approval',
            'approver_type' => 'specific_user',
            'approver_config' => ['user_id' => $this->director->id],
            'sla_hours' => 48,
        ]);

        $this->engine = app(WorkflowEngine::class);
    }

    /** @test */
    public function it_can_start_workflow_for_purchase_order()
    {
        $po = PurchaseOrder::factory()->create([
            'tenant_id' => $this->user->tenant_id,
        ]);

        $instance = $this->engine->startWorkflow($po, null, $this->user->id);

        $this->assertNotNull($instance);
        $this->assertEquals('pending', $instance->status);
        $this->assertEquals(1, $instance->current_level);
        $this->assertEquals($this->manager->id, $instance->current_approver_id);
        
        // Check approvals created
        $this->assertEquals(2, $instance->approvals()->count());
    }

    /** @test */
    public function manager_can_approve_level_1()
    {
        $po = PurchaseOrder::factory()->create(['tenant_id' => $this->user->tenant_id]);
        $instance = $this->engine->startWorkflow($po, null, $this->user->id);

        $approval = $instance->approvals()->where('level_number', 1)->first();

        $this->actingAs($this->manager);
        $this->engine->processApproval($approval->id, 'approve', [
            'comments' => 'Looks good'
        ]);

        $approval->refresh();
        $this->assertEquals('approved', $approval->status);
        
        // Should move to level 2
        $instance->refresh();
        $this->assertEquals(2, $instance->current_level);
        $this->assertEquals($this->director->id, $instance->current_approver_id);
    }

    /** @test */
    public function director_can_approve_final_level()
    {
        $po = PurchaseOrder::factory()->create(['tenant_id' => $this->user->tenant_id]);
        $instance = $this->engine->startWorkflow($po, null, $this->user->id);

        // Manager approves
        $managerApproval = $instance->approvals()->where('level_number', 1)->first();
        $this->actingAs($this->manager);
        $this->engine->processApproval($managerApproval->id, 'approve');

        // Director approves
        $directorApproval = $instance->approvals()->where('level_number', 2)->first();
        $this->actingAs($this->director);
        $this->engine->processApproval($directorApproval->id, 'approve', [
            'comments' => 'Final approval'
        ]);

        // Should complete workflow
        $instance->refresh();
        $this->assertEquals('approved', $instance->status);
        $this->assertNotNull($instance->completed_at);
    }

    /** @test */
    public function manager_can_reject_approval()
    {
        $po = PurchaseOrder::factory()->create(['tenant_id' => $this->user->tenant_id]);
        $instance = $this->engine->startWorkflow($po, null, $this->user->id);

        $approval = $instance->approvals()->where('level_number', 1)->first();

        $this->actingAs($this->manager);
        $this->engine->processApproval($approval->id, 'reject', [
            'reason' => 'Budget exceeded',
            'comments' => 'Please revise budget'
        ]);

        $approval->refresh();
        $this->assertEquals('rejected', $approval->status);
        
        $instance->refresh();
        $this->assertEquals('rejected', $instance->status);
    }

    /** @test */
    public function approval_can_be_delegated()
    {
        $delegate = User::factory()->create();
        
        $po = PurchaseOrder::factory()->create(['tenant_id' => $this->user->tenant_id]);
        $instance = $this->engine->startWorkflow($po, null, $this->user->id);

        $approval = $instance->approvals()->where('level_number', 1)->first();

        $this->actingAs($this->manager);
        $this->engine->processApproval($approval->id, 'delegate', [
            'delegate_id' => $delegate->id,
            'reason' => 'On vacation'
        ]);

        $approval->refresh();
        $this->assertEquals('delegated', $approval->status);
        
        // Check new approval created for delegate
        $delegatedApproval = $instance->approvals()
            ->where('approver_id', $delegate->id)
            ->where('is_delegated', true)
            ->first();
        
        $this->assertNotNull($delegatedApproval);
    }

    /** @test */
    public function workflow_can_be_cancelled()
    {
        $po = PurchaseOrder::factory()->create(['tenant_id' => $this->user->tenant_id]);
        $instance = $this->engine->startWorkflow($po, null, $this->user->id);

        $this->actingAs($this->user);
        $this->engine->cancelWorkflow($instance->id, 'No longer needed');

        $instance->refresh();
        $this->assertEquals('cancelled', $instance->status);
        $this->assertNotNull($instance->completed_at);
    }

    /** @test */
    public function it_can_get_pending_approvals_for_user()
    {
        $po1 = PurchaseOrder::factory()->create(['tenant_id' => $this->user->tenant_id]);
        $po2 = PurchaseOrder::factory()->create(['tenant_id' => $this->user->tenant_id]);
        
        $this->engine->startWorkflow($po1, null, $this->user->id);
        $this->engine->startWorkflow($po2, null, $this->user->id);

        $pendingApprovals = $this->engine->getPendingApprovalsForUser($this->manager->id);

        $this->assertCount(2, $pendingApprovals);
    }

    /** @test */
    public function it_creates_workflow_history()
    {
        $po = PurchaseOrder::factory()->create(['tenant_id' => $this->user->tenant_id]);
        $instance = $this->engine->startWorkflow($po, null, $this->user->id);

        // Check history created
        $this->assertGreaterThan(0, $instance->history()->count());
        
        $firstHistory = $instance->history()->first();
        $this->assertEquals('submitted', $firstHistory->action);
    }
}
