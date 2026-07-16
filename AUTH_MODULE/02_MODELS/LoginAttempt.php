<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoginAttempt extends Model
{
    use HasFactory, HasUuids;

    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false; // Uses attempted_at only

    protected $fillable = [
        'user_id',
        'identifier',
        'successful',
        'failure_reason',
        'ip_address',
        'user_agent',
        'device_fingerprint',
        'country_code',
        'city',
        'is_suspicious',
        'suspicious_indicators',
        'attempted_at',
    ];

    protected $casts = [
        'successful' => 'boolean',
        'is_suspicious' => 'boolean',
        'attempted_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($attempt) {
            if (empty($attempt->id)) {
                $attempt->id = \Illuminate\Support\Str::uuid();
            }
            $attempt->attempted_at = $attempt->attempted_at ?? now();
        });
    }

    /**
     * Relationships
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scopes
     */
    public function scopeSuccessful($query)
    {
        return $query->where('successful', true);
    }

    public function scopeFailed($query)
    {
        return $query->where('successful', false);
    }

    public function scopeSuspicious($query)
    {
        return $query->where('is_suspicious', true);
    }

    public function scopeRecent($query, int $minutes = 30)
    {
        return $query->where('attempted_at', '>=', now()->subMinutes($minutes));
    }

    public function scopeByIp($query, string $ip)
    {
        return $query->where('ip_address', $ip);
    }

    public function scopeByIdentifier($query, string $identifier)
    {
        return $query->where('identifier', $identifier);
    }

    /**
     * Static helpers
     */
    public static function getRecentFailedAttempts(string $identifier, int $minutes = 30): int
    {
        return static::failed()
            ->byIdentifier($identifier)
            ->recent($minutes)
            ->count();
    }

    public static function getRecentFailedAttemptsByIp(string $ip, int $minutes = 30): int
    {
        return static::failed()
            ->byIp($ip)
            ->recent($minutes)
            ->count();
    }
}
