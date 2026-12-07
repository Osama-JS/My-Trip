{{-- Authentic OTA Multi-Tab Search Engine Component --}}
<div class="fe-search-box fe-search-box-pro fe-search-ota">
    {{-- Header & Tabs --}}
    <div class="fe-search-ota-head">
        <div class="fe-search-tabs" role="tablist">
            <button type="button" class="fe-search-tab active" data-tab="trips-search" role="tab" aria-selected="true">
                <span class="fe-tab-icon"><i class="fas fa-suitcase-rolling"></i></span>
                <span>{{ __('Tour Packages') }}</span>
                <span class="fe-tab-badge">{{ __('Popular') }}</span>
            </button>
            <button type="button" class="fe-search-tab" data-tab="flights-search" role="tab" aria-selected="false">
                <span class="fe-tab-icon"><i class="fas fa-plane-departure"></i></span>
                <span>{{ __('Flights') }}</span>
            </button>
            <button type="button" class="fe-search-tab" data-tab="hotels-search" role="tab" aria-selected="false">
                <span class="fe-tab-icon"><i class="fas fa-hotel"></i></span>
                <span>{{ __('Hotels') }}</span>
            </button>
        </div>

        <div class="fe-search-ota-guarantee">
            <i class="fas fa-shield-alt"></i>
            <span>{{ __('Best Price Guarantee') }}</span>
        </div>
    </div>

    {{-- Tab 1: Tour Packages Search --}}
    <form class="fe-search-form fe-search-form-trips" id="trips-search" action="{{ route('trips.index') }}" method="GET">
        <div class="fe-ota-field">
            <div class="fe-ota-field-icon"><i class="fas fa-map-marker-alt"></i></div>
            <div class="fe-ota-field-body">
                <label class="fe-form-label" for="sb_trip_dest">{{ __('Destination') }}</label>
                <select name="destination" id="sb_trip_dest" class="fe-ota-input fe-ota-select2" data-search="true">
                    <option value="">{{ __('All Destinations') }}</option>
                    @foreach($countries ?? [] as $country)
                        <option value="{{ $country->id }}">{{ $country->name ?? $country->nicename }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="fe-ota-field">
            <div class="fe-ota-field-icon"><i class="fas fa-th-large"></i></div>
            <div class="fe-ota-field-body">
                <label class="fe-form-label" for="sb_trip_cat">{{ __('Category') }}</label>
                <select name="category" id="sb_trip_cat" class="fe-ota-input fe-ota-select2" data-search="true">
                    <option value="">{{ __('All Categories') }}</option>
                    @foreach($categories ?? [] as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="fe-ota-field">
            <div class="fe-ota-field-icon"><i class="far fa-clock"></i></div>
            <div class="fe-ota-field-body">
                <label class="fe-form-label" for="sb_trip_dur">{{ __('Duration') }}</label>
                <select name="duration" id="sb_trip_dur" class="fe-ota-input fe-ota-select2" data-search="false">
                    <option value="">{{ __('Any Duration') }}</option>
                    <option value="3">{{ __('Up to 3 Days') }}</option>
                    <option value="7">{{ __('Up to 7 Days') }}</option>
                    <option value="14">{{ __('Up to 14 Days') }}</option>
                    <option value="30">{{ __('15+ Days') }}</option>
                </select>
            </div>
        </div>

        <div class="fe-ota-field">
            <div class="fe-ota-field-icon"><i class="fas fa-search"></i></div>
            <div class="fe-ota-field-body">
                <label class="fe-form-label" for="sb_trip_kw">{{ __('Keyword') }}</label>
                <input type="text" name="q" id="sb_trip_kw" class="fe-ota-input" placeholder="{{ __('City, trip title...') }}">
            </div>
        </div>

        <button type="submit" class="fe-btn fe-btn-primary fe-btn-lg fe-search-submit-btn">
            <i class="fas fa-search"></i>
            <span>{{ __('Search Trips') }}</span>
        </button>
    </form>

    {{-- Tab 2: Flights Search --}}
    <form class="fe-search-form fe-search-form-flights" id="flights-search" style="display:none" action="{{ route('flights') }}" method="GET">
        <input type="hidden" name="journeyType" id="sb_flight_journey" value="OneWay">
        <input type="hidden" name="class" id="sb_flight_class" value="Economy">

        <div class="fe-flight-subbar">
            <div class="fe-flight-pills" data-target="sb_flight_journey">
                <button type="button" class="fe-flight-pill active" data-val="OneWay">
                    <i class="fas fa-arrow-right fe-rtl-flip"></i> {{ __('One Way') }}
                </button>
                <button type="button" class="fe-flight-pill" data-val="Return">
                    <i class="fas fa-exchange-alt"></i> {{ __('Round Trip') }}
                </button>
            </div>
            <div class="fe-flight-pills" data-target="sb_flight_class">
                <button type="button" class="fe-flight-pill active" data-val="Economy">{{ __('Economy') }}</button>
                <button type="button" class="fe-flight-pill" data-val="Business">{{ __('Business') }}</button>
                <button type="button" class="fe-flight-pill" data-val="First">{{ __('First') }}</button>
            </div>
        </div>

        <div class="fe-ota-flight-grid">
            <div class="fe-ota-route-group">
                <div class="fe-ota-field">
                    <div class="fe-ota-field-icon"><i class="fas fa-plane-departure"></i></div>
                    <div class="fe-ota-field-body">
                        <label class="fe-form-label" for="sb_flight_origin">{{ __('From') }}</label>
                        <select name="origin" id="sb_flight_origin" class="fe-ota-input fe-ota-select2" data-search="true" data-tags="true" data-placeholder="{{ __('Departure city or airport') }}">
                            <option value=""></option>
                            <option value="RUH - الرياض (King Khalid Intl)">RUH - الرياض (King Khalid Intl)</option>
                            <option value="JED - جدة (King Abdulaziz Intl)">JED - جدة (King Abdulaziz Intl)</option>
                            <option value="DMM - الدمام (King Fahd Intl)">DMM - الدمام (King Fahd Intl)</option>
                            <option value="MED - المدينة المنورة (Prince Mohammad Bin Abdulaziz)">MED - المدينة المنورة (Prince Mohammad Bin Abdulaziz)</option>
                            <option value="DXB - دبي (Dubai Intl)">DXB - دبي (Dubai Intl)</option>
                            <option value="CAI - القاهرة (Cairo Intl)">CAI - القاهرة (Cairo Intl)</option>
                            <option value="IST - إسطنبول (Istanbul Airport)">IST - إسطنبول (Istanbul Airport)</option>
                            <option value="LHR - لندن (London Heathrow)">LHR - لندن (London Heathrow)</option>
                            <option value="CDG - باريس (Charles de Gaulle)">CDG - باريس (Charles de Gaulle)</option>
                            <option value="KUL - كوالالمبور (Kuala Lumpur Intl)">KUL - كوالالمبور (Kuala Lumpur Intl)</option>
                        </select>
                    </div>
                </div>

                <button type="button" class="fe-ota-swap-btn" id="feHomeSwapFlight" title="{{ __('Swap') }}" aria-label="{{ __('Swap') }}">
                    <i class="fas fa-exchange-alt"></i>
                </button>

                <div class="fe-ota-field">
                    <div class="fe-ota-field-icon"><i class="fas fa-plane-arrival"></i></div>
                    <div class="fe-ota-field-body">
                        <label class="fe-form-label" for="sb_flight_dest">{{ __('To') }}</label>
                        <select name="destination" id="sb_flight_dest" class="fe-ota-input fe-ota-select2" data-search="true" data-tags="true" data-placeholder="{{ __('Arrival city or airport') }}">
                            <option value=""></option>
                            <option value="RUH - الرياض (King Khalid Intl)">RUH - الرياض (King Khalid Intl)</option>
                            <option value="JED - جدة (King Abdulaziz Intl)">JED - جدة (King Abdulaziz Intl)</option>
                            <option value="DMM - الدمام (King Fahd Intl)">DMM - الدمام (King Fahd Intl)</option>
                            <option value="MED - المدينة المنورة (Prince Mohammad Bin Abdulaziz)">MED - المدينة المنورة (Prince Mohammad Bin Abdulaziz)</option>
                            <option value="DXB - دبي (Dubai Intl)">DXB - دبي (Dubai Intl)</option>
                            <option value="CAI - القاهرة (Cairo Intl)">CAI - القاهرة (Cairo Intl)</option>
                            <option value="IST - إسطنبول (Istanbul Airport)">IST - إسطنبول (Istanbul Airport)</option>
                            <option value="LHR - لندن (London Heathrow)">LHR - لندن (London Heathrow)</option>
                            <option value="CDG - باريس (Charles de Gaulle)">CDG - باريس (Charles de Gaulle)</option>
                            <option value="KUL - كوالالمبور (Kuala Lumpur Intl)">KUL - كوالالمبور (Kuala Lumpur Intl)</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="fe-ota-field">
                <div class="fe-ota-field-icon"><i class="far fa-calendar-alt"></i></div>
                <div class="fe-ota-field-body">
                    <label class="fe-form-label" for="sb_flight_date">{{ __('Departure Date') }}</label>
                    <input type="date" name="departure_date" id="sb_flight_date" class="fe-ota-input" min="{{ date('Y-m-d') }}">
                </div>
            </div>

            <div class="fe-ota-field">
                <div class="fe-ota-field-icon"><i class="fas fa-users"></i></div>
                <div class="fe-ota-field-body">
                    <label class="fe-form-label" for="sb_flight_pax">{{ __('Travelers') }}</label>
                    <select name="adults" id="sb_flight_pax" class="fe-ota-input fe-ota-select2" data-search="false">
                        @for($p = 1; $p <= 6; $p++)
                            <option value="{{ $p }}">{{ $p }} {{ $p == 1 ? __('Adult') : __('Adults') }}</option>
                        @endfor
                    </select>
                </div>
            </div>

            <button type="submit" class="fe-btn fe-btn-primary fe-btn-lg fe-search-submit-btn">
                <i class="fas fa-search"></i>
                <span>{{ __('Search Flights') }}</span>
            </button>
        </div>
    </form>

    {{-- Tab 3: Hotels Search --}}
    <form class="fe-search-form fe-search-form-hotels" id="hotels-search" style="display:none" action="{{ route('hotels') }}" method="GET">
        <div class="fe-ota-field">
            <div class="fe-ota-field-icon"><i class="fas fa-city"></i></div>
            <div class="fe-ota-field-body">
                <label class="fe-form-label" for="sb_hotel_city">{{ __('City') }}</label>
                <select name="city" id="sb_hotel_city" class="fe-ota-input fe-ota-select2" data-search="true" data-tags="true" data-placeholder="{{ __('Enter city or destination') }}">
                    <option value=""></option>
                    <option value="Riyadh - الرياض">Riyadh - الرياض</option>
                    <option value="Jeddah - جدة">Jeddah - جدة</option>
                    <option value="Makkah - مكة المكرمة">Makkah - مكة المكرمة</option>
                    <option value="Madinah - المدينة المنورة">Madinah - المدينة المنورة</option>
                    <option value="Dubai - دبي">Dubai - دبي</option>
                    <option value="Istanbul - إسطنبول">Istanbul - إسطنبول</option>
                    <option value="Cairo - القاهرة">Cairo - القاهرة</option>
                    <option value="London - لندن">London - لندن</option>
                    <option value="Paris - باريس">Paris - باريس</option>
                    <option value="Kuala Lumpur - كوالالمبور">Kuala Lumpur - كوالالمبور</option>
                </select>
            </div>
        </div>

        <div class="fe-ota-field">
            <div class="fe-ota-field-icon"><i class="far fa-calendar-check"></i></div>
            <div class="fe-ota-field-body">
                <label class="fe-form-label" for="sb_hotel_checkin">{{ __('Check-in') }}</label>
                <input type="date" name="check_in" id="sb_hotel_checkin" class="fe-ota-input" min="{{ date('Y-m-d') }}">
            </div>
        </div>

        <div class="fe-ota-field">
            <div class="fe-ota-field-icon"><i class="far fa-calendar-times"></i></div>
            <div class="fe-ota-field-body">
                <label class="fe-form-label" for="sb_hotel_checkout">{{ __('Check-out') }}</label>
                <input type="date" name="check_out" id="sb_hotel_checkout" class="fe-ota-input" min="{{ date('Y-m-d', strtotime('+1 day')) }}">
            </div>
        </div>

        <div class="fe-ota-field">
            <div class="fe-ota-field-icon"><i class="fas fa-user-friends"></i></div>
            <div class="fe-ota-field-body">
                <label class="fe-form-label" for="sb_hotel_adults">{{ __('Guests') }}</label>
                <select name="adults" id="sb_hotel_adults" class="fe-ota-input fe-ota-select2" data-search="false">
                    @for($g = 1; $g <= 6; $g++)
                        <option value="{{ $g }}" {{ $g == 2 ? 'selected' : '' }}>{{ $g }} {{ $g == 1 ? __('Guest') : __('Guests') }}</option>
                    @endfor
                </select>
            </div>
        </div>

        <button type="submit" class="fe-btn fe-btn-primary fe-btn-lg fe-search-submit-btn">
            <i class="fas fa-search"></i>
            <span>{{ __('Search Hotels') }}</span>
        </button>
    </form>

    {{-- Quick Search Shortcuts --}}
    <div class="fe-search-quick-tags">
        <span class="fe-quick-label"><i class="fas fa-bolt text-accent"></i> {{ __('Quick Explore') }}:</span>
        <a href="{{ route('flights') }}" class="fe-quick-tag">
            <i class="fas fa-plane"></i> {{ __('Book Flights') }}
        </a>
        <a href="{{ route('hotels') }}" class="fe-quick-tag">
            <i class="fas fa-hotel"></i> {{ __('Book Hotels') }}
        </a>
        @foreach(($destinations ?? collect())->take(3) as $qDest)
            <a href="{{ route('trips.index', ['destination' => $qDest->id]) }}" class="fe-quick-tag">
                <i class="fas fa-map-pin"></i> {{ $qDest->name ?? $qDest->nicename }}
            </a>
        @endforeach
    </div>
</div>

<script>
    (function() {
        const tabs = document.querySelectorAll('.fe-search-box-pro .fe-search-tab');
        const forms = document.querySelectorAll('.fe-search-box-pro .fe-search-form');
        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                tabs.forEach(t => {
                    t.classList.remove('active');
                    t.setAttribute('aria-selected', 'false');
                });
                forms.forEach(f => f.style.display = 'none');
                tab.classList.add('active');
                tab.setAttribute('aria-selected', 'true');
                const targetForm = document.getElementById(tab.dataset.tab);
                if (targetForm) {
                    targetForm.style.display = targetForm.id === 'flights-search' ? 'flex' : 'grid';
                }
            });
        });

        // Flight sub-pills (Journey type & Cabin class)
        document.querySelectorAll('.fe-flight-pills').forEach(group => {
            const targetInput = document.getElementById(group.dataset.target);
            const pills = group.querySelectorAll('.fe-flight-pill');
            pills.forEach(pill => {
                pill.addEventListener('click', () => {
                    pills.forEach(p => p.classList.remove('active'));
                    pill.classList.add('active');
                    if (targetInput) targetInput.value = pill.dataset.val;
                });
            });
        });

        // Flight swap button
        const swapBtn = document.getElementById('feHomeSwapFlight');
        const originInput = document.getElementById('sb_flight_origin');
        const destInput = document.getElementById('sb_flight_dest');
        if (swapBtn && originInput && destInput) {
            swapBtn.addEventListener('click', () => {
                const temp = originInput.value;
                const nextOrigin = destInput.value;

                if (window.jQuery && jQuery.fn && jQuery.fn.select2) {
                    const $origin = jQuery(originInput);
                    const $dest = jQuery(destInput);
                    if (nextOrigin && !$origin.find('option').filter((_, o) => o.value === nextOrigin).length) {
                        $origin.append(new Option(nextOrigin, nextOrigin, true, true));
                    }
                    if (temp && !$dest.find('option').filter((_, o) => o.value === temp).length) {
                        $dest.append(new Option(temp, temp, true, true));
                    }
                    $origin.val(nextOrigin).trigger('change');
                    $dest.val(temp).trigger('change');
                } else {
                    originInput.value = nextOrigin;
                    destInput.value = temp;
                }
                swapBtn.classList.toggle('swapped');
            });
        }

        // Dynamic check-out min date
        const checkInInput = document.getElementById('sb_hotel_checkin');
        const checkOutInput = document.getElementById('sb_hotel_checkout');
        if (checkInInput && checkOutInput) {
            checkInInput.addEventListener('change', function() {
                if (!this.value) return;
                const d = new Date(this.value);
                d.setDate(d.getDate() + 1);
                const nextDay = d.toISOString().split('T')[0];
                checkOutInput.min = nextDay;
                if (checkOutInput.value && checkOutInput.value <= this.value) {
                    checkOutInput.value = nextDay;
                }
            });
        }
    })();
