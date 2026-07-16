<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loyalty_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('is_enabled')->default(true);
            $table->decimal('earn_rate', 8, 4)->default(0.001);
            $table->decimal('redeem_rate', 8, 4)->default(1);
            $table->integer('min_redeem_points')->default(100);
            $table->boolean('award_on_completion')->default(true);
            $table->timestamps();
        });

        Schema::create('loyalty_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->integer('min_points')->default(0);
            $table->decimal('earn_multiplier', 5, 2)->default(1);
            $table->string('color', 30)->default('bronze');
            $table->string('benefits')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['restaurant_id', 'min_points'], 'idx_3b72ad18');
        });

        Schema::create('loyalty_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->integer('points');
            $table->integer('balance_after')->default(0);
            $table->string('reason')->nullable();
            $table->timestamps();

            $table->index(['restaurant_id', 'customer_id'], 'idx_cbd2db78');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loyalty_transactions');
        Schema::dropIfExists('loyalty_tiers');
        Schema::dropIfExists('loyalty_settings');
    }
};
