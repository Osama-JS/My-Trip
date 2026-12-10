@php
    $locale = session('locale', app()->getLocale());
    $dir = $locale === 'ar' ? 'rtl' : 'ltr';
    $otpMethod = \App\Models\Setting::get('otp_method', 'whatsapp');
    $siteName = \App\Models\Setting::get('site_name_' . $locale, config('app.name'));
    $maintenanceMode = \App\Models\Setting::get('auth_maintenance_mode') == '1';
    $secretKey = \App\Models\Setting::get('auth_maintenance_secret');
    $isBypassed = !empty($secretKey) && request()->query('secret') === $secretKey;
    $openEmailTab = (isset($errors) && ($errors->has('email') || $errors->has('password'))) || old('email') !== null;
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

    <title>{{ __('Login') }} - {{ $siteName }}</title>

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
                <i class="fas fa-shield-alt"></i>
                <span>{{ $siteName }} &bull; {{ __('Trusted Travel Platform') }}</span>
            </span>
        </div>

        <div class="auth-showcase-main">
            <h2 class="auth-showcase-title">
                {{ __('Start Your Next') }}<br>
                <span>{{ __('Adventure Details') }}</span>
            </h2>
            <p class="auth-showcase-desc">
                {{ __('Manage your flights, bookings, and entire platform efficiently.') }}
            </p>

            <div class="auth-features-grid">
                <div class="auth-feature-item">
                    <div class="auth-feature-icon"><i class="fas fa-plane-departure"></i></div>
                    <div class="auth-feature-title">{{ __('Instant Flights') }}</div>
                    <div class="auth-feature-sub">{{ __('Book flights from 900+ airlines in seconds') }}</div>
                </div>
                <div class="auth-feature-item">
                    <div class="auth-feature-icon"><i class="fas fa-hotel"></i></div>
                    <div class="auth-feature-title">{{ __('Global Hotels') }}</div>
                    <div class="auth-feature-sub">{{ __('Best rates across thousands of verified stays') }}</div>
                </div>
                <div class="auth-feature-item">
                    <div class="auth-feature-icon"><i class="fas fa-lock"></i></div>
                    <div class="auth-feature-title">{{ __('100% Secure Checkout') }}</div>
                    <div class="auth-feature-sub">{{ __('Encrypted checkout via Mada, Visa, Tabby & Tamara') }}</div>
                </div>
            </div>

            <div class="auth-trust-bar">
                <span class="auth-trust-item"><i class="fas fa-check-circle"></i> {{ __('Instant Booking Confirmation') }}</span>
                <span class="auth-trust-item"><i class="fas fa-headset"></i> {{ __('24/7 Customer Support') }}</span>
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
            <div class="auth-card">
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
                        <h1>{{ __('Welcome Back!') }}</h1>
                        <p>{{ __('Please sign in to continue.') }}</p>
                    </div>

                    @if (session('status'))
                        <div class="auth-alert auth-alert--success">
                            <i class="fas fa-check-circle" style="margin-top: 2px;"></i>
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif

                    {{-- Segmented Tabs --}}
                    <div class="auth-tabs" id="loginTabs" role="tablist">
                        <button type="button"
                                class="auth-tab-btn {{ !$openEmailTab ? 'active' : '' }}"
                                data-auth-tab="otp-login"
                                role="tab"
                                aria-selected="{{ !$openEmailTab ? 'true' : 'false' }}">
                            @if($otpMethod === 'email')
                                <i class="fas fa-envelope-open-text"></i>
                                <span>{{ __('Email (OTP)') }}</span>
                            @else
                                <i class="fab fa-whatsapp"></i>
                                <span>{{ __('Phone (OTP)') }}</span>
                            @endif
                        </button>

                        <button type="button"
                                class="auth-tab-btn {{ $openEmailTab ? 'active' : '' }}"
                                data-auth-tab="email-login"
                                role="tab"
                                aria-selected="{{ $openEmailTab ? 'true' : 'false' }}">
                            <i class="fas fa-key"></i>
                            <span>{{ __('Email & Password') }}</span>
                        </button>
                    </div>

                    {{-- Tab 1: OTP Login --}}
                    <div class="auth-tab-pane {{ !$openEmailTab ? 'active' : '' }}" data-auth-pane="otp-login" role="tabpanel">
                        <div id="otp-request-section">
                            @if($otpMethod === 'email')
                                <div class="auth-callout auth-callout--info">
                                    <i class="fas fa-envelope-open-text"></i>
                                    <span>{{ __('A verification code will be sent to your email.') }}</span>
                                </div>

                                <div class="auth-form-group">
                                    <label class="auth-label" for="email_input">{{ __('Email Address') }}</label>
                                    <div class="auth-input-wrap">
                                        <i class="fas fa-envelope auth-input-icon"></i>
                                        <input type="email" id="email_input" class="auth-input" placeholder="name@example.com" autocomplete="email" required>
                                    </div>
                                    @if($whitelistEnabled && !empty($allowedDomains))
                                        <small class="auth-hint" style="display:block;margin-top:6px;font-size:12px;color:var(--auth-muted);">
                                            <i class="fas fa-info-circle"></i> {{ __('Allowed email domains:') }} <span dir="ltr">{{ $formattedAllowedDomains }}</span>
                                        </small>
                                    @endif
                                    <div class="auth-field-error" id="phone_error"></div>
                                </div>

                                <button type="button" id="btn-request-otp" class="auth-btn-primary">
                                    <i class="fas fa-paper-plane"></i>
                                    <span>{{ __('Send OTP via Email') }}</span>
                                </button>
                            @else
                                <div class="auth-callout auth-callout--whatsapp">
                                    <i class="fab fa-whatsapp"></i>
                                    <span>{{ __('The OTP code will be sent via WhatsApp') }}</span>
                                </div>

                                <div class="auth-form-group">
                                    <label class="auth-label" for="phone_input">{{ __('Phone Number') }}</label>
                                    <div class="auth-country-picker" dir="ltr" id="login_phone_wrapper">
                                        <button type="button" class="auth-country-btn" id="countryPickerBtn" aria-label="Country Code">
                                            <span id="selectedFlag">🇸🇦</span>
                                            <span id="selectedDial">+966</span>
                                            <i class="fas fa-chevron-down"></i>
                                        </button>
                                        <div class="auth-country-dropdown" id="countryDropdown">
                                            <input type="text" class="auth-country-search" id="countrySearch" placeholder="{{ __('Search country...') }}" autocomplete="off">
                                            <div class="auth-country-list" id="countryList"></div>
                                        </div>
                                        <input type="tel" id="phone_input" class="auth-country-input" placeholder="500000000" inputmode="tel" autocomplete="tel-national" required>
                                        <input type="hidden" id="country_code" value="966">
                                    </div>
                                    <div class="auth-field-error" id="phone_error"></div>
                                </div>

                                <button type="button" id="btn-request-otp" class="auth-btn-primary">
                                    <i class="fab fa-whatsapp"></i>
                                    <span>{{ __('Send OTP via WhatsApp') }}</span>
                                </button>
                            @endif
                        </div>

                        <div id="otp-verify-section" style="display: none;">
                            <div class="auth-alert auth-alert--info">
                                <i class="fas fa-shield-alt" style="margin-top: 2px;"></i>
                                <span>{{ $otpMethod === 'email' ? __('An OTP has been sent to your email.') : __('An OTP has been sent to your WhatsApp.') }}</span>
                            </div>

                            <div class="text-center">
                                <div class="auth-otp-target">
                                    <i class="fas fa-check-circle" style="color: var(--auth-success);"></i>
                                    <span>{{ __('Sent to') }}: <strong id="login-otp-target" dir="ltr"></strong></span>
                                </div>
                            </div>

                            <div class="auth-form-group">
                                <label class="auth-label" for="otp_input">{{ __('OTP Code') }}</label>
                                <input type="text"
                                       id="otp_input"
                                       class="auth-otp-input"
                                       dir="ltr"
                                       inputmode="numeric"
                                       autocomplete="one-time-code"
                                       placeholder="••••••"
                                       maxlength="6"
                                       required>
                                <div class="auth-field-error" id="otp_error"></div>
                            </div>

                            <button type="button" id="btn-verify-otp" class="auth-btn-primary">
                                <span>{{ __('Verify & Login') }}</span>
                                <i class="fas fa-check"></i>
                            </button>

                            <div class="auth-resend-row">
                                <button type="button" id="btn-login-resend-otp" class="auth-resend-btn" disabled>
                                    <i class="fas fa-redo-alt"></i>
                                    <span>{{ __('Resend OTP') }}</span>
                                    <span id="login-resend-timer">(40s)</span>
                                </button>
                                <a href="#" id="btn-back-to-phone" class="auth-back-link">
                                    <i class="fas fa-arrow-left"></i>
                                    <span>{{ $otpMethod === 'email' ? __('Change Email Address') : __('Change Phone Number') }}</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    {{-- Tab 2: Email & Password Login --}}
                    <div class="auth-tab-pane {{ $openEmailTab ? 'active' : '' }}" data-auth-pane="email-login" role="tabpanel">
                        <form method="POST" action="{{ route('login', request()->has('secret') ? ['secret' => request()->query('secret')] : []) }}">
                            @csrf
                            @if($returnUrl !== '')
                                <input type="hidden" name="return_url" value="{{ $returnUrl }}">
                            @endif

                            <div class="auth-form-group">
                                <label class="auth-label" for="login_email">{{ __('Email Address') }}</label>
                                <div class="auth-input-wrap">
                                    <i class="fas fa-envelope auth-input-icon"></i>
                                    <input type="email"
                                           id="login_email"
                                           name="email"
                                           class="auth-input"
                                           value="{{ old('email') }}"
                                           placeholder="name@example.com"
                                           autocomplete="email"
                                           required>
                                </div>
                                @error('email')
                                    <div class="auth-field-error is-visible">
                                        <i class="fas fa-exclamation-circle"></i>
                                        <span>{{ $message }}</span>
                                    </div>
                                @enderror
                            </div>

                            <div class="auth-form-group">
                                <label class="auth-label" for="login_password">{{ __('Password') }}</label>
                                <div class="auth-input-wrap">
                                    <i class="fas fa-lock auth-input-icon"></i>
                                    <input type="password"
                                           id="login_password"
                                           name="password"
                                           class="auth-input auth-input--has-toggle"
                                           placeholder="••••••••"
                                           autocomplete="current-password"
                                           required>
                                    <button type="button" class="auth-eye-btn" data-toggle-password="login_password" aria-label="{{ __('Password') }}" aria-pressed="false">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                @error('password')
                                    <div class="auth-field-error is-visible">
                                        <i class="fas fa-exclamation-circle"></i>
                                        <span>{{ $message }}</span>
                                    </div>
                                @enderror
                            </div>

                            <div class="auth-meta-row">
                                <label class="auth-checkbox-label" for="remember_me">
                                    <input type="checkbox" name="remember" id="remember_me" {{ old('remember') ? 'checked' : '' }}>
                                    <span>{{ __('Remember me') }}</span>
                                </label>

                                @if (Route::has('password.request'))
                                    <a href="{{ route('password.request') }}" class="auth-forgot-link">{{ __('Forgot Password?') }}</a>
                                @endif
                            </div>

                            <button type="submit" class="auth-btn-primary">
                                <span>{{ __('Sign In') }}</span>
                                <i class="fas fa-arrow-right"></i>
                            </button>
                        </form>
                    </div>

                    <div class="auth-footer-switch">
                        <span>{{ __("Don't have an account?") }}</span>
                        <a href="{{ route('register', request()->has('secret') ? ['secret' => request()->query('secret')] : (request()->has('return_url') ? ['return_url' => request()->query('return_url')] : [])) }}">
                            {{ __('Create New Account') }}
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
    AuthUI.initTabs('#loginTabs');
    AuthUI.initPasswordToggles();
    AuthUI.initOtpInput('otp_input');
    AuthUI.initCountryPicker({
        btnId: 'countryPickerBtn',
        dropdownId: 'countryDropdown',
        searchId: 'countrySearch',
        listId: 'countryList',
        flagId: 'selectedFlag',
        dialId: 'selectedDial',
        hiddenId: 'country_code',
        wrapperId: 'login_phone_wrapper',
        phoneId: 'phone_input'
    });
});

