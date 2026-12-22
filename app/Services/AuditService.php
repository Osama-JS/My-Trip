<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AuditService
{
    public static bool $enabled = true;

    protected static array $redactedKeys = [
        'password',
        'password_confirmation',
        'admin_confirm_password',
        'secret',
        'api_key',
        'token',
        'access_token',
        'remember_token',
        'otp_code',
        'authorization',
        'entity_id',
        'credential',
        'private_key',
        'client_secret',
        'cookie',
        'signature',
    ];

    protected static array $ignoredModels = [
        AuditLog::class,
        \App\Models\Notification::class,
        \App\Models\ApiLog::class,
        \App\Models\HotelApiLog::class,
        \App\Models\SearchLog::class,
    ];

    protected static array $ignoredAttributes = [
        'updated_at',
        'remember_token',
    ];

    /**
     * Record an immutable audit trail entry without ever interrupting the caller's transaction.
     */
    public static function log(
        string $action,
        ?Model $auditable = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $actorId = null,
        ?string $description = null
    ): void {
        if (!self::$enabled) {
            return;
        }

        try {
            $request = app()->bound('request') ? request() : null;

            self::$enabled = false;
            AuditLog::create([
                'actor_id'       => $actorId ?? Auth::id(),
                'action'         => $action,
                'description'    => $description ? mb_substr($description, 0, 255) : null,
                'auditable_type' => $auditable ? get_class($auditable) : null,
                'table_name'     => $auditable ? $auditable->getTable() : null,
                'auditable_id'   => $auditable?->getKey(),
                'old_values'     => $oldValues !== null ? self::redact($oldValues) : null,
                'new_values'     => $newValues !== null ? self::redact($newValues) : null,
                'ip_address'     => $request?->ip(),
                'http_method'    => $request?->method() ? substr(strtoupper((string) $request->method()), 0, 10) : null,
                'url'            => $request?->path() ? substr((string) $request->path(), 0, 500) : null,
                'user_agent'     => $request?->userAgent() ? substr((string) $request->userAgent(), 0, 500) : null,
                'created_at'     => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning("AuditService failed to persist [{$action}]: " . $e->getMessage());
        } finally {
            self::$enabled = true;
        }
    }

    /**
     * Automatically capture Eloquent mutations performed by authenticated admin users.
     */
    public static function recordModelEvent(string $event, Model $model): void
    {
        if (!self::$enabled || app()->runningInConsole()) {
            return;
        }

        if (in_array(get_class($model), self::$ignoredModels, true)) {
            return;
        }

        $user = Auth::user();
        if (!$user) {
            return;
        }

        // Track admin dashboard operations (or any admin-type user action inside /admin*)
        $request = app()->bound('request') ? request() : null;
        $isAdminPath = $request && str_starts_with($request->path(), 'admin');
        $isAdminUser = ($user->user_type ?? null) === 'admin';

        if (!$isAdminPath && !$isAdminUser) {
            return;
        }

        if ($event === 'created') {
            $newValues = $model->getAttributes();
            if (empty($newValues)) {
                return;
            }
            self::log('created', $model, null, $newValues, (int) $user->id);
            return;
        }

        if ($event === 'updated') {
            $changes = $model->getChanges();
            foreach (self::$ignoredAttributes as $ignore) {
                unset($changes[$ignore]);
            }
            if (empty($changes)) {
                return;
            }

            $oldValues = [];
            foreach (array_keys($changes) as $key) {
                $oldValues[$key] = $model->getOriginal($key);
            }

            // Extra safety for Setting model: redact encrypted/secret setting keys by setting `key`
            if ($model instanceof \App\Models\Setting) {
                $settingKey = strtolower((string) ($model->key ?? ''));
                foreach (self::$redactedKeys as $bad) {
                    if (str_contains($settingKey, $bad)) {
                        if (array_key_exists('value', $oldValues)) {
                            $oldValues['value'] = '***REDACTED***';
                        }
                        if (array_key_exists('value', $changes)) {
                            $changes['value'] = '***REDACTED***';
                        }
                        break;
                    }
                }
            }

            self::log('updated', $model, $oldValues, $changes, (int) $user->id);
            return;
        }

        if ($event === 'deleted') {
            self::log('deleted', $model, $model->getAttributes(), null, (int) $user->id);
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
