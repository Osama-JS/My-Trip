@extends('admin_v2.layouts.app')

@section('title', app()->getLocale() == 'ar' ? 'تقرير أرباح حجوزات الفنادق' : 'Hotel Profits Report')

@section('content')
@php $isAr = app()->getLocale() == 'ar'; @endphp
<div class="container-fluid p-0">
    <!-- Unified Header (matching /admin/payments & Flight Profits) -->
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); margin-bottom: 0.25rem;">
                <i class="fa-solid fa-hotel text-primary me-2"></i> {{ $isAr ? 'تقرير أرباح حجوزات الفنادق' : 'Hotel Profits Report' }}
            </h1>
            <p style="color: var(--text-muted); font-size: 0.875rem; margin: 0;">
                {{ $isAr ? 'تحليل شامل لصافي أرباح المنصة، إجمالي المبيعات، تكلفة المزود، ومتوسط الربح لكل حجز فندقي مؤكد.' : 'Comprehensive breakdown of net profits, gross sales, supplier costs, and average margin per confirmed hotel booking.' }}
            </p>
        </div>

        <div style="display: flex; gap: 0.6rem; flex-wrap: wrap;">
            <button type="button" id="btnExportCsv" class="btn btn-secondary" style="border-radius: var(--radius-md); font-weight: 700;">
                <i class="fa-solid fa-file-csv text-success me-1"></i> {{ $isAr ? 'تصدير CSV' : 'Export CSV' }}
            </button>
            <button type="button" onclick="window.print()" class="btn btn-secondary" style="border-radius: var(--radius-md); font-weight: 700;">
                <i class="fa-solid fa-print me-1"></i> {{ $isAr ? 'طباعة' : 'Print' }}
            </button>
            <a href="{{ route('admin.bookings.hotels.analytics') }}" class="btn btn-secondary" style="border-radius: var(--radius-md); font-weight: 700;">
                <i class="fa-solid fa-chart-line me-1"></i> {{ $isAr ? 'التحليلات' : 'Analytics' }}
            </a>
            <a href="{{ route('admin.bookings.hotels.index') }}" class="btn btn-primary" style="background: var(--primary); border: none; border-radius: var(--radius-md); font-weight: 700;">
                <i class="fa-solid fa-list-check me-1"></i> {{ $isAr ? 'حجوزات الفنادق' : 'Hotel Bookings' }}
            </a>
        </div>
    </div>

    <!-- 4-Card KPI Summary Grid -->
    <div class="stat-grid mb-4">
        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-label">{{ $isAr ? 'صافي أرباح المنصة' : 'Net Platform Profit' }}</div>
                <div class="stat-value text-success">+{{ number_format($totalProfit ?? 0, 2) }} <span style="font-size: 0.82rem; font-weight: 600; color: var(--text-muted);">SAR</span></div>
                <div class="stat-trend trend-up"><i class="fa-solid fa-percent"></i> {{ $isAr ? 'نسبة الهامش:' : 'Margin:' }} {{ number_format($marginPercent ?? 0, 1) }}%</div>
            </div>
            <div class="stat-icon icon-success"><i class="fa-solid fa-hand-holding-dollar"></i></div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-label">{{ $isAr ? 'إجمالي المبيعات (الإيرادات)' : 'Gross Revenue' }}</div>
                <div class="stat-value text-primary">{{ number_format($totalRevenue ?? 0, 2) }} <span style="font-size: 0.82rem; font-weight: 600; color: var(--text-muted);">SAR</span></div>
                <div class="stat-trend"><i class="fa-solid fa-bed"></i> {{ number_format($bookingsCount ?? 0) }} {{ $isAr ? 'حجز رابح' : 'profitable bookings' }}</div>
            </div>
            <div class="stat-icon icon-primary"><i class="fa-solid fa-coins"></i></div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-label">{{ $isAr ? 'إجمالي تكلفة المزود' : 'Supplier Base Cost' }}</div>
                <div class="stat-value">{{ number_format($totalCost ?? 0, 2) }} <span style="font-size: 0.82rem; font-weight: 600; color: var(--text-muted);">SAR</span></div>
                <div class="stat-trend"><i class="fa-solid fa-building"></i> {{ $isAr ? 'تكلفة الغرف الصافية' : 'Net room cost' }}</div>
            </div>
            <div class="stat-icon icon-info"><i class="fa-solid fa-receipt"></i></div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-label">{{ $isAr ? 'متوسط الربح لكل حجز' : 'Avg. Profit / Booking' }}</div>
                <div class="stat-value text-warning">{{ number_format($avgProfit ?? 0, 2) }} <span style="font-size: 0.82rem; font-weight: 600; color: var(--text-muted);">SAR</span></div>
                <div class="stat-trend"><i class="fa-solid fa-chart-simple"></i> {{ $isAr ? 'للحجوزات المؤكدة والمدفوعة' : 'Confirmed & paid only' }}</div>
            </div>
            <div class="stat-icon icon-warning"><i class="fa-solid fa-chart-pie"></i></div>
        </div>
    </div>

    <!-- Filter Card with Quick Date Presets -->
    <div class="v2-filter-card mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div class="font-bold text-sm" style="color: var(--text-main);">
                <i class="fa-solid fa-filter text-primary me-1"></i> {{ $isAr ? 'تصفية الأرباح حسب الفترة الزمنية' : 'Filter Profits by Date Range' }}
            </div>
            <div class="d-flex flex-wrap gap-1">
                <a href="{{ route('admin.bookings.hotels.profits', ['date_from' => now()->toDateString(), 'date_to' => now()->toDateString()]) }}" class="btn btn-sm {{ request('date_from') === now()->toDateString() && request('date_to') === now()->toDateString() ? 'btn-primary' : 'btn-secondary' }} rounded-pill px-3">{{ $isAr ? 'اليوم' : 'Today' }}</a>
                <a href="{{ route('admin.bookings.hotels.profits', ['date_from' => now()->subDays(6)->toDateString(), 'date_to' => now()->toDateString()]) }}" class="btn btn-sm {{ request('date_from') === now()->subDays(6)->toDateString() ? 'btn-primary' : 'btn-secondary' }} rounded-pill px-3">{{ $isAr ? 'آخر 7 أيام' : 'Last 7 Days' }}</a>
                <a href="{{ route('admin.bookings.hotels.profits', ['date_from' => now()->startOfMonth()->toDateString(), 'date_to' => now()->toDateString()]) }}" class="btn btn-sm {{ request('date_from') === now()->startOfMonth()->toDateString() ? 'btn-primary' : 'btn-secondary' }} rounded-pill px-3">{{ $isAr ? 'هذا الشهر' : 'This Month' }}</a>
                <a href="{{ route('admin.bookings.hotels.profits') }}" class="btn btn-sm {{ !request('date_from') && !request('date_to') ? 'btn-primary' : 'btn-secondary' }} rounded-pill px-3">{{ $isAr ? 'الكل' : 'All Time' }}</a>
            </div>
        </div>
        <form action="{{ route('admin.bookings.hotels.profits') }}" method="GET" class="row g-3 align-items-end">
            <div class="col-md-4 col-sm-6">
                <label class="form-label text-xs font-bold">{{ $isAr ? 'من تاريخ' : 'From Date' }}</label>
                <input type="date" id="profit_date_from" name="date_from" class="form-control" value="{{ request('date_from') }}">
            </div>
            <div class="col-md-4 col-sm-6">
                <label class="form-label text-xs font-bold">{{ $isAr ? 'إلى تاريخ' : 'To Date' }}</label>
                <input type="date" id="profit_date_to" name="date_to" class="form-control" value="{{ request('date_to') }}">
            </div>
            <div class="col-md-4 col-sm-12 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill" style="background: var(--primary); border: none; border-radius: var(--radius-md); font-weight: 700; height: 38px;">
                    <i class="fa-solid fa-magnifying-glass me-1"></i> {{ $isAr ? 'تطبيق الفلترة' : 'Apply Filter' }}
                </button>
                <a href="{{ route('admin.bookings.hotels.profits') }}" class="btn btn-icon" style="height: 38px; width: 38px; flex-shrink: 0;" title="{{ $isAr ? 'إعادة ضبط' : 'Reset' }}">
                    <i class="fa-solid fa-rotate-left"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Unified Profits Table Card -->
    <div class="admin-card p-0" style="overflow: hidden;">
        <div class="card-header-flex p-3 m-0" style="background: var(--bg-card); border-bottom: 1px solid var(--border-color);">
            <div class="card-title">
                <i class="fa-solid fa-table-list text-primary me-2"></i> {{ $isAr ? 'سجل أرباح حجوزات الفنادق التفصيلي' : 'Detailed Hotel Profit Records' }}
            </div>
            <div class="v2-header-tools d-flex align-items-center gap-2">
                <input type="text" id="custom-search" class="form-control form-control-sm" style="min-width: 220px;" placeholder="{{ $isAr ? 'بحث بالمرجع أو الفندق أو العميل...' : 'Search ref, hotel, or customer...' }}">
                <button type="button" id="refreshProfitsBtn" class="btn btn-sm btn-icon" style="height: 34px; width: 34px;" title="{{ $isAr ? 'تحديث' : 'Refresh' }}">
                    <i class="fa-solid fa-arrows-rotate"></i>
                </button>
            </div>
        </div>

        <div class="v2-table-responsive">
            <table id="profits-table" class="v2-table w-100">
                <thead>
                    <tr>
                        <th style="width: 80px;">#</th>
                        <th>{{ $isAr ? 'المرجع' : 'Reference' }}</th>
                        <th>{{ $isAr ? 'اسم الفندق' : 'Hotel Name' }}</th>
                        <th>{{ $isAr ? 'العميل' : 'Customer' }}</th>
                        <th>{{ $isAr ? 'التاريخ' : 'Date' }}</th>
                        <th class="text-end">{{ $isAr ? 'تكلفة المزود' : 'Base Price' }}</th>
                        <th class="text-end">{{ $isAr ? 'المبلغ الإجمالي' : 'Total Amount' }}</th>
                        <th class="text-end">{{ $isAr ? 'ربح المنصة' : 'Profit' }}</th>
                        <th class="text-center" style="width: 100px;">{{ $isAr ? 'الإجراءات' : 'Actions' }}</th>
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
document.addEventListener('DOMContentLoaded', function() {
    const isAr = {{ $isAr ? 'true' : 'false' }};
    const showUrlTemplate = "{{ route('admin.bookings.hotels.show', ':id') }}";

    const table = new V2Table('#profits-table', {
        ajax: {
            url: "{{ route('admin.bookings.hotels.profits.data') }}",
            data: function(d) {
                d.date_from = document.getElementById('profit_date_from').value;
                d.date_to = document.getElementById('profit_date_to').value;
            }
        },
        searchInput: '#custom-search',
        perPage: 15,
        perPageOptions: [10, 25, 50, 100],
        defaultSort: { key: 'id', order: 'desc' },
        columns: [
            { data: 'id', className: 'font-mono' },
            { data: 'reference', className: 'font-mono font-bold' },
            { data: 'hotel' },
            { data: 'customer' },
            { data: 'date', className: 'text-xs text-muted font-mono' },
            { data: 'base_price', className: 'text-end font-mono' },
            { data: 'total_amount', className: 'text-end font-mono font-bold' },
            { data: 'profit', className: 'text-end font-mono font-bold text-success' },
            {
                data: 'actions',
                orderable: false,
                searchable: false,
                className: 'text-center',
                render: function(data, row) {
                    if (!row) return data || '';
                    const url = showUrlTemplate.replace(':id', row.id);
                    return `<a href="${url}" class="v2-action-btn v2-action-btn-view" title="${isAr ? 'عرض تفاصيل الحجز' : 'View Booking'}"><i class="fa-solid fa-eye text-primary"></i></a>`;
                }
            }
        ]
    });

    document.getElementById('refreshProfitsBtn')?.addEventListener('click', () => table.reload());

    document.getElementById('btnExportCsv')?.addEventListener('click', () => {
        const rows = [];
        document.querySelectorAll('#profits-table tr').forEach(tr => {
            const cols = Array.from(tr.querySelectorAll('th, td')).slice(0, -1).map(td => '"' + td.innerText.replace(/\s+/g, ' ').trim().replace(/"/g, '""') + '"');
            if (cols.length) rows.push(cols.join(','));
        });
        const blob = new Blob(["\uFEFF" + rows.join('\n')], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = 'hotel-profits-{{ now()->format("Y-m-d") }}.csv';
        link.click();
    });
});
</script>
@endpush
