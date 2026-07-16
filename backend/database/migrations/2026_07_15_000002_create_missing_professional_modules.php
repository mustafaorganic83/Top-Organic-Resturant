<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations - Missing Professional Modules Only
     * Creates only the tables that don't exist yet
     */
    public function up(): void
    {
        // ========================================
        // 1. RECIPE MANAGEMENT (Only if not exists)
        // ========================================
        
        if (!Schema::hasTable('recipe_ingredients')) {
            Schema::create('recipe_ingredients', function (Blueprint $table) {
                $table->id();
                $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
                $table->foreignId('inventory_item_id')->nullable()->constrained('inventory_items')->nullOnDelete();
                $table->foreignId('sub_recipe_id')->nullable()->constrained('recipes')->nullOnDelete();
                $table->string('ingredient_name');
                $table->decimal('quantity', 10, 3);
                $table->string('unit', 50);
                $table->decimal('unit_cost', 10, 2)->default(0);
                $table->decimal('total_cost', 10, 2)->default(0);
                $table->integer('sort_order')->default(0);
                $table->boolean('is_optional')->default(false);
                $table->text('notes')->nullable();
                $table->timestamps();
                
                $table->index(['recipe_id', 'sort_order'], 'idx_3fddeadb');
            });
        }

        if (!Schema::hasTable('recipe_steps')) {
            Schema::create('recipe_steps', function (Blueprint $table) {
                $table->id();
                $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
                $table->integer('step_number');
                $table->string('title')->nullable();
                $table->text('instruction');
                $table->integer('duration_minutes')->nullable();
                $table->string('image_url')->nullable();
                $table->json('tips')->nullable();
                $table->timestamps();
                
                $table->index(['recipe_id', 'step_number'], 'idx_0359cb98');
            });
        }

        // ========================================
        // 2. RESERVATION SYSTEM
        // ========================================
        
        if (!Schema::hasTable('reservations')) {
            Schema::create('reservations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('restaurant_id')->nullable()->constrained()->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained()->cascadeOnDelete();
                $table->string('reservation_number', 100)->unique();
                $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
                $table->string('customer_name');
                $table->string('customer_phone', 20);
                $table->string('customer_email')->nullable();
                $table->integer('party_size');
                $table->date('reservation_date');
                $table->time('reservation_time');
                $table->integer('duration_minutes')->default(120);
                $table->enum('status', ['pending', 'confirmed', 'seated', 'completed', 'cancelled', 'no_show'])->default('pending');
                $table->foreignId('table_id')->nullable()->constrained('restaurant_tables')->nullOnDelete();
                $table->string('table_preference')->nullable();
                $table->enum('occasion', ['birthday', 'anniversary', 'business', 'date', 'celebration', 'other', 'none'])->default('none');
                $table->text('special_requests')->nullable();
                $table->boolean('confirmed')->default(false);
                $table->timestamp('confirmed_at')->nullable();
                $table->string('confirmation_method')->nullable();
                $table->timestamp('seated_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->text('cancellation_reason')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->softDeletes();
                
                $table->index(['reservation_date', 'reservation_time'], 'idx_03b1af46');
                $table->index(['branch_id', 'status'], 'idx_062c2fcc');
            });
        }

        if (!Schema::hasTable('reservation_waitlist')) {
            Schema::create('reservation_waitlist', function (Blueprint $table) {
                $table->id();
                $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
                $table->string('customer_name');
                $table->string('customer_phone', 20);
                $table->integer('party_size');
                $table->timestamp('added_at');
                $table->enum('status', ['waiting', 'seated', 'cancelled', 'expired'])->default('waiting');
                $table->timestamp('seated_at')->nullable();
                $table->timestamp('expired_at')->nullable();
                $table->integer('estimated_wait_minutes')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                
                $table->index(['branch_id', 'status', 'added_at'], 'idx_ccdbd9f1');
            });
        }

        // ========================================
        // 3. CRM - Customer Relationship Management
        // ========================================
        
        if (!Schema::hasTable('customer_interactions')) {
            Schema::create('customer_interactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
                $table->enum('type', ['call', 'email', 'sms', 'visit', 'complaint', 'feedback', 'inquiry', 'follow_up'])->default('visit');
                $table->string('subject')->nullable();
                $table->text('notes')->nullable();
                $table->enum('sentiment', ['positive', 'neutral', 'negative'])->default('neutral');
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->timestamp('interaction_date');
                $table->boolean('requires_follow_up')->default(false);
                $table->date('follow_up_date')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
                
                $table->index(['customer_id', 'interaction_date'], 'idx_4a33ef9f');
            });
        }

        if (!Schema::hasTable('customer_preferences')) {
            Schema::create('customer_preferences', function (Blueprint $table) {
                $table->id();
                $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
                $table->json('favorite_items')->nullable();
                $table->json('dietary_restrictions')->nullable();
                $table->json('allergies')->nullable();
                $table->string('preferred_table')->nullable();
                $table->enum('preferred_contact_method', ['sms', 'email', 'phone', 'whatsapp'])->default('sms');
                $table->boolean('marketing_opt_in')->default(true);
                $table->json('custom_preferences')->nullable();
                $table->timestamps();
            });
        }

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_preferences');
        Schema::dropIfExists('customer_interactions');
        Schema::dropIfExists('reservation_waitlist');
        Schema::dropIfExists('reservations');
        Schema::dropIfExists('recipe_steps');
        Schema::dropIfExists('recipe_ingredients');
    }
};
