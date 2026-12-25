<?php

namespace App\Http\Middleware;

use App\Models\LivePresence;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class TrackLivePresence
{
    /**
     * Track active guests, web platform users, and mobile app users cleanly without slowing requests.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            $this->recordPresence($request);
        } catch (\Throwable $e) {
            // Presence tracking must never interrupt user or API responses
        }

        return $response;
    }

    protected function recordPresence(Request $request): void
    {
        if ($request->isMethod('OPTIONS')) {
            return;
        }

        $path = trim($request->path(), '/');
        if ($this->shouldSkipPath($path)) {
            return;
        }

        $user = $request->user() ?: auth()->user();
        $ua = (string) ($request->userAgent() ?? '');
        $channel = $this->detectChannel($request, $ua);
        $sessionKey = $this->buildSessionKey($request, $channel, $user);

        // 1. Check 15-second throttle in Cache FIRST (zero DB queries on hot requests)
        $normalizedPath = $path === '' ? '/' : '/' . $path;
        $fingerprint = $normalizedPath . '|' . ($user?->id ?? 0);
        $throttleKey = 'live_presence_seen:' . sha1($sessionKey);

        if (Cache::get($throttleKey) === $fingerprint) {
            return;
        }

        // 2. Cache Schema::hasTable() check so MySQL information_schema is NEVER queried per-request
        $hasTable = Cache::remember('schema_has_live_presences', 3600, function () {
            return Schema::hasTable('live_presences');
        });
        if (!$hasTable) {
            return;
        }

        Cache::put($throttleKey, $fingerprint, now()->addSeconds(15));

        $visitorType = $this->resolveVisitorType($user);
        $platform = $this->detectPlatform($request, $ua);
        $deviceType = $this->detectDeviceType($channel, $ua, $platform);
        $browser = $this->detectBrowser($channel, $ua);
        $pageLabel = $this->resolvePageLabel($normalizedPath);

        $now = now();

        // 3. Atomic upsert on session_key (eliminates first()->create() race conditions under load)
        LivePresence::upsert(
            [[
                'session_key'   => $sessionKey,
                'user_id'       => $user?->id,
                'channel'       => $channel,
                'visitor_type'  => $visitorType,
                'device_type'   => $deviceType,
                'platform'      => $platform,
                'browser'       => $browser,
                'ip_address'    => $request->ip(),
                'current_path'  => mb_substr($normalizedPath, 0, 255),
                'page_label'    => mb_substr($pageLabel, 0, 120),
                'http_method'   => strtoupper($request->method()),
                'user_agent'    => mb_substr($ua, 0, 255),
                'first_seen_at' => $now,
                'last_seen_at'  => $now,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]],
            ['session_key'],
            [
                'user_id',
                'channel',
                'visitor_type',
                'device_type',
                'platform',
                'browser',
                'ip_address',
                'current_path',
                'page_label',
                'http_method',
                'user_agent',
                'last_seen_at',
                'updated_at',
            ]
        );

        // 4. Rate-limited cleanup (at most once every 5 minutes globally across all workers)
        if (Cache::add('live_presence_cleanup_lock', 1, 300)) {
            LivePresence::where('last_seen_at', '<', now()->subHours(24))->limit(500)->delete();
        }
    }

    protected function shouldSkipPath(string $path): bool
    {
        if ($path === 'up' || $path === 'favicon.ico') {
            return true;
        }

        $prefixes = [
            'assets/',
            'vendor/',
            'storage/',
            'build/',
            '_debugbar',
            'livewire/',
            'sanctum/csrf-cookie',
            'admin/system/live-monitor/data',
            'admin/notifications/header-feed',
            'admin/system/data',
            'status/data',
        ];

        foreach ($prefixes as $prefix) {
            if ($path === trim($prefix, '/') || str_starts_with($path, $prefix)) {
                return true;
            }
        }

        return false;
    }

    protected function detectChannel(Request $request, string $ua): string
    {
        if (
            $request->is('api/*')
            || $request->bearerToken()
            || $request->hasHeader('X-Client-Platform')
            || preg_match('/Dart\/|Flutter|okhttp|CFNetwork|Dalvik|MyTripApp/i', $ua)
        ) {
            return 'app';
        }

        return 'web';
    }

    protected function buildSessionKey(Request $request, string $channel, $user): string
    {
        if ($channel === 'app') {
            if ($user && method_exists($user, 'currentAccessToken') && $user->currentAccessToken()) {
                return 'app:tok:' . $user->currentAccessToken()->id;
            }
            if ($user) {
                return 'app:usr:' . $user->id;
            }

            return 'app:gst:' . sha1(($request->ip() ?? '') . '|' . ($request->userAgent() ?? ''));
        }

        if ($request->hasSession()) {
            return 'web:' . mb_substr((string) $request->session()->getId(), 0, 110);
        }

        return 'web:gst:' . sha1(($request->ip() ?? '') . '|' . ($request->userAgent() ?? ''));
    }

    protected function resolveVisitorType($user): string
    {
        if (!$user) {
            return 'guest';
        }

        $type = strtolower((string) ($user->user_type ?? ''));
        if (in_array($type, ['admin', 'agent', 'customer'], true)) {
            return $type;
        }

        if (method_exists($user, 'hasRole') && $user->hasRole(['admin', 'super-admin'])) {
            return 'admin';
        }

        return 'customer';
    }

    protected function detectPlatform(Request $request, string $ua): string
    {
        $headerPlatform = trim((string) $request->header('X-Client-Platform', ''));
        if ($headerPlatform !== '') {
            if (stripos($headerPlatform, 'ios') !== false) return 'iOS';
            if (stripos($headerPlatform, 'android') !== false) return 'Android';
            return mb_substr($headerPlatform, 0, 40);
        }

        if (preg_match('/iPhone|iPad|iPod|CFNetwork/i', $ua)) return 'iOS';
        if (preg_match('/Android|Dalvik|okhttp/i', $ua)) return 'Android';
        if (preg_match('/Windows/i', $ua)) return 'Windows';
        if (preg_match('/Macintosh|Mac OS X/i', $ua)) return 'macOS';
        if (preg_match('/Linux/i', $ua)) return 'Linux';

        return 'Unknown';
    }

    protected function detectDeviceType(string $channel, string $ua, string $platform): string
    {
        if (preg_match('/iPad|Tablet/i', $ua)) {
            return 'tablet';
        }

        if ($channel === 'app' || in_array($platform, ['Android', 'iOS'], true) || preg_match('/Mobile|Android|iPhone|Dart|Flutter|okhttp|CFNetwork/i', $ua)) {
            return 'mobile';
        }

        return 'desktop';
    }

    protected function detectBrowser(string $channel, string $ua): string
    {
        if ($channel === 'app') {
            if (stripos($ua, 'Flutter') !== false || stripos($ua, 'Dart') !== false) {
                return 'Flutter App';
            }
            return 'Mobile App';
        }

        if (stripos($ua, 'Edg/') !== false) return 'Edge';
        if (stripos($ua, 'OPR/') !== false || stripos($ua, 'Opera') !== false) return 'Opera';
        if (stripos($ua, 'Chrome/') !== false) return 'Chrome';
        if (stripos($ua, 'Firefox/') !== false) return 'Firefox';
        if (stripos($ua, 'Safari/') !== false) return 'Safari';

        return 'Other';
    }

    protected function resolvePageLabel(string $path): string
    {
        $p = ltrim(strtolower($path), '/');

        if ($p === '') return 'Home Page';
        if (str_starts_with($p, 'admin/system/live-monitor')) return 'Live Monitor';
        if (str_starts_with($p, 'admin/system')) return 'System Health';
        if (str_starts_with($p, 'admin')) return 'Admin Panel';
        if (str_starts_with($p, 'agent')) return 'Agent Portal';
        if (str_starts_with($p, 'customer')) return 'Customer Portal';
        if (str_contains($p, 'flight')) return 'Flights';
        if (str_contains($p, 'hotel')) return 'Hotels';
        if (str_contains($p, 'payment')) return 'Payments';
        if (str_starts_with($p, 'trips') || str_starts_with($p, 'trip/')) return 'Trips & Packages';
        if (str_starts_with($p, 'api/')) return 'Mobile API';
        if (str_starts_with($p, 'login') || str_starts_with($p, 'register')) return 'Auth';

        return '/' . strtok($p, '/');
    }
}