</script>

@push('styles')
<style>
    .fe-search-ota .select2-container {
        width: 100% !important;
        max-width: 100% !important;
    }
    .fe-search-ota .select2-container--default .select2-selection--single {
        border: none;
        background: transparent;
        height: 26px;
        display: flex;
        align-items: center;
        outline: none;
    }
    .fe-search-ota .select2-container--default .select2-selection--single .select2-selection__rendered {
        padding: 0;
        padding-inline-end: 20px;
        line-height: 26px;
        font-family: inherit;
        font-size: 0.93rem;
        font-weight: 700;
        color: var(--dark);
    }
    .fe-search-ota .select2-container--default .select2-selection--single .select2-selection__placeholder {
        color: var(--gray-400);
        font-weight: 500;
    }
    .fe-search-ota .select2-container--default .select2-selection--single .select2-selection__clear {
        color: var(--gray-400);
        font-size: 1rem;
        margin-inline-end: 6px;
    }
    .fe-search-ota .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 26px;
        top: 0;
        inset-inline-end: 0;
        left: auto;
        width: 18px;
    }
    .fe-search-ota .select2-container--default .select2-selection--single .select2-selection__arrow b {
        border-color: var(--gray-500) transparent transparent transparent;
    }
    .fe-search-ota .select2-container--default.select2-container--open .select2-selection--single .select2-selection__arrow b {
        border-color: transparent transparent var(--primary) transparent;
    }
    html[data-theme="dark"] .fe-search-ota .select2-container--default .select2-selection--single .select2-selection__arrow b {
        border-color: #94a3b8 transparent transparent transparent;
    }
    html[data-theme="dark"] .fe-search-ota .select2-container--default.select2-container--open .select2-selection--single .select2-selection__arrow b {
        border-color: transparent transparent #60a5fa transparent;
    }
    [dir="rtl"] .fe-search-ota .select2-container--default .select2-selection--single .select2-selection__arrow {
        right: auto;
        left: 0;
    }
    .fe-ota-select2-dropdown {
        border: 1px solid var(--gray-200) !important;
        border-radius: 14px !important;
        box-shadow: 0 18px 40px rgba(15, 23, 42, 0.14) !important;
        overflow: hidden;
        margin-top: 8px;
        z-index: 99999 !important;
        background: #ffffff !important;
    }
    .fe-ota-select2-dropdown .select2-search--dropdown {
        padding: 10px;
    }
    .fe-ota-select2-dropdown .select2-search__field {
        border: 1.5px solid var(--gray-200) !important;
        border-radius: 10px !important;
        padding: 8px 12px !important;
        font-family: inherit;
        font-size: 0.88rem;
        outline: none;
    }
    .fe-ota-select2-dropdown .select2-search__field:focus {
        border-color: var(--primary) !important;
    }
    .fe-ota-select2-dropdown .select2-results__option {
        padding: 10px 14px;
        font-size: 0.9rem;
        font-weight: 600;
        color: var(--dark);
        transition: background 0.15s ease;
    }
    .fe-ota-select2-dropdown .select2-results__option--highlighted[aria-selected] {
        background: var(--primary) !important;
        color: #ffffff !important;
    }
    .fe-ota-select2-dropdown .select2-results__option[aria-selected="true"] {
        background: var(--primary-50);
        color: var(--primary);
        font-weight: 800;
    }

    html[data-theme="dark"] .fe-search-ota .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: #f8fafc;
    }
    html[data-theme="dark"] .fe-ota-select2-dropdown {
        background: #1e293b !important;
        border-color: #334155 !important;
    }
    html[data-theme="dark"] .fe-ota-select2-dropdown .select2-search__field {
        background: #0f172a;
        color: #f8fafc;
        border-color: #334155 !important;
    }
    html[data-theme="dark"] .fe-ota-select2-dropdown .select2-results__option {
        color: #e2e8f0;
    }
    html[data-theme="dark"] .fe-ota-select2-dropdown .select2-results__option[aria-selected="true"] {
        background: rgba(59, 130, 246, 0.2);
        color: #93c5fd;
    }
