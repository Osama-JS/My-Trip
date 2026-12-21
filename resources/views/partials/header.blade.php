{{-- Header start --}}
<style>
/* Smart Search Premium Styles - Global Unified Search */
.header .search-area {
    position: relative;
    max-width: 500px !important;
}
.header-results-container {
    position: absolute !important;
    top: 100% !important;
    width: min(450px, calc(100vw - 24px)) !important;
    background: #ffffff !important;
    border-radius: 16px !important;
    box-shadow: 0 20px 60px rgba(0,0,0,0.18) !important;
    margin-top: 12px !important;
    z-index: 2000000 !important;
    border: 1px solid #e2e8f0 !important;
    max-height: 550px !important;
    overflow-y: auto !important;
    display: none;
    padding: 0 !important;
    scrollbar-width: thin;
}
[dir="rtl"] .header-results-container {
    right: 0 !important;
    left: auto !important;
    direction: rtl !important;
    text-align: right !important;
}
[dir="ltr"] .header-results-container {
    left: 0 !important;
    right: auto !important;
    direction: ltr !important;
    text-align: left !important;
}
.header-results-container.show {
    display: block !important;
    animation: premiumSlideDown 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}
@keyframes premiumSlideDown {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.search-section {
    padding: 10px 0;
}
.search-section:not(:last-child) {
    border-bottom: 1px solid #f1f5f9;
}
.search-header {
    font-size: 11px !important;
    text-transform: uppercase !important;
    color: #94a3b8 !important;
    font-weight: 800 !important;
    padding: 12px 20px 8px !important;
    letter-spacing: 0.5px;
    display: flex;
    align-items: center;
    gap: 8px;
}
.search-header i {
    font-size: 10px;
}

.header-search-item {
    display: flex !important;
    align-items: center !important;
    padding: 12px 20px !important;
    text-decoration: none !important;
    color: #1e293b !important;
    transition: all 0.2s ease !important;
    width: 100% !important;
    box-sizing: border-box !important;
}
.header-search-item:hover, .header-search-item.active {
    background: #f0f4f8 !important;
    color: #041741 !important;
}
.header-search-item .icon-wrapper {
    width: 40px !important;
    height: 40px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    font-size: 16px !important;
    color: #041741 !important;
    background: #e6ecf5 !important;
    border-radius: 12px !important;
    flex-shrink: 0 !important;
    transition: all 0.2s;
}
[dir="rtl"] .header-search-item .icon-wrapper {
    margin-left: 15px !important;
    margin-right: 0 !important;
}
[dir="ltr"] .header-search-item .icon-wrapper {
    margin-right: 15px !important;
    margin-left: 0 !important;
}
.header-search-item:hover .icon-wrapper, .header-search-item.active .icon-wrapper {
    background: #041741 !important;
    color: #fff !important;
    transform: scale(1.05);
}
.header-search-item .item-content {
    flex: 1 !important;
    display: flex !important;
    flex-direction: column !important;
    min-width: 0 !important;
}
.header-search-item .item-title {
    font-weight: 700 !important;
    font-size: 14px !important;
    line-height: 1.4 !important;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.header-search-item .item-meta {
    font-size: 11px !important;
    color: #64748b !important;
    margin-top: 2px !important;
}
.header-search-item .badge-status {
    font-size: 10px;
    padding: 3px 8px;
    border-radius: 6px;
    background: #f1f5f9;
    color: #475569;
    font-weight: 600;
}
[dir="rtl"] .header-search-item .badge-status {
    margin-right: auto !important;
    margin-left: 0 !important;
}
[dir="ltr"] .header-search-item .badge-status {
    margin-left: auto !important;
    margin-right: 0 !important;
}

/* Spinner */
.search-loader {
    padding: 20px;
    text-align: center;
    color: #041741;
}

/* Language Switcher */
.lang-switcher-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 42px;
    height: 42px;
    background: #f8fafc;
    border-radius: 12px;
    color: #041741 !important;
    transition: all 0.2s;
}
.lang-switcher-btn:hover {
    background: #fff;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    transform: translateY(-2px);
}

/* Glassmorphism Header */
.header {
    background: rgba(255, 255, 255, 0.85) !important;
    backdrop-filter: blur(12px) !important;
    -webkit-backdrop-filter: blur(12px) !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.3) !important;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03) !important;
}

/* Notification Pulse Animation */
@keyframes premiumPulse {
    0% { box-shadow: 0 0 0 0 rgba(4, 23, 65, 0.7); }
    70% { box-shadow: 0 0 0 6px rgba(4, 23, 65, 0); }
    100% { box-shadow: 0 0 0 0 rgba(4, 23, 65, 0); }
}
.pulse-badge {
    animation: premiumPulse 2s infinite;
}

