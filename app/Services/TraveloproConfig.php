<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

class TraveloproConfig
{
    public const MODE_TEST = 'test';
    public const MODE_LIVE = 'live';

    public const DEFAULT_FLIGHT_BASE_URL = 'https://travelnext.works/api/aeroVE5';
    public const DEFAULT_HOTEL_BASE_URL = 'https://travelnext.works/api/hotel-api-v6';
    public const DEFAULT_LIVE_FLIGHT_BASE_URL = 'https://travelnext.works/api/aeroVE5-prod';
    public const DEFAULT_LIVE_HOTEL_BASE_URL = 'https://travelnext.works/api/hotel-api-v6-prod';

    /**
     * Get the currently active Travelopro mode ('test' or 'live').
     */
    public static function activeMode(): string
    {
        $stored = Setting::get('travelopro_active_mode');
        if (in_array($stored, [self::MODE_TEST, self::MODE_LIVE], true)) {
            return $stored;
        }

        // Fallback to config/.env access string
        $envAccess = strtolower(trim((string) config('services.travelopro.access', 'Test')));
        return in_array($envAccess, ['production', 'live', 'prod'], true) ? self::MODE_LIVE : self::MODE_TEST;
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
     * Get active configuration array for TraveloproService and TraveloproHotelService.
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
        $mode = $mode === self::MODE_LIVE ? self::MODE_LIVE : self::MODE_TEST;
        $isLive = $mode === self::MODE_LIVE;
        $prefix = "travelopro_{$mode}_";

        $envAccess = strtolower(trim((string) config('services.travelopro.access', 'Test')));
        $envIsLive = in_array($envAccess, ['production', 'live', 'prod'], true);
        $envMatches = $envIsLive === $isLive;

        $userId = trim((string) Setting::get($prefix . 'user_id', ''));
        if ($userId === '' && $envMatches) {
            $userId = (string) config('services.travelopro.user_id', '');
        }

        $password = self::decryptSecret((string) Setting::get($prefix . 'password', ''));
        if ($password === '' && $envMatches) {
            $password = (string) config('services.travelopro.password', '');
        }

        $access = trim((string) Setting::get($prefix . 'access', ''));
        if ($access === '') {
            $access = $envMatches
                ? (string) config('services.travelopro.access', $isLive ? 'Production' : 'Test')
                : ($isLive ? 'Production' : 'Test');
        }

        $flightUrl = trim((string) Setting::get($prefix . 'flight_url', ''));
        if ($flightUrl === '' && $envMatches) {
            $flightUrl = (string) config('services.travelopro.url', $isLive ? self::DEFAULT_LIVE_FLIGHT_BASE_URL : self::DEFAULT_FLIGHT_BASE_URL);
        }
        $flightUrl = self::normalizeFlightBaseUrl($flightUrl !== '' ? $flightUrl : ($isLive ? self::DEFAULT_LIVE_FLIGHT_BASE_URL : self::DEFAULT_FLIGHT_BASE_URL));

        $hotelUrl = trim((string) Setting::get($prefix . 'hotel_url', ''));
        if ($hotelUrl === '' && $envMatches) {
            $hotelUrl = (string) config('services.travelopro.hotel_url', $isLive ? self::DEFAULT_LIVE_HOTEL_BASE_URL : self::DEFAULT_HOTEL_BASE_URL);
        }
        $hotelUrl = self::normalizeHotelBaseUrl($hotelUrl !== '' ? $hotelUrl : ($isLive ? self::DEFAULT_LIVE_HOTEL_BASE_URL : self::DEFAULT_HOTEL_BASE_URL));

        $timeout = (int) Setting::get('travelopro_timeout', (int) config('services.travelopro.timeout', 90));
        $timeout = max(15, min(300, $timeout ?: 90));

        return [
            'mode' => $mode,
            'is_live' => $isLive,
            'user_id' => $userId,
            'password' => $password,
            'access' => $access,
            'flight_url' => $flightUrl,
            'hotel_url' => $hotelUrl,
            'timeout' => $timeout,
        ];
    }

    public static function resolveIpAddress(): string
    {
        $configured = trim((string) Setting::get('travelopro_server_ip', ''));
        if ($configured !== '' && filter_var($configured, FILTER_VALIDATE_IP)) {
            return $configured;
        }

        $envIp = trim((string) config('services.travelopro.server_ip', env('TRAVELOPRO_SERVER_IP', '')));
        if ($envIp !== '' && filter_var($envIp, FILTER_VALIDATE_IP)) {
            return $envIp;
        }

        $serverAddr = trim((string) ($_SERVER['SERVER_ADDR'] ?? ''));
        if ($serverAddr !== '' && filter_var($serverAddr, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return $serverAddr;
        }

        return request()->ip() ?? '127.0.0.1';
    }

    public static function hasStoredPassword(string $mode): bool
    {
        $mode = $mode === self::MODE_LIVE ? self::MODE_LIVE : self::MODE_TEST;
        $raw = (string) Setting::get("travelopro_{$mode}_password", '');
        return $raw !== '' && self::decryptSecret($raw) !== '';
    }

    public static function storeEncryptedPassword(string $mode, string $plainPassword): void
    {
        $plainPassword = trim($plainPassword);
        if ($plainPassword === '') {
            return;
        }
        $mode = $mode === self::MODE_LIVE ? self::MODE_LIVE : self::MODE_TEST;
        Setting::set("travelopro_{$mode}_password", Crypt::encryptString($plainPassword));
    }

    public static function normalizeFlightBaseUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return self::DEFAULT_FLIGHT_BASE_URL;
        }
        if (!str_starts_with($url, 'http://') && !str_starts_with($url, 'https://')) {
            $url = 'https://' . $url;
        }
        $url = preg_replace('#/availability/?$#i', '', $url);
        return rtrim($url, '/');
    }

    public static function normalizeHotelBaseUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return self::DEFAULT_HOTEL_BASE_URL;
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
            Log::warning('TraveloproConfig: Could not decrypt stored password.');
            return '';
        }
    }
}
