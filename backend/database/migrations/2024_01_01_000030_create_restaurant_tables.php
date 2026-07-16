<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurant_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->string('number');
            $table->string('name')->nullable();
            $table->integer('capacity')->default(4);
            $table->string('zone')->nullable();
            $table->string('status')->default('available');
            $table->integer('position_x')->nullable();
            $table->integer('position_y')->nullable();
            $table->string('shape')->default('square');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['branch_id', 'status'], 'idx_062c2fcc');
            $table->unique(['branch_id', 'number'], 'uq_45dfafe4');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_tables');
    }
};
