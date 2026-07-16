<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KitchenDisplay extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'name',
        'device_id',
        'device_fingerprint',
        'assigned_stations',
        'display_mode',
        'refresh_interval_seconds',
        'items_per_page',
        'show_completed',
        'auto_advance',
        'theme',
        'device_type',
        'ip_address',
        'mac_address',
        'app_version',
        'is_active',
        'is_online',
        'last_ping_at',
        'last_sync_at',
        'created_by',
    ];

    protected $casts = [
        'assigned_stations' => 'array',
        'is_active' => 'boolean',
        'is_online' => 'boolean',
        'show_completed' => 'boolean',
        'auto_advance' => 'boolean',
        'refresh_interval_seconds' => 'integer',
        'items_per_page' => 'integer',
        'last_ping_at' => 'datetime',
        'last_sync_at' => 'datetime',
    ];

    // Relationships
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOnline($query)
    {
        return $query->where('is_online', true);
    }

    public function scopeOffline($query)
    {
        return $query->where('is_active', true)
            ->where('is_online', false);
    }

    public function scopeByBranch($query, string $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    // Helper Methods
    public function isOffline(int $thresholdMinutes = 5): bool
    {
        if (!$this->last_ping_at) {
            return true;
        }

        return $this->last_ping_at->lt(now()->subMinutes($thresholdMinutes));
    }

    public function markOnline(): void
    {
        $this->update([
            'is_online' => true,
            'last_ping_at' => now(),
        ]);
    }

    public function markOffline(): void
    {
        $this->update(['is_online' => false]);
    }

    public function needsSync(): bool
    {
        if (!$this->last_sync_at) {
            return true;
        }

        return $this->last_sync_at->lt(now()->subSeconds($this->refresh_interval_seconds));
    }
}
