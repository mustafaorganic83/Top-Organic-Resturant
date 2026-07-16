<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Models\UserSession;
use App\Models\LoginAttempt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AuthService
{
    protected $sessionService;
    protected $deviceService;

    public function __construct(
        SessionService $sessionService,
        DeviceService $deviceService
    ) {
        $this->sessionService = $sessionService;
        $this->deviceService = $deviceService;
    }

    /**
     * Authenticate user and create session
     */
    public function login(array $credentials, array $deviceInfo = []): array
    {
        $identifier = $credentials['email'] ?? $credentials['username'];

        // Check rate limiting
        $this->checkRateLimit($identifier, request()->ip());

        // Find user
        $user = $this->findUserByIdentifier($identifier);

        if (!$user) {
            $this->recordFailedAttempt($identifier, 'user_not_found');
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        // Verify password
        if (!Hash::check($credentials['password'], $user->password)) {
            $user->recordLoginAttempt(false, [
                'failure_reason' => 'invalid_password',
                'device_fingerprint' => $deviceInfo['fingerprint'] ?? null,
            ]);
            throw ValidationException::withMessages([
                'password' => [__('auth.password')],
            ]);
        }

        // Check if user can login
        if (!$user->canLogin()) {
            $reason = $this->getLoginBlockReason($user);
            $user->recordLoginAttempt(false, ['failure_reason' => $reason]);
            throw ValidationException::withMessages([
                'email' => [__("auth.{$reason}")],
            ]);
        }

        // Check if device needs authorization
        $fingerprint = $deviceInfo['fingerprint'] ?? null;
        if ($fingerprint && !$user->isTrustedDevice($fingerprint)) {
            // Return pending device authorization
            return [
                'status' => 'device_authorization_required',
                'user_id' => $user->id,
                'device_fingerprint' => $fingerprint,
            ];
        }

        // Check if 2FA is enabled
        if ($user->two_factor_enabled) {
            // Create 2FA challenge
            $challenge = $this->create2FAChallenge($user);
            return [
                'status' => '2fa_required',
                'user_id' => $user->id,
                'challenge_id' => $challenge->id,
                'type' => $challenge->type,
            ];
        }

        // Successful login
        return $this->completeLogin($user, $deviceInfo, $credentials['remember'] ?? false);
    }

    /**
     * Complete login process
     */
    protected function completeLogin(User $user, array $deviceInfo, bool $remember = false): array
    {
        DB::beginTransaction();
        try {
            // Record successful login
            $user->recordLoginAttempt(true, $deviceInfo);

            // Register/update device
            $device = null;
            if (!empty($deviceInfo['fingerprint'])) {
                $device = $this->deviceService->registerDevice($user, $deviceInfo);
            }

            // Create session
            $session = $this->sessionService->createSession($user, [
                'device_id' => $device?->id,
                'device_info' => $deviceInfo,
                'remember' => $remember,
            ]);

            // Generate tokens
            $tokens = $this->sessionService->generateTokens($session);

            DB::commit();

            return [
                'status' => 'success',
                'user' => $user->makeHidden(['password', 'two_factor_secret']),
                'access_token' => $tokens['access_token'],
                'refresh_token' => $tokens['refresh_token'],
                'expires_in' => $tokens['expires_in'],
                'token_type' => 'Bearer',
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Logout user
     */
    public function logout(User $user, ?string $sessionId = null): bool
    {
        if ($sessionId) {
            $session = UserSession::find($sessionId);
            if ($session && $session->user_id === $user->id) {
                $session->revoke();
                return true;
            }
        }

        // Revoke all active sessions
        $user->activeSessions()->update([
            'is_active' => false,
            'logged_out_at' => now(),
        ]);

        return true;
    }

    protected function checkRateLimit(string $identifier, string $ip): void
    {
        $attempts = LoginAttempt::getRecentFailedAttempts($identifier, 15);
        if ($attempts >= 5) {
            throw ValidationException::withMessages([
                'email' => ['Too many login attempts. Please try again in 15 minutes.'],
            ]);
        }

        $ipAttempts = LoginAttempt::getRecentFailedAttemptsByIp($ip, 15);
        if ($ipAttempts >= 10) {
            throw ValidationException::withMessages([
                'email' => ['Too many login attempts from this IP. Please try again later.'],
            ]);
        }
    }

    protected function recordFailedAttempt(string $identifier, string $reason): void
    {
        LoginAttempt::create([
            'identifier' => $identifier,
            'successful' => false,
            'failure_reason' => $reason,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'attempted_at' => now(),
        ]);
    }

    protected function getLoginBlockReason(User $user): string
    {
        if (!$user->is_active) {
            return 'inactive';
        }
        if ($user->isSuspended()) {
            return 'suspended';
        }
        if ($user->isLocked()) {
            return 'locked';
        }
        return 'unknown';
    }

    protected function create2FAChallenge(User $user)
    {
        // Implementation for 2FA challenge creation
        // This is a placeholder - full 2FA implementation would be more complex
        return (object)[
            'id' => \Illuminate\Support\Str::uuid(),
            'type' => 'totp',
        ];
    }

    /**
     * Refresh access token
     */
    public function refreshToken(string $refreshToken): array
    {
        $session = UserSession::where('refresh_token', $refreshToken)
            ->active()
            ->first();

        if (!$session) {
            throw ValidationException::withMessages([
                'token' => ['Invalid or expired refresh token'],
            ]);
        }

        $session->updateActivity();

        return $this->sessionService->generateTokens($session);
    }

    /**
     * Helper methods
     */
    protected function findUserByIdentifier(string $identifier): ?User
    {
        return User::where('email', $identifier)
            ->orWhere('username', $identifier)
            ->first();
    }