/* Profile Dropdown Improvements */
.header-profile .nav-link {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 5px 10px;
    border-radius: 30px;
    background: #f8fafc;
    transition: all 0.3s ease;
}
.header-profile .nav-link:hover {
    background: #e2e8f0;
}
.header-profile .profile-name {
    font-size: 14px;
    font-weight: 600;
    color: #1e293b;
    margin: 0;
}
.header-profile .profile-role {
    font-size: 11px;
    color: #64748b;
    margin: 0;
}
.header-profile img {
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #fff;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

/* ═══════════════════════════════════════════
   HEADER MOBILE & TABLET RESPONSIVENESS
   (Fixes RTL double-padding & overflow)
   ═══════════════════════════════════════════ */
.header-v2-btn {
    background: linear-gradient(135deg, #6366f1 0%, #4338ca 100%);
    border: none;
    font-size: 12px;
    font-weight: 700;
    height: 34px;
    text-decoration: none;
    white-space: nowrap;
}

.mobile-search-toggle-btn {
    display: none;
}

.mobile-search-close-btn {
    display: none;
    border: none;
    background: transparent;
    color: #64748b;
    padding: 0 6px;
    cursor: pointer;
}

@media (max-width: 991.98px) {
    /* Clear the 5rem nav-header ONCE (overrides broken RTL 21.563rem / double padding) */
    .header,
    [direction="rtl"] .header,
    [direction="rtl"][data-layout="horizontal"] .header,
    [direction="rtl"][data-sidebar-style="compact"] .header,
    [direction="rtl"][data-sidebar-style="modern"] .header {
        padding-left: 5rem !important;
        padding-right: 0 !important;
    }

    [dir="rtl"] .header,
    [direction="rtl"] .header,
    [dir="rtl"][data-layout="horizontal"] .header {
        padding-right: 5rem !important;
        padding-left: 0 !important;
    }

    .header .header-content,
    [direction="rtl"] .header .header-content,
    [direction="rtl"][data-layout="horizontal"] .header .header-content,
    [direction="rtl"][data-sidebar-style="overlay"] .header .header-content {
        padding-left: 12px !important;
        padding-right: 12px !important;
    }

    .header .navbar,
    .header .collapse.navbar-collapse {
        display: flex !important;
        flex-wrap: nowrap !important;
        align-items: center !important;
        gap: 8px;
        min-width: 0;
    }

    .header .header-left {
        min-width: 0;
        flex: 1 1 auto;
        overflow: hidden;
    }

    .header .header-left .dashboard_bar {
        font-size: 1rem !important;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 100%;
    }

    .header-right,
    [direction="rtl"] .header-right {
        display: flex !important;
        align-items: center !important;
        gap: 6px !important;
        margin: 0 !important;
        padding: 0 !important;
        flex-shrink: 0 !important;
    }

    .header-right > li,
    .header-right > li:not(:first-child),
    [direction="rtl"] .header-right > li:not(:first-child) {
        padding-left: 0 !important;
        padding-right: 0 !important;
        margin-left: 0 !important;
        margin-right: 0 !important;
    }

    .header .search-area {
        max-width: 240px !important;
        min-width: 0 !important;
    }

    .header-v2-btn {
        padding-left: 10px !important;
        padding-right: 10px !important;
        height: 34px !important;
    }

    .lang-switcher-btn {
        width: 36px !important;
        height: 36px !important;
        border-radius: 10px !important;
    }

    .header-profile .nav-link {
        padding: 3px !important;
        gap: 0 !important;
        background: transparent !important;
    }
}

@media (max-width: 767.98px) {
    /* Hide long title on phones to avoid crushing controls; pages already have .page-titles */
    .header .header-left {
        display: none !important;
    }

    .header .collapse.navbar-collapse {
        justify-content: flex-end !important;
    }

    .mobile-search-toggle-btn {
        display: flex !important;
    }

    /* Collapse desktop inline search bar into a clean floating dropdown bar under header */
    .header .header-search-wrap {
        display: none !important;
    }

    .header.mobile-search-open .header-search-wrap {
        display: flex !important;
        position: fixed !important;
        top: 68px !important;
        left: 0 !important;
        right: 0 !important;
        width: 100% !important;
        padding: 10px 12px !important;
        background: rgba(255, 255, 255, 0.98) !important;
        backdrop-filter: blur(12px) !important;
        box-shadow: 0 10px 30px rgba(4, 23, 65, 0.12) !important;
        border-bottom: 1px solid #e2e8f0 !important;
        z-index: 1045 !important;
    }

    .header.mobile-search-open .header-search-wrap .search-area {
        width: 100% !important;
        max-width: 100% !important;
    }

    .header.mobile-search-open .mobile-search-close-btn {
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
    }

    .header-results-container,
    [dir="rtl"] .header-results-container,
    [dir="ltr"] .header-results-container {
        position: fixed !important;
        top: 126px !important;
        left: 12px !important;
        right: 12px !important;
        width: auto !important;
        max-width: none !important;
        max-height: calc(100vh - 144px) !important;
        margin-top: 0 !important;
    }

    .header-right,
    [direction="rtl"] .header-right {
        width: 100%;
        justify-content: flex-end !important;
    }
}

@media (max-width: 575.98px) {
    .header .header-content,
    [direction="rtl"] .header .header-content {
        padding-left: 8px !important;
        padding-right: 8px !important;
    }

    .header-right,
    [direction="rtl"] .header-right {
        gap: 4px !important;
    }

    .lang-switcher-btn {
        width: 34px !important;
        height: 34px !important;
        font-size: 13px !important;
    }

    .header-v2-btn {
        height: 32px !important;
        padding-left: 8px !important;
        padding-right: 8px !important;
        font-size: 11px !important;
    }

    .header-profile img {
        width: 32px !important;
        height: 32px !important;
    }
}
</style>

<div class="header">
    <div class="header-content">
        <nav class="navbar navbar-expand">
            <div class="collapse navbar-collapse justify-content-between">
                <div class="header-left">
                    <div class="dashboard_bar">
                        @yield('page-title', 'Dashboard')
                    </div>
                </div>
                
                {{-- Smart Global Search --}}
                <div class="nav-item d-flex align-items-center header-search-wrap">
                    <div class="input-group search-area">
                        <input type="text" id="admin-menu-search" class="form-control" placeholder="{{ __('Search for bookings, users, or menus...') }}" autocomplete="off">
                        <span class="input-group-text">
                            <i id="search-spinner" class="fas fa-circle-notch fa-spin d-none me-2 text-primary"></i>
                            <span class="badge badge-sm light border text-muted d-none d-lg-inline me-2" style="font-size: 10px;">Ctrl + K</span>
                            <a href="javascript:void(0)" class="d-none d-md-inline"><i class="flaticon-381-search-2"></i></a>
                            <button type="button" id="mobile-search-close" class="mobile-search-close-btn" aria-label="{{ __('Close') }}">
                                <i class="fas fa-times"></i>
                            </button>
                        </span>
                        
                        <div id="search-results-dropdown" class="header-results-container"></div>
                    </div>
                </div>

                <ul class="navbar-nav header-right">
                    <li class="nav-item d-flex align-items-center d-md-none">
                        <button type="button" id="mobile-search-toggle" class="nav-link lang-switcher-btn mobile-search-toggle-btn border-0" aria-label="{{ __('Search') }}">
                            <i class="fas fa-search"></i>
                        </button>
                    </li>

                    <li class="nav-item d-flex align-items-center me-xl-2">
                        <a href="{{ route('admin.switch-version', 'v2') }}" class="btn btn-sm text-white rounded-pill px-3 shadow-sm d-flex align-items-center gap-1 gap-xl-2 header-v2-btn" title="{{ app()->getLocale() == 'ar' ? 'لوحة التحكم v2 الجديدة' : 'Try Admin v2' }}">
                            <i class="fas fa-sparkles text-warning"></i>
                            <span class="d-none d-xl-inline">{{ app()->getLocale() == 'ar' ? 'لوحة التحكم v2 الجديدة ✨' : 'Try Admin v2 ✨' }}</span>
                            <span class="d-xl-none">v2</span>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link lang-switcher-btn" href="{{ route('home') }}" target="_blank" title="{{ app()->getLocale() == 'ar' ? 'زيارة الموقع الرئيسي' : 'Visit Main Website' }}">
                            <i class="fas fa-external-link-alt"></i>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link lang-switcher-btn" href="{{ route('admin.notifications.index') }}" title="{{ __('Send Notification') }}">
                            <i class="fas fa-paper-plane"></i>
                        </a>
                    </li>

                    <li class="nav-item dropdown">
                        <a class="nav-link lang-switcher-btn" href="javascript:void(0);" role="button" data-bs-toggle="dropdown">
                            <i class="fa fa-globe"></i>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end lang-dropdown">
                            <a href="{{ route('lang.switch', 'en') }}" class="dropdown-item lang-option {{ app()->getLocale() == 'en' ? 'active' : '' }}">
                                <i class="fa fa-flag-usa me-2"></i> English
                            </a>
                            <a href="{{ route('lang.switch', 'ar') }}" class="dropdown-item lang-option {{ app()->getLocale() == 'ar' ? 'active' : '' }}">
                                <i class="fa fa-flag me-2"></i> العربية
                            </a>
                        </div>
                    </li>

                    {{-- Layout Toggle Button (Navbar ↔ Sidebar) --}}
                    <li class="nav-item d-none d-lg-flex align-items-center" title="{{ __('Toggle Layout') }}">
                        <button id="layout-toggle-btn" class="nav-link lang-switcher-btn layout-toggle-btn" type="button" onclick="toggleAdminLayout()" style="background: none; border: none; cursor: pointer;">
                            <i id="layout-toggle-icon" class="fas fa-columns"></i>
                        </button>
                    </li>

                    <li class="nav-item dropdown header-profile">
                        <a class="nav-link" href="javascript:void(0);" role="button" data-bs-toggle="dropdown">
                            <img src="{{ auth()->user()->profile_photo_url }}" width="35" height="35" alt="Profile"/>
                            <div class="d-none d-md-flex flex-column text-start ms-2 me-2">
                                <span class="profile-name">{{ auth()->user()->name }}</span>
                                <span class="profile-role">{{ __('Administrator') }}</span>
                            </div>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2" style="border-radius: 16px; min-width: 200px;">
                            <div class="p-3 border-bottom d-md-none">
                                <h6 class="mb-0 text-dark">{{ auth()->user()->name }}</h6>
                                <small class="text-muted">{{ __('Administrator') }}</small>
                            </div>
                            <a href="{{ route('profile.edit') }}" class="dropdown-item py-2">
                                <i class="fas fa-user-circle text-primary me-2"></i> <span class="ms-2">{{ __('Profile') }}</span>
                            </a>
                            <div class="dropdown-divider"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item py-2 text-danger border-0 bg-transparent w-100 text-start" style="cursor: pointer;">
                                    <i class="fas fa-sign-out-alt me-2"></i> <span class="ms-2">{{ __('Logout') }}</span>
                                </button>
                            </form>
                        </div>
                    </li>
                </ul>
            </div>
        </nav>
    </div>
</div>

<style>
/* ═══════════════════════════════════════════
   LAYOUT TOGGLE BUTTON — Premium Style
   ═══════════════════════════════════════════ */
.layout-toggle-btn {
    position: relative;
    width: 36px;
    height: 36px;
    display: flex !important;
    align-items: center;
    justify-content: center;
    border-radius: 10px !important;
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1) !important;
    color: #64748b !important;
}
.layout-toggle-btn:hover {
    background: rgba(4, 23, 65, 0.07) !important;
    color: #041741 !important;
    transform: scale(1.05);
}
.layout-toggle-btn i {
    font-size: 15px;
    transition: all 0.3s ease;
}
/* Tooltip */
.layout-toggle-btn::after {
    content: attr(data-tooltip);
    position: absolute;
    bottom: -38px;
    left: 50%;
    transform: translateX(-50%);
    background: #041741;
    color: #fff;
    font-size: 11px;
    font-weight: 600;
    padding: 4px 10px;
    border-radius: 6px;
    white-space: nowrap;
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.2s;
    z-index: 9999;
}
.layout-toggle-btn:hover::after {
    opacity: 1;
}
[dir="rtl"] .layout-toggle-btn::after {
    left: auto;
    right: 50%;
    transform: translateX(50%);
}

/* ═══════════════════════════════════════════
   SMOOTH TRANSITIONS (global)
   ═══════════════════════════════════════════ */
.dlabnav,
.content-body,
.header,
.footer,
.nav-header {
    transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1) !important;
}

