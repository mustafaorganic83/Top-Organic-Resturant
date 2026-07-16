<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Report Configurations
        Schema::create('report_configurations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('report_type'); // sales, inventory, kitchen, hr, accounting, etc.
            $table->string('report_name');
            $table->text('description')->nullable();
            $table->json('default_filters')->nullable();
            $table->json('available_columns');
            $table->json('default_columns');
            $table->json('chart_config')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['tenant_id', 'report_type'], 'idx_f8d3b8c3');
        });

        // Saved Reports (User's saved configurations)
        Schema::create('saved_reports', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('user_id');
            $table->uuid('report_configuration_id');
            $table->string('report_name');
            $table->json('filters')->nullable();
            $table->json('selected_columns')->nullable();
            $table->json('chart_settings')->nullable();
            $table->enum('schedule_frequency', ['none', 'daily', 'weekly', 'monthly'])->default('none');
            $table->json('schedule_config')->nullable(); // day, time, recipients
            $table->boolean('is_favorite')->default(false);
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('report_configuration_id')->references('id')->on('report_configurations');
            $table->index(['tenant_id', 'user_id'], 'idx_345dc035');
        });

        // Report Executions (Audit trail)
        Schema::create('report_executions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('user_id');
            $table->string('report_type');
            $table->string('report_name');
            $table->json('filters')->nullable();
            $table->integer('execution_time_ms')->nullable();
            $table->integer('row_count')->nullable();
            $table->enum('export_format', ['view', 'excel', 'pdf', 'csv'])->default('view');
            $table->string('file_path')->nullable();
            $table->timestamp('executed_at');
            $table->timestamps();
            
            $table->index(['tenant_id', 'executed_at'], 'idx_5957ef00');
            $table->index(['user_id', 'executed_at'], 'idx_8a10c4b6');
        });

        // KPI Configurations
        Schema::create('kpi_configurations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('kpi_code')->unique();
            $table->string('kpi_name');
            $table->string('category'); // sales, operations, finance, hr
            $table->text('description')->nullable();
            $table->string('calculation_method'); // sum, average, count, ratio, etc.
            $table->json('calculation_config'); // table, column, formula
            $table->string('display_format'); // number, percentage, currency, time
            $table->string('icon')->nullable();
            $table->string('color')->nullable();
            $table->integer('target_value')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->index('tenant_id');
        });

        // Dashboard Widgets
        Schema::create('dashboard_widgets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('user_id')->nullable(); // null = default for all users
            $table->string('widget_type'); // kpi, chart, table, summary
            $table->string('widget_title');
            $table->uuid('kpi_id')->nullable();
            $table->uuid('report_configuration_id')->nullable();
            $table->json('widget_config'); // size, position, filters
            $table->integer('position_x')->default(0);
            $table->integer('position_y')->default(0);
            $table->integer('width')->default(4);
            $table->integer('height')->default(2);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
            
            $table->foreign('kpi_id')->references('id')->on('kpi_configurations');
            $table->foreign('report_configuration_id')->references('id')->on('report_configurations');
            $table->index(['tenant_id', 'user_id'], 'idx_345dc035');
        });

        // Report Snapshots (For historical comparison)
        Schema::create('report_snapshots', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('snapshot_type'); // daily, weekly, monthly
            $table->date('snapshot_date');
            $table->json('sales_data')->nullable();
            $table->json('inventory_data')->nullable();
            $table->json('kitchen_data')->nullable();
            $table->json('hr_data')->nullable();
            $table->json('accounting_data')->nullable();
            $table->json('kpi_values')->nullable();
            $table->timestamps();
            
            $table->index(['tenant_id', 'snapshot_date'], 'idx_51d55126');
            $table->unique(['tenant_id', 'snapshot_type', 'snapshot_date'], 'uq_9ce1a7c5');
        });

        // Report Subscriptions (Email scheduling)
        Schema::create('report_subscriptions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('saved_report_id');
            $table->json('recipients'); // array of emails
            $table->enum('frequency', ['daily', 'weekly', 'monthly']);
            $table->time('delivery_time');
            $table->string('delivery_day')->nullable(); // monday, tuesday, etc.
            $table->integer('delivery_date')->nullable(); // 1-31 for monthly
            $table->enum('format', ['excel', 'pdf'])->default('pdf');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamp('next_send_at')->nullable();
            $table->timestamps();
            
            $table->foreign('saved_report_id')->references('id')->on('saved_reports');
            $table->index(['tenant_id', 'is_active', 'next_send_at'], 'idx_a47f90bc');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_subscriptions');
        Schema::dropIfExists('report_snapshots');
        Schema::dropIfExists('dashboard_widgets');
        Schema::dropIfExists('kpi_configurations');
        Schema::dropIfExists('report_executions');
        Schema::dropIfExists('saved_reports');
        Schema::dropIfExists('report_configurations');
    }
};