$(function () {
    const otpMethod = @json($otpMethod);
    const returnUrl = @json($returnUrl);
    const csrfToken = @json(csrf_token());
    const resendTimer = AuthUI.createResendTimer({
        btnId: 'btn-login-resend-otp',
        timerId: 'login-resend-timer',
        duration: 40
    });

    let currentPhone = '';
    let currentCountryCode = '';
    let currentEmail = '';

    function showError(selector, msg) {
        $(selector).html('<i class="fas fa-exclamation-circle"></i><span>' + $('<div>').text(msg).html() + '</span>').addClass('is-visible');
    }

    function hideError(selector) {
        $(selector).removeClass('is-visible').empty();
    }

    function requestOtp() {
        hideError('#phone_error');
        let payload = {};
        let targetDisplay = '';

        if (otpMethod === 'email') {
            const email = ($('#email_input').val() || '').trim();
            if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                showError('#phone_error', @json(__('Please enter a valid email address')));
                return;
            }
            payload = { email: email, _token: csrfToken };
            targetDisplay = email;
            currentEmail = email;
        } else {
            let phone = ($('#phone_input').val() || '').trim().replace(/\s+/g, '');
            if (phone.startsWith('0')) {
                phone = phone.substring(1);
            }
            const countryCode = '+' + ($('#country_code').val() || '966');
            if (!phone || phone.length < 6) {
                showError('#phone_error', @json(__('Please enter a valid phone number')));
                return;
            }
            payload = { phone: phone, country_code: countryCode, _token: csrfToken };
            targetDisplay = countryCode + ' ' + phone;
            currentPhone = phone;
            currentCountryCode = countryCode;
        }

        const btn = $('#btn-request-otp');
        const originalHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i><span>' + @json(__('Sending...')) + '</span>');

        $.ajax({
            url: @json(route('web.request.otp')),
            method: 'POST',
            data: payload,
            success: function () {
                $('#login-otp-target').text(targetDisplay);
                $('#otp-request-section').slideUp(200);
                $('#otp-verify-section').slideDown(220, function () {
                    $('#otp_input').trigger('focus');
                });
                btn.html(originalHtml).prop('disabled', false);
                resendTimer.start();
            },
            error: function (err) {
                const msg = AuthUI.extractAjaxError(err, @json(__('Failed to send OTP')));
                showError('#phone_error', msg);
                btn.html(originalHtml).prop('disabled', false);
            }
        });
    }

    function verifyOtp() {
        const otp = ($('#otp_input').val() || '').trim();
        if (!otp) {
            showError('#otp_error', @json(__('OTP is required')));
            return;
        }
        hideError('#otp_error');

        const btn = $('#btn-verify-otp');
        const originalHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

        const payload = otpMethod === 'email'
            ? { email: currentEmail, otp_code: otp, return_url: returnUrl, _token: csrfToken }
            : { phone: currentPhone, country_code: currentCountryCode, otp_code: otp, return_url: returnUrl, _token: csrfToken };

        $.ajax({
            url: @json(route('web.verify.otp')),
            method: 'POST',
            data: payload,
            success: function (res) {
                if (res && res.success) {
                    window.location.href = res.redirect || '/';
                } else {
                    showError('#otp_error', (res && res.message) || @json(__('Invalid OTP')));
                    btn.html(originalHtml).prop('disabled', false);
                }
            },
            error: function (err) {
                const msg = AuthUI.extractAjaxError(err, @json(__('Invalid OTP')));
                showError('#otp_error', msg);
                btn.html(originalHtml).prop('disabled', false);
            }
        });
    }

    $('#btn-request-otp').on('click', requestOtp);
    $('#btn-login-resend-otp').on('click', requestOtp);
    $('#btn-verify-otp').on('click', verifyOtp);

    $('#email_input, #phone_input').on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            requestOtp();
        }
    });

    $('#otp_input').on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            verifyOtp();
        }
    });

    $('#btn-back-to-phone').on('click', function (e) {
        e.preventDefault();
        resendTimer.reset();
        $('#otp_input').val('');
        hideError('#otp_error');
        $('#otp-verify-section').slideUp(200);
        $('#otp-request-section').slideDown(220);
    });
});
</script>
</body>
</html>
