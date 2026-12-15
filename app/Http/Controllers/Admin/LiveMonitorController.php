<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LivePresence;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Schema;

class LiveMonitorController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:manage settings|view dashboard'),
        ];
    }

    /**
     * Render the Live System & Users Monitor dashboard.
     */
    public function index()
    {
        return view('admin_v2.system.live_monitor');
    }

    /**
     * Return live snapshot of guests, web platform users, and mobile app users.
     */
    public function data(Request $request)
    {
        $allowedWindows = [1, 5, 15, 60];
        $window = (int) $request->input('window', 5);
        if (!in_array($window, $allowedWindows, true)) {
            $window = 5;
        }

        $channelFilter = $request->input('channel', 'all');
        $typeFilter = $request->input('visitor_type', 'all');
        $search = trim((string) $request->input('search', ''));

        $allActive = Schema::hasTable('live_presences')
            ? LivePresence::with('user')->activeWithin($window)->orderByDesc('last_seen_at')->get()
            : collect();

        $guestsCount = $allActive->where('visitor_type', 'guest')->count();

        $webUsers = $allActive->filter(fn (LivePresence $p) => $p->channel === 'web' && $p->visitor_type !== 'guest');
        $webCustomers = $webUsers->where('visitor_type', 'customer')->count();
        $webAgents = $webUsers->where('visitor_type', 'agent')->count();
        $webAdmins = $webUsers->where('visitor_type', 'admin')->count();

        $appUsers = $allActive->where('channel', 'app');
        $appAndroid = $appUsers->where('platform', 'Android')->count();
        $appIos = $appUsers->where('platform', 'iOS')->count();
        $appAuth = $appUsers->where('visitor_type', '!=', 'guest')->count();
        $appGuests = $appUsers->where('visitor_type', 'guest')->count();

        $kpis = [
            'total_online'    => $allActive->count(),
            'guests_count'    => $guestsCount,
            'web_users_count' => $webUsers->count(),
            'web_customers'   => $webCustomers,
            'web_agents'      => $webAgents,
            'web_admins'      => $webAdmins,
            'app_users_count' => $appUsers->count(),
            'app_android'     => $appAndroid,
            'app_ios'         => $appIos,
            'app_auth'        => $appAuth,
            'app_guests'      => $appGuests,
        ];

        $charts = [
            'segments' => [
                'guests' => $allActive->filter(fn (LivePresence $p) => $p->channel === 'web' && $p->visitor_type === 'guest')->count(),
                'web'    => $webUsers->count(),
                'app'    => $appUsers->count(),
            ],
            'devices' => [
                'desktop' => $allActive->where('device_type', 'desktop')->count(),
                'mobile'  => $allActive->where('device_type', 'mobile')->count(),
                'tablet'  => $allActive->where('device_type', 'tablet')->count(),
            ],
        ];

        $topPages = $allActive
            ->groupBy(fn (LivePresence $p) => ($p->page_label ?: '/') . '|' . ($p->current_path ?: '/'))
            ->map(function ($group) {
                /** @var LivePresence $first */
                $first = $group->first();
                return [
                    'page_label'   => $first->page_label ?: '/',
                    'current_path' => $first->current_path ?: '/',
                    'count'        => $group->count(),
                ];
            })
            ->sortByDesc('count')
            ->take(6)
            ->values();

        // Filter records for the live directory table
        $filtered = $allActive->filter(function (LivePresence $p) use ($channelFilter, $typeFilter, $search) {
            if ($channelFilter === 'guest') {
                if ($p->visitor_type !== 'guest') return false;
            } elseif ($channelFilter === 'web') {
                if ($p->channel !== 'web') return false;
            } elseif ($channelFilter === 'app') {
                if ($p->channel !== 'app') return false;
            }

            if ($typeFilter !== 'all' && $p->visitor_type !== $typeFilter) {
                return false;
            }

            if ($search !== '') {
                $needle = mb_strtolower($search);
                $userName = $p->user ? trim(($p->user->first_name ?? '') . ' ' . ($p->user->last_name ?? '') . ' ' . ($p->user->name ?? '')) : '';
                $email = $p->user?->email ?? '';
                $haystack = mb_strtolower(implode(' ', [
                    $userName,
                    $email,
                    $p->ip_address ?? '',
                    $p->current_path ?? '',
                    $p->page_label ?? '',
                    $p->platform ?? '',
                    $p->browser ?? '',
                ]));
                if (!str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        });

        $visitors = $filtered->take(200)->map(function (LivePresence $p) {
            $user = $p->user;
            if ($user) {
                $displayName = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''))
                    ?: ($user->name ?? __('User'));
                $email = $user->email ?: '-';
                $initials = mb_strtoupper(mb_substr($displayName, 0, 1));
            } else {
                $displayName = __('Guest Visitor');
                $email = '-';
                $initials = 'G';
            }

            $durationSec = ($p->first_seen_at && $p->last_seen_at)
                ? max(0, $p->first_seen_at->diffInSeconds($p->last_seen_at))
                : 0;

            return [
                'id'               => $p->id,
                'channel'          => $p->channel,
                'visitor_type'     => $p->visitor_type,
                'display_name'     => $displayName,
                'email'            => $email,
                'initials'         => $initials,
                'device_type'      => $p->device_type,
                'platform'         => $p->platform ?: 'Unknown',
                'browser'          => $p->browser ?: '-',
                'ip_address'       => $p->ip_address ?: '-',
                'current_path'     => $p->current_path ?: '/',
                'page_label'       => $p->page_label ?: '/',
                'last_seen_ago'    => $p->last_seen_at ? $p->last_seen_at->diffForHumans() : '-',
                'last_seen_at'     => $p->last_seen_at ? $p->last_seen_at->format('H:i:s') : '-',
                'seconds_ago'      => $p->last_seen_at ? max(0, (int) $p->last_seen_at->diffInSeconds(now())) : 0,
                'session_duration' => $this->formatDuration($durationSec),
            ];
        })->values();

        return response()->json([
            'success'    => true,
            'window'     => $window,
            'updated_at' => now()->format('H:i:s'),
            'kpis'       => $kpis,
            'charts'     => $charts,
            'top_pages'  => $topPages,
            'visitors'   => $visitors,
        ]);
    }

    protected function formatDuration(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds . 's';
        }
        $minutes = intdiv($seconds, 60);
        if ($minutes < 60) {
            return $minutes . 'm';
        }
        $hours = intdiv($minutes, 60);
        $remMinutes = $minutes % 60;
        return $hours . 'h ' . $remMinutes . 'm';
    }
}
