<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserDevice extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'tenant_id',
        'device_name',
        'device_type',
        'device_fingerprint',
        'device_model',
        'platform',
        'platform_version',
        'app_version',
        'is_trusted',
        'is_authorized',
        'authorized_at',
        'authorized_by',
        'push_token',
        'push_enabled',
        'first_seen_at',
        'last_seen_at',
        'last_ip',
        'login_count',
        'is_active',
        'is_blocked',
        'block_reason',
        'blocked_at',
    ];

    protected $casts = [
        'is_trusted' => 'boolean',
        'is_authorized' => 'boolean',
        'push_enabled' => 'boolean',
        'is_active' => 'boolean',
        'is_blocked' => 'boolean',
        'authorized_at' => 'datetime',
        'first_seen_at' => 'datetime',
        'last_seen_at' => 'datetime',
        'blocked_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($device) {
            if (empty($device->id)) {
                $device->id = \Illuminate\Support\Str::uuid();
            }
            $device->first_seen_at = $device->first_seen_at ?? now();
            $device->last_seen_at = $device->last_seen_at ?? now();
        });
    }

    /**
     * Relationships
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function sessions()
    {
        return $this->hasMany(UserSession::class, 'device_id');
    }

    /**
     * Scopes
     */
    public function scopeTrusted($query)
    {
        return $query->where('is_trusted', true);
    }

    public function scopeAuthorized($query)
    {
        return $query->where('is_authorized', true);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where('is_blocked', false);
    }

    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Methods
     */
    public function authorize(string $authorizedBy)
    {
        $this->update([
            'is_authorized' => true,
            'authorized_at' => now(),
            'authorized_by' => $authorizedBy,
        ]);
    }

    public function trust()
    {
        $this->update(['is_trusted' => true]);
    }

    public function block(string $reason)
    {
        $this->update([
            'is_blocked' => true,
            'is_active' => false,
            'block_reason' => $reason,
            'blocked_at' => now(),
        ]);
    }

    public function unblock()
    {
        $this->update([
            'is_blocked' => false,
            'is_active' => true,
            'block_reason' => null,
        ]);
    }

    public function recordLogin(string $ip)
    {
        $this->increment('login_count');
        $this->update([
            'last_seen_at' => now(),
            'last_ip' => $ip,
        ]);
    }
}
