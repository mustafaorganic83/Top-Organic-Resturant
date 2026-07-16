<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Performance Evaluation Templates
        Schema::create('evaluation_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->text('description')->nullable();
            $table->string('template_type')->default('annual'); // probation, quarterly, annual, custom
            $table->boolean('is_active')->default(true);
            $table->json('metadata')->nullable();
            
            $table->uuid('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
        });

        // KPI Categories
        Schema::create('kpi_categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->text('description')->nullable();
            $table->integer('weight')->default(0); // % weight in overall score
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            
            $table->timestamps();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
        });

        // KPIs (Key Performance Indicators)
        Schema::create('kpis', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('kpi_category_id');
            $table->uuid('evaluation_template_id')->nullable();
            
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->text('description')->nullable();
            $table->string('measurement_type'); // numeric, percentage, rating, yes_no
            $table->decimal('target_value', 10, 2)->nullable();
            $table->string('unit')->nullable(); // %, units, hours, etc.
            $table->integer('weight')->default(0); // % weight within category
            
            $table->integer('min_rating')->default(1);
            $table->integer('max_rating')->default(5);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            
            $table->timestamps();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('kpi_category_id')->references('id')->on('kpi_categories')->onDelete('cascade');
            $table->foreign('evaluation_template_id')->references('id')->on('evaluation_templates')->onDelete('cascade');
        });

        // Employee Evaluations
        Schema::create('employee_evaluations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('employee_id');
            $table->uuid('evaluator_id'); // Manager/HR
            $table->uuid('evaluation_template_id');
            
            $table->string('evaluation_type'); // probation, quarterly, annual, promotion, exit
            $table->date('evaluation_date');
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            
            // Scores
            $table->decimal('overall_score', 5, 2)->nullable();
            $table->string('overall_rating')->nullable(); // outstanding, exceeds, meets, needs_improvement, unsatisfactory
            $table->integer('overall_percentage')->nullable();
            
            // Feedback
            $table->text('strengths')->nullable();
            $table->text('areas_for_improvement')->nullable();
            $table->text('achievements')->nullable();
            $table->text('goals_next_period')->nullable();
            $table->text('training_needs')->nullable();
            $table->text('evaluator_comments')->nullable();
            $table->text('employee_comments')->nullable();
            
            // Recommendations
            $table->boolean('recommend_promotion')->default(false);
            $table->boolean('recommend_salary_increase')->default(false);
            $table->decimal('recommended_increase_percentage', 5, 2)->nullable();
            $table->boolean('recommend_training')->default(false);
            
            // Status
            $table->string('status')->default('draft'); // draft, completed, reviewed, acknowledged, archived
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('employee_acknowledged_at')->nullable();
            $table->uuid('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            
            $table->json('metadata')->nullable();
            $table->timestamps();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
            $table->foreign('evaluator_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('evaluation_template_id')->references('id')->on('evaluation_templates')->onDelete('cascade');
            
            $table->index(['employee_id', 'evaluation_date'], 'idx_c902f0c1');
        });

        // Evaluation KPI Scores
        Schema::create('evaluation_kpi_scores', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('employee_evaluation_id');
            $table->uuid('kpi_id');
            
            $table->decimal('actual_value', 10, 2)->nullable();
            $table->decimal('target_value', 10, 2)->nullable();
            $table->integer('rating')->nullable(); // 1-5
            $table->decimal('weighted_score', 5, 2)->nullable();
            $table->text('comments')->nullable();
            
            $table->timestamps();
            
            $table->foreign('employee_evaluation_id')->references('id')->on('employee_evaluations')->onDelete('cascade');
            $table->foreign('kpi_id')->references('id')->on('kpis')->onDelete('cascade');
        });

        // Employee Documents
        Schema::create('employee_documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('employee_id');
            
            $table->string('document_type'); // contract, id_copy, passport, certificate, degree, medical, other
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('file_path');
            $table->string('file_name');
            $table->string('file_type')->nullable();
            $table->integer('file_size')->nullable();
            
            $table->date('issue_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->uuid('verified_by')->nullable();
            $table->timestamp('verified_at')->nullable();
            
            $table->boolean('is_confidential')->default(false);
            $table->boolean('is_archived')->default(false);
            
            $table->uuid('uploaded_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
            
            $table->index(['employee_id', 'document_type'], 'idx_144746d4');
        });

        // Employee Tasks
        Schema::create('employee_tasks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('employee_id'); // Assigned to
            $table->uuid('assigned_by');
            $table->uuid('project_id')->nullable();
            
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('priority')->default('medium'); // low, medium, high, urgent
            $table->string('status')->default('pending'); // pending, in_progress, blocked, completed, cancelled
            
            $table->date('due_date')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            
            $table->integer('estimated_hours')->nullable();
            $table->integer('actual_hours')->nullable();
            $table->integer('progress_percentage')->default(0);
            
            $table->text('completion_notes')->nullable();
            $table->json('attachments')->nullable();
            $table->json('metadata')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
            $table->foreign('assigned_by')->references('id')->on('users')->onDelete('cascade');
            
            $table->index(['employee_id', 'status'], 'idx_ef251d1f');
            $table->index(['due_date'], 'idx_c3b040ba');
        });

        // Employee Notes/History
        Schema::create('employee_notes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('employee_id');
            $table->uuid('created_by');
            
            $table->string('note_type'); // general, warning, commendation, incident, meeting, other
            $table->string('title')->nullable();
            $table->text('content');
            $table->date('note_date');
            
            $table->boolean('is_private')->default(false);
            $table->boolean('is_important')->default(false);
            $table->json('attachments')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            
            $table->index(['employee_id', 'note_date'], 'idx_757ec1f2');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_notes');
        Schema::dropIfExists('employee_tasks');
        Schema::dropIfExists('employee_documents');
        Schema::dropIfExists('evaluation_kpi_scores');
        Schema::dropIfExists('employee_evaluations');
        Schema::dropIfExists('kpis');
        Schema::dropIfExists('kpi_categories');
        Schema::dropIfExists('evaluation_templates');
    }
};
