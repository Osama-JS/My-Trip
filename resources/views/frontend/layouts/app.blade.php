@php $locale = app()->getLocale(); @endphp
@php
    $defaultLogo = \App\Models\Setting::get('site_logo');
    $siteLogoLight = \App\Models\Setting::get('site_logo_light') ?: $defaultLogo;
    $siteLogoDark = \App\Models\Setting::get('site_logo_dark') ?: $defaultLogo;
    $footerLogo = $siteLogoDark ?: $siteLogoLight;
    $navbarBrandDisplay = \App\Models\Setting::get('navbar_brand_display', 'both');
    $showBrandLogo = in_array($navbarBrandDisplay, ['both', 'logo_only'], true);
    $showBrandName = in_array($navbarBrandDisplay, ['both', 'name_only'], true);
    $siteName = \App\Models\Setting::get('site_name_' . app()->getLocale(), config('app.name'));
    $siteDescription = \App\Models\Setting::get('site_description_' . app()->getLocale(), config('app.name'));
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale == 'ar' ? 'rtl' : 'ltr' }}" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>
        (function() {
            try {
                var saved = localStorage.getItem('fe_theme');
                var theme = (saved === 'dark' || saved === 'light') ? saved : 'light';
                document.documentElement.setAttribute('data-theme', theme);
            } catch (e) {}
        })();
    </script>
    <title>@yield('title', __('Tourism Platform')) - {{ $siteName }}</title>
    <meta name="description"
        content="@yield('meta_description', __('Discover amazing travel experiences. Book tours, flights, and hotels with the best prices.'))">

    <!-- Favicon -->
    <link rel="shortcut icon" type="image/png"
        href="{{ asset(\App\Models\Setting::get('site_favicon', 'images/favicon.png')) }}">

    {{-- Google Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800;900&family=Inter:wght@300;400;500;600;700;800;900&family=Tajawal:wght@300;400;500;700;800;900&display=swap"
        rel="stylesheet">

    {{-- Font Awesome --}}
    <link href="{{ asset('icons/font-awesome/css/all.min.css') }}" rel="stylesheet">

    {{-- Premium Frontend CSS --}}
    <link rel="stylesheet" href="{{ asset('css/frontend.css') }}?v={{ filemtime(public_path('css/frontend.css')) }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link href="{{ asset('vendor/select2/css/select2.min.css') }}" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    @stack('styles')
    <style>
        .fe-logo-dark { display: none; }
        [data-theme="dark"] .fe-logo-light { display: none; }
        [data-theme="dark"] .fe-logo-dark { display: inline-block; }
    </style>
</head>

<body class="frontend-body {{ $locale == 'ar' ? 'rtl' : 'ltr' }}" dir="{{ $locale == 'ar' ? 'rtl' : 'ltr' }}">

    {{-- ═══ HEADER ═══ --}}
    <header class="fe-header" id="feHeader">
        <div class="fe-container fe-header-inner">
            {{-- Logo --}}
            <a href="{{ route('home') }}" class="fe-logo">
                @if($showBrandLogo)
                    <div class="fe-logo-icon">
                        @if($siteLogoLight || $siteLogoDark)
                            <img src="{{ asset($siteLogoLight) }}" alt="{{ $siteName }}" class="fe-logo-light"
                                style="height: {{ $navbarBrandDisplay === 'logo_only' ? '40px' : '32px' }}; width: auto; object-fit: contain;">
                            <img src="{{ asset($siteLogoDark) }}" alt="{{ $siteName }}" class="fe-logo-dark"
                                style="height: {{ $navbarBrandDisplay === 'logo_only' ? '40px' : '32px' }}; width: auto; object-fit: contain;">
                        @else
                            <i class="fas fa-plane"></i>
                        @endif
                    </div>
                @endif
                @if($showBrandName)
                    <span>{{ $siteName }}</span>
                @endif
            </a>

            {{-- Navigation (Becomes Mobile Drawer) --}}
            <div class="fe-nav-overlay" id="feNavOverlay"
                onclick="document.getElementById('feNav').classList.remove('open'); document.getElementById('feNavOverlay').classList.remove('active'); document.body.style.overflow='';">
            </div>
            <nav class="fe-nav" id="feNav">
                <div class="fe-nav-header-mobile">
                    <div class="fe-logo">
                        @if($showBrandLogo)
                            <div class="fe-logo-icon">
                                @if($siteLogoLight || $siteLogoDark)
                                    <img src="{{ asset($siteLogoLight) }}" alt="{{ $siteName }}" class="fe-logo-light"
                                        style="height: {{ $navbarBrandDisplay === 'logo_only' ? '38px' : '32px' }}; width: auto; object-fit: contain;">
                                    <img src="{{ asset($siteLogoDark) }}" alt="{{ $siteName }}" class="fe-logo-dark"
                                        style="height: {{ $navbarBrandDisplay === 'logo_only' ? '38px' : '32px' }}; width: auto; object-fit: contain;">
                                @else
                                    <i class="fas fa-plane"></i>
                                @endif
                            </div>
                        @endif
                        @if($showBrandName)
                            <span>{{ $siteName }}</span>
                        @endif
                    </div>
                    <button class="fe-nav-close"
                        onclick="document.getElementById('feNav').classList.remove('open'); document.getElementById('feNavOverlay').classList.remove('active'); document.body.style.overflow='';">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="fe-nav-links">
                    <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">
                        <i class="fas fa-home"></i> {{ __('Home') }}
                    </a>

                    <a href="{{ route('flights') }}" class="{{ request()->routeIs('flights') ? 'active' : '' }}">
                        <i class="fas fa-plane-departure"></i> {{ __('Flights') }}
                    </a>
                    <a href="{{ route('hotels') }}" class="{{ request()->routeIs('hotels') ? 'active' : '' }}">
                        <i class="fas fa-hotel"></i> {{ __('Hotels') }}
                    </a>
                    <a href="{{ route('trips.index') }}" class="{{ request()->routeIs('trips.*') ? 'active' : '' }}">
                        <i class="fas fa-suitcase-rolling"></i> {{ __('Tour Packages') }}
                    </a>
                    {{-- <a href="{{ route('destinations') }}"
                        class="{{ request()->routeIs('destinations') ? 'active' : '' }}">
                        <i class="fas fa-map-marked-alt"></i> {{ __('Destinations') }}
                    </a> --}}
                    <a href="{{ route('about') }}" class="{{ request()->routeIs('about') ? 'active' : '' }}">
                        <i class="fas fa-info-circle"></i> {{ __('About Us') }}
                    </a>
                </div>

                {{-- Mobile Auth & Lang inside Drawer --}}
                <div class="fe-nav-bottom-mobile">
                    <button type="button" class="fe-mobile-theme-btn" onclick="toggleFrontendTheme()">
                        <i class="fas fa-moon fe-icon-dark"></i>
                        <i class="fas fa-sun fe-icon-light"></i>
                        <span class="fe-theme-label-dark">{{ __('Dark Mode') }}</span>
                        <span class="fe-theme-label-light">{{ __('Light Mode') }}</span>
                    </button>

                    @auth
                        <a href="{{ auth()->user()->dashboard_url }}"
                            class="fe-btn fe-btn-primary w-full" style="justify-content: center;">
                            <i class="fas fa-user"></i> {{ __('Dashboard') }}
                        </a>
                    @else
                        <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                            <a href="{{ route('login') }}" class="fe-btn fe-btn-outline"
                                style="justify-content: center; padding: 10px;">
                                {{ __('Login') }}
                            </a>
                            <a href="{{ route('register') }}" class="fe-btn fe-btn-primary"
                                style="justify-content: center; padding: 10px;">
                                {{ __('Register') }}
                            </a>
                        </div>
                    @endauth
                </div>
            </nav>

            {{-- Actions (Desktop only for Auth, Mobile for Toggle and Lang) --}}
            <div class="fe-header-actions">
                {{-- Theme Switcher (Global) --}}
                <button type="button" class="fe-theme-toggle" id="feThemeToggle" onclick="toggleFrontendTheme()" title="{{ __('Toggle Theme') }}" aria-label="{{ __('Toggle Theme') }}">
                    <i class="fas fa-moon fe-icon-dark"></i>
                    <i class="fas fa-sun fe-icon-light"></i>
                </button>

                {{-- Language Switch (Global) --}}
                @if($locale == 'ar')
                    <a href="{{ route('lang.switch', 'en') }}" class="fe-lang-switch">
                        <i class="fas fa-globe"></i> EN
                    </a>
                @else
                    <a href="{{ route('lang.switch', 'ar') }}" class="fe-lang-switch">
                        <i class="fas fa-globe"></i> عربي
                    </a>
                @endif

                <div class="fe-desktop-actions">
                    @auth
                        <a href="{{ auth()->user()->dashboard_url }}"
                            class="fe-btn fe-btn-primary fe-btn-sm">
                            <i class="fas fa-user"></i> {{ __('Dashboard') }}
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="fe-btn fe-btn-outline fe-btn-sm">
                            {{ __('Login') }}
                        </a>
                        <a href="{{ route('register') }}" class="fe-btn fe-btn-primary fe-btn-sm">
                            {{ __('Register') }}
                        </a>
                    @endauth
                </div>

                {{-- Mobile menu Toggle --}}
                <button class="fe-menu-toggle"
                    onclick="document.getElementById('feNav').classList.add('open'); document.getElementById('feNavOverlay').classList.add('active'); document.body.style.overflow='hidden';">
                    <i class="fas fa-bars" style="font-size:1.2rem"></i>
                </button>
            </div>
        </div>
    </header>

    {{-- ═══ MAIN CONTENT ═══ --}}
    <main>
        @if(session('success'))
            <div
                style="position:fixed;top:80px;left:50%;transform:translateX(-50%);z-index:9999;background:var(--success);color:white;padding:12px 24px;border-radius:8px;box-shadow:0 4px 20px rgba(0,0,0,0.15);font-weight:600;animation:fadeInUp 0.4s ease">
                {{ session('success') }}
            </div>
        @endif
        @yield('content')
    </main>

    {{-- ═══ FOOTER ═══ --}}
    @php
        $facebookUrl = \App\Models\Setting::get('facebook_url');
        $twitterUrl = \App\Models\Setting::get('twitter_url');
        $instagramUrl = \App\Models\Setting::get('instagram_url');
        $contactPhone = \App\Models\Setting::get('contact_phone');
        $contactEmail = \App\Models\Setting::get('contact_email');
        $whatsappClean = $contactPhone ? preg_replace('/[^0-9]/', '', $contactPhone) : '';
        $whatsappUrl = $whatsappClean ? 'https://wa.me/' . $whatsappClean : '#';
    @endphp
    <footer class="fe-footer fe-footer-pro">
        <div class="fe-footer-glow"></div>
        <div class="fe-container fe-footer-inner">
            {{-- Top Trust & Value Ribbon --}}
            <div class="fe-footer-trust-ribbon">
                <div class="fe-footer-trust-item">
                    <div class="fe-footer-trust-icon"><i class="fas fa-headset"></i></div>
                    <div>
                        <strong>{{ __('24/7 Customer Support') }}</strong>
                        <span>{{ __('Dedicated team ready to assist you anytime') }}</span>
                    </div>
                </div>
                <div class="fe-footer-trust-item">
                    <div class="fe-footer-trust-icon"><i class="fas fa-bolt"></i></div>
                    <div>
                        <strong>{{ __('Instant Booking Confirmation') }}</strong>
                        <span>{{ __('Direct e-tickets and verified hotel vouchers') }}</span>
                    </div>
                </div>
                <div class="fe-footer-trust-item">
                    <div class="fe-footer-trust-icon"><i class="fas fa-shield-alt"></i></div>
                    <div>
                        <strong>{{ __('100% Secure Checkout') }}</strong>
                        <span>{{ __('Encrypted transactions with trusted gateways') }}</span>
                    </div>
                </div>
            </div>

            {{-- Main Footer Grid --}}
            <div class="fe-footer-grid">
                {{-- Column 1: Brand & Social Hub --}}
                <div class="fe-footer-brand">
                    <a href="{{ route('home') }}" class="fe-logo">
                        @if($showBrandLogo)
                            <div class="fe-logo-icon">
                                @if($footerLogo)
                                    <img src="{{ asset($footerLogo) }}" alt="{{ $siteName }}"
                                        style="height: {{ $navbarBrandDisplay === 'logo_only' ? '40px' : '32px' }}; width: auto; object-fit: contain;">
                                @else
                                    <i class="fas fa-plane"></i>
                                @endif
                            </div>
                        @endif
                        @if($showBrandName)
                            <span>{{ $siteName }}</span>
                        @endif
                    </a>
                    <p class="fe-footer-desc">{{ $siteDescription }}</p>

                    <div class="fe-footer-license-badge">
                        <i class="fas fa-check-circle"></i>
                        <span>{{ __('Certified Travel & Tourism Platform') }}</span>
                    </div>

                    <div class="fe-footer-social">
                        <a href="{{ $facebookUrl ?: '#' }}" aria-label="Facebook" @if($facebookUrl) target="_blank" rel="noopener" @endif>
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="{{ $twitterUrl ?: '#' }}" aria-label="Twitter" @if($twitterUrl) target="_blank" rel="noopener" @endif>
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="{{ $instagramUrl ?: '#' }}" aria-label="Instagram" @if($instagramUrl) target="_blank" rel="noopener" @endif>
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="{{ $whatsappUrl }}" aria-label="WhatsApp" @if($whatsappClean) target="_blank" rel="noopener" @endif>
                            <i class="fab fa-whatsapp"></i>
                        </a>
                    </div>
                </div>

                {{-- Column 2: Booking Services --}}
                <div>
                    <h4 class="fe-footer-heading">{{ __('Quick Links') }}</h4>
                    <ul class="fe-footer-links">
                        <li><a href="{{ route('home') }}"><i class="fas fa-chevron-right fe-rtl-flip"></i> {{ __('Home') }}</a></li>
                        <li><a href="{{ route('flights') }}"><i class="fas fa-chevron-right fe-rtl-flip"></i> {{ __('Flights') }}</a></li>
                        <li><a href="{{ route('hotels') }}"><i class="fas fa-chevron-right fe-rtl-flip"></i> {{ __('Hotels') }}</a></li>
                        <li><a href="{{ route('trips.index') }}"><i class="fas fa-chevron-right fe-rtl-flip"></i> {{ __('Tour Packages') }}</a></li>
                        <li><a href="{{ route('destinations') }}"><i class="fas fa-chevron-right fe-rtl-flip"></i> {{ __('Destinations') }}</a></li>
                        <li><a href="{{ route('about') }}"><i class="fas fa-chevron-right fe-rtl-flip"></i> {{ __('About Us') }}</a></li>
                    </ul>
                </div>

                {{-- Column 3: Information & Policies --}}
                <div>
                    <h4 class="fe-footer-heading">{{ __('Information') }}</h4>
                    <ul class="fe-footer-links">
                        @foreach($footer_pages as $fpage)
                            <li>
                                <a href="{{ route('pages.show', $fpage->slug) }}">
                                    <i class="fas fa-chevron-right fe-rtl-flip"></i>
                                    {{ app()->getLocale() == 'ar' ? $fpage->title_ar : $fpage->title_en }}
                                </a>
                            </li>
                        @endforeach
                        @if($footer_pages->isEmpty())
                            <li><a href="{{ route('about') }}"><i class="fas fa-chevron-right fe-rtl-flip"></i> {{ __('About Us') }}</a></li>
                        @endif
                        @auth
                            <li><a href="{{ auth()->user()->dashboard_url }}"><i class="fas fa-chevron-right fe-rtl-flip"></i> {{ __('Dashboard') }}</a></li>
                        @else
                            <li><a href="{{ route('login') }}"><i class="fas fa-chevron-right fe-rtl-flip"></i> {{ __('Login') }}</a></li>
                        @endauth
                    </ul>
                </div>

                {{-- Column 4: Direct Contact Cards --}}
                <div>
                    <h4 class="fe-footer-heading">{{ __('Contact Us') }}</h4>
                    <div class="fe-footer-contact-list">
                        <a href="{{ $contactPhone ? 'tel:' . $contactPhone : '#' }}" class="fe-footer-contact-item">
                            <span class="fe-fc-icon"><i class="fas fa-phone-alt"></i></span>
                            <div>
                                <small>{{ __('Call Us Directly') }}</small>
                                <strong dir="ltr">{{ $contactPhone ?: '+966 50 000 0000' }}</strong>
                            </div>
                        </a>

                        <a href="{{ $contactEmail ? 'mailto:' . $contactEmail : '#' }}" class="fe-footer-contact-item">
                            <span class="fe-fc-icon"><i class="fas fa-envelope"></i></span>
                            <div>
                                <small>{{ __('Email Support') }}</small>
                                <strong>{{ $contactEmail ?: 'support@' . request()->getHost() }}</strong>
                            </div>
                        </a>

                        <div class="fe-footer-contact-item fe-footer-contact-static">
                            <span class="fe-fc-icon"><i class="fas fa-map-marker-alt"></i></span>
                            <div>
                                <small>{{ __('Saudi Arabia') }}</small>
                                <strong>{{ __('24/7 Service') }}</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Footer Bottom Bar --}}
            <div class="fe-footer-bottom fe-footer-bottom-pro">
                <p class="fe-footer-copy">© {{ date('Y') }} {{ $siteName }} - {{ __('All Rights Reserved') }}</p>

                <div class="fe-footer-payments">
                    <span class="fe-pay-label">{{ __('We Accept') }}:</span>
                    <span class="fe-pay-badge fe-pay-mada">mada مدى</span>
                    <span class="fe-pay-badge fe-pay-visa"><i class="fab fa-cc-visa"></i> VISA</span>
                    <span class="fe-pay-badge fe-pay-mc"><i class="fab fa-cc-mastercard"></i> Mastercard</span>
                    <span class="fe-pay-badge fe-pay-apple"><i class="fab fa-apple-pay"></i></span>
                    <span class="fe-pay-badge fe-pay-ssl"><i class="fas fa-lock"></i> SSL</span>
                </div>

                <button type="button" class="fe-back-to-top" onclick="window.scrollTo({ top: 0, behavior: 'smooth' })" title="{{ __('Back to top') }}" aria-label="{{ __('Back to top') }}">
                    <i class="fas fa-arrow-up"></i>
                </button>
            </div>
        </div>
    </footer>

    @if(\App\Models\Setting::get('dev_mode_banner_status') == '1')
        @php
            $devBannerText = \App\Models\Setting::get('dev_mode_banner_text_' . $locale, 'الموقع قيد التطوير والتجربة');
        @endphp
        <div class="fe-dev-banner" role="status" aria-live="polite">
            <div class="fe-dev-banner-track">
                <span class="fe-dev-banner-item">
                    <i class="fas fa-tools"></i>
                    <span>{{ $devBannerText }}</span>
                </span>
                <span class="fe-dev-banner-item fe-dev-banner-dup" aria-hidden="true">
                    <i class="fas fa-tools"></i>
                    <span>{{ $devBannerText }}</span>
                </span>
            </div>
        </div>
        <style>
            :root {
                --fe-dev-banner-h: 40px;
            }
            body {
                padding-top: var(--fe-dev-banner-h) !important;
            }
            .fe-header {
                top: var(--fe-dev-banner-h) !important;
            }
            .fe-dev-banner {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                width: 100%;
                height: var(--fe-dev-banner-h);
                background: linear-gradient(90deg, #ff9800, #f57c00);
                color: #ffffff;
                z-index: 4100;
                box-shadow: 0 2px 10px rgba(0, 0, 0, 0.14);
                font-size: 13.5px;
                font-weight: 700;
                letter-spacing: 0.3px;
                overflow: hidden;
                display: flex;
                align-items: center;
                justify-content: center;
                white-space: nowrap;
            }
            .fe-dev-banner-track {
                display: inline-flex;
                align-items: center;
                white-space: nowrap;
            }
            .fe-dev-banner-item {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                padding: 0 16px;
                white-space: nowrap;
                flex-shrink: 0;
            }
            .fe-dev-banner-dup {
                display: none;
            }

            /* Small screens: single-line scrolling marquee above header (never wraps or overlaps header) */
            @media (max-width: 768px) {
                :root {
                    --fe-dev-banner-h: 36px;
                }
                .fe-dev-banner {
                    font-size: 12.5px;
                    justify-content: flex-start;
                }
                .fe-dev-banner-track {
                    width: max-content;
                    will-change: transform;
                    animation: feDevMarqueeLtr 16s linear infinite;
                }
                [dir="rtl"] .fe-dev-banner-track,
                html[lang="ar"] .fe-dev-banner-track {
                    animation-name: feDevMarqueeRtl;
                }
                .fe-dev-banner:hover .fe-dev-banner-track,
                .fe-dev-banner:active .fe-dev-banner-track {
                    animation-play-state: paused;
                }
                .fe-dev-banner-item {
                    padding: 0 28px;
                }
                .fe-dev-banner-dup {
                    display: inline-flex;
                }
            }

            @keyframes feDevMarqueeLtr {
                0%   { transform: translateX(0); }
                100% { transform: translateX(-50%); }
            }
            @keyframes feDevMarqueeRtl {
                0%   { transform: translateX(0); }
                100% { transform: translateX(50%); }
            }
        </style>
    @endif

    @if(\App\Http\Middleware\CheckBookingOperationsLock::isLocked())
        @php
            $opsLockMsg = \App\Http\Middleware\CheckBookingOperationsLock::getMessage($locale);
            $hasDevBanner = \App\Models\Setting::get('dev_mode_banner_status') == '1';
        @endphp
        <div class="fe-ops-lock-banner" role="alert" aria-live="assertive">
            <i class="fas fa-shield-alt"></i>
            <span>{{ $opsLockMsg }}</span>
        </div>
        <style>
            :root {
                --fe-ops-banner-h: 40px;
                --fe-ops-top-offset: {{ $hasDevBanner ? 'var(--fe-dev-banner-h, 40px)' : '0px' }};
            }
            body {
                padding-top: calc({{ $hasDevBanner ? 'var(--fe-dev-banner-h, 40px) + ' : '' }}var(--fe-ops-banner-h)) !important;
            }
            .fe-header {
                top: calc({{ $hasDevBanner ? 'var(--fe-dev-banner-h, 40px) + ' : '' }}var(--fe-ops-banner-h)) !important;
            }
            .fe-ops-lock-banner {
                position: fixed;
                top: var(--fe-ops-top-offset);
                left: 0;
                right: 0;
                width: 100%;
                min-height: var(--fe-ops-banner-h);
                padding: 8px 16px;
                background: linear-gradient(90deg, #b91c1c, #dc2626);
                color: #ffffff;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                font-size: 13.5px;
                font-weight: 700;
                text-align: center;
                z-index: 9998;
                box-shadow: 0 2px 10px rgba(185, 28, 28, 0.28);
            }
            @media (max-width: 768px) {
                .fe-ops-lock-banner {
                    font-size: 12px;
                    padding: 6px 12px;
                }
            }
        </style>
    @endif

    {{-- ═══ SCRIPTS ═══ --}}
    <script src="{{ asset('js/jquery.min.js') }}"></script>
    <script src="{{ asset('vendor/select2/js/select2.full.min.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.js"></script>
    <script>
        // Theme Switcher (Light / Dark Mode)
        function applyFrontendTheme(theme) {
            const normalized = theme === 'dark' ? 'dark' : 'light';
            document.documentElement.setAttribute('data-theme', normalized);
            if (document.body) {
                document.body.classList.toggle('dark-mode', normalized === 'dark');
            }
            try {
                localStorage.setItem('fe_theme', normalized);
            } catch (e) {}
        }

        window.toggleFrontendTheme = function() {
            const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            applyFrontendTheme(current === 'dark' ? 'light' : 'dark');
        };

        // Sync body class immediately on load
        (function() {
            const initial = document.documentElement.getAttribute('data-theme') || 'light';
            if (document.body) {
                document.body.classList.toggle('dark-mode', initial === 'dark');
            }
        })();

        // Header scroll effect
        window.addEventListener('scroll', () => {
            const header = document.getElementById('feHeader');
            if (header) header.classList.toggle('scrolled', window.scrollY > 50);
        });

        // Favorite Toggle (Global)
        function toggleFavorite(btn) {
            const tripId = btn.dataset.tripId;
            const icon = btn.querySelector('i');

            btn.disabled = true;

            fetch(`{{ url('customer/favorites') }}/${tripId}/toggle`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'added') {
                        btn.classList.add('active');
                        if (icon) icon.className = 'fas fa-heart';
                        // Optional: toaster notification
                    } else {
                        btn.classList.remove('active');
                        if (icon) icon.className = 'far fa-heart';
                    }
                })
                .catch(err => console.error('Favorite toggle failed:', err))
                .finally(() => {
                    btn.disabled = false;
                });
        }

        // Scroll animations
        const animateElements = document.querySelectorAll('.fe-animate');
        // ... rest of the script
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry, index) => {
                if (entry.isIntersecting) {
                    setTimeout(() => entry.target.classList.add('visible'), index * 100);
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1 });
        animateElements.forEach(el => observer.observe(el));

        // Banner slider
        function initSlider() {
            const slider = document.querySelector('.fe-banner-slider');
            const track = document.querySelector('.fe-banner-track');
            const slides = document.querySelectorAll('.fe-banner-slide');
            const dots = document.querySelectorAll('.fe-banner-dot');
            const prevBtns = document.querySelectorAll('.fe-banner-prev');
            const nextBtns = document.querySelectorAll('.fe-banner-next');
            const counterEl = document.getElementById('feBannerCurrentIdx');
            const progressBar = document.getElementById('feBannerProgressBar');
            if (!track || !slides.length) return;

            let current = 0;
            const total = slides.length;
            let timer = null;

            function restartProgress() {
                if (!progressBar || total <= 1) return;
                progressBar.style.animation = 'none';
                void progressBar.offsetWidth;
                progressBar.style.animation = 'feBannerProgress 5s linear forwards';
                progressBar.style.animationPlayState = 'running';
            }

            function goTo(i) {
                current = (i + total) % total;
                const dir = document.documentElement.dir === 'rtl' ? 1 : -1;
                track.style.transform = `translateX(${dir * current * 100}%)`;
                slides.forEach((s, idx) => s.classList.toggle('active', idx === current));
                dots.forEach((d, idx) => d.classList.toggle('active', idx === current));
                if (counterEl) {
                    counterEl.textContent = String(current + 1).padStart(2, '0');
                }
                restartProgress();
            }

            function startAuto() {
                if (total <= 1) return;
                stopAuto();
                restartProgress();
                timer = setInterval(() => goTo(current + 1), 5000);
            }

            function stopAuto() {
                if (timer) {
                    clearInterval(timer);
                    timer = null;
                }
                if (progressBar) {
                    progressBar.style.animationPlayState = 'paused';
                }
            }

            dots.forEach((d, i) => d.addEventListener('click', () => { goTo(i); startAuto(); }));
            prevBtns.forEach(btn => btn.addEventListener('click', () => { goTo(current - 1); startAuto(); }));
            nextBtns.forEach(btn => btn.addEventListener('click', () => { goTo(current + 1); startAuto(); }));

            if (slider) {
                slider.addEventListener('mouseenter', stopAuto);
                slider.addEventListener('mouseleave', startAuto);

                slider.addEventListener('keydown', (e) => {
                    if (total <= 1) return;
                    const isRtl = document.documentElement.dir === 'rtl';
                    if (e.key === 'ArrowRight') {
                        goTo(isRtl ? current - 1 : current + 1);
                        startAuto();
                    } else if (e.key === 'ArrowLeft') {
                        goTo(isRtl ? current + 1 : current - 1);
                        startAuto();
                    }
                });

                let touchStartX = 0;
                slider.addEventListener('touchstart', (e) => {
                    touchStartX = e.changedTouches[0].screenX;
                    stopAuto();
                }, { passive: true });
                slider.addEventListener('touchend', (e) => {
                    const diff = e.changedTouches[0].screenX - touchStartX;
                    const isRtl = document.documentElement.dir === 'rtl';
                    if (Math.abs(diff) > 40) {
                        if ((diff < 0 && !isRtl) || (diff > 0 && isRtl)) {
                            goTo(current + 1);
                        } else {
                            goTo(current - 1);
                        }
                    }
                    startAuto();
                }, { passive: true });
            }

            slides[0].classList.add('active');
            startAuto();
        }
        document.addEventListener('DOMContentLoaded', initSlider);
    </script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/booking-draft-manager.js') }}"></script>

    {{-- Global Flash Messages --}}
    @if(session('error'))
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'error',
                    title: '{{ app()->getLocale() == "ar" ? "تنبيه" : "Alert" }}',
                    text: {!! json_encode(session('error')) !!},
                    confirmButtonText: '{{ app()->getLocale() == "ar" ? "حسناً" : "OK" }}',
                    confirmButtonColor: '#041741',
                    customClass: {
                        popup: 'fe-swal-popup'
                    }
                });
            });
        </script>
    @endif
    @if(session('success'))
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'success',
                    title: '{{ app()->getLocale() == "ar" ? "تم بنجاح" : "Success" }}',
                    text: {!! json_encode(session('success')) !!},
                    confirmButtonText: '{{ app()->getLocale() == "ar" ? "حسناً" : "OK" }}',
                    confirmButtonColor: '#041741',
                    timer: 4000,
                    timerProgressBar: true
                });
            });
        </script>
    @endif
    @if(session('info'))
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'info',
                    title: '{{ app()->getLocale() == "ar" ? "معلومة" : "Notice" }}',
                    text: {!! json_encode(session('info')) !!},
                    confirmButtonText: '{{ app()->getLocale() == "ar" ? "حسناً" : "OK" }}',
                    confirmButtonColor: '#041741'
                });
            });
        </script>
    @endif

    @stack('scripts')
</body>

</html>
