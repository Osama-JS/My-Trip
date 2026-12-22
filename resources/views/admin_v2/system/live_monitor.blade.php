@extends('admin_v2.layouts.app')

@section('title', app()->getLocale() == 'ar' ? 'المراقبة الحية للمستخدمين والنظام' : 'Live System & Users Monitor')

@push('styles')
<style>
    .live-hero {
        background: linear-gradient(135deg, #091026 0%, #0f2942 55%, #065f46 100%);
        border-radius: var(--radius-lg);
        padding: 24px 28px;
        color: #fff;
        margin-bottom: 22px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.14);
    }
    .live-pulse-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #22c55e;
        display: inline-block;
        animation: livePulse 1.8s infinite;
    }
    @keyframes livePulse {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.75); }
        70% { transform: scale(1.05); box-shadow: 0 0 0 10px rgba(34, 197, 94, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
    }
    .live-seg-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 0.45rem;
    }
    .live-seg-btn {
        border: 1px solid var(--border-color);
        background: var(--bg-input);
        color: var(--text-muted);
        font-size: 0.8rem;
        font-weight: 700;
        padding: 0.42rem 0.9rem;
        border-radius: 9999px;
        cursor: pointer;
        transition: var(--transition);
    }
    .live-seg-btn.active {
        background: var(--primary);
        border-color: var(--primary);
        color: #fff;
    }
    .live-user-avatar {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 0.8rem;
        flex-shrink: 0;
    }
    .live-user-avatar.guest {
        background: rgba(245, 158, 11, 0.14);
        color: #d97706;
    }
    .live-user-avatar.user {
        background: rgba(59, 130, 246, 0.14);
        color: #2563eb;
    }
    .live-user-avatar.app {
        background: rgba(16, 185, 129, 0.14);
        color: #059669;
    }
    .live-page-bar {
        height: 6px;
        border-radius: 999px;
        background: var(--bg-input);
        overflow: hidden;
    }
    .live-page-bar-fill {
        height: 100%;
        border-radius: 999px;
        background: var(--primary);
        transition: width 0.3s ease;
    }
</style>
@endpush

