<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // ============================================
        // DISCOUNTS & PROMOTIONS
        // ============================================
        
        Schema::create('discounts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('restaurant_id');
            
            // Discount Info
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->string('code')->unique();
            $table->text('description')->nullable();
            $table->enum('type', ['percentage', 'fixed_amount', 'buy_x_get_y'])->default('percentage');
            
            // Value
            $table->decimal('value', 10, 2); // Percentage or fixed amount
            $table->decimal('max_discount_amount', 10, 2)->nullable();
            $table->decimal('min_order_amount', 10, 2)->nullable();
            
            // Applicability
            $table->enum('applies_to', ['order', 'category', 'item'])->default('order');
            $table->json('applicable_categories')->nullable(); // Category IDs
            $table->json('applicable_items')->nullable(); // Item IDs
            
            // Buy X Get Y
            $table->integer('buy_quantity')->nullable();
            $table->integer('get_quantity')->nullable();
            $table->uuid('get_item_id')->nullable(); // NULL = same item
            
            // Limits
            $table->integer('usage_limit')->nullable(); // Total uses
            $table->integer('usage_limit_per_customer')->nullable();
            $table->integer('times_used')->default(0);
            
            // Validity
            $table->timestamp('valid_from')->nullable();
            $table->timestamp('valid_until')->nullable();
            $table->json('valid_days')->nullable(); // ["saturday", "sunday", ...]
            $table->time('valid_time_from')->nullable();
            $table->time('valid_time_until')->nullable();
            
            // Restrictions
            $table->json('valid_branches')->nullable(); // Branch IDs
            $table->json('valid_order_types')->nullable(); // ["dine_in", "takeaway", ...]
            $table->boolean('combinable_with_others')->default(false);
            
            // Status
            $table->boolean('is_active')->default(true);
            $table->boolean('requires_coupon_code')->default(false);
            
            // Audit
            $table->timestamps();
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->softDeletes();
            $table->uuid('deleted_by')->nullable();
            
            $table->index(['restaurant_id', 'is_active', 'valid_from', 'valid_until'], 'idx_da253ce9');
            $table->index(['code'], 'idx_56b6164d');
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('restaurant_id');
            $table->uuid('discount_id')->nullable(); // NULL = standalone coupon
            
            // Coupon Info
            $table->string('code')->unique();
            $table->text('description')->nullable();
            $table->enum('type', ['percentage', 'fixed_amount', 'free_item'])->default('percentage');
            $table->decimal('value', 10, 2);
            
            // Free Item
            $table->uuid('free_item_id')->nullable();
            $table->integer('free_item_quantity')->default(1);
            
            // Limits
            $table->integer('total_uses_allowed')->nullable();
            $table->integer('times_used')->default(0);
            $table->integer('uses_per_customer')->default(1);
            $table->decimal('min_order_amount', 10, 2)->nullable();
            
            // Validity
            $table->timestamp('valid_from')->nullable();
            $table->timestamp('valid_until')->nullable();
            
            // Assignment
            $table->uuid('assigned_to_customer_id')->nullable(); // NULL = public
            
            // Status
            $table->boolean('is_active')->default(true);
            $table->boolean('is_single_use')->default(true);
            
            // Audit
            $table->timestamps();
            $table->uuid('created_by')->nullable();
            $table->softDeletes();
            
            $table->index(['code', 'is_active'], 'idx_6aa5ec02');
            $table->index(['restaurant_id', 'is_active'], 'idx_41164329');
        });

        Schema::create('coupon_usage', function (Blueprint $table) {
            $table->id();
            $table->uuid('coupon_id');
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->decimal('discount_amount', 10, 2);
            $table->timestamp('used_at');

            $table->foreign('coupon_id')->references('id')->on('coupons')->cascadeOnDelete();

            $table->index(['coupon_id', 'customer_id'], 'idx_7319d10b');
        });

        Schema::create('gift_cards', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('restaurant_id');
            
            // Card Info
            $table->string('card_number')->unique();
            $table->string('pin')->nullable(); // Encrypted
            $table->string('qr_code')->nullable();
            $table->string('barcode')->nullable();
            
            // Value
            $table->decimal('initial_balance', 10, 2);
            $table->decimal('current_balance', 10, 2);
            $table->string('currency', 3)->default('IQD');
            
            // Assignment
            $table->uuid('purchased_by_customer_id')->nullable();
            $table->uuid('assigned_to_customer_id')->nullable();
            $table->string('recipient_name')->nullable();
            $table->string('recipient_email')->nullable();
            $table->string('recipient_phone')->nullable();
            
            // Validity
            $table->timestamp('valid_from')->nullable();
            $table->timestamp('valid_until')->nullable();
            $table->boolean('never_expires')->default(false);
            
            // Status
            $table->enum('status', ['pending', 'active', 'used', 'expired', 'cancelled'])->default('active');
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('used_at')->nullable();
            
            // Purchase Info
            $table->uuid('purchase_order_id')->nullable();
            $table->decimal('purchase_amount', 10, 2)->nullable();
            
            // Audit
            $table->timestamps();
            $table->uuid('created_by')->nullable();
            $table->softDeletes();
            
            $table->index(['card_number'], 'idx_475921dc');
            $table->index(['restaurant_id', 'status'], 'idx_07952464');
        });

        Schema::create('gift_card_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('gift_card_id');
            $table->unsignedBigInteger('order_id')->nullable();
            $table->enum('type', ['load', 'redeem', 'refund', 'adjustment']);
            $table->decimal('amount', 10, 2);
            $table->decimal('balance_before', 10, 2);
            $table->decimal('balance_after', 10, 2);
            $table->text('notes')->nullable();
            $table->uuid('performed_by')->nullable();
            $table->timestamps();

            $table->foreign('gift_card_id')->references('id')->on('gift_cards')->cascadeOnDelete();

            $table->index(['gift_card_id', 'created_at'], 'idx_6159fb40');
        });

        // ============================================
        // POS REGISTERS & SESSIONS
        // ============================================

        Schema::create('pos_registers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('restaurant_id');
            $table->unsignedBigInteger('branch_id');

            $table->string('name');
            $table->string('code')->unique();
            $table->text('description')->nullable();

            $table->string('device_id')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('mac_address')->nullable();

            $table->boolean('is_active')->default(true);
            $table->boolean('allow_offline')->default(true);

            $table->json('permissions')->nullable();
            $table->json('printer_config')->nullable();

            $table->timestamps();
            $table->uuid('created_by')->nullable();
            $table->softDeletes();

            $table->index(['branch_id', 'is_active'], 'idx_d734e0c3');
        });

        Schema::create('pos_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('branch_id');
            $table->uuid('register_id');
            $table->unsignedBigInteger('user_id');

            $table->string('session_number')->unique();
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->boolean('is_open')->default(true);

            $table->decimal('opening_cash_iqd', 12, 2)->default(0);
            $table->decimal('opening_cash_usd', 12, 2)->default(0);

            $table->decimal('expected_cash_iqd', 12, 2)->default(0);
            $table->decimal('expected_cash_usd', 12, 2)->default(0);

            $table->decimal('actual_cash_iqd', 12, 2)->nullable();
            $table->decimal('actual_cash_usd', 12, 2)->nullable();

            $table->decimal('variance_iqd', 12, 2)->default(0);
            $table->decimal('variance_usd', 12, 2)->default(0);

            $table->decimal('total_card_payments', 12, 2)->default(0);
            $table->decimal('total_online_payments', 12, 2)->default(0);
            $table->decimal('total_gift_card_payments', 12, 2)->default(0);

            $table->integer('total_orders')->default(0);
            $table->decimal('total_sales', 12, 2)->default(0);
            $table->decimal('total_refunds', 12, 2)->default(0);
            $table->decimal('total_tips', 12, 2)->default(0);

            $table->text('opening_notes')->nullable();
            $table->text('closing_notes')->nullable();
            $table->text('variance_explanation')->nullable();

            $table->uuid('closed_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['register_id', 'is_open'], 'idx_ea065ff0');
            $table->index(['user_id', 'opened_at'], 'idx_bd9fe229');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pos_sessions');
        Schema::dropIfExists('pos_registers');
        Schema::dropIfExists('gift_card_transactions');
        Schema::dropIfExists('gift_cards');
        Schema::dropIfExists('coupon_usage');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('discounts');
    }
};
