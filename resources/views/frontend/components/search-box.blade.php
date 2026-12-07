{{-- Authentic OTA Multi-Tab Search Engine Component (Unified Custom Autocomplete & Popovers — Zero Select2) --}}
@php
    $isAr = app()->getLocale() === 'ar';

    $tripCountriesList = collect($countries ?? [])->map(function ($c) {
        return [
            'id' => (string) $c->id,
            'name' => (string) ($c->name ?? $c->nicename ?? ''),
        ];
    })->filter(fn ($c) => $c['name'] !== '')->values()->all();

    $tripCategoriesList = collect($categories ?? [])->map(function ($c) {
        return [
            'id' => (string) $c->id,
            'name' => (string) ($c->name ?? ''),
        ];
    })->filter(fn ($c) => $c['name'] !== '')->values()->all();

    $tripDurationsList = [
        ['id' => '', 'name' => __('Any Duration'), 'sub' => $isAr ? 'عرض جميع المدد المتاحة' : 'Show all available durations'],
        ['id' => '3', 'name' => __('Up to 3 Days'), 'sub' => $isAr ? 'رحلات قصيرة وعطلات نهاية الأسبوع' : 'Short getaways & weekends'],
        ['id' => '7', 'name' => __('Up to 7 Days'), 'sub' => $isAr ? 'إجازات أسبوعية متكاملة' : 'Weekly curated vacations'],
        ['id' => '14', 'name' => __('Up to 14 Days'), 'sub' => $isAr ? 'برامج سياحية شاملة' : 'Extended multi-city tours'],
        ['id' => '30', 'name' => __('15+ Days'), 'sub' => $isAr ? 'رحلات طويلة واستكشافية' : 'Long international journeys'],
    ];

    $popularAirportsList = [
        ['airport_code' => 'RUH', 'city_name' => 'Riyadh', 'city_name_ar' => 'الرياض', 'airport_name' => 'King Khalid International Airport', 'airport_name_ar' => 'مطار الملك خالد الدولي'],
        ['airport_code' => 'JED', 'city_name' => 'Jeddah', 'city_name_ar' => 'جدة', 'airport_name' => 'King Abdulaziz International Airport', 'airport_name_ar' => 'مطار الملك عبدالعزيز الدولي'],
        ['airport_code' => 'DMM', 'city_name' => 'Dammam', 'city_name_ar' => 'الدمام', 'airport_name' => 'King Fahd International Airport', 'airport_name_ar' => 'مطار الملك فهد الدولي'],
        ['airport_code' => 'MED', 'city_name' => 'Madinah', 'city_name_ar' => 'المدينة المنورة', 'airport_name' => 'Prince Mohammad Bin Abdulaziz Airport', 'airport_name_ar' => 'مطار الأمير محمد بن عبدالعزيز'],
        ['airport_code' => 'DXB', 'city_name' => 'Dubai', 'city_name_ar' => 'دبي', 'airport_name' => 'Dubai International Airport', 'airport_name_ar' => 'مطار دبي الدولي'],
        ['airport_code' => 'CAI', 'city_name' => 'Cairo', 'city_name_ar' => 'القاهرة', 'airport_name' => 'Cairo International Airport', 'airport_name_ar' => 'مطار القاهرة الدولي'],
        ['airport_code' => 'IST', 'city_name' => 'Istanbul', 'city_name_ar' => 'إسطنبول', 'airport_name' => 'Istanbul Airport', 'airport_name_ar' => 'مطار إسطنبول الدولي'],
        ['airport_code' => 'LHR', 'city_name' => 'London', 'city_name_ar' => 'لندن', 'airport_name' => 'London Heathrow Airport', 'airport_name_ar' => 'مطار لندن هيثرو'],
    ];

    $popularHotelCitiesList = [
        ['id' => 'Riyadh', 'city_name' => 'Riyadh', 'city_name_ar' => 'الرياض', 'country_name' => 'Saudi Arabia', 'country_name_ar' => 'المملكة العربية السعودية'],
        ['id' => 'Jeddah', 'city_name' => 'Jeddah', 'city_name_ar' => 'جدة', 'country_name' => 'Saudi Arabia', 'country_name_ar' => 'المملكة العربية السعودية'],
        ['id' => 'Makkah', 'city_name' => 'Makkah', 'city_name_ar' => 'مكة المكرمة', 'country_name' => 'Saudi Arabia', 'country_name_ar' => 'المملكة العربية السعودية'],
        ['id' => 'Madinah', 'city_name' => 'Madinah', 'city_name_ar' => 'المدينة المنورة', 'country_name' => 'Saudi Arabia', 'country_name_ar' => 'المملكة العربية السعودية'],
        ['id' => 'Dubai', 'city_name' => 'Dubai', 'city_name_ar' => 'دبي', 'country_name' => 'United Arab Emirates', 'country_name_ar' => 'الإمارات العربية المتحدة'],
        ['id' => 'Istanbul', 'city_name' => 'Istanbul', 'city_name_ar' => 'إسطنبول', 'country_name' => 'Turkey', 'country_name_ar' => 'تركيا'],
        ['id' => 'Cairo', 'city_name' => 'Cairo', 'city_name_ar' => 'القاهرة', 'country_name' => 'Egypt', 'country_name_ar' => 'مصر'],
        ['id' => 'London', 'city_name' => 'London', 'city_name_ar' => 'لندن', 'country_name' => 'United Kingdom', 'country_name_ar' => 'المملكة المتحدة'],
    ];
