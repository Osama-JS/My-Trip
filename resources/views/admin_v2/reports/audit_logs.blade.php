@extends('admin_v2.layouts.app')

@section('title', app()->getLocale() == 'ar' ? 'سجل رقابة عمليات الإدارة' : 'Admin Audit Logs')

@section('content')
@php
    $isAr = app()->getLocale() == 'ar';
    $hasFilters = request()->filled('search')
        || request()->filled('actor_id')
        || request()->filled('action')
        || request()->filled('table_name')
        || request()->filled('date_from')
        || request()->filled('date_to');
    $currentAction = request('action', '');
    $exportUrl = route('admin.reports.audit_logs.export', request()->query());
@endphp

<style>
    .al-stat-card {
        cursor: pointer;
        text-decoration: none !important;
        color: inherit !important;
        border: 1px solid var(--border-color);
        transition: transform 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
    }
    .al-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
    }
    .al-stat-card.is-active {
        border-color: var(--primary);
        box-shadow: 0 0 0 2px rgba(var(--primary-rgb, 37, 99, 235), 0.12);
    }
    .al-preset-btn {
        display: inline-flex;
        align-items: center;
        padding: 0.28rem 0.8rem;
        border-radius: 999px;
        border: 1px solid var(--border-color);
        background: var(--bg-card);
        color: var(--text-muted);
        font-size: 0.76rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.16s ease;
    }
    .al-preset-btn:hover { border-color: var(--primary); color: var(--primary); }
    .al-preset-btn.active { background: var(--primary); border-color: var(--primary); color: #fff; }
    .al-diff-btn {
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        gap: 0.35rem;
        width: auto !important;
        height: 32px !important;
        padding: 0 0.85rem !important;
        border-radius: 8px !important;
        font-size: 0.77rem !important;
        font-weight: 700 !important;
        line-height: 1 !important;
        white-space: nowrap;
        background: rgba(37, 99, 235, 0.08) !important;
        color: var(--primary, #2563eb) !important;
        border: 1px solid rgba(37, 99, 235, 0.22) !important;
        cursor: pointer;
        transition: all 0.16s ease !important;
    }
    .al-diff-btn:hover {
        background: var(--primary, #2563eb) !important;
        color: #fff !important;
        border-color: var(--primary, #2563eb) !important;
        transform: translateY(-1px);
    }
    .al-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: rgba(37, 99, 235, 0.1);
        color: var(--primary, #2563eb);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 0.78rem;
        flex-shrink: 0;
    }
    .al-diff-old {
        background: rgba(239, 68, 68, 0.08);
        color: #b91c1c;
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 0.78rem;
        word-break: break-word;
    }
    .al-diff-new {
        background: rgba(34, 197, 94, 0.08);
        color: #15803d;
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 0.78rem;
        word-break: break-word;
    }
    .al-json-pre {
        background: #0f172a;
        color: #e2e8f0;
        border-radius: 10px;
        padding: 1rem;
        font-size: 0.78rem;
        max-height: 360px;
        overflow: auto;
        direction: ltr;
        text-align: left;
        margin: 0;
    }
    .al-meta-box {
        background: var(--bg-body);
        border: 1px solid var(--border-color);
        border-radius: 10px;
        padding: 0.7rem 0.9rem;
    }
</style>

<div class="container-fluid p-0">
    <!-- Header -->
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); margin-bottom: 0.25rem;">
                <i class="fa-solid fa-clipboard-list text-primary me-2"></i> {{ $isAr ? 'سجل رقابة عمليات الإدارة (Audit Logs)' : 'Admin Audit Logs' }}
            </h1>
            <p style="color: var(--text-muted); font-size: 0.875rem; margin: 0;">
                {{ $isAr ? 'توثيق غير قابل للتعديل لكل عملية إضافة وتعديل وحذف يقوم بها المشرفون مع عرض البيانات قبل وبعد التعديل.' : 'Immutable record of every admin create, update, delete, and security operation with before/after diffs.' }}
            </p>
        </div>

        <div style="display: flex; gap: 0.55rem; flex-wrap: wrap;">
            <a href="{{ $exportUrl }}" class="btn btn-outline-success" style="border-radius: var(--radius-md); font-weight: 700;">
                <i class="fa-solid fa-file-csv me-1"></i> {{ $isAr ? 'تصدير CSV' : 'Export CSV' }}
            </a>
            <button type="button" onclick="window.print()" class="btn btn-secondary" style="border-radius: var(--radius-md); font-weight: 700;">
                <i class="fa-solid fa-print me-1"></i> {{ $isAr ? 'طباعة' : 'Print' }}
            </button>
            <a href="{{ route('admin.reports.audit_logs') }}" class="btn btn-primary" style="background: var(--primary); border: none; border-radius: var(--radius-md); font-weight: 700;">
                <i class="fa-solid fa-arrows-rotate me-1"></i> {{ $isAr ? 'تحديث' : 'Refresh' }}
            </a>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="stat-grid mb-4">
        <a href="{{ route('admin.reports.audit_logs') }}" class="stat-card al-stat-card {{ $currentAction === '' ? 'is-active' : '' }}">
            <div class="stat-info">
                <div class="stat-label">{{ $isAr ? 'إجمالي العمليات المسجلة' : 'Total Logged Actions' }}</div>
                <div class="stat-value font-mono">{{ number_format($stats['total']) }}</div>
                <div class="stat-trend"><i class="fa-solid fa-lock text-primary"></i> {{ $isAr ? 'سجل غير قابل للتعديل' : 'Immutable trail' }}</div>
            </div>
            <div class="stat-icon icon-primary"><i class="fa-solid fa-shield-halved"></i></div>
        </a>

        <a href="{{ route('admin.reports.audit_logs', ['action' => 'created']) }}" class="stat-card al-stat-card {{ $currentAction === 'created' ? 'is-active' : '' }}">
            <div class="stat-info">
                <div class="stat-label">{{ $isAr ? 'عمليات الإضافة' : 'Created Records' }}</div>
                <div class="stat-value text-success font-mono">{{ number_format($stats['created']) }}</div>
                <div class="stat-trend trend-up"><i class="fa-solid fa-circle-plus"></i> {{ $isAr ? 'سجلات جديدة' : 'New records' }}</div>
            </div>
            <div class="stat-icon icon-success"><i class="fa-solid fa-plus"></i></div>
        </a>

        <a href="{{ route('admin.reports.audit_logs', ['action' => 'updated']) }}" class="stat-card al-stat-card {{ $currentAction === 'updated' ? 'is-active' : '' }}">
            <div class="stat-info">
                <div class="stat-label">{{ $isAr ? 'عمليات التعديل' : 'Updated Records' }}</div>
                <div class="stat-value text-warning font-mono">{{ number_format($stats['updated']) }}</div>
                <div class="stat-trend"><i class="fa-solid fa-pen-to-square text-warning"></i> {{ $isAr ? 'مع مقارنة قبل/بعد' : 'With before/after diff' }}</div>
            </div>
            <div class="stat-icon icon-warning"><i class="fa-solid fa-pen"></i></div>
        </a>

        <a href="{{ route('admin.reports.audit_logs', ['action' => 'critical']) }}" class="stat-card al-stat-card {{ $currentAction === 'critical' ? 'is-active' : '' }}">
            <div class="stat-info">
                <div class="stat-label">{{ $isAr ? 'حذف وإجراءات حرجة' : 'Delete & Critical' }}</div>
                <div class="stat-value text-danger font-mono">{{ number_format($stats['critical']) }}</div>
                <div class="stat-trend trend-down"><i class="fa-solid fa-triangle-exclamation"></i> {{ $isAr ? 'حذف / إعدادات / أمان' : 'Deletes & settings' }}</div>
            </div>
            <div class="stat-icon icon-danger"><i class="fa-solid fa-triangle-exclamation"></i></div>
        </a>
    </div>

    <!-- Filter Card -->
    <div class="v2-filter-card mb-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
            <div class="fw-bold small text-muted">
                <i class="fa-solid fa-sliders me-1 text-primary"></i> {{ $isAr ? 'فترة سريعة:' : 'Quick Range:' }}
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <button type="button" class="al-preset-btn" data-range="all">{{ $isAr ? 'الكل' : 'All' }}</button>
                <button type="button" class="al-preset-btn" data-range="today">{{ $isAr ? 'اليوم' : 'Today' }}</button>
                <button type="button" class="al-preset-btn" data-range="7days">{{ $isAr ? 'آخر 7 أيام' : 'Last 7 Days' }}</button>
                <button type="button" class="al-preset-btn" data-range="month">{{ $isAr ? 'هذا الشهر' : 'This Month' }}</button>
            </div>
        </div>

        <form id="auditFilterForm" action="{{ route('admin.reports.audit_logs') }}" method="GET">
            <div class="v2-filter-grid">
                <div>
                    <label class="form-label"><i class="fa-solid fa-magnifying-glass me-1"></i> {{ $isAr ? 'بحث شامل' : 'Search' }}</label>
                    <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="{{ $isAr ? 'رقم الصف، IP، رابط، قيمة معدلة...' : 'Record ID, IP, URL, value...' }}">
                </div>

                <div>
                    <label class="form-label"><i class="fa-solid fa-user-shield me-1"></i> {{ $isAr ? 'المشرف / المستخدم' : 'Admin User' }}</label>
                    <select name="actor_id" class="form-select">
                        <option value="">{{ $isAr ? 'الكل' : 'All Users' }}</option>
                        @foreach($actors as $actor)
                            @php $aName = trim(($actor->first_name ?? '') . ' ' . ($actor->last_name ?? '')) ?: $actor->email; @endphp
                            <option value="{{ $actor->id }}" {{ (string) request('actor_id') === (string) $actor->id ? 'selected' : '' }}>
                                {{ $aName }} ({{ $actor->email }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label"><i class="fa-solid fa-bolt me-1"></i> {{ $isAr ? 'نوع العملية' : 'Action' }}</label>
                    <select name="action" class="form-select">
                        <option value="">{{ $isAr ? 'جميع العمليات' : 'All Actions' }}</option>
                        <option value="critical" {{ $currentAction === 'critical' ? 'selected' : '' }}>{{ $isAr ? 'حرجة (حذف / إعدادات / أمان)' : 'Critical Only' }}</option>
                        @foreach($actions as $act)
                            <option value="{{ $act }}" {{ $currentAction === $act ? 'selected' : '' }}>{{ $act }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label"><i class="fa-solid fa-table me-1"></i> {{ $isAr ? 'الجدول' : 'Table' }}</label>
                    <select name="table_name" class="form-select">
                        <option value="">{{ $isAr ? 'جميع الجداول' : 'All Tables' }}</option>
                        @foreach($tables as $tbl)
                            <option value="{{ $tbl }}" {{ request('table_name') === $tbl ? 'selected' : '' }}>{{ $tbl }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label"><i class="fa-regular fa-calendar me-1"></i> {{ $isAr ? 'من تاريخ' : 'From Date' }}</label>
                    <input type="date" id="al-date-from" name="date_from" class="form-control" value="{{ request('date_from') }}">
                </div>

                <div>
                    <label class="form-label"><i class="fa-regular fa-calendar-check me-1"></i> {{ $isAr ? 'إلى تاريخ' : 'To Date' }}</label>
                    <input type="date" id="al-date-to" name="date_to" class="form-control" value="{{ request('date_to') }}">
                </div>

                <div style="display: flex; align-items: end; gap: 0.5rem;">
                    <button type="submit" class="btn btn-primary w-100" style="background: var(--primary); border: none; border-radius: var(--radius-md); font-weight: 700; height: 38px;">
                        <i class="fa-solid fa-filter me-1"></i> {{ $isAr ? 'تطبيق' : 'Apply' }}
                    </button>
                    <a href="{{ route('admin.reports.audit_logs') }}" class="btn btn-icon" title="{{ $isAr ? 'إعادة ضبط' : 'Reset' }}" style="height: 38px; width: 38px; flex-shrink: 0;">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Table Card -->
    <div class="admin-card p-0 mb-4" style="overflow: hidden;">
        <div class="card-header-flex p-3 m-0" style="background: var(--bg-card); border-bottom: 1px solid var(--border-color);">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <div class="card-title mb-0">
                    <i class="fa-solid fa-list-check text-primary me-2"></i> {{ $isAr ? 'سجل العمليات الإدارية' : 'Audit Trail Records' }}
                </div>
                <span class="badge-v2 badge-info font-mono">{{ number_format($logs->total()) }}</span>
            </div>
            <div class="v2-header-tools">
                @include('admin_v2.partials.per_page', ['paginator' => $logs])
            </div>
        </div>

        <div class="v2-table-responsive">
            <table class="v2-table w-full">
                <thead>
                    <tr>
                        <th style="width: 65px;">#</th>
                        <th>{{ $isAr ? 'التاريخ والوقت' : 'Timestamp' }}</th>
                        <th>{{ $isAr ? 'المشرف' : 'Actor' }}</th>
                        <th>{{ $isAr ? 'نوع العملية' : 'Action' }}</th>
                        <th>{{ $isAr ? 'الجدول / الصف المتأثر' : 'Table / Record' }}</th>
                        <th>{{ $isAr ? 'ملخص التعديل' : 'Changed Fields' }}</th>
                        <th>IP</th>
                        <th style="text-align: center; width: 130px;">{{ $isAr ? 'التفاصيل' : 'Diff' }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        @php
                            $actorName = $log->actor
                                ? (trim(($log->actor->first_name ?? '') . ' ' . ($log->actor->last_name ?? '')) ?: $log->actor->email)
                                : ($isAr ? 'النظام' : 'System');
                            $actorInitial = mb_strtoupper(mb_substr($actorName, 0, 1));
                            $tableLabel = $log->table_name ?: ($log->auditable_type ? class_basename($log->auditable_type) : '—');
                            $oldKeys = is_array($log->old_values) ? array_keys($log->old_values) : [];
                            $newKeys = is_array($log->new_values) ? array_keys($log->new_values) : [];
                            $changedFields = array_values(array_unique(array_merge($oldKeys, $newKeys)));

                            $actionClass = match (true) {
                                $log->action === 'created' => 'badge-success',
                                $log->action === 'updated' => 'badge-warning',
                                $log->action === 'deleted' => 'badge-danger',
                                str_contains($log->action, 'settings') || str_contains($log->action, 'security') || str_contains($log->action, 'mode') => 'badge-danger',
                                default => 'badge-info',
                            };

                            $payload = [
                                'id' => $log->id,
                                'action' => $log->action,
                                'description' => $log->description,
                                'actor_name' => $actorName,
                                'actor_email' => $log->actor->email ?? '—',
                                'table_name' => $tableLabel,
                                'auditable_type' => $log->auditable_type ?? '—',
                                'auditable_id' => $log->auditable_id ?? '—',
                                'http_method' => $log->http_method ?? '—',
                                'url' => $log->url ?? '—',
                                'ip_address' => $log->ip_address ?? '—',
                                'user_agent' => $log->user_agent ?? '—',
                                'created_at' => optional($log->created_at)->format('Y-m-d H:i:s'),
                                'old_values' => $log->old_values,
                                'new_values' => $log->new_values,
                            ];
                        @endphp
                        <tr>
                            <td class="font-mono text-muted" style="font-weight: 700;">#{{ $log->id }}</td>
                            <td>
                                <div class="font-mono" style="font-size: 0.79rem; font-weight: 600;">{{ optional($log->created_at)->format('Y-m-d') }}</div>
                                <div class="font-mono text-muted" style="font-size: 0.71rem;">{{ optional($log->created_at)->format('H:i:s') }}</div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="al-avatar">{{ $actorInitial }}</div>
                                    <div class="text-truncate" style="max-width: 170px;">
                                        <div class="fw-bold text-truncate" style="font-size: 0.84rem; color: var(--text-main);">{{ $actorName }}</div>
                                        <div class="text-muted text-truncate" style="font-size: 0.72rem;">{{ $log->actor->email ?? '' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge-v2 {{ $actionClass }}">{{ $log->action }}</span>
                                @if($log->http_method)
                                    <div class="text-muted font-mono mt-1" style="font-size: 0.67rem;">{{ $log->http_method }}</div>
                                @endif
                            </td>
                            <td>
                                <code class="bg-light border px-2 py-1 rounded text-dark fw-bold" style="font-size: 0.74rem;">{{ $tableLabel }}</code>
                                @if($log->auditable_id)
                                    <span class="font-mono text-muted small ms-1">#{{ $log->auditable_id }}</span>
                                @endif
                            </td>
                            <td>
                                @if(count($changedFields) > 0)
                                    <div class="d-flex align-items-center flex-wrap gap-1">
                                        @foreach(array_slice($changedFields, 0, 3) as $field)
                                            <span class="badge bg-light text-dark border" style="font-size: 0.69rem; font-family: monospace;">{{ $field }}</span>
                                        @endforeach
                                        @if(count($changedFields) > 3)
                                            <span class="badge bg-primary-subtle text-primary" style="font-size: 0.69rem;">+{{ count($changedFields) - 3 }}</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-muted small">{{ $log->description ?: '—' }}</span>
                                @endif
                            </td>
                            <td class="font-mono text-muted" style="font-size: 0.76rem;" dir="ltr">{{ $log->ip_address ?? '—' }}</td>
                            <td style="text-align: center;">
                                <button type="button" class="al-diff-btn" data-payload='@json($payload, JSON_UNESCAPED_UNICODE)'>
                                    <i class="fa-solid fa-code-compare"></i>
                                    <span>{{ $isAr ? 'الفروقات' : 'View Diff' }}</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-0">
                                <div class="v2-empty-state" style="padding: 3.5rem 1.5rem;">
                                    <div class="v2-empty-icon text-muted"><i class="fa-solid fa-clipboard-list"></i></div>
                                    <div class="v2-empty-title">{{ $hasFilters ? ($isAr ? 'لا توجد سجلات مطابقة للفلاتر' : 'No matching audit logs') : ($isAr ? 'لا توجد عمليات مسجلة بعد' : 'No audit logs yet') }}</div>
                                    <div class="v2-empty-text">{{ $isAr ? 'ستظهر هنا تلقائياً كل عملية إضافة أو تعديل أو حذف يقوم بها المشرفون في لوحة التحكم.' : 'Admin create, update, and delete actions will appear here automatically.' }}</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-3 border-top" style="border-color: var(--border-light) !important;">
            @include('admin_v2.partials.pagination', ['paginator' => $logs])
        </div>
    </div>
</div>

<!-- Before / After Diff Modal -->
<div class="modal fade" id="auditDiffModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-0 px-4 py-3">
                <h5 class="modal-title fw-bold">
                    <i class="fa-solid fa-code-compare text-primary me-2"></i>
                    <span id="auditModalTitle">{{ $isAr ? 'تفاصيل العملية والفروقات' : 'Audit Log Details' }}</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-2 mb-4" id="auditMetaGrid"></div>

                <ul class="nav nav-pills gap-2 mb-3" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-bold rounded-pill px-3 py-1" data-bs-toggle="tab" data-bs-target="#auditDiffTab" type="button" role="tab">
                            <i class="fa-solid fa-table-columns me-1"></i> {{ $isAr ? 'مقارنة الحقول (قبل / بعد)' : 'Field Diff' }}
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold rounded-pill px-3 py-1" data-bs-toggle="tab" data-bs-target="#auditJsonTab" type="button" role="tab">
                            <i class="fa-solid fa-code me-1"></i> Raw JSON
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="auditDiffTab" role="tabpanel">
                        <div class="table-responsive border rounded-3">
                            <table class="table table-bordered align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 22%;">{{ $isAr ? 'الحقل' : 'Field' }}</th>
                                        <th style="width: 39%;">{{ $isAr ? 'القيمة قبل التعديل (Old)' : 'Old Value' }}</th>
                                        <th style="width: 39%;">{{ $isAr ? 'القيمة بعد التعديل (New)' : 'New Value' }}</th>
                                    </tr>
                                </thead>
                                <tbody id="auditDiffBody"></tbody>
                            </table>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="auditJsonTab" role="tabpanel">
                        <div class="d-flex justify-content-end mb-2">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-bold" id="copyAuditJsonBtn">
                                <i class="fa-regular fa-copy me-1"></i> {{ $isAr ? 'نسخ JSON' : 'Copy JSON' }}
                            </button>
                        </div>
                        <pre class="al-json-pre" id="auditJsonPre"></pre>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const isAr = {{ $isAr ? 'true' : 'false' }};
    let currentAuditJson = '';

    function formatAuditVal(val) {
        if (val === undefined || val === null) return '—';
        if (typeof val === 'object') return JSON.stringify(val, null, 2);
        return String(val);
    }

    function addMetaBox(container, label, value, mono = false) {
        const col = document.createElement('div');
        col.className = 'col-md-4 col-lg-3';
        const box = document.createElement('div');
        box.className = 'al-meta-box';
        const lbl = document.createElement('div');
        lbl.className = 'text-muted small';
        lbl.textContent = label;
        const val = document.createElement('div');
        val.className = 'fw-bold text-truncate' + (mono ? ' font-mono' : '');
        val.style.fontSize = '0.82rem';
        val.title = value || '—';
        val.textContent = value || '—';
        box.appendChild(lbl);
        box.appendChild(val);
        col.appendChild(box);
        container.appendChild(col);
    }

    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.al-preset-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const range = this.getAttribute('data-range');
                const fromInput = document.getElementById('al-date-from');
                const toInput = document.getElementById('al-date-to');
                const today = new Date();
                const iso = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

                if (range === 'today') {
                    fromInput.value = iso(today);
                    toInput.value = iso(today);
                } else if (range === '7days') {
                    const past = new Date(today);
                    past.setDate(past.getDate() - 6);
                    fromInput.value = iso(past);
                    toInput.value = iso(today);
                } else if (range === 'month') {
                    fromInput.value = iso(new Date(today.getFullYear(), today.getMonth(), 1));
                    toInput.value = iso(today);
                } else {
                    fromInput.value = '';
                    toInput.value = '';
                }
                document.getElementById('auditFilterForm').submit();
            });
        });

        document.querySelectorAll('.al-diff-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                let data;
                try {
                    data = JSON.parse(this.getAttribute('data-payload') || '{}');
                } catch (e) {
                    return;
                }

                document.getElementById('auditModalTitle').textContent = (isAr ? 'تفاصيل العملية #' : 'Audit Log #') + (data.id ?? '');

                const metaGrid = document.getElementById('auditMetaGrid');
                metaGrid.textContent = '';
                addMetaBox(metaGrid, isAr ? 'المشرف' : 'Actor', data.actor_name);
                addMetaBox(metaGrid, isAr ? 'البريد الإلكتروني' : 'Email', data.actor_email, true);
                addMetaBox(metaGrid, isAr ? 'نوع العملية' : 'Action', data.action, true);
                addMetaBox(metaGrid, isAr ? 'الجدول / الصف' : 'Table / Row', `${data.table_name || '—'} #${data.auditable_id ?? '—'}`, true);
                addMetaBox(metaGrid, isAr ? 'التاريخ' : 'Timestamp', data.created_at, true);
                addMetaBox(metaGrid, 'IP Address', data.ip_address, true);
                addMetaBox(metaGrid, 'HTTP / URL', `${data.http_method || '—'} /${data.url || ''}`, true);
                addMetaBox(metaGrid, 'User Agent', data.user_agent);

                const oldObj = (data.old_values && typeof data.old_values === 'object') ? data.old_values : {};
                const newObj = (data.new_values && typeof data.new_values === 'object') ? data.new_values : {};
                const keys = Array.from(new Set([...Object.keys(oldObj), ...Object.keys(newObj)]));

                const tbody = document.getElementById('auditDiffBody');
                tbody.textContent = '';

                if (keys.length === 0) {
                    const tr = document.createElement('tr');
                    const td = document.createElement('td');
                    td.colSpan = 3;
                    td.className = 'text-center text-muted py-4';
                    td.textContent = isAr ? 'لا توجد حقول قبل/بعد مسجلة لهذه العملية.' : 'No field-level diff recorded for this entry.';
                    tr.appendChild(td);
                    tbody.appendChild(tr);
                } else {
                    keys.forEach(k => {
                        const tr = document.createElement('tr');
                        const tdField = document.createElement('td');
                        tdField.className = 'font-mono fw-bold';
                        tdField.style.fontSize = '0.8rem';
                        tdField.textContent = k;

                        const tdOld = document.createElement('td');
                        tdOld.className = 'al-diff-old';
                        tdOld.textContent = Object.prototype.hasOwnProperty.call(oldObj, k) ? formatAuditVal(oldObj[k]) : '—';

                        const tdNew = document.createElement('td');
                        tdNew.className = 'al-diff-new';
                        tdNew.textContent = Object.prototype.hasOwnProperty.call(newObj, k) ? formatAuditVal(newObj[k]) : '—';

                        tr.appendChild(tdField);
                        tr.appendChild(tdOld);
                        tr.appendChild(tdNew);
                        tbody.appendChild(tr);
                    });
                }

                currentAuditJson = JSON.stringify({
                    old_values: data.old_values,
                    new_values: data.new_values,
                }, null, 2);
                document.getElementById('auditJsonPre').textContent = currentAuditJson;

                bootstrap.Modal.getOrCreateInstance(document.getElementById('auditDiffModal')).show();
            });
        });

        document.getElementById('copyAuditJsonBtn').addEventListener('click', function() {
            if (!currentAuditJson) return;
            navigator.clipboard.writeText(currentAuditJson).then(() => {
                if (window.Notify) Notify.success(isAr ? 'تم نسخ JSON بنجاح' : 'JSON copied');
            });
        });
    });
</script>
@endpush