@section('content')
@php $isAr = app()->getLocale() == 'ar'; @endphp
<div class="container-fluid p-0">

    <!-- Header (matching /admin/payments style) -->
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); margin: 0;">
                    <i class="fa-solid fa-signal text-primary me-2"></i> {{ $isAr ? 'المراقبة الحية للمستخدمين والمنصة' : 'Live System & Users Monitor' }}
                </h1>
                <span class="badge-v2 badge-success d-inline-flex align-items-center gap-1">
                    <span class="live-pulse-dot" style="width: 7px; height: 7px;"></span>
                    <span>LIVE</span>
                </span>
            </div>
            <p style="color: var(--text-muted); font-size: 0.875rem; margin: 0;">
                {{ $isAr ? 'متابعة فورية للزوار الحاليين، مستخدمي منصة الويب، ومستخدمي تطبيق الجوال لحظة بلحظة.' : 'Real-time visibility into active guests, web platform users, and mobile app sessions.' }}
                <span class="mx-2 opacity-50">•</span>
                <i class="fa-regular fa-clock me-1"></i>
                {{ $isAr ? 'آخر تحديث:' : 'Updated:' }}
                <strong id="liveUpdatedAt" class="font-mono">--:--:--</strong>
            </p>
        </div>

        <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 0.6rem;">
            <select id="windowFilter" class="form-select no-select2" style="width: auto; min-width: 145px; height: 38px; border-radius: var(--radius-md); font-size: 0.82rem; font-weight: 700;">
                <option value="1">{{ $isAr ? 'آخر دقيقة' : 'Last 1 Minute' }}</option>
                <option value="5" selected>{{ $isAr ? 'آخر 5 دقائق' : 'Last 5 Minutes' }}</option>
                <option value="15">{{ $isAr ? 'آخر 15 دقيقة' : 'Last 15 Minutes' }}</option>
                <option value="60">{{ $isAr ? 'آخر ساعة' : 'Last 1 Hour' }}</option>
            </select>

            <label class="d-inline-flex align-items-center gap-2 px-3 border mb-0" style="height: 38px; border-radius: var(--radius-md); background: var(--bg-card); border-color: var(--border-color) !important; color: var(--text-main); font-size: 0.8rem; font-weight: 700; cursor: pointer;">
                <input class="form-check-input mt-0" type="checkbox" id="autoRefreshToggle" checked>
                <span>{{ $isAr ? 'تحديث تلقائي (10ث)' : 'Auto (10s)' }}</span>
            </label>

            <button type="button" class="btn btn-primary" id="btnRefreshLive" style="background: var(--primary); border: none; border-radius: var(--radius-md); font-weight: 700; height: 38px;">
                <i class="fa-solid fa-arrows-rotate me-1" id="iconRefreshLive"></i>
                {{ __('Refresh') }}
            </button>
        </div>
    </div>

    <!-- 4 Live KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="admin-card p-4 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <small class="text-muted d-block mb-1">{{ $isAr ? 'إجمالي المتواجدين الآن' : 'Total Online Now' }}</small>
                        <h3 class="fw-bold mb-1 text-main" id="kpiTotalOnline">0</h3>
                        <small class="text-success fw-semibold" style="font-size: 0.74rem;">
                            <i class="fa-solid fa-signal me-1"></i>{{ $isAr ? 'نشط عبر جميع القنوات' : 'Active across all channels' }}
                        </small>
                    </div>
                    <div style="width: 48px; height: 48px; border-radius: 50%; background: rgba(59,130,246,0.12); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
                        <i class="fa-solid fa-users-viewfinder"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="admin-card p-4 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <small class="text-muted d-block mb-1">{{ $isAr ? 'الزوار حالياً (بدون تسجيل)' : 'Active Guests' }}</small>
                        <h3 class="fw-bold mb-1" style="color: #f59e0b;" id="kpiGuestsCount">0</h3>
                        <small class="text-muted" style="font-size: 0.74rem;">{{ $isAr ? 'يتصفحون الموقع أو التطبيق' : 'Browsing without sign-in' }}</small>
                    </div>
                    <div style="width: 48px; height: 48px; border-radius: 50%; background: rgba(245,158,11,0.12); color: #f59e0b; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
                        <i class="fa-solid fa-user-secret"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="admin-card p-4 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <small class="text-muted d-block mb-1">{{ $isAr ? 'مستخدمو المنصة (الويب)' : 'Web Platform Users' }}</small>
                        <h3 class="fw-bold mb-1" style="color: #2563eb;" id="kpiWebUsers">0</h3>
                        <small class="text-muted" style="font-size: 0.74rem;" id="kpiWebBreakdown">{{ $isAr ? 'عملاء: 0 · وكلاء: 0 · إدارة: 0' : 'Customers: 0 · Agents: 0 · Admins: 0' }}</small>
                    </div>
                    <div style="width: 48px; height: 48px; border-radius: 50%; background: rgba(37,99,235,0.12); color: #2563eb; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
                        <i class="fa-solid fa-globe"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="admin-card p-4 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <small class="text-muted d-block mb-1">{{ $isAr ? 'مستخدمو التطبيق (API)' : 'Mobile App Users' }}</small>
                        <h3 class="fw-bold mb-1" style="color: #10b981;" id="kpiAppUsers">0</h3>
                        <small class="text-muted" style="font-size: 0.74rem;" id="kpiAppBreakdown">Android: 0 · iOS: 0</small>
                    </div>
                    <div style="width: 48px; height: 48px; border-radius: 50%; background: rgba(16,185,129,0.12); color: #10b981; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
                        <i class="fa-solid fa-mobile-screen-button"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts & Top Pages Row -->
    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <div class="admin-card p-4 h-100">
                <h6 style="font-weight: 800; color: var(--text-main); margin-bottom: 1rem;">
                    <i class="fa-solid fa-chart-pie text-primary me-2"></i>
                    {{ $isAr ? 'توزيع القنوات والأجهزة' : 'Channel & Device Breakdown' }}
                </h6>
                <div id="channelDonutChart" style="min-height: 230px;"></div>
                <div class="d-flex justify-content-around flex-wrap gap-2 pt-3 mt-2 border-top" style="border-color: var(--border-light) !important; font-size: 0.8rem;">
                    <span><i class="fa-solid fa-desktop text-primary me-1"></i> {{ $isAr ? 'كمبيوتر:' : 'Desktop:' }} <strong id="deviceDesktop">0</strong></span>
                    <span><i class="fa-solid fa-mobile-screen text-success me-1"></i> {{ $isAr ? 'جوال:' : 'Mobile:' }} <strong id="deviceMobile">0</strong></span>
                    <span><i class="fa-solid fa-tablet-screen-button text-warning me-1"></i> {{ $isAr ? 'تابلت:' : 'Tablet:' }} <strong id="deviceTablet">0</strong></span>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="admin-card p-4 h-100">
                <h6 style="font-weight: 800; color: var(--text-main); margin-bottom: 1rem;">
                    <i class="fa-solid fa-fire text-danger me-2"></i>
                    {{ $isAr ? 'أكثر الصفحات والمسارات نشاطاً الآن' : 'Top Active Pages & Endpoints Right Now' }}
                </h6>
                <div id="topPagesList" class="d-flex flex-column gap-3">
                    <div class="text-center py-4 text-muted small">{{ __('Loading...') }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Live Visitors Directory Table -->
    <div class="admin-card p-0 mb-4" style="overflow: hidden;">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-3" style="background: var(--bg-card); border-color: var(--border-light) !important;">
            <div class="live-seg-tabs" id="channelSegmentTabs">
                <button type="button" class="live-seg-btn active" data-channel="all">{{ $isAr ? 'الكل' : 'All' }}</button>
                <button type="button" class="live-seg-btn" data-channel="guest">{{ $isAr ? 'الزوار' : 'Guests' }}</button>
                <button type="button" class="live-seg-btn" data-channel="web">{{ $isAr ? 'مستخدمو المنصة (Web)' : 'Web Platform' }}</button>
                <button type="button" class="live-seg-btn" data-channel="app">{{ $isAr ? 'مستخدمو التطبيق (App)' : 'Mobile App' }}</button>
            </div>

            <div class="d-flex align-items-center flex-wrap gap-2">
                <select id="visitorTypeFilter" class="form-select form-select-sm no-select2" style="width: auto; min-width: 135px;">
                    <option value="all">{{ $isAr ? 'كل الفئات' : 'All Roles' }}</option>
                    <option value="guest">{{ $isAr ? 'زائر' : 'Guest' }}</option>
                    <option value="customer">{{ $isAr ? 'عميل' : 'Customer' }}</option>
                    <option value="agent">{{ $isAr ? 'وكيل' : 'Agent' }}</option>
                    <option value="admin">{{ $isAr ? 'مشرف' : 'Admin' }}</option>
                </select>
                <div style="min-width: 220px;">
                    <input type="text" id="liveSearchInput" class="form-control form-control-sm" placeholder="{{ $isAr ? 'بحث بالاسم، البريد، IP، الصفحة...' : 'Search name, email, IP, page...' }}">
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0" style="width: 100%; font-size: 0.85rem;">
                <thead style="background: var(--bg-hover);">
                    <tr>
                        <th class="px-3 py-3">{{ $isAr ? 'المستخدم / الزائر' : 'User / Visitor' }}</th>
                        <th class="py-3">{{ $isAr ? 'القناة والجهاز' : 'Channel & Device' }}</th>
                        <th class="py-3">{{ $isAr ? 'الصفحة / النشاط الحالي' : 'Current Page / Activity' }}</th>
                        <th class="py-3">IP</th>
                        <th class="px-3 py-3 text-end">{{ $isAr ? 'آخر نشاط / المدة' : 'Last Seen / Duration' }}</th>
                    </tr>
                </thead>
                <tbody id="liveVisitorsBody">
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">
                            <i class="fa-solid fa-spinner fa-spin me-2"></i>{{ __('Loading...') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const isAr = (document.documentElement.lang || '').toLowerCase().startsWith('ar');
    const dataUrl = "{{ route('admin.system.live-monitor.data') }}";

    let activeChannel = 'all';
    let channelChart = null;
    let searchTimer = null;

    function escapeHtml(val) {
        if (val === null || val === undefined) return '';
        return String(val)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function roleBadgeHtml(type) {
        switch (type) {
            case 'admin':
                return `<span class="badge bg-danger-subtle text-danger rounded-pill px-2">${isAr ? 'مشرف' : 'Admin'}</span>`;
            case 'agent':
                return `<span class="badge bg-info-subtle text-info rounded-pill px-2">${isAr ? 'وكيل' : 'Agent'}</span>`;
            case 'customer':
                return `<span class="badge bg-primary-subtle text-primary rounded-pill px-2">${isAr ? 'عميل' : 'Customer'}</span>`;
            default:
                return `<span class="badge bg-warning-subtle text-warning rounded-pill px-2">${isAr ? 'زائر' : 'Guest'}</span>`;
        }
    }

    function channelBadgeHtml(channel, platform, browser) {
        const chBadge = channel === 'app'
            ? `<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2"><i class="fa-solid fa-mobile-screen me-1"></i>${isAr ? 'التطبيق' : 'App'}</span>`
            : `<span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2"><i class="fa-solid fa-globe me-1"></i>${isAr ? 'المنصة' : 'Web'}</span>`;
        return `${chBadge}<div class="small text-muted mt-1">${escapeHtml(platform || '-')} · ${escapeHtml(browser || '-')}</div>`;
    }

    function renderChart(segments) {
        const el = document.getElementById('channelDonutChart');
        if (!el || typeof ApexCharts === 'undefined') return;

        const series = [
            Number(segments?.guests || 0),
            Number(segments?.web || 0),
            Number(segments?.app || 0)
        ];

        const labels = isAr
            ? ['الزوار (الويب)', 'مستخدمو المنصة', 'مستخدمو التطبيق']
            : ['Web Guests', 'Web Platform Users', 'Mobile App Users'];

        if (!channelChart) {
            channelChart = new ApexCharts(el, {
                chart: { type: 'donut', height: 235, fontFamily: 'inherit' },
                series: series,
                labels: labels,
                colors: ['#f59e0b', '#2563eb', '#10b981'],
                legend: { position: 'bottom' },
                dataLabels: { enabled: true },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '64%',
                            labels: {
                                show: true,
                                total: {
                                    show: true,
                                    label: isAr ? 'الإجمالي' : 'Total'
                                }
                            }
                        }
                    }
                }
            });
            channelChart.render();
        } else {
            channelChart.updateSeries(series);
        }
    }

    function renderTopPages(pages, totalOnline) {
        const container = document.getElementById('topPagesList');
        if (!container) return;

        if (!Array.isArray(pages) || pages.length === 0) {
            container.innerHTML = `<div class="text-center py-4 text-muted small">${isAr ? 'لا يوجد نشاط مسجل ضمن النافذة الزمنية المحددة' : 'No active traffic recorded in this time window'}</div>`;
            return;
        }

        const maxCount = Math.max(1, ...pages.map(p => Number(p.count || 0)), Number(totalOnline || 1));
        container.innerHTML = pages.map(p => {
            const c = Number(p.count || 0);
            const pct = Math.min(100, Math.round((c / maxCount) * 100));
            return `
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <div class="text-truncate" style="max-width: 78%;">
                            <strong class="text-main small">${escapeHtml(p.page_label || '/')}</strong>
                            <small class="text-muted font-monospace ms-2" dir="ltr">${escapeHtml(p.current_path || '/')}</small>
                        </div>
                        <span class="badge bg-primary-subtle text-primary rounded-pill">${c}</span>
                    </div>
                    <div class="live-page-bar">
                        <div class="live-page-bar-fill" style="width: ${pct}%;"></div>
                    </div>
                </div>
            `;
        }).join('');
    }

    function renderVisitors(visitors) {
        const tbody = document.getElementById('liveVisitorsBody');
        if (!tbody) return;

        if (!Array.isArray(visitors) || visitors.length === 0) {
            tbody.innerHTML = `
                <tr><td colspan="5" class="text-center py-5 text-muted">
                    <i class="fa-regular fa-user fs-3 mb-2 d-block"></i>
                    ${isAr ? 'لا يوجد مستخدمون أو زوار نشطون مطابقون للفلتر حالياً' : 'No active users or visitors matching the current filter'}
                </td></tr>
            `;
            return;
        }

        tbody.innerHTML = visitors.map(v => {
            const avatarCls = v.channel === 'app' ? 'app' : (v.visitor_type === 'guest' ? 'guest' : 'user');
            return `
                <tr>
                    <td class="px-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="live-user-avatar ${avatarCls}">${escapeHtml(v.initials || 'G')}</span>
                            <div style="min-width: 0;">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="live-pulse-dot" style="width: 7px; height: 7px;"></span>
                                    <strong class="text-main">${escapeHtml(v.display_name || '')}</strong>
                                    ${roleBadgeHtml(v.visitor_type)}
                                </div>
                                <small class="text-muted d-block text-truncate" style="max-width: 210px;">${escapeHtml(v.email || '-')}</small>
                            </div>
                        </div>
                    </td>
                    <td>${channelBadgeHtml(v.channel, v.platform, v.browser)}</td>
                    <td>
                        <strong class="text-main d-block small">${escapeHtml(v.page_label || '/')}</strong>
                        <small class="text-muted font-monospace d-block text-truncate" style="max-width: 240px;" dir="ltr">${escapeHtml(v.current_path || '/')}</small>
                    </td>
                    <td><span class="font-monospace small text-muted">${escapeHtml(v.ip_address || '-')}</span></td>
                    <td class="px-3 text-end">
                        <strong class="text-main d-block small">${escapeHtml(v.last_seen_ago || '-')}</strong>
                        <small class="text-muted">${isAr ? 'المدة:' : 'Duration:'} ${escapeHtml(v.session_duration || '0s')}</small>
                    </td>
                </tr>
            `;
        }).join('');
    }

    async function fetchLiveMonitor(isAuto = false) {
        const icon = document.getElementById('iconRefreshLive');
        if (!isAuto && icon) icon.classList.add('fa-spin');

        const win = document.getElementById('windowFilter')?.value || '5';
        const vType = document.getElementById('visitorTypeFilter')?.value || 'all';
        const q = document.getElementById('liveSearchInput')?.value.trim() || '';

        const params = new URLSearchParams({
            window: win,
            channel: activeChannel,
            visitor_type: vType,
            search: q
        });

        try {
            const res = await fetch(dataUrl + '?' + params.toString(), {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) return;
            const data = await res.json();
            if (!data || !data.success) return;

            const updatedAt = document.getElementById('liveUpdatedAt');
            if (updatedAt) updatedAt.textContent = data.updated_at || '';

            const k = data.kpis || {};
            document.getElementById('kpiTotalOnline').textContent = k.total_online ?? 0;
            document.getElementById('kpiGuestsCount').textContent = k.guests_count ?? 0;
            document.getElementById('kpiWebUsers').textContent = k.web_users_count ?? 0;
            document.getElementById('kpiAppUsers').textContent = k.app_users_count ?? 0;

            const webBreak = document.getElementById('kpiWebBreakdown');
            if (webBreak) {
                webBreak.textContent = isAr
                    ? `عملاء: ${k.web_customers ?? 0} · وكلاء: ${k.web_agents ?? 0} · إدارة: ${k.web_admins ?? 0}`
                    : `Customers: ${k.web_customers ?? 0} · Agents: ${k.web_agents ?? 0} · Admins: ${k.web_admins ?? 0}`;
            }

            const appBreak = document.getElementById('kpiAppBreakdown');
            if (appBreak) {
                appBreak.textContent = `Android: ${k.app_android ?? 0} · iOS: ${k.app_ios ?? 0} · ${isAr ? 'مسجلون:' : 'Auth:'} ${k.app_auth ?? 0}`;
            }

            const dev = (data.charts && data.charts.devices) || {};
            document.getElementById('deviceDesktop').textContent = dev.desktop ?? 0;
            document.getElementById('deviceMobile').textContent = dev.mobile ?? 0;
            document.getElementById('deviceTablet').textContent = dev.tablet ?? 0;

            renderChart((data.charts && data.charts.segments) || {});
            renderTopPages(data.top_pages || [], k.total_online ?? 0);
            renderVisitors(data.visitors || []);
        } catch (err) {
            // Keep UI stable on temporary network error
        } finally {
            if (icon) icon.classList.remove('fa-spin');
        }
    }

    document.querySelectorAll('#channelSegmentTabs [data-channel]').forEach(btn => {
        btn.addEventListener('click', function () {
            activeChannel = this.dataset.channel || 'all';
            document.querySelectorAll('#channelSegmentTabs [data-channel]').forEach(b => b.classList.toggle('active', b === this));
            fetchLiveMonitor(false);
        });
    });

    document.getElementById('windowFilter')?.addEventListener('change', () => fetchLiveMonitor(false));
    document.getElementById('visitorTypeFilter')?.addEventListener('change', () => fetchLiveMonitor(false));
    document.getElementById('btnRefreshLive')?.addEventListener('click', () => fetchLiveMonitor(false));

    document.getElementById('liveSearchInput')?.addEventListener('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => fetchLiveMonitor(false), 280);
    });

    fetchLiveMonitor(false);

    setInterval(() => {
        const autoToggle = document.getElementById('autoRefreshToggle');
        if (!document.hidden && autoToggle && autoToggle.checked) {
            fetchLiveMonitor(true);
        }
    }, 10000);
});
</script>
@endpush
