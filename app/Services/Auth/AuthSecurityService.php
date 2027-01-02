<?php

namespace App\Services\Auth;

use App\Models\User;

class AuthSecurityService
{
    public function __construct(
        protected TotpService $totp,
    ) {}

    public function recordFailedAttempt(User $user): void
    {
        $maxAttempts = (int) config('fastmedi.security.max_failed_login_attempts', 5);
        $lockMinutes = (int) config('fastmedi.security.lockout_minutes', 15);
        $attempts = $user->failed_login_attempts + 1;

        $updates = ['failed_login_attempts' => $attempts];
        if ($attempts >= $maxAttempts) {
            $updates['locked_until'] = now()->addMinutes($lockMinutes);
        }

        $user->forceFill($updates)->save();
    }

    public function resetLoginSecurity(User $user, ?string $ip = null): void
    {
        $updates = [
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
        ];

        if ($ip !== null) {
            $updates['last_login_ip'] = $ip;
        }

        $user->forceFill($updates)->save();
    }

    public function verifyMfaCode(User $user, string $code): bool
    {
        if (! $user->mfa_secret) {
            return false;
        }

        $trimmed = trim($code);
        if ($trimmed === '') {
            return false;
        }

        if ($this->totp->verifyCode($user->mfa_secret, $trimmed)) {
            return true;
        }

        $recoveryCodes = $user->mfa_recovery_codes ?? [];
        $normalized = strtoupper($trimmed);
        if (in_array($normalized, $recoveryCodes, true)) {
            $remaining = array_values(array_diff($recoveryCodes, [$normalized]));
            $user->forceFill(['mfa_recovery_codes' => $remaining])->save();

            return true;
        }

        return false;
    }

    public function lockedMinutesRemaining(User $user): int
    {
        if (! $user->locked_until) {
            return 1;
        }

        return max(1, (int) now()->diffInMinutes($user->locked_until));
    }
}