@endphp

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
        <div class="fe-ota-field fe-ota-has-dropdown" data-dropdown="sb_dropdown_trip_dest">
            <div class="fe-ota-field-icon"><i class="fas fa-map-marker-alt"></i></div>
            <div class="fe-ota-field-body">
                <label class="fe-form-label" for="sb_trip_dest_text">{{ __('Destination') }}</label>
                <div class="fe-ota-input-wrap">
                    <input type="text" id="sb_trip_dest_text" class="fe-ota-input" placeholder="{{ __('All Destinations') }}" autocomplete="off">
                    <i class="fas fa-chevron-down fe-ota-caret"></i>
                </div>
                <input type="hidden" name="destination" id="sb_trip_dest" value="">
            </div>
            <div class="custom-autocomplete-dropdown" id="sb_dropdown_trip_dest" style="display:none;"></div>
        </div>

        <div class="fe-ota-field fe-ota-has-dropdown" data-dropdown="sb_dropdown_trip_cat">
            <div class="fe-ota-field-icon"><i class="fas fa-th-large"></i></div>
            <div class="fe-ota-field-body">
                <label class="fe-form-label" for="sb_trip_cat_text">{{ __('Category') }}</label>
                <div class="fe-ota-input-wrap">
                    <input type="text" id="sb_trip_cat_text" class="fe-ota-input" placeholder="{{ __('All Categories') }}" autocomplete="off">
                    <i class="fas fa-chevron-down fe-ota-caret"></i>
                </div>
                <input type="hidden" name="category" id="sb_trip_cat" value="">
            </div>
            <div class="custom-autocomplete-dropdown" id="sb_dropdown_trip_cat" style="display:none;"></div>
        </div>

        <div class="fe-ota-field fe-ota-has-dropdown" data-dropdown="sb_dropdown_trip_dur">
            <div class="fe-ota-field-icon"><i class="far fa-clock"></i></div>
            <div class="fe-ota-field-body">
                <label class="fe-form-label" for="sb_trip_dur_text">{{ __('Duration') }}</label>
                <div class="fe-ota-input-wrap">
                    <input type="text" id="sb_trip_dur_text" class="fe-ota-input fe-ota-readonly" value="{{ __('Any Duration') }}" readonly>
                    <i class="fas fa-chevron-down fe-ota-caret"></i>
                </div>
                <input type="hidden" name="duration" id="sb_trip_dur" value="">
            </div>
            <div class="custom-autocomplete-dropdown" id="sb_dropdown_trip_dur" style="display:none;"></div>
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

        <div class="fe-ota-flight-grid" id="sbFlightGrid">
            <div class="fe-ota-route-group">
                <div class="fe-ota-field fe-ota-has-dropdown" data-dropdown="sb_dropdown_flight_origin">
                    <div class="fe-ota-field-icon"><i class="fas fa-plane-departure"></i></div>
                    <div class="fe-ota-field-body">
                        <label class="fe-form-label" for="sb_flight_origin_text">{{ __('From') }}</label>
                        <input type="text" id="sb_flight_origin_text" class="fe-ota-input" placeholder="{{ __('Enter City') }}" autocomplete="off">
                        <input type="hidden" name="origin" id="sb_flight_origin" value="">
                        <input type="hidden" id="sb_flight_origin_code" value="">
                    </div>
                    <div class="custom-autocomplete-dropdown" id="sb_dropdown_flight_origin" style="display:none;"></div>
                </div>

                <button type="button" class="fe-ota-swap-btn" id="feHomeSwapFlight" title="{{ __('Swap') }}" aria-label="{{ __('Swap') }}">
                    <i class="fas fa-exchange-alt"></i>
                </button>

                <div class="fe-ota-field fe-ota-has-dropdown" data-dropdown="sb_dropdown_flight_dest">
                    <div class="fe-ota-field-icon"><i class="fas fa-plane-arrival"></i></div>
                    <div class="fe-ota-field-body">
                        <label class="fe-form-label" for="sb_flight_dest_text">{{ __('To') }}</label>
                        <input type="text" id="sb_flight_dest_text" class="fe-ota-input" placeholder="{{ __('Enter City') }}" autocomplete="off">
                        <input type="hidden" name="destination" id="sb_flight_dest" value="">
                        <input type="hidden" id="sb_flight_dest_code" value="">
                    </div>
                    <div class="custom-autocomplete-dropdown" id="sb_dropdown_flight_dest" style="display:none;"></div>
                </div>
            </div>

            <div class="fe-ota-field fe-ota-date-field">
                <div class="fe-ota-field-icon"><i class="far fa-calendar-alt"></i></div>
                <div class="fe-ota-field-body">
                    <label class="fe-form-label" for="sb_flight_date">{{ __('Departure Date') }}</label>
                    <div class="fe-ota-input-wrap">
                        <input type="text" name="departure_date" id="sb_flight_date" class="fe-ota-input fe-ota-datepicker" placeholder="{{ __('Select Date') }}" autocomplete="off" readonly>
                        <i class="far fa-calendar fe-ota-caret"></i>
                    </div>
                </div>
            </div>

            <div class="fe-ota-field fe-ota-date-field" id="sb_flight_return_wrap" style="display:none;">
                <div class="fe-ota-field-icon"><i class="far fa-calendar-check"></i></div>
                <div class="fe-ota-field-body">
                    <label class="fe-form-label" for="sb_flight_return_date">{{ __('Return') }}</label>
                    <div class="fe-ota-input-wrap">
                        <input type="text" name="return_date" id="sb_flight_return_date" class="fe-ota-input fe-ota-datepicker" placeholder="{{ __('Add Return') }}" autocomplete="off" readonly>
                        <i class="far fa-calendar fe-ota-caret"></i>
                    </div>
                </div>
            </div>

            <div class="fe-ota-field fe-ota-has-dropdown fe-ota-pax-trigger" id="sbFlightPaxTrigger">
                <div class="fe-ota-field-icon"><i class="fas fa-users"></i></div>
                <div class="fe-ota-field-body">
                    <label class="fe-form-label">{{ __('Travelers') }}</label>
                    <div class="fe-ota-input-wrap">
                        <span class="fe-ota-input fe-ota-readonly" id="sbFlightPaxSummary">1 {{ __('Adult') }}</span>
                        <i class="fas fa-chevron-down fe-ota-caret"></i>
                    </div>
                    <input type="hidden" name="adults" id="sb_flight_adults" value="1">
                    <input type="hidden" name="childs" id="sb_flight_childs" value="0">
                    <input type="hidden" name="infants" id="sb_flight_infants" value="0">
                </div>

                <div class="fe-ota-pax-popover" id="sbFlightPaxPopover">
                    <div class="fe-ota-pax-row">
                        <div class="fe-ota-pax-info">
                            <strong>{{ __('Adults') }}</strong>
                            <small>12+ {{ __('yrs') }}</small>
                        </div>
                        <div class="fe-ota-pax-ctrl">
                            <button type="button" class="sb-flight-pax-btn minus" data-type="adult">-</button>
                            <span id="sbFlightAdultVal">1</span>
                            <button type="button" class="sb-flight-pax-btn plus" data-type="adult">+</button>
                        </div>
                    </div>
                    <div class="fe-ota-pax-row">
                        <div class="fe-ota-pax-info">
                            <strong>{{ __('Children') }}</strong>
                            <small>2-11 {{ __('yrs') }}</small>
                        </div>
                        <div class="fe-ota-pax-ctrl">
                            <button type="button" class="sb-flight-pax-btn minus" data-type="child">-</button>
                            <span id="sbFlightChildVal">0</span>
                            <button type="button" class="sb-flight-pax-btn plus" data-type="child">+</button>
                        </div>
                    </div>
                    <div class="fe-ota-pax-row">
                        <div class="fe-ota-pax-info">
                            <strong>{{ __('Infants') }}</strong>
                            <small>&lt; 2 {{ __('yrs') }}</small>
                        </div>
                        <div class="fe-ota-pax-ctrl">
                            <button type="button" class="sb-flight-pax-btn minus" data-type="infant">-</button>
                            <span id="sbFlightInfantVal">0</span>
                            <button type="button" class="sb-flight-pax-btn plus" data-type="infant">+</button>
                        </div>
                    </div>
                    <button type="button" class="fe-btn fe-btn-primary fe-btn-sm fe-ota-pax-done" id="sbFlightPaxDone">{{ __('Done') }}</button>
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
        <div class="fe-ota-field fe-ota-has-dropdown" data-dropdown="sb_dropdown_hotel_city">
            <div class="fe-ota-field-icon"><i class="fas fa-map-marker-alt"></i></div>
            <div class="fe-ota-field-body">
                <label class="fe-form-label" for="sb_hotel_city_text">{{ __('Destination') }}</label>
                <input type="text" id="sb_hotel_city_text" class="fe-ota-input" placeholder="{{ __('Enter city or destination') }}" autocomplete="off">
                <input type="hidden" name="cityName" id="sb_hotel_city" value="">
                <input type="hidden" name="countryName" id="sb_hotel_country" value="">
                <input type="hidden" name="city_label" id="sb_hotel_city_label" value="">
            </div>
            <div class="custom-autocomplete-dropdown" id="sb_dropdown_hotel_city" style="display:none;"></div>
        </div>

        <div class="fe-ota-field fe-ota-date-field">
            <div class="fe-ota-field-icon"><i class="far fa-calendar-check"></i></div>
            <div class="fe-ota-field-body">
                <label class="fe-form-label" for="sb_hotel_checkin">{{ __('Check-in') }}</label>
                <div class="fe-ota-input-wrap">
                    <input type="text" name="check_in" id="sb_hotel_checkin" class="fe-ota-input fe-ota-datepicker" placeholder="{{ __('Select Date') }}" autocomplete="off" readonly>
                    <i class="far fa-calendar fe-ota-caret"></i>
                </div>
            </div>
        </div>

        <div class="fe-ota-field fe-ota-date-field">
            <div class="fe-ota-field-icon"><i class="far fa-calendar-times"></i></div>
            <div class="fe-ota-field-body">
                <label class="fe-form-label" for="sb_hotel_checkout">{{ __('Check-out') }}</label>
                <div class="fe-ota-input-wrap">
                    <input type="text" name="check_out" id="sb_hotel_checkout" class="fe-ota-input fe-ota-datepicker" placeholder="{{ __('Select Date') }}" autocomplete="off" readonly>
                    <i class="far fa-calendar fe-ota-caret"></i>
                </div>
            </div>
        </div>

        <div class="fe-ota-field fe-ota-has-dropdown fe-ota-pax-trigger" id="sbHotelPaxTrigger">
            <div class="fe-ota-field-icon"><i class="fas fa-user-friends"></i></div>
            <div class="fe-ota-field-body">
                <label class="fe-form-label">{{ __('Rooms & Guests') }}</label>
                <div class="fe-ota-input-wrap">
                    <span class="fe-ota-input fe-ota-readonly" id="sbHotelPaxSummary">1 {{ __('Room') }}, 2 {{ __('Adults') }}</span>
                    <i class="fas fa-chevron-down fe-ota-caret"></i>
                </div>
                <input type="hidden" name="rooms" id="sb_hotel_rooms" value="1">
                <input type="hidden" name="adults" id="sb_hotel_adults" value="2">
                <input type="hidden" name="childs" id="sb_hotel_childs" value="0">
            </div>

            <div class="fe-ota-pax-popover" id="sbHotelPaxPopover">
                <div class="fe-ota-pax-row">
                    <div class="fe-ota-pax-info">
                        <strong>{{ __('Rooms') }}</strong>
                    </div>
                    <div class="fe-ota-pax-ctrl">
                        <button type="button" class="sb-hotel-pax-btn minus" data-type="rooms">-</button>
                        <span id="sbHotelRoomsVal">1</span>
                        <button type="button" class="sb-hotel-pax-btn plus" data-type="rooms">+</button>
                    </div>
                </div>
                <div class="fe-ota-pax-row">
                    <div class="fe-ota-pax-info">
                        <strong>{{ __('Adults') }}</strong>
                        <small>{{ __('12+ years') }}</small>
                    </div>
                    <div class="fe-ota-pax-ctrl">
                        <button type="button" class="sb-hotel-pax-btn minus" data-type="adults">-</button>
                        <span id="sbHotelAdultsVal">2</span>
                        <button type="button" class="sb-hotel-pax-btn plus" data-type="adults">+</button>
                    </div>
                </div>
                <div class="fe-ota-pax-row">
                    <div class="fe-ota-pax-info">
                        <strong>{{ __('Children') }}</strong>
                        <small>{{ __('0-12 years') }}</small>
                    </div>
                    <div class="fe-ota-pax-ctrl">
                        <button type="button" class="sb-hotel-pax-btn minus" data-type="childs">-</button>
                        <span id="sbHotelChildsVal">0</span>
                        <button type="button" class="sb-hotel-pax-btn plus" data-type="childs">+</button>
                    </div>
                </div>
                <button type="button" class="fe-btn fe-btn-primary fe-btn-sm fe-ota-pax-done" id="sbHotelPaxDone">{{ __('Apply') }}</button>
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

