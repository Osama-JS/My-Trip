@extends('admin_v2.layouts.app')

@section('title', app()->getLocale() == 'ar' ? 'سجلات واجهات الربط (API Logs)' : 'API Logs & Integrations')

@section('content')
@php
    $totalLogs     = $stats['total'] ?? 0;
    $successCount  = $stats['success'] ?? 0;
    $errorCount    = $stats['errors'] ?? 0;
    $todayLogs     = $stats['today'] ?? 0;
    $flightsCount  = $stats['flights'] ?? 0;
    $hotelsCount   = $stats['hotels'] ?? 0;
    $insuranceCount= $stats['insurance'] ?? 0;
@endphp

<div class="container-fluid p-0">

    <!-- Header -->
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1" style="font-size: 0.8rem; color: var(--text-muted);">
                <a href="{{ route('admin.dashboard') }}" style="color: inherit; text-decoration: none;">{{ __('Dashboard') }}</a>
                <i class="fas fa-chevron-right text-xs" style="font-size: 0.65rem;"></i>
                <span style="color: var(--text-main); font-weight: 600;">{{ __('Reports') }}</span>
                <i class="fas fa-chevron-right text-xs" style="font-size: 0.65rem;"></i>
                <span style="color: var(--text-main); font-weight: 600;">{{ __('API Logs') }}</span>
            </div>
            <h1 style="font-size: 1.4rem; font-weight: 800; color: var(--text-main); margin: 0;">
                <i class="fa-solid fa-server text-primary me-2"></i> {{ app()->getLocale() == 'ar' ? 'سجلات الربط الخارجي والمزودين (API Logs)' : 'External API & Supplier Logs' }}
            </h1>
        </div>

        <div>
            <button type="button" class="btn btn-secondary" onclick="if (apiLogsTable) apiLogsTable.reload(true);" style="border-radius: var(--radius-md); font-weight: 700;">
                <i class="fa-solid fa-arrows-rotate me-1"></i> {{ __('Refresh') }}
            </button>
        </div>
    </div>

    <!-- 4 KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="admin-card p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <small class="text-muted d-block mb-1">{{ __('Total API Calls') }}</small>
                        <h3 style="font-weight: 900; color: var(--text-main); margin: 0;">{{ number_format($totalLogs) }}</h3>
                        <small class="text-muted" style="font-size: 0.72rem;">
                            {{ __('Flights') }}: {{ number_format($flightsCount) }} · {{ __('Hotels') }}: {{ number_format($hotelsCount) }} · {{ __('Insurance') }}: {{ number_format($insuranceCount) }}
                        </small>
                    </div>
                    <div style="width: 48px; height: 48px; border-radius: 50%; background: rgba(59,130,246,0.1); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
                        <i class="fa-solid fa-server"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="admin-card p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <small class="text-muted d-block mb-1">{{ __('Successful') }}</small>
                        <h3 style="font-weight: 900; color: #22c55e; margin: 0;">{{ number_format($successCount) }}</h3>
                    </div>
                    <div style="width: 48px; height: 48px; border-radius: 50%; background: rgba(34,197,94,0.1); color: #22c55e; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="admin-card p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <small class="text-muted d-block mb-1">{{ __('Errors') }}</small>
                        <h3 style="font-weight: 900; color: #ef4444; margin: 0;">{{ number_format($errorCount) }}</h3>
                    </div>
                    <div style="width: 48px; height: 48px; border-radius: 50%; background: rgba(239,68,68,0.1); color: #ef4444; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
                        <i class="fa-solid fa-circle-exclamation"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="admin-card p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <small class="text-muted d-block mb-1">{{ __('Today') }}</small>
                        <h3 style="font-weight: 900; color: #06b6d4; margin: 0;">{{ number_format($todayLogs) }}</h3>
                    </div>
                    <div style="width: 48px; height: 48px; border-radius: 50%; background: rgba(6,182,212,0.1); color: #06b6d4; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
                        <i class="fa-solid fa-calendar-day"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Table Card -->
    <div class="admin-card p-0 mb-4 v2-table-wrapper" style="overflow: hidden;">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2 v2-table-header" style="background: var(--bg-card); border-color: var(--border-light) !important;">
            <h6 style="margin: 0; font-weight: 800; color: var(--text-main);">
                <i class="fa-solid fa-satellite-dish text-primary me-2"></i> {{ __('External API Logs') }}
            </h6>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <select id="filter-log-type" class="form-select form-select-sm no-select2" style="width: auto; min-width: 140px;">
                    <option value="all">{{ __('All Services') }}</option>
                    <option value="flight">{{ __('Flights') }}</option>
                    <option value="hotel">{{ __('Hotels') }}</option>
                    <option value="insurance">{{ __('Insurance') }}</option>
                </select>
                <select id="filter-log-status" class="form-select form-select-sm no-select2" style="width: auto; min-width: 130px;">
                    <option value="all">{{ __('All Statuses') }}</option>
                    <option value="success">{{ __('Successful') }} (2xx)</option>
                    <option value="error">{{ __('Errors') }}</option>
                </select>
                <div style="min-width: 230px;">
                    <input type="text" id="custom-search" class="form-control form-control-sm" placeholder="{{ app()->getLocale() == 'ar' ? 'بحث في السجلات...' : 'Search logs...' }}">
                </div>
            </div>
        </div>

        <div class="p-3">
            <div class="table-responsive">
                <table id="apiLogsTable" class="table align-middle mb-0" style="width: 100%; font-size: 0.85rem;">
                    <thead style="background: rgba(0,0,0,0.02);">
                        <tr>
                            <th style="width: 70px;">{{ __('ID') }}</th>
                            <th>{{ __('Service') }}</th>
                            <th>{{ __('Endpoint') }}</th>
                            <th>{{ __('User') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Duration') }}</th>
                            <th>{{ __('Time') }}</th>
                            <th class="text-end">{{ __('Details') }}</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Log Details Modal -->
<div class="modal fade" id="logDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="background: var(--bg-card); border-radius: var(--radius-lg); border: 1px solid var(--border-light);">
            <div class="modal-header border-bottom" style="border-color: var(--border-light) !important;">
                <h5 class="modal-title font-bold text-main" id="modalLogTitle" style="font-size: 1.05rem;">
                    <i class="fa-solid fa-code text-primary me-2"></i> {{ __('API Payload Details') }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Metadata Strip -->
                <div class="row g-2 mb-3 p-3 rounded-3" style="background: var(--bg-body); border: 1px solid var(--border-light); font-size: 0.82rem;">
                    <div class="col-md-3 col-6">
                        <small class="text-muted d-block">{{ __('Service') }}</small>
                        <strong class="text-main" id="logMetaService">-</strong>
                    </div>
                    <div class="col-md-2 col-6">
                        <small class="text-muted d-block">{{ __('Method') }}</small>
                        <strong class="text-main font-monospace" id="logMetaMethod">-</strong>
                    </div>
                    <div class="col-md-2 col-6">
                        <small class="text-muted d-block">{{ __('Status') }}</small>
                        <strong class="text-main" id="logMetaStatus">-</strong>
                    </div>
                    <div class="col-md-2 col-6">
                        <small class="text-muted d-block">{{ __('Duration') }}</small>
                        <strong class="text-main" id="logMetaDuration">-</strong>
                    </div>
                    <div class="col-md-3 col-12">
                        <small class="text-muted d-block">{{ __('User / IP') }}</small>
                        <strong class="text-main" id="logMetaUser">-</strong>
                    </div>
                    <div class="col-md-8 col-12 mt-2">
                        <small class="text-muted d-block">{{ __('Endpoint') }}</small>
                        <span class="font-monospace text-break text-main" dir="ltr" id="logMetaEndpoint">-</span>
                    </div>
                    <div class="col-md-4 col-12 mt-2">
                        <small class="text-muted d-block">{{ __('Time') }}</small>
                        <span class="text-main" id="logMetaTime">-</span>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-lg-6">
                        <label class="form-label font-bold text-sm text-muted">{{ __('Request Payload') }}</label>
                        <pre id="logRequestPayload" class="p-3 rounded-3 mb-0" dir="ltr" style="background: var(--bg-body); color: var(--text-main); font-family: monospace; font-size: 0.78rem; max-height: 380px; overflow: auto; border: 1px solid var(--border-light); text-align: left;"></pre>
                    </div>
                    <div class="col-lg-6">
                        <label class="form-label font-bold text-sm text-muted">{{ __('Response Payload') }}</label>
                        <pre id="logResponsePayload" class="p-3 rounded-3 mb-0" dir="ltr" style="background: var(--bg-body); color: var(--text-main); font-family: monospace; font-size: 0.78rem; max-height: 380px; overflow: auto; border: 1px solid var(--border-light); text-align: left;"></pre>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top" style="border-color: var(--border-light) !important;">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Close') }}</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let apiLogsTable;
    const apiLogDetailUrlTemplate = "{{ route('admin.reports.api_logs.show', ['type' => '__TYPE__', 'id' => '__ID__']) }}";

    function formatPayloadJson(payload) {
        if (payload === null || payload === undefined || payload === '') {
            return '{{ __("No payload recorded.") }}';
        }
        if (typeof payload === 'string') {
            try {
                return JSON.stringify(JSON.parse(payload), null, 2);
            } catch (e) {
                return payload;
            }
        }
        try {
            return JSON.stringify(payload, null, 2);
        } catch (e) {
            return String(payload);
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        apiLogsTable = new V2Table('#apiLogsTable', {
            ajax: {
                url: "{{ route('admin.reports.api_logs') }}",
                type: 'GET',
                data: function (d) {
                    const typeEl = document.getElementById('filter-log-type');
                    const statusEl = document.getElementById('filter-log-status');
                    return Object.assign({}, d || {}, {
                        type: typeEl ? typeEl.value : 'all',
                        status: statusEl ? statusEl.value : 'all'
                    });
                }
            },
            columns: [
                { data: 'id' },
                { data: 'service' },
                { data: 'endpoint' },
                { data: 'user' },
                { data: 'status' },
                { data: 'execution_time' },
                { data: 'time' },
                { data: 'action', sortable: false, searchable: false, className: 'text-end' }
            ],
            searchInput: '#custom-search',
            perPage: 15,
            defaultSort: { key: 'time', order: 'desc' }
        });

        const typeFilter = document.getElementById('filter-log-type');
        const statusFilter = document.getElementById('filter-log-status');
        if (typeFilter) typeFilter.addEventListener('change', () => apiLogsTable.reload(true));
        if (statusFilter) statusFilter.addEventListener('change', () => apiLogsTable.reload(true));
    });

    async function viewLogPayload(type, id) {
        const titleEl = document.getElementById('modalLogTitle');
        if (titleEl) {
            titleEl.innerHTML = '<i class="fa-solid fa-code text-primary me-2"></i> {{ __("API Payload Details") }} #' + Number(id);
        }

        document.getElementById('logMetaService').textContent = '-';
        document.getElementById('logMetaMethod').textContent = '-';
        document.getElementById('logMetaStatus').textContent = '-';
        document.getElementById('logMetaDuration').textContent = '-';
        document.getElementById('logMetaUser').textContent = '-';
        document.getElementById('logMetaEndpoint').textContent = '-';
        document.getElementById('logMetaTime').textContent = '-';
        document.getElementById('logRequestPayload').textContent = '{{ __("Loading...") }}';
        document.getElementById('logResponsePayload').textContent = '{{ __("Loading...") }}';

        const modalEl = document.getElementById('logDetailsModal');
        if (window.bootstrap && modalEl) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        } else if (typeof $ !== 'undefined') {
            $('#logDetailsModal').modal('show');
        }

        const url = apiLogDetailUrlTemplate
            .replace('__TYPE__', encodeURIComponent(type || 'flight'))
            .replace('__ID__', encodeURIComponent(id));

        try {
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();

            document.getElementById('logMetaService').textContent = data.service_label || data.type || '-';
            document.getElementById('logMetaMethod').textContent = (data.method || '-') + (data.action ? ' (' + data.action + ')' : '');
            document.getElementById('logMetaStatus').textContent = data.status_code ?? '-';
            document.getElementById('logMetaDuration').textContent = data.execution_time || '-';
            document.getElementById('logMetaUser').textContent = (data.user || '-') + (data.ip_address ? ' · ' + data.ip_address : '');
            document.getElementById('logMetaEndpoint').textContent = data.endpoint || '-';
            document.getElementById('logMetaTime').textContent = data.created_at || '-';

            document.getElementById('logRequestPayload').textContent = formatPayloadJson(data.request_payload);
            document.getElementById('logResponsePayload').textContent = formatPayloadJson(data.response_payload);
        } catch (err) {
            const errMsg = '{{ __("Failed to load payload details.") }} (' + err.message + ')';
            document.getElementById('logRequestPayload').textContent = errMsg;
            document.getElementById('logResponsePayload').textContent = errMsg;
        }
    }
</script>
@endpush
