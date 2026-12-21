<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

class HyperPayConfig
{
    public const MODE_TEST = 'test';
    public const MODE_LIVE = 'live';

    public const DEFAULT_TEST_BASE_URL = 'https://eu-test.oppwa.com/v1/';
    public const DEFAULT_TEST_WIDGET_URL = 'eu-test.oppwa.com';
    public const DEFAULT_LIVE_BASE_URL = 'https://eu-prod.oppwa.com/v1/';
    public const DEFAULT_LIVE_WIDGET_URL = 'eu-prod.oppwa.com';

    /**
     * Get the currently active HyperPay mode ('test' or 'live').
     */
    public static function activeMode(): string
    {
        $stored = Setting::get('hyperpay_active_mode');
        if (in_array($stored, [self::MODE_TEST, self::MODE_LIVE], true)) {
            return $stored;
        }

        // Fallback to config/.env
        return config('hyperpay.test_mode', false) ? self::MODE_TEST : self::MODE_LIVE;
    }

    public static function isTestMode(): bool
    {
        return self::activeMode() === self::MODE_TEST;
    }

    public static function isLiveMode(): bool
    {
        return self::activeMode() === self::MODE_LIVE;
    }

    /**
     * Get full active configuration array for HyperPayService and checkout widgets.
     */
    public static function active(): array
    {
        return self::forMode(self::activeMode());
    }

    /**
     * Get configuration array for a specific mode ('test' or 'live').
     */
    public static function forMode(string $mode): array
    {
        $mode = $mode === self::MODE_TEST ? self::MODE_TEST : self::MODE_LIVE;
        $isTest = $mode === self::MODE_TEST;
        $prefix = "hyperpay_{$mode}_";

        $defaultBase = $isTest ? self::DEFAULT_TEST_BASE_URL : self::DEFAULT_LIVE_BASE_URL;
        $defaultWidget = $isTest ? self::DEFAULT_TEST_WIDGET_URL : self::DEFAULT_LIVE_WIDGET_URL;

        // Only fall back to .env/config for the mode that matches config('hyperpay.test_mode')
        $envMatchesMode = ((bool) config('hyperpay.test_mode', false)) === $isTest;

        $baseUrl = trim((string) Setting::get($prefix . 'base_url', ''));
        if ($baseUrl === '' && $envMatchesMode) {
            $baseUrl = (string) config('hyperpay.base_url', $defaultBase);
        }
        $baseUrl = self::normalizeBaseUrl($baseUrl !== '' ? $baseUrl : $defaultBase);

        $widgetUrl = trim((string) Setting::get($prefix . 'widget_url', ''));
        if ($widgetUrl === '' && $envMatchesMode) {
            $widgetUrl = (string) config('hyperpay.widget_url', $defaultWidget);
        }
        $widgetUrl = self::normalizeWidgetUrl($widgetUrl !== '' ? $widgetUrl : $defaultWidget);

        $accessToken = self::decryptSecret((string) Setting::get($prefix . 'access_token', ''));
        if ($accessToken === '' && $envMatchesMode) {
            $accessToken = (string) config('hyperpay.access_token', '');
        }

        $mada = trim((string) Setting::get($prefix . 'entity_id_mada', ''));
        if ($mada === '' && $envMatchesMode) {
            $mada = (string) config('hyperpay.entity_ids.mada', '');
        }

        $visaMaster = trim((string) Setting::get($prefix . 'entity_id_visa_master', ''));
        if ($visaMaster === '' && $envMatchesMode) {
            $visaMaster = (string) config('hyperpay.entity_ids.visa_master', '');
        }

        $applePay = trim((string) Setting::get($prefix . 'entity_id_apple', ''));
        if ($applePay === '' && $envMatchesMode) {
            $applePay = (string) config('hyperpay.entity_ids.apple', '');
        }

        $currency = strtoupper(trim((string) Setting::get($prefix . 'currency', '')));
        if ($currency === '') {
            $currency = strtoupper((string) config('hyperpay.currency', 'SAR'));
        }

        $testModeType = strtoupper(trim((string) Setting::get('hyperpay_test_mode_type', '')));
        if (!in_array($testModeType, ['INTERNAL', 'EXTERNAL'], true)) {
            $testModeType = strtoupper((string) config('hyperpay.test_mode_type', 'EXTERNAL'));
            if (!in_array($testModeType, ['INTERNAL', 'EXTERNAL'], true)) {
                $testModeType = 'EXTERNAL';
            }
        }

        return [
            'mode' => $mode,
            'test_mode' => $isTest,
            'test_mode_type' => $testModeType,
            'base_url' => $baseUrl,
            'widget_url' => $widgetUrl,
            'access_token' => $accessToken,
            'entity_ids' => [
                'mada' => $mada,
                'visa_master' => $visaMaster,
                'apple_pay' => $applePay,
            ],
            'currency' => $currency,
            'merchant_url' => trim((string) Setting::get('hyperpay_merchant_url', '')) ?: (string) config('hyperpay.merchant_url', config('app.url')),
            'merchant_phone' => trim((string) Setting::get('hyperpay_merchant_phone', '')) ?: (string) config('hyperpay.merchant_phone', ''),
        ];
    }

    /**
     * Convenience helper for checkout Blade views.
     */
    public static function widgetUrl(): string
    {
        return self::active()['widget_url'];
    }

    /**
     * Check whether an encrypted access token exists in DB for a given mode.
     */
    public static function hasStoredToken(string $mode): bool
    {
        $raw = (string) Setting::get("hyperpay_{$mode}_access_token", '');
        return $raw !== '' && self::decryptSecret($raw) !== '';
    }

    /**
     * Encrypt and store a sensitive token in the settings table.
     */
    public static function storeEncryptedToken(string $mode, string $plainToken): void
    {
        $plainToken = trim($plainToken);
        if ($plainToken === '') {
            return;
        }
        $mode = $mode === self::MODE_TEST ? self::MODE_TEST : self::MODE_LIVE;
        Setting::set("hyperpay_{$mode}_access_token", Crypt::encryptString($plainToken));
    }

    public static function normalizeBaseUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return self::DEFAULT_LIVE_BASE_URL;
        }
        if (!str_starts_with($url, 'http://') && !str_starts_with($url, 'https://')) {
            $url = 'https://' . $url;
        }
        $url = rtrim($url, '/');
        if (!str_ends_with($url, '/v1')) {
            $url .= '/v1';
        }
        return $url . '/';
    }

    public static function normalizeWidgetUrl(string $url): string
    {
        $url = trim($url);
        $url = preg_replace('#^https?://#i', '', $url);
        $url = preg_replace('#/v1/.*$#i', '', $url);
        $url = preg_replace('#/v1$#i', '', $url);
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
            Log::warning('HyperPayConfig: Could not decrypt stored access token.');
            return '';
        }
    }
}
