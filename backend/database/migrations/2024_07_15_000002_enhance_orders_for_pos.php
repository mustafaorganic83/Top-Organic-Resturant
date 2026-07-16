<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add POS-specific columns to existing orders table
        Schema::table('orders', function (Blueprint $table) {
            // POS Session
            $table->uuid('pos_session_id')->nullable()->after('branch_id');
            $table->uuid('cashier_id')->nullable()->after('user_id');
            
            // Split Bill Support
            $table->uuid('parent_order_id')->nullable(); // If this is a split order
            $table->boolean('is_split')->default(false);
            $table->integer('split_number')->nullable(); // 1/3, 2/3, etc.
            $table->integer('total_splits')->nullable();
            
            // Merged Orders
            $table->json('merged_from_orders')->nullable(); // Array of order IDs
            $table->boolean('is_merged')->default(false);
            
            // Transfer
            $table->uuid('transferred_from_table_id')->nullable();
            $table->uuid('transferred_to_table_id')->nullable();
            $table->uuid('transferred_from_order_id')->nullable();
            $table->timestamp('transferred_at')->nullable();
            $table->uuid('transferred_by')->nullable();
            
            // Discount & Promotions
            $table->json('applied_discounts')->nullable(); // [{id, type, amount}, ...]
            $table->json('applied_coupons')->nullable();
            $table->decimal('total_discount', 10, 2)->default(0);
            $table->decimal('coupon_discount', 10, 2)->default(0);
            
            // Service Charge
            $table->decimal('service_charge_rate', 5, 2)->nullable(); // Percentage
            $table->decimal('service_charge_amount', 10, 2)->default(0);
            $table->boolean('service_charge_taxable')->default(false);
            
            // Tips
            $table->decimal('tip_amount', 10, 2)->default(0);
            $table->enum('tip_type', ['none', 'percentage', 'fixed'])->default('none');
            $table->decimal('tip_percentage', 5, 2)->nullable();
            
            // Gift Card
            $table->decimal('gift_card_amount', 10, 2)->default(0);
            $table->json('used_gift_cards')->nullable(); // [{card_id, amount}, ...]
            
            // Loyalty
            $table->integer('loyalty_points_earned')->default(0);
            $table->integer('loyalty_points_redeemed')->default(0);
            $table->decimal('loyalty_discount', 10, 2)->default(0);
            
            // Rounding
            $table->decimal('rounding_adjustment', 10, 2)->default(0);
            $table->decimal('final_total', 10, 2)->default(0); // After rounding
            
            // Kitchen & Printing
            $table->boolean('kitchen_printed')->default(false);
            $table->timestamp('kitchen_printed_at')->nullable();
            $table->integer('kitchen_print_count')->default(0);
            $table->boolean('receipt_printed')->default(false);
            $table->timestamp('receipt_printed_at')->nullable();
            $table->integer('receipt_print_count')->default(0);
            
            // Tracking
            $table->string('tracking_number')->unique()->nullable();
            $table->string('qr_code')->nullable();
            $table->string('barcode')->nullable();
            
            // Online Orders
            $table->boolean('is_online_order')->default(false);
            $table->string('online_platform')->nullable(); // 'website', 'app', 'talabat', etc.
            $table->string('online_order_id')->nullable();
            
            // Delivery Tracking
            $table->decimal('estimated_delivery_time_minutes', 5, 2)->nullable();
            $table->timestamp('estimated_delivery_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->decimal('delivery_distance_km', 5, 2)->nullable();
            
            // Customer Feedback
            $table->integer('rating')->nullable(); // 1-5
            $table->text('feedback')->nullable();
            $table->timestamp('feedback_at')->nullable();
            
            $table->index(['pos_session_id']);
            $table->index(['cashier_id']);
            $table->index(['parent_order_id']);
            $table->index(['tracking_number']);
            $table->index(['is_online_order', 'status']);
        });

        // Order Modifications Log
        Schema::create('order_modifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('order_id');
            $table->enum('type', ['split', 'merge', 'transfer_table', 'transfer_order', 'discount_applied', 'discount_removed', 'item_void', 'order_void', 'payment_refund']);
            $table->text('description');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('reason')->nullable();
            $table->uuid('performed_by');
            $table->uuid('approved_by')->nullable(); // For operations requiring approval
            $table->timestamps();
            
            $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
            
            $table->index(['order_id', 'created_at']);
            $table->index(['type', 'performed_by']);
        });

        // Refunds
        Schema::create('refunds', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('order_id');
            $table->uuid('payment_id')->nullable(); // Which payment to refund
            
            // Refund Info
            $table->string('refund_number')->unique();
            $table->enum('type', ['full', 'partial', 'item'])->default('full');
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('IQD');
            
            // Refund Method
            $table->enum('method', ['cash', 'card', 'online', 'gift_card', 'original_method'])->default('original_method');
            $table->string('reference')->nullable();
            
            // Items (for partial refunds)
            $table->json('refunded_items')->nullable(); // [{order_item_id, quantity, amount}, ...]
            
            // Reason
            $table->text('reason')->nullable();
            $table->enum('reason_category', ['customer_request', 'wrong_order', 'quality_issue', 'cancelled', 'other'])->nullable();
            
            // Approval
            $table->enum('status', ['pending', 'approved', 'rejected', 'completed'])->default('pending');
            $table->uuid('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            
            // Processing
            $table->uuid('processed_by')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->text('processing_notes')->nullable();
            
            $table->timestamps();
            $table->uuid('created_by');
            $table->softDeletes();
            
            $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
            
            $table->index(['order_id']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('order_modifications');
        Schema::dropIfExists('pos_sessions');
        
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'pos_session_id', 'cashier_id', 'parent_order_id', 'is_split',
                'split_number', 'total_splits', 'merged_from_orders', 'is_merged',
                'transferred_from_table_id', 'transferred_to_table_id',
                'transferred_from_order_id', 'transferred_at', 'transferred_by',
                'applied_discounts', 'applied_coupons', 'total_discount', 'coupon_discount',
                'service_charge_rate', 'service_charge_amount', 'service_charge_taxable',
                'tip_amount', 'tip_type', 'tip_percentage',
                'gift_card_amount', 'used_gift_cards',
                'loyalty_points_earned', 'loyalty_points_redeemed', 'loyalty_discount',
                'rounding_adjustment', 'final_total',
                'kitchen_printed', 'kitchen_printed_at', 'kitchen_print_count',
                'receipt_printed', 'receipt_printed_at', 'receipt_print_count',
                'tracking_number', 'qr_code', 'barcode',
                'is_online_order', 'online_platform', 'online_order_id',
                'estimated_delivery_time_minutes', 'estimated_delivery_at',
                'picked_up_at', 'delivered_at', 'delivery_distance_km',
                'rating', 'feedback', 'feedback_at'
            ]);
        });
    }
};
