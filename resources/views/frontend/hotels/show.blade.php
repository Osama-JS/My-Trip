@extends('frontend.layouts.app')

@php
    $locale = app()->getLocale();
    // Session data uses normalized keys: 'name', 'hotelImages', 'facilities', etc.
    $hotelName = $hotel['name'] ?? $hotel['hotelName'] ?? __('Unknown Hotel');
    $rating    = (int)($hotel['hotelRating'] ?? 0);
    $address   = $hotel['address'] ?? ($hotel['city'] ?? '');
    $rawDescription = $hotel['description'] ?? $hotel['hotelDescription'] ?? '';
    $description = is_array($rawDescription)
        ? (string) ($rawDescription['content'] ?? $rawDescription['text'] ?? implode("\n", array_filter($rawDescription, 'is_string')))
        : (string) $rawDescription;
    $images    = $hotel['hotelImages'] ?? [];
    $facilities = $hotel['facilities'] ?? [];
    $hotelId   = $hotel['hotelId'] ?? ($searchParams['hotelId'] ?? null);

    // Room Rates — Travelopro may return results under several different keys
    $rawRooms = $rooms['roomRates']['perBookingRates']
             ?? $rooms['roomRates']['RoomResults']
             ?? $rooms['RoomResults']
             ?? $rooms['roomResults']
             ?? $rooms['itineraries']
             ?? [];
    $currency = $rooms['roomRates']['currency'] ?? $rooms['currency'] ?? 'SAR';

    $nightsCount = max(1, (int)($nights ?? 1));
    $roomsCount = is_countable($rawRooms) ? count($rawRooms) : 0;
    $lowestRoomPrice = null;
    foreach ($rawRooms as $r) {
        $p = $r['netPrice'] ?? $r['net_price'] ?? null;
        if (is_numeric($p) && (float) $p > 0) {
            $p = (float) $p;
            if ($lowestRoomPrice === null || $p < $lowestRoomPrice) {
                $lowestRoomPrice = $p;
            }
        }
    }
    $mainImg = $images[0]['url'] ?? asset('images/trip-placeholder.png');
    $count = count($images);
    $carouselImages = $count > 0 ? $images : [['url' => $mainImg]];
    $carouselCount = count($carouselImages);
@endphp

@section('title', $hotelName)

