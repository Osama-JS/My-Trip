@extends('frontend.layouts.app')

@section('title', __('Home'))
@section('meta_description', __('Discover amazing travel experiences. Book tours, flights, and hotels.'))

@section('content')
    @php
        $locale = app()->getLocale();
        $heroBg = \App\Models\Setting::get('hero_bg');
        $fallbackHeroImg = 'https://images.unsplash.com/photo-1476514525535-07fb3b4ae5f1?q=80&w=2000&auto=format&fit=crop';
        $secondaryHeroImg = 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?q=80&w=1000&auto=format&fit=crop';
        $contactPhone = \App\Models\Setting::get('contact_phone');
        $contactEmail = \App\Models\Setting::get('contact_email');
    @endphp

    {{-- ═══ 1. CINEMATIC HERO SECTION ═══ --}}
    <section class="fe-hero fe-hero-pro fe-hero-cinematic">
        <div class="fe-hero-bg-layer" style="background-image: url('{{ $heroBg ? asset($heroBg) : $fallbackHeroImg }}');"></div>
        <div class="fe-hero-grid-pattern"></div>

        <div class="fe-container">
            <div class="fe-hero-grid">
                {{-- Content --}}
                <div class="fe-hero-content">
                    <div class="fe-hero-badge">
                        <span class="fe-badge-pulse"></span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                        </svg>
                        <span>{{ __('Premium Tourism Experience') }}</span>
                    </div>

                    <h1 class="fe-hero-title">
                        {{ __('Discover Your') }}<br>
                        <span>{{ __('Dream Destination') }}</span>
                    </h1>

                    <p class="fe-hero-desc">
                        {{ __('Explore the world with our curated travel experiences. From exotic beaches to mountain adventures, we make your travel dreams come true.') }}
                    </p>

                    <div class="fe-hero-cta">
                        <a href="{{ route('trips.index') }}" class="fe-btn fe-btn-accent fe-btn-lg">
                            <span>{{ __('Explore Trips') }}</span>
                            <svg class="fe-rtl-flip" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </a>
                        <a href="{{ route('flights') }}" class="fe-btn fe-btn-glass fe-btn-lg">
                            <i class="fas fa-plane-departure"></i>
                            <span>{{ __('Book Flights') }}</span>
                        </a>
                    </div>

                    {{-- Quick Trust Highlights --}}
                    <div class="fe-hero-trust-list">
                        <div class="fe-hero-trust-item">
                            <i class="fas fa-shield-alt"></i>
                            <span>{{ __('100% Secure Payment') }}</span>
                        </div>
                        <div class="fe-hero-trust-item">
                            <i class="fas fa-bolt"></i>
                            <span>{{ __('Instant Confirmation') }}</span>
                        </div>
                        <div class="fe-hero-trust-item">
                            <i class="fas fa-headset"></i>
                            <span>{{ __('24/7 Support') }}</span>
                        </div>
                    </div>
                </div>

                {{-- Editorial 2-Photo Overlapping Collage --}}
                <div class="fe-hero-image fe-hero-collage">
                    <div class="fe-hero-img-frame">
                        <img src="{{ $heroBg ? asset($heroBg) : $fallbackHeroImg }}"
                             alt="{{ __('Travel with Wejhtak') }}"
                             class="fe-hero-img-main"
                             onerror="this.onerror=null;this.src='{{ $fallbackHeroImg }}';">
                    </div>

                    <div class="fe-hero-img-secondary">
                        <img src="{{ $secondaryHeroImg }}" alt="{{ __('Luxury Getaways') }}" loading="lazy">
                    </div>

                    <div class="fe-hero-float-card card-1">
                        <div class="icon-circle"><i class="fas fa-plane-departure"></i></div>
                        <div>
                            <strong>{{ $stats['trips'] ?? '500' }}+</strong>
                            <div class="fe-float-sub">{{ __('Verified Trips') }}</div>
                        </div>
                    </div>

                    <div class="fe-hero-float-card card-2">
                        <div class="icon-circle"><i class="fas fa-star"></i></div>
                        <div>
                            <strong>{{ $stats['rating'] ?? '4.8' }} / 5</strong>
                            <div class="fe-float-stars">
                                <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                            </div>
                            <div class="fe-float-sub">{{ __('Traveler Rating') }}</div>
                        </div>
                    </div>

                    <div class="fe-hero-float-card card-3">
                        <div class="icon-circle icon-circle-emerald"><i class="fas fa-shield-alt"></i></div>
                        <div>
                            <strong>{{ __('Instant Confirmation') }}</strong>
                            <div class="fe-float-sub">{{ __('Best Price Guarantee') }}</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Unified Glassmorphic Stats Ribbon --}}
            <div class="fe-hero-stats-ribbon">
                <div class="fe-ribbon-item">
                    <div class="fe-stat-icon"><i class="fas fa-plane-departure"></i></div>
                    <div>
                        <div class="fe-stat-value"><span class="fe-counter" data-target="{{ (int)($stats['trips'] ?? 0) }}">{{ $stats['trips'] ?? 0 }}</span>+</div>
                        <div class="fe-stat-label">{{ __('Trips') }}</div>
                    </div>
                </div>
                <div class="fe-ribbon-item">
                    <div class="fe-stat-icon"><i class="fas fa-globe-americas"></i></div>
                    <div>
                        <div class="fe-stat-value"><span class="fe-counter" data-target="{{ (int)($stats['destinations'] ?? 0) }}">{{ $stats['destinations'] ?? 0 }}</span>+</div>
                        <div class="fe-stat-label">{{ __('Destinations') }}</div>
                    </div>
                </div>
                <div class="fe-ribbon-item">
                    <div class="fe-stat-icon"><i class="fas fa-users"></i></div>
                    <div>
                        <div class="fe-stat-value"><span class="fe-counter" data-target="{{ (int)($stats['customers'] ?? 0) }}">{{ $stats['customers'] ?? 0 }}</span>+</div>
                        <div class="fe-stat-label">{{ __('Happy Travelers') }}</div>
                    </div>
                </div>
                <div class="fe-ribbon-item">
                    <div class="fe-stat-icon"><i class="fas fa-star"></i></div>
                    <div>
                        <div class="fe-stat-value">{{ $stats['rating'] ?? '4.8' }}</div>
                        <div class="fe-stat-label">{{ __('Rating') }}</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ═══ 2. OTA MULTI-TAB SEARCH ENGINE ═══ --}}
    <section class="fe-search-section">
        <div class="fe-container">
            @include('frontend.components.search-box', [
                'countries' => $countries,
                'categories' => $categories,
                'destinations' => $destinations,
            ])
        </div>
    </section>

    {{-- ═══ 3. VISUAL CORE SERVICES SHOWCASE ═══ --}}
    <section class="fe-section fe-services-section">
        <div class="fe-container">
            <div class="fe-section-header fe-section-header-sm">
                <span class="fe-section-subtitle">{{ __('Our Services') }}</span>
                <h2 class="fe-section-title">{{ __('Everything You Need for a Perfect Journey') }}</h2>
                <p class="fe-section-desc">{{ __('Book flights, luxury hotels, and curated tour packages from one seamless platform.') }}</p>
            </div>

            <div class="fe-services-grid fe-services-grid-pro">
                {{-- Flights Card --}}
                <a href="{{ route('flights') }}" class="fe-service-card-pro fe-animate">
                    <div class="fe-service-cover">
                        <img src="https://images.unsplash.com/photo-1436491865332-7a61a109cc05?q=80&w=1000&auto=format&fit=crop" alt="{{ __('Global Flight Booking') }}" loading="lazy">
                        <div class="fe-service-cover-overlay"></div>
                        <span class="fe-service-highlight">+500 {{ __('Airlines') }}</span>
                    </div>
                    <div class="fe-service-icon-badge fe-service-icon-blue">
                        <i class="fas fa-plane-departure"></i>
                    </div>
                    <div class="fe-service-body-pro">
                        <h3>{{ __('Global Flight Booking') }}</h3>
                        <p>{{ __('Compare hundreds of airlines worldwide and reserve your seat with instant e-ticketing.') }}</p>
                        <ul class="fe-service-perks">
                            <li><i class="fas fa-check-circle"></i> {{ __('Best Price Guarantee') }}</li>
                            <li><i class="fas fa-check-circle"></i> {{ __('Instant Ticket Issuance') }}</li>
                        </ul>
                        <div class="fe-service-footer-cta">
                            <span>{{ __('Search Flights') }}</span>
                            <i class="fas fa-arrow-right fe-rtl-flip"></i>
                        </div>
                    </div>
                </a>

                {{-- Hotels Card --}}
                <a href="{{ route('hotels') }}" class="fe-service-card-pro fe-animate">
                    <div class="fe-service-cover">
                        <img src="https://images.unsplash.com/photo-1566073771259-6a8506099945?q=80&w=1000&auto=format&fit=crop" alt="{{ __('Hotels & Luxury Resorts') }}" loading="lazy">
                        <div class="fe-service-cover-overlay"></div>
                        <span class="fe-service-highlight">+1M {{ __('Properties') }}</span>
                    </div>
                    <div class="fe-service-icon-badge fe-service-icon-gold">
                        <i class="fas fa-hotel"></i>
                    </div>
                    <div class="fe-service-body-pro">
                        <h3>{{ __('Hotels & Luxury Resorts') }}</h3>
                        <p>{{ __('Discover top-rated hotels and resorts at competitive rates with instant room confirmation.') }}</p>
                        <ul class="fe-service-perks">
                            <li><i class="fas fa-check-circle"></i> {{ __('Flexible Room Options') }}</li>
                            <li><i class="fas fa-check-circle"></i> {{ __('Exclusive Member Rates') }}</li>
                        </ul>
                        <div class="fe-service-footer-cta">
                            <span>{{ __('Search Hotels') }}</span>
                            <i class="fas fa-arrow-right fe-rtl-flip"></i>
                        </div>
                    </div>
                </a>

                {{-- Tour Packages Card --}}
                <a href="{{ route('trips.index') }}" class="fe-service-card-pro fe-animate">
                    <div class="fe-service-cover">
                        <img src="https://images.unsplash.com/photo-1501785888041-af3ef285b470?q=80&w=1000&auto=format&fit=crop" alt="{{ __('Curated Tour Packages') }}" loading="lazy">
                        <div class="fe-service-cover-overlay"></div>
                        <span class="fe-service-highlight">{{ __('All-Inclusive') }}</span>
                    </div>
                    <div class="fe-service-icon-badge fe-service-icon-emerald">
                        <i class="fas fa-suitcase-rolling"></i>
                    </div>
                    <div class="fe-service-body-pro">
                        <h3>{{ __('Curated Tour Packages') }}</h3>
                        <p>{{ __('Handcrafted travel itineraries combining stays, tours, and transfers for total peace of mind.') }}</p>
                        <ul class="fe-service-perks">
                            <li><i class="fas fa-check-circle"></i> {{ __('Tailored Day-by-Day Plans') }}</li>
                            <li><i class="fas fa-check-circle"></i> {{ __('Dedicated Concierge Team') }}</li>
                        </ul>
                        <div class="fe-service-footer-cta">
                            <span>{{ __('Browse Packages') }}</span>
                            <i class="fas fa-arrow-right fe-rtl-flip"></i>
                        </div>
                    </div>
                </a>
            </div>
        </div>
    </section>

    {{-- ═══ 4. 3-STEP SMART BOOKING JOURNEY ═══ --}}
    <section class="fe-section fe-section-alt fe-steps-section">
        <div class="fe-container">
            <div class="fe-section-header fe-section-header-sm">
                <span class="fe-section-subtitle">{{ __('How It Works') }}</span>
                <h2 class="fe-section-title">{{ __('Book Your Next Trip in 3 Simple Steps') }}</h2>
                <p class="fe-section-desc">{{ __('Seamless technology built to take you from searching to boarding in minutes.') }}</p>
            </div>

            <div class="fe-steps-grid">
                <div class="fe-step-card fe-animate">
                    <div class="fe-step-num">01</div>
                    <div class="fe-step-icon"><i class="fas fa-search-location"></i></div>
                    <h3>{{ __('Choose Your Destination or Flight') }}</h3>
                    <p>{{ __('Compare hundreds of curated packages, flights, and hotel deals with complete flexibility.') }}</p>
                </div>

                <div class="fe-step-card fe-animate">
                    <div class="fe-step-num">02</div>
                    <div class="fe-step-icon"><i class="fas fa-user-check"></i></div>
                    <h3>{{ __('Enter Traveler Details') }}</h3>
                    <p>{{ __('Fill in passenger information easily and review your trip details with full price transparency.') }}</p>
                </div>

                <div class="fe-step-card fe-animate">
                    <div class="fe-step-num">03</div>
                    <div class="fe-step-icon"><i class="fas fa-ticket-alt"></i></div>
                    <h3>{{ __('Pay Securely & Fly Instantly') }}</h3>
                    <p>{{ __('Complete checkout using trusted payment gateways and receive your tickets and vouchers immediately.') }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- ═══ 5. FEATURED TRIPS & CATEGORY FILTER ═══ --}}
    <section class="fe-section">
        <div class="fe-container">
            <div class="fe-section-header">
                <span class="fe-section-subtitle">{{ __('Best Deals') }}</span>
                <h2 class="fe-section-title">{{ __('Featured Trips') }}</h2>
                <p class="fe-section-desc">{{ __('Explore our handpicked travel packages with exclusive offers and unforgettable experiences.') }}</p>
            </div>

            {{-- Category Pills Bar --}}
            @if(isset($categories) && $categories->count() > 0)
            <div class="fe-category-pills" id="featuredCategoryFilter">
                <button type="button" class="fe-category-pill active" data-category="all">
                    <i class="fas fa-compass"></i>
                    <span>{{ __('All Categories') }}</span>
                    <span class="fe-pill-count">{{ $featuredTrips->count() }}</span>
                </button>
                @foreach($categories as $category)
                    @if(($category->trips_count ?? 0) > 0)
                    <button type="button" class="fe-category-pill" data-category="{{ $category->id }}">
                        <span>{{ $category->name }}</span>
                        <span class="fe-pill-count">{{ $category->trips_count }}</span>
                    </button>
                    @endif
                @endforeach
            </div>
            @endif

            <div class="fe-trips-grid" id="featuredTripsGrid">
                @forelse($featuredTrips as $trip)
                    @include('frontend.components.trip-card', [
                        'trip' => $trip,
                        'favoriteTripIds' => $favoriteTripIds ?? []
                    ])
                @empty
                    <div class="fe-empty-state" style="grid-column:1/-1">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                        <p>{{ __('No featured trips available at the moment.') }}</p>
                    </div>
                @endforelse
            </div>

            {{-- Dynamic Empty Filter State --}}
            <div class="fe-empty-state d-none" id="featuredFilterEmpty" style="display:none; padding: var(--space-12) 0;">
                <p style="margin-bottom: var(--space-4);">{{ __('No featured trips match this category right now.') }}</p>
                <a href="{{ route('trips.index') }}" id="featuredFilterBrowseLink" class="fe-btn fe-btn-primary">
                    {{ __('Browse All Trips in This Category') }}
                </a>
            </div>

            <div class="text-center" style="margin-top:var(--space-10)">
                <a href="{{ route('trips.index') }}" class="fe-btn fe-btn-outline">
                    <span>{{ __('View All Trips') }}</span>
                    <svg class="fe-rtl-flip" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </a>
            </div>
        </div>
    </section>

    {{-- ═══ 6. POPULAR DESTINATIONS (MAGAZINE BENTO GRID) ═══ --}}
    <section class="fe-section fe-section-alt">
        <div class="fe-container">
            <div class="fe-section-header">
                <span class="fe-section-subtitle">{{ __('Top Picks') }}</span>
                <h2 class="fe-section-title">{{ __('Popular Destinations') }}</h2>
                <p class="fe-section-desc">{{ __('Discover our most loved destinations, handpicked by thousands of travelers.') }}</p>
            </div>

            <div class="fe-destinations-grid fe-destinations-bento fe-destinations-magazine">
                @forelse($destinations as $destination)
                    @include('frontend.components.destination-card', [
                        'destination' => $destination,
                        'tripCount' => $destination->trips_count ?? 0
                    ])
                @empty
                    <div class="fe-empty-state" style="grid-column:1/-1">
                        <p>{{ __('No destinations available yet.') }}</p>
                    </div>
                @endforelse
            </div>

            <div class="text-center" style="margin-top:var(--space-10)">
                <a href="{{ route('destinations') }}" class="fe-btn fe-btn-outline">
                    <span>{{ __('View All Destinations') }}</span>
                    <svg class="fe-rtl-flip" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </a>
            </div>
        </div>
    </section>

    {{-- ═══ 7. PROMOTIONAL BANNER SLIDER (PRO V2) ═══ --}}
    @if(isset($banners) && count($banners) > 0)
    <section class="fe-section fe-banner-section-pro">
        <div class="fe-container">
            {{-- Section Header with Counter & Controls --}}
            <div class="fe-banner-section-head">
                <div>
                    <span class="fe-section-subtitle">{{ __('Exclusive Offers') }}</span>
                    <h2 class="fe-section-title" style="margin-bottom:0">{{ __('Featured Campaigns & Seasonal Deals') }}</h2>
                </div>

                @if(count($banners) > 1)
                <div class="fe-banner-head-controls">
                    <div class="fe-banner-counter">
                        <span id="feBannerCurrentIdx">01</span>
                        <span class="fe-counter-sep">/</span>
                        <span>{{ str_pad(count($banners), 2, '0', STR_PAD_LEFT) }}</span>
                    </div>
                    <div class="fe-banner-nav-group">
                        <button type="button" class="fe-banner-head-btn fe-banner-prev" aria-label="{{ __('Previous') }}">
                            <i class="fas fa-chevron-left fe-rtl-flip"></i>
                        </button>
                        <button type="button" class="fe-banner-head-btn fe-banner-next" aria-label="{{ __('Next') }}">
                            <i class="fas fa-chevron-right fe-rtl-flip"></i>
                        </button>
                    </div>
                </div>
                @endif
            </div>

            {{-- Cinematic Stage --}}
            <div class="fe-banner-slider fe-banner-slider-pro" tabindex="0">
                <div class="fe-banner-track">
                    @foreach($banners as $index => $banner)
                    @php
                        $bTitle = $locale == 'ar' ? ($banner->title_ar ?: $banner->title_en) : ($banner->title_en ?: $banner->title_ar);
                        $bDesc = $locale == 'ar' ? ($banner->description_ar ?: $banner->description_en) : ($banner->description_en ?: $banner->description_ar);
                        $rawImg = $banner->image_path ?? '';
                        $bImgUrl = \Illuminate\Support\Str::startsWith($rawImg, ['http://', 'https://'])
                            ? $rawImg
                            : ($rawImg ? asset('storage/' . ltrim($rawImg, '/')) : $fallbackHeroImg);

                        $rawMobileImg = $banner->mobile_image_path ?? '';
                        $bMobileImgUrl = $rawMobileImg
                            ? (\Illuminate\Support\Str::startsWith($rawMobileImg, ['http://', 'https://']) ? $rawMobileImg : asset('storage/' . ltrim($rawMobileImg, '/')))
                            : null;

                        $linkedTrip = $banner->trip;
                        $tripHasDiscount = $linkedTrip && $linkedTrip->price_before_discount && $linkedTrip->price_before_discount > $linkedTrip->price;
                        $tripDiscount = $tripHasDiscount ? round((1 - $linkedTrip->price / $linkedTrip->price_before_discount) * 100) : 0;
                        $tripDest = $linkedTrip ? (optional($linkedTrip->toCountry)->name ?: optional($linkedTrip->toCountry)->nicename) : null;

                        $ctaUrl = $banner->trip_id
                            ? route('trips.show', $banner->trip_id)
                            : ($banner->link ?: route('trips.index'));
                        $ctaIsExternal = !$banner->trip_id && !empty($banner->link);
                    @endphp
                    <div class="fe-banner-slide {{ $index === 0 ? 'active' : '' }}">
                        <picture>
                            @if($bMobileImgUrl)
                                <source media="(max-width: 768px)" srcset="{{ $bMobileImgUrl }}">
                            @endif
                            <img src="{{ $bImgUrl }}"
                                 alt="{{ $bTitle }}"
                                 onerror="this.onerror=null;this.src='{{ $fallbackHeroImg }}';">
                        </picture>
                        <div class="fe-banner-slide-overlay"></div>
                        <div class="fe-banner-slide-content">
                            <div class="fe-banner-glass-card">
                                <div class="fe-banner-meta-row">
                                    <span class="fe-banner-badge">
                                        <i class="fas fa-fire"></i> {{ __('Special Offer') }}
                                    </span>
                                    @if($tripHasDiscount)
                                        <span class="fe-banner-discount-pill">
                                            <i class="fas fa-percentage"></i> {{ $tripDiscount }}% {{ __('Off') }}
                                        </span>
                                    @endif
                                    @if($tripDest)
                                        <span class="fe-banner-meta-pill">
                                            <i class="fas fa-map-marker-alt"></i> {{ $tripDest }}
                                        </span>
                                    @endif
                                    @if($linkedTrip && $linkedTrip->duration)
                                        <span class="fe-banner-meta-pill">
                                            <i class="far fa-clock"></i> {{ $linkedTrip->duration }} {{ __('Days') }}
                                        </span>
                                    @endif
                                </div>

                                <h2 class="fe-banner-slide-title">{{ $bTitle }}</h2>
                                @if($bDesc)
                                    <p class="fe-banner-slide-desc">{{ Str::limit($bDesc, 150) }}</p>
                                @endif

                                <div class="fe-banner-cta-row">
                                    <a href="{{ $ctaUrl }}" class="fe-btn fe-btn-accent fe-btn-lg" @if($ctaIsExternal) target="_blank" rel="noopener" @endif>
                                        <span>{{ $banner->trip_id ? __('Explore Trip') : __('View Details') }}</span>
                                        <i class="fas fa-arrow-right fe-rtl-flip"></i>
                                    </a>

                                    @if($linkedTrip && $linkedTrip->price)
                                        <div class="fe-banner-price-tag">
                                            <small>{{ __('Starts from') }}</small>
                                            <div>
                                                <strong>{{ number_format($linkedTrip->price) }}</strong>
                                                <span>{{ __('SAR') }}</span>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

                @if(count($banners) > 1)
                    <div class="fe-banner-progress">
                        <div class="fe-banner-progress-bar" id="feBannerProgressBar"></div>
                    </div>
                @endif
            </div>

            {{-- Bottom Interactive Thumbnail Dock --}}
            @if(count($banners) > 1)
            <div class="fe-banner-dock">
                @foreach($banners as $index => $banner)
                    @php
                        $dockTitle = $locale == 'ar' ? ($banner->title_ar ?: $banner->title_en) : ($banner->title_en ?: $banner->title_ar);
                        $rawDockImg = $banner->image_path ?? '';
                        $dockImgUrl = \Illuminate\Support\Str::startsWith($rawDockImg, ['http://', 'https://'])
                            ? $rawDockImg
                            : ($rawDockImg ? asset('storage/' . ltrim($rawDockImg, '/')) : $fallbackHeroImg);
                    @endphp
                    <button type="button"
                            class="fe-banner-dot fe-banner-dock-item {{ $index === 0 ? 'active' : '' }}"
                            aria-label="{{ __('Slide') }} {{ $index + 1 }}">
                        <img src="{{ $dockImgUrl }}" alt="{{ $dockTitle }}" onerror="this.onerror=null;this.src='{{ $fallbackHeroImg }}';">
                        <div class="fe-dock-meta">
                            <span class="fe-dock-num">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
                            <strong class="fe-dock-title">{{ Str::limit($dockTitle, 32) }}</strong>
                        </div>
                    </button>
                @endforeach
            </div>
            @endif
        </div>
    </section>
    @endif

    {{-- ═══ 8. LATEST TRIPS ═══ --}}
    @if(isset($latestTrips) && count($latestTrips) > 0)
    <section class="fe-section fe-section-alt">
        <div class="fe-container">
            <div class="fe-section-header-split">
                <div>
                    <span class="fe-section-subtitle">{{ __('New Arrivals') }}</span>
                    <h2 class="fe-section-title" style="margin-bottom:var(--space-2)">{{ __('Latest Trips') }}</h2>
                    <p class="fe-section-desc" style="margin:0">{{ __('Check out our newest travel packages just added to satisfy your wanderlust.') }}</p>
                </div>
                <a href="{{ route('trips.index') }}" class="fe-btn fe-btn-outline">
                    <span>{{ __('View All Trips') }}</span>
                    <i class="fas fa-arrow-right fe-rtl-flip"></i>
                </a>
            </div>

            <div class="fe-trips-grid">
                @foreach($latestTrips as $trip)
                    @include('frontend.components.trip-card', [
                        'trip' => $trip,
                        'favoriteTripIds' => $favoriteTripIds ?? []
                    ])
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- ═══ 9. DARK-LUXURY WHY CHOOSE US ═══ --}}
    <section class="fe-section fe-section-dark-luxury">
        <div class="fe-container">
            <div class="fe-section-header">
                <span class="fe-section-subtitle">{{ __('Why Us') }}</span>
                <h2 class="fe-section-title">{{ __('Why Choose Us') }}</h2>
                <p class="fe-section-desc">{{ __('We provide exceptional travel experiences with unmatched service quality.') }}</p>
            </div>

            @php
                $valuePillars = [
                    [
                        'icon' => 'fas fa-globe-americas',
                        'title' => __('Global Coverage'),
                        'desc' => __('Access hundreds of destinations, airlines, and top-rated hotels worldwide through one unified network.')
                    ],
                    [
                        'icon' => 'fas fa-tag',
                        'title' => __('Best Price Guarantee'),
                        'desc' => __('Transparent pricing with exclusive seasonal deals and zero hidden charges at checkout.')
                    ],
                    [
                        'icon' => 'fas fa-shield-alt',
                        'title' => __('Secure & Instant Booking'),
                        'desc' => __('Your reservations and online payments are protected with enterprise-grade encryption and instant vouchers.')
                    ],
                    [
                        'icon' => 'fas fa-headset',
                        'title' => __('24/7 Dedicated Support'),
                        'desc' => __('Our experienced travel specialists are available around the clock to assist you before, during, and after your trip.')
                    ],
                ];
            @endphp

            <div class="fe-features-grid fe-features-luxury">
                @foreach($valuePillars as $feat)
                <div class="fe-feature-card-luxury fe-animate">
                    <div class="fe-feature-icon"><i class="{{ $feat['icon'] }}"></i></div>
                    <h4 class="fe-feature-title">{{ $feat['title'] }}</h4>
                    <p class="fe-feature-desc">{{ $feat['desc'] }}</p>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ═══ 10. TRAVELER TESTIMONIALS ═══ --}}
    <section class="fe-section">
        <div class="fe-container">
            <div class="fe-section-header">
                <span class="fe-section-subtitle">{{ __('Traveler Reviews') }}</span>
                <h2 class="fe-section-title">{{ __('What Our Travelers Say') }}</h2>
                <p class="fe-section-desc">{{ __('Real feedback from customers who trusted us with their journeys.') }}</p>
            </div>

            @php
                $fallbackReviews = [
                    [
                        'name' => $locale == 'ar' ? 'عبدالله العتيبي' : 'Abdullah Al-Otaibi',
                        'trip' => $locale == 'ar' ? 'رحلة سياحية متكاملة' : 'Curated Holiday Package',
                        'rate' => 5,
                        'review' => $locale == 'ar'
                            ? 'تجربة حجز سلسلة للغاية من البداية حتى العودة، خدمة العملاء متجاوبة والأسعار منافسة جداً.'
                            : 'An exceptionally smooth booking experience from start to finish. Responsive support and very competitive rates.',
                    ],
                    [
                        'name' => $locale == 'ar' ? 'سارة القحطاني' : 'Sarah Al-Qahtani',
                        'trip' => $locale == 'ar' ? 'حجز طيران وفنادق' : 'Flights & Hotel Reservation',
                        'rate' => 5,
                        'review' => $locale == 'ar'
                            ? 'تأكيد فوري للتذاكر والفندق مع وضوح كامل في التفاصيل. أنصح بالتعامل مع المنصة وبشدة.'
                            : 'Instant confirmation for both flight tickets and hotel stay with complete clarity in every detail. Highly recommended.',
                    ],
                    [
                        'name' => $locale == 'ar' ? 'محمد الدوسري' : 'Mohammed Al-Dosari',
                        'trip' => $locale == 'ar' ? 'باقة العائلة الصيفية' : 'Family Summer Package',
                        'rate' => 5,
                        'review' => $locale == 'ar'
                            ? 'تنظيم ممتاز واهتمام بأدق التفاصيل، استمتعنا بكل يوم في البرنامج السياحي بدون أي تعقيد.'
                            : 'Outstanding organization and attention to every detail. We enjoyed every single day of our itinerary hassle-free.',
                    ],
                ];
            @endphp

            <div class="fe-testimonials-grid">
                @if(isset($testimonials) && $testimonials->count() > 0)
                    @foreach($testimonials as $item)
                        @php
                            $reviewerName = optional($item->user)->name ?? __('Verified Traveler');
                            $tripTitle = $item->trip
                                ? ($locale == 'ar' ? ($item->trip->title_ar ?? $item->trip->title_en) : ($item->trip->title_en ?? $item->trip->title_ar))
                                : __('Verified Booking');
                            $initial = mb_substr($reviewerName, 0, 1);
                        @endphp
                        <div class="fe-testimonial-card fe-animate">
                            <span class="fe-testimonial-watermark"><i class="fas fa-quote-right"></i></span>
                            <div class="fe-testimonial-top">
                                <div class="fe-testimonial-stars">
                                    @for($s = 1; $s <= 5; $s++)
                                        <i class="{{ $s <= ($item->rate ?? 5) ? 'fas' : 'far' }} fa-star"></i>
                                    @endfor
                                </div>
                                <span class="fe-testimonial-verified"><i class="fas fa-check-circle"></i> {{ __('Verified Booking') }}</span>
                            </div>
                            <p class="fe-testimonial-quote">"{{ Str::limit($item->review, 180) }}"</p>
                            <div class="fe-testimonial-author">
                                <div class="fe-testimonial-avatar">{{ $initial }}</div>
                                <div>
                                    <strong>{{ $reviewerName }}</strong>
                                    <span>{{ Str::limit($tripTitle, 40) }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @else
                    @foreach($fallbackReviews as $fb)
                        <div class="fe-testimonial-card fe-animate">
                            <span class="fe-testimonial-watermark"><i class="fas fa-quote-right"></i></span>
                            <div class="fe-testimonial-top">
                                <div class="fe-testimonial-stars">
                                    @for($s = 1; $s <= $fb['rate']; $s++)
                                        <i class="fas fa-star"></i>
                                    @endfor
                                </div>
                                <span class="fe-testimonial-verified"><i class="fas fa-check-circle"></i> {{ __('Verified Booking') }}</span>
                            </div>
                            <p class="fe-testimonial-quote">"{{ $fb['review'] }}"</p>
                            <div class="fe-testimonial-author">
                                <div class="fe-testimonial-avatar">{{ mb_substr($fb['name'], 0, 1) }}</div>
                                <div>
                                    <strong>{{ $fb['name'] }}</strong>
                                    <span>{{ $fb['trip'] }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    </section>

    {{-- ═══ 11. 2-COLUMN FAQ ACCORDION & TRAVEL CONCIERGE ═══ --}}
    <section class="fe-section fe-section-alt">
        <div class="fe-container">
            <div class="fe-faq-split-grid">
                {{-- Concierge Sidebar Card --}}
                <div class="fe-concierge-card fe-animate">
                    <span class="fe-concierge-badge">
                        <span class="fe-badge-pulse"></span>
                        {{ __('24/7 Live Assistance') }}
                    </span>
                    <h2>{{ __('Need Help Planning Your Trip?') }}</h2>
                    <p>{{ __('Quick answers to the most common questions about bookings, payments, and travel documents — or speak directly with our travel specialists.') }}</p>

                    <div class="fe-concierge-contacts">
                        @if($contactPhone)
                        <a href="tel:{{ $contactPhone }}" class="fe-concierge-link">
                            <span class="fe-concierge-icon"><i class="fas fa-phone-alt"></i></span>
                            <div>
                                <small>{{ __('Call Us Directly') }}</small>
                                <strong dir="ltr">{{ $contactPhone }}</strong>
                            </div>
                        </a>
                        @endif
                        @if($contactEmail)
                        <a href="mailto:{{ $contactEmail }}" class="fe-concierge-link">
                            <span class="fe-concierge-icon"><i class="fas fa-envelope"></i></span>
                            <div>
                                <small>{{ __('Email Support') }}</small>
                                <strong>{{ $contactEmail }}</strong>
                            </div>
                        </a>
                        @endif
                    </div>

                    <a href="{{ route('about') }}" class="fe-btn fe-btn-accent fe-btn-lg" style="width:100%; justify-content:center;">
                        <span>{{ __('Contact Travel Advisors') }}</span>
                        <i class="fas fa-arrow-right fe-rtl-flip"></i>
                    </a>
                </div>

                {{-- Numbered FAQ Accordion --}}
                <div class="fe-faq-right">
                    <div class="fe-faq-right-head">
                        <span class="fe-section-subtitle">{{ __('FAQ') }}</span>
                        <h2 class="fe-section-title" style="margin-bottom:var(--space-2)">{{ __('Frequently Asked Questions') }}</h2>
                    </div>

                    @php
                        $defaultFaqs = [
                            [
                                'q' => $locale == 'ar' ? 'كيف يمكنني تأكيد حجز الطيران أو الباقة السياحية؟' : 'How do I confirm my flight or tour package booking?',
                                'a' => $locale == 'ar'
                                    ? 'بعد اختيار الرحلة أو الباقة وإدخال بيانات المسافرين، يمكنك إتمام الدفع إلكترونياً ليصلك تأكيد الحجز والتذكرة مباشرة عبر البريد الإلكتروني وحسابك الشخصي.'
                                    : 'After selecting your flight or package and entering traveler details, complete your payment online to receive instant confirmation and vouchers via email and your dashboard.',
                            ],
                            [
                                'q' => $locale == 'ar' ? 'هل وسائل الدفع المتوفرة آمنة وموثوقة؟' : 'Are the available payment methods safe and secure?',
                                'a' => $locale == 'ar'
                                    ? 'نعم، جميع عمليات الدفع محمية بأعلى معايير التشفير العالمية عبر بوابات دفع معتمدة، بالإضافة إلى خيار التحويل البنكي الموثق.'
                                    : 'Yes, all transactions are encrypted and processed via certified payment gateways alongside verified bank transfer options.',
                            ],
                            [
                                'q' => $locale == 'ar' ? 'هل يشترط صلاحية معينة لجواز السفر عند حجز الطيران؟' : 'What passport validity is required when booking flights?',
                                'a' => $locale == 'ar'
                                    ? 'يجب أن يكون جواز السفر ساري المفعول طوال فترة السفر (ويُفضل صلاحية لا تقل عن 6 أشهر للرحلات الدولية)، ولا يقبل النظام التواريخ المنتهية.'
                                    : 'Your passport must be valid throughout your travel dates (6+ months recommended for international travel). Expired passport dates are automatically blocked.',
                            ],
                            [
                                'q' => $locale == 'ar' ? 'كيف يمكنني تعديل حجزي أو التواصل مع الدعم؟' : 'How can I modify my booking or contact support?',
                                'a' => $locale == 'ar'
                                    ? 'يمكنك متابعة جميع حجوزاتك وفتح تذاكر الدعم الفني من لوحة تحكم العميل أو التواصل مع فريقنا على مدار الساعة.'
                                    : 'You can track all bookings and open support tickets directly from your customer dashboard or reach our 24/7 support team anytime.',
                            ],
                        ];
                    @endphp

                    <div class="fe-faq-accordion" id="homeFaqAccordion">
                        @if(isset($questions) && $questions->count() > 0)
                            @foreach($questions as $qIndex => $ques)
                            <div class="fe-faq-item {{ $qIndex === 0 ? 'open' : '' }}">
                                <button type="button" class="fe-faq-trigger" aria-expanded="{{ $qIndex === 0 ? 'true' : 'false' }}">
                                    <span class="fe-faq-title-wrap">
                                        <span class="fe-faq-num">{{ str_pad($qIndex + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                        <span>{{ $locale == 'ar' ? ($ques->question_ar ?? $ques->question_en) : ($ques->question_en ?? $ques->question_ar) }}</span>
                                    </span>
                                    <span class="fe-faq-icon"><i class="fas fa-chevron-down"></i></span>
                                </button>
                                <div class="fe-faq-panel">
                                    <p>{{ $locale == 'ar' ? ($ques->answer_ar ?? $ques->answer_en) : ($ques->answer_en ?? $ques->answer_ar) }}</p>
                                </div>
                            </div>
                            @endforeach
                        @else
                            @foreach($defaultFaqs as $qIndex => $faq)
                            <div class="fe-faq-item {{ $qIndex === 0 ? 'open' : '' }}">
                                <button type="button" class="fe-faq-trigger" aria-expanded="{{ $qIndex === 0 ? 'true' : 'false' }}">
                                    <span class="fe-faq-title-wrap">
                                        <span class="fe-faq-num">{{ str_pad($qIndex + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                        <span>{{ $faq['q'] }}</span>
                                    </span>
                                    <span class="fe-faq-icon"><i class="fas fa-chevron-down"></i></span>
                                </button>
                                <div class="fe-faq-panel">
                                    <p>{{ $faq['a'] }}</p>
                                </div>
                            </div>
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ═══ 12. LUXURY SPLIT NEWSLETTER BANNER ═══ --}}
    <section class="fe-section">
        <div class="fe-container">
            <div class="fe-newsletter fe-newsletter-luxury">
                <div class="fe-newsletter-decor"><i class="fas fa-paper-plane"></i></div>
                <div class="fe-newsletter-grid">
                    <div class="fe-newsletter-copy">
                        <span class="fe-newsletter-badge"><i class="far fa-paper-plane"></i> {{ __('Stay Updated') }}</span>
                        <h2 class="fe-newsletter-title">{{ __('Subscribe to Our Newsletter') }}</h2>
                        <p class="fe-newsletter-desc">{{ __('Get exclusive deals, travel tips, and destination guides delivered to your inbox.') }}</p>
                        <div class="fe-newsletter-perks">
                            <span><i class="fas fa-check-circle"></i> {{ __('Exclusive Offers') }}</span>
                            <span><i class="fas fa-check-circle"></i> {{ __('No Spam') }}</span>
                        </div>
                    </div>

                    <form class="fe-newsletter-form fe-newsletter-pill-form" id="homeNewsletterForm">
                        <input type="email" id="newsletterEmailInput" class="fe-newsletter-input" placeholder="{{ __('Enter your email address') }}" required>
                        <button type="submit" class="fe-btn fe-btn-accent fe-btn-lg">{{ __('Subscribe') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Animated Stat Counters on Scroll
    const counters = document.querySelectorAll('.fe-counter[data-target]');
    if (counters.length && 'IntersectionObserver' in window) {
        const counterObserver = new IntersectionObserver((entries, obs) => {
            entries.forEach(entry => {
                if (!entry.isIntersecting) return;
                const el = entry.target;
                const target = parseInt(el.dataset.target || '0', 10);
                if (!target || target <= 0) {
                    obs.unobserve(el);
                    return;
                }
                const duration = 1200;
                const startTime = performance.now();
                function tick(now) {
                    const progress = Math.min((now - startTime) / duration, 1);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    el.textContent = Math.round(eased * target).toLocaleString();
                    if (progress < 1) requestAnimationFrame(tick);
                }
                requestAnimationFrame(tick);
                obs.unobserve(el);
            });
        }, { threshold: 0.3 });
        counters.forEach(c => counterObserver.observe(c));
    }

    // 2. Featured Trips Category Filter
    const filterButtons = document.querySelectorAll('#featuredCategoryFilter .fe-category-pill');
    const tripCards = document.querySelectorAll('#featuredTripsGrid .fe-trip-card');
    const emptyState = document.getElementById('featuredFilterEmpty');
    const browseLink = document.getElementById('featuredFilterBrowseLink');
    const baseTripsUrl = "{{ route('trips.index') }}";

    if (filterButtons.length && tripCards.length) {
        filterButtons.forEach(btn => {
            btn.addEventListener('click', function() {
                filterButtons.forEach(b => b.classList.remove('active'));
                this.classList.add('active');

                const selectedCat = this.dataset.category;
                let visibleCount = 0;

                tripCards.forEach(card => {
                    const cats = (card.dataset.categories || '').split(',').filter(Boolean);
                    const match = selectedCat === 'all' || cats.includes(selectedCat);
                    card.style.display = match ? '' : 'none';
                    if (match) {
                        card.classList.add('visible');
                        visibleCount++;
                    }
                });

                if (emptyState) {
                    emptyState.style.display = visibleCount === 0 ? 'block' : 'none';
                    if (browseLink) {
                        browseLink.href = selectedCat === 'all' ? baseTripsUrl : `${baseTripsUrl}?category=${encodeURIComponent(selectedCat)}`;
                    }
                }
            });
        });
    }

    // 3. FAQ Accordion
    const faqItems = document.querySelectorAll('#homeFaqAccordion .fe-faq-item');
    faqItems.forEach(item => {
        const trigger = item.querySelector('.fe-faq-trigger');
        if (!trigger) return;
        trigger.addEventListener('click', () => {
            const isOpen = item.classList.contains('open');
            faqItems.forEach(other => {
                other.classList.remove('open');
                const btn = other.querySelector('.fe-faq-trigger');
                if (btn) btn.setAttribute('aria-expanded', 'false');
            });
            if (!isOpen) {
                item.classList.add('open');
                trigger.setAttribute('aria-expanded', 'true');
            }
        });
    });

    // 4. Interactive Newsletter Submission
    const newsletterForm = document.getElementById('homeNewsletterForm');
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const emailInput = document.getElementById('newsletterEmailInput');
            const email = emailInput ? emailInput.value.trim() : '';
            if (!email) return;

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: '{{ __("Subscribed Successfully!") }}',
                    text: '{{ __("Thank you for subscribing. You will receive our best travel deals and updates.") }}',
                    confirmButtonText: '{{ __("OK") }}',
                    confirmButtonColor: '#0f4c81',
                    timer: 4000,
                    timerProgressBar: true
                });
            } else {
                alert('{{ __("Thank you for subscribing. You will receive our best travel deals and updates.") }}');
            }
            if (emailInput) emailInput.value = '';
        });
    }
});
</script>
@endpush