/* ═══════════════════════════════════════════
   NAVBAR (HORIZONTAL) MODE — Desktop only (≥ 992px)
   ═══════════════════════════════════════════ */
@media (min-width: 992px) {

    /* ── 1. Top Bar: Nav Header (Logo) ── */
    body:not(.sidebar-mode) .nav-header {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: auto !important;
        width: 260px !important;
        height: 70px !important;
        z-index: 100 !important;
        display: flex !important;
        align-items: center !important;
        padding: 0 20px !important;
        margin: 0 !important;
        background: #ffffff !important;
        border-bottom: 1px solid #f1f5f9 !important;
    }
    [dir="rtl"] body:not(.sidebar-mode) .nav-header {
        left: auto !important;
        right: 0 !important;
        border-left: 1px solid #f1f5f9 !important;
    }

    /* ── 2. Top Bar: Header (Search, Profile, Actions) ── */
    body:not(.sidebar-mode) .header {
        position: fixed !important;
        top: 0 !important;
        left: 260px !important;
        right: 0 !important;
        width: auto !important;
        height: 70px !important;
        padding: 0 !important;
        margin: 0 !important;
        z-index: 98 !important;
        background: #ffffff !important;
        border-bottom: 1px solid #f1f5f9 !important;
    }
    [dir="rtl"] body:not(.sidebar-mode) .header {
        left: 0 !important;
        right: 260px !important;
    }

    body:not(.sidebar-mode) .header .header-content {
        width: 100% !important;
        height: 70px !important;
        padding: 0 20px !important;
    }

    body:not(.sidebar-mode) .header .navbar {
        width: 100% !important;
        flex-wrap: nowrap !important;
    }

    body:not(.sidebar-mode) .header .collapse.navbar-collapse {
        display: flex !important;
        width: 100% !important;
        justify-content: space-between !important;
        flex-wrap: nowrap !important;
        overflow: visible !important;
    }

    /* ── 3. Navbar Bar: Dlabnav (Placed Directly Under Header Across Full Width) ── */
    body:not(.sidebar-mode) .dlabnav {
        position: fixed !important;
        top: 70px !important;
        left: 0 !important;
        right: 0 !important;
        width: 100% !important;
        height: 56px !important;
        z-index: 97 !important;
        padding: 0 !important;
        margin: 0 !important;
        background: #ffffff !important;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.04) !important;
        border-bottom: 1px solid #e2e8f0 !important;
        display: flex !important;
        align-items: center !important;
        overflow: visible !important;
    }

    body:not(.sidebar-mode) .dlabnav .dlabnav-scroll {
        position: relative !important;
        display: flex !important;
        align-items: center !important;
        width: 100% !important;
        height: 100% !important;
        padding: 0 45px !important;
        overflow: visible !important;
        box-shadow: none !important;
        background: transparent !important;
        transform: none !important;
    }

    body:not(.sidebar-mode) .dlabnav .nav-scroll-wrapper {
        width: 100% !important;
        overflow: visible !important;
        position: relative !important;
        height: 100% !important;
        display: flex !important;
        align-items: center !important;
    }

    /* ── Hide all native and PerfectScrollbar scrollbars in Navbar mode ── */
    body:not(.sidebar-mode) .dlabnav .ps__rail-x,
    body:not(.sidebar-mode) .dlabnav .ps__rail-y,
    body:not(.sidebar-mode) .dlabnav .ps__thumb-x,
    body:not(.sidebar-mode) .dlabnav .ps__thumb-y,
    body:not(.sidebar-mode) .dlabnav-scroll .ps__rail-x,
    body:not(.sidebar-mode) .dlabnav-scroll .ps__rail-y,
    body:not(.sidebar-mode) .ps__rail-x,
    body:not(.sidebar-mode) .ps__rail-y {
        display: none !important;
        opacity: 0 !important;
        visibility: hidden !important;
        pointer-events: none !important;
    }

    body:not(.sidebar-mode) .dlabnav,
    body:not(.sidebar-mode) .dlabnav-scroll,
    body:not(.sidebar-mode) .nav-scroll-wrapper,
    body:not(.sidebar-mode) .metismenu {
        -ms-overflow-style: none !important;
        scrollbar-width: none !important;
    }

    body:not(.sidebar-mode) .dlabnav::-webkit-scrollbar,
    body:not(.sidebar-mode) .dlabnav-scroll::-webkit-scrollbar,
    body:not(.sidebar-mode) .nav-scroll-wrapper::-webkit-scrollbar,
    body:not(.sidebar-mode) .metismenu::-webkit-scrollbar {
        display: none !important;
        width: 0 !important;
        height: 0 !important;
    }

    body:not(.sidebar-mode) .dlabnav .metismenu {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        align-items: center !important;
        height: 56px !important;
        padding: 0 !important;
        margin: 0 !important;
        list-style: none !important;
        width: max-content !important;
        overflow: visible !important;
    }

    body:not(.sidebar-mode) .dlabnav .metismenu > li {
        display: inline-block !important;
        position: relative !important;
        flex-shrink: 0 !important;
        margin: 0 3px !important;
    }

    body:not(.sidebar-mode) .dlabnav .metismenu > li > a {
        display: flex !important;
        align-items: center !important;
        gap: 8px !important;
        padding: 8px 14px !important;
        white-space: nowrap !important;
        font-size: 13.5px !important;
        font-weight: 600 !important;
        border-radius: 8px !important;
        color: #334155 !important;
        transition: all 0.2s ease !important;
    }

    body:not(.sidebar-mode) .dlabnav .metismenu > li:hover > a,
    body:not(.sidebar-mode) .dlabnav .metismenu > li.mm-active > a {
        background: rgba(4, 23, 65, 0.08) !important;
        color: #041741 !important;
    }

    /* Submenu dropdown floating seamlessly under top item in navbar mode */
    body:not(.sidebar-mode) .dlabnav .metismenu ul,
    body:not(.sidebar-mode) .dlabnav .metismenu .mm-collapse {
        position: absolute !important;
        top: 100% !important;
        left: 0 !important;
        right: auto !important;
        min-width: 230px !important;
        height: auto !important;
        max-height: none !important;
        background: #ffffff !important;
        box-shadow: 0 16px 36px rgba(4, 23, 65, 0.12), 0 2px 8px rgba(0, 0, 0, 0.05) !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 12px !important;
        padding: 8px 0 !important;
        z-index: 999999 !important;
        display: none !important;
        margin: 0 !important;
    }
    [dir="rtl"] body:not(.sidebar-mode) .dlabnav .metismenu ul,
    [dir="rtl"] body:not(.sidebar-mode) .dlabnav .metismenu .mm-collapse {
        left: auto !important;
        right: 0 !important;
    }

    /* Pop out submenus ONLY on hover (never stay permanently open in navbar mode) */
    body:not(.sidebar-mode) .dlabnav .metismenu > li:hover > ul,
    body:not(.sidebar-mode) .dlabnav .metismenu > li:hover > .mm-collapse {
        display: block !important;
        visibility: visible !important;
    }

    /* Nested 2nd-level submenus */
    body:not(.sidebar-mode) .dlabnav .metismenu ul ul {
        top: 0 !important;
        left: 100% !important;
        right: auto !important;
    }
    [dir="rtl"] body:not(.sidebar-mode) .dlabnav .metismenu ul ul {
        left: auto !important;
        right: 100% !important;
    }
    body:not(.sidebar-mode) .dlabnav .metismenu ul li:hover > ul {
        display: block !important;
        visibility: visible !important;
    }

    body:not(.sidebar-mode) .dlabnav .metismenu ul li a {
        display: flex !important;
        align-items: center !important;
        gap: 8px !important;
        padding: 8px 16px !important;
        font-size: 13px !important;
        color: #475569 !important;
        white-space: nowrap !important;
        transition: all 0.2s ease !important;
    }

    body:not(.sidebar-mode) .dlabnav .metismenu ul li a:hover {
        background: #f8fafc !important;
        color: #041741 !important;
        padding-left: 20px !important;
    }
    [dir="rtl"] body:not(.sidebar-mode) .dlabnav .metismenu ul li a:hover {
        padding-left: 16px !important;
        padding-right: 20px !important;
    }

    /* ── 4. Main Content: Start Below Header (70px) + Navbar (56px) = 126px + spacing ── */
    body:not(.sidebar-mode) .content-body {
        margin-left: 0 !important;
        margin-right: 0 !important;
        padding-top: 138px !important;
        width: 100% !important;
    }

    /* ── 5. Footer: Full Width ── */
    body:not(.sidebar-mode) .footer {
        margin-left: 0 !important;
        margin-right: 0 !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
        width: 100% !important;
    }
}

