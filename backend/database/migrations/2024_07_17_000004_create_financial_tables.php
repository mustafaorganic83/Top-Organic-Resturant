<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Salary Advances
        Schema::create('salary_advances', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('employee_id');
            
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('IQD');
            $table->date('request_date');
            $table->text('reason');
            
            // Repayment
            $table->integer('installments')->default(1); // Number of months
            $table->decimal('monthly_deduction', 12, 2);
            $table->decimal('total_repaid', 12, 2)->default(0);
            $table->decimal('balance', 12, 2);
            $table->date('first_deduction_date')->nullable();
            $table->date('final_deduction_date')->nullable();
            
            // Status
            $table->string('status')->default('pending'); // pending, approved, rejected, active, completed, cancelled
            $table->uuid('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_notes')->nullable();
            
            // Payment
            $table->date('disbursed_date')->nullable();
            $table->string('payment_method')->nullable();
            $table->string('payment_reference')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
            $table->foreign('approved_by')->references('id')->on('users')->onDelete('set null');
            
            $table->index(['employee_id', 'status'], 'idx_ef251d1f');
            $table->index(['tenant_id', 'request_date'], 'idx_060faa61');
        });

        // Employee Loans
        Schema::create('employee_loans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('employee_id');
            
            $table->string('loan_number')->unique();
            $table->decimal('principal_amount', 12, 2);
            $table->string('currency', 3)->default('IQD');
            $table->decimal('interest_rate', 5, 2)->default(0); // Annual %
            $table->integer('term_months'); // Loan duration
            $table->decimal('monthly_payment', 12, 2);
            
            $table->date('start_date');
            $table->date('end_date');
            $table->text('purpose');
            $table->text('terms_conditions')->nullable();
            
            // Repayment Tracking
            $table->decimal('total_amount', 12, 2); // Principal + Interest
            $table->decimal('total_paid', 12, 2)->default(0);
            $table->decimal('remaining_balance', 12, 2);
            $table->integer('payments_made')->default(0);
            $table->integer('payments_remaining');
            $table->date('next_payment_date')->nullable();
            
            // Guarantor
            $table->uuid('guarantor_id')->nullable(); // Another employee
            $table->text('guarantor_notes')->nullable();
            
            // Status
            $table->string('status')->default('pending'); // pending, approved, rejected, active, completed, defaulted, cancelled
            $table->uuid('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_notes')->nullable();
            
            // Disbursement
            $table->date('disbursed_date')->nullable();
            $table->string('payment_method')->nullable();
            $table->string('payment_reference')->nullable();
            
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
            $table->foreign('guarantor_id')->references('id')->on('employees')->onDelete('set null');
            $table->foreign('approved_by')->references('id')->on('users')->onDelete('set null');
            
            $table->index(['employee_id', 'status'], 'idx_ef251d1f');
        });

        // Loan Payments
        Schema::create('loan_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('loan_id');
            $table->uuid('payroll_id')->nullable(); // Link to payroll if auto-deducted
            
            $table->integer('payment_number');
            $table->date('payment_date');
            $table->date('due_date');
            
            $table->decimal('principal_amount', 12, 2);
            $table->decimal('interest_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            
            $table->string('status')->default('pending'); // pending, paid, overdue, waived
            $table->string('payment_method')->nullable();
            $table->string('payment_reference')->nullable();
            
            $table->timestamps();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('loan_id')->references('id')->on('employee_loans')->onDelete('cascade');
            
            $table->index(['loan_id', 'payment_number'], 'idx_300484e2');
        });

        // Bonuses
        Schema::create('employee_bonuses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('employee_id');
            
            $table->string('bonus_type'); // performance, annual, sales_commission, holiday, retention, referral
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('IQD');
            $table->date('effective_date');
            $table->text('reason')->nullable();
            $table->text('description')->nullable();
            
            // Tax
            $table->boolean('is_taxable')->default(true);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('net_amount', 12, 2);
            
            // Payment
            $table->uuid('payroll_id')->nullable(); // Link to payroll run
            $table->string('status')->default('pending'); // pending, approved, paid, cancelled
            $table->uuid('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            
            $table->json('metadata')->nullable();
            $table->timestamps();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
            $table->foreign('approved_by')->references('id')->on('users')->onDelete('set null');
            
            $table->index(['employee_id', 'effective_date'], 'idx_ae2de48d');
            $table->index(['tenant_id', 'status'], 'idx_a9a296b3');
        });

        // Penalties/Deductions
        Schema::create('employee_penalties', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('employee_id');
            
            $table->string('penalty_type'); // late, absence, violation, damage, other
            $table->date('incident_date');
            $table->text('description');
            $table->text('violation_details')->nullable();
            
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('IQD');
            $table->date('effective_date');
            
            // Deduction
            $table->boolean('deduct_from_salary')->default(true);
            $table->integer('installments')->default(1);
            $table->decimal('monthly_deduction', 12, 2)->nullable();
            $table->decimal('total_deducted', 12, 2)->default(0);
            $table->decimal('balance', 12, 2);
            
            // Status
            $table->string('status')->default('pending'); // pending, approved, active, completed, waived, cancelled
            $table->uuid('issued_by');
            $table->uuid('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_notes')->nullable();
            
            // Appeal
            $table->boolean('can_appeal')->default(true);
            $table->date('appeal_deadline')->nullable();
            $table->text('appeal_notes')->nullable();
            $table->string('appeal_status')->nullable(); // pending, approved, rejected
            
            $table->json('metadata')->nullable();
            $table->timestamps();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
            $table->foreign('issued_by')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('approved_by')->references('id')->on('users')->onDelete('set null');
            
            $table->index(['employee_id', 'incident_date'], 'idx_2e362b80');
            $table->index(['tenant_id', 'status'], 'idx_a9a296b3');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_penalties');
        Schema::dropIfExists('employee_bonuses');
        Schema::dropIfExists('loan_payments');
        Schema::dropIfExists('employee_loans');
        Schema::dropIfExists('salary_advances');
    }
};
