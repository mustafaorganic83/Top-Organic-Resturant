<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ML Models Registry
        Schema::create('ml_models', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('model_name');
            $table->string('model_type'); // sales_forecast, demand_prediction, etc.
            $table->string('algorithm'); // linear_regression, random_forest, neural_network
            $table->string('version');
            $table->json('hyperparameters')->nullable();
            $table->float('accuracy')->nullable();
            $table->float('mae')->nullable(); // Mean Absolute Error
            $table->float('rmse')->nullable(); // Root Mean Squared Error
            $table->string('model_file_path')->nullable();
            $table->timestamp('trained_at')->nullable();
            $table->boolean('is_active')->default(false);
            $table->boolean('is_production')->default(false);
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['tenant_id', 'model_type', 'is_active'], 'idx_8ee0e417');
        });

        // Training Data
        Schema::create('ml_training_data', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('model_id');
            $table->string('data_type'); // sales, inventory, customer
            $table->date('data_date');
            $table->json('features'); // input features
            $table->json('labels'); // target values
            $table->boolean('is_validated')->default(false);
            $table->timestamps();
            
            $table->foreign('model_id')->references('id')->on('ml_models')->onDelete('cascade');
            $table->index(['tenant_id', 'model_id', 'data_date'], 'idx_417d0b23');
        });

        // Sales Forecasts
        Schema::create('sales_forecasts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('model_id');
            $table->date('forecast_date');
            $table->decimal('predicted_revenue', 15, 2);
            $table->integer('predicted_orders');
            $table->decimal('confidence_score', 5, 2); // 0-100%
            $table->json('breakdown_by_hour')->nullable();
            $table->json('breakdown_by_product')->nullable();
            $table->decimal('actual_revenue', 15, 2)->nullable();
            $table->integer('actual_orders')->nullable();
            $table->decimal('accuracy_percentage', 5, 2)->nullable();
            $table->timestamps();
            
            $table->foreign('model_id')->references('id')->on('ml_models');
            $table->index(['tenant_id', 'forecast_date'], 'idx_26912748');
            $table->unique(['tenant_id', 'forecast_date'], 'uq_8cd9af6a');
        });

        // Demand Predictions
        Schema::create('demand_predictions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('model_id');
            $table->uuid('product_id');
            $table->date('prediction_date');
            $table->integer('predicted_quantity');
            $table->decimal('confidence_score', 5, 2);
            $table->json('factors')->nullable(); // seasonality, trends, events
            $table->integer('actual_quantity')->nullable();
            $table->decimal('accuracy_percentage', 5, 2)->nullable();
            $table->timestamps();
            
            $table->foreign('model_id')->references('id')->on('ml_models');
            $table->index(['tenant_id', 'product_id', 'prediction_date'], 'idx_a36cd9c9');
        });

        // Purchase Recommendations
        Schema::create('purchase_recommendations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('product_id');
            $table->integer('recommended_quantity');
            $table->decimal('recommended_order_value', 15, 2);
            $table->date('recommended_order_date');
            $table->date('expected_delivery_date');
            $table->text('reasoning')->nullable(); // AI explanation
            $table->decimal('confidence_score', 5, 2);
            $table->json('factors')->nullable(); // stock level, demand, lead time
            $table->enum('status', ['pending', 'accepted', 'rejected', 'ordered'])->default('pending');
            $table->uuid('created_by_model_id')->nullable();
            $table->timestamps();
            
            $table->foreign('created_by_model_id')->references('id')->on('ml_models');
            $table->index(['tenant_id', 'status', 'recommended_order_date'], 'idx_12703e3b');
        });

        // Food Waste Predictions
        Schema::create('waste_predictions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('product_id');
            $table->date('prediction_date');
            $table->decimal('predicted_waste_kg', 10, 2);
            $table->decimal('predicted_waste_value', 15, 2);
            $table->text('waste_reason')->nullable();
            $table->json('prevention_tips')->nullable();
            $table->decimal('actual_waste_kg', 10, 2)->nullable();
            $table->decimal('actual_waste_value', 15, 2)->nullable();
            $table->timestamps();
            
            $table->index(['tenant_id', 'product_id', 'prediction_date'], 'idx_a36cd9c9');
        });

        // Customer Insights
        Schema::create('customer_insights', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('customer_id');
            $table->string('segment'); // vip, regular, at_risk, new
            $table->decimal('predicted_lifetime_value', 15, 2);
            $table->decimal('churn_probability', 5, 2); // 0-100%
            $table->integer('predicted_next_visit_days')->nullable();
            $table->json('product_preferences')->nullable();
            $table->json('recommended_offers')->nullable();
            $table->json('behavior_patterns')->nullable();
            $table->timestamp('last_analyzed_at');
            $table->timestamps();
            
            $table->index(['tenant_id', 'customer_id'], 'idx_3c4d6b1d');
            $table->index(['tenant_id', 'segment'], 'idx_2347639e');
        });

        // AI Chat Sessions
        Schema::create('ai_chat_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('channel'); // web, whatsapp, api
            $table->string('session_id')->unique();
            $table->json('context')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
            
            $table->index(['tenant_id', 'user_id', 'channel'], 'idx_9576fd6d');
        });

        // AI Chat Messages
        Schema::create('ai_chat_messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('session_id');
            $table->enum('role', ['user', 'assistant', 'system']);
            $table->text('message');
            $table->json('metadata')->nullable(); // intent, entities, confidence
            $table->string('language')->default('ar');
            $table->timestamp('sent_at');
            $table->timestamps();
            
            $table->foreign('session_id')->references('id')->on('ai_chat_sessions')->onDelete('cascade');
            $table->index(['session_id', 'sent_at'], 'idx_63642359');
        });

        // AI Search Queries
        Schema::create('ai_search_queries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('user_id');
            $table->text('query');
            $table->text('normalized_query')->nullable();
            $table->json('search_results')->nullable();
            $table->integer('results_count')->default(0);
            $table->boolean('was_successful')->default(true);
            $table->integer('execution_time_ms')->nullable();
            $table->timestamps();
            
            $table->index(['tenant_id', 'user_id'], 'idx_345dc035');
            // $table->fullText('query'); // Not supported in SQLite
            $table->index('query'); // Use regular index instead
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_search_queries');
        Schema::dropIfExists('ai_chat_messages');
        Schema::dropIfExists('ai_chat_sessions');
        Schema::dropIfExists('customer_insights');
        Schema::dropIfExists('waste_predictions');
        Schema::dropIfExists('purchase_recommendations');
        Schema::dropIfExists('demand_predictions');
        Schema::dropIfExists('sales_forecasts');
        Schema::dropIfExists('ml_training_data');
        Schema::dropIfExists('ml_models');
    }
};
