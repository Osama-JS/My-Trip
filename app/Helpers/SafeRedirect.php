<?php

namespace App\Helpers;

class SafeRedirect
{
    /**
     * Allow only safe local relative URLs (starting with a single '/')
     * or same-host absolute URLs matching config('app.url').
     * Prevents Open Redirect phishing attacks via return_url parameters.
     */
    public static function sanitize(?string $url, ?string $fallback = null): ?string
    {
        if (!is_string($url)) {
            return $fallback;
        }

        $url = trim($url);
        if ($url === '' || str_contains($url, "\r") || str_contains($url, "\n") || str_contains($url, '\\')) {
            return $fallback;
        }

        // Allow strictly single-slash relative path (block protocol-relative '//evil.com')
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return $url;
        }

        // Allow absolute URL only if scheme is http/https and host matches APP_URL or current request host
        $parsed = parse_url($url);
        if (!$parsed || empty($parsed['host'])) {
            return $fallback;
        }

        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return $fallback;
        }

        $allowedHosts = array_filter([
            strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST)),
            strtolower((string) request()?->getHost()),
        ]);

        if (in_array(strtolower($parsed['host']), $allowedHosts, true)) {
            return $url;
        }

        return $fallback;
    }
}
