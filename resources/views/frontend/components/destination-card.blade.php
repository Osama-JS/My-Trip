{{-- Destination Card Component --}}
@php
    $name = $destination->name ?: ($destination->nicename ?? __('Destination'));
    $image = $destination->landmark_image_url
        ?? (isset($destination->landmark_image) && $destination->landmark_image
            ? asset('storage/' . $destination->landmark_image)
            : 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=800&auto=format&fit=crop&q=80');
    $count = $tripCount ?? $destination->trips_count ?? 0;
    $citiesCount = $destination->cities_count ?? 0;
@endphp

<a href="{{ route('trips.index', ['destination' => $destination->id ?? '']) }}" class="fe-dest-card fe-animate">
    <img src="{{ $image }}"
         alt="{{ $name }}"
         loading="lazy"
         onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=800&auto=format&fit=crop&q=80';">
    <div class="fe-dest-card-overlay"></div>

    <div class="fe-dest-card-top">
        @if($citiesCount > 0)
            <span class="fe-dest-cities-badge">
                <i class="fas fa-city"></i> {{ $citiesCount }} {{ __('Cities') }}
            </span>
        @else
            <span></span>
        @endif

        <span class="fe-dest-card-arrow">
            <i class="fas fa-arrow-right fe-rtl-flip"></i>
        </span>
    </div>

    <div class="fe-dest-card-info">
        <h3 class="fe-dest-card-name">{{ $name }}</h3>
        <div class="fe-dest-card-meta">
            <p class="fe-dest-card-count">
                <i class="fas fa-suitcase-rolling"></i>
                {{ $count }} {{ __('trips available') }}
            </p>
            <span class="fe-dest-explore-cta">
                {{ __('Explore Destination') }} <i class="fas fa-chevron-right fe-rtl-flip"></i>
            </span>
        </div>
    </div>
</a>