@section('content')
    {{-- Breadcrumb Spacer --}}
    <div class="hd-top-spacer"></div>

    <div class="fe-container hd-breadcrumb-wrap">
        <nav class="fe-breadcrumb hd-breadcrumb" aria-label="{{ __('Breadcrumb') }}">
            <a href="{{ route('home') }}">{{ __('Home') }}</a>
            <i class="fas fa-chevron-right hd-breadcrumb-sep"></i>
            <a href="{{ route('hotels') }}">{{ __('Hotels') }}</a>
            <i class="fas fa-chevron-right hd-breadcrumb-sep"></i>
            <span class="hd-breadcrumb-current">{{ Str::limit($hotelName, 36) }}</span>
        </nav>
    </div>

    <section class="fe-details-page hd-details-page">
        <div class="fe-container hd-container">
            {{-- Header --}}
            <header class="fe-trip-details-header hd-header">
                <div class="fe-hotel-header-row hd-header-row">
                    <div class="hd-header-info">
                        @if($rating > 0)
                            <div class="fe-hotel-stars hd-stars" aria-label="{{ $rating }} / 5">
                                @for($i=1; $i<=5; $i++)
                                    <i class="{{ $i <= $rating ? 'fas' : 'far' }} fa-star"></i>
                                @endfor
                            </div>
                        @endif
                        <h1 class="fe-hotel-main-title hd-title">
                            {{ $hotelName }}
                        </h1>
                        @if(!empty($address))
                            <div class="fe-details-meta hd-meta">
                                <div class="fe-details-meta-item hd-meta-item">
                                    <i class="fas fa-map-marker-alt hd-meta-icon"></i>
                                    <span>{{ $address }}</span>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="fe-action-buttons hd-actions">
                        {{-- Share Button --}}
                        <button type="button" class="fe-btn-icon" id="feShareBtn" onclick="toggleShareModal()" title="{{ __('Share') }}" aria-label="{{ __('Share') }}">
                            <i class="fas fa-share-alt"></i>
                        </button>

                        {{-- Favorite (Wishlist) Button --}}
                        <button type="button" class="fe-btn-icon" id="feFavBtn" onclick="toggleHotelWishlist()" title="{{ __('Add to Wishlist') }}" aria-label="{{ __('Add to Wishlist') }}">
                            <i class="far fa-heart" id="feFavIcon"></i>
                        </button>

                        {{-- Mobile Share Backdrop --}}
                        <div id="feShareBackdrop" class="hd-share-backdrop" onclick="closeShareModal()"></div>

                        {{-- Share Dropdown / Mobile Bottom Sheet --}}
                        <div id="feShareDropdown" class="hd-share-dropdown" role="dialog" aria-label="{{ __('Share this Hotel') }}">
                            <div class="hd-share-handle" aria-hidden="true"></div>
                            <div class="hd-share-header">
                                <span>{{ __('Share this Hotel') }}</span>
                                <button type="button" onclick="closeShareModal()" class="hd-share-close" aria-label="{{ __('Close') }}">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            <div class="hd-share-grid">
                                <a href="javascript:void(0)" onclick="shareVia('whatsapp')" class="hd-share-item hd-share-whatsapp">
                                    <i class="fab fa-whatsapp"></i> WhatsApp
                                </a>
                                <a href="javascript:void(0)" onclick="shareVia('twitter')" class="hd-share-item hd-share-twitter">
                                    <i class="fab fa-twitter"></i> Twitter (X)
                                </a>
                                <a href="javascript:void(0)" onclick="shareVia('facebook')" class="hd-share-item hd-share-facebook">
                                    <i class="fab fa-facebook-f"></i> Facebook
                                </a>
                                <a href="javascript:void(0)" onclick="shareVia('telegram')" class="hd-share-item hd-share-telegram">
                                    <i class="fab fa-telegram-plane"></i> Telegram
                                </a>
                            </div>
                            <button type="button" onclick="copyHotelLink()" id="copyLinkBtn" class="hd-copy-link-btn">
                                <i class="fas fa-link"></i> <span id="copyLinkText">{{ __('Copy Link') }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            {{-- Gallery --}}
            <div class="fe-premium-gallery hd-gallery-wrap">
                {{-- Desktop 5-Image Bento Grid --}}
                <div class="fe-gallery-grid hd-gallery-grid">
                    <div class="fe-gallery-main-tile hd-gallery-main-tile" onclick="openGallery(0)">
                        <img src="{{ $mainImg }}" alt="{{ $hotelName }}" class="hd-gallery-img">
                    </div>

                    @for($i = 1; $i <= 4; $i++)
                        @php $imgUrl = $images[$i]['url'] ?? null; @endphp
                        <div class="fe-gallery-sub-tile hd-gallery-sub-tile {{ !$imgUrl ? 'is-empty' : '' }}" onclick="openGallery({{ $imgUrl ? $i : 0 }})">
                            @if($imgUrl)
                                <img src="{{ $imgUrl }}" alt="{{ $hotelName }}" class="hd-gallery-img" loading="lazy">
                                @if($i === 4 && $count > 5)
                                    <div class="hd-gallery-more-overlay">
                                        <i class="fas fa-images"></i>
                                        <span>+{{ $count - 4 }} {{ __('Photos') }}</span>
                                    </div>
                                @endif
                            @else
                                <div class="hd-gallery-placeholder">
                                    <i class="fas fa-image fa-2x"></i>
                                </div>
                            @endif
                        </div>
                    @endfor
                </div>

                @if($count > 1)
                    <button type="button" class="hd-show-all-btn" onclick="openGallery(0)">
                        <i class="fas fa-th"></i>
                        <span>{{ __('Show All Photos') }}</span>
                    </button>
                @endif

                {{-- Mobile Swipeable Carousel --}}
                <div class="hd-mobile-gallery">
                    <div class="hd-mobile-track" id="hdMobileTrack">
                        @foreach($carouselImages as $idx => $cImg)
                            <div class="hd-mobile-slide" onclick="openGallery({{ $count > 0 ? $idx : 0 }})">
                                <img src="{{ $cImg['url'] ?? $mainImg }}" alt="{{ $hotelName }}" loading="{{ $idx === 0 ? 'eager' : 'lazy' }}">
                            </div>
                        @endforeach
                    </div>

                    <span class="hd-mobile-counter" id="hdMobilePhotoCounter">1 / {{ $carouselCount }}</span>

                    @if($count > 1)
                        <button type="button" class="hd-mobile-all-btn" onclick="openGallery(0)">
                            <i class="fas fa-images"></i>
                            <span>{{ $locale === 'ar' ? 'عرض الكل' : __('All Photos') }}</span>
                        </button>
                    @endif
                </div>
            </div>

            {{-- Mobile/Tablet Sticky Quick Section Jump Tabs --}}
            <nav class="hd-quick-tabs" id="hdQuickTabs" aria-label="{{ $locale === 'ar' ? 'أقسام الصفحة' : 'Page sections' }}">
                <a href="#about-section" class="hd-quick-tab is-active" data-section="about-section">
                    <i class="fas fa-info-circle"></i>
                    <span>{{ $locale === 'ar' ? 'نظرة عامة' : __('Overview') }}</span>
                </a>
                @if(!empty($facilities))
                    <a href="#amenities-section" class="hd-quick-tab" data-section="amenities-section">
                        <i class="fas fa-concierge-bell"></i>
                        <span>{{ $locale === 'ar' ? 'المرافق' : __('Amenities') }}</span>
                    </a>
                @endif
                <a href="#rooms-section" class="hd-quick-tab" data-section="rooms-section">
                    <i class="fas fa-bed"></i>
                    <span>{{ $locale === 'ar' ? 'الغرف المتاحة' : __('Available Rooms') }}</span>
                    @if($roomsCount > 0)
                        <span class="hd-tab-count">{{ $roomsCount }}</span>
                    @endif
                </a>
            </nav>

            <div class="fe-grid hd-main-grid">
                {{-- Left Content --}}
                <div class="fe-details-content hd-content-col">
                    {{-- About --}}
                    <div id="about-section" class="fe-details-section hd-section-card">
                        <h2 class="fe-section-heading hd-section-heading">
                            <span class="hd-heading-icon"><i class="fas fa-info-circle"></i></span>
                            <span>{{ __('About This Hotel') }}</span>
                        </h2>
                        <div class="fe-description-content hd-desc-body" id="hdDescBody">
                            {!! \App\Helpers\HtmlSanitizer::clean($description) ?: e(__('No description available for this hotel.')) !!}
                        </div>
                        <button type="button" id="hdDescToggle" class="hd-expand-btn" style="display: none;" aria-expanded="false">
                            <span class="hd-expand-label">{{ $locale === 'ar' ? 'اقرأ المزيد' : __('Read More') }}</span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                    </div>

                    {{-- Amenities --}}
                    @if(!empty($facilities))
                    <div id="amenities-section" class="fe-details-section hd-section-card">
                        <h2 class="fe-section-heading hd-section-heading">
                            <span class="hd-heading-icon"><i class="fas fa-concierge-bell"></i></span>
                            <span>{{ __('Hotel Amenities') }}</span>
                        </h2>
                        <div class="fe-amenities-grid hd-amenities-grid" id="hdAmenitiesGrid">
                            @foreach($facilities as $fIndex => $facility)
                                <div class="fe-amenity-item hd-amenity-item {{ $fIndex >= 6 ? 'hd-amenity-extra' : '' }}">
                                    <i class="fas fa-check-circle hd-amenity-icon"></i>
                                    <span class="hd-amenity-text">{{ $facility }}</span>
                                </div>
                            @endforeach
                        </div>
                        @if(count($facilities) > 6)
                            <button type="button" id="hdAmenitiesToggle" class="hd-expand-btn" aria-expanded="false" data-extra-count="{{ count($facilities) - 6 }}">
                                <span class="hd-expand-label">{{ $locale === 'ar' ? 'عرض جميع المرافق (+'.(count($facilities) - 6).')' : __('Show all amenities (+:n)', ['n' => count($facilities) - 6]) }}</span>
                                <i class="fas fa-chevron-down"></i>
                            </button>
                        @endif
                    </div>
                    @endif

                    {{-- Rooms List --}}
                    <div id="rooms-section" class="fe-details-section hd-section-card">
                        <div class="hd-rooms-header">
                            <h2 class="fe-section-heading hd-section-heading mb-0">
                                <span class="hd-heading-icon"><i class="fas fa-bed"></i></span>
                                <span>{{ __('Available Rooms') }}</span>
                            </h2>
                            @if($roomsCount > 0)
                                <span class="hd-rooms-count-pill">
                                    {{ $roomsCount }} {{ $locale === 'ar' ? 'خيار' : __('options') }}
                                </span>
                            @endif
                        </div>

                        <div class="fe-rooms-list hd-rooms-list">
                            @forelse($rawRooms as $room)
                                @php
                                    $roomPrice = (float)($room['netPrice'] ?? $room['net_price'] ?? 0);
                                @endphp
                                <div class="fe-room-card-detailed hd-room-card">
                                    <div class="hd-room-main">
                                        <h4 class="hd-room-title">
                                            {{ $room['roomType'] ?? $room['room_type'] ?? __('Standard Room') }}
                                        </h4>
                                        <div class="hd-room-badges">
                                            <span class="hd-room-badge hd-room-badge--board">
                                                <i class="fas fa-utensils"></i>
                                                <span>{{ $room['boardType'] ?? $room['board_type'] ?? __('Room Only') }}</span>
                                            </span>
                                            @if(isset($room['cancellationPolicy']))
                                                <span class="hd-room-badge hd-room-badge--refund">
                                                    <i class="fas fa-check-circle"></i>
                                                    <span>{{ __('Refundable') }}</span>
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="fe-room-price-col hd-room-price-col">
                                        <div class="hd-room-price-block">
                                            <span class="hd-room-total-label">{{ __('TOTAL FOR :n NIGHTS', ['n' => $nightsCount]) }}</span>
                                            <span class="hd-room-price-value">
                                                {{ number_format($roomPrice, 0) }}
                                                <small>{{ $currency }}</small>
                                            </span>
                                            <span class="hd-room-avg">
                                                {{ __('Avg :p / night', ['p' => number_format($roomPrice / $nightsCount, 2)]) }}
                                            </span>
                                        </div>
                                        @auth
                                            <a href="{{ route('hotels.booking.form', array_merge(
                                                $searchParams,
                                                [
                                                    'hotelId'      => $hotelId,
                                                    'hotelName'    => $hotelName,
                                                    'cityName'     => $address,
                                                    'rateBasisId'  => $room['rateBasisId']   ?? '',
                                                    'roomName'     => $room['roomType']       ?? $room['room_type']  ?? '',
                                                    'boardType'    => $room['boardType']      ?? $room['board_type'] ?? '',
                                                    'total_amount' => $room['netPrice']       ?? $room['net_price']  ?? 0,
                                                    'currency'     => $currency,
                                                    'tokenId'      => $hotel['tokenId']       ?? ($searchParams['tokenId'] ?? ''),
                                                    'productId'    => $hotel['productId']     ?? ($searchParams['productId'] ?? ''),
                                                    'sessionId'    => $hotel['sessionId']     ?? session('hotel_search_session_id', ''),
                                                ]
                                            )) }}"
                                               class="fe-btn fe-btn-primary hd-room-cta">
                                                <i class="fas fa-check-circle"></i>
                                                <span>{{ __('Book Now') }}</span>
                                            </a>
                                        @else
                                            <div class="hd-room-guest-cta">
                                                <p class="hd-room-guest-note">{{ __('Sign in to book this room') }}</p>
                                                <a href="{{ route('login') }}" class="fe-btn fe-btn-primary hd-room-cta">
                                                    <i class="fas fa-sign-in-alt"></i>
                                                    <span>{{ __('Login to Book') }}</span>
                                                </a>
                                                <a href="{{ route('register') }}" class="hd-room-register-link">
                                                    {{ __('New user? Create an account') }}
                                                </a>
                                            </div>
                                        @endauth
                                    </div>
                                </div>
                            @empty
                                @php
                                    $roomsError = $rooms['status']['error'] ?? $rooms['status'] ?? null;
                                    $isSessionError = is_string($roomsError) && str_contains($roomsError, 'session');
                                @endphp
                                <div class="hd-rooms-empty">
                                    <i class="fas fa-calendar-times fa-3x hd-rooms-empty-icon"></i>
                                    <h3 class="hd-rooms-empty-title">{{ __('No rooms available') }}</h3>
                                    @if($isSessionError)
                                        <p class="hd-rooms-empty-text">{{ __('Your search session has expired. Please go back and search again.') }}</p>
                                        <a href="{{ route('hotels') }}" class="fe-btn fe-btn-primary hd-rooms-empty-btn">
                                            <i class="fas fa-search"></i>
                                            <span>{{ __('New Search') }}</span>
                                        </a>
                                    @else
                                        <p class="hd-rooms-empty-text">{{ __('Please try different dates or another hotel.') }}</p>
                                    @endif
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- Right Sidebar --}}
                <aside class="fe-booking-sidebar hd-sidebar">
                    <div class="fe-booking-card hd-booking-card">
                        <h3 class="hd-summary-title">{{ __('Booking Summary') }}</h3>

                        <div class="hd-summary-grid">
                            <div class="fe-summary-item hd-summary-item">
                                <span class="hd-summary-label"><i class="far fa-calendar-check"></i> {{ __('Check-in') }}</span>
                                <span class="hd-summary-val">{{ $searchParams['checkIn'] ?? '---' }}</span>
                            </div>
                            <div class="fe-summary-item hd-summary-item">
                                <span class="hd-summary-label"><i class="far fa-calendar-times"></i> {{ __('Check-out') }}</span>
                                <span class="hd-summary-val">{{ $searchParams['checkOut'] ?? '---' }}</span>
                            </div>
                            <div class="fe-summary-item hd-summary-item hd-summary-item--last">
                                <span class="hd-summary-label"><i class="fas fa-users"></i> {{ __('Occupancy') }}</span>
                                <span class="hd-summary-val">{{ $searchParams['adults'] ?? 1 }} {{ __('Adults') }}, {{ $searchParams['childs'] ?? 0 }} {{ __('Children') }}</span>
                            </div>
                        </div>

                        <a href="#rooms-section" class="fe-btn fe-btn-primary w-full hd-desktop-select-btn">
                            <span>{{ __('Select Room') }}</span>
                            <i class="fas fa-chevron-down"></i>
                        </a>

                        <div class="hd-guarantee-box">
                            <div class="hd-guarantee-icon">
                                <i class="fas fa-headset"></i>
                            </div>
                            <div class="hd-guarantee-text">
                                <h5>{{ __('Best Rate Guaranteed') }}</h5>
                                <p>{{ __('Found a better price? We\'ll match it.') }}</p>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    {{-- Mobile Sticky Bottom Booking CTA (coordinated above .fe-bottom-bar-wrap) --}}
    <div class="hd-mobile-cta-bar" id="hdMobileCtaBar" role="region" aria-label="{{ __('Booking Summary') }}">
        <div class="hd-mobile-cta-price">
            @if($lowestRoomPrice !== null)
                <span class="hd-mobile-cta-label">{{ $locale === 'ar' ? 'تبدأ من' : __('From') }}</span>
                <span class="hd-mobile-cta-amount">
                    {{ number_format($lowestRoomPrice, 0) }}
                    <small>{{ $currency }}</small>
                </span>
                <span class="hd-mobile-cta-sub">
                    {{ $locale === 'ar' ? ($nightsCount . ' ليالٍ') : ($nightsCount . ' ' . __('nights')) }}
                </span>
            @else
                <span class="hd-mobile-cta-label">{{ $locale === 'ar' ? 'حالة التوفر' : __('Availability') }}</span>
                <span class="hd-mobile-cta-amount hd-mobile-cta-amount--text">{{ $locale === 'ar' ? 'تحقق من الغرف' : __('Check Rooms') }}</span>
            @endif
        </div>
        <a href="#rooms-section" class="fe-btn fe-btn-primary hd-mobile-cta-btn">
            <span>{{ $locale === 'ar' ? 'اختر الغرفة' : __('Select Room') }}</span>
            <i class="fas fa-arrow-down"></i>
        </a>
    </div>

    {{-- Fullscreen Gallery Modal --}}
    <div id="hotelGalleryModal" class="fe-gallery-modal hd-gallery-modal" style="display: none;">
        <button type="button" class="fe-gallery-close hd-gallery-close" onclick="closeGallery()" aria-label="{{ __('Close') }}">
            <i class="fas fa-times"></i>
        </button>

        <div class="fe-gallery-stage hd-gallery-stage">
            <button type="button" class="fe-gallery-nav fe-gallery-nav-prev hd-gallery-nav hd-gallery-nav-prev" onclick="prevImage()" aria-label="{{ __('Previous') }}">
                <i class="fas fa-chevron-left"></i>
            </button>

            <img id="galleryCurrentImg" src="" alt="{{ $hotelName }}" class="hd-gallery-modal-img">

            <button type="button" class="fe-gallery-nav fe-gallery-nav-next hd-gallery-nav hd-gallery-nav-next" onclick="nextImage()" aria-label="{{ __('Next') }}">
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>

        <div id="galleryCounter" class="hd-gallery-counter">
            1 / {{ max(1, $count) }}
        </div>

        <div id="galleryThumbnails" class="hd-gallery-thumbs">
            @foreach($images as $idx => $img)
                <img src="{{ $img['url'] }}" alt="{{ $hotelName }}" onclick="openGallery({{ $idx }})" class="gal-thumb hd-gal-thumb" data-idx="{{ $idx }}" loading="lazy">
            @endforeach
        </div>
    </div>
