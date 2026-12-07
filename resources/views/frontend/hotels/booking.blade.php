@extends('frontend.layouts.app')

@section('title', __('Complete Your Booking'))

@section('content')
<div class="fe-page-header fe-booking-header">
    <div class="fe-container">
        <h1>{{ __('Complete Your Booking') }}</h1>
        <p>{{ __('Please enter the guest details exactly as they appear on their passports/IDs.') }}</p>
    </div>
</div>

<div class="fe-container" style="margin-top: -40px; margin-bottom: 80px;">
    {{-- Alerts --}}
    @if(session('error'))
        <div class="alert alert-danger" style="background: #fee2e2; border: 1px solid #fecaca; color: #b91c1c; padding: 15px; border-radius: 12px; margin-bottom: 20px; font-weight: 700;">
            <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
        </div>
    @endif
    @if(session('success'))
        <div class="alert alert-success" style="background: #dcfce7; border: 1px solid #bbf7d0; color: #15803d; padding: 15px; border-radius: 12px; margin-bottom: 20px; font-weight: 700;">
            <i class="fas fa-check-circle"></i> {{ session('success') }}
        </div>
    @endif
    
    @if ($errors->any())
        <div class="alert alert-danger" style="background: #fee2e2; border: 1px solid #fecaca; color: #b91c1c; padding: 15px; border-radius: 12px; margin-bottom: 20px;">
            <ul style="margin: 0; padding-inline-start: 20px; font-weight: 700;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @php
        $currLocale = app()->getLocale();
    @endphp

    {{-- ═══ PAGE TIME LIMIT / SESSION COUNTDOWN BANNER ═══ --}}
    <div class="fe-session-timer-card" id="hotelPageTimeLimit" data-remaining-seconds="600" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); color: #fff; padding: 16px 24px; border-radius: 18px; margin-bottom: 25px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.2); border: 1px solid rgba(255,255,255,0.1); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
        <div style="display: flex; align-items: center; gap: 15px;">
            <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(59, 130, 246, 0.15); color: #60a5fa; display: flex; align-items: center; justify-content: center; font-size: 20px;">
                <i class="fas fa-hourglass-half"></i>
            </div>
            <div>
                <div style="font-size: 14px; font-weight: 800; color: #f8fafc; margin-bottom: 2px;">
                    {{ app()->getLocale() == 'ar' ? 'مهلة الجلسة لضمان السعر وتوافر الغرف' : 'Page Time Limit: Price & Room Guarantee' }}
                </div>
                <div style="font-size: 12.5px; color: #94a3b8;">
                    {{ app()->getLocale() == 'ar' ? 'الأسعار وتوافر الغرف مضمونة طوال فترة العداد التنازلي' : 'Room rates and availability are held until the timer expires' }}
                </div>
            </div>
        </div>
        <div style="display: flex; align-items: center; gap: 10px;">
            <span style="font-size: 12px; color: #cbd5e1; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">{{ app()->getLocale() == 'ar' ? 'الوقت المتبقي' : 'Time Remaining' }}:</span>
            <div style="background: rgba(239, 68, 68, 0.2); border: 1px solid rgba(239, 68, 68, 0.4); color: #f87171; font-family: monospace; font-size: 1.3rem; font-weight: 900; padding: 6px 16px; border-radius: 10px; letter-spacing: 1px;" id="hotelPageTimerDisplay">
                10:00
            </div>
        </div>
    </div>

    <script>
    (function initHotelBookingPageTimer() {
        function startTimer() {
            const timerBox = document.getElementById('hotelPageTimeLimit');
            const timerDisplay = document.getElementById('hotelPageTimerDisplay');
            if (!timerBox || !timerDisplay) return;

            const storageKey = 'hotel_active_timer_start';
            const totalDuration = 10 * 60; // 10 minutes (600s)
            let sessionStart = sessionStorage.getItem(storageKey);

            if (!sessionStart) {
                sessionStart = Date.now();
                sessionStorage.setItem(storageKey, sessionStart);
            }

            let elapsed = Math.floor((Date.now() - parseInt(sessionStart, 10)) / 1000);
            let remainingSeconds = Math.max(0, totalDuration - elapsed);

            function tick() {
                if (remainingSeconds <= 0) {
                    if (window.__hotelBookingInterval) clearInterval(window.__hotelBookingInterval);
                    timerDisplay.textContent = '00:00';
                    timerDisplay.style.background = 'rgba(239, 68, 68, 0.4)';
                    timerDisplay.style.color = '#fff';

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'warning',
                            title: '{{ app()->getLocale() == "ar" ? "انتهت مهلة الحجز" : "Booking Session Expired" }}',
                            text: '{{ app()->getLocale() == "ar" ? "انتهت مهلة الـ 10 دقائق المحددة لحجز هذه الغرفة. يرجى إعادة البحث لاختيار أحدث الأسعار والغرف المتاحة." : "The 10-minute hold period for this room has expired. Please search again." }}',
                            confirmButtonText: '{{ app()->getLocale() == "ar" ? "إعادة البحث" : "Search Again" }}',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                        }).then(() => {
                            sessionStorage.removeItem(storageKey);
                            window.location.href = "{{ route('hotels') }}";
                        });
                    } else {
                        alert('{{ app()->getLocale() == "ar" ? "انتهت مهلة الحجز. يرجى إعادة البحث." : "Booking session expired. Please search again." }}');
                        sessionStorage.removeItem(storageKey);
                        window.location.href = "{{ route('hotels') }}";
                    }
                    return;
                }

                const minutes = Math.floor(remainingSeconds / 60);
                const seconds = remainingSeconds % 60;
                timerDisplay.textContent = (minutes < 10 ? '0' + minutes : minutes) + ':' + (seconds < 10 ? '0' + seconds : seconds);

                if (remainingSeconds < 60) {
                    timerDisplay.style.background = 'rgba(239, 68, 68, 0.4)';
                    timerDisplay.style.color = '#fff';
                }

                remainingSeconds--;
            }

            tick();
            if (window.__hotelBookingInterval) clearInterval(window.__hotelBookingInterval);
            window.__hotelBookingInterval = setInterval(tick, 1000);
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', startTimer);
        } else {
            startTimer();
        }
    })();
    </script>

    @guest
        <div class="fe-guest-auth-card mb-4">
            <div class="fe-guest-auth-glow"></div>
            <div class="fe-guest-auth-inner">
                <div class="fe-guest-auth-icon-wrap">
                    <div class="fe-guest-auth-icon">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <span class="fe-guest-pulse"></span>
                </div>

                <div class="fe-guest-auth-content">
                    <div class="fe-guest-auth-badge">
                        <i class="fas fa-lock"></i>
                        <span>{{ $currLocale == 'ar' ? 'خطوة التحقق والأمان' : 'Security & Verification Step' }}</span>
                    </div>
                    <h4 class="fe-guest-auth-title">
                        {{ $currLocale == 'ar' ? 'تسجيل الدخول مطلوب لتأكيد وحفظ بيانات الحجز الفندقي' : 'Sign in required to complete and secure your hotel booking' }}
                    </h4>
                    <p class="fe-guest-auth-desc">
                        {{ $currLocale == 'ar' 
                            ? 'يمكنك تعبئة ومراجعة بيانات النزلاء الآن بكل حرية، وسيتعين عليك تسجيل الدخول أو إنشاء حساب سريع عند الخطوة الأخيرة لحفظ التذاكر ومتابعة الدفع.' 
                            : 'You can freely fill and review guest details now. You will need to sign in or create a quick account at the final step to save your vouchers and complete payment.' }}
                    </p>
                    
                    <div class="fe-guest-auth-perks">
                        <div class="fe-perk-item">
                            <i class="fas fa-bolt text-warning"></i>
                            <span>{{ $currLocale == 'ar' ? 'حفظ تلقائي لبيانات النزلاء' : 'Auto-save booking details' }}</span>
                        </div>
                        <div class="fe-perk-item">
                            <i class="fas fa-shield-alt text-success"></i>
                            <span>{{ $currLocale == 'ar' ? 'تأكيد ودفع مشفر 100%' : '100% Encrypted Checkout' }}</span>
                        </div>
                        <div class="fe-perk-item">
                            <i class="fas fa-receipt text-primary"></i>
                            <span>{{ $currLocale == 'ar' ? 'إصدار فوري لقسيمة الفندق' : 'Instant Hotel Voucher' }}</span>
                        </div>
                    </div>
                </div>

                <div class="fe-guest-auth-cta-box">
                    <a href="{{ route('login', ['return_url' => url()->full()]) }}" class="fe-btn-guest-login btn-save-draft-and-login" onclick="if(window.hotelDraftManager) window.hotelDraftManager.saveDraft();">
                        <span class="fe-btn-text">{{ $currLocale == 'ar' ? 'تسجيل الدخول / إنشاء حساب' : 'Sign In / Create Account' }}</span>
                        <i class="fas fa-arrow-left fe-arrow-icon"></i>
                    </a>
                    <span class="fe-guest-cta-hint">
                        <i class="fas fa-check-circle text-success me-1"></i>
                        {{ $currLocale == 'ar' ? 'لن تفقد أي بيانات قمت بإدخالها' : 'Your input data will be retained' }}
                    </span>
                </div>
            </div>
        </div>
    @endguest

    <form action="{{ route('hotels.book.process') }}" method="POST" id="hotelBookingForm">
        @csrf
        {{-- Hidden Params from Search/Selection --}}
        {{-- Hidden Params from Search/Selection --}}
        @foreach($details as $key => $value)
            @if(!in_array($key, ['pax', '_token']))
                @if(is_array($value))
                    @foreach($value as $subKey => $subValue)
                        @if(is_array($subValue))
                            @foreach($subValue as $subSubKey => $subSubValue)
                                @if(is_array($subSubValue))
                                    @foreach($subSubValue as $s4k => $s4v)
                                        <input type="hidden" name="{{ $key }}[{{ $subKey }}][{{ $subSubKey }}][{{ $s4k }}]" value="{{ $s4v }}">
                                    @endforeach
                                @else
                                    <input type="hidden" name="{{ $key }}[{{ $subKey }}][{{ $subSubKey }}]" value="{{ $subSubValue }}">
                                @endif
                            @endforeach
                        @else
                            <input type="hidden" name="{{ $key }}[{{ $subKey }}]" value="{{ $subValue }}">
                        @endif
                    @endforeach
                @else
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endif
            @endif
        @endforeach

        <div class="fe-booking-grid">
            {{-- Left Side: Passenger Forms --}}
            <div class="fe-booking-main">
                @php 
                    $distributionMode = $details['distribution_mode'] ?? 'auto';
                    $roomsCount = (int)($details['rooms'] ?? (isset($details['occupancy']) ? count($details['occupancy']) : 1));
                    $roomsOccupancy = [];

                    // Extract and split room names if they are concatenated with |t|
                    $rawRoomName = $details['roomName'] ?? __('Standard Room');
                    $availableRoomNames = explode('|t|', $rawRoomName);

                    if ($distributionMode === 'manual' && isset($details['occupancy'])) {
                        for ($i = 0; $i < $roomsCount; $i++) {
                            $roomsOccupancy[] = [
                                'room_no' => $i + 1,
                                'adult' => (int)($details["occupancy"][$i]["adult"] ?? 1),
                                'child' => (int)($details["occupancy"][$i]["child"] ?? 0),
                                'child_ages' => $details["occupancy"][$i]["child_age"] ?? []
                            ];
                        }
                    } else {
                        // Automatic distribution logic
                        $totalAdults = (int)($details['adults'] ?? 2);
                        $totalChilds = (int)($details['childs'] ?? 0);
                        $childAges = $details['childAge'] ?? [];
                        
                        $remainingAdults = $totalAdults;
                        $remainingChilds = $totalChilds;
                        $ageIndex = 0;

                        for ($i = 1; $i <= $roomsCount; $i++) {
                            $roomAdults = ceil($remainingAdults / ($roomsCount - $i + 1));
                            $remainingAdults -= $roomAdults;
                            
                            $roomChilds = ceil($remainingChilds / ($roomsCount - $i + 1));
                            $remainingChilds -= $roomChilds;

                            $roomAges = [];
                            for ($j = 0; $j < $roomChilds; $j++) {
                                $roomAges[] = $childAges[$ageIndex++] ?? 0;
                            }
                            
                            $roomsOccupancy[] = [
                                'room_no' => $i,
                                'adult' => $roomAdults,
                                'child' => $roomChilds,
                                'child_ages' => $roomAges
                            ];
                        }
                    }
                @endphp

                @php
                    $countriesList = isset($countries) && count($countries) > 0 ? $countries : \App\Models\Country::all();
                    $userCountryRaw = strtoupper(trim((string)(auth()->user()->country ?? '')));
                    $defaultGuestNat = '';
                    if ($userCountryRaw !== '') {
                        $matchedCountry = $countriesList->first(function($ct) use ($userCountryRaw) {
                            return strtoupper((string)$ct->iso) === $userCountryRaw
                                || strtoupper((string)$ct->name_en) === $userCountryRaw
                                || strtoupper((string)$ct->name_ar) === $userCountryRaw;
                        });
                        if ($matchedCountry) {
                            $defaultGuestNat = strtoupper((string)$matchedCountry->iso);
                        }
                    }
                @endphp

                @foreach($roomsOccupancy as $room)
                    @php 
                        $roomIdx = $loop->iteration; 
                        // Pick the specific room name for this index, fallback to first one or raw name
                        $currentRoomName = $availableRoomNames[$roomIdx - 1] ?? ($availableRoomNames[0] ?? $rawRoomName);
                    @endphp
                    <div class="fe-booking-card">
                        <div class="fe-card-header">
                            <i class="fas fa-bed"></i> 
                            <h3>{{ __('Room') }} {{ $roomIdx }} - {{ $currentRoomName }}</h3>
                        </div>
                        <div class="fe-card-body">
                            {{-- Adults --}}
                            @for($a = 1; $a <= $room['adult']; $a++)
                                @php
                                    $selectedAdultNat = old('pax.'.$roomIdx.'.adult.'.$a.'.nationality', $defaultGuestNat);
                                @endphp
                                <h4 class="fe-guest-title" style="margin-top: {{ $a > 1 ? '30px' : '0' }}">
                                    {{ __('Adult') }} {{ $a }} {{ ($roomIdx == 1 && $a == 1) ? '(' . __('Lead Guest') . ')' : '' }}
                                </h4>
                                <div class="fe-form-row">
                                    <div class="fe-form-group">
                                        <label class="fe-label">{{ __('Title') }}</label>
                                        <select name="pax[{{ $roomIdx }}][adult][{{ $a }}][title]" class="fe-input" required>
                                            <option value="Mr" {{ old('pax.'.$roomIdx.'.adult.'.$a.'.title') == 'Mr' ? 'selected' : '' }}>{{ __('Mr.') }}</option>
                                            <option value="Ms" {{ old('pax.'.$roomIdx.'.adult.'.$a.'.title') == 'Ms' ? 'selected' : '' }}>{{ __('Ms.') }}</option>
                                            <option value="Mrs" {{ old('pax.'.$roomIdx.'.adult.'.$a.'.title') == 'Mrs' ? 'selected' : '' }}>{{ __('Mrs.') }}</option>
                                        </select>
                                    </div>
                                    <div class="fe-form-group">
                                        <label class="fe-label">{{ __('First Name') }}</label>
                                        <input type="text" name="pax[{{ $roomIdx }}][adult][{{ $a }}][firstName]" value="{{ old('pax.'.$roomIdx.'.adult.'.$a.'.firstName') }}" class="fe-input" placeholder="{{ __('First name') }}" required>
                                    </div>
                                    <div class="fe-form-group">
                                        <label class="fe-label">{{ __('Last Name') }}</label>
                                        <input type="text" name="pax[{{ $roomIdx }}][adult][{{ $a }}][lastName]" value="{{ old('pax.'.$roomIdx.'.adult.'.$a.'.lastName') }}" class="fe-input" placeholder="{{ __('Last name') }}" required>
                                    </div>
                                </div>
                                <div class="fe-form-row fe-form-row-2">
                                    <div class="fe-form-group">
                                        <label class="fe-label">
                                            {{ __('Date of Birth') }} <span style="color:#dc2626;">*</span>
                                        </label>
                                        <input type="text"
                                               name="pax[{{ $roomIdx }}][adult][{{ $a }}][dob]"
                                               value="{{ old('pax.'.$roomIdx.'.adult.'.$a.'.dob') }}"
                                               class="fe-input hotel-dob-picker hotel-dob-adult"
                                               data-pax-type="adult"
                                               data-guest-label="{{ __('Room') }} {{ $roomIdx }} - {{ __('Adult') }} {{ $a }}"
                                               placeholder="YYYY-MM-DD"
                                               required
                                               readonly>
                                        <div class="hotel-dob-error" style="display:none; font-size:0.78rem; font-weight:600; color:#dc2626; margin-top:4px;"></div>
                                    </div>
                                    <div class="fe-form-group">
                                        <label class="fe-label">
                                            {{ __('Nationality') }} <span style="color:#dc2626;">*</span>
                                        </label>
                                        <select name="pax[{{ $roomIdx }}][adult][{{ $a }}][nationality]"
                                                class="fe-input fe-select2 hotel-nationality-select"
                                                data-guest-label="{{ __('Room') }} {{ $roomIdx }} - {{ __('Adult') }} {{ $a }}"
                                                required>
                                            <option value="">{{ __('Select Nationality') }}</option>
                                            @foreach($countriesList as $country)
                                                <option value="{{ strtoupper($country->iso) }}" {{ strtoupper((string)$selectedAdultNat) === strtoupper((string)$country->iso) ? 'selected' : '' }}>
                                                    {{ $country->name }} ({{ strtoupper($country->iso) }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            @endfor

                            {{-- Children --}}
                            @if($room['child'] > 0)
                                @for($c = 1; $c <= $room['child']; $c++)
                                    @php 
                                        $childAge = (int)($room['child_ages'][$c-1] ?? 0); 
                                        $isInfantGuest = ($childAge < 2);
                                        $minorLabel = $isInfantGuest ? __('Infant') : __('Child');
                                        $ageDisplay = ($childAge === 0)
                                            ? (app()->getLocale() == 'ar' ? 'أقل من سنة' : '< 1 year')
                                            : $childAge . ' ' . ($childAge == 1 ? __('year') : __('years'));
                                        $selectedChildNat = old('pax.'.$roomIdx.'.child.'.$c.'.nationality', $defaultGuestNat);
                                    @endphp
                                    <h4 class="fe-guest-title" style="margin-top: 30px;">
                                        {{ $minorLabel }} {{ $c }} ({{ __('Age') }}: {{ $ageDisplay }})
                                    </h4>
                                    <div class="fe-form-row">
                                        <div class="fe-form-group">
                                            <label class="fe-label">{{ __('Title') }}</label>
                                            <select name="pax[{{ $roomIdx }}][child][{{ $c }}][title]" class="fe-input" required>
                                                <option value="Master" {{ old('pax.'.$roomIdx.'.child.'.$c.'.title') == 'Master' ? 'selected' : '' }}>{{ __('Master') }}</option>
                                                <option value="Miss" {{ old('pax.'.$roomIdx.'.child.'.$c.'.title') == 'Miss' ? 'selected' : '' }}>{{ __('Miss') }}</option>
                                            </select>
                                        </div>
                                        <div class="fe-form-group">
                                            <label class="fe-label">{{ __('First Name') }}</label>
                                            <input type="text" name="pax[{{ $roomIdx }}][child][{{ $c }}][firstName]" value="{{ old('pax.'.$roomIdx.'.child.'.$c.'.firstName') }}" class="fe-input" placeholder="{{ __('First name') }}" required>
                                        </div>
                                        <div class="fe-form-group">
                                            <label class="fe-label">{{ __('Last Name') }}</label>
                                            <input type="text" name="pax[{{ $roomIdx }}][child][{{ $c }}][lastName]" value="{{ old('pax.'.$roomIdx.'.child.'.$c.'.lastName') }}" class="fe-input" placeholder="{{ __('Last name') }}" required>
                                        </div>
                                    </div>
                                    <div class="fe-form-row fe-form-row-2">
                                        <div class="fe-form-group">
                                            <label class="fe-label">
                                                {{ __('Date of Birth') }} <span style="color:#dc2626;">*</span>
                                                <span style="font-weight:500;color:var(--gray-400);font-size:0.72rem;">({{ $ageDisplay }})</span>
                                            </label>
                                            <input type="text"
                                                   name="pax[{{ $roomIdx }}][child][{{ $c }}][dob]"
                                                   value="{{ old('pax.'.$roomIdx.'.child.'.$c.'.dob') }}"
                                                   class="fe-input hotel-dob-picker hotel-dob-child"
                                                   data-pax-type="child"
                                                   data-child-age="{{ $childAge }}"
                                                   data-guest-label="{{ __('Room') }} {{ $roomIdx }} - {{ $minorLabel }} {{ $c }}"
                                                   placeholder="YYYY-MM-DD"
                                                   required
                                                   readonly>
                                            <div class="hotel-dob-error" style="display:none; font-size:0.78rem; font-weight:600; color:#dc2626; margin-top:4px;"></div>
                                        </div>
                                        <div class="fe-form-group">
                                            <label class="fe-label">
                                                {{ __('Nationality') }} <span style="color:#dc2626;">*</span>
                                            </label>
                                            <select name="pax[{{ $roomIdx }}][child][{{ $c }}][nationality]"
                                                    class="fe-input fe-select2 hotel-nationality-select"
                                                    data-guest-label="{{ __('Room') }} {{ $roomIdx }} - {{ $minorLabel }} {{ $c }}"
                                                    required>
                                                <option value="">{{ __('Select Nationality') }}</option>
                                                @foreach($countriesList as $country)
                                                    <option value="{{ strtoupper($country->iso) }}" {{ strtoupper((string)$selectedChildNat) === strtoupper((string)$country->iso) ? 'selected' : '' }}>
                                                        {{ $country->name }} ({{ strtoupper($country->iso) }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <input type="hidden" name="pax[{{ $roomIdx }}][child][{{ $c }}][age]" value="{{ $childAge }}">
                                    </div>
                                @endfor
                            @endif
                        </div>
                    </div>
                @endforeach

                <div class="fe-booking-card">
                    <div class="fe-card-header">
                        <i class="fas fa-envelope"></i>
                        <h3>{{ __('Contact Details') }}</h3>
                    </div>
                    <div class="fe-card-body">
                        <div class="fe-form-row fe-form-row-2">
                            <div class="fe-form-group">
                                <label class="fe-label">{{ __('Email Address') }}</label>
                                <input type="email" name="customerEmail" class="fe-input" placeholder="{{ __('Your email for confirmation') }}" required value="{{ old('customerEmail', auth()->user()->email ?? '') }}">
                            </div>
                            <div class="fe-form-group">
                                <label class="fe-label">{{ __('Phone Number') }}</label>
                                @php
                                    $userPhone = auth()->user()->phone ?? '';
                                    $defaultPhone = in_array(trim($userPhone), ['-', '--', 'N/A', 'null']) ? '' : $userPhone;
                                @endphp
                                <input type="tel" name="customerPhone" class="fe-input" placeholder="{{ __('e.g. +966 50 123 4567') }}" required pattern="[\+0-9\s\-]{8,20}" minlength="7" maxlength="20" title="{{ __('Please enter a valid phone number with country code (e.g. +966501234567)') }}" value="{{ old('customerPhone', $defaultPhone) }}">
                            </div>
                        </div>
                    </div>
                </div>

                @if(\App\Models\Setting::get('insurance_enabled', '1') == '1')
                {{-- ═══ TRAVEL INSURANCE CROSS-SELL COMPONENT (HOTELS) ═══ --}}
                <div class="fe-insurance-component" id="insuranceSection">
                    <div class="fe-insurance-card">
                        {{-- Header --}}
                        <div class="fe-ins-header">
                            <div class="fe-ins-header-main">
                                <div class="fe-ins-shield-icon" style="background: linear-gradient(135deg, #059669 0%, #047857 100%);">
                                    <i class="fas fa-hotel"></i>
                                </div>
                                <div class="fe-ins-titles">
                                    <div class="fe-ins-title-row">
                                        <h4 class="fe-ins-title">{{ __('Comprehensive Hotel Stay & Medical Protection') }}</h4>
                                        <span class="fe-ins-badge">🏨 {{ __('Hotel Stay Approved') }}</span>
                                    </div>
                                    <p class="fe-ins-subtitle">{{ __('Protection for medical emergencies, hotel stay cancellations, and unexpected trip interruptions.') }}</p>
                                </div>
                            </div>
                            <div class="fe-ins-price-pill">
                                <span class="fe-ins-price-label">{{ __('Starting from') }}</span>
                                <span class="fe-ins-price-val" id="insurancePriceDisplay">
                                    <span class="spinner-border spinner-border-sm text-primary" role="status" style="width: 12px; height: 12px; border-width: 2px;"></span>
                                    <span class="fs-12 text-muted ms-1">{{ __('Calculating...') }}</span>
                                </span>
                                <span class="fe-ins-price-unit">/ {{ __('person') }}</span>
                            </div>
                        </div>

                        {{-- Benefits Grid --}}
                        <div class="fe-ins-benefits-grid">
                            <div class="fe-ins-benefit-item">
                                <div class="fe-ins-benefit-icon"><i class="fas fa-check-circle"></i></div>
                                <div class="fe-ins-benefit-text">{{ __('Emergency medical & hospitalization up to $100,000') }}</div>
                            </div>
                            <div class="fe-ins-benefit-item">
                                <div class="fe-ins-benefit-icon"><i class="fas fa-check-circle"></i></div>
                                <div class="fe-ins-benefit-text">{{ __('Hotel stay cancellation & interruption coverage') }}</div>
                            </div>
                            <div class="fe-ins-benefit-item">
                                <div class="fe-ins-benefit-icon"><i class="fas fa-check-circle"></i></div>
                                <div class="fe-ins-benefit-text">{{ __('24/7 global telemedicine doctor access during your stay') }}</div>
                            </div>
                            <div class="fe-ins-benefit-item">
                                <div class="fe-ins-benefit-icon"><i class="fas fa-check-circle"></i></div>
                                <div class="fe-ins-benefit-text">{{ __('Official accommodation certificate for visa applications') }}</div>
                            </div>
                        </div>

                        {{-- Selectable Choices --}}
                        <div class="fe-ins-options">
                            <label class="fe-ins-option-card" id="optAddInsuranceWrapper">
                                <div class="fe-ins-opt-left">
                                    <input type="radio" name="include_insurance" value="1" id="optAddInsurance" class="fe-ins-radio">
                                    <div class="fe-ins-opt-info">
                                        <span class="fe-ins-opt-title">{{ __('Yes, add comprehensive hotel stay insurance for all guests') }}</span>
                                        <span class="fe-ins-opt-desc">{{ __('Highly recommended for hotel cancellation & emergency medical protection') }}</span>
                                    </div>
                                </div>
                                <div class="fe-ins-opt-price" id="insuranceTotalOptionPrice">
                                    <span class="spinner-border spinner-border-sm text-primary me-1" role="status" style="width: 12px; height: 12px; border-width: 2px;"></span>
                                    <span class="fs-12 text-muted">{{ __('Calculating...') }}</span>
                                </div>
                            </label>

                            <label class="fe-ins-option-card selected" id="optNoInsuranceWrapper">
                                <div class="fe-ins-opt-left">
                                    <input type="radio" name="include_insurance" value="0" id="optNoInsurance" checked class="fe-ins-radio">
                                    <div class="fe-ins-opt-info">
                                        <span class="fe-ins-opt-title" style="color: #64748b; font-weight: 700;">{{ __('No, I decline hotel protection (I assume all stay cancellation & medical risks)') }}</span>
                                    </div>
                                </div>
                            </label>
                        </div>

                        <input type="hidden" name="insurance_quote_id" id="hiddenInsuranceQuoteId" value="">
                        <input type="hidden" name="insurance_amount" id="hiddenInsuranceAmount" value="0">
                    </div>
                </div>
                @endif

                <div class="fe-booking-action">
                    @auth
                        @if(!auth()->user()->canBookDirectly())
                            <div class="alert alert-warning border-0 rounded-4 p-3 text-start mb-3 shadow-sm" style="font-size: 0.88rem; background: #fffbeb; color: #92400e;">
                                <i class="fas fa-exclamation-triangle me-1"></i>
                                {{ app()->getLocale() == 'ar' ? 'حسابك الحالي (وكيل / مسؤول) مخصص لإدارة العمليات ولا يمكنه إنشاء حجوزات استهلاكية مباشرة. يرجى استخدام حساب عميل.' : 'Your account is an Agent/Admin management account and cannot place consumer bookings.' }}
                            </div>
                        @else
                            <button type="submit" class="fe-btn fe-btn-primary fe-btn-lg fe-btn-block">
                                <i class="fas fa-check-circle"></i> {{ __('Proceed to Payment') }}
                            </button>
                        @endif
                    @else
                        <a href="{{ route('login', ['return_url' => url()->full()]) }}" class="fe-btn fe-btn-primary fe-btn-lg fe-btn-block btn-save-draft-and-login" onclick="if(window.hotelDraftManager) window.hotelDraftManager.saveDraft();" style="background: linear-gradient(135deg, #f59e0b, #d97706); text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 8px; border: none;">
                            <i class="fas fa-sign-in-alt"></i> {{ __('Sign in to complete booking') }}
                        </a>
                    @endauth
                    <p class="fe-terms-fine">{{ __('By clicking "Proceed to Payment", you agree to the') }} <a href="#">{{ __('Terms & Conditions') }}</a> {{ __('and') }} <a href="#">{{ __('Booking Policy') }}</a>.</p>
                </div>
            </div>

            {{-- Right Side: Summary --}}
            <div class="fe-booking-sidebar">
                <div class="fe-summary-card">
                    <div class="fe-summary-header">
                        <h3>{{ __('Booking Summary') }}</h3>
                    </div>
                    <div class="fe-summary-body">
                        <div class="fe-summary-hotel">
                            <h4 class="fe-hotel-name">{{ $details['hotelName'] ?? 'Hotel' }}</h4>
                            <div class="fe-hotel-location">
                                <i class="fas fa-map-marker-alt"></i> {{ $details['cityName'] ?? '' }}, {{ $details['countryName'] ?? '' }}
                            </div>
                        </div>
                        
                        <div class="fe-summary-details">
                            <div class="fe-summary-item">
                                <span class="label">{{ __('Check-in') }}</span>
                                <span class="value">{{ $details['checkIn'] ?? '' }} <small style="color:var(--primary); font-weight:700; display:block;">({{ __('From 14:00') }})</small></span>
                            </div>
                            <div class="fe-summary-item">
                                <span class="label">{{ __('Check-out') }}</span>
                                <span class="value">{{ $details['checkOut'] ?? '' }} <small style="color:var(--primary); font-weight:700; display:block;">({{ __('Until 12:00') }})</small></span>
                            </div>
                            <div class="fe-summary-item">
                                <span class="label">{{ __('Guests') }}</span>
                                <span class="value">{{ $details['adults'] ?? 1 }} {{ __('Adults') }}, {{ $details['childs'] ?? 0 }} {{ __('Children') }}</span>
                            </div>
                            <div class="fe-summary-item">
                                <span class="label">{{ __('Duration') }}</span>
                                <span class="value">
                                    @if(isset($details['checkIn']) && isset($details['checkOut']))
                                        @php 
                                            $checkin = \Carbon\Carbon::parse($details['checkIn']);
                                            $checkout = \Carbon\Carbon::parse($details['checkOut']);
                                            $nights = $checkin->diffInDays($checkout);
                                        @endphp
                                        {{ $nights }} {{ __('Nights') }}
                                    @endif
                                </span>
                            </div>
                        </div>

                        <div class="fe-summary-room">
                            <div class="room-title">{{ $details['roomName'] ?? '' }}</div>
                            <div class="room-meta"><i class="fas fa-utensils"></i> {{ $details['boardType'] ?? __('Room Only') }}</div>
                        </div>

                        {{-- Travel Insurance Line in Sidebar --}}
                        <div class="fe-summary-item" id="sidebarHotelInsuranceRow" style="display:none; background:#f0fdf4; border-radius:8px; padding:10px 12px; margin-bottom:15px; border:1px solid #bbf7d0;">
                            <span class="label" style="color:#15803d; font-weight:700;"><i class="fas fa-shield-alt text-success me-1"></i> {{ __('Travel Insurance') }}</span>
                            <span class="value" style="color:#15803d; font-weight:800;" id="sidebarHotelInsuranceAmount">+ 0.00 SAR</span>
                        </div>

                        <div class="fe-summary-total">
                            <div class="total-label">{{ __('Total for :n Nights', ['n' => $nights ?? 1]) }}</div>
                            <div class="total-value">
                                <span class="currency">{{ $details['currency'] ?? 'SAR' }}</span>
                                <span class="amount" id="hotelGrandTotalAmount" data-base="{{ floatval($details['total_amount'] ?? 0) }}">{{ number_format($details['total_amount'] ?? 0, 2) }}</span>
                            </div>
                            <p class="total-note">{{ __('Includes all taxes and fees') }}</p>
                        </div>
                    </div>
                </div>

                @if(isset($details['cancelPolicy']))
                <div class="fe-policy-card">
                    <h4><i class="fas fa-info-circle"></i> {{ __('Cancellation Policy') }}</h4>
                    <p>{{ $details['cancelPolicy'] }}</p>
                </div>
                @endif
            </div>
        </div>
    </form>
</div>
@endsection

@push('styles')
<style>
    .fe-booking-header { background: linear-gradient(135deg, var(--primary) 0%, #2c3e50 100%); padding: 80px 0 100px; color: white; text-align: center; }
    .fe-booking-header h1 { color: white; margin-bottom: 10px; font-weight: 900; }

    .fe-booking-grid { display: grid; grid-template-columns: 1fr 380px; gap: 30px; }
    .fe-booking-card { background: white; border-radius: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); border: 1px solid var(--gray-100); margin-bottom: 30px; overflow: hidden; }
    .fe-card-header { background: var(--gray-50); padding: 20px 24px; border-bottom: 1px solid var(--gray-100); display: flex; align-items: center; gap: 12px; }
    .fe-card-header i { color: var(--primary); font-size: 1.2rem; }
    .fe-card-header h3 { font-size: 1.15rem; font-weight: 800; margin: 0; color: var(--dark); }
    .fe-card-body { padding: 30px; }

    .fe-guest-title { font-size: 0.9rem; font-weight: 800; margin-bottom: 20px; color: var(--gray-500); text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px dashed var(--gray-200); padding-bottom: 10px; }
    .fe-form-row { display: grid; grid-template-columns: 1fr 2fr 2fr; gap: 20px; margin-bottom: 20px; }
    .fe-label { display: block; font-size: 0.85rem; font-weight: 700; color: var(--dark); margin-bottom: 8px; }
    .fe-input { width: 100%; height: 50px; background: var(--gray-50); border: 1.5px solid var(--gray-100); border-radius: 12px; padding: 0 16px; font-weight: 600; transition: all 0.2s; }
    .fe-input:focus { border-color: var(--primary); outline: none; background: white; box-shadow: 0 0 0 4px var(--primary-50); }

    /* SUMMARY CARD */
    .fe-summary-card { background: white; border-radius: 20px; box-shadow: 0 4px 25px rgba(0,0,0,0.08); border: 1px solid var(--gray-100); position: sticky; top: 100px; }
    .fe-summary-header { padding: 24px; border-bottom: 1px solid var(--gray-100); background: var(--dark); color: white; border-radius: 20px 20px 0 0; }
    .fe-summary-header h3 { margin: 0; font-size: 1.2rem; font-weight: 800; color: white; }
    .fe-summary-body { padding: 24px; }
    .fe-hotel-name { font-size: 1.3rem; font-weight: 900; color: var(--dark); margin-bottom: 6px; }
    .fe-hotel-location { color: var(--gray-500); font-size: 0.85rem; margin-bottom: 20px; }
    
    .fe-summary-details { border-top: 1px solid var(--gray-100); border-bottom: 1px solid var(--gray-100); padding: 20px 0; margin-bottom: 20px; display: flex; flex-direction: column; gap: 12px; }
    .fe-summary-item { display: flex; justify-content: space-between; font-size: 0.9rem; }
    .fe-summary-item .label { color: var(--gray-500); font-weight: 600; }
    .fe-summary-item .value { color: var(--dark); font-weight: 800; }

    .fe-summary-room { background: var(--gray-50); padding: 15px; border-radius: 12px; margin-bottom: 24px; }
    .room-title { font-weight: 800; font-size: 0.95rem; color: var(--primary); margin-bottom: 4px; }
    .room-meta { font-size: 0.8rem; color: var(--gray-600); font-weight: 600; }

    .fe-summary-total { text-align: center; background: var(--primary-50); padding: 24px; border-radius: 15px; }
    .total-label { font-size: 0.85rem; font-weight: 800; color: var(--primary); text-transform: uppercase; margin-bottom: 8px; }
    .total-value { color: var(--primary); }
    .total-value .currency { font-size: 1.1rem; font-weight: 800; margin-inline-end: 4px; }
    .total-value .amount { font-size: 2.2rem; font-weight: 900; }
    .total-note { font-size: 0.75rem; color: var(--gray-500); margin-top: 8px; font-weight: 600; }

    .fe-policy-card { background: #fffcf0; border: 1px solid #ffeeba; border-radius: 15px; padding: 20px; margin-top: 20px; }
    .fe-policy-card h4 { font-size: 0.95rem; font-weight: 800; color: #856404; margin-bottom: 10px; }
    .fe-policy-card p { font-size: 0.85rem; color: #856404; line-height: 1.5; margin: 0; }

    .fe-booking-action { margin-top: 30px; text-align: center; }
    .fe-terms-fine { font-size: 0.75rem; color: var(--gray-500); margin-top: 15px; }
    .fe-terms-fine a { color: var(--primary); font-weight: 700; }

    /* ─── Travel Insurance Cross-Sell Component ─────────────────────────── */
    .fe-insurance-component {
        margin: 25px 0;
        width: 100%;
    }
    .fe-insurance-card {
        background: linear-gradient(135deg, #ffffff 0%, #f0f9ff 100%);
        border: 2px solid #bae6fd;
        border-radius: 20px;
        padding: 24px;
        box-shadow: 0 8px 24px rgba(2, 132, 199, 0.06);
        position: relative;
        overflow: hidden;
        transition: all 0.3s ease;
    }
    .fe-insurance-card:hover {
        border-color: #7dd3fc;
        box-shadow: 0 12px 30px rgba(2, 132, 199, 0.1);
    }
    .fe-ins-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
        padding-bottom: 18px;
        border-bottom: 1px solid #e0f2fe;
    }
    .fe-ins-header-main {
        display: flex;
        align-items: center;
        gap: 14px;
        flex: 1 1 300px;
    }
    .fe-ins-shield-icon {
        width: 48px;
        height: 48px;
        min-width: 48px;
        background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
        color: #ffffff;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
        box-shadow: 0 4px 12px rgba(2, 132, 199, 0.3);
    }
    .fe-ins-titles {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .fe-ins-title-row {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .fe-ins-title {
        margin: 0;
        font-size: 1.12rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.3;
    }
    .fe-ins-badge {
        background: #dcfce7;
        color: #15803d;
        border: 1px solid #86efac;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .fe-ins-subtitle {
        margin: 0;
        font-size: 0.84rem;
        color: #64748b;
        font-weight: 500;
    }
    .fe-ins-price-pill {
        background: #ffffff;
        border: 1.5px solid #e0f2fe;
        border-radius: 14px;
        padding: 8px 16px;
        text-align: center;
        box-shadow: 0 2px 8px rgba(2, 132, 199, 0.05);
        display: flex;
        flex-direction: column;
        align-items: center;
        min-width: 120px;
    }
    .fe-ins-price-label {
        font-size: 0.7rem;
        color: #64748b;
        font-weight: 700;
        text-transform: uppercase;
    }
    .fe-ins-price-val {
        font-size: 1.15rem;
        font-weight: 900;
        color: #0284c7;
        margin: 2px 0;
    }
    .fe-ins-price-unit {
        font-size: 0.72rem;
        color: #94a3b8;
        font-weight: 600;
    }
    .fe-ins-benefits-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 12px;
        padding: 16px 0;
        border-bottom: 1px solid #e0f2fe;
    }
    .fe-ins-benefit-item {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .fe-ins-benefit-icon {
        color: #0284c7;
        font-size: 1rem;
        flex-shrink: 0;
    }
    .fe-ins-benefit-text {
        font-size: 0.82rem;
        color: #334155;
        font-weight: 600;
        line-height: 1.35;
    }
    .fe-ins-options {
        display: flex;
        flex-direction: column;
        gap: 10px;
        margin-top: 18px;
    }
    .fe-ins-option-card {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 14px;
        background: #ffffff;
        border: 2px solid #e2e8f0;
        border-radius: 14px;
        padding: 14px 18px;
        cursor: pointer;
        transition: all 0.2s ease;
        margin: 0;
    }
    .fe-ins-option-card:hover {
        border-color: #93c5fd;
        background: #f8fafc;
    }
    .fe-ins-option-card.selected {
        border-color: #0284c7;
        background: #f0f9ff;
        box-shadow: 0 4px 12px rgba(2, 132, 199, 0.08);
    }
    .fe-ins-opt-left {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .fe-ins-radio {
        width: 18px;
        height: 18px;
        accent-color: #0284c7;
        cursor: pointer;
    }
    .fe-ins-opt-info {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    .fe-ins-opt-title {
        font-size: 0.9rem;
        font-weight: 800;
        color: #0f172a;
    }
    .fe-ins-opt-desc {
        font-size: 0.78rem;
        color: #10b981;
        font-weight: 700;
    }
    .fe-ins-opt-price {
        font-size: 1.05rem;
        font-weight: 900;
        color: #0284c7;
        white-space: nowrap;
    }

    /* Responsive form helper */
    .fe-form-row-2 { grid-template-columns: 1fr 1fr; }
    .fe-form-row-guest { grid-template-columns: 0.85fr 1.5fr 1.5fr 1.45fr; gap: 16px; }
    .fe-input.is-invalid { border-color: #dc2626 !important; background: #fef2f2 !important; }
    .hotel-dob-picker { cursor: pointer; }
    .select2-container--default .select2-selection--single {
        height: 50px !important;
        background: var(--gray-50) !important;
        border: 1.5px solid var(--gray-100) !important;
        border-radius: 12px !important;
        display: flex !important;
        align-items: center !important;
        font-weight: 600 !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 48px !important;
        padding-left: 16px !important;
        padding-right: 36px !important;
        color: var(--dark) !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 48px !important;
        right: 10px !important;
    }
    .select2-container { width: 100% !important; }

    /* Mobile Responsiveness */
    @media (max-width: 991px) {
        .fe-booking-grid { grid-template-columns: 1fr; gap: 20px; display: flex; flex-direction: column; }
        .fe-summary-card { position: static; }
        .fe-booking-main { order: 2; }
        .fe-booking-sidebar { order: 1; }
        .fe-form-row-guest { grid-template-columns: 1fr 1fr; }
    }

    @media (max-width: 767px) {
        .fe-form-row, .fe-form-row-2, .fe-form-row-guest { grid-template-columns: 1fr; gap: 15px; }
        .fe-card-body, .fe-summary-header, .fe-summary-body { padding: 20px; }
        .fe-booking-header { padding: 60px 0 80px; }
    }

    /* ══════════════════════════════════════════════════════
       HOTEL BOOKING RTL RULES
       ══════════════════════════════════════════════════════ */
    html[dir="rtl"] .fe-booking-grid,
    body[dir="rtl"] .fe-booking-grid {
        direction: rtl;
    }

    html[dir="rtl"] .fe-booking-main,
    body[dir="rtl"] .fe-booking-main {
        direction: rtl;
        text-align: right;
    }

    html[dir="rtl"] .fe-booking-sidebar,
    body[dir="rtl"] .fe-booking-sidebar {
        direction: rtl;
        text-align: right;
    }

    /* Cards & Headers in RTL */
    html[dir="rtl"] .fe-booking-card {
        text-align: right;
        direction: rtl;
    }

    html[dir="rtl"] .fe-card-header {
        direction: rtl;
        text-align: right;
    }

    html[dir="rtl"] .fe-card-body {
        direction: rtl;
        text-align: right;
    }

    /* Guest titles and Form Rows */
    html[dir="rtl"] .fe-guest-title {
        text-align: right;
        direction: rtl;
    }

    html[dir="rtl"] .fe-form-row,
    html[dir="rtl"] .fe-form-row-2 {
        direction: rtl;
    }

    html[dir="rtl"] .fe-label {
        text-align: right;
        direction: rtl;
    }

    html[dir="rtl"] .fe-input,
    html[dir="rtl"] select.fe-input {
        text-align: right;
        direction: rtl;
    }

    html[dir="rtl"] .fe-input[type="email"],
    html[dir="rtl"] .fe-input[type="tel"],
    html[dir="rtl"] input[name*="phone"],
    html[dir="rtl"] input[name*="email"] {
        text-align: left !important;
        direction: ltr !important;
    }

    /* Timer Card */
    html[dir="rtl"] .fe-session-timer-card {
        direction: rtl;
    }

    /* Insurance Cross-Sell Component */
    html[dir="rtl"] .fe-insurance-card,
    html[dir="rtl"] .fe-ins-header,
    html[dir="rtl"] .fe-ins-titles,
    html[dir="rtl"] .fe-ins-benefit-item,
    html[dir="rtl"] .fe-ins-option-card {
        direction: rtl;
        text-align: right;
    }

    /* Summary Card in Sidebar */
    html[dir="rtl"] .fe-summary-card,
    html[dir="rtl"] .fe-summary-header,
    html[dir="rtl"] .fe-summary-body,
    html[dir="rtl"] .fe-summary-details,
    html[dir="rtl"] .fe-summary-hotel,
    html[dir="rtl"] .fe-summary-room {
        direction: rtl;
        text-align: right;
    }

    html[dir="rtl"] .fe-summary-item {
        direction: rtl;
    }

    /* Select2 dropdown in RTL if present */
    html[dir="rtl"] .select2-container--default .select2-selection--single {
        direction: rtl;
        text-align: right;
    }

    html[dir="rtl"] .select2-container--default .select2-selection--single .select2-selection__arrow {
        left: 10px !important;
        right: auto !important;
    }

    html[dir="rtl"] .select2-container--default .select2-selection--single .select2-selection__rendered {
        padding-right: 16px !important;
        padding-left: 36px !important;
        text-align: right !important;
        direction: rtl;
    }
</style>
@endpush

@push('scripts')
@if(app()->getLocale() == 'ar')
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/ar.js"></script>
@endif
<script>
    window.hotelInsuranceQuoteData = null;

    // ─── Hotel Guest DOB Flatpickr & Age-Bounded Validation ───
    function formatHotelYmd(d) {
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return `${y}-${m}-${day}`;
    }

    function parseHotelYmd(str) {
        if (!str || !/^\d{4}-\d{2}-\d{2}$/.test(str)) return null;
        const p = str.split('-').map(Number);
        return new Date(p[0], p[1] - 1, p[2]);
    }

    const hotelTodayDate = new Date();
    hotelTodayDate.setHours(0, 0, 0, 0);
    const hotelTodayYmd = formatHotelYmd(hotelTodayDate);
    const hotelCheckInStr = "{{ \Carbon\Carbon::parse($details['checkIn'] ?? now())->format('Y-m-d') }}";
    const hotelCheckInDate = parseHotelYmd(hotelCheckInStr) || new Date(hotelTodayDate.getTime());
    const hotelIsAr = "{{ app()->getLocale() }}" === "ar";

    // Adult: >= 13 years old on check-in date (children in hotel search are 0-12 yrs)
    const hotelAdultMaxDob = new Date(hotelCheckInDate.getFullYear() - 13, hotelCheckInDate.getMonth(), hotelCheckInDate.getDate());
    const hotelAdultMinDob = new Date(hotelTodayDate.getFullYear() - 120, hotelTodayDate.getMonth(), hotelTodayDate.getDate());

    function getHotelChildBounds(childAge) {
        const parsedAge = parseInt(childAge, 10);
        const hasDeclaredAge = !isNaN(parsedAge) && parsedAge >= 0;
        const targetAge = hasDeclaredAge ? parsedAge : 12;

        // Exact DOB window so guest is `targetAge` years old on check-in date:
        // minDob = checkIn - (targetAge + 1) years + 1 day
        // maxDob = min(today, checkIn - targetAge years)
        const minDob = new Date(
            hotelCheckInDate.getFullYear() - (targetAge + 1),
            hotelCheckInDate.getMonth(),
            hotelCheckInDate.getDate() + 1
        );
        let maxDob = hasDeclaredAge
            ? new Date(hotelCheckInDate.getFullYear() - targetAge, hotelCheckInDate.getMonth(), hotelCheckInDate.getDate())
            : new Date(hotelTodayDate.getTime());

        if (maxDob > hotelTodayDate) {
            maxDob = new Date(hotelTodayDate.getTime());
        }
        if (minDob > maxDob) {
            minDob.setTime(maxDob.getTime());
        }
        return { minDob, maxDob, targetAge, hasDeclaredAge };
    }

    function validateHotelDobInput($input, showRequiredError = false) {
        if (!$input || !$input.length) return true;
        const val = ($input.val() || '').trim();
        const paxType = ($input.data('pax-type') || 'adult').toString().toLowerCase();
        const childAge = $input.data('child-age');
        const $err = $input.siblings('.hotel-dob-error');

        if (!val) {
            if (showRequiredError) {
                $input.addClass('is-invalid');
                const msg = hotelIsAr ? 'يرجى اختيار تاريخ الميلاد.' : 'Please select a date of birth.';
                if ($err.length) $err.text(msg).show();
                return false;
            }
            $input.removeClass('is-invalid');
            if ($err.length) $err.hide().text('');
            return true;
        }

        const dobDate = parseHotelYmd(val);
        let errMsg = '';

        if (!dobDate || isNaN(dobDate.getTime()) || dobDate > hotelTodayDate) {
            errMsg = hotelIsAr ? 'تاريخ الميلاد غير صالح.' : 'Invalid date of birth.';
        } else if (paxType === 'child') {
            const bounds = getHotelChildBounds(childAge);
            if (dobDate < bounds.minDob || dobDate > bounds.maxDob) {
                const ageText = bounds.targetAge === 0
                    ? (hotelIsAr ? 'أقل من سنة' : '< 1 year')
                    : (hotelIsAr ? `${bounds.targetAge} سنوات` : `${bounds.targetAge} years`);
                errMsg = hotelIsAr
                    ? `يجب أن يطابق تاريخ ميلاد الطفل العمر المحدد (${ageText}): بين ${formatHotelYmd(bounds.minDob)} و ${formatHotelYmd(bounds.maxDob)}.`
                    : `Child DOB must match the selected age (${ageText}): allowed between ${formatHotelYmd(bounds.minDob)} and ${formatHotelYmd(bounds.maxDob)}.`;
            }
        } else {
            if (dobDate > hotelAdultMaxDob) {
                errMsg = hotelIsAr
                    ? 'يجب أن يكون عمر البالغ 13 سنة فأكثر.'
                    : 'Adult guest must be at least 13 years old.';
            } else if (dobDate < hotelAdultMinDob) {
                errMsg = hotelIsAr ? 'تاريخ الميلاد غير صالح.' : 'Invalid date of birth.';
            }
        }

        if (errMsg) {
            $input.addClass('is-invalid');
            if ($err.length) $err.text(errMsg).show();
            return false;
        }

        $input.removeClass('is-invalid');
        if ($err.length) $err.hide().text('');
        return true;
    }

    function initHotelDobPickers() {
        if (typeof flatpickr === 'undefined') return;

        document.querySelectorAll('.hotel-dob-adult').forEach(function(el) {
            const fp = flatpickr(el, {
                dateFormat: 'Y-m-d',
                minDate: formatHotelYmd(hotelAdultMinDob),
                maxDate: formatHotelYmd(hotelAdultMaxDob),
                disableMobile: 'true',
                locale: '{{ app()->getLocale() }}',
                onOpen: function(selectedDates, dateStr, instance) {
                    if (!el.value) {
                        const jumpTarget = new Date(hotelTodayDate.getFullYear() - 30, hotelTodayDate.getMonth(), 1);
                        instance.jumpToDate(jumpTarget);
                    }
                },
                onChange: function(selectedDates, dateStr, instance) {
                    validateHotelDobInput($(instance.element), true);
                },
                onClose: function(selectedDates, dateStr, instance) {
                    validateHotelDobInput($(instance.element), false);
                }
            });
            el._hotelFlatpickr = fp;
        });

        document.querySelectorAll('.hotel-dob-child').forEach(function(el) {
            const childAge = parseInt(el.getAttribute('data-child-age') || '0', 10);
            const bounds = getHotelChildBounds(childAge);
            const fp = flatpickr(el, {
                dateFormat: 'Y-m-d',
                minDate: formatHotelYmd(bounds.minDob),
                maxDate: formatHotelYmd(bounds.maxDob),
                disableMobile: 'true',
                locale: '{{ app()->getLocale() }}',
                onOpen: function(selectedDates, dateStr, instance) {
                    if (!el.value) {
                        instance.jumpToDate(new Date(bounds.maxDob.getTime()));
                    }
                },
                onChange: function(selectedDates, dateStr, instance) {
                    validateHotelDobInput($(instance.element), true);
                },
                onClose: function(selectedDates, dateStr, instance) {
                    validateHotelDobInput($(instance.element), false);
                }
            });
            el._hotelFlatpickr = fp;
        });
    }

    @if(\App\Models\Setting::get('insurance_enabled', '1') == '1')
    function fetchHotelInsuranceQuote() {
        $('#insurancePriceDisplay').html('<span class="spinner-border spinner-border-sm text-primary" role="status" style="width: 12px; height: 12px; border-width: 2px;"></span> <span class="fs-12 text-muted ms-1">{{ __("Calculating...") }}</span>');
        $('#insuranceTotalOptionPrice').html('<span class="spinner-border spinner-border-sm text-primary me-1" role="status" style="width: 12px; height: 12px; border-width: 2px;"></span> <span class="fs-12 text-muted">{{ __("Calculating...") }}</span>');

        @php
            $paxCount = max(1, ((int)($details['adults'] ?? 1) + (int)($details['childs'] ?? 0)));
            $destCountry = $details['countryCode'] ?? $details['countryName'] ?? 'GLOBAL';
            $checkInDate = \Carbon\Carbon::parse($details['checkIn'] ?? now())->format('Y-m-d');
            $checkOutDate = \Carbon\Carbon::parse($details['checkOut'] ?? now()->addDays(5))->format('Y-m-d');
            $baseCost = floatval($details['total_amount'] ?? 0);
        @endphp

        $.ajax({
            url: '{{ route("insurance.quote") }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                destination_country: '{{ $destCountry }}',
                departure_date: '{{ $checkInDate }}',
                return_date: '{{ $checkOutDate }}',
                trip_cost: {{ $baseCost }},
                passengers_count: {{ $paxCount }},
                booking_type: 'hotel'
            },
            success: function(res) {
                if (res && res.success) {
                    window.hotelInsuranceQuoteData = res;
                    $('#insurancePriceDisplay').text(res.unit_price.toFixed(2) + ' SAR');
                    $('#insuranceTotalOptionPrice').text('+ ' + res.selling_price.toFixed(2) + ' SAR');
                    $('#hiddenInsuranceQuoteId').val(res.quote_id);
                    if ($('input[name="include_insurance"]:checked').val() == '1') {
                        updateHotelGrandTotal();
                    }
                } else {
                    $('#insurancePriceDisplay').text('-- SAR');
                    $('#insuranceTotalOptionPrice').text('-- SAR');
                }
            },
            error: function() {
                $('#insurancePriceDisplay').text('-- SAR');
                $('#insuranceTotalOptionPrice').text('-- SAR');
            }
        });
    }

    $(document).on('change', 'input[name="include_insurance"]', function() {
        if ($(this).val() == '1') {
            $('#optAddInsuranceWrapper').addClass('selected');
            $('#optNoInsuranceWrapper').removeClass('selected');
        } else {
            $('#optNoInsuranceWrapper').addClass('selected');
            $('#optAddInsuranceWrapper').removeClass('selected');
        }
        updateHotelGrandTotal();
    });

    function updateHotelGrandTotal() {
        let baseTotal = parseFloat($('#hotelGrandTotalAmount').data('base')) || 0;
        let insuranceTotal = ($('input[name="include_insurance"]:checked').val() == '1') ? (window.hotelInsuranceQuoteData?.selling_price || 0) : 0;

        $('#hiddenInsuranceAmount').val(insuranceTotal.toFixed(2));

        if (insuranceTotal > 0) {
            $('#sidebarHotelInsuranceRow').slideDown(200);
            $('#sidebarHotelInsuranceAmount').text('+ ' + insuranceTotal.toFixed(2) + ' SAR');
        } else {
            $('#sidebarHotelInsuranceRow').slideUp(200);
        }

        let finalTotal = baseTotal + insuranceTotal;
        $('#hotelGrandTotalAmount').text(finalTotal.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    }
    @endif

    document.addEventListener('DOMContentLoaded', function() {
        @if(\App\Models\Setting::get('insurance_enabled', '1') == '1')
        fetchHotelInsuranceQuote();
        @endif

        if (typeof BookingDraftManager !== 'undefined') {
            window.hotelDraftManager = new BookingDraftManager('#hotelBookingForm', 'hotel_{{ md5(url()->full()) }}');
        }

        initHotelDobPickers();

        if (typeof $.fn.select2 !== 'undefined') {
            $('.fe-select2').select2({
                placeholder: '{{ __("Select Nationality") }}',
                allowClear: false,
                width: '100%'
            });
        }

        $('#hotelBookingForm').on('submit', function(e) {
            let firstInvalid = null;
            let firstErrMsg = '';

            $('.hotel-dob-picker').each(function() {
                const $el = $(this);
                if (!validateHotelDobInput($el, true)) {
                    if (!firstInvalid) {
                        firstInvalid = $el;
                        const label = $el.data('guest-label') || '';
                        const inlineMsg = $el.siblings('.hotel-dob-error').text().trim();
                        firstErrMsg = label ? `${label}: ${inlineMsg}` : inlineMsg;
                    }
                }
            });

            if (!firstInvalid) {
                $('.hotel-nationality-select').each(function() {
                    const $el = $(this);
                    if (!$el.val() || !$el.val().trim()) {
                        firstInvalid = $el;
                        const label = $el.data('guest-label') || '';
                        const msg = hotelIsAr ? 'يرجى اختيار الجنسية.' : 'Please select nationality.';
                        firstErrMsg = label ? `${label}: ${msg}` : msg;
                        return false;
                    }
                });
            }

            if (firstInvalid) {
                e.preventDefault();
                let $errBox = $('#hotel-form-submit-error');
                if ($errBox.length === 0) {
                    $('.fe-booking-action').prepend('<div id="hotel-form-submit-error" class="alert alert-danger" style="border-radius:12px; background:#fef2f2; border:1px solid #fecaca; color:#dc2626; padding:12px 16px; margin-bottom:15px; text-align:center; font-weight:700;"><i class="fas fa-exclamation-circle me-2"></i> <span></span></div>');
                    $errBox = $('#hotel-form-submit-error');
                }
                $errBox.find('span').text(firstErrMsg);
                const $scrollTarget = firstInvalid.is(':visible') ? firstInvalid : firstInvalid.next('.select2-container');
                if ($scrollTarget.length && $scrollTarget.offset()) {
                    $('html, body').animate({ scrollTop: $scrollTarget.offset().top - 140 }, 400);
                }
                firstInvalid.focus();
                if (firstInvalid[0] && firstInvalid[0]._flatpickr) {
                    firstInvalid[0]._flatpickr.open();
                } else if (firstInvalid.hasClass('fe-select2') && typeof $.fn.select2 !== 'undefined') {
                    firstInvalid.select2('open');
                }
                return false;
            }
        });
    });
</script>
@endpush
