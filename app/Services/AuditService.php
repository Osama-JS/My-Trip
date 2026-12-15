<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AuditService
{
    protected static array $redactedKeys = [
        'password',
        'password_confirmation',
        'secret',
        'api_key',
        'token',
        'access_token',
        'otp_code',
    ];

    /**
     * Record an immutable audit trail entry without ever interrupting the caller's transaction.
     */
    public static function log(
        string $action,
        ?Model $auditable = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $actorId = null
    ): void {
        try {
            $request = app()->bound('request') ? request() : null;

            AuditLog::create([
                'actor_id'       => $actorId ?? Auth::id(),
                'action'         => $action,
                'auditable_type' => $auditable ? get_class($auditable) : null,
                'auditable_id'   => $auditable?->getKey(),
                'old_values'     => $oldValues !== null ? self::redact($oldValues) : null,
                'new_values'     => $newValues !== null ? self::redact($newValues) : null,
                'ip_address'     => $request?->ip(),
                'user_agent'     => $request?->userAgent() ? substr((string) $request->userAgent(), 0, 500) : null,
                'created_at'     => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning("AuditService failed to persist [{$action}]: " . $e->getMessage());
        }
    }

    protected static function redact(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key)) {
                $lower = strtolower($key);
                foreach (self::$redactedKeys as $bad) {
                    if (str_contains($lower, $bad)) {
                        $data[$key] = '***REDACTED***';
                        continue 2;
                    }
                }
            }
            if (is_array($value)) {
                $data[$key] = self::redact($value);
            }
        }
        return $data;
    }
}
