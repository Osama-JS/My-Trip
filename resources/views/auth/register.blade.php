@php
    $locale = session('locale', app()->getLocale());
    $dir = $locale === 'ar' ? 'rtl' : 'ltr';
    $otpMethod = \App\Models\Setting::get('otp_method', 'whatsapp');
    $siteName = \App\Models\Setting::get('site_name_' . $locale, config('app.name'));
    $maintenanceMode = \App\Models\Setting::get('auth_maintenance_mode') == '1';
    $secretKey = \App\Models\Setting::get('auth_maintenance_secret');
    $isBypassed = !empty($secretKey) && request()->query('secret') === $secretKey;
    $returnUrl = request('return_url') ?? session('url.intended') ?? '';
    $whitelistService = app(\App\Services\EmailWhitelistService::class);
    $whitelistEnabled = $whitelistService->isEnabled();
    $allowedDomains = $whitelistService->getAllowedDomains();
    $formattedAllowedDomains = $whitelistService->getFormattedAllowedDomains();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}" dir="{{ $dir }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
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

    <title>{{ __('Register') }} - {{ $siteName }}</title>

    <link rel="shortcut icon" type="image/png" href="{{ asset(\App\Models\Setting::get('site_favicon', 'images/favicon.png')) }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="{{ asset('icons/font-awesome/css/all.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}?v={{ filemtime(public_path('css/auth.css')) }}">

    <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
</head>
<body>

<div class="auth-shell">

    {{-- Brand Showcase Side --}}
    <aside class="auth-showcase" style="--auth-bg-image: url('{{ asset('images/auth-bg.jpeg') }}');">
        <div class="auth-showcase-top">
            <span class="auth-showcase-badge">
                <i class="fas fa-crown"></i>
                <span>{{ $siteName }} &bull; {{ __('Trusted Travel Platform') }}</span>
            </span>
        </div>

        <div class="auth-showcase-main">
            <h2 class="auth-showcase-title">
                {{ __("Join the World's") }}<br>
                <span>{{ __('Elite Travelers') }}</span>
            </h2>
            <p class="auth-showcase-desc">
                {{ __('Create your account and discover premium tour packages, easy flights and seamless hotel bookings across the globe.') }}
            </p>

            <div class="auth-features-grid">
                <div class="auth-feature-item">
                    <div class="auth-feature-icon"><i class="fas fa-bolt"></i></div>
                    <div class="auth-feature-title">{{ __('Instant Booking Confirmation') }}</div>
                    <div class="auth-feature-sub">{{ __('Direct e-tickets and verified hotel vouchers') }}</div>
                </div>
                <div class="auth-feature-item">
                    <div class="auth-feature-icon"><i class="fas fa-tags"></i></div>
                    <div class="auth-feature-title">{{ __('Exclusive Offers') }}</div>
                    <div class="auth-feature-sub">{{ __('Quick access with just one verification code') }}</div>
                </div>
                <div class="auth-feature-item">
                    <div class="auth-feature-icon"><i class="fas fa-headset"></i></div>
                    <div class="auth-feature-title">{{ __('24/7 Customer Support') }}</div>
                    <div class="auth-feature-sub">{{ __('Dedicated team ready to assist you anytime') }}</div>
                </div>
            </div>

            <div class="auth-trust-bar">
                <span class="auth-trust-item"><i class="fas fa-shield-alt"></i> {{ __('100% Secure Checkout') }}</span>
                <span class="auth-trust-item"><i class="fas fa-user-check"></i> {{ __('Complete your details for faster bookings') }}</span>
            </div>
        </div>
    </aside>

    {{-- Form Side --}}
    <main class="auth-panel">
        <div class="auth-topbar">
            <a href="{{ route('home') }}" class="auth-nav-pill">
                <i class="fas fa-arrow-left auth-back-arrow"></i>
                <span>{{ __('Back to Home') }}</span>
            </a>

            <div class="auth-topbar-actions">
                @if($locale === 'ar')
                    <a href="{{ route('lang.switch', 'en') }}" class="auth-nav-pill">
                        <i class="fas fa-globe"></i>
                        <span>English</span>
                    </a>
                @else
                    <a href="{{ route('lang.switch', 'ar') }}" class="auth-nav-pill">
                        <i class="fas fa-globe"></i>
                        <span>العربية</span>
                    </a>
                @endif

                <button type="button" class="auth-theme-btn" onclick="AuthUI.toggleTheme()" title="{{ __('Toggle Theme') }}" aria-label="{{ __('Toggle Theme') }}">
                    <i class="fas fa-moon auth-icon-dark"></i>
                    <i class="fas fa-sun auth-icon-light"></i>
                </button>
            </div>
        </div>

        <div class="auth-card-wrap">
            <div class="auth-card auth-card--wide">
                @if($maintenanceMode && !$isBypassed)
                    <div class="auth-maintenance">
                        <div class="auth-maintenance-icon">
                            <i class="fas fa-rocket"></i>
                        </div>
                        <h3>{{ __('Coming Soon') }}</h3>
                        <p>{{ __('We are preparing something amazing. Our new platform will be launched very soon.') }}</p>
                        <a href="{{ route('home') }}" class="auth-btn-primary" style="max-width: 220px; margin: 0 auto;">
                            <span>{{ __('Back to Home') }}</span>
                        </a>
                    </div>
                @else
                    <div class="auth-header">
                        <h1>{{ __('Create an Account') }}</h1>
                        <p>{{ __('Start your journey with us today.') }}</p>
                    </div>

                    {{-- Segmented Tabs --}}
                    <div class="auth-tabs" id="registerTabs" role="tablist">
                        <button type="button"
                                class="auth-tab-btn active"
                                data-auth-tab="guest-register"
                                role="tab"
                                aria-selected="true">
                            <i class="fas fa-user-clock"></i>
                            <span>{{ __('Guest Registration') }}</span>
                        </button>

                        <button type="button"
                                class="auth-tab-btn"
                                data-auth-tab="full-register"
                                role="tab"
                                aria-selected="false">
                            <i class="fas fa-user-check"></i>
                            <span>{{ __('Full Registration') }}</span>
                        </button>
                    </div>

                    {{-- Tab 1: Guest Registration --}}
                    <div class="auth-tab-pane active" data-auth-pane="guest-register" role="tabpanel">
                        <div id="guest-otp-request-section">
                            @if($otpMethod === 'email')
                                <div class="auth-callout auth-callout--info">
                                    <i class="fas fa-envelope-open-text"></i>
                                    <span>{{ __('A verification code will be sent to your email.') }}</span>
                                </div>

                                <div class="auth-form-group">
                                    <label class="auth-label" for="guest_email_input">{{ __('Email Address') }}</label>
                                    <div class="auth-input-wrap">
                                        <i class="fas fa-envelope auth-input-icon"></i>
                                        <input type="email" id="guest_email_input" class="auth-input" placeholder="name@example.com" autocomplete="email" required>
                                    </div>
                                    @if($whitelistEnabled && !empty($allowedDomains))
                                        <small class="auth-hint" style="display:block;margin-top:6px;font-size:12px;color:var(--auth-muted);">
                                            <i class="fas fa-info-circle"></i> {{ __('Allowed email domains:') }} <span dir="ltr">{{ $formattedAllowedDomains }}</span>
                                        </small>
                                    @endif
                                    <div class="auth-field-error" id="guest_phone_error"></div>
                                </div>

                                <button type="button" id="btn-guest-request-otp" class="auth-btn-primary">
                                    <i class="fas fa-envelope"></i>
                                    <span>{{ __('Register via Email') }}</span>
                                </button>
                            @else
                                <div class="auth-callout auth-callout--whatsapp">
                                    <i class="fab fa-whatsapp"></i>
                                    <span>{{ __('A verification code will be sent to your WhatsApp.') }}</span>
                                </div>

                                <div class="auth-form-group">
                                    <label class="auth-label" for="guest_phone_input">{{ __('Phone Number') }}</label>
                                    <div class="auth-country-picker" dir="ltr" id="guest_phone_wrapper">
                                        <button type="button" class="auth-country-btn" id="guestPickerBtn" aria-label="Country Code">
                                            <span id="guestSelectedFlag">🇸🇦</span>
                                            <span id="guestSelectedDial">+966</span>
                                            <i class="fas fa-chevron-down"></i>
                                        </button>
                                        <div class="auth-country-dropdown" id="guestDropdown">
                                            <input type="text" class="auth-country-search" id="guestCountrySearch" placeholder="{{ __('Search country...') }}" autocomplete="off">
                                            <div class="auth-country-list" id="guestCountryList"></div>
                                        </div>
                                        <input type="tel" id="guest_phone_input" class="auth-country-input" placeholder="500000000" inputmode="tel" autocomplete="tel-national" required>
                                        <input type="hidden" id="guest_country_code" value="966">
                                    </div>
                                    <div class="auth-field-error" id="guest_phone_error"></div>
                                </div>

                                <button type="button" id="btn-guest-request-otp" class="auth-btn-primary">
                                    <i class="fab fa-whatsapp"></i>
                                    <span>{{ __('Register via WhatsApp') }}</span>
                                </button>
                            @endif
                        </div>

                        <div id="guest-otp-verify-section" style="display: none;">
                            <div class="auth-alert auth-alert--info">
                                <i class="fas fa-shield-alt" style="margin-top: 2px;"></i>
                                <span>{{ $otpMethod === 'email' ? __('An OTP has been sent to your email.') : __('An OTP has been sent to your WhatsApp.') }}</span>
                            </div>

                            <div class="text-center">
                                <div class="auth-otp-target">
                                    <i class="fas fa-check-circle" style="color: var(--auth-success);"></i>
                                    <span>{{ __('Sent to') }}: <strong id="guest-otp-target" dir="ltr"></strong></span>
                                </div>
                            </div>

                            <div class="auth-form-group">
                                <label class="auth-label" for="guest_otp_input">{{ __('OTP Code') }}</label>
                                <input type="text"
                                       id="guest_otp_input"
                                       class="auth-otp-input"
                                       dir="ltr"
                                       inputmode="numeric"
                                       autocomplete="one-time-code"
                                       placeholder="••••••"
                                       maxlength="6"
                                       required>
                                <div class="auth-field-error" id="guest_otp_error"></div>
                            </div>

                            <button type="button" id="btn-guest-verify-otp" class="auth-btn-primary">
                                <span>{{ __('Verify & Register') }}</span>
                                <i class="fas fa-check"></i>
                            </button>

                            <div class="auth-resend-row">
                                <button type="button" id="btn-guest-resend-otp" class="auth-resend-btn" disabled>
                                    <i class="fas fa-redo-alt"></i>
                                    <span>{{ __('Resend OTP') }}</span>
                                    <span id="guest-resend-timer">(40s)</span>
                                </button>
                                <a href="#" id="btn-guest-back" class="auth-back-link">
                                    <i class="fas fa-arrow-left"></i>
                                    <span>{{ $otpMethod === 'email' ? __('Change Email Address') : __('Change Phone Number') }}</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    {{-- Tab 2: Full Registration --}}
                    <div class="auth-tab-pane" data-auth-pane="full-register" role="tabpanel">
                        <div id="full-otp-request-section">
                            <div class="auth-row-2">
                                <div class="auth-form-group">
                                    <label class="auth-label" for="full_first_name">{{ __('First Name') }}</label>
                                    <div class="auth-input-wrap">
                                        <i class="fas fa-user auth-input-icon"></i>
                                        <input type="text" id="full_first_name" class="auth-input" value="{{ old('first_name') }}" placeholder="{{ __('First Name') }}" autocomplete="given-name" required>
                                    </div>
                                </div>

                                <div class="auth-form-group">
                                    <label class="auth-label" for="full_last_name">{{ __('Last Name') }}</label>
                                    <div class="auth-input-wrap">
                                        <i class="fas fa-user auth-input-icon"></i>
                                        <input type="text" id="full_last_name" class="auth-input" value="{{ old('last_name') }}" placeholder="{{ __('Last Name') }}" autocomplete="family-name" required>
                                    </div>
                                </div>
                            </div>

                            <div class="auth-form-group">
                                <label class="auth-label" for="full_email">{{ __('Email Address') }}</label>
                                <div class="auth-input-wrap">
                                    <i class="fas fa-envelope auth-input-icon"></i>
                                    <input type="email" id="full_email" class="auth-input" value="{{ old('email') }}" placeholder="name@example.com" autocomplete="email" required>
                                </div>
                                @if($whitelistEnabled && !empty($allowedDomains))
                                    <small class="auth-hint" style="display:block;margin-top:6px;font-size:12px;color:var(--auth-muted);">
                                        <i class="fas fa-info-circle"></i> {{ __('Allowed email domains:') }} <span dir="ltr">{{ $formattedAllowedDomains }}</span>
                                    </small>
                                @endif
                            </div>

                            <div class="auth-form-group">
                                <label class="auth-label" for="full_phone_input">{{ __('Phone Number') }}</label>
                                <div class="auth-country-picker" dir="ltr" id="full_phone_wrapper">
                                    <button type="button" class="auth-country-btn" id="fullPickerBtn" aria-label="Country Code">
                                        <span id="fullSelectedFlag">🇸🇦</span>
                                        <span id="fullSelectedDial">+966</span>
                                        <i class="fas fa-chevron-down"></i>
                                    </button>
                                    <div class="auth-country-dropdown" id="fullDropdown">
                                        <input type="text" class="auth-country-search" id="fullCountrySearch" placeholder="{{ __('Search country...') }}" autocomplete="off">
                                        <div class="auth-country-list" id="fullCountryList"></div>
                                    </div>
                                    <input type="tel" id="full_phone_input" class="auth-country-input" placeholder="500000000" inputmode="tel" autocomplete="tel-national" required>
                                    <input type="hidden" id="full_country_code" value="966">
                                </div>
                            </div>

                            <div class="auth-row-2">
                                <div class="auth-form-group">
                                    <label class="auth-label" for="full_password">{{ __('Password') }}</label>
                                    <div class="auth-input-wrap">
                                        <i class="fas fa-lock auth-input-icon"></i>
                                        <input type="password" id="full_password" class="auth-input auth-input--has-toggle" placeholder="••••••••" minlength="8" autocomplete="new-password" required>
                                        <button type="button" class="auth-eye-btn" data-toggle-password="full_password" aria-label="{{ __('Password') }}" aria-pressed="false">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="auth-form-group">
                                    <label class="auth-label" for="full_password_confirmation">{{ __('Confirm Password') }}</label>
                                    <div class="auth-input-wrap">
                                        <i class="fas fa-lock auth-input-icon"></i>
                                        <input type="password" id="full_password_confirmation" class="auth-input auth-input--has-toggle" placeholder="••••••••" minlength="8" autocomplete="new-password" required>
                                        <button type="button" class="auth-eye-btn" data-toggle-password="full_password_confirmation" aria-label="{{ __('Confirm Password') }}" aria-pressed="false">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            {{-- Password Strength & Match --}}
                            <div class="auth-strength-wrap" id="fullPasswordStrength" data-level="0">
                                <div class="auth-strength-bars">
                                    <div class="auth-strength-bar"></div>
                                    <div class="auth-strength-bar"></div>
                                    <div class="auth-strength-bar"></div>
                                    <div class="auth-strength-bar"></div>
                                </div>
                                <div class="auth-strength-meta">
                                    <span id="fullStrengthText">{{ __('Password Strength') }}</span>
                                    <span class="auth-match-hint" id="fullMatchHint"></span>
                                </div>
                            </div>

                            <div class="auth-field-error" id="full_error_msg" style="margin-bottom: 1rem;"></div>

                            <button type="button" id="btn-full-request-otp" class="auth-btn-primary">
                                <span>{{ __('Register') }}</span>
                                <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>

                        <div id="full-otp-verify-section" style="display: none;">
                            <div class="auth-alert auth-alert--info">
                                <i class="fas fa-shield-alt" style="margin-top: 2px;"></i>
                                <span>{{ $otpMethod === 'email' ? __('An OTP has been sent to your email to verify your account.') : __('An OTP has been sent to your WhatsApp to verify your account.') }}</span>
                            </div>

                            <div class="text-center">
                                <div class="auth-otp-target">
                                    <i class="fas fa-check-circle" style="color: var(--auth-success);"></i>
                                    <span>{{ __('Sent to') }}: <strong id="full-otp-target" dir="ltr"></strong></span>
                                </div>
                            </div>

                            <div class="auth-form-group">
                                <label class="auth-label" for="full_otp_input">{{ __('OTP Code') }}</label>
                                <input type="text"
                                       id="full_otp_input"
                                       class="auth-otp-input"
                                       dir="ltr"
                                       inputmode="numeric"
                                       autocomplete="one-time-code"
                                       placeholder="••••••"
                                       maxlength="6"
                                       required>
                                <div class="auth-field-error" id="full_otp_error"></div>
                            </div>

                            <button type="button" id="btn-full-verify-otp" class="auth-btn-primary">
                                <span>{{ __('Verify & Complete Registration') }}</span>
                                <i class="fas fa-check"></i>
                            </button>

                            <div class="auth-resend-row">
                                <button type="button" id="btn-full-resend-otp" class="auth-resend-btn" disabled>
                                    <i class="fas fa-redo-alt"></i>
                                    <span>{{ __('Resend OTP') }}</span>
                                    <span id="full-resend-timer">(40s)</span>
                                </button>
                                <a href="#" id="btn-full-back" class="auth-back-link">
                                    <i class="fas fa-arrow-left"></i>
                                    <span>{{ __('Edit Details') }}</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="auth-footer-switch">
                        <span>{{ __('Already have an account?') }}</span>
                        <a href="{{ route('login', request()->has('secret') ? ['secret' => request()->query('secret')] : (request()->has('return_url') ? ['return_url' => request()->query('return_url')] : [])) }}">
                            {{ __('Sign In') }}
                        </a>
                    </div>
                @endif
            </div>
        </div>

        <div class="auth-copyright">
            &copy; {{ date('Y') }} {{ $siteName }}. {{ __('All rights reserved.') }}
        </div>
    </main>
</div>

<script src="{{ asset('js/auth-common.js') }}?v={{ filemtime(public_path('js/auth-common.js')) }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    AuthUI.initTabs('#registerTabs');
    AuthUI.initPasswordToggles();
    AuthUI.initOtpInput('guest_otp_input');
    AuthUI.initOtpInput('full_otp_input');

    AuthUI.initCountryPicker({
        btnId: 'guestPickerBtn',
        dropdownId: 'guestDropdown',
        searchId: 'guestCountrySearch',
        listId: 'guestCountryList',
        flagId: 'guestSelectedFlag',
        dialId: 'guestSelectedDial',
        hiddenId: 'guest_country_code',
        wrapperId: 'guest_phone_wrapper',
        phoneId: 'guest_phone_input'
    });

    AuthUI.initCountryPicker({
        btnId: 'fullPickerBtn',
        dropdownId: 'fullDropdown',
        searchId: 'fullCountrySearch',
        listId: 'fullCountryList',
        flagId: 'fullSelectedFlag',
        dialId: 'fullSelectedDial',
        hiddenId: 'full_country_code',
        wrapperId: 'full_phone_wrapper',
        phoneId: 'full_phone_input'
    });

    AuthUI.initPasswordStrength({
        passwordId: 'full_password',
        confirmId: 'full_password_confirmation',
        meterId: 'fullPasswordStrength',
        textId: 'fullStrengthText',
        matchId: 'fullMatchHint',
        labels: {
            idle: @json(__('Password Strength')),
            weak: @json(__('Weak')),
            fair: @json(__('Fair')),
            good: @json(__('Good')),
            strong: @json(__('Strong')),
            match: @json(__('Passwords match')),
            mismatch: @json(__('Passwords do not match'))
        }
    });
});

$(function () {
    const otpMethod = @json($otpMethod);
    const returnUrl = @json($returnUrl);
    const csrfToken = @json(csrf_token());
    const whitelistEnabled = @json($whitelistEnabled);
    const allowedDomains = @json($allowedDomains);
    const whitelistErrorMsg = @json($whitelistEnabled && !empty($allowedDomains) ? $whitelistService->getErrorMessage() : '');

    function isEmailDomainAllowed(email) {
        if (!whitelistEnabled || !Array.isArray(allowedDomains) || allowedDomains.length === 0) {
            return true;
        }
        const atIndex = email.lastIndexOf('@');
        if (atIndex === -1) return false;
        const domain = email.slice(atIndex + 1).trim().toLowerCase();
        return allowedDomains.includes(domain);
    }

    const guestTimer = AuthUI.createResendTimer({
        btnId: 'btn-guest-resend-otp',
        timerId: 'guest-resend-timer',
        duration: 40
    });

    const fullTimer = AuthUI.createResendTimer({
        btnId: 'btn-full-resend-otp',
        timerId: 'full-resend-timer',
        duration: 40
    });

    function showError(selector, msg) {
        $(selector).html('<i class="fas fa-exclamation-circle"></i><span>' + $('<div>').text(msg).html() + '</span>').addClass('is-visible');
    }

    function hideError(selector) {
        $(selector).removeClass('is-visible').empty();
    }

    // ── Guest Registration Flow ──
    let guestPhone = '';
    let guestCountryCode = '';
    let guestEmail = '';

    function requestGuestOtp() {
        hideError('#guest_phone_error');
        let payload = {};
        let targetDisplay = '';

        if (otpMethod === 'email') {
            const email = ($('#guest_email_input').val() || '').trim();
            if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                showError('#guest_phone_error', @json(__('Please enter a valid email address')));
                return;
            }
            if (!isEmailDomainAllowed(email)) {
                showError('#guest_phone_error', whitelistErrorMsg);
                return;
            }
            payload = { email: email, _token: csrfToken };
            targetDisplay = email;
            guestEmail = email;
        } else {
            let phone = ($('#guest_phone_input').val() || '').trim().replace(/\s+/g, '');
            if (phone.startsWith('0')) {
                phone = phone.substring(1);
            }
            const countryCode = '+' + ($('#guest_country_code').val() || '966');
            if (!phone || phone.length < 6) {
                showError('#guest_phone_error', @json(__('Please enter a valid phone number')));
                return;
            }
            payload = { phone: phone, country_code: countryCode, _token: csrfToken };
            targetDisplay = countryCode + ' ' + phone;
            guestPhone = phone;
            guestCountryCode = countryCode;
        }

        const btn = $('#btn-guest-request-otp');
        const originalHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i><span>' + @json(__('Sending...')) + '</span>');

        $.ajax({
            url: @json(route('web.request.otp')),
            method: 'POST',
            data: payload,
            success: function () {
                $('#guest-otp-target').text(targetDisplay);
                $('#guest-otp-request-section').slideUp(200);
                $('#guest-otp-verify-section').slideDown(220, function () {
                    $('#guest_otp_input').trigger('focus');
                });
                btn.html(originalHtml).prop('disabled', false);
                guestTimer.start();
            },
            error: function (err) {
                const msg = AuthUI.extractAjaxError(err, @json(__('Failed to send OTP')));
                showError('#guest_phone_error', msg);
                btn.html(originalHtml).prop('disabled', false);
            }
        });
    }

    function verifyGuestOtp() {
        const otp = ($('#guest_otp_input').val() || '').trim();
        if (!otp) {
            showError('#guest_otp_error', @json(__('OTP is required')));
            return;
        }
        hideError('#guest_otp_error');

        const btn = $('#btn-guest-verify-otp');
        const originalHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

        const payload = otpMethod === 'email'
            ? { email: guestEmail, otp_code: otp, return_url: returnUrl, _token: csrfToken }
            : { phone: guestPhone, country_code: guestCountryCode, otp_code: otp, return_url: returnUrl, _token: csrfToken };

        $.ajax({
            url: @json(route('web.verify.otp')),
            method: 'POST',
            data: payload,
            success: function (res) {
                if (res && res.success) {
                    window.location.href = res.redirect || '/';
                } else {
                    showError('#guest_otp_error', (res && res.message) || @json(__('Invalid OTP')));
                    btn.html(originalHtml).prop('disabled', false);
                }
            },
            error: function (err) {
                const msg = AuthUI.extractAjaxError(err, @json(__('Invalid OTP')));
                showError('#guest_otp_error', msg);
                btn.html(originalHtml).prop('disabled', false);
            }
        });
    }

    $('#btn-guest-request-otp').on('click', requestGuestOtp);
    $('#btn-guest-resend-otp').on('click', requestGuestOtp);
    $('#btn-guest-verify-otp').on('click', verifyGuestOtp);

    $('#guest_email_input, #guest_phone_input').on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            requestGuestOtp();
        }
    });

    $('#guest_otp_input').on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            verifyGuestOtp();
        }
    });

    $('#btn-guest-back').on('click', function (e) {
        e.preventDefault();
        guestTimer.reset();
        $('#guest_otp_input').val('');
        hideError('#guest_otp_error');
        $('#guest-otp-verify-section').slideUp(200);
        $('#guest-otp-request-section').slideDown(220);
    });

    // ── Full Registration Flow ──
    let fullPhone = '';
    let fullCountryCode = '';
    let fullEmail = '';

    function requestFullOtp() {
        hideError('#full_error_msg');

        const fname = ($('#full_first_name').val() || '').trim();
        const lname = ($('#full_last_name').val() || '').trim();
        const email = ($('#full_email').val() || '').trim();
        const pass = $('#full_password').val() || '';
        const passConf = $('#full_password_confirmation').val() || '';

        let phone = ($('#full_phone_input').val() || '').trim().replace(/\s+/g, '');
        if (phone.startsWith('0')) {
            phone = phone.substring(1);
        }
        const countryCode = '+' + ($('#full_country_code').val() || '966');

        if (!fname || !lname || !email || !pass || !passConf || !phone) {
            showError('#full_error_msg', @json(__('Please fill all required fields')));
            return;
        }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            showError('#full_error_msg', @json(__('Please enter a valid email address')));
            return;
        }
        if (!isEmailDomainAllowed(email)) {
            showError('#full_error_msg', whitelistErrorMsg);
            return;
        }
        if (pass.length < 8) {
            showError('#full_error_msg', @json(__('Password must be at least 8 characters')));
            return;
        }
        if (pass !== passConf) {
            showError('#full_error_msg', @json(__('Passwords do not match')));
            return;
        }

        const btn = $('#btn-full-request-otp');
        const originalHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i><span>' + @json(__('Sending...')) + '</span>');

        $.ajax({
            url: @json(route('web.register.request.otp')),
            method: 'POST',
            data: {
                first_name: fname,
                last_name: lname,
                email: email,
                password: pass,
                password_confirmation: passConf,
                phone: phone,
                country_code: countryCode,
                _token: csrfToken
            },
            success: function () {
                fullPhone = phone;
                fullCountryCode = countryCode;
                fullEmail = email;
                const targetDisplay = otpMethod === 'email' ? email : (countryCode + ' ' + phone);
                $('#full-otp-target').text(targetDisplay);

                $('#full-otp-request-section').slideUp(200);
                $('#full-otp-verify-section').slideDown(220, function () {
                    $('#full_otp_input').trigger('focus');
                });
                btn.html(originalHtml).prop('disabled', false);
                fullTimer.start();
            },
            error: function (err) {
                const msg = AuthUI.extractAjaxError(err, @json(__('Failed to send OTP')));
                showError('#full_error_msg', msg);
                btn.html(originalHtml).prop('disabled', false);
            }
        });
    }

    function verifyFullOtp() {
        const otp = ($('#full_otp_input').val() || '').trim();
        if (!otp) {
            showError('#full_otp_error', @json(__('OTP is required')));
            return;
        }
        hideError('#full_otp_error');

        const btn = $('#btn-full-verify-otp');
        const originalHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

        $.ajax({
            url: @json(route('web.register.verify.otp')),
            method: 'POST',
            data: {
                phone: fullPhone,
                country_code: fullCountryCode,
                email: fullEmail,
                otp_code: otp,
                return_url: returnUrl,
                _token: csrfToken
            },
            success: function (res) {
                if (res && res.success) {
                    window.location.href = res.redirect || '/';
                } else {
                    showError('#full_otp_error', (res && res.message) || @json(__('Invalid OTP')));
                    btn.html(originalHtml).prop('disabled', false);
                }
            },
            error: function (err) {
                const msg = AuthUI.extractAjaxError(err, @json(__('Invalid OTP')));
                showError('#full_otp_error', msg);
                btn.html(originalHtml).prop('disabled', false);
            }
        });
    }

    $('#btn-full-request-otp').on('click', requestFullOtp);
    $('#btn-full-resend-otp').on('click', requestFullOtp);
    $('#btn-full-verify-otp').on('click', verifyFullOtp);

    $('#full_otp_input').on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            verifyFullOtp();
        }
    });

    $('#btn-full-back').on('click', function (e) {
        e.preventDefault();
        fullTimer.reset();
        $('#full_otp_input').val('');
        hideError('#full_otp_error');
        $('#full-otp-verify-section').slideUp(200);
        $('#full-otp-request-section').slideDown(220);
    });
});
</script>
</body>
</html>
