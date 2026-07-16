<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Models\UserSession;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Str;

class SessionService
{
    protected $jwtSecret;
    protected $jwtAlgorithm = 'HS256';
    protected $accessTokenTTL = 3600; // 1 hour
    protected $refreshTokenTTL = 604800; // 7 days

    public function __construct()
    {
        $this->jwtSecret = config('app.key');
    }

    /**
     * Create new session
     */
    public function createSession(User $user, array $options = []): UserSession
    {
        $deviceInfo = $options['device_info'] ?? [];
        $remember = $options['remember'] ?? false;

        $expiresAt = $remember 
            ? now()->addDays(30)
            : now()->addHours(24);

        return UserSession::create([
            'id' => Str::uuid(),
            'user_id' => $user->id,
            'tenant_id' => $user->tenant_id,
            'device_id' => $options['device_id'] ?? null,
            'device_name' => $deviceInfo['name'] ?? null,
            'device_type' => $deviceInfo['type'] ?? 'web',
            'device_fingerprint' => $deviceInfo['fingerprint'] ?? null,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'platform' => $deviceInfo['platform'] ?? null,
            'browser' => $deviceInfo['browser'] ?? null,
            'browser_version' => $deviceInfo['browser_version'] ?? null,
            'country_code' => $deviceInfo['country_code'] ?? null,
            'city' => $deviceInfo['city'] ?? null,
            'is_remember_me' => $remember,
            'is_active' => true,
            'expires_at' => $expiresAt,
            'token' => Str::random(64),
            'refresh_token' => Str::random(64),
        ]);
    }

    /**
     * Generate JWT tokens
     */
    public function generateTokens(UserSession $session): array
    {
        $user = $session->user;

        $accessPayload = [
            'iss' => config('app.url'),
            'sub' => $user->id,
            'session_id' => $session->id,
            'tenant_id' => $user->tenant_id,
            'restaurant_id' => $user->restaurant_id,
            'role' => $user->role,
            'iat' => now()->timestamp,
            'exp' => now()->addSeconds($this->accessTokenTTL)->timestamp,
        ];

        $refreshPayload = [
            'iss' => config('app.url'),
            'sub' => $user->id,
            'session_id' => $session->id,
            'type' => 'refresh',
            'iat' => now()->timestamp,
            'exp' => now()->addSeconds($this->refreshTokenTTL)->timestamp,
        ];

        return [
            'access_token' => JWT::encode($accessPayload, $this->jwtSecret, $this->jwtAlgorithm),
            'refresh_token' => JWT::encode($refreshPayload, $this->jwtSecret, $this->jwtAlgorithm),
            'token_type' => 'Bearer',
            'expires_in' => $this->accessTokenTTL,
        ];
    }

    /**
     * Verify and decode JWT token
     */
    public function verifyToken(string $token): ?object
    {
        try {
            return JWT::decode($token, new Key($this->jwtSecret, $this->jwtAlgorithm));
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get session from token
     */
    public function getSessionFromToken(string $token): ?UserSession
    {
        $payload = $this->verifyToken($token);
        
        if (!$payload || !isset($payload->session_id)) {
            return null;
        }

        return UserSession::find($payload->session_id);
    }

    /**
     * Validate session
     */
    public function validateSession(UserSession $session): bool
    {
        if (!$session->isValid()) {
            return false;
        }

        // Update last activity
        $session->updateActivity();

        return true;
    }

    /**
     * Cleanup expired sessions
     */
    public function cleanupExpiredSessions(): int
    {
        return UserSession::expired()
            ->where('is_active', true)
            ->update([
                'is_active' => false,
                'logged_out_at' => now(),
            ]);
    }

    /**
     * Get active sessions for user
     */
    public function getUserActiveSessions(string $userId): \Illuminate\Database\Eloquent\Collection
    {
        return UserSession::byUser($userId)
            ->active()
            ->orderBy('last_activity_at', 'desc')
            ->get();
    }

    /**
     * Revoke session
     */
    public function revokeSession(string $sessionId): bool
    {
        $session = UserSession::find($sessionId);
        
        if (!$session) {
            return false;
        }

        $session->revoke();
        return true;
    }

    /**
     * Force logout suspicious sessions
     */
    public function forceLogoutSuspiciousSessions(string $userId): int
    {
        return UserSession::byUser($userId)
            ->where('is_suspicious', true)
            ->where('is_active', true)
            ->update([
                'is_active' => false,
                'force_logout' => true,
                'logged_out_at' => now(),
            ]);
    }
}