@push('styles')
<style>
    .fe-search-box-pro {
        overflow: visible !important;
        position: relative;
        z-index: 40;
    }
    .fe-ota-field.fe-ota-has-dropdown,
    .fe-ota-field.fe-ota-date-field {
        position: relative;
        cursor: pointer;
    }
    .fe-ota-datepicker {
        cursor: pointer;
    }
    .fe-ota-flight-grid.has-return {
        grid-template-columns: 2.1fr 1fr 1fr 1fr auto;
    }
    @media (max-width: 1024px) {
        .fe-ota-flight-grid.has-return {
            grid-template-columns: 1fr 1fr;
        }
    }
    @media (max-width: 768px) {
        .fe-ota-flight-grid.has-return {
            grid-template-columns: 1fr;
        }
    }
    /* Flatpickr Dark Mode Polish */
    html[data-theme="dark"] .flatpickr-calendar {
        background: #1e293b;
        border-color: #334155;
        box-shadow: 0 18px 40px rgba(0, 0, 0, 0.45);
    }
    html[data-theme="dark"] .flatpickr-months .flatpickr-month,
    html[data-theme="dark"] .flatpickr-current-month .flatpickr-monthDropdown-months,
    html[data-theme="dark"] .flatpickr-weekdays,
    html[data-theme="dark"] span.flatpickr-weekday {
        background: #1e293b;
        color: #f8fafc;
    }
    html[data-theme="dark"] .flatpickr-months .flatpickr-prev-month,
    html[data-theme="dark"] .flatpickr-months .flatpickr-next-month {
        fill: #e2e8f0;
        color: #e2e8f0;
    }
    html[data-theme="dark"] .flatpickr-day {
        color: #e2e8f0;
    }
    html[data-theme="dark"] .flatpickr-day:hover,
    html[data-theme="dark"] .flatpickr-day:focus {
        background: #334155;
        border-color: #334155;
    }
    html[data-theme="dark"] .flatpickr-day.flatpickr-disabled,
    html[data-theme="dark"] .flatpickr-day.prevMonthDay,
    html[data-theme="dark"] .flatpickr-day.nextMonthDay {
        color: #475569;
    }
    html[data-theme="dark"] .flatpickr-day.selected,
    html[data-theme="dark"] .flatpickr-day.startRange,
    html[data-theme="dark"] .flatpickr-day.endRange {
        background: var(--primary);
        border-color: var(--primary);
        color: #ffffff;
    }
    .fe-ota-input-wrap {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        width: 100%;
    }
    .fe-ota-readonly {
        cursor: pointer;
        user-select: none;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .fe-ota-caret {
        font-size: 0.72rem;
        color: var(--gray-400);
        flex-shrink: 0;
        transition: transform 0.2s ease, color 0.2s ease;
    }
    .fe-ota-field.is-open .fe-ota-caret {
        transform: rotate(180deg);
        color: var(--primary);
    }

    /* Unified Custom Autocomplete Dropdown (identical to Flights & Hotels pages) */
    .fe-search-ota .custom-autocomplete-dropdown {
        position: absolute;
        top: calc(100% + 8px);
        left: 0;
        right: 0;
        min-width: 260px;
        background: #ffffff;
        border: 1px solid var(--gray-200);
        border-radius: var(--radius-xl);
        box-shadow: 0 18px 40px rgba(15, 23, 42, 0.14);
        z-index: 1200;
        max-height: 320px;
        overflow-y: auto;
        padding: 8px 0;
    }
    .fe-search-ota .custom-autocomplete-dropdown::-webkit-scrollbar { width: 6px; }
    .fe-search-ota .custom-autocomplete-dropdown::-webkit-scrollbar-track { background: transparent; }
    .fe-search-ota .custom-autocomplete-dropdown::-webkit-scrollbar-thumb { background: var(--gray-300); border-radius: 3px; }

    .fe-search-ota .c-auto-header {
        padding: 6px 16px 8px;
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: var(--gray-400);
        border-bottom: 1px solid var(--gray-100);
    }
    .fe-search-ota .custom-autocomplete-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 15px;
        cursor: pointer;
        transition: background 0.18s ease;
        border-bottom: 1px solid var(--gray-50);
    }
    .fe-search-ota .custom-autocomplete-item:last-child {
        border-bottom: none;
    }
    .fe-search-ota .custom-autocomplete-item:hover,
    .fe-search-ota .custom-autocomplete-item.is-selected {
        background: var(--primary-50);
    }
    .fe-search-ota .c-auto-icon {
        width: 36px;
        height: 36px;
        background: #ffffff;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
        border: 1px solid var(--gray-100);
        flex-shrink: 0;
        font-size: 0.85rem;
    }
    .fe-search-ota .c-auto-body {
        flex: 1;
        min-width: 0;
    }
    .fe-search-ota .c-auto-city {
        font-size: 0.94rem;
        font-weight: 800;
        color: var(--dark);
        line-height: 1.25;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .fe-search-ota .c-auto-airport {
        font-size: 0.76rem;
        color: var(--gray-500);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        font-weight: 600;
        margin-top: 2px;
    }
    .fe-search-ota .c-auto-code {
        font-size: 0.78rem;
        font-weight: 800;
        color: var(--primary);
        background: var(--primary-50);
        padding: 4px 9px;
        border-radius: 8px;
        letter-spacing: 0.5px;
        flex-shrink: 0;
    }
    .fe-search-ota .c-auto-check {
        color: var(--primary);
        font-size: 0.85rem;
        flex-shrink: 0;
    }

    /* Unified Travelers / Guests Popover (matching Flights & Hotels pages) */
    .fe-ota-pax-popover {
        position: absolute;
        top: calc(100% + 10px);
        inset-inline-end: 0;
        width: 300px;
        max-width: 90vw;
        background: #ffffff;
        border: 1px solid var(--gray-200);
        border-radius: var(--radius-xl);
        box-shadow: 0 18px 42px rgba(15, 23, 42, 0.16);
        padding: 18px;
        display: none;
        z-index: 1250;
        cursor: default;
    }
    .fe-ota-pax-popover.active {
        display: block;
        animation: feOtaPopIn 0.18s ease;
    }
    @keyframes feOtaPopIn {
        from { opacity: 0; transform: translateY(-6px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .fe-ota-pax-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 10px 0;
        border-bottom: 1px solid var(--gray-100);
    }
    .fe-ota-pax-row:last-of-type {
        border-bottom: none;
        margin-bottom: 12px;
    }
    .fe-ota-pax-info strong {
        display: block;
        font-size: 0.9rem;
        font-weight: 800;
        color: var(--dark);
    }
    .fe-ota-pax-info small {
        font-size: 0.74rem;
        color: var(--gray-500);
        font-weight: 600;
    }
    .fe-ota-pax-ctrl {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .fe-ota-pax-ctrl button {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        border: 1.5px solid var(--gray-200);
        background: #ffffff;
        color: var(--primary);
        font-weight: 800;
        font-size: 1rem;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .fe-ota-pax-ctrl button:hover {
        background: var(--primary);
        border-color: var(--primary);
        color: #ffffff;
    }
    .fe-ota-pax-ctrl span {
        min-width: 20px;
        text-align: center;
        font-weight: 800;
        font-size: 0.95rem;
        color: var(--dark);
    }
    .fe-ota-pax-done {
        width: 100%;
        justify-content: center;
    }

    /* Dark Mode Support */
    html[data-theme="dark"] .fe-search-ota .custom-autocomplete-dropdown,
    html[data-theme="dark"] .fe-ota-pax-popover {
        background: #1e293b;
        border-color: #334155;
        box-shadow: 0 20px 45px rgba(0, 0, 0, 0.45);
    }
    html[data-theme="dark"] .fe-search-ota .c-auto-header {
        color: #94a3b8;
        border-bottom-color: #334155;
    }
    html[data-theme="dark"] .fe-search-ota .custom-autocomplete-item {
        border-bottom-color: rgba(255, 255, 255, 0.06);
    }
    html[data-theme="dark"] .fe-search-ota .custom-autocomplete-item:hover,
    html[data-theme="dark"] .fe-search-ota .custom-autocomplete-item.is-selected {
        background: rgba(59, 130, 246, 0.16);
    }
    html[data-theme="dark"] .fe-search-ota .c-auto-icon {
        background: #0f172a;
        border-color: #334155;
        color: #60a5fa;
    }
    html[data-theme="dark"] .fe-search-ota .c-auto-city,
    html[data-theme="dark"] .fe-ota-pax-info strong,
    html[data-theme="dark"] .fe-ota-pax-ctrl span {
        color: #f8fafc;
    }
    html[data-theme="dark"] .fe-search-ota .c-auto-airport,
    html[data-theme="dark"] .fe-ota-pax-info small {
        color: #94a3b8;
    }
    html[data-theme="dark"] .fe-search-ota .c-auto-code {
        background: rgba(59, 130, 246, 0.2);
        color: #93c5fd;
    }
    html[data-theme="dark"] .fe-ota-pax-row {
        border-bottom-color: #334155;
    }
    html[data-theme="dark"] .fe-ota-pax-ctrl button {
        background: #0f172a;
        border-color: #334155;
        color: #93c5fd;
    }

    @media (max-width: 768px) {
        .fe-search-ota-head {
            gap: 10px;
            margin-bottom: 16px;
            padding-bottom: 12px;
        }
        .fe-search-ota-head .fe-search-tabs {
            display: flex;
            flex-wrap: nowrap;
            width: 100%;
            gap: 8px;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
            padding: 2px 0;
        }
        .fe-search-ota-head .fe-search-tabs::-webkit-scrollbar {
            display: none;
        }
        .fe-search-box-pro .fe-search-tab {
            border-radius: 12px !important;
            padding: 9px 14px;
            font-size: 0.84rem;
            line-height: 1.25;
            white-space: nowrap;
            flex-shrink: 0;
            gap: 6px;
        }
        .fe-search-box-pro .fe-tab-badge {
            border-radius: 6px;
            padding: 2px 6px;
            font-size: 0.64rem;
        }
        .fe-search-ota-guarantee {
            border-radius: 10px;
            font-size: 0.76rem;
            padding: 5px 12px;
        }
        .fe-flight-pills {
            border-radius: 12px;
        }
        .fe-flight-pill {
            border-radius: 9px;
            white-space: nowrap;
        }
        .fe-search-ota .custom-autocomplete-dropdown {
            min-width: 100%;
        }
        .fe-ota-pax-popover {
            inset-inline-start: 0;
            inset-inline-end: 0;
            width: 100%;
        }
    }
</style>
@endpush

@push('scripts')
<script>
    (function() {
        const currentLocale = @json(app()->getLocale());
        const isAr = currentLocale === 'ar';

        const tripCountries = @json($tripCountriesList);
        const tripCategories = @json($tripCategoriesList);
        const tripDurations = @json($tripDurationsList);
        const popularAirports = @json($popularAirportsList);
        const popularHotelCities = @json($popularHotelCitiesList);

        const airportsSearchUrl = @json(route('airports.search'));
        const hotelCitiesSearchUrl = @json(route('hotels.cities.search'));

        function closeAllHomeDropdowns(exceptEl) {
            document.querySelectorAll('.fe-search-ota .custom-autocomplete-dropdown').forEach(dd => {
                if (dd !== exceptEl) {
                    dd.style.display = 'none';
                    dd.closest('.fe-ota-field')?.classList.remove('is-open');
                }
            });
            document.querySelectorAll('.fe-search-ota .fe-ota-pax-popover').forEach(pop => {
                if (pop !== exceptEl) {
                    pop.classList.remove('active');
                    pop.closest('.fe-ota-field')?.classList.remove('is-open');
                }
            });
        }

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        // 1. Tabs Switching
        const tabs = document.querySelectorAll('.fe-search-box-pro .fe-search-tab');
        const forms = document.querySelectorAll('.fe-search-box-pro .fe-search-form');
        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                closeAllHomeDropdowns(null);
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

        // 2. Flight Sub-pills (Journey type & Cabin class)
        const sbFlightGrid = document.getElementById('sbFlightGrid');
        const sbReturnWrap = document.getElementById('sb_flight_return_wrap');
        const sbReturnInput = document.getElementById('sb_flight_return_date');
        let flightReturnPicker = null;

        document.querySelectorAll('.fe-flight-pills').forEach(group => {
            const targetInput = document.getElementById(group.dataset.target);
            const pills = group.querySelectorAll('.fe-flight-pill');
            pills.forEach(pill => {
                pill.addEventListener('click', () => {
                    pills.forEach(p => p.classList.remove('active'));
                    pill.classList.add('active');
                    if (targetInput) targetInput.value = pill.dataset.val;

                    if (group.dataset.target === 'sb_flight_journey' && sbReturnWrap && sbFlightGrid) {
                        const isReturn = pill.dataset.val === 'Return';
                        sbReturnWrap.style.display = isReturn ? 'flex' : 'none';
                        sbFlightGrid.classList.toggle('has-return', isReturn);
                        if (!isReturn) {
                            if (flightReturnPicker) flightReturnPicker.clear();
                            else if (sbReturnInput) sbReturnInput.value = '';
                        }
                    }
                });
            });
        });

        // 3. Static / Searchable Local Custom Dropdown Helper (for Tour Packages)
        function setupLocalDropdown({ inputId, hiddenId, dropdownId, items, iconClass, allLabel, searchable }) {
            const input = document.getElementById(inputId);
            const hidden = document.getElementById(hiddenId);
            const dropdown = document.getElementById(dropdownId);
            if (!input || !hidden || !dropdown) return;
            const fieldWrap = input.closest('.fe-ota-field');

            function renderList(filterText) {
                const q = (filterText || '').trim().toLowerCase();
                const fullList = [];
                if (allLabel) {
                    fullList.push({ id: '', name: allLabel, sub: '' });
                }
                items.forEach(it => fullList.push(it));

                const filtered = searchable && q
                    ? fullList.filter(it => it.name.toLowerCase().includes(q))
                    : fullList;

                dropdown.innerHTML = '';
                if (!filtered.length) {
                    dropdown.innerHTML = `<div style="padding:14px;text-align:center;color:var(--gray-500);font-size:0.86rem;">${isAr ? 'لا توجد نتائج مطابقة' : 'No results found'}</div>`;
                    return;
                }

                filtered.forEach(item => {
                    const isSelected = String(hidden.value) === String(item.id);
                    const div = document.createElement('div');
                    div.className = 'custom-autocomplete-item' + (isSelected ? ' is-selected' : '');
                    div.innerHTML = `
                        <div class="c-auto-icon"><i class="${iconClass}"></i></div>
                        <div class="c-auto-body">
                            <div class="c-auto-city">${escapeHtml(item.name)}</div>
                            ${item.sub ? `<div class="c-auto-airport">${escapeHtml(item.sub)}</div>` : ''}
                        </div>
                        ${isSelected ? '<i class="fas fa-check c-auto-check"></i>' : ''}
                    `;
                    div.addEventListener('click', (e) => {
                        e.stopPropagation();
                        hidden.value = item.id;
                        input.value = item.id === '' ? (searchable ? '' : item.name) : item.name;
                        dropdown.style.display = 'none';
                        fieldWrap?.classList.remove('is-open');
                    });
                    dropdown.appendChild(div);
                });
            }

            function openDropdown() {
                closeAllHomeDropdowns(dropdown);
                renderList(searchable ? input.value : '');
                dropdown.style.display = 'block';
                fieldWrap?.classList.add('is-open');
            }

            if (searchable) {
                input.addEventListener('focus', () => openDropdown());
                input.addEventListener('input', () => {
                    if (!input.value.trim()) hidden.value = '';
                    openDropdown();
                });
            }

            fieldWrap?.addEventListener('click', (e) => {
                if (e.target.closest('.custom-autocomplete-dropdown')) return;
                e.stopPropagation();
                if (!searchable && dropdown.style.display === 'block') {
                    dropdown.style.display = 'none';
                    fieldWrap.classList.remove('is-open');
                } else {
                    if (searchable) input.focus();
                    openDropdown();
                }
            });
        }

        setupLocalDropdown({
            inputId: 'sb_trip_dest_text',
            hiddenId: 'sb_trip_dest',
            dropdownId: 'sb_dropdown_trip_dest',
            items: tripCountries,
            iconClass: 'fas fa-map-marker-alt',
            allLabel: @json(__('All Destinations')),
            searchable: true
        });

        setupLocalDropdown({
            inputId: 'sb_trip_cat_text',
            hiddenId: 'sb_trip_cat',
            dropdownId: 'sb_dropdown_trip_cat',
            items: tripCategories,
            iconClass: 'fas fa-th-large',
            allLabel: @json(__('All Categories')),
            searchable: true
        });

        setupLocalDropdown({
            inputId: 'sb_trip_dur_text',
            hiddenId: 'sb_trip_dur',
            dropdownId: 'sb_dropdown_trip_dur',
            items: tripDurations,
            iconClass: 'far fa-clock',
            allLabel: null,
            searchable: false
        });

        // 4. Flights Live AJAX Airport Autocomplete (Identical UX to Flights Page)
        function setupHomeAirportAutocomplete(inputId, hiddenId, codeId, dropdownId, otherCodeId) {
            const input = document.getElementById(inputId);
            const hidden = document.getElementById(hiddenId);
            const codeHidden = document.getElementById(codeId);
            const dropdown = document.getElementById(dropdownId);
            if (!input || !hidden || !dropdown) return;
            const fieldWrap = input.closest('.fe-ota-field');
            let timeout = null;

            function renderAirports(list, headerTitle) {
                dropdown.innerHTML = '';
                if (headerTitle) {
                    const hdr = document.createElement('div');
                    hdr.className = 'c-auto-header';
                    hdr.textContent = headerTitle;
                    dropdown.appendChild(hdr);
                }
                if (!list || !list.length) {
                    dropdown.innerHTML = `<div style="padding:15px;text-align:center;color:var(--gray-500);font-size:0.88rem;">${isAr ? 'لا توجد نتائج مطابقة' : 'No results found'}</div>`;
                    return;
                }
                list.forEach(item => {
                    const city = (isAr && item.city_name_ar) ? item.city_name_ar : (item.city_name || '');
                    const airport = (isAr && item.airport_name_ar) ? item.airport_name_ar : (item.airport_name || '');
                    const code = (item.airport_code || '').toUpperCase();

                    const div = document.createElement('div');
                    div.className = 'custom-autocomplete-item';
                    div.innerHTML = `
                        <div class="c-auto-icon"><i class="fas fa-plane-departure"></i></div>
                        <div class="c-auto-body">
                            <div class="c-auto-city">${escapeHtml(city)}</div>
                            <div class="c-auto-airport">${escapeHtml(airport)}</div>
                        </div>
                        <div class="c-auto-code">${escapeHtml(code)}</div>
                    `;
                    div.addEventListener('click', (e) => {
                        e.stopPropagation();
                        const otherCode = document.getElementById(otherCodeId)?.value?.toUpperCase() || '';
                        if (otherCode && otherCode === code) {
                            const errorMsg = isAr
                                ? 'لا يمكن اختيار نفس المطار للمغادرة والوصول. يرجى اختيار مطار آخر.'
                                : 'Departure and arrival airports cannot be the same. Please select a different airport.';
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'warning',
                                    title: isAr ? 'تنبيه' : 'Notice',
                                    text: errorMsg,
                                    confirmButtonText: isAr ? 'حسناً' : 'OK',
                                    confirmButtonColor: '#2563eb'
                                });
                            } else {
                                alert(errorMsg);
                            }
                            dropdown.style.display = 'none';
                            fieldWrap?.classList.remove('is-open');
                            return;
                        }
                        const label = `${city} (${code})`;
                        input.value = label;
                        hidden.value = label;
                        if (codeHidden) codeHidden.value = code;
                        dropdown.style.display = 'none';
                        fieldWrap?.classList.remove('is-open');
                    });
                    dropdown.appendChild(div);
                });
            }

            input.addEventListener('focus', () => {
                closeAllHomeDropdowns(dropdown);
                if (input.value.trim().length < 2) {
                    renderAirports(popularAirports, isAr ? 'المطارات الأكثر طلباً' : 'Popular Airports');
                    dropdown.style.display = 'block';
                    fieldWrap?.classList.add('is-open');
                }
            });

            input.addEventListener('input', function() {
                clearTimeout(timeout);
                const query = this.value.trim();
                hidden.value = query;
                if (codeHidden) codeHidden.value = '';

                if (query.length < 2) {
                    renderAirports(popularAirports, isAr ? 'المطارات الأكثر طلباً' : 'Popular Airports');
                    dropdown.style.display = 'block';
                    return;
                }

                closeAllHomeDropdowns(dropdown);
                dropdown.innerHTML = `<div style="padding:15px;text-align:center;"><i class="fas fa-spinner fa-spin" style="color:var(--primary);"></i></div>`;
                dropdown.style.display = 'block';
                fieldWrap?.classList.add('is-open');

                timeout = setTimeout(() => {
                    fetch(`${airportsSearchUrl}?q=${encodeURIComponent(query)}`)
                        .then(res => res.json())
                        .then(data => renderAirports(data.results || [], null))
                        .catch(() => renderAirports([], null));
                }, 280);
            });

            fieldWrap?.addEventListener('click', (e) => {
                if (e.target.closest('.custom-autocomplete-dropdown')) return;
                e.stopPropagation();
                input.focus();
            });
        }

        setupHomeAirportAutocomplete('sb_flight_origin_text', 'sb_flight_origin', 'sb_flight_origin_code', 'sb_dropdown_flight_origin', 'sb_flight_dest_code');
        setupHomeAirportAutocomplete('sb_flight_dest_text', 'sb_flight_dest', 'sb_flight_dest_code', 'sb_dropdown_flight_dest', 'sb_flight_origin_code');

        // Swap Flight Origin & Destination
        const swapBtn = document.getElementById('feHomeSwapFlight');
        if (swapBtn) {
            swapBtn.addEventListener('click', () => {
                const origTxt = document.getElementById('sb_flight_origin_text');
                const origVal = document.getElementById('sb_flight_origin');
                const origCode = document.getElementById('sb_flight_origin_code');
                const destTxt = document.getElementById('sb_flight_dest_text');
                const destVal = document.getElementById('sb_flight_dest');
                const destCode = document.getElementById('sb_flight_dest_code');

                [origTxt.value, destTxt.value] = [destTxt.value, origTxt.value];
                [origVal.value, destVal.value] = [destVal.value, origVal.value];
                [origCode.value, destCode.value] = [destCode.value, origCode.value];
                swapBtn.classList.toggle('swapped');
            });
        }

        // 5. Flights Travelers Popover
        const flPaxTrigger = document.getElementById('sbFlightPaxTrigger');
        const flPaxPopover = document.getElementById('sbFlightPaxPopover');
        const flPaxCounts = { adult: 1, child: 0, infant: 0 };

        function updateHomeFlightPax() {
            document.getElementById('sbFlightAdultVal').textContent = flPaxCounts.adult;
            document.getElementById('sbFlightChildVal').textContent = flPaxCounts.child;
            document.getElementById('sbFlightInfantVal').textContent = flPaxCounts.infant;
            document.getElementById('sb_flight_adults').value = flPaxCounts.adult;
            document.getElementById('sb_flight_childs').value = flPaxCounts.child;
            document.getElementById('sb_flight_infants').value = flPaxCounts.infant;

            const total = flPaxCounts.adult + flPaxCounts.child + flPaxCounts.infant;
            const summary = document.getElementById('sbFlightPaxSummary');
            if (summary) {
                summary.textContent = `${total} ${total > 1 ? @json(__('Travelers')) : @json(__('Adult'))}`;
            }
        }

        if (flPaxTrigger && flPaxPopover) {
            flPaxTrigger.addEventListener('click', (e) => {
                if (flPaxPopover.contains(e.target)) return;
                e.stopPropagation();
                const willOpen = !flPaxPopover.classList.contains('active');
                closeAllHomeDropdowns(flPaxPopover);
                flPaxPopover.classList.toggle('active', willOpen);
                flPaxTrigger.classList.toggle('is-open', willOpen);
            });

            document.querySelectorAll('.sb-flight-pax-btn').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    const type = btn.dataset.type;
                    const isPlus = btn.classList.contains('plus');
                    const total = flPaxCounts.adult + flPaxCounts.child + flPaxCounts.infant;

                    if (isPlus) {
                        if (total >= 9) return;
                        if (type === 'infant' && flPaxCounts.infant >= flPaxCounts.adult) return;
                        flPaxCounts[type]++;
                    } else {
                        if (type === 'adult' && flPaxCounts.adult > 1) {
                            flPaxCounts.adult--;
                            if (flPaxCounts.infant > flPaxCounts.adult) flPaxCounts.infant = flPaxCounts.adult;
                        } else if (type !== 'adult' && flPaxCounts[type] > 0) {
                            flPaxCounts[type]--;
                        }
                    }
                    updateHomeFlightPax();
                });
            });

            document.getElementById('sbFlightPaxDone')?.addEventListener('click', (e) => {
                e.stopPropagation();
                flPaxPopover.classList.remove('active');
                flPaxTrigger.classList.remove('is-open');
            });
        }

        // 6. Hotels Live AJAX City Autocomplete (Identical UX to Hotels Page)
        (function setupHomeHotelCityAutocomplete() {
            const input = document.getElementById('sb_hotel_city_text');
            const hiddenCity = document.getElementById('sb_hotel_city');
            const hiddenCountry = document.getElementById('sb_hotel_country');
            const hiddenLabel = document.getElementById('sb_hotel_city_label');
            const dropdown = document.getElementById('sb_dropdown_hotel_city');
            if (!input || !hiddenCity || !dropdown) return;
            const fieldWrap = input.closest('.fe-ota-field');
            let timeout = null;

            function renderCities(list, headerTitle) {
                dropdown.innerHTML = '';
                if (headerTitle) {
                    const hdr = document.createElement('div');
                    hdr.className = 'c-auto-header';
                    hdr.textContent = headerTitle;
                    dropdown.appendChild(hdr);
                }
                if (!list || !list.length) {
                    dropdown.innerHTML = `<div style="padding:15px;text-align:center;color:var(--gray-500);font-size:0.88rem;">${isAr ? 'لا توجد نتائج مطابقة' : 'No results found'}</div>`;
                    return;
                }
                list.forEach(item => {
                    const cityName = (isAr && item.city_name_ar) ? item.city_name_ar : (item.city_name || '');
                    const countryName = (isAr && item.country_name_ar) ? item.country_name_ar : (item.country_name || '');

                    const div = document.createElement('div');
                    div.className = 'custom-autocomplete-item';
                    div.innerHTML = `
                        <div class="c-auto-icon"><i class="fas fa-map-marker-alt"></i></div>
                        <div class="c-auto-body">
                            <div class="c-auto-city">${escapeHtml(cityName)}</div>
                            <div class="c-auto-airport">${escapeHtml(countryName)}</div>
                        </div>
                    `;
                    div.addEventListener('click', (e) => {
                        e.stopPropagation();
                        const display = countryName ? `${cityName}, ${countryName}` : cityName;
                        input.value = display;
                        hiddenCity.value = item.id || item.city_name || cityName;
                        if (hiddenCountry) hiddenCountry.value = item.country_name || '';
                        if (hiddenLabel) hiddenLabel.value = display;
                        dropdown.style.display = 'none';
                        fieldWrap?.classList.remove('is-open');
                    });
                    dropdown.appendChild(div);
                });
            }

            input.addEventListener('focus', () => {
                closeAllHomeDropdowns(dropdown);
                if (input.value.trim().length < 2) {
                    renderCities(popularHotelCities, isAr ? 'الوجهات الفندقية الأكثر طلباً' : 'Popular Hotel Destinations');
                    dropdown.style.display = 'block';
                    fieldWrap?.classList.add('is-open');
                }
            });

            input.addEventListener('input', function() {
                clearTimeout(timeout);
                const query = this.value.trim();
                hiddenCity.value = query;
                if (hiddenLabel) hiddenLabel.value = query;
                if (hiddenCountry) hiddenCountry.value = '';

                if (query.length < 2) {
                    renderCities(popularHotelCities, isAr ? 'الوجهات الفندقية الأكثر طلباً' : 'Popular Hotel Destinations');
                    dropdown.style.display = 'block';
                    return;
                }

                closeAllHomeDropdowns(dropdown);
                dropdown.innerHTML = `<div style="padding:15px;text-align:center;"><i class="fas fa-spinner fa-spin" style="color:var(--primary);"></i></div>`;
                dropdown.style.display = 'block';
                fieldWrap?.classList.add('is-open');

                timeout = setTimeout(() => {
                    fetch(`${hotelCitiesSearchUrl}?q=${encodeURIComponent(query)}`)
                        .then(res => res.json())
                        .then(data => renderCities(data.results || [], null))
                        .catch(() => renderCities([], null));
                }, 280);
            });

            fieldWrap?.addEventListener('click', (e) => {
                if (e.target.closest('.custom-autocomplete-dropdown')) return;
                e.stopPropagation();
                input.focus();
            });
        })();

        // 7. Hotels Rooms & Guests Popover
        const htPaxTrigger = document.getElementById('sbHotelPaxTrigger');
        const htPaxPopover = document.getElementById('sbHotelPaxPopover');
        const htPax = { rooms: 1, adults: 2, childs: 0 };

        function updateHomeHotelPax() {
            document.getElementById('sbHotelRoomsVal').textContent = htPax.rooms;
            document.getElementById('sbHotelAdultsVal').textContent = htPax.adults;
            document.getElementById('sbHotelChildsVal').textContent = htPax.childs;
            document.getElementById('sb_hotel_rooms').value = htPax.rooms;
            document.getElementById('sb_hotel_adults').value = htPax.adults;
            document.getElementById('sb_hotel_childs').value = htPax.childs;

            const roomLbl = htPax.rooms > 1 ? @json(__('Rooms')) : @json(__('Room'));
            const adultLbl = htPax.adults > 1 ? @json(__('Adults')) : @json(__('Adult'));
            let txt = `${htPax.rooms} ${roomLbl}, ${htPax.adults} ${adultLbl}`;
            if (htPax.childs > 0) {
                const childLbl = htPax.childs > 1 ? @json(__('Children')) : @json(__('Child'));
                txt += `, ${htPax.childs} ${childLbl}`;
            }
            const summary = document.getElementById('sbHotelPaxSummary');
            if (summary) summary.textContent = txt;
        }

        if (htPaxTrigger && htPaxPopover) {
            htPaxTrigger.addEventListener('click', (e) => {
                if (htPaxPopover.contains(e.target)) return;
                e.stopPropagation();
                const willOpen = !htPaxPopover.classList.contains('active');
                closeAllHomeDropdowns(htPaxPopover);
                htPaxPopover.classList.toggle('active', willOpen);
                htPaxTrigger.classList.toggle('is-open', willOpen);
            });

            document.querySelectorAll('.sb-hotel-pax-btn').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    const type = btn.dataset.type;
                    const isPlus = btn.classList.contains('plus');
                    const maxCap = htPax.rooms * 4;

                    if (isPlus) {
                        if (type === 'rooms' && htPax.rooms < 5) htPax.rooms++;
                        else if (type === 'adults' && (htPax.adults + htPax.childs) < maxCap) htPax.adults++;
                        else if (type === 'childs' && (htPax.adults + htPax.childs) < maxCap && htPax.childs < htPax.rooms * 3) htPax.childs++;
                    } else {
                        if (type === 'rooms' && htPax.rooms > 1) {
                            htPax.rooms--;
                            const nextCap = htPax.rooms * 4;
                            if (htPax.adults + htPax.childs > nextCap) {
                                htPax.childs = Math.max(0, Math.min(htPax.childs, nextCap - 1));
                                htPax.adults = Math.max(1, Math.min(htPax.adults, nextCap - htPax.childs));
                            }
                        } else if (type === 'adults' && htPax.adults > 1) {
                            htPax.adults--;
                        } else if (type === 'childs' && htPax.childs > 0) {
                            htPax.childs--;
                        }
                    }
                    updateHomeHotelPax();
                });
            });

            document.getElementById('sbHotelPaxDone')?.addEventListener('click', (e) => {
                e.stopPropagation();
                htPaxPopover.classList.remove('active');
                htPaxTrigger.classList.remove('is-open');
            });
        }

        // 8. Custom Flatpickr Datepickers (Matching Flights & Hotels pages)
        if (typeof flatpickr !== 'undefined') {
            const flightDateEl = document.getElementById('sb_flight_date');
            const flightReturnEl = document.getElementById('sb_flight_return_date');

            if (flightReturnEl) {
                flightReturnPicker = flatpickr(flightReturnEl, {
                    minDate: 'today',
                    dateFormat: 'Y-m-d',
                    disableMobile: true,
                    onChange: function(selectedDates, dateStr) {
                        const depVal = flightDateEl ? flightDateEl.value : '';
                        if (depVal && dateStr && dateStr < depVal) {
                            flightReturnPicker.setDate(depVal, false);
                        }
                    }
                });
                flightReturnEl.closest('.fe-ota-date-field')?.addEventListener('click', (e) => {
                    if (e.target === flightReturnEl) return;
                    closeAllHomeDropdowns(null);
                    flightReturnPicker.open();
                });
            }

            if (flightDateEl) {
                const flightPicker = flatpickr(flightDateEl, {
                    minDate: 'today',
                    dateFormat: 'Y-m-d',
                    disableMobile: true,
                    onChange: function(selectedDates, dateStr) {
                        if (flightReturnPicker && dateStr) {
                            flightReturnPicker.set('minDate', dateStr);
                            const curRet = flightReturnEl ? flightReturnEl.value : '';
                            if (curRet && curRet < dateStr) {
                                flightReturnPicker.setDate(dateStr, false);
                            }
                        }
                    }
                });
                flightDateEl.closest('.fe-ota-date-field')?.addEventListener('click', (e) => {
                    if (e.target === flightDateEl) return;
                    closeAllHomeDropdowns(null);
                    flightPicker.open();
                });
            }

            const checkInEl = document.getElementById('sb_hotel_checkin');
            const checkOutEl = document.getElementById('sb_hotel_checkout');
            let checkOutPicker = null;

            if (checkOutEl) {
                const tomorrow = new Date();
                tomorrow.setDate(tomorrow.getDate() + 1);
                checkOutPicker = flatpickr(checkOutEl, {
                    minDate: tomorrow,
                    dateFormat: 'Y-m-d',
                    disableMobile: true
                });
                checkOutEl.closest('.fe-ota-date-field')?.addEventListener('click', (e) => {
                    if (e.target === checkOutEl) return;
                    closeAllHomeDropdowns(null);
                    checkOutPicker.open();
                });
            }

            if (checkInEl) {
                const checkInPicker = flatpickr(checkInEl, {
                    minDate: 'today',
                    dateFormat: 'Y-m-d',
                    disableMobile: true,
                    onChange: function(selectedDates, dateStr) {
                        if (!selectedDates.length || !checkOutPicker) return;
                        const nextDay = new Date(selectedDates[0].getTime());
                        nextDay.setDate(nextDay.getDate() + 1);
                        checkOutPicker.set('minDate', nextDay);
                        const curOut = checkOutEl.value;
                        if (!curOut || curOut <= dateStr) {
                            checkOutPicker.setDate(nextDay, false);
                        }
                    }
                });
                checkInEl.closest('.fe-ota-date-field')?.addEventListener('click', (e) => {
                    if (e.target === checkInEl) return;
                    closeAllHomeDropdowns(null);
                    checkInPicker.open();
                });
            }
        }

        // Close all dropdowns / popovers when clicking outside
        document.addEventListener('click', () => closeAllHomeDropdowns(null));
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeAllHomeDropdowns(null);
        });
    })();
</script>
@endpush
