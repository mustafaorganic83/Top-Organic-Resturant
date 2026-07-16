<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Support\Str;

class DeviceService
{
    /**
     * Register or update device
     */
    public function registerDevice(User $user, array $deviceInfo): UserDevice
    {
        $fingerprint = $deviceInfo['fingerprint'] ?? Str::uuid();

        return UserDevice::updateOrCreate(
            [
                'user_id' => $user->id,
                'device_fingerprint' => $fingerprint,
            ],
            [
                'tenant_id' => $user->tenant_id,
                'device_name' => $deviceInfo['name'] ?? 'Unknown Device',
                'device_type' => $deviceInfo['type'] ?? 'web',
                'device_model' => $deviceInfo['model'] ?? null,
                'platform' => $deviceInfo['platform'] ?? null,
                'platform_version' => $deviceInfo['platform_version'] ?? null,
                'app_version' => $deviceInfo['app_version'] ?? null,
                'push_token' => $deviceInfo['push_token'] ?? null,
                'last_seen_at' => now(),
                'last_ip' => request()->ip(),
            ]
        );
    }

    /**
     * Authorize device
     */
    public function authorizeDevice(string $deviceId, string $authorizedBy): bool
    {
        $device = UserDevice::find($deviceId);

        if (!$device) {
            return false;
        }

        $device->authorize($authorizedBy);
        return true;
    }

    /**
     * Trust device
     */
    public function trustDevice(string $deviceId): bool
    {
        $device = UserDevice::find($deviceId);

        if (!$device) {
            return false;
        }

        $device->trust();
        return true;
    }

    /**
     * Block device
     */
    public function blockDevice(string $deviceId, string $reason): bool
    {
        $device = UserDevice::find($deviceId);

        if (!$device) {
            return false;
        }

        $device->block($reason);

        // Also revoke all active sessions from this device
        $device->sessions()->active()->update([
            'is_active' => false,
            'force_logout' => true,
            'logged_out_at' => now(),
        ]);

        return true;
    }

    /**
     * Unblock device
     */
    public function unblockDevice(string $deviceId): bool
    {
        $device = UserDevice::find($deviceId);

        if (!$device) {
            return false;
        }

        $device->unblock();
        return true;
    }

    /**
     * Get user devices
     */
    public function getUserDevices(string $userId): \Illuminate\Database\Eloquent\Collection
    {
        return UserDevice::byUser($userId)
            ->orderBy('last_seen_at', 'desc')
            ->get();
    }

    /**
     * Get trusted devices
     */
    public function getTrustedDevices(string $userId): \Illuminate\Database\Eloquent\Collection
    {
        return UserDevice::byUser($userId)
            ->trusted()
            ->active()
            ->orderBy('last_seen_at', 'desc')
            ->get();
    }

    /**
     * Remove device
     */
    public function removeDevice(string $deviceId, string $userId): bool
    {
        $device = UserDevice::where('id', $deviceId)
            ->where('user_id', $userId)
            ->first();

        if (!$device) {
            return false;
        }

        // Revoke all sessions for this device
        $device->sessions()->update([
            'is_active' => false,
            'logged_out_at' => now(),
        ]);

        $device->delete();
        return true;
    }

    /**
     * Update push token
     */
    public function updatePushToken(string $deviceId, string $pushToken): bool
    {
        $device = UserDevice::find($deviceId);

        if (!$device) {
            return false;
        }

        $device->update([
            'push_token' => $pushToken,
            'push_enabled' => true,
        ]);

        return true;
    }

    /**
     * Record device login
     */
    public function recordDeviceLogin(string $deviceId, string $ip): void
    {
        $device = UserDevice::find($deviceId);

        if ($device) {
            $device->recordLogin($ip);
        }
    }
}
