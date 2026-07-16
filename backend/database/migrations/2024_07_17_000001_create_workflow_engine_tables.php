<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Enterprise Workflow Engine - Complete Database Schema
     * 
     * Features:
     * - Unlimited approval levels
     * - Conditional rules (department, position, amount, etc.)
     * - Approval templates
     * - Digital signatures
     * - Delegation & escalation
     * - Multi-channel notifications (Push, Email, WhatsApp)
     * - Support for ANY module (extensible)
     * 
     * Tables:
     * 1. workflow_templates - Reusable workflow definitions
     * 2. workflow_levels - Approval levels (unlimited)
     * 3. workflow_rules - Conditional routing rules
     * 4. workflow_instances - Active workflow instances
     * 5. workflow_approvals - Approval requests & actions
     * 6. workflow_delegations - Approval delegation
     * 7. workflow_escalations - Auto-escalation rules
     * 8. workflow_notifications - Notification logs
     * 9. workflow_history - Complete audit trail
     * 10. digital_signatures - Signature storage
     */
    public function up(): void
    {
        // ============================================
        // 1. WORKFLOW TEMPLATES
        // ============================================
        Schema::create('workflow_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->unsignedBigInteger('restaurant_id')->nullable();
            
            $table->string('name');
            $table->json('name_localized')->nullable(); // {"ar": "اسم", "en": "Name"}
            $table->text('description')->nullable();
            
            // What this workflow is for
            $table->string('module_type'); // purchases, expenses, leaves, loans, etc.
            $table->string('applies_to')->nullable(); // Specific entity (e.g., "purchase_request")
            
            // Activation
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false); // Default template for module
            
            // Settings
            $table->json('settings')->nullable(); // Additional configuration
            $table->boolean('require_all_approvals')->default(true); // Sequential or parallel
            $table->boolean('allow_delegation')->default(true);
            $table->boolean('allow_rejection')->default(true);
            $table->boolean('require_digital_signature')->default(false);
            $table->integer('escalation_hours')->nullable(); // Auto-escalate after X hours
            
            // Notifications
            $table->boolean('notify_via_push')->default(true);
            $table->boolean('notify_via_email')->default(true);
            $table->boolean('notify_via_whatsapp')->default(false);
            $table->boolean('notify_via_sms')->default(false);
            
            $table->uuid('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->index(['tenant_id', 'module_type'], 'idx_83a9ad8e');
        });

        // ============================================
        // 2. WORKFLOW LEVELS (Unlimited)
        // ============================================
        Schema::create('workflow_levels', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('workflow_template_id')->index();
            
            $table->integer('level_number'); // 1, 2, 3, ... unlimited
            $table->string('level_name'); // e.g., "Manager Approval", "Director Approval"
            $table->json('level_name_localized')->nullable();
            
            // Who can approve at this level?
            $table->enum('approver_type', [
                'specific_user',      // Specific user ID
                'position',           // Any user with this position
                'department',         // Department head
                'department_manager', // Department manager
                'role',              // Any user with this role
                'reporting_manager', // Direct manager of requester
                'custom_rule'        // Custom logic
            ]);
            
            $table->json('approver_config')->nullable(); // Config based on type
            // Examples:
            // specific_user: {"user_id": "uuid"}
            // position: {"position_id": "uuid"}
            // department: {"department_id": "uuid"}
            // role: {"role_name": "manager"}
            
            // Conditional rules
            $table->boolean('has_conditions')->default(false);
            $table->json('conditions')->nullable(); // Conditional routing rules
            
            // Parallel approvals at same level
            $table->boolean('require_all_in_level')->default(true);
            $table->integer('minimum_approvers')->default(1);
            
            // Time limits
            $table->integer('sla_hours')->nullable(); // Expected response time
            $table->integer('timeout_hours')->nullable(); // Auto-approve/reject after timeout
            $table->enum('timeout_action', ['approve', 'reject', 'escalate'])->nullable();
            
            $table->integer('order')->default(0); // Display order
            $table->timestamps();
            
            $table->foreign('workflow_template_id')->references('id')->on('workflow_templates')->onDelete('cascade');
            $table->index(['workflow_template_id', 'level_number'], 'idx_26d9fe22');
        });

        // ============================================
        // 3. WORKFLOW RULES (Conditional Routing)
        // ============================================
        Schema::create('workflow_rules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('workflow_template_id')->index();
            $table->uuid('workflow_level_id')->nullable(); // Rule for specific level
            
            $table->string('rule_name');
            $table->text('description')->nullable();
            
            // Rule conditions (JSONLogic format)
            $table->json('conditions'); 
            // Examples:
            // Amount-based: {">=": [{"var": "amount"}, 10000]}
            // Department: {"==": [{"var": "department_id"}, "uuid"]}
            // Position: {"in": [{"var": "position"}, ["manager", "director"]]}
            // Combined: {"and": [{">": [{"var": "amount"}, 5000]}, {"==": [{"var": "department"}, "finance"]}]}
            
            // Action if condition matches
            $table->enum('action', [
                'route_to_level',     // Route to specific level
                'skip_level',         // Skip a level
                'route_to_user',      // Route to specific user
                'require_additional', // Require additional approval
                'auto_approve',       // Auto-approve
                'auto_reject'         // Auto-reject
            ]);
            
            $table->json('action_config')->nullable(); // Config for action
            
            $table->integer('priority')->default(0); // Rule priority (higher = first)
            $table->boolean('is_active')->default(true);
            
            $table->timestamps();
            
            $table->foreign('workflow_template_id')->references('id')->on('workflow_templates')->onDelete('cascade');
        });

        // ============================================
        // 4. WORKFLOW INSTANCES (Active Workflows)
        // ============================================
        Schema::create('workflow_instances', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('workflow_template_id')->index();

            // What is being approved?
            $table->string('workflowable_type'); // Model class (e.g., PurchaseRequest)
            $table->uuid('workflowable_id'); // Model ID
            $table->index(['workflowable_type', 'workflowable_id'], 'idx_7879fa0d');

            // Current state
            $table->enum('status', [
                'pending',      // Waiting for approval
                'in_progress',  // Being reviewed
                'approved',     // Fully approved
                'rejected',     // Rejected
                'cancelled',    // Cancelled by requester
                'expired'       // Timeout expired
            ])->default('pending');

            $table->integer('current_level')->default(1);
            $table->uuid('current_approver_id')->nullable(); // Current pending approver

            // Requester
            $table->uuid('requester_id')->index();
            $table->dateTime('submitted_at');

            // Completion
            $table->dateTime('completed_at')->nullable();
            $table->uuid('completed_by')->nullable();
            $table->text('completion_notes')->nullable();

            // Data snapshot (for conditional rules)
            $table->json('data_snapshot')->nullable(); // Copy of entity data at submission

            // SLA & Escalation
            $table->dateTime('due_at')->nullable();
            $table->boolean('is_escalated')->default(false);
            $table->integer('escalation_count')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('workflow_template_id')->references('id')->on('workflow_templates')->onDelete('restrict');
            $table->index(['tenant_id', 'status'], 'idx_a9a296b3');
        });

        // ============================================
        // 5. WORKFLOW APPROVALS
        // ============================================
        Schema::create('workflow_approvals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('workflow_instance_id')->index();
            $table->uuid('workflow_level_id')->index();

            $table->integer('level_number');
            $table->integer('sequence')->default(1); // For parallel approvals

            // Approver
            $table->uuid('approver_id')->index();
            $table->boolean('is_delegated')->default(false);
            $table->uuid('delegated_from')->nullable(); // Original approver

            // Status
            $table->enum('status', [
                'pending',
                'approved',
                'rejected',
                'skipped',
                'delegated',
                'expired'
            ])->default('pending');

            // Action details
            $table->dateTime('assigned_at');
            $table->dateTime('actioned_at')->nullable();
            $table->text('comments')->nullable();
            $table->text('rejection_reason')->nullable();

            // Digital Signature
            $table->uuid('digital_signature_id')->nullable();
            $table->string('signature_ip')->nullable();
            $table->text('signature_user_agent')->nullable();

            // Notifications
            $table->integer('notification_count')->default(0);
            $table->dateTime('last_notified_at')->nullable();

            // SLA
            $table->dateTime('due_at')->nullable();
            $table->boolean('is_overdue')->default(false);

            $table->timestamps();

            $table->foreign('workflow_instance_id')->references('id')->on('workflow_instances')->onDelete('cascade');
            $table->index(['approver_id', 'status'], 'idx_d8da2d22');
        });

        // ============================================
        // 6. WORKFLOW DELEGATIONS
        // ============================================
        Schema::create('workflow_delegations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();

            $table->uuid('delegator_id')->index(); // Person delegating
            $table->uuid('delegate_id')->index();  // Person receiving delegation

            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_active')->default(true);

            // Scope
            $table->json('module_types')->nullable(); // Limit to specific modules
            $table->json('workflow_template_ids')->nullable(); // Limit to specific workflows
            $table->boolean('all_workflows')->default(true);

            $table->text('reason')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->index(['delegator_id', 'is_active'], 'idx_82cc8cc7');
            $table->index(['start_date', 'end_date'], 'idx_ae9231af');
        });

        // ============================================
        // 7. WORKFLOW ESCALATIONS
        // ============================================
        Schema::create('workflow_escalations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('workflow_instance_id')->index();
            $table->uuid('workflow_approval_id')->index();

            $table->integer('escalation_level')->default(1);
            $table->uuid('escalated_from')->index(); // Original approver
            $table->uuid('escalated_to')->index();   // Escalation target

            $table->dateTime('escalated_at');
            $table->enum('escalation_reason', [
                'timeout',
                'manual',
                'sla_breach',
                'priority'
            ]);

            $table->text('notes')->nullable();
            $table->uuid('escalated_by')->nullable(); // Who triggered escalation

            $table->timestamps();

            $table->foreign('workflow_instance_id')->references('id')->on('workflow_instances')->onDelete('cascade');
        });

        // ============================================
        // 8. WORKFLOW NOTIFICATIONS
        // ============================================
        Schema::create('workflow_notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('workflow_instance_id')->index();
            $table->uuid('workflow_approval_id')->nullable();

            $table->uuid('recipient_id')->index();
            $table->enum('notification_type', [
                'approval_request',
                'approval_reminder',
                'approved',
                'rejected',
                'escalated',
                'completed',
                'cancelled'
            ]);

            $table->enum('channel', ['push', 'email', 'whatsapp', 'sms']);
            $table->enum('status', ['pending', 'sent', 'failed', 'read'])->default('pending');

            $table->string('subject')->nullable();
            $table->text('message');
            $table->json('data')->nullable(); // Additional data for notification

            $table->dateTime('sent_at')->nullable();
            $table->dateTime('read_at')->nullable();
            $table->text('error_message')->nullable();

            $table->timestamps();

            $table->foreign('workflow_instance_id')->references('id')->on('workflow_instances')->onDelete('cascade');
            $table->index(['recipient_id', 'status'], 'idx_e537b492');
        });

        // ============================================
        // 9. WORKFLOW HISTORY (Audit Trail)
        // ============================================
        Schema::create('workflow_history', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('workflow_instance_id')->index();

            $table->unsignedBigInteger('user_id')->nullable();
            $table->enum('action', [
                'submitted',
                'approved',
                'rejected',
                'delegated',
                'escalated',
                'cancelled',
                'completed',
                'reminder_sent',
                'level_changed',
                'rule_applied'
            ]);

            $table->integer('level_number')->nullable();
            $table->text('description');
            $table->json('metadata')->nullable(); // Additional context

            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamp('created_at');

            $table->foreign('workflow_instance_id')->references('id')->on('workflow_instances')->onDelete('cascade');
            $table->index('created_at');
        });

        // ============================================
        // 10. DIGITAL SIGNATURES
        // ============================================
        Schema::create('digital_signatures', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('user_id')->index();

            $table->text('signature_data'); // Base64 encoded signature image or hash
            $table->string('signature_type')->default('drawn'); // drawn, typed, uploaded

            $table->string('signed_document_type'); // Model class
            $table->uuid('signed_document_id');

            $table->string('ip_address', 45);
            $table->text('user_agent');
            $table->timestamp('signed_at');

            $table->string('certificate_hash')->nullable(); // For verification
            $table->boolean('is_verified')->default(true);

            $table->timestamps();

            $table->index(['signed_document_type', 'signed_document_id'], 'idx_12f5de02');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('digital_signatures');
        Schema::dropIfExists('workflow_history');
        Schema::dropIfExists('workflow_notifications');
        Schema::dropIfExists('workflow_escalations');
        Schema::dropIfExists('workflow_delegations');
        Schema::dropIfExists('workflow_approvals');
        Schema::dropIfExists('workflow_instances');
        Schema::dropIfExists('workflow_rules');
        Schema::dropIfExists('workflow_levels');
        Schema::dropIfExists('workflow_templates');
    }
};
