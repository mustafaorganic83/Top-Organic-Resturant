<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 30);
            $table->string('provider', 30);
            $table->boolean('is_active')->default(false);
            $table->json('config')->nullable();
            $table->json('events')->nullable();
            $table->timestamps();
            $table->unique(['restaurant_id', 'channel'], 'uq_9eeac8df');
        });

        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('channel', 30);
            $table->string('provider', 30);
            $table->string('event', 50);
            $table->string('recipient', 100);
            $table->string('template', 100)->nullable();
            $table->text('message')->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('reference')->nullable();
            $table->string('related_type')->nullable();
            $table->unsignedBigInteger('related_id')->nullable();
            $table->json('payload')->nullable();
            $table->json('response')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->index(['restaurant_id', 'channel', 'status'], 'idx_483a166d');
            $table->index(['related_type', 'related_id'], 'idx_1ff21eb2');
        });

        Schema::create('payment_intents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 30);
            $table->string('reference')->unique();
            $table->decimal('amount', 14, 2);
            $table->string('currency', 10)->default('IQD');
            $table->string('status', 20)->default('pending');
            $table->string('checkout_url', 1024)->nullable();
            $table->json('payload')->nullable();
            $table->json('response')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->index(['restaurant_id', 'status'], 'idx_07952464');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_intents');
        Schema::dropIfExists('notification_logs');
        Schema::dropIfExists('integration_settings');
    }
};
