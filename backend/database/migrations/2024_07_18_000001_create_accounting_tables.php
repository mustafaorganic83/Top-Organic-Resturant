<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ============================================
        // CHART OF ACCOUNTS
        // ============================================
        
        Schema::create('account_categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            
            // Category Info
            $table->string('code')->unique();
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->enum('type', ['asset', 'liability', 'equity', 'revenue', 'expense'])->index();
            $table->text('description')->nullable();
            
            // Hierarchy
            $table->uuid('parent_id')->nullable();
            $table->integer('level')->default(1);
            $table->string('path')->nullable(); // Materialized path
            
            // Settings
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            
            // Audit
            $table->timestamps();
            $table->uuid('created_by')->nullable();
            $table->softDeletes();
            
            $table->foreign('parent_id')->references('id')->on('account_categories')->nullOnDelete();
            $table->index(['type', 'is_active'], 'idx_12b0d31c');
        });

        Schema::create('accounts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('restaurant_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            
            // Account Info
            $table->string('code')->unique();
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->enum('type', ['asset', 'liability', 'equity', 'revenue', 'expense', 'contra'])->index();
            $table->uuid('category_id')->nullable();
            $table->text('description')->nullable();
            
            // Sub-types for detailed classification
            $table->enum('sub_type', [
                // Assets
                'cash', 'bank', 'accounts_receivable', 'inventory', 'fixed_asset', 'other_asset',
                // Liabilities
                'accounts_payable', 'credit_card', 'loan', 'other_liability',
                // Equity
                'capital', 'retained_earnings', 'drawings',
                // Revenue
                'sales', 'service_revenue', 'other_income',
                // Expense
                'cost_of_goods', 'operating_expense', 'financial_expense', 'other_expense'
            ])->nullable()->index();
            
            // Hierarchy
            $table->uuid('parent_id')->nullable();
            $table->integer('level')->default(1);
            $table->string('path')->nullable();
            
            // Balance Info
            $table->enum('normal_balance', ['debit', 'credit'])->default('debit');
            $table->decimal('opening_balance', 15, 2)->default(0);
            $table->decimal('current_balance', 15, 2)->default(0);
            $table->date('opening_balance_date')->nullable();
            
            // Multi-currency
            $table->string('currency', 3)->default('IQD');
            $table->boolean('allow_multi_currency')->default(false);
            
            // Settings
            $table->boolean('is_control_account')->default(false);
            $table->boolean('is_reconcilable')->default(false);
            $table->boolean('is_cost_center_required')->default(false);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_system')->default(false); // System accounts cannot be deleted
            $table->integer('sort_order')->default(0);
            
            // Tax Settings
            $table->boolean('is_taxable')->default(false);
            $table->uuid('default_tax_id')->nullable();
            
            // Audit
            $table->timestamps();
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->softDeletes();
            
            $table->foreign('category_id')->references('id')->on('account_categories')->nullOnDelete();
            $table->foreign('parent_id')->references('id')->on('accounts')->nullOnDelete();
            
            $table->index(['type', 'is_active'], 'idx_12b0d31c');
            $table->index(['sub_type', 'is_active'], 'idx_0e1112b1');
            $table->index(['restaurant_id', 'branch_id'], 'idx_b8f438d5');
            $table->index('code');
        });

        // ============================================
        // FISCAL PERIODS
        // ============================================
        
        Schema::create('fiscal_years', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            
            // Period Info
            $table->string('name'); // e.g., "FY 2024"
            $table->integer('year');
            $table->date('start_date');
            $table->date('end_date');
            
            // Status
            $table->enum('status', ['open', 'closed', 'locked'])->default('open');
            $table->boolean('is_current')->default(false);
            $table->timestamp('closed_at')->nullable();
            $table->uuid('closed_by')->nullable();
            
            // Audit
            $table->timestamps();
            $table->uuid('created_by')->nullable();
            
            $table->index(['year', 'is_current'], 'idx_f5e0dc44');
            $table->index(['start_date', 'end_date'], 'idx_ae9231af');
        });

        Schema::create('fiscal_periods', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('fiscal_year_id');
            
            // Period Info
            $table->string('name'); // e.g., "January 2024"
            $table->integer('period_number'); // 1-12
            $table->date('start_date');
            $table->date('end_date');
            
            // Status
            $table->enum('status', ['open', 'closed', 'locked'])->default('open');
            $table->boolean('is_current')->default(false);
            $table->timestamp('closed_at')->nullable();
            $table->uuid('closed_by')->nullable();
            
            // Audit
            $table->timestamps();
            
            $table->foreign('fiscal_year_id')->references('id')->on('fiscal_years')->cascadeOnDelete();
            
            $table->index(['fiscal_year_id', 'period_number'], 'idx_b4c4d0de');
            $table->index(['start_date', 'end_date'], 'idx_ae9231af');
        });

        // ============================================
        // JOURNAL ENTRIES & GENERAL LEDGER
        // ============================================

        Schema::create('journal_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('restaurant_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();

            // Entry Info
            $table->string('entry_number')->unique();
            $table->enum('entry_type', ['manual', 'auto', 'opening', 'adjustment', 'closing'])->default('manual');
            $table->date('entry_date');
            $table->uuid('fiscal_year_id')->nullable();
            $table->uuid('fiscal_period_id')->nullable();

            // Source
            $table->enum('source_type', [
                'manual', 'sale', 'purchase', 'payment', 'receipt',
                'inventory', 'payroll', 'adjustment', 'opening', 'closing'
            ])->nullable();
            $table->uuid('source_id')->nullable(); // Polymorphic reference
            $table->string('source_model')->nullable();

            // Description
            $table->text('description');
            $table->text('notes')->nullable();
            $table->string('reference')->nullable();

            // Amounts
            $table->decimal('total_debit', 15, 2)->default(0);
            $table->decimal('total_credit', 15, 2)->default(0);
            $table->string('currency', 3)->default('IQD');

            // Status
            $table->enum('status', ['draft', 'posted', 'voided'])->default('draft');
            $table->timestamp('posted_at')->nullable();
            $table->uuid('posted_by')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->uuid('voided_by')->nullable();
            $table->text('void_reason')->nullable();

            // Recurring Entry
            $table->boolean('is_recurring')->default(false);
            $table->uuid('recurring_template_id')->nullable();

            // Approval
            $table->boolean('requires_approval')->default(false);
            $table->timestamp('approved_at')->nullable();
            $table->uuid('approved_by')->nullable();

            // Audit
            $table->timestamps();
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->softDeletes();

            $table->foreign('fiscal_year_id')->references('id')->on('fiscal_years')->nullOnDelete();
            $table->foreign('fiscal_period_id')->references('id')->on('fiscal_periods')->nullOnDelete();

            $table->index(['entry_date', 'status'], 'idx_59c92f92');
            $table->index(['source_type', 'source_id'], 'idx_294e6519');
            $table->index(['restaurant_id', 'branch_id'], 'idx_b8f438d5');
            $table->index('entry_number');
        });

        Schema::create('journal_entry_lines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('journal_entry_id');

            // Account
            $table->uuid('account_id');

            // Amount
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('credit', 15, 2)->default(0);
            $table->string('currency', 3)->default('IQD');

            // Exchange Rate (for multi-currency)
            $table->decimal('exchange_rate', 10, 6)->default(1);
            $table->decimal('base_debit', 15, 2)->default(0); // In IQD
            $table->decimal('base_credit', 15, 2)->default(0); // In IQD

            // Dimensions
            $table->uuid('cost_center_id')->nullable();
            $table->uuid('project_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();

            // Description
            $table->text('description')->nullable();
            $table->string('reference')->nullable();

            // Reconciliation
            $table->boolean('is_reconciled')->default(false);
            $table->timestamp('reconciled_at')->nullable();

            // Audit
            $table->timestamps();

            $table->foreign('journal_entry_id')->references('id')->on('journal_entries')->cascadeOnDelete();
            $table->foreign('account_id')->references('id')->on('accounts')->cascadeOnDelete();

            $table->index(['journal_entry_id'], 'idx_4ac3026b');
            $table->index(['account_id'], 'idx_179c4a2d');
            $table->index(['cost_center_id', 'project_id'], 'idx_bb564694');
        });

        // ============================================
        // COST CENTERS & PROJECTS
        // ============================================

        Schema::create('cost_centers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('restaurant_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();

            // Cost Center Info
            $table->string('code')->unique();
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->enum('type', ['department', 'branch', 'project', 'product', 'service', 'other'])->default('department');
            $table->text('description')->nullable();

            // Hierarchy
            $table->uuid('parent_id')->nullable();

            // Manager
            $table->uuid('manager_id')->nullable();

            // Settings
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);

            // Audit
            $table->timestamps();
            $table->uuid('created_by')->nullable();
            $table->softDeletes();

            $table->foreign('parent_id')->references('id')->on('cost_centers')->nullOnDelete();

            $table->index(['type', 'is_active'], 'idx_12b0d31c');
            $table->index('code');
        });

        Schema::create('projects', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('restaurant_id')->nullable();

            // Project Info
            $table->string('code')->unique();
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->text('description')->nullable();

            // Timeline
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->enum('status', ['planning', 'active', 'completed', 'cancelled'])->default('planning');

            // Budget
            $table->decimal('budgeted_amount', 15, 2)->default(0);
            $table->decimal('actual_amount', 15, 2)->default(0);

            // Manager
            $table->uuid('manager_id')->nullable();

            // Settings
            $table->boolean('is_active')->default(true);

            // Audit
            $table->timestamps();
            $table->uuid('created_by')->nullable();
            $table->softDeletes();

            $table->index(['status', 'is_active'], 'idx_e6ecbb2e');
            $table->index('code');
        });

        // ============================================
        // BUDGET
        // ============================================

        Schema::create('budgets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('restaurant_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();

            // Budget Info
            $table->string('name');
            $table->uuid('fiscal_year_id');
            $table->enum('type', ['annual', 'quarterly', 'monthly'])->default('annual');
            $table->date('start_date');
            $table->date('end_date');

            // Status
            $table->enum('status', ['draft', 'approved', 'active', 'closed'])->default('draft');
            $table->timestamp('approved_at')->nullable();
            $table->uuid('approved_by')->nullable();

            // Totals
            $table->decimal('total_budgeted', 15, 2)->default(0);
            $table->decimal('total_actual', 15, 2)->default(0);
            $table->decimal('total_variance', 15, 2)->default(0);

            // Notes
            $table->text('description')->nullable();
            $table->text('notes')->nullable();

            // Audit
            $table->timestamps();
            $table->uuid('created_by')->nullable();
            $table->softDeletes();

            $table->foreign('fiscal_year_id')->references('id')->on('fiscal_years')->cascadeOnDelete();

            $table->index(['fiscal_year_id', 'status'], 'idx_60903b76');
            $table->index(['restaurant_id', 'branch_id'], 'idx_b8f438d5');
        });

        Schema::create('budget_lines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('budget_id');
            $table->uuid('account_id');

            // Dimensions
            $table->uuid('cost_center_id')->nullable();
            $table->uuid('project_id')->nullable();

            // Amounts by Period
            $table->decimal('january', 15, 2)->default(0);
            $table->decimal('february', 15, 2)->default(0);
            $table->decimal('march', 15, 2)->default(0);
            $table->decimal('april', 15, 2)->default(0);
            $table->decimal('may', 15, 2)->default(0);
            $table->decimal('june', 15, 2)->default(0);
            $table->decimal('july', 15, 2)->default(0);
            $table->decimal('august', 15, 2)->default(0);
            $table->decimal('september', 15, 2)->default(0);
            $table->decimal('october', 15, 2)->default(0);
            $table->decimal('november', 15, 2)->default(0);
            $table->decimal('december', 15, 2)->default(0);

            // Totals
            $table->decimal('total_budgeted', 15, 2)->default(0);
            $table->decimal('total_actual', 15, 2)->default(0);
            $table->decimal('variance', 15, 2)->default(0);

            // Notes
            $table->text('notes')->nullable();

            // Audit
            $table->timestamps();

            $table->foreign('budget_id')->references('id')->on('budgets')->cascadeOnDelete();
            $table->foreign('account_id')->references('id')->on('accounts')->cascadeOnDelete();
            $table->foreign('cost_center_id')->references('id')->on('cost_centers')->nullOnDelete();
            $table->foreign('project_id')->references('id')->on('projects')->nullOnDelete();

            $table->index(['budget_id', 'account_id'], 'idx_7dad4222');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_lines');
        Schema::dropIfExists('budgets');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('cost_centers');
        Schema::dropIfExists('journal_entry_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('fiscal_periods');
        Schema::dropIfExists('fiscal_years');
        Schema::dropIfExists('accounts');
        Schema::dropIfExists('account_categories');
    }
};
