@extends('admin_v2.layouts.app')

@section('title', app()->getLocale() == 'ar' ? 'مراجعة الحوالات والإيصالات البنكية' : 'Bank Transfers Review')

@section('content')
@php
    $isAr = app()->getLocale() == 'ar';
    $stats = $stats ?? [
        'total_count' => 0,
        'total_amount' => 0,
        'pending_count' => 0,
        'pending_amount' => 0,
        'approved_count' => 0,
        'approved_amount' => 0,
        'rejected_count' => 0,
        'rejected_amount' => 0,
    ];
    $approvalRate = $stats['total_count'] > 0
        ? round(($stats['approved_count'] / $stats['total_count']) * 100, 1)
        : 0;
@endphp

<style>
    .bt-preset-btn {
        border: 1px solid var(--border-color);
        background: var(--bg-card);
        color: var(--text-muted);
        border-radius: 999px;
        padding: 0.3rem 0.85rem;
        font-size: 0.78rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.18s ease;
    }
    .bt-preset-btn:hover {
        border-color: var(--primary);
        color: var(--primary);
    }
    .bt-preset-btn.active {
        background: var(--primary);
        border-color: var(--primary);
        color: #fff;
    }
    .bt-stat-sub {
        font-size: 0.78rem;
        color: var(--text-muted);
        font-weight: 600;
        margin-top: 0.25rem;
        display: flex;
        align-items: center;
        gap: 0.35rem;
    }
    .bt-stat-card {
        cursor: pointer;
        transition: transform 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
        border: 1px solid var(--border-color);
    }
    .bt-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
    }
    .bt-stat-card.is-active {
        border-color: var(--primary);
        box-shadow: 0 0 0 2px rgba(var(--primary-rgb, 37, 99, 235), 0.12);
    }
    .bt-review-btn {
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        width: auto !important;
        height: 32px !important;
        padding: 0 0.85rem !important;
        border-radius: 8px !important;
        font-size: 0.78rem !important;
        font-weight: 700 !important;
        line-height: 1 !important;
        white-space: nowrap;
        text-decoration: none !important;
        background: rgba(37, 99, 235, 0.08) !important;
        color: var(--primary, #2563eb) !important;
        border: 1px solid rgba(37, 99, 235, 0.2) !important;
        box-shadow: none !important;
        transition: all 0.18s ease !important;
    }
    .bt-review-btn i {
        font-size: 0.8rem;
        color: inherit !important;
    }
    .bt-review-btn:hover {
        background: var(--primary, #2563eb) !important;
        color: #fff !important;
        border-color: var(--primary, #2563eb) !important;
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(37, 99, 235, 0.22) !important;
    }
    @media print {
        .v2-filter-card, .bt-no-print, #sidebar, header, .v2-table-footer {
            display: none !important;
        }
        .admin-card {
            box-shadow: none !important;
            border: 1px solid #ddd !important;
        }
    }
</style>

<div class="container-fluid p-0">
    <!-- Unified Header (matching /admin/payments & /admin/wallets) -->
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); margin-bottom: 0.25rem;">
                <i class="fa-solid fa-building-columns text-primary me-2"></i> {{ $isAr ? 'مراجعة الحوالات والإيصالات البنكية' : 'Bank Transfers Review' }}
            </h1>
            <p style="color: var(--text-muted); font-size: 0.875rem; margin: 0;">
                {{ $isAr ? 'متابعة إجماليات المبالغ المعلقة والمعتمدة والمرفوضة، وتدقيق إيصالات التحويل البنكي بسهولة.' : 'Monitor pending, approved, and rejected transfer amounts and verify customer receipts.' }}
            </p>
        </div>

        <div class="bt-no-print" style="display: flex; gap: 0.55rem; flex-wrap: wrap;">
            <a href="{{ route('admin.payments.index') }}" class="btn btn-secondary" style="border-radius: var(--radius-md); font-weight: 700;">
                <i class="fa-solid fa-credit-card me-1"></i> {{ $isAr ? 'سجلات الدفع' : 'Payments' }}
            </a>
            <a href="{{ route('admin.wallets.index') }}" class="btn btn-secondary" style="border-radius: var(--radius-md); font-weight: 700;">
                <i class="fa-solid fa-wallet me-1"></i> {{ $isAr ? 'المحافظ' : 'Wallets' }}
            </a>
            <button type="button" id="exportTransfersCsvBtn" class="btn btn-outline-success" style="border-radius: var(--radius-md); font-weight: 700;">
                <i class="fa-solid fa-file-csv me-1"></i> {{ $isAr ? 'تصدير CSV' : 'Export CSV' }}
            </button>
            <button type="button" onclick="window.print()" class="btn btn-primary" style="background: var(--primary); border: none; border-radius: var(--radius-md); font-weight: 700;">
                <i class="fa-solid fa-print me-1"></i> {{ $isAr ? 'طباعة' : 'Print' }}
            </button>
        </div>
    </div>

    <!-- KPI Summary Cards (Count + Monetary Total SAR) -->
    <div class="stat-grid mb-4">
        <div class="stat-card bt-stat-card is-active" data-filter-status="" title="{{ $isAr ? 'انقر لعرض جميع الحوالات' : 'Click to show all transfers' }}">
            <div class="stat-info">
                <div class="stat-label">{{ $isAr ? 'إجمالي الحوالات' : 'Total Transfers' }}</div>
                <div class="stat-value font-mono" id="kpi-total-amount">
                    {{ number_format($stats['total_amount'], 2) }} <span style="font-size: 0.78rem; font-weight: 600; color: var(--text-muted);">{{ $isAr ? 'ر.س' : 'SAR' }}</span>
                </div>
                <div class="bt-stat-sub">
                    <i class="fa-solid fa-receipt text-primary"></i>
                    <span id="kpi-total-count">{{ number_format($stats['total_count']) }}</span>
                    <span>{{ $isAr ? 'عملية' : 'transfers' }}</span>
                    <span class="mx-1">•</span>
                    <span id="kpi-approval-rate">{{ $approvalRate }}%</span>
                    <span>{{ $isAr ? 'قبول' : 'approved' }}</span>
                </div>
            </div>
            <div class="stat-icon icon-primary">
                <i class="fa-solid fa-money-bill-transfer"></i>
            </div>
        </div>

        <div class="stat-card bt-stat-card" data-filter-status="pending" title="{{ $isAr ? 'انقر لتصفية الحوالات المعلقة' : 'Click to filter pending transfers' }}">
            <div class="stat-info">
                <div class="stat-label">{{ $isAr ? 'معلقة (بانتظار المراجعة)' : 'Pending Review' }}</div>
                <div class="stat-value text-warning font-mono" id="kpi-pending-amount">
                    {{ number_format($stats['pending_amount'], 2) }} <span style="font-size: 0.78rem; font-weight: 600; color: var(--text-muted);">{{ $isAr ? 'ر.س' : 'SAR' }}</span>
                </div>
                <div class="bt-stat-sub">
                    <i class="fa-solid fa-clock text-warning"></i>
                    <span id="kpi-pending-count">{{ number_format($stats['pending_count']) }}</span>
                    <span>{{ $isAr ? 'حوالة تحتاج تدقيق' : 'awaiting review' }}</span>
                </div>
            </div>
            <div class="stat-icon icon-warning">
                <i class="fa-solid fa-hourglass-half"></i>
            </div>
        </div>

        <div class="stat-card bt-stat-card" data-filter-status="approved" title="{{ $isAr ? 'انقر لتصفية الحوالات المعتمدة' : 'Click to filter approved transfers' }}">
            <div class="stat-info">
                <div class="stat-label">{{ $isAr ? 'معالجة ومعتمدة' : 'Approved / Processed' }}</div>
                <div class="stat-value text-success font-mono" id="kpi-approved-amount">
                    {{ number_format($stats['approved_amount'], 2) }} <span style="font-size: 0.78rem; font-weight: 600; color: var(--text-muted);">{{ $isAr ? 'ر.س' : 'SAR' }}</span>
                </div>
                <div class="bt-stat-sub">
                    <i class="fa-solid fa-circle-check text-success"></i>
                    <span id="kpi-approved-count">{{ number_format($stats['approved_count']) }}</span>
                    <span>{{ $isAr ? 'حوالة مقبولة' : 'approved transfers' }}</span>
                </div>
            </div>
            <div class="stat-icon icon-success">
                <i class="fa-solid fa-check-double"></i>
            </div>
        </div>

        <div class="stat-card bt-stat-card" data-filter-status="rejected" title="{{ $isAr ? 'انقر لتصفية الحوالات المرفوضة' : 'Click to filter rejected transfers' }}">
            <div class="stat-info">
                <div class="stat-label">{{ $isAr ? 'مرفوضة' : 'Rejected' }}</div>
                <div class="stat-value text-danger font-mono" id="kpi-rejected-amount">
                    {{ number_format($stats['rejected_amount'], 2) }} <span style="font-size: 0.78rem; font-weight: 600; color: var(--text-muted);">{{ $isAr ? 'ر.س' : 'SAR' }}</span>
                </div>
                <div class="bt-stat-sub">
                    <i class="fa-solid fa-circle-xmark text-danger"></i>
                    <span id="kpi-rejected-count">{{ number_format($stats['rejected_count']) }}</span>
                    <span>{{ $isAr ? 'حوالة مرفوضة' : 'rejected transfers' }}</span>
                </div>
            </div>
            <div class="stat-icon icon-danger">
                <i class="fa-solid fa-ban"></i>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="v2-filter-card mb-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
            <div class="fw-bold small text-muted">
                <i class="fa-solid fa-sliders me-1 text-primary"></i> {{ $isAr ? 'فترة سريعة:' : 'Quick Range:' }}
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <button type="button" class="bt-preset-btn active" data-range="all">{{ $isAr ? 'الكل' : 'All' }}</button>
                <button type="button" class="bt-preset-btn" data-range="today">{{ $isAr ? 'اليوم' : 'Today' }}</button>
                <button type="button" class="bt-preset-btn" data-range="7days">{{ $isAr ? 'آخر 7 أيام' : 'Last 7 Days' }}</button>
                <button type="button" class="bt-preset-btn" data-range="month">{{ $isAr ? 'هذا الشهر' : 'This Month' }}</button>
            </div>
        </div>

        <div class="v2-filter-grid">
            <div>
                <label class="form-label">
                    <i class="fa-solid fa-magnifying-glass me-1"></i> {{ $isAr ? 'بحث في الحوالات' : 'Search Transfer' }}
                </label>
                <input type="text" id="custom-search" class="form-control" placeholder="{{ $isAr ? 'رقم الإيصال، اسم المرسل أو العميل...' : 'Receipt, sender, customer...' }}">
            </div>

            <div>
                <label class="form-label">
                    <i class="fa-solid fa-tags me-1"></i> {{ $isAr ? 'حالة المراجعة' : 'Review Status' }}
                </label>
                <select id="filter-status" class="form-select">
                    <option value="">{{ $isAr ? 'جميع الحالات' : 'All Status' }}</option>
                    <option value="pending">{{ $isAr ? 'معلقة (بانتظار المراجعة)' : 'Pending' }}</option>
                    <option value="approved">{{ $isAr ? 'معالجة ومعتمدة' : 'Approved' }}</option>
                    <option value="rejected">{{ $isAr ? 'مرفوضة' : 'Rejected' }}</option>
                </select>
            </div>

            <div>
                <label class="form-label">
                    <i class="fa-regular fa-calendar me-1"></i> {{ $isAr ? 'من تاريخ' : 'From Date' }}
                </label>
                <input type="date" id="filter-date-from" class="form-control">
            </div>

            <div>
                <label class="form-label">
                    <i class="fa-regular fa-calendar-check me-1"></i> {{ $isAr ? 'إلى تاريخ' : 'To Date' }}
                </label>
                <input type="date" id="filter-date-to" class="form-control">
            </div>

            <div class="d-flex align-items-end gap-2">
                <button type="button" id="applyTransfersFilterBtn" class="btn btn-primary w-100" style="background: var(--primary); border: none; border-radius: var(--radius-md); font-weight: 700; height: 38px;">
                    <i class="fa-solid fa-filter me-1"></i> {{ $isAr ? 'تطبيق' : 'Apply' }}
                </button>
                <button type="button" id="resetTransfersFilterBtn" class="btn btn-icon" title="{{ $isAr ? 'إعادة ضبط الفلاتر' : 'Reset Filters' }}" style="height: 38px; width: 38px; flex-shrink: 0;">
                    <i class="fa-solid fa-rotate-left"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Transfers Table Card -->
    <div class="admin-card p-0 mb-4" style="overflow: hidden;">
        <div class="card-header-flex p-3 m-0" style="background: var(--bg-card); border-bottom: 1px solid var(--border-color);">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <div class="card-title mb-0">
                    <i class="fa-solid fa-list-check text-primary me-2"></i> {{ $isAr ? 'سجل طلبات التحويل البنكي' : 'Bank Transfers List' }}
                </div>
                <span class="badge bg-light text-dark border rounded-pill px-2 py-1 small font-mono" id="active-period-badge">
                    {{ $isAr ? 'كل الفترات' : 'All Periods' }}
                </span>
            </div>
            <div class="v2-header-tools bt-no-print">
                <button class="btn btn-sm btn-icon" id="refreshTransfersBtn" title="{{ $isAr ? 'تحديث الجدول' : 'Refresh' }}" style="height: 34px; width: 34px;">
                    <i class="fa-solid fa-arrows-rotate"></i>
                </button>
            </div>
        </div>

        <div class="v2-table-responsive">
            <table id="bank-transfers-table" class="v2-table w-full">
                <thead>
                    <tr>
                        <th data-sort="id" style="width: 65px;">#</th>
                        <th data-sort="user">{{ $isAr ? 'العميل' : 'Customer' }}</th>
                        <th data-sort="trip">{{ $isAr ? 'الرحلة / الحجز' : 'Trip / Ref' }}</th>
                        <th data-sort="amount">{{ $isAr ? 'المبلغ' : 'Amount' }}</th>
                        <th data-sort="sender_name">{{ $isAr ? 'اسم المرسل' : 'Sender' }}</th>
                        <th data-sort="receipt_number">{{ $isAr ? 'رقم الإيصال' : 'Receipt No' }}</th>
                        <th data-sort="status">{{ $isAr ? 'الحالة' : 'Status' }}</th>
                        <th data-sort="created_at">{{ $isAr ? 'التاريخ' : 'Date' }}</th>
                        <th class="bt-no-print" style="text-align: center; width: 110px;">{{ $isAr ? 'الإجراءات' : 'Actions' }}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let bankTransfersTable;
    const isAr = {{ $isAr ? 'true' : 'false' }};
    const sarText = isAr ? 'ر.س' : 'SAR';

    function formatMoney(val) {
        const num = parseFloat(val || 0);
        return num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function updateKpiSummary(summary) {
        if (!summary) return;
        const unitHtml = ' <span style="font-size: 0.78rem; font-weight: 600; color: var(--text-muted);">' + sarText + '</span>';

        document.getElementById('kpi-total-amount').innerHTML = formatMoney(summary.total_amount) + unitHtml;
        document.getElementById('kpi-total-count').textContent = (summary.total_count || 0).toLocaleString('en-US');

        document.getElementById('kpi-pending-amount').innerHTML = formatMoney(summary.pending_amount) + unitHtml;
        document.getElementById('kpi-pending-count').textContent = (summary.pending_count || 0).toLocaleString('en-US');

        document.getElementById('kpi-approved-amount').innerHTML = formatMoney(summary.approved_amount) + unitHtml;
        document.getElementById('kpi-approved-count').textContent = (summary.approved_count || 0).toLocaleString('en-US');

        document.getElementById('kpi-rejected-amount').innerHTML = formatMoney(summary.rejected_amount) + unitHtml;
        document.getElementById('kpi-rejected-count').textContent = (summary.rejected_count || 0).toLocaleString('en-US');

        const rate = summary.total_count > 0
            ? ((summary.approved_count / summary.total_count) * 100).toFixed(1)
            : '0.0';
        document.getElementById('kpi-approval-rate').textContent = rate + '%';
    }

    function formatDateISO(d) {
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return `${y}-${m}-${day}`;
    }

    function syncActiveStatCard(status) {
        document.querySelectorAll('.bt-stat-card').forEach(card => {
            card.classList.toggle('is-active', (card.getAttribute('data-filter-status') || '') === (status || ''));
        });
    }

    function updatePeriodBadge() {
        const from = document.getElementById('filter-date-from').value;
        const to = document.getElementById('filter-date-to').value;
        const badge = document.getElementById('active-period-badge');
        if (from && to) {
            badge.textContent = from === to ? from : `${from} → ${to}`;
        } else if (from) {
            badge.textContent = (isAr ? 'من ' : 'From ') + from;
        } else if (to) {
            badge.textContent = (isAr ? 'حتى ' : 'Until ') + to;
        } else {
            badge.textContent = isAr ? 'كل الفترات' : 'All Periods';
        }
    }

    function fetchSummaryOnly() {
        const params = new URLSearchParams({
            status: document.getElementById('filter-status').value || '',
            date_from: document.getElementById('filter-date-from').value || '',
            date_to: document.getElementById('filter-date-to').value || ''
        });
        fetch("{{ parse_url(route('admin.bank-transfers.data'), PHP_URL_PATH) }}?" + params.toString(), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.ok ? r.json() : null)
        .then(json => {
            if (json && json.summary) {
                updateKpiSummary(json.summary);
            }
        })
        .catch(() => {});
    }

    function applyFilters() {
        const status = document.getElementById('filter-status').value || '';
        syncActiveStatCard(status);
        updatePeriodBadge();
        bankTransfersTable.reload(true);
        fetchSummaryOnly();
    }

    function stripHtml(html) {
        const tmp = document.createElement('div');
        tmp.innerHTML = html || '';
        return (tmp.textContent || tmp.innerText || '').replace(/\s+/g, ' ').trim();
    }

    document.addEventListener('DOMContentLoaded', function() {
        bankTransfersTable = new V2Table('#bank-transfers-table', {
            ajax: {
                url: "{{ parse_url(route('admin.bank-transfers.data'), PHP_URL_PATH) }}",
                data: function() {
                    return {
                        status: document.getElementById('filter-status').value || '',
                        date_from: document.getElementById('filter-date-from').value || '',
                        date_to: document.getElementById('filter-date-to').value || ''
                    };
                }
            },
            searchInput: '#custom-search',
            perPage: 15,
            perPageOptions: [10, 25, 50, 100],
            defaultSort: { key: 'id', order: 'desc' },
            columns: [
                { data: 'id', className: 'font-mono font-bold' },
                { data: 'user' },
                { data: 'trip' },
                { data: 'amount', className: 'font-bold' },
                { data: 'sender_name' },
                { data: 'receipt_number', className: 'font-mono' },
                { data: 'status' },
                { data: 'created_at' },
                { data: 'actions', orderable: false, searchable: false, className: 'text-center bt-no-print' }
            ]
        });

        // Clicking KPI cards filters directly
        document.querySelectorAll('.bt-stat-card').forEach(card => {
            card.addEventListener('click', function() {
                const status = this.getAttribute('data-filter-status') || '';
                document.getElementById('filter-status').value = status;
                applyFilters();
            });
        });

        // Quick date range presets
        document.querySelectorAll('.bt-preset-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.bt-preset-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');

                const range = this.getAttribute('data-range');
                const today = new Date();
                const fromInput = document.getElementById('filter-date-from');
                const toInput = document.getElementById('filter-date-to');

                if (range === 'today') {
                    const iso = formatDateISO(today);
                    fromInput.value = iso;
                    toInput.value = iso;
                } else if (range === '7days') {
                    const past = new Date(today);
                    past.setDate(past.getDate() - 6);
                    fromInput.value = formatDateISO(past);
                    toInput.value = formatDateISO(today);
                } else if (range === 'month') {
                    const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
                    fromInput.value = formatDateISO(firstDay);
                    toInput.value = formatDateISO(today);
                } else {
                    fromInput.value = '';
                    toInput.value = '';
                }
                applyFilters();
            });
        });

        document.getElementById('filter-status').addEventListener('change', applyFilters);
        document.getElementById('applyTransfersFilterBtn').addEventListener('click', applyFilters);

        document.getElementById('resetTransfersFilterBtn').addEventListener('click', function() {
            document.getElementById('custom-search').value = '';
            document.getElementById('filter-status').value = '';
            document.getElementById('filter-date-from').value = '';
            document.getElementById('filter-date-to').value = '';
            document.querySelectorAll('.bt-preset-btn').forEach(b => {
                b.classList.toggle('active', b.getAttribute('data-range') === 'all');
            });
            applyFilters();
        });

        document.getElementById('refreshTransfersBtn').addEventListener('click', function() {
            bankTransfersTable.reload();
            fetchSummaryOnly();
            if (window.Notify) {
                Notify.info(isAr ? 'تم تحديث البيانات والإجماليات' : 'Data and totals refreshed');
            }
        });

        document.getElementById('exportTransfersCsvBtn').addEventListener('click', function() {
            const params = new URLSearchParams({
                status: document.getElementById('filter-status').value || '',
                date_from: document.getElementById('filter-date-from').value || '',
                date_to: document.getElementById('filter-date-to').value || ''
            });
            fetch("{{ parse_url(route('admin.bank-transfers.data'), PHP_URL_PATH) }}?" + params.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(json => {
                const rows = json.data || [];
                const headers = ['#', 'Customer', 'Trip', 'Amount (SAR)', 'Sender', 'Receipt No', 'Status', 'Date'];
                const csvLines = [headers.join(',')];
                rows.forEach(item => {
                    const line = [
                        item.id,
                        stripHtml(item.user),
                        stripHtml(item.trip),
                        Number(item.amount_raw || 0).toFixed(2),
                        stripHtml(item.sender_name),
                        stripHtml(item.receipt_number),
                        item.status_raw || stripHtml(item.status),
                        stripHtml(item.created_at)
                    ].map(v => `"${String(v).replace(/"/g, '""')}"`).join(',');
                    csvLines.push(line);
                });
                const blob = new Blob(['\uFEFF' + csvLines.join('\n')], { type: 'text/csv;charset=utf-8;' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `bank-transfers-${formatDateISO(new Date())}.csv`;
                document.body.appendChild(a);
                a.click();
                a.remove();
                URL.revokeObjectURL(url);
            });
        });
    });
</script>
@endpush
