<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

class SitataConfig
{
    public const MODE_STAGING = 'staging';
    public const MODE_LIVE = 'live';

    public const DEFAULT_STAGING_URL = 'https://staging.sitata.com/api/v2';
    public const DEFAULT_LIVE_URL = 'https://www.sitata.com/api/v2';

    public static function activeMode(): string
    {
        $stored = Setting::get('sitata_active_mode');
        if (in_array($stored, [self::MODE_STAGING, self::MODE_LIVE], true)) {
            return $stored;
        }

        // Legacy fallback based on configured API URL / sandbox flag
        $legacyUrl = strtolower((string) Setting::get('sitata_api_url', config('insurance.api_url', self::DEFAULT_STAGING_URL)));
        if (str_contains($legacyUrl, 'staging.sitata.com')) {
            return self::MODE_STAGING;
        }

        return (bool) config('insurance.sandbox', true) ? self::MODE_STAGING : self::MODE_LIVE;
    }

    public static function isStaging(): bool
    {
        return self::activeMode() === self::MODE_STAGING;
    }

    public static function isLive(): bool
    {
        return self::activeMode() === self::MODE_LIVE;
    }

    public static function isEnabled(): bool
    {
        return (string) Setting::get('insurance_enabled', config('insurance.enabled', true) ? '1' : '0') === '1';
    }

    public static function active(): array
    {
        return self::forMode(self::activeMode());
    }

    public static function isConfigured(?string $mode = null): bool
    {
        $cfg = $mode ? self::forMode($mode) : self::active();
        return $cfg['api_key'] !== '' && $cfg['organization_id'] !== '' && $cfg['api_url'] !== '';
    }

    public static function forMode(string $mode): array
    {
        $mode = $mode === self::MODE_LIVE ? self::MODE_LIVE : self::MODE_STAGING;
        $isLive = $mode === self::MODE_LIVE;
        $prefix = "sitata_{$mode}_";

        // Determine whether legacy DB/.env values belong to this environment
        $legacyUrl = trim((string) Setting::get('sitata_api_url', config('insurance.api_url', self::DEFAULT_STAGING_URL)));
        $legacyIsLive = $legacyUrl !== '' && !str_contains(strtolower($legacyUrl), 'staging.sitata.com');
        $legacyMatches = $legacyIsLive === $isLive;

        $orgId = trim((string) Setting::get($prefix . 'organization_id', ''));
        if ($orgId === '' && $legacyMatches) {
            $orgId = trim((string) Setting::get('sitata_organization_id', config('insurance.organization_id', '')));
        }

        $apiKey = self::decryptSecret((string) Setting::get($prefix . 'api_key', ''));
        if ($apiKey === '' && $legacyMatches) {
            $rawLegacyKey = trim((string) Setting::get('sitata_api_key', ''));
            $apiKey = $rawLegacyKey !== ''
                ? self::decryptOrPlaintext($rawLegacyKey)
                : trim((string) config('insurance.api_key', ''));
        }

        $publicToken = trim((string) Setting::get($prefix . 'public_token', ''));
        if ($publicToken === '' && $legacyMatches) {
            $publicToken = trim((string) Setting::get('sitata_public_token', config('insurance.public_token', '')));
        }

        $apiUrl = trim((string) Setting::get($prefix . 'api_url', ''));
        if ($apiUrl === '' && $legacyMatches && $legacyUrl !== '') {
            $apiUrl = $legacyUrl;
        }
        $defaultUrl = $isLive ? self::DEFAULT_LIVE_URL : self::DEFAULT_STAGING_URL;
        $apiUrl = self::normalizeApiUrl($apiUrl !== '' ? $apiUrl : $defaultUrl, $defaultUrl);

        return [
            'mode'            => $mode,
            'is_live'         => $isLive,
            'organization_id' => $orgId,
            'api_key'         => $apiKey,
            'public_token'    => $publicToken,
            'api_url'         => $apiUrl,
            'currency'        => strtoupper((string) Setting::get('insurance_currency', config('insurance.currency', 'SAR'))),
            'emergency_phone' => (string) Setting::get('insurance_emergency_phone', config('insurance.emergency_phone', '+1-800-456-7890')),
            'emergency_email' => (string) Setting::get('insurance_emergency_email', config('insurance.emergency_email', 'assistance@sitata.com')),
        ];
    }

    public static function hasStoredApiKey(string $mode): bool
    {
        $cfg = self::forMode($mode);
        return $cfg['api_key'] !== '';
    }

    public static function storeEncryptedApiKey(string $mode, string $plainKey): void
    {
        $plainKey = trim($plainKey);
        if ($plainKey === '') {
            return;
        }
        $mode = $mode === self::MODE_LIVE ? self::MODE_LIVE : self::MODE_STAGING;
        Setting::set("sitata_{$mode}_api_key", Crypt::encryptString($plainKey));

        // Remove legacy plaintext sitata_api_key once migrated to encrypted per-mode storage
        if ($mode === self::MODE_STAGING && Setting::get('sitata_api_key', '') !== '') {
            Setting::set('sitata_api_key', '');
        }
    }

    public static function normalizeApiUrl(string $url, string $fallback = self::DEFAULT_STAGING_URL): string
    {
        $url = trim($url);
        if ($url === '') {
            return $fallback;
        }
        if (!str_starts_with($url, 'http://') && !str_starts_with($url, 'https://')) {
            $url = 'https://' . $url;
        }
        return rtrim($url, '/');
    }

    private static function decryptSecret(string $value): string
    {
        if ($value === '') {
            return '';
        }
        try {
            return Crypt::decryptString($value);
        } catch (\Throwable $e) {
            Log::warning('SitataConfig: Could not decrypt stored API key.');
            return '';
        }
    }

    private static function decryptOrPlaintext(string $value): string
    {
        if ($value === '') {
            return '';
        }
        try {
            return Crypt::decryptString($value);
        } catch (\Throwable $e) {
            // Legacy unencrypted value before migration
            return $value;
        }
    }
}
