<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserSession extends Model
{
    use HasFactory, HasUuids;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'tenant_id',
        'token',
        'refresh_token',
        'session_id',
        'device_id',
        'device_name',
        'device_type',
        'device_fingerprint',
        'ip_address',
        'user_agent',
        'platform',
        'browser',
        'browser_version',
        'country_code',
        'city',
        'latitude',
        'longitude',
        'last_activity_at',
        'expires_at',
        'is_remember_me',
        'is_active',
        'is_suspicious',
        'suspicious_reason',
        'force_logout',
        'logged_in_at',
        'logged_out_at',
    ];

    protected $casts = [
        'is_remember_me' => 'boolean',
        'is_active' => 'boolean',
        'is_suspicious' => 'boolean',
        'force_logout' => 'boolean',
        'last_activity_at' => 'datetime',
        'expires_at' => 'datetime',
        'logged_in_at' => 'datetime',
        'logged_out_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($session) {
            if (empty($session->id)) {
                $session->id = \Illuminate\Support\Str::uuid();
            }
            $session->logged_in_at = $session->logged_in_at ?? now();
            $session->last_activity_at = $session->last_activity_at ?? now();
        });
    }

    /**
     * Relationships
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function device()
    {
        return $this->belongsTo(UserDevice::class, 'device_id');
    }

    /**
     * Scopes
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where('force_logout', false)
            ->where('expires_at', '>', now());
    }

    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<=', now());
    }

    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByToken($query, $token)
    {
        return $query->where('token', $token);
    }

    /**
     * Methods
     */
    public function isValid(): bool
    {
        return $this->is_active 
            && !$this->force_logout 
            && $this->expires_at->isFuture();
    }

    public function updateActivity()
    {
        $this->update(['last_activity_at' => now()]);
    }

    public function revoke()
    {
        $this->update([
            'is_active' => false,
            'logged_out_at' => now(),
        ]);
    }

    public function forceLogout(string $reason = null)
    {
        $this->update([
            'is_active' => false,
            'force_logout' => true,
            'logged_out_at' => now(),
            'suspicious_reason' => $reason,
        ]);
    }
}
