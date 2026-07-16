<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasFactory, HasUuids, Notifiable, SoftDeletes, HasApiTokens;

    protected $keyType = 'string';
    public $incrementing = false;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'tenant_id',
        'restaurant_id',
        'username',
        'email',
        'password',
        'full_name',
        'first_name',
        'last_name',
        'avatar_url',
        'phone',
        'phone_country_code',
        'employee_code',
        'job_title',
        'department',
        'hired_date',
        'employment_type',
        'role',
        'assigned_branches',
        'custom_permissions',
        'locale',
        'timezone',
        'theme',
        'notifications_enabled',
        'two_factor_enabled',
        'is_active',
        'is_suspended',
        'suspension_reason',
    ];

    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'phone_verified_at' => 'datetime',
        'hired_date' => 'date',
        'assigned_branches' => 'array',
        'custom_permissions' => 'array',
        'notifications_enabled' => 'boolean',
        'two_factor_enabled' => 'boolean',
        'two_factor_confirmed_at' => 'datetime',
        'last_login_at' => 'datetime',
        'password_changed_at' => 'datetime',
        'must_change_password' => 'boolean',
        'password_history' => 'array',
        'trusted_devices' => 'array',
        'is_active' => 'boolean',
        'is_suspended' => 'boolean',
        'suspended_at' => 'datetime',
        'locked_until' => 'datetime',
        'password' => 'hashed',
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($user) {
            if (empty($user->id)) {
                $user->id = \Illuminate\Support\Str::uuid();
            }
            $user->password_changed_at = now();
        });

        static::updating(function ($user) {
            if ($user->isDirty('password')) {
                $user->password_changed_at = now();
                // Add old password to history
                $history = $user->password_history ?? [];
                array_unshift($history, $user->getOriginal('password'));
                $user->password_history = array_slice($history, 0, 5);
            }
        });
    }

    /**
     * Relationships
     */
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function restaurant()
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function roleModel()
    {
        return $this->belongsTo(Role::class, 'role', 'slug');
    }

    public function sessions()
    {
        return $this->hasMany(UserSession::class);
    }

    public function devices()
    {
        return $this->hasMany(UserDevice::class);
    }

    public function loginAttempts()
    {
        return $this->hasMany(LoginAttempt::class);
    }

    public function directPermissions()
    {
        return $this->belongsToMany(Permission::class, 'user_permissions')
            ->withPivot(['granted', 'reason', 'expires_at', 'granted_by'])
            ->withTimestamps();
    }


    public function scopeByTenant($query, $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    public function scopeByRestaurant($query, $restaurantId)
    {
        return $query->where('restaurant_id', $restaurantId);
    }

    public function scopeByRole($query, $role)
    {
        return $query->where('role', $role);
    }

    /**
     * Permission checking methods
     */
    public function hasPermission(string $permission): bool
    {
        // Check direct permissions first (can grant or deny)
        $directPerm = $this->directPermissions()
            ->where('slug', $permission)
            ->wherePivot('expires_at', '>', now())
            ->orWherePivotNull('expires_at')
            ->first();

        if ($directPerm) {
            return $directPerm->pivot->granted;
        }

        // Check role permissions
        $role = $this->roleModel;
        if (!$role) {
            return false;
        }

        return $role->hasPermission($permission);
    }

    public function hasAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }
        return false;
    }

    public function hasAllPermissions(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (!$this->hasPermission($permission)) {
                return false;
            }
        }
        return true;
    }

    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    public function canAccessBranch(string $branchId): bool
    {
        if (empty($this->assigned_branches)) {
            return false;
        }
        return in_array($branchId, $this->assigned_branches);
    }

    /**
     * Account status checks
     */
    public function isLocked(): bool
    {
        return $this->locked_until && $this->locked_until->isFuture();
    }

    public function isSuspended(): bool
    {
        return $this->is_suspended;
    }

    public function canLogin(): bool
    {
        return $this->is_active
            && !$this->isSuspended()
            && !$this->isLocked();
    }

    /**
     * Security methods
     */
    public function recordLoginAttempt(bool $successful, array $data = [])
    {
        LoginAttempt::create([
            'user_id' => $this->id,
            'identifier' => $this->email,
            'successful' => $successful,
            'failure_reason' => $data['failure_reason'] ?? null,
            'ip_address' => $data['ip_address'] ?? request()->ip(),
            'user_agent' => $data['user_agent'] ?? request()->userAgent(),
            'device_fingerprint' => $data['device_fingerprint'] ?? null,
            'is_suspicious' => $data['is_suspicious'] ?? false,
            'attempted_at' => now(),
        ]);

        if (!$successful) {
            $this->increment('failed_login_attempts');

            // Lock account after 5 failed attempts
            if ($this->failed_login_attempts >= 5) {
                $this->locked_until = now()->addMinutes(30);
                $this->save();
            }
        } else {
            $this->failed_login_attempts = 0;
            $this->last_login_at = now();
            $this->last_login_ip = $data['ip_address'] ?? request()->ip();
            $this->last_login_device = $data['device_name'] ?? null;
            $this->save();
        }
    }

    public function needsPasswordChange(): bool
    {
        if ($this->must_change_password) {
            return true;
        }

        // Force password change after 90 days
        if ($this->password_changed_at && $this->password_changed_at->lt(now()->subDays(90))) {
            return true;
        }

        return false;
    }

    public function hasUsedPassword(string $password): bool
    {
        if (empty($this->password_history)) {
            return false;
        }

        foreach ($this->password_history as $oldPassword) {
            if (\Hash::check($password, $oldPassword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Device management
     */
    public function trustDevice(string $fingerprint, array $data = [])
    {
        return $this->devices()->updateOrCreate(
            ['device_fingerprint' => $fingerprint],
            array_merge($data, [
                'is_trusted' => true,
                'last_seen_at' => now(),
            ])
        );
    }

    public function isTrustedDevice(string $fingerprint): bool
    {
        return $this->devices()
            ->where('device_fingerprint', $fingerprint)
            ->where('is_trusted', true)
            ->where('is_active', true)
            ->exists();
    }

    /**
     * Session management
     */
    public function activeSessions()
    {
        return $this->sessions()
            ->where('is_active', true)
            ->where('expires_at', '>', now());
    }

    public function revokeAllSessions()
    {
        $this->sessions()->update([
            'is_active' => false,
            'force_logout' => true,
            'logged_out_at' => now(),
        ]);
    }

    public function revokeSessionsExcept(string $currentSessionId)
    {
        $this->sessions()
            ->where('id', '!=', $currentSessionId)
            ->update([
                'is_active' => false,
                'force_logout' => true,
                'logged_out_at' => now(),
            ]);
    }
}

    /**
     * Scopes
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where('is_suspended', false)
            ->where(function ($q) {
                $q->whereNull('locked_until')
                    ->orWhere('locked_until', '<', now());
            });
    }
