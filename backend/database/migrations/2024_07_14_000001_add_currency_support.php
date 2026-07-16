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
        // Add currency fields to restaurants table
        if (Schema::hasTable('restaurants') && !Schema::hasColumn('restaurants', 'default_currency')) {
            Schema::table('restaurants', function (Blueprint $table) {
                $table->string('default_currency', 3)->default('IQD')->after('settings');
                $table->boolean('multi_currency_enabled')->default(false)->after('default_currency');
                $table->json('enabled_currencies')->nullable()->after('multi_currency_enabled');
            });
        }

        // Add currency field to orders table if not exists
        if (Schema::hasTable('orders') && !Schema::hasColumn('orders', 'currency')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('currency', 3)->default('IQD')->after('total');
            });
        }

        // Add currency field to payments table if not exists
        if (Schema::hasTable('payments') && !Schema::hasColumn('payments', 'currency')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->string('currency', 3)->default('IQD')->after('amount');
            });
        }

        // Add locale field to users table if not exists
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'locale')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('locale', 5)->default('ar')->after('role');
            });
        }

        // Add Iraqi-specific fields to branches
        if (Schema::hasTable('branches') && !Schema::hasColumn('branches', 'tax_enabled')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->boolean('tax_enabled')->default(false)->after('settings');
                $table->decimal('tax_rate', 5, 2)->default(0)->after('tax_enabled');
                $table->string('tax_name_ar')->nullable()->after('tax_rate');
                $table->string('tax_name_en')->nullable()->after('tax_name_ar');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('restaurants', 'default_currency')) {
            Schema::table('restaurants', function (Blueprint $table) {
                $table->dropColumn(['default_currency', 'multi_currency_enabled', 'enabled_currencies']);
            });
        }

        if (Schema::hasColumn('orders', 'currency')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('currency');
            });
        }

        if (Schema::hasColumn('payments', 'currency')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->dropColumn('currency');
            });
        }

        if (Schema::hasColumn('users', 'locale')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('locale');
            });
        }

        if (Schema::hasColumn('branches', 'tax_enabled')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->dropColumn(['tax_enabled', 'tax_rate', 'tax_name_ar', 'tax_name_en']);
            });
        }
    }
};