</style>
@endpush

@push('scripts')
<script>
    jQuery(function($) {
        if (!$.fn.select2) return;
        const isRtl = document.documentElement.dir === 'rtl';

        $('.fe-search-ota select.fe-ota-select2').each(function() {
            const $el = $(this);
            const searchable = $el.data('search') === true || $el.data('search') === 'true';
            const tags = $el.data('tags') === true || $el.data('tags') === 'true';
            const placeholder = $el.data('placeholder') || '';

            const config = {
                width: '100%',
                dir: isRtl ? 'rtl' : 'ltr',
                minimumResultsForSearch: searchable ? 0 : Infinity,
                tags: tags,
                dropdownCssClass: 'fe-ota-select2-dropdown',
                language: {
                    noResults: function() {
                        return isRtl ? 'لا توجد نتائج مطابقة' : 'No results found';
                    }
                }
            };

            if (placeholder) {
                config.placeholder = placeholder;
                config.allowClear = true;
            }

            $el.select2(config);
        });

        $('.fe-search-ota .fe-ota-field').on('click', function(e) {
            if ($(e.target).closest('.select2-container').length) return;
            const $select = $(this).find('select.fe-ota-select2');
            if ($select.length) {
                $select.select2('open');
            }
        });
    });
</script>
@endpush