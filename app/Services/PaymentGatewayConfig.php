<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

class PaymentGatewayConfig
{
    public const MODE_TEST = 'test';
    public const MODE_LIVE = 'live';

    public const TABBY_DEFAULT_BASE_URL = 'https://api.tabby.ai/api/v2';
    public const TAMARA_DEFAULT_TEST_BASE_URL = 'https://api-sandbox.tamara.co';
    public const TAMARA_DEFAULT_LIVE_BASE_URL = 'https://api.tamara.co';

    public static function activeMode(string $gateway): string
    {
        $gateway = strtolower($gateway);
        $stored = Setting::get("{$gateway}_active_mode");
        if (in_array($stored, [self::MODE_TEST, self::MODE_LIVE], true)) {
            return $stored;
        }

        if ($gateway === 'tamara') {
            $url = (string) config('services.tamara.base_url', self::TAMARA_DEFAULT_LIVE_BASE_URL);
            return str_contains($url, 'sandbox') ? self::MODE_TEST : self::MODE_LIVE;
        }

        return self::MODE_LIVE;
    }

    public static function tabby(?string $mode = null): array
    {
        $mode = $mode && in_array($mode, [self::MODE_TEST, self::MODE_LIVE], true)
            ? $mode
            : self::activeMode('tabby');

        $prefix = "tabby_{$mode}_";
        $envMatches = self::activeMode('tabby') === $mode;

        $baseUrl = trim((string) Setting::get($prefix . 'base_url', ''));
        if ($baseUrl === '' && $envMatches) {
            $baseUrl = (string) config('services.tabby.base_url', self::TABBY_DEFAULT_BASE_URL);
        }
        $baseUrl = rtrim($baseUrl !== '' ? $baseUrl : self::TABBY_DEFAULT_BASE_URL, '/');

        $publicKey = trim((string) Setting::get($prefix . 'public_key', ''));
        if ($publicKey === '' && $envMatches) {
            $publicKey = (string) config('services.tabby.public_key', '');
        }

        $secretKey = self::decryptSecret((string) Setting::get($prefix . 'secret_key', ''));
        if ($secretKey === '' && $envMatches) {
            $secretKey = (string) config('services.tabby.secret_key', '');
        }

        $merchantCode = trim((string) Setting::get($prefix . 'merchant_code', ''));
        if ($merchantCode === '' && $envMatches) {
            $merchantCode = (string) config('services.tabby.merchant_code', '');
        }

        return [
            'mode' => $mode,
            'base_url' => $baseUrl,
            'public_key' => $publicKey,
            'secret_key' => $secretKey,
            'merchant_code' => $merchantCode,
        ];
    }

    public static function tamara(?string $mode = null): array
    {
        $mode = $mode && in_array($mode, [self::MODE_TEST, self::MODE_LIVE], true)
            ? $mode
            : self::activeMode('tamara');

        $isTest = $mode === self::MODE_TEST;
        $prefix = "tamara_{$mode}_";
        $defaultUrl = $isTest ? self::TAMARA_DEFAULT_TEST_BASE_URL : self::TAMARA_DEFAULT_LIVE_BASE_URL;
        $envUrl = (string) config('services.tamara.base_url', self::TAMARA_DEFAULT_LIVE_BASE_URL);
        $envMatches = str_contains($envUrl, 'sandbox') === $isTest;

        $baseUrl = trim((string) Setting::get($prefix . 'base_url', ''));
        if ($baseUrl === '' && $envMatches) {
            $baseUrl = $envUrl;
        }
        $baseUrl = rtrim($baseUrl !== '' ? $baseUrl : $defaultUrl, '/');

        $apiToken = self::decryptSecret((string) Setting::get($prefix . 'api_token', ''));
        if ($apiToken === '' && $envMatches) {
            $apiToken = (string) config('services.tamara.api_token', '');
        }

        $notificationKey = self::decryptSecret((string) Setting::get($prefix . 'notification_key', ''));
        if ($notificationKey === '' && $envMatches) {
            $notificationKey = (string) config('services.tamara.notification_key', '');
        }

        return [
            'mode' => $mode,
            'base_url' => $baseUrl,
            'api_token' => $apiToken,
            'notification_key' => $notificationKey,
        ];
    }

    public static function hasStoredSecret(string $settingKey): bool
    {
        $raw = (string) Setting::get($settingKey, '');
        return $raw !== '' && self::decryptSecret($raw) !== '';
    }

    public static function storeEncryptedSecret(string $settingKey, string $plainValue): void
    {
        $plainValue = trim($plainValue);
        if ($plainValue === '') {
            return;
        }
        Setting::set($settingKey, Crypt::encryptString($plainValue));
    }

    private static function decryptSecret(string $value): string
    {
        if ($value === '') {
            return '';
        }
        try {
            return Crypt::decryptString($value);
        } catch (\Throwable $e) {
            Log::warning('PaymentGatewayConfig: Could not decrypt stored secret.');
            return '';
        }
    }
}
