<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ============================================
        // ACCOUNTS PAYABLE
        // ============================================
        
        Schema::create('supplier_invoices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('restaurant_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            
            // Invoice Info
            $table->string('invoice_number')->unique();
            $table->string('supplier_invoice_number')->nullable();
            $table->unsignedBigInteger('supplier_id');
            $table->date('invoice_date');
            $table->date('due_date');
            
            // Amounts
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('balance_due', 15, 2)->default(0);
            $table->string('currency', 3)->default('IQD');
            
            // Payment Terms
            $table->integer('payment_terms_days')->default(30);
            
            // Status
            $table->enum('status', ['draft', 'approved', 'posted', 'partially_paid', 'paid', 'overdue', 'cancelled'])->default('draft');
            $table->enum('payment_status', ['unpaid', 'partially_paid', 'paid'])->default('unpaid');
            
            // GL Posting
            $table->uuid('journal_entry_id')->nullable();
            $table->timestamp('posted_at')->nullable();
            
            // Reference
            $table->uuid('purchase_order_id')->nullable();
            $table->text('description')->nullable();
            $table->text('notes')->nullable();
            
            // Audit
            $table->timestamps();
            $table->uuid('created_by')->nullable();
            $table->softDeletes();
            
            $table->index(['supplier_id', 'status'], 'idx_20683b09');
            $table->index(['due_date', 'payment_status'], 'idx_04dbc653');
            $table->index('invoice_number');
        });

        Schema::create('supplier_invoice_lines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('supplier_invoice_id');
            
            // Line Info
            $table->text('description');
            $table->uuid('inventory_item_id')->nullable();
            $table->decimal('quantity', 12, 4)->default(1);
            $table->string('unit')->nullable();
            
            // Amounts
            $table->decimal('unit_price', 12, 4)->default(0);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            
            // Accounting
            $table->uuid('account_id')->nullable();
            $table->uuid('cost_center_id')->nullable();
            
            // Audit
            $table->timestamps();
            
            $table->foreign('supplier_invoice_id')->references('id')->on('supplier_invoices')->cascadeOnDelete();
        });

        // ============================================
        // ACCOUNTS RECEIVABLE
        // ============================================
        
        Schema::create('customer_invoices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('restaurant_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            
            // Invoice Info
            $table->string('invoice_number')->unique();
            $table->unsignedBigInteger('customer_id');
            $table->date('invoice_date');
            $table->date('due_date');
            
            // Amounts
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('balance_due', 15, 2)->default(0);
            $table->string('currency', 3)->default('IQD');
            
            // Payment Terms
            $table->integer('payment_terms_days')->default(0); // Restaurants usually immediate
            
            // Status
            $table->enum('status', ['draft', 'posted', 'partially_paid', 'paid', 'overdue', 'cancelled'])->default('draft');
            $table->enum('payment_status', ['unpaid', 'partially_paid', 'paid'])->default('unpaid');
            
            // GL Posting
            $table->uuid('journal_entry_id')->nullable();
            $table->timestamp('posted_at')->nullable();
            
            // Reference
            $table->unsignedBigInteger('order_id')->nullable(); // Link to POS order
            $table->text('description')->nullable();
            $table->text('notes')->nullable();
            
            // Audit
            $table->timestamps();
            $table->uuid('created_by')->nullable();
            $table->softDeletes();
            
            $table->index(['customer_id', 'status'], 'idx_5823b900');
            $table->index(['due_date', 'payment_status'], 'idx_04dbc653');
            $table->index('invoice_number');
        });

        Schema::create('customer_invoice_lines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('customer_invoice_id');
            
            // Line Info
            $table->text('description');
            $table->unsignedBigInteger('menu_item_id')->nullable();
            $table->decimal('quantity', 12, 4)->default(1);
            
            // Amounts
            $table->decimal('unit_price', 12, 4)->default(0);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            
            // Accounting
            $table->uuid('account_id')->nullable();
            
            // Audit
            $table->timestamps();
            
            $table->foreign('customer_invoice_id')->references('id')->on('customer_invoices')->cascadeOnDelete();
        });

        // ============================================
        // PAYMENTS
        // ============================================
        
        Schema::create('supplier_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('supplier_id');
            
            // Payment Info
            $table->string('payment_number')->unique();
            $table->date('payment_date');
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3)->default('IQD');
            
            // Payment Method
            $table->enum('payment_method', ['cash', 'check', 'bank_transfer', 'credit_card', 'other'])->default('bank_transfer');
            $table->uuid('bank_account_id')->nullable();
            $table->string('reference_number')->nullable();
            
            // GL Posting
            $table->uuid('journal_entry_id')->nullable();
            $table->timestamp('posted_at')->nullable();
            
            // Notes
            $table->text('notes')->nullable();
            
            // Audit
            $table->timestamps();
            $table->uuid('created_by')->nullable();
            $table->softDeletes();
            
            $table->index(['supplier_id', 'payment_date'], 'idx_45195ae0');
            $table->index('payment_number');
        });

        Schema::create('supplier_payment_allocations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('supplier_payment_id');
            $table->uuid('supplier_invoice_id');
            $table->decimal('amount', 15, 2);
            
            $table->timestamps();
            
            $table->foreign('supplier_payment_id')->references('id')->on('supplier_payments')->cascadeOnDelete();
            $table->foreign('supplier_invoice_id')->references('id')->on('supplier_invoices')->cascadeOnDelete();
        });

        Schema::create('customer_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('customer_id');
            
            // Payment Info
            $table->string('payment_number')->unique();
            $table->date('payment_date');
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3)->default('IQD');
            
            // Payment Method
            $table->enum('payment_method', ['cash', 'check', 'bank_transfer', 'credit_card', 'other'])->default('cash');
            $table->uuid('bank_account_id')->nullable();
            $table->string('reference_number')->nullable();
            
            // GL Posting
            $table->uuid('journal_entry_id')->nullable();
            $table->timestamp('posted_at')->nullable();
            
            // Notes
            $table->text('notes')->nullable();
            
            // Audit
            $table->timestamps();
            $table->uuid('created_by')->nullable();
            $table->softDeletes();
            
            $table->index(['customer_id', 'payment_date'], 'idx_fedd4ee2');
            $table->index('payment_number');
        });

        Schema::create('customer_payment_allocations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('customer_payment_id');
            $table->uuid('customer_invoice_id');
            $table->decimal('amount', 15, 2);
            
            $table->timestamps();
            
            $table->foreign('customer_payment_id')->references('id')->on('customer_payments')->cascadeOnDelete();
            $table->foreign('customer_invoice_id')->references('id')->on('customer_invoices')->cascadeOnDelete();
        });

        // ============================================
        // BANK ACCOUNTS & RECONCILIATION
        // ============================================

        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('restaurant_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();

            // Account Info
            $table->string('account_name');
            $table->string('account_number');
            $table->string('bank_name');
            $table->string('bank_branch')->nullable();
            $table->string('swift_code')->nullable();
            $table->string('iban')->nullable();

            // Linked GL Account
            $table->uuid('gl_account_id');

            // Currency
            $table->string('currency', 3)->default('IQD');

            // Balances
            $table->decimal('opening_balance', 15, 2)->default(0);
            $table->decimal('current_balance', 15, 2)->default(0);
            $table->date('opening_balance_date')->nullable();

            // Settings
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);

            // Audit
            $table->timestamps();
            $table->uuid('created_by')->nullable();
            $table->softDeletes();

            $table->foreign('gl_account_id')->references('id')->on('accounts')->cascadeOnDelete();

            $table->index(['restaurant_id', 'is_active'], 'idx_41164329');
            $table->index('account_number');
        });

        Schema::create('bank_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('bank_account_id');

            // Transaction Info
            $table->date('transaction_date');
            $table->string('transaction_number')->nullable();
            $table->enum('type', ['deposit', 'withdrawal', 'fee', 'interest', 'transfer', 'other'])->default('withdrawal');
            $table->text('description');

            // Amount
            $table->decimal('amount', 15, 2);
            $table->enum('amount_type', ['debit', 'credit'])->default('debit');

            // Balance
            $table->decimal('balance_after', 15, 2)->default(0);

            // Reconciliation
            $table->boolean('is_reconciled')->default(false);
            $table->uuid('reconciliation_id')->nullable();
            $table->timestamp('reconciled_at')->nullable();

            // GL Posting
            $table->uuid('journal_entry_id')->nullable();

            // Reference
            $table->string('reference')->nullable();
            $table->uuid('payment_id')->nullable(); // Link to supplier/customer payment

            // Audit
            $table->timestamps();
            $table->uuid('created_by')->nullable();

            $table->foreign('bank_account_id')->references('id')->on('bank_accounts')->cascadeOnDelete();

            $table->index(['bank_account_id', 'transaction_date'], 'idx_9e5907d5');
            $table->index('is_reconciled');
        });

        Schema::create('bank_reconciliations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('bank_account_id');

            // Reconciliation Info
            $table->string('reconciliation_number')->unique();
            $table->date('statement_date');
            $table->date('start_date');
            $table->date('end_date');

            // Statement Balance
            $table->decimal('statement_opening_balance', 15, 2)->default(0);
            $table->decimal('statement_closing_balance', 15, 2)->default(0);

            // Book Balance
            $table->decimal('book_opening_balance', 15, 2)->default(0);
            $table->decimal('book_closing_balance', 15, 2)->default(0);

            // Reconciliation
            $table->decimal('reconciled_deposits', 15, 2)->default(0);
            $table->decimal('reconciled_withdrawals', 15, 2)->default(0);
            $table->decimal('unreconciled_deposits', 15, 2)->default(0);
            $table->decimal('unreconciled_withdrawals', 15, 2)->default(0);
            $table->decimal('difference', 15, 2)->default(0);

            // Status
            $table->enum('status', ['draft', 'in_progress', 'completed', 'approved'])->default('draft');
            $table->timestamp('completed_at')->nullable();
            $table->uuid('completed_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->uuid('approved_by')->nullable();

            // Notes
            $table->text('notes')->nullable();

            // Audit
            $table->timestamps();
            $table->uuid('created_by')->nullable();

            $table->foreign('bank_account_id')->references('id')->on('bank_accounts')->cascadeOnDelete();

            $table->index(['bank_account_id', 'status'], 'idx_2d095f21');
            $table->index('statement_date');
        });

        // ============================================
        // CASH MANAGEMENT
        // ============================================

        Schema::create('cash_registers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('branch_id');

            // Register Info
            $table->string('register_name');
            $table->string('register_code')->unique();

            // Linked GL Account
            $table->uuid('gl_account_id');

            // Settings
            $table->decimal('opening_float', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);

            // Audit
            $table->timestamps();
            $table->uuid('created_by')->nullable();
            $table->softDeletes();

            $table->foreign('gl_account_id')->references('id')->on('accounts')->cascadeOnDelete();

            $table->index(['branch_id', 'is_active'], 'idx_d734e0c3');
        });

        Schema::create('cash_register_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('cash_register_id');
            $table->uuid('cashier_id');

            // Session Info
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();

            // Opening
            $table->decimal('opening_float', 15, 2)->default(0);
            $table->decimal('expected_closing', 15, 2)->default(0);
            $table->decimal('actual_closing', 15, 2)->default(0);
            $table->decimal('difference', 15, 2)->default(0);

            // Totals
            $table->decimal('total_sales', 15, 2)->default(0);
            $table->decimal('total_cash_sales', 15, 2)->default(0);
            $table->decimal('total_card_sales', 15, 2)->default(0);
            $table->decimal('total_refunds', 15, 2)->default(0);

            // Status
            $table->enum('status', ['open', 'closed', 'reconciled'])->default('open');

            // GL Posting
            $table->uuid('journal_entry_id')->nullable();

            // Notes
            $table->text('closing_notes')->nullable();

            // Audit
            $table->timestamps();

            $table->foreign('cash_register_id')->references('id')->on('cash_registers')->cascadeOnDelete();

            $table->index(['cash_register_id', 'status'], 'idx_64341141');
            $table->index(['cashier_id', 'opened_at'], 'idx_1bf21e5d');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_register_sessions');
        Schema::dropIfExists('cash_registers');
        Schema::dropIfExists('bank_reconciliations');
        Schema::dropIfExists('bank_transactions');
        Schema::dropIfExists('bank_accounts');
        Schema::dropIfExists('customer_payment_allocations');
        Schema::dropIfExists('customer_payments');
        Schema::dropIfExists('supplier_payment_allocations');
        Schema::dropIfExists('supplier_payments');
        Schema::dropIfExists('customer_invoice_lines');
        Schema::dropIfExists('customer_invoices');
        Schema::dropIfExists('supplier_invoice_lines');
        Schema::dropIfExists('supplier_invoices');
    }
};
