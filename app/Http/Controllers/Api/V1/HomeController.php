<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use App\Models\Banner;
use App\Models\Booking;
use App\Models\Favorite;
use App\Models\FlightBooking;
use App\Models\HotelBooking;
use App\Models\Setting;
use App\Models\Trip;
use App\Models\TripCategory;
use App\Traits\ApiResponseTrait;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class HomeController extends Controller
{
    use ApiResponseTrait;

    /**
     * Aggregated, 100% real DB-driven home payload for the FlyVio mobile app.
     * Contains ZERO hardcoded or placeholder business records.
     * Works for both guests and authenticated users (Sanctum Bearer optional).
     */
    public function index(Request $request): JsonResponse
    {
        $locale = app()->getLocale() === 'ar' ? 'ar' : 'en';
        $isAr   = $locale === 'ar';
        $user   = Auth::guard('sanctum')->user();

        // 1. Active Trips / Packages (single eager-loaded source for packages, destinations & categories)
        $activeTrips = Trip::active()
            ->with(['images', 'toCountry', 'toCity', 'categories'])
            ->orderByDesc('is_featured')
            ->latest()
            ->take(30)
            ->get();

        $userFavoriteIds = [];
        if ($user) {
            $userFavoriteIds = Favorite::where('user_id', $user->id)->pluck('trip_id')->all();
        }

        // 2. Featured Packages (strictly real active trips; empty array if none exist)
        $featuredPackages = $activeTrips->take(10)->map(function (Trip $trip) use ($isAr, $userFavoriteIds) {
            $title = $isAr ? ($trip->title_ar ?: $trip->title_en) : ($trip->title_en ?: $trip->title_ar);
            $desc  = $isAr ? ($trip->description_ar ?: $trip->description_en) : ($trip->description_en ?: $trip->description_ar);
            $subtitle = $desc
                ? Str::limit(trim(strip_tags($desc)), 65)
                : collect([
                    $trip->toCity?->name,
                    $trip->toCountry ? ($isAr ? $trip->toCountry->name : $trip->toCountry->nicename) : null,
                ])->filter()->implode(' · ');

            $price       = (float) ($trip->price ?? 0);
            $beforePrice = (float) ($trip->price_before_discount ?? 0);
            $isDiscount  = $beforePrice > $price && $price > 0;
            $statusLabel = '';
            if ($isDiscount) {
                $pct = (int) round((($beforePrice - $price) / $beforePrice) * 100);
                $statusLabel = $isAr ? "خصم {$pct}%" : "{$pct}% Off";
            } elseif ($trip->tickets !== null && $trip->tickets > 0) {
                $statusLabel = $isAr ? 'متاح الآن' : 'Available Now';
            }

            $durationText = '';
            if (!empty($trip->duration)) {
                $durationText = is_numeric($trip->duration)
                    ? ($isAr ? "{$trip->duration} أيام" : "{$trip->duration} Days")
                    : (string) $trip->duration;
            }

            return [
                'id'                    => $trip->id,
                'title'                 => (string) $title,
                'subtitle'              => (string) $subtitle,
                'duration'              => $durationText,
                'price'                 => $price,
                'price_before_discount' => $beforePrice > 0 ? $beforePrice : null,
                'currency'              => 'SAR',
                'status_label'          => $statusLabel,
                'is_discount'           => $isDiscount,
                'image_url'             => $trip->image_url,
                'to_country'            => $trip->toCountry ? ($isAr ? $trip->toCountry->name : $trip->toCountry->nicename) : null,
                'to_city'               => $trip->toCity ? ($isAr ? ($trip->toCity->name_ar ?? $trip->toCity->name) : ($trip->toCity->name_en ?? $trip->toCity->name)) : null,
                'tickets'               => (int) ($trip->tickets ?? 0),
                'is_favorite'           => in_array($trip->id, $userFavoriteIds, true),
                'is_featured'           => (bool) $trip->is_featured,
            ];
        })->values();

        // 3. Curated Destinations & Categories (derived strictly from real active trips grouped by destination city/country)
        $groupedDestinations = $activeTrips
            ->filter(fn (Trip $t) => $t->toCountry !== null || $t->toCity !== null)
            ->groupBy(function (Trip $t) {
                return $t->to_city_id ? 'city_' . $t->to_city_id : 'country_' . $t->to_country_id;
            })
            ->map(function ($trips, $key) use ($isAr) {
                /** @var Trip $first */
                $first   = $trips->first();
                $country = $first->toCountry;
                $city    = $first->toCity;

                $cityEn    = $city ? (string) ($city->name_en ?? $city->name ?? '') : '';
                $countryEn = $country ? (string) ($country->nicename ?? $country->name ?? '') : '';
                $title     = $city
                    ? (string) ($isAr ? ($city->name_ar ?? $city->name) : ($city->name_en ?? $city->name))
                    : (string) ($isAr ? ($country?->name ?? '') : ($country?->nicename ?? ''));

                $count    = $trips->count();
                $minPrice = (float) $trips->min('price');

                $countryLabel = $country ? (string) ($isAr ? $country->name : $country->nicename) : '';
                $countLabel   = $isAr ? "{$count} " . ($count === 1 ? 'باقة' : 'باقات') : "{$count} " . ($count === 1 ? 'Package' : 'Packages');
                $meta         = collect([$countryLabel, $countLabel])->filter()->implode(' · ');

                $catIds = $trips
                    ->flatMap(fn (Trip $t) => $t->categories->pluck('id')->map(fn ($id) => (string) $id))
                    ->unique()
                    ->values()
                    ->all();

                $imageUrl = $country?->landmark_image_url
                    ?: $first->image_url;

                $hasDiscount = $trips->contains(fn (Trip $t) => (float) ($t->price_before_discount ?? 0) > (float) ($t->price ?? 0));

                return [
                    'id'              => $key,
                    'city_id'         => $city?->id,
                    'country_id'      => $country?->id,
                    'city_en'         => $cityEn,
                    'country_en'      => $countryEn,
                    'title'           => $title,
                    'meta'            => $meta,
                    'starting_price'  => $minPrice,
                    'currency'        => 'SAR',
                    'price_label'     => $minPrice > 0
                        ? ($isAr ? 'تبدأ من ' . number_format($minPrice, 0) : 'From ' . number_format($minPrice, 0))
                        : '',
                    'badge'           => $hasDiscount
                        ? ($isAr ? 'عروض خاصة' : 'Special Offer')
                        : ($count > 1 ? $countLabel : ''),
                    'categories'      => $catIds,
                    'image_url'       => $imageUrl,
                    'target_service'  => $cityEn !== '' ? 'hotel' : 'package',
                    'trips_count'     => $count,
                ];
            })
            ->sortByDesc('trips_count')
            ->take(10)
            ->values();

        $usedCategoryIds = $groupedDestinations->flatMap(fn ($d) => $d['categories'])->unique()->values()->all();
        $destinationCategories = [];
        if (!empty($usedCategoryIds)) {
            $cats = TripCategory::whereIn('id', $usedCategoryIds)->get();
            if ($cats->isNotEmpty()) {
                $destinationCategories[] = ['id' => 'all', 'label' => $isAr ? 'الكل' : 'All'];
                foreach ($cats as $cat) {
                    $destinationCategories[] = [
                        'id'    => (string) $cat->id,
                        'label' => (string) ($isAr ? ($cat->name_ar ?: $cat->name_en) : ($cat->name_en ?: $cat->name_ar)),
                    ];
                }
            }
        }

        // 4. Upcoming Trip (strictly real next booking for authenticated user; null otherwise)
        $upcomingTrip = null;
        if ($user) {
            $booking = Booking::where('user_id', $user->id)
                ->whereIn('status', ['confirmed', 'ticketed', 'paid', 'pending'])
                ->whereHas('flightBooking', function ($q) {
                    $q->whereDate('departure_date', '>=', now()->toDateString());
                })
                ->with('flightBooking')
                ->get()
                ->sortBy(fn (Booking $b) => $b->flightBooking?->departure_date?->timestamp ?? PHP_INT_MAX)
                ->first();

            if ($booking && $booking->flightBooking) {
                $fb   = $booking->flightBooking;
                $dep  = $fb->departure_date ? Carbon::parse($fb->departure_date) : null;
                $days = $dep ? (int) now()->startOfDay()->diffInDays($dep->copy()->startOfDay(), false) : null;

                $countdownLabel = '';
                if ($days === 0) {
                    $countdownLabel = $isAr ? 'اليوم' : 'Today';
                } elseif ($days === 1) {
                    $countdownLabel = $isAr ? 'غداً' : 'Tomorrow';
                } elseif ($days !== null && $days > 1) {
                    $countdownLabel = $isAr ? "بعد {$days} أيام" : "In {$days} days";
                }

                $statusMapAr = [
                    'confirmed' => 'مؤكد',
                    'ticketed'  => 'مُصدرة',
                    'paid'      => 'مدفوع',
                    'pending'   => 'قيد الانتظار',
                ];
                $statusMapEn = [
                    'confirmed' => 'Confirmed',
                    'ticketed'  => 'Ticketed',
                    'paid'      => 'Paid',
                    'pending'   => 'Pending',
                ];
                $stKey = strtolower((string) $booking->status);

                $originCode = (string) ($fb->origin ?: '');
                $destCode   = (string) ($fb->destination ?: '');
                $airports   = Airport::whereIn('airport_code', array_filter([$originCode, $destCode]))
                    ->get()
                    ->keyBy('airport_code');

                $originCity = $airports->get($originCode)?->city_name ?? '';
                $destCity   = $airports->get($destCode)?->city_name ?? '';

                $upcomingTrip = [
                    'booking_id'      => $booking->id,
                    'reference'       => (string) $booking->booking_reference,
                    'flight_number'   => (string) ($fb->flight_number ?: $booking->booking_reference),
                    'status'          => $stKey,
                    'status_label'    => $isAr ? ($statusMapAr[$stKey] ?? $booking->status) : ($statusMapEn[$stKey] ?? ucfirst($stKey)),
                    'countdown_label' => $countdownLabel,
                    'origin_code'     => $originCode,
                    'origin_sub'      => $originCity,
                    'destination_code'=> $destCode,
                    'destination_sub' => $destCity,
                    'departure_date'  => $dep?->format('Y-m-d'),
                ];
            }
        }

        // 5. Recent Searches (strictly derived from authenticated user's real bookings; [] for guests)
        $recentSearches = [];
        if ($user) {
            $recentFlights = FlightBooking::where('user_id', $user->id)
                ->whereNotNull('origin')
                ->whereNotNull('destination')
                ->where('origin', '!=', 'N/A')
                ->where('destination', '!=', 'N/A')
                ->latest()
                ->take(5)
                ->get();

            $flightCodes = $recentFlights->pluck('origin')->merge($recentFlights->pluck('destination'))->unique()->filter()->all();
            $airportMap  = !empty($flightCodes)
                ? Airport::whereIn('airport_code', $flightCodes)->get()->keyBy('airport_code')
                : collect();

            $seen = [];
            foreach ($recentFlights as $rf) {
                $pairKey = "{$rf->origin}_{$rf->destination}";
                if (isset($seen[$pairKey])) {
                    continue;
                }
                $seen[$pairKey] = true;
                $fromName = (string) ($airportMap->get($rf->origin)?->city_name ?? $rf->origin);
                $toName   = (string) ($airportMap->get($rf->destination)?->city_name ?? $rf->destination);

                $recentSearches[] = [
                    'label'      => $isAr ? "{$fromName} ← {$toName}" : "{$fromName} → {$toName}",
                    'sub'        => $rf->departure_date ? Carbon::parse($rf->departure_date)->format('Y-m-d') : '',
                    'service'    => 'flight',
                    'from_code'  => (string) $rf->origin,
                    'from_name'  => $fromName,
                    'to_code'    => (string) $rf->destination,
                    'to_name'    => $toName,
                    'city_en'    => '',
                    'country_en' => '',
                ];
                if (count($recentSearches) >= 5) {
                    break;
                }
            }

            if (count($recentSearches) < 5) {
                $recentHotels = HotelBooking::where('user_id', $user->id)
                    ->whereNotNull('city_name')
                    ->where('city_name', '!=', '')
                    ->latest()
                    ->take(3)
                    ->get();

                foreach ($recentHotels as $rh) {
                    $cityKey = 'hotel_' . strtolower((string) $rh->city_name);
                    if (isset($seen[$cityKey])) {
                        continue;
                    }
                    $seen[$cityKey] = true;
                    $recentSearches[] = [
                        'label'      => $isAr ? "فنادق {$rh->city_name}" : "{$rh->city_name} Hotels",
                        'sub'        => $rh->check_in ? Carbon::parse($rh->check_in)->format('Y-m-d') : '',
                        'service'    => 'hotel',
                        'from_code'  => '',
                        'from_name'  => '',
                        'to_code'    => '',
                        'to_name'    => '',
                        'city_en'    => (string) $rh->city_name,
                        'country_en' => (string) ($rh->country_name ?? ''),
                    ];
                    if (count($recentSearches) >= 5) {
                        break;
                    }
                }
            }
        }

        // 6. Promo Banner (strictly from settings table; null when disabled, empty, or expired)
        $promoBanner = null;
        $promoEnabled = Setting::get('home_promo_enabled', '0') === '1';
        $promoCode    = trim((string) Setting::get('home_promo_code', ''));
        $promoTitle   = trim((string) Setting::get($isAr ? 'home_promo_title_ar' : 'home_promo_title_en', ''));
        $promoSub     = trim((string) Setting::get($isAr ? 'home_promo_subtitle_ar' : 'home_promo_subtitle_en', ''));
        $promoExpires = trim((string) Setting::get('home_promo_expires_at', ''));
        $isExpired    = $promoExpires !== '' && Carbon::parse($promoExpires)->isPast();

        if ($promoEnabled && $promoCode !== '' && $promoTitle !== '' && !$isExpired) {
            $promoBanner = [
                'title'       => $promoTitle,
                'subtitle'    => $promoSub,
                'coupon_code' => $promoCode,
                'expires_at'  => $promoExpires !== '' ? $promoExpires : null,
            ];
        }

        // 7. Search Defaults (from settings / real active trips; zero fake hardcoded presets)
        $pkgDestPresets = $activeTrips
            ->map(function (Trip $t) use ($isAr) {
                if ($t->toCity) {
                    return (string) ($isAr ? ($t->toCity->name_ar ?? $t->toCity->name) : ($t->toCity->name_en ?? $t->toCity->name));
                }
                if ($t->toCountry) {
                    return (string) ($isAr ? $t->toCountry->name : $t->toCountry->nicename);
                }
                return null;
            })
            ->filter()
            ->unique()
            ->take(8)
            ->values()
            ->all();

        $pkgDurations = $activeTrips
            ->pluck('duration')
            ->filter()
            ->map(fn ($d) => is_numeric($d) ? ($isAr ? "{$d} أيام" : "{$d} Days") : (string) $d)
            ->unique()
            ->values()
            ->all();

        // 8. Active Banners (optional slider data from DB)
        $banners = Banner::active()
            ->ordered()
            ->get()
            ->map(function (Banner $b) use ($isAr) {
                return [
                    'id'          => $b->id,
                    'title'       => (string) ($isAr ? ($b->title_ar ?: $b->title_en) : ($b->title_en ?: $b->title_ar)),
                    'description' => (string) ($isAr ? ($b->description_ar ?: $b->description_en) : ($b->description_en ?: $b->description_ar)),
                    'image_url'   => $b->mobile_image_path
                        ? asset('storage/' . $b->mobile_image_path)
                        : $b->image_url,
                    'link'        => $b->link,
                    'trip_id'     => $b->trip_id,
                ];
            })
            ->values();

        // 9. Trust Footer (strictly reflects actually enabled payment gateways in settings)
        $paymentLabels = [];
        $gatewayMap = [
            'mada'        => ['key' => 'payment_mada_enabled',        'ar' => 'مدى',   'en' => 'Mada'],
            'visa_master' => ['key' => 'payment_visa_master_enabled', 'ar' => 'فيزا',  'en' => 'Visa'],
            'apple_pay'   => ['key' => 'payment_apple_pay_enabled',   'ar' => 'Apple Pay', 'en' => 'Apple Pay'],
            'tabby'       => ['key' => 'payment_tabby_enabled',       'ar' => 'تابي',  'en' => 'Tabby'],
            'tamara'      => ['key' => 'payment_tamara_enabled',      'ar' => 'تمارا', 'en' => 'Tamara'],
        ];
        $enabledMethods = [];
        foreach ($gatewayMap as $code => $meta) {
            if (Setting::get($meta['key'], '0') == '1') {
                $enabledMethods[] = $code;
                $paymentLabels[]  = $meta[$locale];
            }
        }

        $trustBadges = array_values(array_filter([
            !empty($paymentLabels) ? implode(' · ', $paymentLabels) : null,
            $isAr ? 'تأكيد فوري' : 'Instant Confirmation',
            $isAr ? 'دعم 24/7' : '24/7 Support',
        ]));

        return $this->apiResponse(false, __('Home data retrieved successfully.'), [
            'search_defaults' => [
                'enabled_services' => ['flight', 'hotel', 'package'],
                'package' => [
                    'destination_presets' => $pkgDestPresets,
                    'duration_options'    => $pkgDurations,
                ],
            ],
            'recent_searches'        => $recentSearches,
            'upcoming_trip'          => $upcomingTrip,
            'destination_categories' => $destinationCategories,
            'curated_destinations'   => $groupedDestinations,
            'promo_banner'           => $promoBanner,
            'featured_packages'      => $featuredPackages,
            'banners'                => $banners,
            'trust_footer'           => [
                'payment_methods' => $enabledMethods,
                'badges'          => $trustBadges,
            ],
        ]);
    }
}
