<?php

namespace App\Helpers;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

class OtpSecurity
{
    /**
     * Generate a cryptographically secure 6-digit OTP code.
     */
    public static function generate(): string
    {
        return (string) random_int(100000, 999999);
    }

    /**
     * Verify a stored OTP using constant-time comparison and enforce max failed attempts.
     * Automatically invalidates the OTP after $maxAttempts consecutive failures.
     */
    public static function verify(User $user, string $providedOtp, int $maxAttempts = 5): bool
    {
        if (empty($user->otp_code) || empty($user->otp_expires_at) || $user->otp_expires_at->isPast()) {
            return false;
        }

        if (hash_equals((string) $user->otp_code, $providedOtp)) {
            Cache::forget(self::attemptKey($user->id));
            return true;
        }

        self::recordFailure($user, $maxAttempts);
        return false;
    }

    /**
     * Record a failed OTP verification attempt and invalidate the active OTP once max attempts are hit.
     */
    public static function recordFailure(User $user, int $maxAttempts = 5): void
    {
        $key = self::attemptKey($user->id);
        $attempts = (int) Cache::get($key, 0) + 1;
        Cache::put($key, $attempts, now()->addMinutes(15));

        if ($attempts >= $maxAttempts) {
            $user->forceFill([
                'otp_code' => null,
                'otp_expires_at' => null,
            ])->save();
            Cache::forget($key);
        }
    }

    public static function clearFailures(User $user): void
    {
        Cache::forget(self::attemptKey($user->id));
    }

    protected static function attemptKey(int $userId): string
    {
        return "otp_fail_attempts_{$userId}";
    }
}
