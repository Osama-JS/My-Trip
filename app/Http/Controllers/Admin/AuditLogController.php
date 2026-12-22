<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:reports.audit_logs.view'),
        ];
    }

    private function buildFilteredQuery(Request $request)
    {
        $query = AuditLog::with(['actor'])->orderByDesc('id');

        if ($request->filled('actor_id') && is_numeric($request->actor_id)) {
            $query->where('actor_id', (int) $request->actor_id);
        }

        if ($request->filled('action')) {
            $action = trim((string) $request->action);
            if ($action === 'critical') {
                $query->where(function ($q) {
                    $q->where('action', 'deleted')
                      ->orWhere('action', 'like', '%settings%')
                      ->orWhere('action', 'like', '%security%')
                      ->orWhere('action', 'like', '%mode%');
                });
            } else {
                $query->where('action', $action);
            }
        }

        if ($request->filled('table_name')) {
            $table = trim((string) $request->table_name);
            $query->where(function ($q) use ($table) {
                $q->where('table_name', $table)
                  ->orWhere('auditable_type', 'like', '%' . $table . '%');
            });
        }

        if ($request->filled('date_from') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->date_from)) {
            $query->whereDate('created_at', '>=', (string) $request->date_from);
        }

        if ($request->filled('date_to') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->date_to)) {
            $query->whereDate('created_at', '<=', (string) $request->date_to);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('action', 'like', '%' . $search . '%')
                  ->orWhere('table_name', 'like', '%' . $search . '%')
                  ->orWhere('auditable_type', 'like', '%' . $search . '%')
                  ->orWhere('ip_address', 'like', '%' . $search . '%')
                  ->orWhere('url', 'like', '%' . $search . '%')
                  ->orWhere('description', 'like', '%' . $search . '%')
                  ->orWhere('old_values', 'like', '%' . $search . '%')
                  ->orWhere('new_values', 'like', '%' . $search . '%')
                  ->orWhereHas('actor', function ($uq) use ($search) {
                      $uq->where('first_name', 'like', '%' . $search . '%')
                         ->orWhere('last_name', 'like', '%' . $search . '%')
                         ->orWhere('email', 'like', '%' . $search . '%');
                  });
                if (is_numeric($search)) {
                    $q->orWhere('auditable_id', (int) $search)
                      ->orWhere('id', (int) $search);
                }
            });
        }

        return $query;
    }

    public function index(Request $request)
    {
        $perPage = in_array((int) $request->input('per_page'), [15, 25, 50, 100], true)
            ? (int) $request->input('per_page')
            : 25;

        $logs = $this->buildFilteredQuery($request)->paginate($perPage)->withQueryString();

        $statsRow = AuditLog::selectRaw("
            COUNT(*) as total,
            SUM(CASE WHEN action = 'created' THEN 1 ELSE 0 END) as created_count,
            SUM(CASE WHEN action = 'updated' THEN 1 ELSE 0 END) as updated_count,
            SUM(CASE WHEN action = 'deleted' OR action LIKE '%settings%' OR action LIKE '%security%' OR action LIKE '%mode%' THEN 1 ELSE 0 END) as critical_count
        ")->first();

        $stats = [
            'total' => (int) ($statsRow->total ?? 0),
            'created' => (int) ($statsRow->created_count ?? 0),
            'updated' => (int) ($statsRow->updated_count ?? 0),
            'critical' => (int) ($statsRow->critical_count ?? 0),
        ];

        $actors = User::whereIn('id', AuditLog::whereNotNull('actor_id')->distinct()->pluck('actor_id'))
            ->orWhere('user_type', User::TYPE_ADMIN)
            ->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name', 'email']);

        $actions = AuditLog::whereNotNull('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        $tables = AuditLog::whereNotNull('table_name')
            ->distinct()
            ->orderBy('table_name')
            ->pluck('table_name');

        return view('admin_v2.reports.audit_logs', compact('logs', 'stats', 'actors', 'actions', 'tables'));
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = $this->buildFilteredQuery($request)->limit(2000)->get();
        $filename = 'audit-logs-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for Arabic Excel compatibility
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['#', 'Date', 'Actor', 'Email', 'Action', 'Table', 'Record ID', 'Method', 'URL', 'IP', 'Old Values', 'New Values']);

            foreach ($rows as $log) {
                $actorName = $log->actor
                    ? (trim(($log->actor->first_name ?? '') . ' ' . ($log->actor->last_name ?? '')) ?: $log->actor->email)
                    : 'System';
                fputcsv($out, [
                    $log->id,
                    optional($log->created_at)->format('Y-m-d H:i:s'),
                    $actorName,
                    $log->actor->email ?? '',
                    $log->action,
                    $log->table_name ?: ($log->auditable_type ? class_basename($log->auditable_type) : ''),
                    $log->auditable_id ?? '',
                    $log->http_method ?? '',
                    $log->url ?? '',
                    $log->ip_address ?? '',
                    $log->old_values ? json_encode($log->old_values, JSON_UNESCAPED_UNICODE) : '',
                    $log->new_values ? json_encode($log->new_values, JSON_UNESCAPED_UNICODE) : '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
