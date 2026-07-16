<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\WorkflowTemplate;
use App\Models\WorkflowInstance;
use App\Models\WorkflowApproval;
use App\Models\PurchaseOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;

class WorkflowApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->manager = User::factory()->create();
    }

    /** @test */
    public function can_get_workflow_templates()
    {
        WorkflowTemplate::factory()->count(3)->create([
            'tenant_id' => $this->user->tenant_id,
            'module_type' => 'purchases',
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/workflow/templates?module_type=purchases');

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'template_name',
                        'module_type',
                        'levels'
                    ]
                ]
            ]);
    }

    /** @test */
    public function can_create_workflow_template()
    {
        $templateData = [
            'name' => 'Purchase Approval',
            'module_type' => 'purchases',
            'description' => 'Standard purchase approval workflow',
            'require_all_approvals' => true,
            'allow_delegation' => true,
            'levels' => [
                [
                    'level_number' => 1,
                    'level_name' => 'Manager Approval',
                    'approver_type' => 'reporting_manager',
                    'approver_config' => [],
                    'sla_hours' => 24,
                ],
                [
                    'level_number' => 2,
                    'level_name' => 'Director Approval',
                    'approver_type' => 'position',
                    'approver_config' => ['position_id' => 'director-uuid'],
                    'sla_hours' => 48,
                ]
            ]
        ];

        $response = $this->actingAs($this->user)
            ->postJson('/api/workflow/templates', $templateData);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.template_name', 'Purchase Approval');

        $this->assertDatabaseHas('workflow_templates', [
            'template_name' => 'Purchase Approval',
            'module_type' => 'purchases',
        ]);
    }

    /** @test */
    public function can_get_pending_approvals()
    {
        // Create workflow with pending approval for manager
        $template = WorkflowTemplate::factory()->create([
            'tenant_id' => $this->user->tenant_id,
        ]);
        
        $instance = WorkflowInstance::factory()->create([
            'workflow_template_id' => $template->id,
            'status' => 'pending',
        ]);

        WorkflowApproval::factory()->create([
            'workflow_instance_id' => $instance->id,
            'approver_id' => $this->manager->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->manager)
            ->getJson('/api/workflow/my-approvals/pending');

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'status',
                        'instance',
                        'approver'
                    ]
                ]
            ]);
    }

    /** @test */
    public function can_approve_pending_request()
    {
        $template = WorkflowTemplate::factory()->create([
            'tenant_id' => $this->manager->tenant_id,
        ]);
        
        $instance = WorkflowInstance::factory()->create([
            'workflow_template_id' => $template->id,
            'status' => 'pending',
        ]);

        $approval = WorkflowApproval::factory()->create([
            'workflow_instance_id' => $instance->id,
            'approver_id' => $this->manager->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->manager)
            ->postJson("/api/workflow/my-approvals/{$approval->id}/approve", [
                'comments' => 'Approved!'
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('workflow_approvals', [
            'id' => $approval->id,
            'status' => 'approved',
        ]);
    }

    /** @test */
    public function can_reject_pending_request()
    {
        $template = WorkflowTemplate::factory()->create([
            'tenant_id' => $this->manager->tenant_id,
        ]);
        
        $instance = WorkflowInstance::factory()->create([
            'workflow_template_id' => $template->id,
            'status' => 'pending',
        ]);

        $approval = WorkflowApproval::factory()->create([
            'workflow_instance_id' => $instance->id,
            'approver_id' => $this->manager->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->manager)
            ->postJson("/api/workflow/my-approvals/{$approval->id}/reject", [
                'reason' => 'Budget not available',
                'comments' => 'Please revise'
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('workflow_approvals', [
            'id' => $approval->id,
            'status' => 'rejected',
            'rejection_reason' => 'Budget not available',
        ]);
    }

    /** @test */
    public function can_get_workflow_status()
    {
        $template = WorkflowTemplate::factory()->create();
        $instance = WorkflowInstance::factory()->create([
            'workflow_template_id' => $template->id,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/workflow/instances/{$instance->id}");

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    'instance',
                    'progress',
                    'pending_approvers'
                ]
            ]);
    }

    /** @test */
    public function can_get_dashboard_statistics()
    {
        // Create some test data
        WorkflowApproval::factory()->count(3)->create([
            'approver_id' => $this->manager->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->manager)
            ->getJson('/api/workflow/dashboard');

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    'pending_my_approval',
                    'my_pending_requests',
                    'overdue_approvals',
                    'recent_approvals'
                ]
            ]);
    }
}
