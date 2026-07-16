<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ============================================
        // RECIPE COST HISTORY
        // ============================================
        
        Schema::create('recipe_cost_history', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('recipe_id');
            
            $table->decimal('ingredient_cost', 10, 2);
            $table->decimal('labor_cost', 10, 2);
            $table->decimal('overhead_cost', 10, 2);
            $table->decimal('total_cost', 10, 2);
            $table->decimal('cost_per_portion', 10, 2);
            
            $table->decimal('selling_price', 10, 2)->nullable();
            $table->decimal('profit_margin', 5, 2)->nullable();
            
            $table->text('notes')->nullable();
            $table->enum('reason', ['ingredient_price_change', 'recipe_update', 'manual_adjustment', 'periodic_review'])->nullable();
            
            $table->timestamp('recorded_at');
            $table->uuid('recorded_by')->nullable();
            
            $table->foreign('recipe_id')->references('id')->on('recipes')->cascadeOnDelete();
            
            $table->index(['recipe_id', 'recorded_at']);
        });

        // ============================================
        // WASTE TRACKING
        // ============================================
        
        Schema::create('waste_log', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('restaurant_id');
            $table->unsignedBigInteger('branch_id');
            
            // What was wasted
            $table->uuid('ingredient_id')->nullable();
            $table->uuid('recipe_id')->nullable();
            $table->unsignedBigInteger('menu_item_id')->nullable();
            
            $table->decimal('quantity', 10, 2);
            $table->string('unit');
            
            $table->decimal('cost_value', 10, 2); // Value of waste
            
            // Why was it wasted
            $table->enum('reason', [
                'expired',
                'spoiled',
                'overproduction',
                'preparation_error',
                'quality_issue',
                'customer_return',
                'other'
            ]);
            $table->text('notes')->nullable();
            
            // When and who
            $table->timestamp('wasted_at');
            $table->uuid('recorded_by');
            
            $table->timestamps();
            
            $table->index(['restaurant_id', 'branch_id', 'wasted_at']);
            $table->index(['ingredient_id']);
        });

        // ============================================
        // INVENTORY CONSUMPTION LOG
        // ============================================
        
        Schema::create('inventory_consumption_log', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('restaurant_id');
            $table->unsignedBigInteger('branch_id');
            
            // What was consumed
            $table->uuid('ingredient_id');
            $table->uuid('recipe_id')->nullable();
            $table->unsignedBigInteger('menu_item_id')->nullable();
            $table->unsignedBigInteger('order_id')->nullable(); // Which order triggered this
            
            // Quantity
            $table->decimal('quantity_consumed', 10, 2);
            $table->string('unit');
            
            // Cost
            $table->decimal('unit_cost', 10, 2);
            $table->decimal('total_cost', 10, 2);
            
            // Auto or manual
            $table->boolean('is_automatic')->default(true);
            
            $table->timestamp('consumed_at');
            $table->uuid('recorded_by')->nullable();
            
            $table->timestamps();
            
            $table->foreign('ingredient_id')->references('id')->on('ingredients')->cascadeOnDelete();
            
            $table->index(['restaurant_id', 'branch_id', 'consumed_at']);
            $table->index(['ingredient_id', 'consumed_at']);
            $table->index(['order_id']);
        });

        // ============================================
        // NUTRITION PROFILES (Detailed)
        // ============================================
        
        Schema::create('nutrition_profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            
            // Can belong to ingredient, recipe, or menu item
            $table->uuid('ingredient_id')->nullable();
            $table->uuid('recipe_id')->nullable();
            $table->unsignedBigInteger('menu_item_id')->nullable();
            
            // Serving info
            $table->decimal('serving_size', 8, 2);
            $table->string('serving_unit');
            
            // Macronutrients
            $table->decimal('calories', 8, 2);
            $table->decimal('total_fat', 8, 2);
            $table->decimal('saturated_fat', 8, 2)->nullable();
            $table->decimal('trans_fat', 8, 2)->nullable();
            $table->decimal('cholesterol', 8, 2)->nullable();
            $table->decimal('sodium', 8, 2)->nullable();
            $table->decimal('total_carbs', 8, 2);
            $table->decimal('dietary_fiber', 8, 2)->nullable();
            $table->decimal('sugars', 8, 2)->nullable();
            $table->decimal('protein', 8, 2);
            
            // Vitamins & Minerals (optional)
            $table->decimal('vitamin_a', 8, 2)->nullable();
            $table->decimal('vitamin_c', 8, 2)->nullable();
            $table->decimal('calcium', 8, 2)->nullable();
            $table->decimal('iron', 8, 2)->nullable();
            
            $table->timestamps();
            
            $table->foreign('ingredient_id')->references('id')->on('ingredients')->cascadeOnDelete();
            $table->foreign('recipe_id')->references('id')->on('recipes')->cascadeOnDelete();
            $table->foreign('menu_item_id')->references('id')->on('menu_items')->cascadeOnDelete();
        });

        // ============================================
        // ALLERGENS MASTER LIST
        // ============================================
        
        Schema::create('allergens', function (Blueprint $table) {
            $table->uuid('id')->primary();
            
            $table->string('name');
            $table->string('name_en');
            $table->string('code')->unique(); // GLUTEN, DAIRY, NUTS, etc.
            
            $table->text('description')->nullable();
            $table->text('description_en')->nullable();
            
            $table->string('icon')->nullable();
            $table->string('color')->nullable();
            
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            
            $table->timestamps();
            
            $table->index(['code', 'is_active']);
        });

        // ============================================
        // YIELD CALCULATIONS
        // ============================================
        
        Schema::create('yield_tests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->unsignedBigInteger('restaurant_id');
            
            $table->uuid('ingredient_id');
            
            // Test info
            $table->string('test_name');
            $table->date('test_date');
            
            // As Purchased (AP)
            $table->decimal('ap_quantity', 10, 2);
            $table->string('ap_unit');
            $table->decimal('ap_cost', 10, 2);
            
            // Edible Portion (EP)
            $table->decimal('ep_quantity', 10, 2);
            $table->string('ep_unit');
            
            // Waste
            $table->decimal('waste_quantity', 10, 2);
            $table->decimal('waste_percentage', 5, 2);
            
            // Yield
            $table->decimal('yield_percentage', 5, 2);
            $table->decimal('ep_cost_per_unit', 10, 2); // Cost after accounting for waste
            
            $table->text('notes')->nullable();
            
            $table->uuid('tested_by');
            $table->timestamps();
            
            $table->foreign('ingredient_id')->references('id')->on('ingredients')->cascadeOnDelete();
            
            $table->index(['ingredient_id', 'test_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('yield_tests');
        Schema::dropIfExists('allergens');
        Schema::dropIfExists('nutrition_profiles');
        Schema::dropIfExists('inventory_consumption_log');
        Schema::dropIfExists('waste_log');
        Schema::dropIfExists('recipe_cost_history');
    }
};