/* ═══════════════════════════════════════════
   SIDEBAR MODE — Desktop only (≥ 992px)
   ═══════════════════════════════════════════ */
@media (min-width: 992px) {

    /* ── Nav Header (Logo bar) — pinned flush to left ── */
    body.sidebar-mode .nav-header {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: auto !important;
        width: 260px !important;
        height: 70px !important;
        z-index: 100 !important;
        display: flex !important;
        align-items: center !important;
        padding: 0 20px !important;
        margin: 0 !important;
    }
    [dir="rtl"] body.sidebar-mode .nav-header {
        left: auto !important;
        right: 0 !important;
    }

    /* ── Header bar — flush right of sidebar with NO gap ── */
    body.sidebar-mode .header {
        /* Use left/right to fill remaining space exactly */
        position: fixed !important;
        top: 0 !important;
        left: 260px !important;
        right: 0 !important;
        width: auto !important;
        /* Remove any margin that could cause a gap */
        margin: 0 !important;
        z-index: 98 !important;
    }
    [dir="rtl"] body.sidebar-mode .header {
        left: 0 !important;
        right: 260px !important;
        margin: 0 !important;
    }

    /* ── Header content fills the full available width ── */
    body.sidebar-mode .header .header-content {
        width: 100% !important;
        min-width: 0 !important;
    }
    body.sidebar-mode .header .navbar {
        width: 100% !important;
        flex-wrap: nowrap !important;
    }
    body.sidebar-mode .header .collapse.navbar-collapse {
        display: flex !important;
        width: 100% !important;
        justify-content: space-between !important;
        flex-wrap: nowrap !important;
        overflow: visible !important;
    }

    /* ── Sidebar (dlabnav) — flush left ── */
    body.sidebar-mode .dlabnav {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: auto !important;
        width: 260px !important;
        height: 100vh !important;
        flex-direction: column !important;
        overflow-y: auto !important;
        overflow-x: hidden !important;
        box-shadow: 2px 0 12px rgba(0,0,0,0.1) !important;
        z-index: 99 !important;
        padding-top: 70px !important;
        align-items: flex-start !important;
        margin: 0 !important;
    }
    [dir="rtl"] body.sidebar-mode .dlabnav {
        left: auto !important;
        right: 0 !important;
        box-shadow: -2px 0 12px rgba(0,0,0,0.1) !important;
    }

    /* ── Dlabnav scroll area ── */
    body.sidebar-mode .dlabnav .dlabnav-scroll {
        width: 100% !important;
        height: 100% !important;
        overflow-y: auto !important;
        overflow-x: hidden !important;
        padding: 0 !important;
        display: flex !important;
        flex-direction: column !important;
        transform: none !important;
    }

    /* ── Metismenu vertical layout ── */
    body.sidebar-mode .dlabnav .metismenu {
        display: flex !important;
        flex-direction: column !important;
        flex-wrap: nowrap !important;
        width: 100% !important;
        transform: none !important;
        padding: 8px 0 !important;
        overflow: visible !important;
    }

    body.sidebar-mode .dlabnav .metismenu > li {
        display: block !important;
        width: 100% !important;
        flex-shrink: 0 !important;
        position: relative !important;
    }

    /* ── Top-level menu items ── */
    body.sidebar-mode .dlabnav .metismenu > li > a {
        display: flex !important;
        align-items: center !important;
        gap: 10px !important;
        padding: 10px 16px !important;
        white-space: nowrap !important;
        border-radius: 8px !important;
        margin: 1px 8px !important;
        /* Width = 100% minus the left+right margin (8px each = 16px total) */
        width: calc(100% - 16px) !important;
        box-sizing: border-box !important;
        font-size: 13px !important;
        font-weight: 500 !important;
        overflow: hidden !important;
    }

    body.sidebar-mode .dlabnav .metismenu > li > a i,
    body.sidebar-mode .dlabnav .metismenu > li > a [class^="flaticon"],
    body.sidebar-mode .dlabnav .metismenu > li > a [class*="flaticon"] {
        min-width: 20px !important;
        flex-shrink: 0 !important;
        text-align: center !important;
        font-size: 15px !important;
    }

    body.sidebar-mode .dlabnav .metismenu > li > a .nav-text {
        flex: 1 !important;
        min-width: 0 !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
    }

    /* ── Sub-menu container — no distortion ── */
    body.sidebar-mode .dlabnav .metismenu ul {
        position: static !important;
        top: auto !important;
        left: auto !important;
        right: auto !important;
        /* Full sidebar width */
        width: 100% !important;
        min-width: 0 !important;
        max-width: 100% !important;
        box-shadow: none !important;
        border-radius: 0 !important;
        background: transparent !important;
        /* Indent with left padding only */
        padding: 2px 8px 4px 44px !important;
        z-index: auto !important;
        display: none !important;
        margin: 0 !important;
        box-sizing: border-box !important;
        border-left: 2px solid rgba(4,23,65,0.1) !important;
        overflow: hidden !important;
    }
    [dir="rtl"] body.sidebar-mode .dlabnav .metismenu ul {
        padding: 2px 44px 4px 8px !important;
        border-left: none !important;
        border-right: 2px solid rgba(4,23,65,0.1) !important;
    }

    /* MetisMenu controlled open state */
    body.sidebar-mode .dlabnav .metismenu ul.mm-show,
    body.sidebar-mode .dlabnav .metismenu li.mm-active > ul {
        display: block !important;
    }

    /* ── Sub-menu items ── */
    body.sidebar-mode .dlabnav .metismenu ul li {
        width: 100% !important;
        display: block !important;
    }

    body.sidebar-mode .dlabnav .metismenu ul li a {
        padding: 7px 12px !important;
        display: flex !important;
        align-items: center !important;
        gap: 8px !important;
        font-size: 12.5px !important;
        border-radius: 6px !important;
        margin: 1px 0 !important;
        width: 100% !important;
        box-sizing: border-box !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
    }

    /* ── Arrow (chevron) for accordion ── */
    body.sidebar-mode .dlabnav .metismenu > li > a.has-arrow::after {
        display: block !important;
        flex-shrink: 0 !important;
        margin-left: auto !important;
        transition: transform 0.3s ease !important;
    }
    [dir="rtl"] body.sidebar-mode .dlabnav .metismenu > li > a.has-arrow::after {
        margin-left: 0 !important;
        margin-right: auto !important;
    }
    body.sidebar-mode .dlabnav .metismenu li.mm-active > a.has-arrow::after {
        transform: rotate(90deg) !important;
    }

    /* ── Disable hover-triggered dropdowns ── */
    body.sidebar-mode .dlabnav .metismenu li:hover > ul:not(.mm-show) {
        display: none !important;
    }

    /* ── Hide horizontal scroll arrows ── */
    body.sidebar-mode .nav-control-btn {
        display: none !important;
    }

    /* ── Content body: offset for fixed sidebar + fixed header ── */
    body.sidebar-mode .content-body {
        margin-left: 260px !important;
        margin-right: 0 !important;
        padding-top: 70px !important;
    }
    [dir="rtl"] body.sidebar-mode .content-body {
        margin-right: 260px !important;
        margin-left: 0 !important;
    }

    /* ── Footer ── */
    body.sidebar-mode .footer {
        margin-left: 260px !important;
        margin-right: 0 !important;
    }
    [dir="rtl"] body.sidebar-mode .footer {
        margin-right: 260px !important;
        margin-left: 0 !important;
    }
}
</style>

