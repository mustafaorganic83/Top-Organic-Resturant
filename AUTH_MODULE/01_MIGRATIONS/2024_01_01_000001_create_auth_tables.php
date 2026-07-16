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
        // 1. USERS TABLE (Enhanced)
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('restaurant_id')->index();

            // Authentication
            $table->string('username')->unique();
            $table->string('email')->unique();
            $table->string('password');
            $table->timestamp('email_verified_at')->nullable();

            // Personal Info
            $table->string('full_name');
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('avatar_url')->nullable();

            // Contact
            $table->string('phone', 20)->nullable();
            $table->string('phone_country_code', 5)->default('+964');
            $table->timestamp('phone_verified_at')->nullable();

            // Employment
            $table->string('employee_code', 50)->unique()->nullable();
            $table->string('job_title')->nullable();
            $table->string('department')->nullable();
            $table->date('hired_date')->nullable();
            $table->enum('employment_type', ['full_time', 'part_time', 'contract', 'temporary'])->default('full_time');

            // Access Control
            $table->string('role')->default('cashier'); // Default role slug
            $table->json('assigned_branches')->nullable(); // Array of branch UUIDs
            $table->json('custom_permissions')->nullable(); // Direct permissions

            // Preferences
            $table->string('locale', 5)->default('ar');
            $table->string('timezone', 50)->default('Asia/Baghdad');
            $table->string('theme', 20)->default('light');
            $table->boolean('notifications_enabled')->default(true);

            // Security
            $table->boolean('two_factor_enabled')->default(false);
            $table->string('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();

            // Login Tracking
            $table->timestamp('last_login_at')->nullable();
            $table->ipAddress('last_login_ip')->nullable();
            $table->string('last_login_device')->nullable();
            $table->integer('failed_login_attempts')->default(0);
            $table->timestamp('locked_until')->nullable();

            // Password Management
            $table->timestamp('password_changed_at')->nullable();
            $table->boolean('must_change_password')->default(false);
            $table->json('password_history')->nullable(); // Last 5 passwords

            // Session & Tokens
            $table->string('remember_token', 100)->nullable();
            $table->json('trusted_devices')->nullable(); // Device fingerprints

            // Status
            $table->boolean('is_active')->default(true);
            $table->boolean('is_suspended')->default(false);
            $table->text('suspension_reason')->nullable();
            $table->timestamp('suspended_at')->nullable();

            // Audit
            $table->timestamps();
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->softDeletes();
            $table->uuid('deleted_by')->nullable();
            $table->integer('version')->default(1);

            // Indexes
            $table->index(['tenant_id', 'is_active']);
            $table->index(['restaurant_id', 'role']);
            $table->index('email');
            $table->index('employee_code');
        });

        // 2. ROLES TABLE
        Schema::create('roles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();

            $table->string('name'); // Display name
            $table->string('slug')->index(); // Unique identifier
            $table->string('name_ar')->nullable();
            $table->string('name_en')->nullable();
            $table->text('description')->nullable();
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();

            // Role Type
            $table->boolean('is_system')->default(false); // Cannot be deleted
            $table->boolean('is_default')->default(false); // Default for new users
            $table->integer('level')->default(0); // Hierarchy level (higher = more powerful)

            // Settings
            $table->json('settings')->nullable();

            // Status
            $table->boolean('is_active')->default(true);

            // Audit
            $table->timestamps();
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->softDeletes();
            $table->integer('version')->default(1);

            $table->unique(['tenant_id', 'slug']);
        });

        // 3. PERMISSIONS TABLE
        Schema::create('permissions', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->string('name'); // Display name
            $table->string('slug')->unique(); // e.g., 'orders.create'
            $table->string('module'); // e.g., 'orders', 'menu', 'inventory'
            $table->string('action'); // e.g., 'create', 'read', 'update', 'delete'

            // Descriptions
            $table->text('description')->nullable();
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();

            // Grouping
            $table->string('group')->nullable(); // For UI grouping
            $table->integer('sort_order')->default(0);

            // System
            $table->boolean('is_system')->default(true); // Cannot be deleted

            $table->timestamps();

            $table->index(['module', 'action']);
            $table->index('group');
        });

        // 4. PERMISSION_GROUPS TABLE (for organizing permissions in UI)
        Schema::create('permission_groups', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->string('name_en')->nullable();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('icon')->nullable();
            $table->integer('sort_order')->default(0);

            $table->timestamps();
        });

        // 5. ROLE_PERMISSIONS TABLE (Many-to-Many)
        Schema::create('role_permissions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('role_id');
            $table->uuid('permission_id');

            $table->timestamps();

            $table->foreign('role_id')->references('id')->on('roles')->cascadeOnDelete();
            $table->foreign('permission_id')->references('id')->on('permissions')->cascadeOnDelete();

            $table->unique(['role_id', 'permission_id']);
            $table->index('role_id');
            $table->index('permission_id');
        });

        // 6. USER_PERMISSIONS TABLE (Direct user permissions - override role)
        Schema::create('user_permissions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->uuid('permission_id');

            $table->boolean('granted')->default(true); // TRUE = granted, FALSE = explicitly denied
            $table->text('reason')->nullable(); // Why was this granted/denied
            $table->timestamp('expires_at')->nullable(); // Temporary permission

            $table->timestamps();
            $table->uuid('granted_by')->nullable();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('permission_id')->references('id')->on('permissions')->cascadeOnDelete();

            $table->unique(['user_id', 'permission_id']);
            $table->index(['user_id', 'granted']);
        });

        // 7. USER_SESSIONS TABLE
        Schema::create('user_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->index();
            $table->uuid('tenant_id')->index();

            // Session Info
            $table->string('token')->unique(); // JWT token identifier
            $table->string('refresh_token')->unique()->nullable();
            $table->string('session_id')->nullable(); // Laravel session ID

            // Device Info
            $table->uuid('device_id')->nullable(); // Reference to user_devices
            $table->string('device_name')->nullable();
            $table->string('device_type')->nullable(); // web, mobile, tablet, pos
            $table->string('device_fingerprint')->nullable();

            // Location & Network
            $table->ipAddress('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->string('platform')->nullable(); // iOS, Android, Web, Windows
            $table->string('browser')->nullable();
            $table->string('browser_version')->nullable();

            // Geolocation
            $table->string('country_code', 2)->nullable();
            $table->string('city')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            // Session Management
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_remember_me')->default(false);
            $table->boolean('is_active')->default(true);

            // Security
            $table->boolean('is_suspicious')->default(false);
            $table->text('suspicious_reason')->nullable();
            $table->boolean('force_logout')->default(false);

            // Timestamps
            $table->timestamp('logged_in_at')->nullable();
            $table->timestamp('logged_out_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();

            $table->index(['user_id', 'is_active']);
            $table->index('token');
            $table->index('expires_at');
        });

        // 8. USER_DEVICES TABLE (Trusted devices & device authorization)
        Schema::create('user_devices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->index();
            $table->uuid('tenant_id')->index();

            // Device Identification
            $table->string('device_name');
            $table->string('device_type'); // mobile, tablet, web, pos_terminal
            $table->string('device_fingerprint')->unique(); // Unique device identifier
            $table->string('device_model')->nullable();

            // Platform Info
            $table->string('platform')->nullable(); // iOS, Android, Web
            $table->string('platform_version')->nullable();
            $table->string('app_version')->nullable();

            // Security
            $table->boolean('is_trusted')->default(false);
            $table->boolean('is_authorized')->default(false);
            $table->timestamp('authorized_at')->nullable();
            $table->uuid('authorized_by')->nullable();

            // Push Notifications
            $table->string('push_token')->nullable();
            $table->boolean('push_enabled')->default(true);

            // Tracking
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->ipAddress('last_ip')->nullable();
            $table->integer('login_count')->default(0);

            // Status
            $table->boolean('is_active')->default(true);
            $table->boolean('is_blocked')->default(false);
            $table->text('block_reason')->nullable();
            $table->timestamp('blocked_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();

            $table->index(['user_id', 'is_trusted']);
            $table->index(['user_id', 'is_authorized']);
        });

        // 9. LOGIN_ATTEMPTS TABLE (Track failed login attempts)
        Schema::create('login_attempts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->nullable()->index();

            // Attempt Info
            $table->string('identifier'); // Email or username used
            $table->boolean('successful')->default(false);
            $table->string('failure_reason')->nullable();

            // Device & Network
            $table->ipAddress('ip_address');
            $table->string('user_agent')->nullable();
            $table->string('device_fingerprint')->nullable();

            // Location
            $table->string('country_code', 2)->nullable();
            $table->string('city')->nullable();

            // Security Flags
            $table->boolean('is_suspicious')->default(false);
            $table->text('suspicious_indicators')->nullable();

            $table->timestamp('attempted_at');

            $table->index(['ip_address', 'attempted_at']);
            $table->index(['identifier', 'attempted_at']);
        });

        // 10. PASSWORD_RESETS TABLE (Enhanced)
        Schema::create('password_resets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->nullable();

            $table->string('email')->index();
            $table->string('token')->unique();
            $table->string('otp', 6)->nullable(); // For SMS/Email OTP

            // Security
            $table->ipAddress('ip_address')->nullable();
            $table->string('user_agent')->nullable();

            // Status
            $table->boolean('used')->default(false);
            $table->timestamp('used_at')->nullable();
            $table->timestamp('expires_at');

            $table->timestamp('created_at');

            $table->index('token');
            $table->index(['email', 'used']);
        });

        // 11. TWO_FACTOR_CHALLENGES TABLE
        Schema::create('two_factor_challenges', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');

            $table->string('code', 6);
            $table->string('type'); // totp, sms, email
            $table->string('channel')->nullable(); // Which phone/email used

            $table->boolean('used')->default(false);
            $table->timestamp('used_at')->nullable();
            $table->timestamp('expires_at');
            $table->integer('attempts')->default(0);

            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->index(['user_id', 'used']);
            $table->index('expires_at');
        });

        // 12. API_TOKENS TABLE (For API authentication)
        Schema::create('api_tokens', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->uuid('tenant_id')->index();

            $table->string('name'); // Token name/description
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable(); // JSON array of permissions

            // Usage Tracking
            $table->timestamp('last_used_at')->nullable();
            $table->ipAddress('last_used_ip')->nullable();
            $table->integer('usage_count')->default(0);

            // Restrictions
            $table->json('allowed_ips')->nullable(); // Whitelist IPs
            $table->json('allowed_domains')->nullable();
            $table->timestamp('expires_at')->nullable();

            // Status
            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();

            $table->index(['user_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('api_tokens');
        Schema::dropIfExists('two_factor_challenges');
        Schema::dropIfExists('password_resets');
        Schema::dropIfExists('login_attempts');
        Schema::dropIfExists('user_devices');
        Schema::dropIfExists('user_sessions');
        Schema::dropIfExists('user_permissions');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permission_groups');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('users');
    }
};

            $table->index(['module', 'action']);
            $table->index('group');
        });

        // 4. PERMISSION_GROUPS TABLE (for organizing permissions in UI)
        Schema::create('permission_groups', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->string('name_en')->nullable();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('icon')->nullable();
            $table->integer('sort_order')->default(0);

            $table->timestamps();
        });
