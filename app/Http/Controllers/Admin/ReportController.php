<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FlightApiLog;
use App\Models\FlightSearchLog;
use App\Models\HotelApiLog;
use App\Models\InsuranceApiLog;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Schema;

class ReportController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:reports.api_logs.view', only: ['apiLogs', 'apiLogDetail', 'apiLogDetailLegacy']),
            new Middleware('permission:reports.search_logs.view', only: ['searchLogs']),
        ];
    }

    /**
     * Resolve API log model metadata by service type.
     */
    protected function apiLogSources(): array
    {
        return [
            'flight' => [
                'table' => 'flight_api_logs',
                'model' => FlightApiLog::class,
                'label' => __('Flights'),
                'badge' => 'bg-primary-subtle text-primary border border-primary-subtle',
                'icon'  => 'fa-plane',
            ],
            'hotel' => [
                'table' => 'hotel_api_logs',
                'model' => HotelApiLog::class,
                'label' => __('Hotels'),
                'badge' => 'bg-info-subtle text-info border border-info-subtle',
                'icon'  => 'fa-hotel',
            ],
            'insurance' => [
                'table' => 'insurance_api_logs',
                'model' => InsuranceApiLog::class,
                'label' => __('Insurance'),
                'badge' => 'bg-success-subtle text-success border border-success-subtle',
                'icon'  => 'fa-shield-halved',
            ],
        ];
    }

    /**
     * Format a user display name cleanly.
     */
    protected function formatUserName($user, string $fallback = 'Guest'): string
    {
        if (!$user) {
            return __($fallback);
        }

        $fullName = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
        if ($fullName !== '') {
            return $fullName;
        }

        return $user->name ?: __($fallback);
    }

    /**
     * View API Logs (Flights, Hotels & Insurance).
     */
    public function apiLogs(Request $request)
    {
        $sources = $this->apiLogSources();

        if ($request->ajax() || $request->wantsJson()) {
            $typeFilter = $request->get('type', 'all');
            $statusFilter = $request->get('status', 'all');

            $activeTypes = array_key_exists($typeFilter, $sources)
                ? [$typeFilter]
                : array_keys($sources);

            $combined = collect();

            foreach ($activeTypes as $itemType) {
                $cfg = $sources[$itemType];
                if (!Schema::hasTable($cfg['table'])) {
                    continue;
                }

                $query = $cfg['model']::with('user')->latest()->limit(200);

                if ($statusFilter === 'success') {
                    $query->whereBetween('status_code', [200, 299]);
                } elseif ($statusFilter === 'error') {
                    $query->where(function ($q) {
                        $q->whereNull('status_code')
                          ->orWhere('status_code', '<', 200)
                          ->orWhere('status_code', '>=', 300);
                    });
                }

                foreach ($query->get() as $log) {
                    $combined->push([
                        'type' => $itemType,
                        'cfg'  => $cfg,
                        'log'  => $log,
                        'ts'   => $log->created_at ? $log->created_at->timestamp : 0,
                    ]);
                }
            }

            $rows = $combined
                ->sortByDesc('ts')
                ->take(300)
                ->map(function (array $entry) {
                    $itemType = $entry['type'];
                    $cfg = $entry['cfg'];
                    $log = $entry['log'];

                    $code = $log->status_code;
                    $isOk = $code !== null && (int) $code >= 200 && (int) $code < 300;
                    $statusHtml = $isOk
                        ? '<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">' . e((string) $code) . '</span>'
                        : '<span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1">' . e((string) ($code ?? 'ERR')) . '</span>';

                    $serviceHtml = '<span class="badge ' . $cfg['badge'] . ' rounded-pill px-2 py-1">'
                        . '<i class="fa-solid ' . $cfg['icon'] . ' me-1"></i>' . e($cfg['label']) . '</span>';

                    $endpointMeta = array_filter([$log->method, $log->action]);
                    $endpointHtml = '<span class="fw-semibold text-main d-block text-break" dir="ltr">' . e($log->endpoint ?? '-') . '</span>';
                    if (!empty($endpointMeta)) {
                        $endpointHtml .= '<small class="text-muted font-monospace" dir="ltr">' . e(implode(' · ', $endpointMeta)) . '</small>';
                    }

                    $execTime = $log->execution_time !== null
                        ? round((float) $log->execution_time, 3) . 's'
                        : '-';

                    return [
                        'id'             => $log->id,
                        'service_type'   => $itemType,
                        'service'        => $serviceHtml,
                        'endpoint'       => $endpointHtml,
                        'user'           => e($this->formatUserName($log->user, 'Guest')),
                        'status_code'    => $code,
                        'status'         => $statusHtml,
                        'execution_time' => $execTime,
                        'time'           => $log->created_at ? $log->created_at->format('Y-m-d H:i:s') : '-',
                        'action'         => '<button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="viewLogPayload(\'' . $itemType . '\', ' . (int) $log->id . ')"><i class="fa-solid fa-eye me-1"></i> ' . e(__('View')) . '</button>',
                    ];
                })
                ->values();

            return response()->json(['data' => $rows]);
        }

        $stats = [
            'total'     => 0,
            'success'   => 0,
            'errors'    => 0,
            'today'     => 0,
            'flights'   => 0,
            'hotels'    => 0,
            'insurance' => 0,
        ];

        $statKeyMap = [
            'flight'    => 'flights',
            'hotel'     => 'hotels',
            'insurance' => 'insurance',
        ];

        foreach ($sources as $key => $cfg) {
            if (!Schema::hasTable($cfg['table'])) {
                continue;
            }
            $model = $cfg['model'];
            $count = $model::count();
            $ok = $model::whereBetween('status_code', [200, 299])->count();
            $err = $count - $ok;
            $today = $model::whereDate('created_at', today())->count();

            $stats['total'] += $count;
            $stats['success'] += $ok;
            $stats['errors'] += $err;
            $stats['today'] += $today;
            $stats[$statKeyMap[$key]] = $count;
        }

        return view('admin.reports.api_logs', compact('stats'));
    }

    /**
     * Fetch detailed payload for a specific API log entry.
     */
    public function apiLogDetail(Request $request, string $type, int $id)
    {
        $sources = $this->apiLogSources();
        abort_unless(isset($sources[$type]), 404);

        $cfg = $sources[$type];
        abort_unless(Schema::hasTable($cfg['table']), 404);

        $log = $cfg['model']::with('user')->findOrFail($id);

        return response()->json([
            'success'          => true,
            'id'               => $log->id,
            'type'             => $type,
            'service_label'    => $cfg['label'],
            'action'           => $log->action,
            'endpoint'         => $log->endpoint,
            'method'           => $log->method,
            'status_code'      => $log->status_code,
            'execution_time'   => $log->execution_time !== null ? round((float) $log->execution_time, 4) . 's' : null,
            'ip_address'       => $log->ip_address,
            'user'             => $this->formatUserName($log->user, 'Guest'),
            'created_at'       => $log->created_at ? $log->created_at->format('Y-m-d H:i:s') : null,
            'request_payload'  => $log->request_payload,
            'response_payload' => $log->response_payload,
        ]);
    }

    /**
     * Legacy numeric detail endpoint fallback (defaults to flight API logs).
     */
    public function apiLogDetailLegacy(Request $request, int $id)
    {
        return $this->apiLogDetail($request, 'flight', $id);
    }

    /**
     * View Search Logs
     */
    public function searchLogs(Request $request)
    {
        if ($request->ajax() || $request->wantsJson()) {
            $logs = Schema::hasTable('flight_search_logs')
                ? FlightSearchLog::with('user')->latest()->limit(500)->get()
                : collect();

            return response()->json([
                'data' => $logs->map(function ($log) {
                    $dateStr = $log->departure_date
                        ? ($log->return_date ? "{$log->departure_date} → {$log->return_date}" : $log->departure_date)
                        : '-';

                    return [
                        'user'        => e($this->formatUserName($log->user, 'Guest/App')),
                        'origin'      => e($log->origin_code ?? '-'),
                        'destination' => e($log->destination_code ?? '-'),
                        'date'        => e($dateStr),
                        'pax'         => (int) $log->adults + (int) $log->children + (int) $log->infants,
                        'created_at'  => $log->created_at ? $log->created_at->format('Y-m-d H:i') : '-',
                    ];
                }),
            ]);
        }

        return view('admin.reports.search_logs');
    }
}