<script>
// ═══ LAYOUT TOGGLE — Navbar ↔ Sidebar ═══
(function() {
    const STORAGE_KEY = 'admin_layout_mode';
    const SIDEBAR_MODE = 'sidebar';
    const NAVBAR_MODE = 'navbar';

    function applyLayout(mode) {
        const body = document.body;
        const btn = document.getElementById('layout-toggle-btn');
        const icon = document.getElementById('layout-toggle-icon');

        if (mode === SIDEBAR_MODE) {
            body.classList.add('sidebar-mode');
            if (icon) icon.className = 'fas fa-grip-lines-vertical';
            if (btn) btn.setAttribute('data-tooltip', '{{ __("Switch to Navbar") }}');

            // Reinitialize MetisMenu in click-only (accordion) mode
            reinitMetisMenu();
        } else {
            body.classList.remove('sidebar-mode');
            if (icon) icon.className = 'fas fa-columns';
            if (btn) btn.setAttribute('data-tooltip', '{{ __("Switch to Sidebar") }}');

            // Reset any accordion open states when returning to horizontal navbar
            if (typeof $ !== 'undefined') {
                $('#menu ul').removeAttr('style').removeClass('mm-show');
                $('#menu li').removeClass('mm-active');
            }

            setTimeout(function() {
                window.dispatchEvent(new Event('resize'));
            }, 100);
        }
    }

    function reinitMetisMenu() {
        if (typeof $ !== 'undefined' && $.fn.metisMenu) {
            // Destroy existing instance
            try { $('#menu').metisMenu('dispose'); } catch(e) {}
            // Re-init with accordion behavior
            $('#menu').metisMenu({
                toggle: true,
                triggerElement: 'a',
                parentTrigger: 'li',
                subMenu: 'ul'
            });
        }
    }

    // On page load, apply saved preference
    const savedMode = localStorage.getItem(STORAGE_KEY) || NAVBAR_MODE;

    document.addEventListener('DOMContentLoaded', function() {
        applyLayout(savedMode);
    });

    // Global toggle function called by button
    window.toggleAdminLayout = function() {
        const current = localStorage.getItem(STORAGE_KEY) || NAVBAR_MODE;
        const next = current === NAVBAR_MODE ? SIDEBAR_MODE : NAVBAR_MODE;
        localStorage.setItem(STORAGE_KEY, next);
        applyLayout(next);

        // Animate the button
        const btn = document.getElementById('layout-toggle-btn');
        if (btn) {
            btn.style.transform = 'scale(0.85) rotate(15deg)';
            setTimeout(() => { btn.style.transform = ''; }, 250);
        }
    };
})();
</script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const headerEl = document.querySelector('.header');
        const searchInput = document.getElementById('admin-menu-search');
        const resultsDropdown = document.getElementById('search-results-dropdown');
        const spinner = document.getElementById('search-spinner');
        const mobileSearchToggle = document.getElementById('mobile-search-toggle');
        const mobileSearchClose = document.getElementById('mobile-search-close');
        if (!searchInput || !resultsDropdown) return;
        let selectedIndex = -1;
        let searchTimeout = null;

        function closeMobileSearch() {
            if (headerEl) headerEl.classList.remove('mobile-search-open');
            resultsDropdown.classList.remove('show');
        }

        if (mobileSearchToggle && headerEl) {
            mobileSearchToggle.addEventListener('click', (e) => {
                e.stopPropagation();
                const isOpen = headerEl.classList.toggle('mobile-search-open');
                if (isOpen) {
                    setTimeout(() => searchInput.focus(), 50);
                } else {
                    resultsDropdown.classList.remove('show');
                }
            });
        }

        if (mobileSearchClose) {
            mobileSearchClose.addEventListener('click', (e) => {
                e.stopPropagation();
                closeMobileSearch();
            });
        }

        // Events
        searchInput.addEventListener('focus', showDefaultResults);
        searchInput.addEventListener('input', function() {
            const query = this.value.trim().toLowerCase();
            
            // 1. Initial Local Search (Menus)
            handleLocalSearch(query);

            // 2. Debounced Backend Search (Global)
            clearTimeout(searchTimeout);
            if (query.length >= 2) {
                searchTimeout = setTimeout(() => handleBackendSearch(query), 400);
            }
        });
        
        document.addEventListener('click', (e) => {
            const inSearchWrap = e.target.closest('.header-search-wrap');
            const inToggle = mobileSearchToggle && mobileSearchToggle.contains(e.target);
            if (!inSearchWrap && !resultsDropdown.contains(e.target) && !inToggle) {
                closeMobileSearch();
            }
        });

        document.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                if (window.innerWidth < 768 && headerEl) {
                    headerEl.classList.add('mobile-search-open');
                }
                searchInput.focus();
            }
            if (resultsDropdown.classList.contains('show')) {
                const items = resultsDropdown.querySelectorAll('.header-search-item');
                if (e.key === 'ArrowDown') { e.preventDefault(); selectedIndex = (selectedIndex + 1) % items.length; highlightItem(items); }
                else if (e.key === 'ArrowUp') { e.preventDefault(); selectedIndex = (selectedIndex - 1 + items.length) % items.length; highlightItem(items); }
                else if (e.key === 'Enter' && selectedIndex > -1) { e.preventDefault(); items[selectedIndex].click(); }
                else if (e.key === 'Escape') { closeMobileSearch(); searchInput.blur(); }
            } else if (e.key === 'Escape' && headerEl && headerEl.classList.contains('mobile-search-open')) {
                closeMobileSearch();
                searchInput.blur();
            }
        });

        function showDefaultResults() {
            const recent = getRecentPages();
            if (recent.length > 0) {
                renderAllResults({ menus: recent }, "{{ __('Recent Pages') }}");
            }
        }

        function handleLocalSearch(query) {
            if (!query) { showDefaultResults(); return; }
            if (!window.adminMenus) return;
            const filtered = window.adminMenus.filter(m => m.searchable.toLowerCase().includes(query)).slice(0, 5);
            renderAllResults({ menus: filtered });
        }

        async function handleBackendSearch(query) {
            spinner.classList.remove('d-none');
            try {
                const response = await fetch(`{{ route('admin.global-search') }}?q=${encodeURIComponent(query)}`);
                const data = await response.json();
                
                // Get current local menu results to merge
                const menuQuery = searchInput.value.trim().toLowerCase();
                const menus = window.adminMenus ? window.adminMenus.filter(m => m.searchable.toLowerCase().includes(menuQuery)).slice(0, 5) : [];
                
                renderAllResults({
                    menus: menus,
                    bookings: data.bookings || [],
                    users: data.users || [],
                    trips: data.trips || []
                });
            } catch (error) {
                console.error('Search failed:', error);
            } finally {
                spinner.classList.add('d-none');
            }
        }

        function renderAllResults(data, customHeader = null) {
            selectedIndex = -1;
            let html = '';
            let hasAny = false;

            // Helper to render section
            const renderSection = (title, items, icon) => {
                if (!items || items.length === 0) return '';
                hasAny = true;
                let sectionHtml = `<div class="search-section">
                    <div class="search-header"><i class="${icon}"></i> ${title}</div>`;
                items.forEach(item => {
                    sectionHtml += `
                        <a href="${item.url}" class="header-search-item">
                            <div class="icon-wrapper"><i class="${item.icon}"></i></div>
                            <div class="item-content">
                                <span class="item-title">${item.title}</span>
                                ${item.subtitle || item.category ? `<span class="item-meta">${item.subtitle || item.category}</span>` : ''}
                            </div>
                            ${item.badge ? `<span class="badge-status">${item.badge}</span>` : ''}
                        </a>`;
                });
                sectionHtml += `</div>`;
                return sectionHtml;
            };

            if (customHeader && data.menus) {
                html += renderSection(customHeader, data.menus, 'fa fa-history');
            } else {
                html += renderSection("{{ __('Menus') }}", data.menus, 'fa fa-th-large');
                html += renderSection("{{ __('Bookings') }}", data.bookings, 'fa fa-calendar-check');
                html += renderSection("{{ __('Packages') }}", data.trips, 'fa fa-suitcase');
                html += renderSection("{{ __('Subscribers') }}", data.users, 'fa fa-users');
            }

            if (!hasAny && searchInput.value.trim()) {
                html = `<div class="p-4 text-center text-muted"> <i class="fa fa-search-minus fa-2x mb-2 opacity-25"></i> <p class="small mb-0">{{ __('No matching results found') }}</p> </div>`;
            }

            resultsDropdown.innerHTML = html;
            resultsDropdown.classList.toggle('show', html.length > 0);
        }

        function highlightItem(items) {
            items.forEach(i => i.classList.remove('active'));
            if (selectedIndex > -1) {
                items[selectedIndex].classList.add('active');
                items[selectedIndex].scrollIntoView({ block: 'nearest' });
            }
        }

        function recordRecentPage() {
            const pageTitle = document.title.split('-')[0].trim();
            const url = window.location.href;
            if (!pageTitle || pageTitle === 'Dashboard') return;
            const currentMenu = window.adminMenus?.find(m => m.url === url) || { title: pageTitle, url: url, icon: 'fas fa-link' };
            let recent = getRecentPages();
            recent = recent.filter(r => r.url !== url);
            recent.unshift(currentMenu);
            recent = recent.slice(0, 5);
            localStorage.setItem('admin_recent_pages', JSON.stringify(recent));
        }

        function getRecentPages() {
            try { return JSON.parse(localStorage.getItem('admin_recent_pages')) || []; } catch(e) { return []; }
        }

        setTimeout(recordRecentPage, 1000);
    });
</script>
{{-- Header end --}}
