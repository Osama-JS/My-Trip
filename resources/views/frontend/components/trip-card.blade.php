@php
    $locale = app()->getLocale();
    $title = $locale == 'ar' ? ($trip->title_ar ?? $trip->title_en) : ($trip->title_en ?? $trip->title_ar);
    $avgRating = $trip->rates->avg('rate') ?? 0;

    $fromCountry = optional($trip->fromCountry)->name ?: optional($trip->fromCountry)->nicename;
    $toCountry = optional($trip->toCountry)->name ?: optional($trip->toCountry)->nicename;
    $city = $locale == 'ar' ? optional($trip->toCity)->title_ar : optional($trip->toCity)->title_en;

    $hasDiscount = $trip->price_before_discount && $trip->price_before_discount > $trip->price;
    $discount = $hasDiscount ? round((1 - $trip->price / $trip->price_before_discount) * 100) : 0;

    $categoryIds = $trip->relationLoaded('categories') ? $trip->categories->pluck('id')->implode(',') : '';
    $firstCategory = $trip->relationLoaded('categories') ? $trip->categories->first() : null;
    $companyName = $trip->relationLoaded('company') ? optional($trip->company)->name : null;

    $isFavorited = isset($favoriteTripIds)
        ? in_array($trip->id, $favoriteTripIds)
        : (auth()->check() && auth()->user()->favorites()->where('trip_id', $trip->id)->exists());
@endphp

<article class="fe-trip-card fe-animate" data-categories="{{ $categoryIds }}">
    {{-- Image Container --}}
    <div class="fe-trip-card-image">
        <a href="{{ route('trips.show', $trip->id) }}">
            <img src="{{ $trip->image_url }}"
                 alt="{{ $title }}"
                 loading="lazy"
                 onerror="this.onerror=null;this.src='{{ asset('images/trip-placeholder.png') }}';">
        </a>
        <div class="fe-trip-card-img-gradient"></div>

        {{-- Badges --}}
        <div class="fe-trip-card-badges">
            @if($hasDiscount)
                <span class="fe-badge-discount">
                    <i class="fas fa-percentage"></i> {{ $discount }}% {{ __('Off') }}
                </span>
            @endif
            @if($trip->is_featured)
                <span class="fe-badge-featured">
                    <i class="fas fa-star"></i> {{ __('Featured') }}
                </span>
            @endif
        </div>

        {{-- Favorite --}}
        @auth
            <button type="button" class="fe-card-fav {{ $isFavorited ? 'active' : '' }}"
                    data-trip-id="{{ $trip->id }}"
                    onclick="event.preventDefault(); if(typeof toggleFavorite === 'function') toggleFavorite(this)"
                    title="{{ __('Add to Favorites') }}">
                <i class="{{ $isFavorited ? 'fas' : 'far' }} fa-heart"></i>
            </button>
        @else
            <a href="{{ route('login') }}" class="fe-card-fav" title="{{ __('Login to Favorite') }}">
                <i class="far fa-heart"></i>
            </a>
        @endauth

        {{-- Rating --}}
        @if($avgRating > 0)
            <div class="fe-card-rating">
                <i class="fas fa-star"></i>
                <span>{{ number_format($avgRating, 1) }}</span>
            </div>
        @endif

        {{-- Category Pill --}}
        @if($firstCategory)
            <span class="fe-card-category-tag">
                {{ $firstCategory->name }}
            </span>
        @endif
    </div>

    {{-- Content --}}
    <div class="fe-trip-card-body">
        {{-- Visual Route Bar --}}
        <div class="fe-card-route-bar">
            <div class="fe-card-location">
                <i class="fas fa-map-marker-alt"></i>
                <span>
                    @if($fromCountry)
                        {{ $fromCountry }} <i class="fas fa-long-arrow-alt-right fe-rtl-flip fe-route-arrow"></i>
                    @endif
                    {{ $toCountry }}{{ $city ? ' • ' . $city : '' }}
                </span>
            </div>
            <span class="fe-card-duration-pill">
                <i class="far fa-clock"></i> {{ $trip->duration }} {{ __('Days') }}
            </span>
        </div>

        <h3 class="fe-card-title">
            <a href="{{ route('trips.show', $trip->id) }}">{{ Str::limit($title, 55) }}</a>
        </h3>

        {{-- Micro Perks --}}
        <div class="fe-card-perks">
            <span class="fe-card-perk">
                <i class="fas fa-check-circle"></i>
                {{ $companyName ? Str::limit($companyName, 22) : __('Instant Confirmation') }}
            </span>
            <span class="fe-card-perk">
                <i class="far fa-calendar-check"></i>
                {{ __('Flexible Dates') }}
            </span>
        </div>

        {{-- Footer/Price --}}
        <div class="fe-card-footer">
            <div class="fe-card-price">
                @if($hasDiscount)
                    <span class="old-price">{{ number_format($trip->price_before_discount) }} <small>{{ __('SAR') }}</small></span>
                @endif
                <div class="current-price">
                    <span class="fe-price-from">{{ __('Starts from') }}</span>
                    <div class="current-price-val">
                        <strong>{{ number_format($trip->price) }}</strong>
                        <span class="unit">{{ __('SAR') }}</span>
                    </div>
                </div>
            </div>
            <a href="{{ route('trips.show', $trip->id) }}" class="fe-btn-card-cta">
                <span>{{ __('Explore') }}</span>
                <i class="fas fa-arrow-right fe-rtl-flip"></i>
            </a>
        </div>
    </div>
</article>