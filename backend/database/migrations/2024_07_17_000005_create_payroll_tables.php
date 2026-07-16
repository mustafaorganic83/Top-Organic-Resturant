<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Payroll Runs
        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('restaurant_id')->nullable();
            
            $table->string('payroll_number')->unique();
            $table->string('period_type')->default('monthly'); // weekly, biweekly, monthly
            $table->integer('year');
            $table->integer('month')->nullable();
            $table->integer('week_number')->nullable();
            $table->date('period_start');
            $table->date('period_end');
            $table->date('payment_date');
            
            // Summary
            $table->integer('total_employees')->default(0);
            $table->decimal('total_gross_salary', 15, 2)->default(0);
            $table->decimal('total_allowances', 15, 2)->default(0);
            $table->decimal('total_bonuses', 15, 2)->default(0);
            $table->decimal('total_overtime', 15, 2)->default(0);
            $table->decimal('total_deductions', 15, 2)->default(0);
            $table->decimal('total_advances', 15, 2)->default(0);
            $table->decimal('total_loans', 15, 2)->default(0);
            $table->decimal('total_penalties', 15, 2)->default(0);
            $table->decimal('total_tax', 15, 2)->default(0);
            $table->decimal('total_net_salary', 15, 2)->default(0);
            
            // Status
            $table->string('status')->default('draft'); // draft, calculated, approved, paid, cancelled
            $table->uuid('calculated_by')->nullable();
            $table->timestamp('calculated_at')->nullable();
            $table->uuid('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->uuid('paid_by')->nullable();
            $table->timestamp('paid_at')->nullable();
            
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            
            $table->uuid('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->index(['tenant_id', 'year', 'month'], 'idx_eb29367a');
            $table->index(['status', 'payment_date'], 'idx_f177260e');
        });

        // Employee Payroll (Individual Salary Slips)
        Schema::create('employee_payrolls', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('payroll_run_id');
            $table->unsignedBigInteger('employee_id');
            
            // Period
            $table->date('period_start');
            $table->date('period_end');
            $table->date('payment_date');
            
            // Basic Salary
            $table->decimal('basic_salary', 12, 2);
            $table->integer('working_days')->default(0);
            $table->integer('actual_working_days')->default(0);
            $table->integer('absent_days')->default(0);
            $table->integer('leave_days')->default(0);
            $table->decimal('daily_rate', 10, 2);
            $table->decimal('prorated_salary', 12, 2); // If mid-month join/leave
            
            // Allowances
            $table->decimal('housing_allowance', 10, 2)->default(0);
            $table->decimal('transportation_allowance', 10, 2)->default(0);
            $table->decimal('food_allowance', 10, 2)->default(0);
            $table->decimal('other_allowances', 10, 2)->default(0);
            $table->decimal('total_allowances', 10, 2)->default(0);
            
            // Overtime
            $table->decimal('regular_overtime_hours', 8, 2)->default(0);
            $table->decimal('regular_overtime_amount', 10, 2)->default(0);
            $table->decimal('weekend_overtime_hours', 8, 2)->default(0);
            $table->decimal('weekend_overtime_amount', 10, 2)->default(0);
            $table->decimal('holiday_overtime_hours', 8, 2)->default(0);
            $table->decimal('holiday_overtime_amount', 10, 2)->default(0);
            $table->decimal('total_overtime', 10, 2)->default(0);
            
            // Bonuses
            $table->decimal('performance_bonus', 10, 2)->default(0);
            $table->decimal('commission', 10, 2)->default(0);
            $table->decimal('other_bonuses', 10, 2)->default(0);
            $table->decimal('total_bonuses', 10, 2)->default(0);
            
            // Gross Salary
            $table->decimal('gross_salary', 12, 2);
            
            // Deductions
            $table->decimal('absent_deduction', 10, 2)->default(0);
            $table->decimal('late_deduction', 10, 2)->default(0);
            $table->decimal('advance_deduction', 10, 2)->default(0);
            $table->decimal('loan_deduction', 10, 2)->default(0);
            $table->decimal('penalty_deduction', 10, 2)->default(0);
            $table->decimal('other_deductions', 10, 2)->default(0);
            $table->decimal('total_deductions', 12, 2)->default(0);
            
            // Tax (Iraqi tax is minimal for most employees)
            $table->decimal('taxable_income', 12, 2)->default(0);
            $table->decimal('tax_amount', 10, 2)->default(0);
            
            // Social Security (if applicable)
            $table->decimal('social_security', 10, 2)->default(0);
            
            // Net Salary
            $table->decimal('net_salary', 12, 2);
            
            // Payment
            $table->string('payment_method')->nullable();
            $table->string('payment_reference')->nullable();
            $table->string('status')->default('pending'); // pending, paid, cancelled
            $table->timestamp('paid_at')->nullable();
            
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('payroll_run_id')->references('id')->on('payroll_runs')->onDelete('cascade');
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
            
            $table->unique(['payroll_run_id', 'employee_id'], 'uq_64c025b3');
            $table->index(['employee_id', 'payment_date'], 'idx_a4aba4cd');
        });

        // Payroll Details (Breakdown line items)
        Schema::create('payroll_details', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('employee_payroll_id');
            
            $table->string('type'); // earning, deduction, tax, contribution
            $table->string('category'); // basic, allowance, bonus, overtime, advance, loan, penalty, tax, etc.
            $table->string('description');
            $table->decimal('amount', 10, 2);
            $table->boolean('is_taxable')->default(false);
            
            $table->uuid('reference_id')->nullable(); // Links to bonus, advance, loan, penalty
            $table->string('reference_type')->nullable(); // App\Models\EmployeeBonus, etc.
            
            $table->timestamps();
            
            $table->foreign('employee_payroll_id')->references('id')->on('employee_payrolls')->onDelete('cascade');
            $table->index(['employee_payroll_id', 'type'], 'idx_fe4031f4');
        });

        // Payroll Adjustments
        Schema::create('payroll_adjustments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('employee_payroll_id');
            $table->uuid('adjusted_by');
            
            $table->string('adjustment_type'); // manual_earning, manual_deduction, correction
            $table->text('reason');
            $table->decimal('amount', 10, 2);
            $table->text('description')->nullable();
            
            $table->uuid('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            
            $table->timestamps();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('employee_payroll_id')->references('id')->on('employee_payrolls')->onDelete('cascade');
            $table->foreign('adjusted_by')->references('id')->on('users')->onDelete('cascade');
        });

        // Salary History (Track all changes)
        Schema::create('salary_history', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('employee_id');
            
            $table->date('effective_date');
            $table->decimal('old_basic_salary', 12, 2)->nullable();
            $table->decimal('new_basic_salary', 12, 2);
            $table->decimal('increase_amount', 10, 2)->nullable();
            $table->decimal('increase_percentage', 5, 2)->nullable();
            
            $table->string('reason'); // promotion, annual_increase, market_adjustment, merit, contract_renewal
            $table->text('notes')->nullable();
            
            $table->uuid('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            
            $table->uuid('created_by')->nullable();
            $table->timestamps();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
            
            $table->index(['employee_id', 'effective_date'], 'idx_ae2de48d');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_history');
        Schema::dropIfExists('payroll_adjustments');
        Schema::dropIfExists('payroll_details');
        Schema::dropIfExists('employee_payrolls');
        Schema::dropIfExists('payroll_runs');
    }
};