@endsection

@push('styles')
<style>
    /* ─── Base & Layout ─── */
    .hd-top-spacer { height: 85px; background: var(--color-bg, #f8fafc); }
    .hd-breadcrumb-wrap { padding-top: 20px; padding-bottom: 16px; }
    .hd-breadcrumb {
        display: flex;
        align-items: center;
        flex-wrap: nowrap;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        gap: 8px;
        white-space: nowrap;
    }
    .hd-breadcrumb::-webkit-scrollbar { display: none; }
    .hd-breadcrumb-current { color: var(--gray-600, #475569); font-weight: 700; }
    [dir="rtl"] .hd-breadcrumb-sep { transform: rotate(180deg); }

    .hd-details-page { padding-bottom: 80px; overflow-x: clip; width: 100%; max-width: 100%; }
    .hd-container { width: 100%; box-sizing: border-box; }

    /* ─── Header ─── */
    .hd-header-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 20px;
    }
    .hd-header-info { min-width: 0; flex: 1; }
    .hd-stars { color: #f59e0b; margin-bottom: 10px; font-size: 0.9rem; display: flex; gap: 3px; }
    .hd-title {
        font-size: 2.35rem;
        font-weight: 900;
        color: var(--dark, #0f172a);
        margin: 0 0 12px;
        line-height: 1.25;
        word-break: break-word;
    }
    .hd-meta-icon { color: var(--primary, #2563eb); flex-shrink: 0; }
    .hd-actions { display: flex; gap: 10px; position: relative; flex-shrink: 0; }

    .fe-btn-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        border: 1px solid var(--gray-100, #e2e8f0);
        background: #ffffff;
        color: var(--gray-600, #475569);
        cursor: pointer;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .fe-btn-icon:hover { background: var(--primary, #2563eb); color: #ffffff; border-color: var(--primary, #2563eb); transform: translateY(-2px); }
    .fe-btn-icon.active-fav { background: #fee2e2 !important; color: #ef4444 !important; border-color: #fca5a5 !important; animation: favPulse 0.35s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
    .fe-btn-icon.active-fav i { font-weight: 900 !important; }
    @keyframes favPulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.22); }
        100% { transform: scale(1); }
    }

    /* ─── Share Popover / Mobile Bottom Sheet ─── */
    .hd-share-backdrop { display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.5); z-index: 1250; backdrop-filter: blur(2px); }
    .hd-share-dropdown {
        display: none;
        position: absolute;
        top: 54px;
        inset-inline-end: 0;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 12px 32px rgba(15, 23, 42, 0.16);
        padding: 16px;
        width: 270px;
        max-width: calc(100vw - 24px);
        z-index: 1300;
    }
    .hd-share-handle { display: none; width: 40px; height: 4px; border-radius: 99px; background: #cbd5e1; margin: 0 auto 14px; }
    .hd-share-header { font-size: 0.9rem; font-weight: 800; color: var(--dark, #0f172a); margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; }
    .hd-share-close { background: none; border: none; color: #94a3b8; cursor: pointer; font-size: 1rem; width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; }
    .hd-share-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; margin-bottom: 12px; }
    .hd-share-item { display: flex; align-items: center; justify-content: center; gap: 8px; padding: 10px; color: #ffffff; border-radius: 10px; font-size: 0.82rem; font-weight: 700; text-decoration: none; }
    .hd-share-whatsapp { background: #25D366; }
    .hd-share-twitter { background: #1DA1F2; }
    .hd-share-facebook { background: #1877F2; }
    .hd-share-telegram { background: #0088cc; }
    .hd-copy-link-btn {
        width: 100%;
        padding: 11px;
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        border-radius: 10px;
        font-weight: 700;
        font-size: 0.84rem;
        color: #1e293b;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.2s;
    }
    .hd-copy-link-btn:hover { background: #eff6ff; border-color: var(--primary, #2563eb); color: var(--primary, #2563eb); }

    /* ─── Gallery ─── */
    .hd-gallery-wrap { margin: 24px 0 28px; position: relative; }
    .hd-gallery-grid {
        display: grid;
        grid-template-columns: 2fr 1fr 1fr;
        grid-template-rows: 200px 200px;
        gap: 12px;
        height: 412px;
        border-radius: 20px;
        overflow: hidden;
    }
    .hd-gallery-main-tile { grid-row: span 2; overflow: hidden; border-radius: 16px; position: relative; cursor: pointer; }
    .hd-gallery-sub-tile { overflow: hidden; border-radius: 16px; position: relative; cursor: pointer; }
    .hd-gallery-sub-tile.is-empty { background: #f1f5f9; }
    .hd-gallery-img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform 0.45s ease; }
    .hd-gallery-main-tile:hover .hd-gallery-img,
    .hd-gallery-sub-tile:hover .hd-gallery-img { transform: scale(1.05); }
    .hd-gallery-more-overlay {
        position: absolute;
        inset: 0;
        background: rgba(15, 23, 42, 0.55);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 6px;
        color: #ffffff;
        backdrop-filter: blur(2px);
        font-weight: 800;
        font-size: 1.05rem;
    }
    .hd-gallery-placeholder { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: #cbd5e1; }
    .hd-show-all-btn {
        position: absolute;
        bottom: 20px;
        inset-inline-end: 20px;
        background: rgba(255, 255, 255, 0.96);
        border: 1px solid rgba(15, 23, 42, 0.08);
        padding: 10px 18px;
        border-radius: 12px;
        font-weight: 700;
        font-size: 0.88rem;
        color: var(--dark, #0f172a);
        cursor: pointer;
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.14);
        display: inline-flex;
        align-items: center;
        gap: 8px;
        z-index: 10;
        transition: transform 0.25s ease;
    }
    .hd-show-all-btn:hover { transform: translateY(-2px); }

    /* Mobile Swipe Carousel */
    .hd-mobile-gallery { display: none; position: relative; border-radius: 18px; overflow: hidden; box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08); }
    .hd-mobile-track {
        display: flex;
        overflow-x: auto;
        scroll-snap-type: x mandatory;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
    }
    .hd-mobile-track::-webkit-scrollbar { display: none; }
    .hd-mobile-slide { flex: 0 0 100%; width: 100%; scroll-snap-align: start; aspect-ratio: 16 / 10; background: #e2e8f0; cursor: pointer; }
    .hd-mobile-slide img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .hd-mobile-counter {
        position: absolute;
        bottom: 12px;
        inset-inline-start: 12px;
        background: rgba(15, 23, 42, 0.72);
        color: #ffffff;
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
        padding: 5px 12px;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 800;
        letter-spacing: 0.5px;
        pointer-events: none;
    }
    .hd-mobile-all-btn {
        position: absolute;
        bottom: 12px;
        inset-inline-end: 12px;
        background: rgba(255, 255, 255, 0.94);
        color: #0f172a;
        border: none;
        padding: 6px 12px;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.16);
        cursor: pointer;
    }

    /* ─── Mobile Quick Jump Tabs ─── */
    .hd-quick-tabs { display: none; }

    /* ─── Main Grid & Sections ─── */
    .hd-main-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 380px;
        gap: 36px;
        align-items: start;
        width: 100%;
    }
    .hd-main-grid > * { min-width: 0; max-width: 100%; }

    .hd-section-card { margin-bottom: 42px; scroll-margin-top: 140px; }
    .fe-section-heading, .hd-section-heading {
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 1.45rem;
        font-weight: 900;
        margin-bottom: 20px;
        color: var(--dark, #0f172a);
    }
    .hd-heading-icon {
        width: 38px;
        height: 38px;
        border-radius: 12px;
        background: rgba(37, 99, 235, 0.08);
        color: var(--primary, #2563eb);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
    }
    .hd-desc-body { font-size: 1rem; line-height: 1.85; color: var(--gray-600, #475569); word-break: break-word; }

    /* ─── Expand Button ─── */
    .hd-expand-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin-top: 14px;
        padding: 8px 16px;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: var(--primary, #2563eb);
        font-weight: 700;
        font-size: 0.84rem;
        cursor: pointer;
        transition: all 0.2s;
    }
    .hd-expand-btn:hover { background: #eff6ff; border-color: var(--primary, #2563eb); }
    .hd-expand-btn i { font-size: 0.75rem; transition: transform 0.2s; }
    .hd-expand-btn[aria-expanded="true"] i { transform: rotate(180deg); }

    /* ─── Amenities ─── */
    .hd-amenities-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(min(100%, 200px), 1fr));
        gap: 12px;
    }
    .hd-amenity-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 14px;
        background: var(--gray-50, #f8fafc);
        border: 1px solid var(--gray-100, #f1f5f9);
        border-radius: 12px;
        min-width: 0;
    }
    .hd-amenity-icon { color: var(--primary, #2563eb); font-size: 0.9rem; flex-shrink: 0; }
    .hd-amenity-text { font-size: 0.88rem; font-weight: 600; color: var(--gray-700, #334155); word-break: break-word; }
    #hdAmenitiesToggle { display: none; }

    /* ─── Rooms Cards ─── */
    .hd-rooms-header { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 20px; }
    .hd-rooms-count-pill {
        display: inline-flex;
        align-items: center;
        padding: 5px 12px;
        border-radius: 999px;
        background: rgba(37, 99, 235, 0.08);
        color: var(--primary, #2563eb);
        font-size: 0.8rem;
        font-weight: 800;
    }
    .hd-rooms-list { display: flex; flex-direction: column; gap: 16px; }
    .hd-room-card {
        background: #ffffff;
        border: 1px solid var(--gray-100, #e2e8f0);
        border-radius: 18px;
        padding: 22px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 24px;
        transition: border-color 0.25s, box-shadow 0.25s;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.03);
    }
    .hd-room-card:hover { border-color: rgba(37, 99, 235, 0.35); box-shadow: 0 10px 26px rgba(15, 23, 42, 0.07); }
    .hd-room-main { flex: 1; min-width: 0; }
    .hd-room-title { font-size: 1.15rem; font-weight: 800; color: var(--dark, #0f172a); margin: 0 0 10px; line-height: 1.35; }
    .hd-room-badges { display: flex; gap: 8px; flex-wrap: wrap; }
    .hd-room-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.8rem;
        font-weight: 700;
        padding: 5px 11px;
        border-radius: 999px;
    }
    .hd-room-badge--board { color: #475569; background: #f1f5f9; }
    .hd-room-badge--refund { color: #15803d; background: #dcfce7; }

    .hd-room-price-col {
        text-align: end;
        min-width: 195px;
        padding-inline-start: 22px;
        border-inline-start: 1px solid var(--gray-100, #e2e8f0);
        flex-shrink: 0;
    }
    .hd-room-price-block { margin-bottom: 14px; }
    .hd-room-total-label { display: block; font-size: 0.72rem; color: var(--gray-400, #94a3b8); font-weight: 700; letter-spacing: 0.3px; }
    .hd-room-price-value { display: block; font-size: 1.75rem; font-weight: 900; color: var(--primary, #2563eb); line-height: 1.2; margin: 2px 0; }
    .hd-room-price-value small { font-size: 0.88rem; font-weight: 700; }
    .hd-room-avg { display: block; font-size: 0.76rem; color: var(--gray-500, #64748b); font-weight: 600; }

    .hd-room-cta {
        width: 100%;
        min-height: 46px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        border-radius: 12px;
        font-weight: 800;
        font-size: 0.92rem;
        text-decoration: none;
    }
    .hd-room-guest-cta { text-align: center; }
    .hd-room-guest-note { font-size: 0.78rem; color: var(--gray-500, #64748b); margin: 0 0 8px; }
    .hd-room-register-link { display: block; margin-top: 8px; font-size: 0.8rem; color: var(--primary, #2563eb); font-weight: 700; text-align: center; }

    .hd-rooms-empty { text-align: center; padding: 40px 20px; background: #fffcf0; border: 1px solid #fde68a; border-radius: 18px; }
    .hd-rooms-empty-icon { color: #f59e0b; margin-bottom: 16px; }
    .hd-rooms-empty-title { font-weight: 800; margin: 0 0 8px; color: #0f172a; }
    .hd-rooms-empty-text { color: #64748b; margin: 0; font-size: 0.92rem; }
    .hd-rooms-empty-btn { margin-top: 16px; display: inline-flex; min-width: 190px; justify-content: center; align-items: center; gap: 8px; min-height: 44px; border-radius: 12px; }

    /* ─── Sidebar Booking Summary ─── */
    .hd-booking-card { position: sticky; top: 100px; }
    .hd-summary-title { font-weight: 900; margin: 0 0 18px; font-size: 1.25rem; color: var(--dark, #0f172a); }
    .hd-summary-grid { display: flex; flex-direction: column; margin-bottom: 18px; }
    .hd-summary-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        padding-bottom: 14px;
        margin-bottom: 14px;
        border-bottom: 1px solid var(--gray-100, #e2e8f0);
    }
    .hd-summary-item--last { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
    .hd-summary-label { color: var(--gray-500, #64748b); font-size: 0.88rem; display: inline-flex; align-items: center; gap: 6px; }
    .hd-summary-val { font-weight: 800; font-size: 0.9rem; color: var(--dark, #0f172a); text-align: end; }
    .hd-desktop-select-btn { height: 52px; display: flex; align-items: center; justify-content: center; gap: 8px; font-size: 1rem; font-weight: 800; border-radius: 14px; text-decoration: none; }
    .hd-guarantee-box {
        margin-top: 20px;
        padding: 16px;
        border-radius: 14px;
        background: #f0f7ff;
        border: 1px solid #dbeafe;
        display: flex;
        gap: 12px;
        align-items: center;
    }
    .hd-guarantee-icon {
        width: 42px;
        height: 42px;
        background: #ffffff;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary, #2563eb);
        flex-shrink: 0;
    }
    .hd-guarantee-text h5 { margin: 0 0 2px; font-weight: 800; font-size: 0.88rem; color: #0f172a; }
    .hd-guarantee-text p { margin: 0; font-size: 0.76rem; color: #64748b; }

    /* ─── Mobile Sticky CTA Bar ─── */
    .hd-mobile-cta-bar { display: none; }

    /* ─── Fullscreen Gallery Modal ─── */
    .hd-gallery-modal {
        position: fixed;
        inset: 0;
        background: rgba(2, 6, 23, 0.96);
        z-index: 9999;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 28px 40px;
    }
    .hd-gallery-close {
        position: absolute;
        top: max(18px, env(safe-area-inset-top, 18px));
        inset-inline-end: 20px;
        background: rgba(255, 255, 255, 0.14);
        border: none;
        width: 44px;
        height: 44px;
        border-radius: 50%;
        color: #ffffff;
        font-size: 1.25rem;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.2s, background 0.2s;
        z-index: 10;
    }
    .hd-gallery-close:hover { background: rgba(255, 255, 255, 0.25); transform: scale(1.06); }
    .hd-gallery-stage { position: relative; width: 100%; max-width: 1000px; display: flex; align-items: center; justify-content: center; flex: 1; min-height: 0; }
    .hd-gallery-modal-img { max-width: 100%; max-height: 74vh; border-radius: 12px; box-shadow: 0 12px 40px rgba(0, 0, 0, 0.5); object-fit: contain; user-select: none; }
    .hd-gallery-nav {
        position: absolute;
        background: rgba(255, 255, 255, 0.16);
        border: none;
        width: 46px;
        height: 46px;
        border-radius: 50%;
        color: #ffffff;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: background 0.2s;
        z-index: 5;
    }
    .hd-gallery-nav:hover { background: rgba(255, 255, 255, 0.3); }
    .hd-gallery-nav-prev { left: -58px; }
    .hd-gallery-nav-next { right: -58px; }
    .hd-gallery-counter { margin-top: 16px; color: #cbd5e1; font-weight: 700; font-size: 0.92rem; letter-spacing: 0.8px; }
    .hd-gallery-thumbs {
        margin-top: 16px;
        display: flex;
        gap: 8px;
        overflow-x: auto;
        max-width: 100%;
        padding: 6px;
        scrollbar-width: none;
        padding-bottom: max(6px, env(safe-area-inset-bottom, 6px));
    }
    .hd-gallery-thumbs::-webkit-scrollbar { display: none; }
    .hd-gal-thumb { width: 58px; height: 58px; object-fit: cover; border-radius: 8px; cursor: pointer; opacity: 0.5; transition: all 0.2s; border: 2px solid transparent; flex-shrink: 0; }
    .gal-thumb.active { opacity: 1 !important; border-color: #ffffff !important; transform: scale(1.06); }

    /* ─── Floating Toast ─── */
    #feHotelToast {
        position: fixed;
        bottom: 30px;
        inset-inline-end: 30px;
        background: #0f172a;
        color: #ffffff;
        padding: 13px 20px;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25);
        font-weight: 700;
        font-size: 0.9rem;
        display: none;
        align-items: center;
        gap: 10px;
        z-index: 10000;
        animation: toastSlide 0.28s ease;
    }
    @keyframes toastSlide {
        from { transform: translateY(20px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }

    /* ─── Responsive: <= 1180px ─── */
    @media (max-width: 1180px) {
        .hd-gallery-modal { padding: 16px; }
        .hd-gallery-nav-prev { left: 10px; background: rgba(15, 23, 42, 0.6); width: 44px; height: 44px; }
        .hd-gallery-nav-next { right: 10px; background: rgba(15, 23, 42, 0.6); width: 44px; height: 44px; }
    }

    /* ─── Responsive: <= 1024px (Tablet & Mobile) ─── */
    @media (max-width: 1024px) {
        .hd-main-grid { grid-template-columns: minmax(0, 1fr); gap: 22px; }
        .hd-sidebar { order: -1; }
        .hd-booking-card { position: static; padding: 16px !important; border-radius: 16px !important; }
        .hd-summary-title { font-size: 1rem; margin-bottom: 12px; }
        .hd-summary-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 12px;
        }
        .hd-summary-item {
            flex-direction: column;
            align-items: flex-start;
            gap: 4px;
            padding: 10px 12px;
            margin: 0;
            border: 1px solid var(--gray-100, #e2e8f0);
            border-radius: 12px;
            background: var(--gray-50, #f8fafc);
        }
        .hd-summary-label { font-size: 0.72rem; }
        .hd-summary-val { font-size: 0.82rem; text-align: start; word-break: break-word; }
        .hd-desktop-select-btn { display: none; }
        .hd-guarantee-box { margin-top: 0; padding: 10px 12px; border-radius: 12px; }
        .hd-guarantee-icon { width: 34px; height: 34px; border-radius: 10px; font-size: 0.85rem; }
        .hd-guarantee-text h5 { font-size: 0.8rem; }
        .hd-guarantee-text p { font-size: 0.72rem; }

        /* Sticky Quick Section Jump Tabs */
        .hd-quick-tabs {
            display: flex;
            align-items: center;
            gap: 8px;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
            position: sticky;
            top: 72px;
            z-index: 40;
            background: rgba(248, 250, 252, 0.94);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            padding: 10px 0;
            margin-bottom: 14px;
        }
        .hd-quick-tabs::-webkit-scrollbar { display: none; }
        .hd-quick-tab {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 999px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            color: #475569;
            font-size: 0.82rem;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            flex-shrink: 0;
            transition: all 0.2s;
        }
        .hd-quick-tab.is-active {
            background: var(--primary, #2563eb);
            border-color: var(--primary, #2563eb);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.22);
        }
        .hd-tab-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 20px;
            height: 20px;
            padding: 0 6px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 800;
            background: rgba(37, 99, 235, 0.1);
            color: var(--primary, #2563eb);
        }
        .hd-quick-tab.is-active .hd-tab-count { background: rgba(255, 255, 255, 0.22); color: #ffffff; }

        /* Sticky Mobile Booking Bar (sits cleanly above .fe-bottom-bar-wrap) */
        .hd-details-page { padding-bottom: calc(165px + env(safe-area-inset-bottom, 0px)); }
        .hd-mobile-cta-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            position: fixed;
            left: 12px;
            right: 12px;
            bottom: calc(86px + env(safe-area-inset-bottom, 0px));
            background: rgba(255, 255, 255, 0.97);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(226, 232, 240, 0.95);
            border-radius: 16px;
            padding: 10px 14px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.14);
            z-index: 1150;
            transition: transform 0.28s ease, opacity 0.28s ease;
        }
        .hd-mobile-cta-bar.is-hidden { transform: translateY(20px); opacity: 0; pointer-events: none; }
        .hd-mobile-cta-price { display: flex; flex-direction: column; min-width: 0; }
        .hd-mobile-cta-label { font-size: 0.7rem; color: #64748b; font-weight: 700; line-height: 1.2; }
        .hd-mobile-cta-amount { font-size: 1.25rem; font-weight: 900; color: var(--primary, #2563eb); line-height: 1.2; white-space: nowrap; }
        .hd-mobile-cta-amount small { font-size: 0.75rem; font-weight: 700; }
        .hd-mobile-cta-amount--text { font-size: 0.95rem; color: #0f172a; }
        .hd-mobile-cta-sub { font-size: 0.68rem; color: #64748b; font-weight: 600; }
        .hd-mobile-cta-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 0 20px;
            height: 44px;
            border-radius: 12px;
            font-weight: 800;
            font-size: 0.88rem;
            white-space: nowrap;
            flex-shrink: 0;
            text-decoration: none;
        }
    }

    /* ─── Responsive: <= 768px (Mobile) ─── */
    @media (max-width: 768px) {
        .hd-top-spacer { height: 74px; }
        .hd-breadcrumb-wrap { padding-top: 12px; padding-bottom: 10px; }
        .hd-container { padding-inline: 14px; }

        .hd-header-row { gap: 12px; align-items: flex-start; }
        .hd-stars { margin-bottom: 6px; font-size: 0.8rem; }
        .hd-title { font-size: 1.4rem; margin-bottom: 8px; line-height: 1.3; }
        .hd-meta-item { font-size: 0.82rem; }
        .hd-actions { gap: 8px; }
        .fe-btn-icon { width: 40px; height: 40px; border-radius: 10px; }

        /* Mobile Share Bottom Sheet */
        .hd-share-dropdown {
            position: fixed;
            top: auto;
            bottom: 0;
            left: 0;
            right: 0;
            inset-inline: 0;
            width: 100%;
            max-width: 100%;
            border-radius: 22px 22px 0 0;
            padding: 12px 18px calc(22px + env(safe-area-inset-bottom, 0px));
            box-shadow: 0 -10px 36px rgba(15, 23, 42, 0.22);
        }
        .hd-share-handle { display: block; }

        /* Swap desktop grid to swipe carousel */
        .hd-gallery-wrap { margin: 16px 0 14px; }
        .hd-gallery-grid, .hd-show-all-btn { display: none; }
        .hd-mobile-gallery { display: block; }

        /* Sections */
        .hd-section-card { margin-bottom: 26px; scroll-margin-top: 132px; }
        .hd-section-heading { font-size: 1.18rem; margin-bottom: 14px; gap: 10px; }
        .hd-heading-icon { width: 34px; height: 34px; border-radius: 10px; font-size: 0.9rem; }

        /* Collapsible Description */
        .hd-desc-body { font-size: 0.92rem; line-height: 1.75; }
        .hd-desc-body.is-clamped {
            display: -webkit-box;
            -webkit-line-clamp: 4;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        /* Compact 2-Column Amenities + Show More */
        .hd-amenities-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
        .hd-amenity-item { padding: 10px; border-radius: 10px; gap: 8px; }
        .hd-amenity-text { font-size: 0.8rem; line-height: 1.35; }
        .hd-amenities-grid:not(.is-expanded) .hd-amenity-extra { display: none; }
        #hdAmenitiesToggle { display: inline-flex; }

        /* Room Cards */
        .hd-rooms-list { gap: 12px; }
        .hd-room-card { flex-direction: column; align-items: stretch; padding: 16px; gap: 14px; border-radius: 16px; }
        .hd-room-title { font-size: 1.02rem; margin-bottom: 8px; }
        .hd-room-badge { font-size: 0.74rem; padding: 4px 10px; }
        .hd-room-price-col {
            width: 100%;
            min-width: 0;
            padding-inline-start: 0;
            border-inline-start: none;
            padding-top: 12px;
            border-top: 1px dashed var(--gray-200, #cbd5e1);
            text-align: start;
        }
        .hd-room-price-block {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 4px 10px;
            margin-bottom: 12px;
        }
        .hd-room-total-label { width: 100%; font-size: 0.7rem; }
        .hd-room-price-value { font-size: 1.5rem; }

        /* Toast above mobile bottom bar */
        #feHotelToast {
            bottom: calc(92px + env(safe-area-inset-bottom, 0px));
            inset-inline: 16px;
            justify-content: center;
        }
    }

    /* ─── Responsive: <= 480px (Small Phones) ─── */
    @media (max-width: 480px) {
        .hd-container { padding-inline: 12px; }
        .hd-title { font-size: 1.25rem; }
        .hd-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .hd-summary-item--last { grid-column: 1 / -1; flex-direction: row; justify-content: space-between; align-items: center; }
        .hd-mobile-cta-bar { left: 10px; right: 10px; padding: 9px 12px; }
        .hd-mobile-cta-btn { padding: 0 16px; font-size: 0.84rem; }
        .hd-gallery-modal-img { max-height: 66vh; }
    }

    /* ─── Dark Mode Support ─── */
    html[data-theme="dark"] .fe-btn-icon,
    html[data-theme="dark"] .hd-quick-tab,
    html[data-theme="dark"] .hd-room-card,
    html[data-theme="dark"] .hd-expand-btn,
    html[data-theme="dark"] .hd-share-dropdown {
        background: #1e293b;
        border-color: #334155;
        color: #f1f5f9;
    }
    html[data-theme="dark"] .hd-title,
    html[data-theme="dark"] .hd-section-heading,
    html[data-theme="dark"] .hd-room-title,
    html[data-theme="dark"] .hd-summary-title,
    html[data-theme="dark"] .hd-summary-val,
    html[data-theme="dark"] .hd-share-header,
    html[data-theme="dark"] .hd-mobile-cta-amount--text {
        color: #f8fafc;
    }
    html[data-theme="dark"] .hd-desc-body,
    html[data-theme="dark"] .hd-amenity-text,
    html[data-theme="dark"] .hd-summary-label,
    html[data-theme="dark"] .hd-room-avg,
    html[data-theme="dark"] .hd-breadcrumb-current {
        color: #cbd5e1;
    }
    html[data-theme="dark"] .hd-amenity-item,
    html[data-theme="dark"] .hd-room-badge--board,
    html[data-theme="dark"] .hd-copy-link-btn,
    html[data-theme="dark"] .hd-summary-item {
        background: #0f172a;
        border-color: #334155;
        color: #e2e8f0;
    }
    html[data-theme="dark"] .hd-guarantee-box {
        background: rgba(37, 99, 235, 0.12);
        border-color: rgba(59, 130, 246, 0.3);
    }
    html[data-theme="dark"] .hd-guarantee-icon { background: #1e293b; }
    html[data-theme="dark"] .hd-guarantee-text h5 { color: #f8fafc; }
    html[data-theme="dark"] .hd-guarantee-text p { color: #94a3b8; }
    html[data-theme="dark"] .hd-room-price-col { border-color: #334155; }
    html[data-theme="dark"] .hd-quick-tabs { background: rgba(15, 23, 42, 0.92); }
    html[data-theme="dark"] .hd-mobile-cta-bar { background: rgba(30, 41, 59, 0.96); border-color: #334155; }
    html[data-theme="dark"] .hd-mobile-all-btn,
    html[data-theme="dark"] .hd-show-all-btn { background: rgba(30, 41, 59, 0.94); color: #f8fafc; border-color: #475569; }
    html[data-theme="dark"] .hd-rooms-empty { background: rgba(245, 158, 11, 0.1); border-color: rgba(245, 158, 11, 0.35); }
    html[data-theme="dark"] .hd-rooms-empty-title { color: #fde68a; }
    html[data-theme="dark"] .hd-rooms-empty-text { color: #e2e8f0; }
    html[data-theme="dark"] .hd-share-handle { background: #475569; }
</style>
@endpush

@push('scripts')
{{-- Floating Toast element --}}
<div id="feHotelToast">
    <i class="fas fa-check-circle" id="feToastIcon" style="color: #22c55e; font-size: 1.1rem;"></i>
    <span id="feToastMsg"></span>
</div>

<script>
    // ==========================================
    // 1. HOTEL GALLERY LOGIC (+ Touch Swipe)
    // ==========================================
    let currentImgIdx = 0;
    const hotelImages = @json($images);
    const modal = document.getElementById('hotelGalleryModal');
    const mainImg = document.getElementById('galleryCurrentImg');
    const counter = document.getElementById('galleryCounter');

    function openGallery(idx) {
        if (!hotelImages || !hotelImages.length) return;
        currentImgIdx = idx;
        updateGalleryUI();
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function closeGallery() {
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }

    function nextImage() {
        if (!hotelImages.length) return;
        currentImgIdx = (currentImgIdx + 1) % hotelImages.length;
        updateGalleryUI();
    }

    function prevImage() {
        if (!hotelImages.length) return;
        currentImgIdx = (currentImgIdx - 1 + hotelImages.length) % hotelImages.length;
        updateGalleryUI();
    }

    function updateGalleryUI() {
        if (!hotelImages[currentImgIdx]) return;
        mainImg.src = hotelImages[currentImgIdx].url;
        counter.innerText = `${currentImgIdx + 1} / ${hotelImages.length}`;

        document.querySelectorAll('.gal-thumb').forEach(thumb => {
            thumb.classList.remove('active');
            if (parseInt(thumb.dataset.idx) === currentImgIdx) {
                thumb.classList.add('active');
                thumb.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
            }
        });
    }

    window.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeGallery();
            closeShareModal();
        }
        if (e.key === 'ArrowRight' && modal.style.display === 'flex') nextImage();
        if (e.key === 'ArrowLeft' && modal.style.display === 'flex') prevImage();
    });

    // Touch swipe support for fullscreen gallery modal
    if (modal) {
        let touchStartX = 0;
        let touchEndX = 0;
        modal.addEventListener('touchstart', (e) => {
            touchStartX = e.changedTouches[0].screenX;
        }, { passive: true });
        modal.addEventListener('touchend', (e) => {
            touchEndX = e.changedTouches[0].screenX;
            const deltaX = touchEndX - touchStartX;
            if (Math.abs(deltaX) > 40) {
                const isRtl = document.documentElement.dir === 'rtl';
                if (deltaX < 0) {
                    isRtl ? prevImage() : nextImage();
                } else {
                    isRtl ? nextImage() : prevImage();
                }
            }
        }, { passive: true });
    }

    // Mobile inline swipe carousel counter (RTL/LTR safe)
    const mobileTrack = document.getElementById('hdMobileTrack');
    const mobilePhotoCounter = document.getElementById('hdMobilePhotoCounter');
    if (mobileTrack && mobilePhotoCounter) {
        const totalSlides = mobileTrack.querySelectorAll('.hd-mobile-slide').length || 1;
        let scrollTicking = false;
        mobileTrack.addEventListener('scroll', () => {
            if (scrollTicking) return;
            scrollTicking = true;
            window.requestAnimationFrame(() => {
                const slideW = mobileTrack.clientWidth || 1;
                const activeIdx = Math.min(
                    totalSlides,
                    Math.max(1, Math.round(Math.abs(mobileTrack.scrollLeft) / slideW) + 1)
                );
                mobilePhotoCounter.innerText = `${activeIdx} / ${totalSlides}`;
                scrollTicking = false;
            });
        }, { passive: true });
    }

    // ==========================================
    // 2. FAVORITE (WISHLIST) SYSTEM
    // ==========================================
    const currentHotelId = @json((string)($hotelId ?? 'htl_' . Str::slug($hotelName)));
    const currentHotelData = {
        id: currentHotelId,
        name: @json($hotelName),
        rating: @json($rating),
        address: @json($address),
        image: @json($mainImg),
        url: window.location.href,
        savedAt: new Date().toISOString()
    };

    function getHotelFavorites() {
        try {
            return JSON.parse(localStorage.getItem('flyvio_hotel_favorites') || '[]');
        } catch(e) {
            return [];
        }
    }

    function isHotelFavorited(id) {
        const favs = getHotelFavorites();
        return favs.some(item => item.id === id);
    }

    function initFavoriteState() {
        const favBtn = document.getElementById('feFavBtn');
        const favIcon = document.getElementById('feFavIcon');
        if (!favBtn || !favIcon) return;

        if (isHotelFavorited(currentHotelId)) {
            favBtn.classList.add('active-fav');
            favIcon.className = 'fas fa-heart';
            favBtn.setAttribute('title', @json(__('Remove from Wishlist')));
        } else {
            favBtn.classList.remove('active-fav');
            favIcon.className = 'far fa-heart';
            favBtn.setAttribute('title', @json(__('Add to Wishlist')));
        }
    }

    function toggleHotelWishlist() {
        let favs = getHotelFavorites();
        const favBtn = document.getElementById('feFavBtn');
        const favIcon = document.getElementById('feFavIcon');
        const index = favs.findIndex(item => item.id === currentHotelId);

        if (index > -1) {
            favs.splice(index, 1);
            localStorage.setItem('flyvio_hotel_favorites', JSON.stringify(favs));
            favBtn.classList.remove('active-fav');
            favIcon.className = 'far fa-heart';
            favBtn.setAttribute('title', @json(__('Add to Wishlist')));
            showHotelToast(@json(__('Removed from favorites')), 'fas fa-trash-alt', '#f59e0b');
        } else {
            favs.unshift(currentHotelData);
            localStorage.setItem('flyvio_hotel_favorites', JSON.stringify(favs));
            favBtn.classList.add('active-fav');
            favIcon.className = 'fas fa-heart';
            favBtn.setAttribute('title', @json(__('Remove from Wishlist')));
            showHotelToast(@json(__('Added to favorites!')), 'fas fa-heart', '#ef4444');
        }

        window.dispatchEvent(new CustomEvent('hotelFavoritesChanged', { detail: { favorites: favs } }));
    }

    // ==========================================
    // 3. SHARE SYSTEM (Native Share + Bottom Sheet Fallback)
    // ==========================================
    function closeShareModal() {
        const dropdown = document.getElementById('feShareDropdown');
        const backdrop = document.getElementById('feShareBackdrop');
        if (dropdown) dropdown.style.display = 'none';
        if (backdrop) backdrop.style.display = 'none';
    }

    function toggleShareModal() {
        const dropdown = document.getElementById('feShareDropdown');
        const backdrop = document.getElementById('feShareBackdrop');
        if (!dropdown) return;

        if (navigator.share && window.innerWidth <= 768) {
            navigator.share({
                title: @json($hotelName),
                text: `${@json($hotelName)} - ${@json($address)} | Flyvio`,
                url: window.location.href
            }).catch(() => {});
            return;
        }

        const isOpen = dropdown.style.display === 'block';
        dropdown.style.display = isOpen ? 'none' : 'block';
        if (backdrop) {
            backdrop.style.display = (!isOpen && window.innerWidth <= 768) ? 'block' : 'none';
        }
    }

    document.addEventListener('click', (e) => {
        const shareBtn = document.getElementById('feShareBtn');
        const dropdown = document.getElementById('feShareDropdown');
        if (!shareBtn || !dropdown) return;
        if (!shareBtn.contains(e.target) && !dropdown.contains(e.target)) {
            closeShareModal();
        }
    });

    function shareVia(platform) {
        const url = encodeURIComponent(window.location.href);
        const title = encodeURIComponent(`${@json($hotelName)} - ${@json($address)} | Flyvio`);
        let shareUrl = '';

        switch(platform) {
            case 'whatsapp':
                shareUrl = `https://api.whatsapp.com/send?text=${title}%20${url}`;
                break;
            case 'twitter':
                shareUrl = `https://twitter.com/intent/tweet?text=${title}&url=${url}`;
                break;
            case 'facebook':
                shareUrl = `https://www.facebook.com/sharer/sharer.php?u=${url}`;
                break;
            case 'telegram':
                shareUrl = `https://t.me/share/url?url=${url}&text=${title}`;
                break;
        }

        if (shareUrl) {
            window.open(shareUrl, '_blank', 'width=600,height=500,scrollbars=yes');
            closeShareModal();
        }
    }

    function copyHotelLink() {
        const url = window.location.href;
        navigator.clipboard.writeText(url).then(() => {
            const linkText = document.getElementById('copyLinkText');
            if (linkText) {
                linkText.innerText = @json(__('Link Copied!'));
                setTimeout(() => {
                    linkText.innerText = @json(__('Copy Link'));
                }, 2500);
            }
            showHotelToast(@json(__('Link copied to clipboard!')), 'fas fa-check-circle', '#22c55e');
            closeShareModal();
        }).catch(() => {
            showHotelToast(@json(__('Unable to copy link')), 'fas fa-exclamation-triangle', '#f59e0b');
        });
    }

    // ==========================================
    // 4. TOAST NOTIFICATION UTILITY
    // ==========================================
    let toastTimeout = null;
    function showHotelToast(msg, icon = 'fas fa-check-circle', iconColor = '#22c55e') {
        const toast = document.getElementById('feHotelToast');
        const toastMsg = document.getElementById('feToastMsg');
        const toastIcon = document.getElementById('feToastIcon');
        if (!toast || !toastMsg) return;

        toastMsg.innerText = msg;
        if (toastIcon) {
            toastIcon.className = icon;
            toastIcon.style.color = iconColor;
        }

        toast.style.display = 'flex';
        clearTimeout(toastTimeout);
        toastTimeout = setTimeout(() => {
            toast.style.display = 'none';
        }, 3200);
    }

    // ==========================================
    // 5. MOBILE UX: Read More, Amenities Toggle, Quick Tabs, Sticky CTA
    // ==========================================
    document.addEventListener('DOMContentLoaded', () => {
        initFavoriteState();

        const isAr = @json($locale === 'ar');

        // Collapsible description on mobile
        const descBody = document.getElementById('hdDescBody');
        const descToggle = document.getElementById('hdDescToggle');
        if (descBody && descToggle) {
            const checkDescClamp = () => {
                if (window.innerWidth > 768) {
                    descBody.classList.remove('is-clamped');
                    descToggle.style.display = 'none';
                    return;
                }
                if (descToggle.getAttribute('aria-expanded') === 'true') return;
                descBody.classList.remove('is-clamped');
                const fullHeight = descBody.scrollHeight;
                descBody.classList.add('is-clamped');
                const clampedHeight = descBody.clientHeight;
                if (fullHeight > clampedHeight + 12) {
                    descToggle.style.display = 'inline-flex';
                } else {
                    descBody.classList.remove('is-clamped');
                    descToggle.style.display = 'none';
                }
            };
            descToggle.addEventListener('click', () => {
                const expanded = descToggle.getAttribute('aria-expanded') === 'true';
                descToggle.setAttribute('aria-expanded', String(!expanded));
                descBody.classList.toggle('is-clamped', expanded);
                const label = descToggle.querySelector('.hd-expand-label');
                if (label) {
                    label.innerText = expanded
                        ? (isAr ? 'اقرأ المزيد' : @json(__('Read More')))
                        : (isAr ? 'عرض أقل' : @json(__('Show Less')));
                }
            });
            checkDescClamp();
            window.addEventListener('resize', checkDescClamp);
        }

        // Expand/collapse extra amenities on mobile
        const amenitiesGrid = document.getElementById('hdAmenitiesGrid');
        const amenitiesToggle = document.getElementById('hdAmenitiesToggle');
        if (amenitiesGrid && amenitiesToggle) {
            const extraCount = amenitiesToggle.dataset.extraCount || '';
            amenitiesToggle.addEventListener('click', () => {
                const expanded = amenitiesToggle.getAttribute('aria-expanded') === 'true';
                amenitiesToggle.setAttribute('aria-expanded', String(!expanded));
                amenitiesGrid.classList.toggle('is-expanded', !expanded);
                const label = amenitiesToggle.querySelector('.hd-expand-label');
                if (label) {
                    label.innerText = expanded
                        ? (isAr ? `عرض جميع المرافق (+${extraCount})` : `Show all amenities (+${extraCount})`)
                        : (isAr ? 'عرض أقل' : @json(__('Show Less')));
                }
            });
        }

        // Smooth jump & active state for quick tabs
        const quickTabs = document.querySelectorAll('.hd-quick-tab');
        quickTabs.forEach(tab => {
            tab.addEventListener('click', (e) => {
                const targetId = tab.dataset.section;
                const targetEl = targetId ? document.getElementById(targetId) : null;
                if (targetEl) {
                    e.preventDefault();
                    targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    quickTabs.forEach(t => t.classList.remove('is-active'));
                    tab.classList.add('is-active');
                }
            });
        });

        // Auto-hide mobile sticky CTA bar when rooms section is in view + update active quick tab
        const roomsSection = document.getElementById('rooms-section');
        const mobileCtaBar = document.getElementById('hdMobileCtaBar');
        if ('IntersectionObserver' in window) {
            if (roomsSection && mobileCtaBar) {
                const ctaObserver = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        mobileCtaBar.classList.toggle('is-hidden', entry.isIntersecting);
                    });
                }, { threshold: 0.12 });
                ctaObserver.observe(roomsSection);
            }

            const sectionEls = ['about-section', 'amenities-section', 'rooms-section']
                .map(id => document.getElementById(id))
                .filter(Boolean);
            if (sectionEls.length && quickTabs.length) {
                const tabObserver = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            const id = entry.target.id;
                            quickTabs.forEach(t => t.classList.toggle('is-active', t.dataset.section === id));
                        }
                    });
                }, { rootMargin: '-30% 0px -55% 0px', threshold: 0.01 });
                sectionEls.forEach(el => tabObserver.observe(el));
            }
        }
    });
</script>
@endpush
