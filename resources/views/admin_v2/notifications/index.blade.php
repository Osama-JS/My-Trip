@extends('admin_v2.layouts.app')

@section('title', app()->getLocale() == 'ar' ? 'إدارة وتوجيه الإشعارات' : 'Notifications Management')

@push('styles')
<style>
    .notif-hist-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
        padding: 1rem 1.25rem;
        background: var(--bg-card);
        border-bottom: 1px solid var(--border-light);
    }
    .notif-hist-filters {
        display: grid;
        grid-template-columns: minmax(200px, 1.5fr) repeat(2, minmax(135px, 0.85fr)) repeat(2, minmax(130px, 0.8fr)) minmax(95px, 0.55fr);
        gap: 0.65rem;
        padding: 0.9rem 1.25rem;
        background: var(--bg-hover);
        border-bottom: 1px solid var(--border-light);
        align-items: center;
    }
    @media (max-width: 1199px) {
        .notif-hist-filters {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }
    @media (max-width: 640px) {
        .notif-hist-filters {
            grid-template-columns: repeat(1, minmax(0, 1fr));
        }
    }
    .notif-hist-search-wrap {
        position: relative;
    }
    .notif-hist-search-wrap i {
        position: absolute;
        top: 50%;
        inset-inline-start: 0.75rem;
        transform: translateY(-50%);
        color: var(--text-muted);
        font-size: 0.8rem;
        pointer-events: none;
    }
    .notif-hist-search-wrap .form-control {
        padding-inline-start: 2.15rem;
    }
    .notif-hist-table thead th {
        font-size: 0.75rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.02em;
        color: var(--text-muted);
        background: var(--bg-hover);
        border-bottom: 1px solid var(--border-light);
        padding: 0.85rem 1rem;
        white-space: nowrap;
    }
    .notif-hist-table tbody td {
        padding: 0.9rem 1rem;
        border-bottom: 1px solid var(--border-light);
        vertical-align: middle;
    }
    .notif-hist-table tbody tr {
        transition: background-color 0.15s ease;
    }
    .notif-hist-table tbody tr:hover {
        background: var(--bg-hover);
    }
    .notif-hist-table tbody tr.notif-row-unread td:first-child {
        box-shadow: inset 3px 0 0 var(--primary);
    }
    [dir="rtl"] .notif-hist-table tbody tr.notif-row-unread td:first-child {
        box-shadow: inset -3px 0 0 var(--primary);
    }
    .notif-hist-icon {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
    }
    .notif-hist-icon.color-primary { background: rgba(59, 130, 246, 0.12); color: #3b82f6; }
    .notif-hist-icon.color-success { background: rgba(34, 197, 94, 0.12); color: #22c55e; }
    .notif-hist-icon.color-warning { background: rgba(245, 158, 11, 0.14); color: #f59e0b; }
    .notif-hist-icon.color-danger  { background: rgba(239, 68, 68, 0.12); color: #ef4444; }
    .notif-hist-icon.color-info    { background: rgba(6, 182, 212, 0.12); color: #06b6d4; }
    .notif-hist-type-pill {
        font-size: 0.7rem;
        font-weight: 700;
        padding: 0.15rem 0.55rem;
        border-radius: 9999px;
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
    }
    .notif-hist-type-pill.color-primary { background: rgba(59, 130, 246, 0.12); color: #3b82f6; }
    .notif-hist-type-pill.color-success { background: rgba(34, 197, 94, 0.12); color: #16a34a; }
    .notif-hist-type-pill.color-warning { background: rgba(245, 158, 11, 0.14); color: #d97706; }
    .notif-hist-type-pill.color-danger  { background: rgba(239, 68, 68, 0.12); color: #dc2626; }
    .notif-hist-type-pill.color-info    { background: rgba(6, 182, 212, 0.12); color: #0891b2; }
    .notif-hist-snippet {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        font-size: 0.78rem;
        color: var(--text-muted);
        line-height: 1.45;
        max-width: 390px;
    }
    .notif-hist-avatar {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.75rem;
        font-weight: 800;
        flex-shrink: 0;
        background: rgba(59, 130, 246, 0.12);
        color: var(--primary);
    }
    .notif-hist-avatar.broadcast {
        background: rgba(139, 92, 246, 0.14);
        color: #8b5cf6;
    }
    .notif-hist-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.28rem 0.7rem;
        border-radius: 9999px;
        font-size: 0.74rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .notif-hist-status-pill.is-unread {
        background: rgba(59, 130, 246, 0.12);
        color: #2563eb;
    }
    .notif-hist-status-pill.is-read {
        background: var(--bg-input);
        color: var(--text-muted);
        border: 1px solid var(--border-light);
    }
    .notif-hist-status-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: currentColor;
    }
    .notif-hist-action-btn {
        width: 32px;
        height: 32px;
        border-radius: 9px;
        border: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.15s ease, background-color 0.15s ease;
    }
    .notif-hist-action-btn:hover {
        transform: translateY(-1px);
    }
    .notif-hist-action-btn.view {
        background: rgba(59, 130, 246, 0.12);
        color: #3b82f6;
    }
    .notif-hist-action-btn.delete {
        background: rgba(239, 68, 68, 0.12);
        color: #ef4444;
    }
    .notif-hist-empty {
        padding: 3rem 1.5rem;
        text-align: center;
    }
    .notif-hist-empty-icon {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        margin: 0 auto 0.85rem;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--bg-hover);
        color: var(--text-muted);
        font-size: 1.5rem;
    }
    .notif-hist-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
        padding: 0.85rem 1.25rem;
        background: var(--bg-card);
        border-top: 1px solid var(--border-light);
    }
</style>
@endpush

@section('content')
<div class="container-fluid p-0">

    <!-- Header -->
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1" style="font-size: 0.8rem; color: var(--text-muted);">
                <a href="{{ route('admin.dashboard') }}" style="color: inherit; text-decoration: none;">{{ __('Dashboard') }}</a>
                <i class="fas fa-chevron-right text-xs" style="font-size: 0.65rem;"></i>
                <span style="color: var(--text-main); font-weight: 600;">{{ __('Notifications') }}</span>
            </div>
            <h1 style="font-size: 1.4rem; font-weight: 800; color: var(--text-main); margin: 0;">
                <i class="fa-solid fa-bullhorn text-primary me-2"></i> {{ app()->getLocale() == 'ar' ? 'مركز بث وإرسال الإشعارات' : 'Broadcast & Push Notifications' }}
            </h1>
        </div>
    </div>

    <!-- 4 KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="admin-card p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <small class="text-muted d-block mb-1">{{ app()->getLocale() == 'ar' ? 'إجمالي الإشعارات' : 'Total Notifications' }}</small>
                        <h3 style="font-weight: 900; color: var(--text-main); margin: 0;">{{ number_format($stats['total'] ?? 0) }}</h3>
                    </div>
                    <div style="width: 48px; height: 48px; border-radius: 50%; background: rgba(59,130,246,0.1); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
                        <i class="fa-solid fa-bell"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="admin-card p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <small class="text-muted d-block mb-1">{{ app()->getLocale() == 'ar' ? 'إشعارات غير مقروءة' : 'Unread' }}</small>
                        <h3 style="font-weight: 900; color: #f59e0b; margin: 0;">{{ number_format($stats['unread'] ?? 0) }}</h3>
                    </div>
                    <div style="width: 48px; height: 48px; border-radius: 50%; background: rgba(245,158,11,0.1); color: #f59e0b; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
                        <i class="fa-solid fa-envelope"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="admin-card p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <small class="text-muted d-block mb-1">{{ app()->getLocale() == 'ar' ? 'المرسلة اليوم' : 'Sent Today' }}</small>
                        <h3 style="font-weight: 900; color: #22c55e; margin: 0;">{{ number_format($stats['today'] ?? 0) }}</h3>
                    </div>
                    <div style="width: 48px; height: 48px; border-radius: 50%; background: rgba(34,197,94,0.1); color: #22c55e; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
                        <i class="fa-solid fa-paper-plane"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="admin-card p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <small class="text-muted d-block mb-1">{{ app()->getLocale() == 'ar' ? 'مستخدمين برمز FCM' : 'FCM Active Users' }}</small>
                        <h3 style="font-weight: 900; color: #8b5cf6; margin: 0;">
                            {{ number_format($stats['users_with_fcm'] ?? 0) }}
                            <small style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">/ {{ $stats['total_users'] ?? 0 }}</small>
                        </h3>
                    </div>
                    <div style="width: 48px; height: 48px; border-radius: 50%; background: rgba(139,92,246,0.1); color: #8b5cf6; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
                        <i class="fa-solid fa-mobile-screen"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Send Notification Composer -->
    <div class="admin-card p-4 mb-4">
        <h6 style="font-weight: 800; color: var(--text-main); margin-bottom: 1.25rem;">
            <i class="fa-solid fa-paper-plane text-primary me-2"></i> {{ __('Send Notification') }}
        </h6>

        <form id="sendNotificationForm">
            @csrf

            <!-- Target Tabs -->
            <div class="mb-4">
                <label class="form-label font-bold text-sm">{{ __('Send To') }} <span class="text-danger">*</span></label>
                <div class="d-flex gap-2">
                    <button class="btn btn-primary active px-4 font-bold" id="mode-all-btn" type="button" onclick="setTargetMode('all')">
                        <i class="fa-solid fa-globe me-1"></i> {{ __('All Users') }}
                    </button>
                    <button class="btn btn-secondary px-4 font-bold" id="mode-selected-btn" type="button" onclick="setTargetMode('selected')">
                        <i class="fa-solid fa-user-check me-1"></i> {{ __('Select Users') }}
                    </button>
                </div>
                <input type="hidden" name="target" id="targetMode" value="all">
            </div>

            <!-- User Selector Box -->
            <div id="userSelectionBox" class="mb-4 p-3 rounded-3" style="display: none; background: var(--bg-body); border: 1px solid var(--border-light);">
                <label class="form-label font-bold text-sm">{{ __('Search Users') }}</label>
                <div class="position-relative">
                    <input type="text" id="userSearchInput" class="form-control" placeholder="{{ __('Search by name, email or phone...') }}" autocomplete="off">
                    <div id="searchResultsDropdown" class="position-absolute w-100 mt-1 shadow rounded-3 border" style="display: none; background: var(--bg-card); z-index: 1050; max-height: 220px; overflow-y: auto;"></div>
                </div>
                <div id="selectedUsersContainer" class="d-flex flex-wrap gap-2 mt-2"></div>
                <small class="text-muted d-block mt-1" id="selectedCount"></small>
            </div>

            <!-- Notification Type -->
            <div class="mb-3">
                <label class="form-label font-bold text-sm">{{ __('Notification Type') }}</label>
                <select name="type" class="form-select" id="notifType">
                    <option value="general">{{ __('General') }} 📢</option>
                    <option value="promotion">{{ __('Promotion') }} 🎁</option>
                    <option value="new_trip">{{ __('New Trip') }} ✈️</option>
                    <option value="booking_reminder">{{ __('Booking Reminder') }} ⏰</option>
                    <option value="favorite_trip_update">{{ __('Favorite Trip Update') }} ⭐</option>
                </select>
            </div>

            <!-- Title -->
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label font-bold text-sm">{{ __('Title (Arabic)') }} <span class="text-danger">*</span></label>
                    <input type="text" name="title_ar" class="form-control" maxlength="255" placeholder="عنوان الإشعار بالعربية" required dir="rtl">
                    <div class="text-muted small mt-1"><span class="title-ar-count">0</span>/255</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label font-bold text-sm">{{ __('Title (English)') }} <span class="text-danger">*</span></label>
                    <input type="text" name="title_en" class="form-control" maxlength="255" placeholder="Notification title in English" required dir="ltr">
                    <div class="text-muted small mt-1"><span class="title-en-count">0</span>/255</div>
                </div>
            </div>

            <!-- Body -->
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label font-bold text-sm">{{ __('Body (Arabic)') }} <span class="text-danger">*</span></label>
                    <textarea name="body_ar" class="form-control" rows="3" maxlength="1000" placeholder="نص وتفاصيل الإشعار بالعربية" required dir="rtl"></textarea>
                    <div class="text-muted small mt-1"><span class="body-ar-count">0</span>/1000</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label font-bold text-sm">{{ __('Body (English)') }} <span class="text-danger">*</span></label>
                    <textarea name="body_en" class="form-control" rows="3" maxlength="1000" placeholder="Notification body and content in English" required dir="ltr"></textarea>
                    <div class="text-muted small mt-1"><span class="body-en-count">0</span>/1000</div>
                </div>
            </div>

            <!-- Live Preview -->
            <div class="mb-4">
                <label class="form-label font-bold text-sm text-muted"><i class="fa-solid fa-eye me-1"></i> {{ __('Preview') }}</label>
                <div class="p-3 rounded-3 d-flex align-items-start gap-3" style="background: var(--bg-body); border: 1px solid var(--border-light);">
                    <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(59,130,246,0.1); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0;">
                        <i class="fa-solid fa-bell"></i>
                    </div>
                    <div>
                        <strong id="previewTitle" style="color: var(--text-main); font-size: 0.95rem;">{{ __('Notification Title') }}</strong>
                        <p class="mb-0 mt-1 small" id="previewBody" style="color: var(--text-muted);">{{ __('Notification body text...') }}</p>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <button type="reset" class="btn btn-secondary px-4">{{ __('Reset') }}</button>
                <button type="submit" class="btn btn-primary px-5 font-bold" id="sendBtn" style="background: var(--primary); border: none;">
                    <i class="fa-solid fa-paper-plane me-1"></i> {{ __('Send Notification') }}
                </button>
            </div>
        </form>
    </div>

    <!-- Notification History Card -->
    <div class="admin-card p-0 mb-4" style="overflow: hidden;">
        <div class="notif-hist-toolbar">
            <div class="d-flex align-items-center gap-2">
                <span style="width: 34px; height: 34px; border-radius: 10px; background: rgba(59,130,246,0.12); color: var(--primary); display: inline-flex; align-items: center; justify-content: center;">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </span>
                <div>
                    <h6 class="mb-0" style="font-weight: 800; color: var(--text-main);">{{ __('Notification History') }}</h6>
                    <small class="text-muted" style="font-size: 0.74rem;">{{ app()->getLocale() == 'ar' ? 'سجل الإشعارات المرسلة وحالة قراءتها' : 'Sent notifications archive & read status' }}</small>
                </div>
                <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-1 font-bold ms-1" id="historyTotalBadge">0</span>
            </div>

            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 font-bold" id="btnResetHistoryFilters">
                    <i class="fa-solid fa-rotate-left me-1"></i> {{ __('Reset') }}
                </button>
                <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 font-bold" id="btnRefreshHistory" style="background: var(--primary); border: none;">
                    <i class="fa-solid fa-arrows-rotate me-1" id="iconRefreshHistory"></i> {{ __('Refresh') }}
                </button>
            </div>
        </div>

        <div class="notif-hist-filters">
            <div class="notif-hist-search-wrap">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="filterSearch" class="form-control form-control-sm" placeholder="{{ app()->getLocale() == 'ar' ? 'بحث في العنوان، المحتوى، أو المستخدم...' : 'Search title, content, or user...' }}">
            </div>

            <select id="filterType" class="form-select form-select-sm no-select2">
                <option value="">{{ __('All Types') }}</option>
                <option value="general">{{ __('General') }}</option>
                <option value="promotion">{{ __('Promotion') }}</option>
                <option value="new_trip">{{ __('New Trip') }}</option>
                <option value="payment_success">{{ __('Payment Success') }}</option>
                <option value="payment_failed">{{ __('Payment Failed') }}</option>
                <option value="booking_confirmed">{{ __('Booking Confirmed') }}</option>
                <option value="booking_cancelled">{{ __('Booking Cancelled') }}</option>
                <option value="booking_reminder">{{ __('Booking Reminder') }}</option>
                <option value="favorite_trip_update">{{ __('Favorite Update') }}</option>
                <option value="support_reply">{{ __('Support Reply') }}</option>
            </select>

            <select id="filterStatus" class="form-select form-select-sm no-select2">
                <option value="">{{ __('All Statuses') }}</option>
                <option value="unread">{{ __('Unread') }}</option>
                <option value="read">{{ __('Read') }}</option>
            </select>

            <input type="date" id="filterFromDate" class="form-control form-control-sm" title="{{ __('From Date') }}">
            <input type="date" id="filterToDate" class="form-control form-control-sm" title="{{ __('To Date') }}">

            <select id="filterPerPage" class="form-select form-select-sm no-select2" title="{{ __('Rows per page') }}">
                <option value="10">10</option>
                <option value="15" selected>15</option>
                <option value="25">25</option>
                <option value="50">50</option>
            </select>
        </div>

        <div class="table-responsive">
            <table class="table notif-hist-table align-middle mb-0" id="historyTable" style="width: 100%; font-size: 0.85rem;">
                <thead>
                    <tr>
                        <th style="min-width: 280px;">{{ __('Notification') }}</th>
                        <th style="min-width: 190px;">{{ __('Recipient') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th style="min-width: 135px;">{{ __('Date') }}</th>
                        <th class="text-end" style="width: 110px;">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody id="historyBody">
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">
                            <i class="fa-solid fa-spinner fa-spin me-2"></i>{{ __('Loading...') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="notif-hist-footer">
            <div class="small text-muted fw-semibold" id="historyRangeInfo"></div>
            <div id="historyPagination"></div>
        </div>
    </div>
</div>

<!-- Notification Detail Modal -->
<div class="modal fade" id="notifDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background: var(--bg-card); border-radius: var(--radius-lg); border: 1px solid var(--border-color);">
            <div class="modal-header border-bottom" style="border-color: var(--border-light) !important;">
                <h5 class="modal-title font-bold text-main" style="font-size: 1rem;">
                    <i class="fa-solid fa-bell text-primary me-2"></i> {{ __('Notification Details') }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                    <span class="notif-hist-type-pill color-primary" id="detailNotifType">-</span>
                    <span class="notif-hist-status-pill is-read" id="detailNotifStatus">-</span>
                </div>
                <h6 class="fw-bold mb-2" style="color: var(--text-main);" id="detailNotifTitle">-</h6>
                <div class="p-3 rounded-3 mb-3 small" style="background: var(--bg-body); border: 1px solid var(--border-light); color: var(--text-main); white-space: pre-wrap; line-height: 1.6;" id="detailNotifBody">-</div>
                <div class="d-flex justify-content-between flex-wrap gap-2 small text-muted pt-2 border-top" style="border-color: var(--border-light) !important;">
                    <span><i class="fa-regular fa-user me-1"></i> <strong id="detailNotifRecipient">-</strong></span>
                    <span><i class="fa-regular fa-clock me-1"></i> <span id="detailNotifDate">-</span></span>
                </div>
            </div>
            <div class="modal-footer border-top" style="border-color: var(--border-light) !important;">
                <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">{{ __('Close') }}</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let selectedUsers = {};
    let searchTimeout = null;
    let historySearchTimeout = null;
    let currentPage = 1;
    let historyItemsMap = {};

    function escapeHtml(value) {
        if (value === null || value === undefined) return '';
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function setTargetMode(mode) {
        $('#targetMode').val(mode);
        if (mode === 'all') {
            $('#mode-all-btn').removeClass('btn-secondary').addClass('btn-primary active');
            $('#mode-selected-btn').removeClass('btn-primary active').addClass('btn-secondary');
            $('#userSelectionBox').slideUp(200);
        } else {
            $('#mode-selected-btn').removeClass('btn-secondary').addClass('btn-primary active');
            $('#mode-all-btn').removeClass('btn-primary active').addClass('btn-secondary');
            $('#userSelectionBox').slideDown(200);
        }
    }

    $(document).ready(function() {
        loadHistory(1);

        $('#filterSearch').on('input', function() {
            clearTimeout(historySearchTimeout);
            historySearchTimeout = setTimeout(() => loadHistory(1), 300);
        });

        $('#filterType, #filterStatus, #filterFromDate, #filterToDate, #filterPerPage').on('change', function() {
            loadHistory(1);
        });

        $('#btnRefreshHistory').on('click', function() {
            loadHistory(currentPage);
        });

        $('#btnResetHistoryFilters').on('click', function() {
            $('#filterSearch').val('');
            $('#filterType').val('');
            $('#filterStatus').val('');
            $('#filterFromDate').val('');
            $('#filterToDate').val('');
            $('#filterPerPage').val('15');
            loadHistory(1);
        });

        $('#userSearchInput').on('input', function() {
            const query = $(this).val().trim();
            clearTimeout(searchTimeout);

            if (query.length < 2) {
                $('#searchResultsDropdown').hide();
                return;
            }

            searchTimeout = setTimeout(() => {
                $.get("{{ route('admin.notifications.search-users') }}", { q: query }, function(users) {
                    const dropdown = $('#searchResultsDropdown');
                    dropdown.empty();

                    if (!users || users.length === 0) {
                        dropdown.append(`<div class="p-3 text-muted text-center">${"{{ __('No users found') }}"}</div>`);
                    } else {
                        users.forEach(user => {
                            if (!selectedUsers[user.id]) {
                                const fcmBadge = user.has_fcm
                                    ? '<span class="badge bg-success" style="font-size:0.65rem;">FCM ✓</span>'
                                    : '<span class="badge bg-secondary" style="font-size:0.65rem;">No FCM</span>';
                                dropdown.append(`
                                    <div class="p-2 border-bottom d-flex justify-content-between align-items-center" style="cursor: pointer;" onclick="addUser(${user.id}, '${(user.first_name || user.name || '').replace(/'/g, "\\'")}', ${user.has_fcm})">
                                        <div>
                                            <div class="font-bold text-main">${user.first_name || user.name} ${fcmBadge}</div>
                                            <small class="text-muted">${user.email} · ${user.phone || '-'}</small>
                                        </div>
                                        <i class="fa-solid fa-plus text-primary"></i>
                                    </div>
                                `);
                            }
                        });
                    }
                    dropdown.show();
                });
            }, 300);
        });

        $(document).on('click', function(e) {
            if (!$(e.target).closest('#userSearchInput, #searchResultsDropdown').length) {
                $('#searchResultsDropdown').hide();
            }
        });

        $('input[name="title_ar"]').on('input', function() {
            $('.title-ar-count').text($(this).val().length);
            updatePreview();
        });
        $('input[name="title_en"]').on('input', function() {
            $('.title-en-count').text($(this).val().length);
            updatePreview();
        });
        $('textarea[name="body_ar"]').on('input', function() {
            $('.body-ar-count').text($(this).val().length);
            updatePreview();
        });
        $('textarea[name="body_en"]').on('input', function() {
            $('.body-en-count').text($(this).val().length);
            updatePreview();
        });

        $('#sendNotificationForm').on('submit', function(e) {
            e.preventDefault();
            const target = $('#targetMode').val();
            if (target === 'selected' && Object.keys(selectedUsers).length === 0) {
                if (window.Notify) Notify.error('{{ __("Please select at least one user") }}');
                else Swal.fire('{{ __("Error") }}', '{{ __("Please select at least one user") }}', 'error');
                return;
            }

            const formData = $(this).serializeArray();
            if (target === 'selected') {
                Object.keys(selectedUsers).forEach(id => {
                    formData.push({ name: 'user_ids[]', value: id });
                });
            }

            const targetText = target === 'all'
                ? '{{ __("all users") }}'
                : Object.keys(selectedUsers).length + ' {{ __("selected users") }}';

            Swal.fire({
                title: '{{ __("Confirm Send") }}',
                html: `{{ __("Send this notification to") }} <strong>${targetText}</strong>?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: '{{ __("Yes, Send it!") }}',
                cancelButtonText: '{{ __("Cancel") }}'
            }).then((result) => {
                if (result.isConfirmed || result.value) {
                    const btn = $('#sendBtn');
                    const origHtml = btn.html();
                    btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i> {{ __("Sending...") }}');

                    $.ajax({
                        url: "{{ route('admin.notifications.send') }}",
                        method: 'POST',
                        data: $.param(formData),
                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        success: function(response) {
                            if (response.success) {
                                if (window.Notify) Notify.success(response.message);
                                else Swal.fire('{{ __("Success") }}', response.message, 'success');

                                $('#sendNotificationForm')[0].reset();
                                selectedUsers = {};
                                $('#selectedUsersContainer').empty();
                                $('#selectedCount').text('');
                                updatePreview();
                                loadHistory(1);
                            } else {
                                if (window.Notify) Notify.error(response.message || 'Error occurred');
                                else Swal.fire('{{ __("Error") }}', response.message || 'Error', 'error');
                            }
                        },
                        error: function(xhr) {
                            let msg = xhr.responseJSON?.message || 'Error occurred';
                            if (window.Notify) Notify.error(msg);
                            else Swal.fire('{{ __("Error") }}', msg, 'error');
                        },
                        complete: function() {
                            btn.prop('disabled', false).html(origHtml);
                        }
                    });
                }
            });
        });
    });

    function addUser(id, name, hasFcm) {
        if (selectedUsers[id]) return;
        selectedUsers[id] = { name, hasFcm };
        const dot = hasFcm ? 'bg-success' : 'bg-danger';
        const chip = `
            <span class="badge py-2 px-3 rounded-pill d-inline-flex align-items-center gap-2" style="background: var(--bg-card); color: var(--text-main); border: 1px solid var(--border-light);" data-user-id="${id}">
                <span style="width: 8px; height: 8px; border-radius: 50%;" class="${dot}"></span>
                ${name}
                <i class="fa-solid fa-xmark text-danger" style="cursor: pointer;" onclick="removeUser(${id})"></i>
            </span>
        `;
        $('#selectedUsersContainer').append(chip);
        $('#searchResultsDropdown').hide();
        $('#userSearchInput').val('').focus();
        updateSelectedCount();
    }

    function removeUser(id) {
        delete selectedUsers[id];
        $(`.badge[data-user-id="${id}"]`).remove();
        updateSelectedCount();
    }

    function updateSelectedCount() {
        const count = Object.keys(selectedUsers).length;
        const noFcm = Object.values(selectedUsers).filter(u => !u.hasFcm).length;
        let text = count + ' {{ __("user(s) selected") }}';
        if (noFcm > 0) text += ` (${noFcm} {{ __("without FCM token") }})`;
        $('#selectedCount').html(count > 0 ? text : '');
    }

    function updatePreview() {
        const titleAr = $('input[name="title_ar"]').val() || '{{ __("Notification Title") }}';
        const bodyAr = $('textarea[name="body_ar"]').val() || '{{ __("Notification body text...") }}';
        $('#previewTitle').text(titleAr);
        $('#previewBody').text(bodyAr);
    }

    function loadHistory(page = 1) {
        currentPage = page;
        const params = {
            page: page,
            search: $('#filterSearch').val().trim(),
            type: $('#filterType').val(),
            status: $('#filterStatus').val(),
            from_date: $('#filterFromDate').val(),
            to_date: $('#filterToDate').val(),
            per_page: $('#filterPerPage').val() || 15,
        };

        const refreshIcon = $('#iconRefreshHistory');
        refreshIcon.addClass('fa-spin');

        $('#historyBody').html(`
            <tr><td colspan="5" class="text-center text-muted py-5">
                <i class="fa-solid fa-spinner fa-spin me-2"></i>{{ __('Loading...') }}
            </td></tr>
        `);

        $.get("{{ route('admin.notifications.data') }}", params, function(response) {
            refreshIcon.removeClass('fa-spin');
            const tbody = $('#historyBody');
            tbody.empty();
            historyItemsMap = {};

            const pg = response.pagination || {};
            $('#historyTotalBadge').text(pg.total ?? 0);

            if (!response.data || response.data.length === 0) {
                tbody.html(`
                    <tr><td colspan="5" class="p-0 border-0">
                        <div class="notif-hist-empty">
                            <div class="notif-hist-empty-icon">
                                <i class="fa-regular fa-bell-slash"></i>
                            </div>
                            <h6 class="fw-bold mb-1" style="color: var(--text-main);">{{ __('No notifications found') }}</h6>
                            <p class="small text-muted mb-3">{{ app()->getLocale() == 'ar' ? 'جرب تعديل الفلاتر أو إرسال إشعار جديد من النموذج أعلاه.' : 'Try adjusting filters or send a new notification above.' }}</p>
                        </div>
                    </td></tr>
                `);
                $('#historyRangeInfo').text('');
                $('#historyPagination').empty();
                return;
            }

            response.data.forEach(n => {
                historyItemsMap[n.id] = n;
                const safeColor = escapeHtml(n.color_class || 'primary');
                const safeIcon = escapeHtml(n.icon_class || 'fa-solid fa-bell');
                const rowClass = n.is_read ? '' : 'notif-row-unread';

                const statusPill = n.is_read
                    ? `<span class="notif-hist-status-pill is-read"><span class="notif-hist-status-dot"></span>{{ __("Read") }}</span>`
                    : `<span class="notif-hist-status-pill is-unread"><span class="notif-hist-status-dot"></span>{{ __("Unread") }}</span>`;

                const avatarHtml = n.is_broadcast
                    ? `<span class="notif-hist-avatar broadcast"><i class="fa-solid fa-globe"></i></span>`
                    : `<span class="notif-hist-avatar">${escapeHtml(n.user_initials || 'U')}</span>`;

                tbody.append(`
                    <tr class="${rowClass}">
                        <td>
                            <div class="d-flex align-items-start gap-3">
                                <div class="notif-hist-icon color-${safeColor}">
                                    <i class="${safeIcon}"></i>
                                </div>
                                <div style="min-width: 0;">
                                    <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                        <span class="notif-hist-type-pill color-${safeColor}">${escapeHtml(n.type_label)}</span>
                                        <strong style="color: var(--text-main); font-size: 0.88rem;">${escapeHtml(n.title)}</strong>
                                    </div>
                                    <div class="notif-hist-snippet">${escapeHtml(n.content)}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                ${avatarHtml}
                                <div style="min-width: 0;">
                                    <div style="font-weight: 700; color: var(--text-main); font-size: 0.83rem;">${escapeHtml(n.user_name)}</div>
                                    <small class="text-muted d-block text-truncate" style="max-width: 170px;">${escapeHtml(n.user_email)}</small>
                                </div>
                            </div>
                        </td>
                        <td>${statusPill}</td>
                        <td>
                            <div style="font-weight: 700; color: var(--text-main); font-size: 0.82rem;">${escapeHtml(n.time_ago)}</div>
                            <small class="text-muted">${escapeHtml(n.created_at)}</small>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex align-items-center gap-1">
                                <button type="button" class="notif-hist-action-btn view" onclick="viewNotificationDetail(${Number(n.id)})" title="{{ __('View') }}">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                                <button type="button" class="notif-hist-action-btn delete" onclick="deleteNotification(${Number(n.id)})" title="{{ __('Delete') }}">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `);
            });

            const from = pg.from ?? 0;
            const to = pg.to ?? 0;
            const total = pg.total ?? 0;
            $('#historyRangeInfo').text(`{{ app()->getLocale() == 'ar' ? 'عرض' : 'Showing' }} ${from}–${to} {{ app()->getLocale() == 'ar' ? 'من أصل' : 'of' }} ${total}`);

            renderPagination(pg);
        }).fail(function() {
            refreshIcon.removeClass('fa-spin');
            $('#historyBody').html(`
                <tr><td colspan="5" class="text-center text-danger py-4">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ __('Failed to load notification history.') }}
                </td></tr>
            `);
        });
    }

    function viewNotificationDetail(id) {
        const item = historyItemsMap[id];
        if (!item) return;

        const color = item.color_class || 'primary';
        const typeEl = document.getElementById('detailNotifType');
        if (typeEl) {
            typeEl.className = 'notif-hist-type-pill color-' + color;
            typeEl.textContent = item.type_label || '-';
        }

        const statusEl = document.getElementById('detailNotifStatus');
        if (statusEl) {
            statusEl.className = 'notif-hist-status-pill ' + (item.is_read ? 'is-read' : 'is-unread');
            statusEl.innerHTML = `<span class="notif-hist-status-dot"></span>${item.is_read ? '{{ __("Read") }}' : '{{ __("Unread") }}'}`;
        }

        document.getElementById('detailNotifTitle').textContent = item.title || '-';
        document.getElementById('detailNotifBody').textContent = item.full_content || item.content || '-';
        document.getElementById('detailNotifRecipient').textContent = item.user_name + (item.user_email && item.user_email !== '-' ? ' (' + item.user_email + ')' : '');
        document.getElementById('detailNotifDate').textContent = (item.created_at || '-') + (item.time_ago ? ' · ' + item.time_ago : '');

        const modalEl = document.getElementById('notifDetailModal');
        if (window.bootstrap && modalEl) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        } else {
            $('#notifDetailModal').modal('show');
        }
    }

    function renderPagination(pagination) {
        const container = $('#historyPagination');
        container.empty();
        if (!pagination || pagination.last_page <= 1) return;

        let html = '<nav><ul class="pagination pagination-sm mb-0">';
        html += `<li class="page-item ${pagination.current_page === 1 ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0)" onclick="loadHistory(${pagination.current_page - 1})">«</a>
        </li>`;

        for (let i = 1; i <= pagination.last_page; i++) {
            if (i === 1 || i === pagination.last_page || Math.abs(i - pagination.current_page) <= 2) {
                html += `<li class="page-item ${i === pagination.current_page ? 'active' : ''}">
                    <a class="page-link" href="javascript:void(0)" onclick="loadHistory(${i})">${i}</a>
                </li>`;
            } else if (Math.abs(i - pagination.current_page) === 3) {
                html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
            }
        }

        html += `<li class="page-item ${pagination.current_page === pagination.last_page ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0)" onclick="loadHistory(${pagination.current_page + 1})">»</a>
        </li>`;
        html += '</ul></nav>';
        container.html(html);
    }

    function deleteNotification(id) {
        Swal.fire({
            title: '{{ __("Are you sure?") }}',
            text: '{{ __("This notification will be deleted.") }}',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: '{{ __("Yes, delete it!") }}',
            cancelButtonText: '{{ __("Cancel") }}'
        }).then((result) => {
            if (result.isConfirmed || result.value) {
                $.ajax({
                    url: "{{ route('admin.notifications.destroy', ':id') }}".replace(':id', id),
                    method: 'POST',
                    data: { _token: '{{ csrf_token() }}', _method: 'DELETE' },
                    success: function(response) {
                        if (response.success) {
                            if (window.Notify) Notify.success(response.message);
                            loadHistory(currentPage);
                        } else if (window.Notify) {
                            Notify.error(response.message || '{{ __("Failed to delete notification.") }}');
                        }
                    },
                    error: function() {
                        if (window.Notify) Notify.error('{{ __("Failed to delete notification.") }}');
                    }
                });
            }
        });
    }
</script>
@endpush
