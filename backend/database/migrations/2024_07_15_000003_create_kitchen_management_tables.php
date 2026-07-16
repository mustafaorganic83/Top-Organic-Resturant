<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ============================================
        // KITCHEN STATIONS
        // ============================================
        
        Schema::create('kitchen_stations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('restaurant_id');
            $table->unsignedBigInteger('branch_id');
            
            // Station Info
            $table->string('name'); // Arabic name
            $table->string('name_en')->nullable();
            $table->string('code')->unique(); // HOT, COLD, GRILL, etc.
            $table->text('description')->nullable();
            $table->enum('type', ['hot', 'cold', 'grill', 'fryer', 'dessert', 'drinks', 'prep'])->default('hot');
            
            // Display Settings
            $table->string('color')->default('#3B82F6'); // UI color
            $table->string('icon')->nullable();
            $table->integer('sort_order')->default(0);
            
            // Capacity
            $table->integer('max_concurrent_orders')->default(10);
            $table->integer('default_prep_time_minutes')->default(15);
            
            // Printer
            $table->string('printer_name')->nullable();
            $table->string('printer_ip')->nullable();
            $table->json('printer_settings')->nullable();
            
            // Status
            $table->boolean('is_active')->default(true);
            $table->boolean('auto_print')->default(true);
            
            // Audit
            $table->timestamps();
            $table->uuid('created_by')->nullable();
            $table->softDeletes();
            
            $table->index(['branch_id', 'is_active'], 'idx_d734e0c3');
            $table->index(['type', 'is_active'], 'idx_12b0d31c');
        });

        // ============================================
        // KITCHEN DISPLAYS
        // ============================================
        
        Schema::create('kitchen_displays', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('branch_id');
            
            // Display Info
            $table->string('name');
            $table->string('device_id')->unique();
            $table->string('device_fingerprint')->nullable();
            
            // Assignment
            $table->json('assigned_stations')->nullable(); // Array of station IDs
            $table->enum('display_mode', ['all', 'station', 'custom'])->default('all');
            
            // Display Settings
            $table->integer('refresh_interval_seconds')->default(5);
            $table->integer('items_per_page')->default(12);
            $table->boolean('show_completed')->default(false);
            $table->boolean('auto_advance')->default(true);
            $table->string('theme')->default('light');
            
            // Device Info
            $table->string('device_type')->nullable(); // tablet, monitor, tv
            $table->string('ip_address')->nullable();
            $table->string('mac_address')->nullable();
            $table->string('app_version')->nullable();
            
            // Status
            $table->boolean('is_active')->default(true);
            $table->boolean('is_online')->default(false);
            $table->timestamp('last_ping_at')->nullable();
            $table->timestamp('last_sync_at')->nullable();
            
            // Audit
            $table->timestamps();
            $table->uuid('created_by')->nullable();
            $table->softDeletes();
            
            $table->index(['branch_id', 'is_active'], 'idx_d734e0c3');
            $table->index(['device_id', 'is_online'], 'idx_82316017');
        });

        // ============================================
        // KITCHEN QUEUE
        // ============================================
        
        Schema::create('kitchen_queue', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('order_item_id');
            $table->uuid('kitchen_station_id');
            
            // Queue Info
            $table->string('queue_number'); // KQ-001
            $table->integer('sequence_number'); // Order in queue
            $table->enum('priority', ['low', 'normal', 'high', 'urgent'])->default('normal');
            
            // Status
            $table->enum('status', ['pending', 'preparing', 'cooking', 'ready', 'served', 'cancelled'])->default('pending');
            $table->enum('previous_status', ['pending', 'preparing', 'cooking', 'ready', 'served', 'cancelled'])->nullable();
            
            // Chef Assignment
            $table->uuid('assigned_to_chef_id')->nullable();
            $table->timestamp('assigned_at')->nullable();
            
            // Timing
            $table->integer('estimated_prep_time_minutes')->default(15);
            $table->timestamp('queued_at');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('cooking_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('served_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            
            // Duration Tracking
            $table->integer('prep_duration_seconds')->nullable();
            $table->integer('cook_duration_seconds')->nullable();
            $table->integer('total_duration_seconds')->nullable();
            
            // Delays
            $table->boolean('is_delayed')->default(false);
            $table->integer('delay_seconds')->default(0);
            $table->text('delay_reason')->nullable();
            
            // Notes & Special Instructions
            $table->text('special_instructions')->nullable();
            $table->text('chef_notes')->nullable();
            
            // Printing
            $table->boolean('printed')->default(false);
            $table->timestamp('printed_at')->nullable();
            $table->integer('print_count')->default(0);
            
            // Bumped (moved to next status)
            $table->uuid('bumped_by')->nullable();
            $table->timestamp('bumped_at')->nullable();
            
            // Audit
            $table->timestamps();
            $table->uuid('created_by')->nullable();
            
            $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
            $table->foreign('order_item_id')->references('id')->on('order_items')->cascadeOnDelete();
            $table->foreign('kitchen_station_id')->references('id')->on('kitchen_stations')->cascadeOnDelete();
            
            $table->index(['kitchen_station_id', 'status', 'sequence_number'], 'idx_3221063d');
            $table->index(['order_id', 'status'], 'idx_d4a219cd');
            $table->index(['assigned_to_chef_id', 'status'], 'idx_5f1e8f90');
            $table->index(['status', 'queued_at'], 'idx_35f8a7c4');
            $table->index(['priority', 'queued_at'], 'idx_961926b1');
        });

        // ============================================
        // KITCHEN TIMERS
        // ============================================
        
        Schema::create('kitchen_timers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('kitchen_queue_id');
            $table->unsignedBigInteger('order_item_id');
            
            // Timer Info
            $table->string('name'); // "Grill Steak", "Fry Fries"
            $table->integer('duration_seconds');
            $table->enum('type', ['prep', 'cook', 'rest', 'custom'])->default('cook');
            
            // Status
            $table->enum('status', ['ready', 'running', 'paused', 'completed', 'cancelled'])->default('ready');
            
            // Timing
            $table->timestamp('started_at')->nullable();
            $table->timestamp('paused_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->integer('elapsed_seconds')->default(0);
            $table->integer('remaining_seconds')->nullable();
            
            // Alerts
            $table->boolean('alert_enabled')->default(true);
            $table->integer('alert_before_seconds')->default(60); // Alert 1 min before
            $table->boolean('alert_sent')->default(false);
            $table->timestamp('alert_sent_at')->nullable();
            
            // Created by chef
            $table->uuid('created_by');
            $table->timestamps();
            
            $table->foreign('kitchen_queue_id')->references('id')->on('kitchen_queue')->cascadeOnDelete();
            $table->foreign('order_item_id')->references('id')->on('order_items')->cascadeOnDelete();
            
            $table->index(['kitchen_queue_id', 'status'], 'idx_bc03cda3');
            $table->index(['status', 'started_at'], 'idx_aeb8b5e7');
        });

        // ============================================
        // KITCHEN PERFORMANCE METRICS
        // ============================================

        Schema::create('kitchen_performance_metrics', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('branch_id');
            $table->uuid('kitchen_station_id')->nullable();
            $table->uuid('chef_id')->nullable();
            $table->date('metric_date');

            // Orders Processed
            $table->integer('total_orders')->default(0);
            $table->integer('completed_orders')->default(0);
            $table->integer('cancelled_orders')->default(0);

            // Timing Metrics
            $table->decimal('avg_prep_time_minutes', 8, 2)->default(0);
            $table->decimal('avg_cook_time_minutes', 8, 2)->default(0);
            $table->decimal('avg_total_time_minutes', 8, 2)->default(0);
            $table->decimal('fastest_time_minutes', 8, 2)->nullable();
            $table->decimal('slowest_time_minutes', 8, 2)->nullable();

            // Efficiency
            $table->integer('on_time_orders')->default(0);
            $table->integer('delayed_orders')->default(0);
            $table->decimal('on_time_percentage', 5, 2)->default(0);
            $table->decimal('avg_delay_minutes', 8, 2)->default(0);

            // Quality
            $table->integer('quality_issues')->default(0);
            $table->integer('remakes')->default(0);
            $table->integer('customer_complaints')->default(0);

            // Productivity
            $table->decimal('items_per_hour', 8, 2)->default(0);
            $table->integer('peak_concurrent_orders')->default(0);

            // Created automatically by system
            $table->timestamps();

            $table->unique(['branch_id', 'kitchen_station_id', 'chef_id', 'metric_date'], 'kitchen_metrics_unique');
            $table->index(['metric_date', 'branch_id'], 'idx_4e2d590d');
            $table->index(['chef_id', 'metric_date'], 'idx_161ec88e');
            $table->index(['kitchen_station_id', 'metric_date'], 'idx_23d6a546');
        });

        // ============================================
        // KITCHEN SYNC QUEUE (for offline operation)
        // ============================================

        Schema::create('kitchen_sync_queue', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('device_id'); // kitchen_displays.device_id
            $table->unsignedBigInteger('branch_id');

            // Sync Operation
            $table->enum('operation', ['create', 'update', 'delete'])->default('update');
            $table->string('entity_type'); // kitchen_queue, kitchen_timer, etc.
            $table->uuid('entity_id');
            $table->json('payload'); // The data to sync

            // Priority
            $table->enum('priority', ['low', 'normal', 'high', 'critical'])->default('normal');

            // Status
            $table->enum('status', ['pending', 'processing', 'completed', 'failed'])->default('pending');
            $table->integer('retry_count')->default(0);
            $table->integer('max_retries')->default(3);
            $table->text('error_message')->nullable();

            // Timing
            $table->timestamp('created_at');
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('next_retry_at')->nullable();

            $table->index(['device_id', 'status', 'priority'], 'idx_84ddbeaa');
            $table->index(['entity_type', 'entity_id'], 'idx_ff3ded08');
            $table->index(['status', 'next_retry_at'], 'idx_17a24f17');
        });

        // ============================================
        // CHEF SHIFT TRACKING
        // ============================================

        Schema::create('chef_shifts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('branch_id');
            $table->uuid('chef_id');
            $table->uuid('kitchen_station_id')->nullable();

            // Shift Info
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->boolean('is_active')->default(true);

            // Performance during shift
            $table->integer('orders_completed')->default(0);
            $table->decimal('avg_prep_time_minutes', 8, 2)->default(0);
            $table->integer('quality_issues')->default(0);

            // Breaks
            $table->json('breaks')->nullable(); // [{started_at, ended_at, duration_minutes}, ...]
            $table->integer('total_break_minutes')->default(0);

            $table->timestamps();

            $table->index(['chef_id', 'is_active'], 'idx_2648623a');
            $table->index(['branch_id', 'started_at'], 'idx_3b7dd291');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chef_shifts');
        Schema::dropIfExists('kitchen_sync_queue');
        Schema::dropIfExists('kitchen_performance_metrics');
        Schema::dropIfExists('kitchen_timers');
        Schema::dropIfExists('kitchen_queue');
        Schema::dropIfExists('kitchen_displays');
        Schema::dropIfExists('kitchen_stations');
    }
};
