<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Models\Trip;
use App\Models\Country;
use App\Models\City;
use App\Models\Banner;
use App\Models\Question;
use App\Models\Setting;
use App\Models\TripCategory;
use App\Models\TripRate;
use App\Models\TripBooking;
use App\Models\Company;
use App\Models\User;
use App\Models\Airport;
use App\Services\TraveloproService;
use App\Services\TraveloproHotelService;

class FrontendController extends Controller
{
    protected $traveloproService;
    protected $hotelService;

    public function __construct(TraveloproService $traveloproService, TraveloproHotelService $hotelService)
    {
        $this->traveloproService = $traveloproService;
        $this->hotelService = $hotelService;
    }
    /**
     * Homepage
     */
    public function home()
    {
        $banners = Banner::active()
            ->with(['trip.toCountry', 'trip.toCity'])
            ->ordered()
            ->get();
        
        $featuredTrips = Trip::active()
            ->where('is_featured', true)
            ->with(['images', 'fromCountry', 'toCountry', 'toCity', 'company', 'rates', 'categories'])
            ->latest()
            ->take(6)
            ->get();

        $destinations = Country::active()
            ->whereHas('cities')
            ->withCount([
                'cities' => function($q) {
                    $q->where('active', true);
                },
                'toTrips as trips_count' => function($q) {
                    $q->active();
                }
            ])
            ->take(8)
            ->get();

        $questions = Question::where('active', true)->take(6)->get();

        $stats = [
            'trips' => Trip::active()->count(),
            'destinations' => Country::active()->whereHas('cities')->count(),
            'customers' => User::where('user_type', 'customer')->count(),
            'rating' => round(TripRate::avg('rate') ?? 4.8, 1),
        ];

        $latestTrips = Trip::active()
            ->with(['images', 'fromCountry', 'toCountry', 'toCity', 'company', 'rates', 'categories'])
            ->latest()
            ->take(6)
            ->get();

        $categories = TripCategory::withCount(['trips' => function($q) {
            $q->active();
        }])->get();

        $countries = Country::active()->get();

        $favoriteTripIds = auth()->check()
            ? auth()->user()->favorites()->pluck('trip_id')->toArray()
            : [];

        $testimonials = TripRate::with(['user', 'trip'])
            ->where('rate', '>=', 4)
            ->whereNotNull('review')
            ->where('review', '!=', '')
            ->latest()
            ->take(3)
            ->get();

        return view('frontend.home', compact(
            'banners', 'featuredTrips', 'destinations', 'questions',
            'stats', 'latestTrips', 'categories', 'countries',
            'favoriteTripIds', 'testimonials'
        ));
    }

    /**
     * Trips listing page
     */
    public function trips(Request $request)
    {
        $query = Trip::active()
            ->with(['images', 'fromCountry', 'toCountry', 'toCity', 'company', 'rates', 'categories']);

        // Filter by category
        if ($request->filled('category')) {
            $query->whereHas('categories', function($q) use ($request) {
                $q->where('trip_categories.id', $request->category);
            });
        }

        // Filter by destination country
        if ($request->filled('destination')) {
            $query->where('to_country_id', $request->destination);
        }

        // Filter by price range
        if ($request->filled('min_price')) {
            $query->where('price', '>=', $request->min_price);
        }
        if ($request->filled('max_price')) {
            $query->where('price', '<=', $request->max_price);
        }

        // Filter by duration (numeric days extracted from text column e.g. "5 Days / 4 Nights")
        if ($request->filled('duration') && is_numeric($request->duration)) {
            $maxDays = (int) $request->duration;
            if ($maxDays >= 30) {
                $query->whereRaw('CAST(duration AS SIGNED) >= ?', [15]);
            } elseif ($maxDays > 0) {
                $query->whereRaw('CAST(duration AS SIGNED) > 0 AND CAST(duration AS SIGNED) <= ?', [$maxDays]);
            }
        }

        // Search by keyword
        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function(\Illuminate\Database\Eloquent\Builder $q) use ($search) {
                $q->where('title_ar', 'like', "%{$search}%")
                  ->orWhere('title_en', 'like', "%{$search}%")
                  ->orWhere('description_ar', 'like', "%{$search}%")
                  ->orWhere('description_en', 'like', "%{$search}%");
            });
        }

        // Sorting
        switch ($request->get('sort', 'latest')) {
            case 'price_low':
                $query->orderBy('price', 'asc');
                break;
            case 'price_high':
                $query->orderBy('price', 'desc');
                break;
            case 'rating':
                $query->withAvg('rates', 'rate')->orderByDesc('rates_avg_rate');
                break;
            default:
                $query->latest();
        }

        $trips = $query->paginate(12)->withQueryString();
        $categories = TripCategory::withCount(['trips' => fn($q) => $q->active()])->get();
        $countries = Country::active()->get();

        return view('frontend.trips.index', compact('trips', 'categories', 'countries'));
    }

    /**
     * Trip details page
     */
    public function tripDetails($id)
    {
        $trip = Trip::active()
            ->with([
                'images', 'fromCountry', 'toCountry', 'toCity', 'fromCity', 
                'company', 'rates.user', 'categories', 'itineraries',
                'seasons', 'packages.prices', 'addons'
            ])
            ->findOrFail($id);

        // Increment page visits
        $trip->increment('page_visits');

        // Related trips
        $relatedTrips = Trip::active()
            ->where('id', '!=', $trip->id)
            ->where(function($q) use ($trip) {
                $q->where('to_country_id', $trip->to_country_id)
                  ->orWhereHas('categories', function($cq) use ($trip) {
                      $cq->whereIn('trip_categories.id', $trip->categories->pluck('id'));
                  });
            })
            ->with(['images', 'toCountry', 'toCity', 'rates'])
            ->take(3)
            ->get();

        $avgRating = $trip->rates->avg('rate') ?? 0;

        return view('frontend.trips.show', compact('trip', 'relatedTrips', 'avgRating'));
    }

    /**
     * Flights search page
     */
    public function flights()
    {
        return view('frontend.flights');
    }

    /**
     * Hotels search page
     */
    public function hotels()
    {
        return view('frontend.hotels');
    }

    /**
     * Hotel Search Results (AJAX)
     */
    public function hotelResults(Request $request)
    {
        $data = $request->all();
        session(['hotel_last_search_params' => [
            'checkIn' => $data['checkIn'] ?? null,
            'checkOut' => $data['checkOut'] ?? null,
            'rooms' => $data['rooms'] ?? 1,
            'adults' => $data['adults'] ?? 1,
            'childs' => $data['childs'] ?? 0,
            'childAge' => $data['childAge'] ?? [],
            'distribution_mode' => $data['distribution_mode'] ?? 'auto',
            'occupancy' => $data['occupancy'] ?? [],
        ]]);
        $results = $this->hotelService->search($data);

        if ($request->ajax()) {
            return view('frontend.hotels.results_partial', [
                'results' => $results,
                'searchParams' => $data
            ]);
        }

        return view('frontend.hotels', [
            'results' => $results,
            'searchParams' => $data
        ]);
    }

    /**
     * Load More Hotels (Pagination AJAX)
     */
    public function hotelLoadMore(Request $request)
    {
        $data = $request->all();
        $lastParams = session('hotel_last_search_params', []);
        $mergedParams = array_merge($lastParams, array_filter($data, fn($v) => $v !== null && $v !== ''));
        $results = $this->hotelService->nextToken($data);

        return response()->json([
            'html' => view('frontend.hotels.results_partial', [
                'results' => $results,
                'searchParams' => $mergedParams
            ])->render(),
            'nextToken' => $results['nextToken'] ?? null,
            'hasMore' => isset($results['moreResults']) && $results['moreResults']
        ]);
    }

    /**
     * Get Hotel Details Page.
     * Uses session-cached hotel data + tokenId to fetch room rates.
     */
    public function hotelDetails(Request $request, $hotelId)
    {
        $data = $request->all();
        $data['hotelId'] = $hotelId;

        $lastSearch = session('hotel_last_search_params', []);
        if (empty($data['childAge']) && !empty($lastSearch['childAge'])) {
            $data['childAge'] = $lastSearch['childAge'];
        }
        if (empty($data['occupancy']) && !empty($lastSearch['occupancy'])) {
            $data['occupancy'] = $lastSearch['occupancy'];
        }

        $locale   = app()->getLocale();
        $langCode = ($locale === 'ar') ? 'ARA' : 'ENG';

        // 1. Hotel descriptive data from session (saved during search)
        $hotelMap         = session('hotel_search_results', []);
        $hotelFromSession = $hotelMap[$hotelId] ?? null;

        // 2. Build room-rates payload using tokenId/productId/sessionId from session
        $tokenId   = $hotelFromSession['tokenId']   ?? $data['tokenId']   ?? null;
        $productId = $this->hotelService->resolveHotelProductId($hotelFromSession['productId'] ?? $data['productId'] ?? null);
        $sessionId = $hotelFromSession['sessionId'] ?? session('hotel_search_session_id') ?? null;

        $roomPayload = [
            'hotelId'          => $hotelId,
            'tokenId'          => $tokenId,
            'productId'        => $productId,
            'sessionId'        => $sessionId,
            'checkIn'          => $data['checkIn']  ?? null,
            'checkOut'         => $data['checkOut'] ?? null,
            'adults'           => $data['adults']   ?? 1,
            'childs'           => $data['childs']   ?? 0,
            'requiredLanguage' => $langCode,
            'requiredCurrency' => 'SAR',
        ];

        \Illuminate\Support\Facades\Log::info('Hotel Details - fetching room rates', $roomPayload);
        $roomsResult = $this->hotelService->getRoomRates($roomPayload);

        // 3. Fetch full hotel metadata (images, full description, amenities)
        $contentResult = $this->hotelService->getHotelContent($roomPayload);
        
        // Merge contentResult into hotel object
        $hotelDetails = $contentResult['hotelDetails'] ?? $contentResult['hotel'] ?? (is_array($contentResult) && ($contentResult['status'] ?? null) !== 'error' ? $contentResult : []);
        if ($hotelFromSession) {
            $hotelFromSession = array_merge($hotelFromSession, $hotelDetails);
            
            // Map 'images' or 'hotelImages' from API to normalized key if needed
            if (!empty($hotelDetails['hotelImages'])) {
                $hotelFromSession['hotelImages'] = $hotelDetails['hotelImages'];
            } elseif (!empty($hotelDetails['images'])) {
                // Normalize images array
                $imgs = [];
                foreach ($hotelDetails['images'] as $img) {
                    $imgs [] = ['url' => is_array($img) ? ($img['url'] ?? $img['Image'] ?? '') : $img];
                }
                $hotelFromSession['hotelImages'] = $imgs;
            }

            // Fallback: Merge roomImages from roomResults if they exist and are unique
            $roomResults = $roomsResult['roomRates']['perBookingRates'] ?? $roomsResult['roomRates']['RoomResults'] ?? [];
            foreach ($roomResults as $room) {
                if (!empty($room['roomImages'])) {
                    $rImages = is_array($room['roomImages']) ? $room['roomImages'] : [$room['roomImages']];
                    foreach ($rImages as $rImg) {
                        $url = is_array($rImg) ? ($rImg['url'] ?? $rImg['Image'] ?? '') : $rImg;
                        if ($url && !collect($hotelFromSession['hotelImages'] ?? [])->contains('url', $url)) {
                            $hotelFromSession['hotelImages'][] = ['url' => $url];
                        }
                    }
                }
            }
        }

        \Illuminate\Support\Facades\Log::info('Hotel Details - Room Rates full response', [
            'response' => $roomsResult,
        ]);

        $checkIn = \Carbon\Carbon::parse($request->get('checkIn', now()));
        $checkOut = \Carbon\Carbon::parse($request->get('checkOut', now()->addDay()));
        $nights = max(1, $checkIn->diffInDays($checkOut));

        return view('frontend.hotels.show', [
            'hotel'        => $hotelFromSession ?? [],
            'rooms'        => $roomsResult,
            'searchParams' => $data,
            'nights'       => $nights
        ]);
    }

    /**
     * Get Hotel Room Rates (AJAX)
     */
    public function hotelRoomRates(Request $request)
    {
        $data = $request->all();
        $result = $this->hotelService->getRoomRates($data);
        
        $rawOptions = $result['roomRates']['perBookingRates'] ?? $result['roomRates']['RoomResults'] ?? [];
        $options = [];
        
        foreach ($rawOptions as $opt) {
            $options[] = [
                'room_name' => $opt['roomType'] ?? $opt['room_type'] ?? __('Standard Room'),
                'board_type' => $opt['boardType'] ?? $opt['board_type'] ?? __('Room Only'),
                'net_price' => $opt['netPrice'] ?? $opt['net_price'] ?? 0,
                'rate_basis_id' => $opt['rateBasisId'] ?? $opt['rate_basis_id'] ?? '',
                'cancel_policy' => $opt['cancellationPolicy'] ?? $opt['cancellation_policy'] ?? null,
            ];
        }

        $formatted = [
            'options' => $options,
            'currency' => $result['roomRates']['currency'] ?? $result['currency'] ?? 'SAR',
            'hotel_name' => $request->get('hotelName', '')
        ];

        $checkIn = \Carbon\Carbon::parse($request->get('checkIn', now()));
        $checkOut = \Carbon\Carbon::parse($request->get('checkOut', now()->addDay()));
        $nights = max(1, $checkIn->diffInDays($checkOut));

        return view('frontend.hotels.room_rates_partial', [
            'rooms' => $formatted,
            'hotelDetails' => $data,
            'nights' => $nights
        ]);
    }

    /**
     * Hotel Revalidate (Check Rates)
     */
    public function hotelRevalidate(Request $request)
    {
        $data = $request->all();
        $result = $this->hotelService->checkRoomRates($data);
        
        return response()->json($result);
    }

    /**
     * Search Cities for Hotel Search (Select2)
     */
    public function searchHotelCities(Request $request)
    {
        $q = $request->get('q', '');
        $isArabic = app()->getLocale() === 'ar';
        
        $cities = \App\Models\HotelCity::where('is_active', true)
            ->where(function($query) use ($q) {
                $query->where('city_name_en', 'like', "%{$q}%")
                      ->orWhere('city_name_ar', 'like', "%{$q}%")
                      ->orWhere('country_name_en', 'like', "%{$q}%")
                      ->orWhere('country_name_ar', 'like', "%{$q}%");
            })
            ->limit(50)
            ->get();
            
        $formatted = $cities->map(function ($city) use ($isArabic) {
            $name = ($isArabic && $city->city_name_ar) ? $city->city_name_ar : $city->city_name_en;
            $country = ($isArabic && $city->country_name_ar) ? $city->country_name_ar : $city->country_name_en;
            
            return [
                'id' => $city->city_name_en, // Value sent to search
                'text' => "{$name}, {$country}",
                'city_name' => $city->city_name_en,
                'city_name_ar' => $city->city_name_ar,
                'country_name' => $city->country_name_en,
                'country_name_ar' => $city->country_name_ar
            ];
        });

        return response()->json(['results' => $formatted]);
    }

    /**
     * Hotel Booking Form
     */
    public function hotelBookingForm(Request $request)
    {
        if (auth()->check() && !auth()->user()->canBookDirectly()) {
            return redirect()->route('hotels')->with('error', app()->getLocale() == 'ar' 
                ? 'عذراً، حسابات الوكلاء والمسؤولين مخصصة لإدارة العمليات ولا يمكنها إجراء حجوزات استهلاكية مباشرة. يرجى استخدام حساب عميل.' 
                : 'Agent and Admin accounts are not permitted to make direct consumer bookings. Please use a customer account.');
        }

        if (auth()->check() && !auth()->user()->isProfileComplete()) {
            session()->put('url.intended', url()->full());
            return redirect()->route('profile.complete.form');
        }

        $countries = \App\Models\Country::all();
        $details = $request->all();

        // Restore childAge / occupancy from last search session if missing from URL
        $lastSearch = session('hotel_last_search_params', []);
        if (empty($details['childAge']) && !empty($lastSearch['childAge'])) {
            $details['childAge'] = $lastSearch['childAge'];
        }
        if (empty($details['occupancy']) && !empty($lastSearch['occupancy'])) {
            $details['occupancy'] = $lastSearch['occupancy'];
        }

        // Enrich with session data if hotel info is missing from URL params
        $hotelId = $details['hotelId'] ?? null;
        if ($hotelId) {
            $hotelMap  = session('hotel_search_results', []);
            $sessionH  = $hotelMap[$hotelId] ?? null;

            if ($sessionH) {
                $details['hotelName']   = $details['hotelName']   ?? $sessionH['name']    ?? $sessionH['hotelName'] ?? 'Hotel';
                $details['cityName']    = $details['cityName']    ?? $sessionH['city']    ?? $sessionH['address']   ?? '';
                $details['countryName'] = $details['countryName'] ?? $sessionH['country'] ?? '';
                $details['tokenId']     = $details['tokenId']     ?? $sessionH['tokenId']   ?? null;
                $details['productId']   = $details['productId']   ?? $sessionH['productId'] ?? null;
                $details['sessionId']   = $details['sessionId']   ?? $sessionH['sessionId'] ?? session('hotel_search_session_id');
            }
        }

        // Mandatory Travelopro Hotel Flow: Call Room Rate Rules API (get_rate_rules) after get_room_rates and before booking
        if (!empty($details['sessionId']) && !empty($details['productId']) && !empty($details['tokenId']) && !empty($details['rateBasisId'])) {
            $rateRules = $this->hotelService->checkRoomRates([
                'sessionId'   => $details['sessionId'],
                'productId'   => $details['productId'],
                'tokenId'     => $details['tokenId'],
                'rateBasisId' => $details['rateBasisId'],
            ]);

            if ($this->hotelService->hasRateRulesError($rateRules)) {
                Log::warning('Hotel get_rate_rules failed on booking form load', [
                    'hotelId' => $hotelId,
                    'rateBasisId' => $details['rateBasisId'],
                    'response' => $rateRules,
                ]);
                $errMsg = app()->getLocale() == 'ar'
                    ? 'عذراً، لم تعد هذه الغرفة أو هذا السعر متاحاً لدى الفندق. يرجى إعادة البحث واختيار غرفة متاحة.'
                    : 'Sorry, this room or rate is no longer available from the hotel. Please search again and select an available room.';
                return redirect()->route('hotels')->with('error', $errMsg);
            }

            // Refresh latest revalidated fare & booking rules from get_rate_rules response
            $latestRate = $this->hotelService->extractRevalidatedPrice($rateRules);
            if ($latestRate !== null && $latestRate > 0) {
                $details['total_amount'] = number_format($latestRate, 2, '.', '');
            }
            if (!empty($rateRules['roomRates']['perBookingRates'][0]['cancellationPolicy'])) {
                $details['cancellationPolicy'] = $rateRules['roomRates']['perBookingRates'][0]['cancellationPolicy'];
            } elseif (!empty($rateRules['cancellationPolicy'])) {
                $details['cancellationPolicy'] = is_string($rateRules['cancellationPolicy'])
                    ? $rateRules['cancellationPolicy']
                    : json_encode($rateRules['cancellationPolicy']);
            }
            if (!empty($rateRules['roomRates']['perBookingRates'][0]['rateBasisId'])) {
                $details['rateBasisId'] = $rateRules['roomRates']['perBookingRates'][0]['rateBasisId'];
            }

            // Mark this session+rateBasisId as validated and cache the authoritative server price
            $rateHash = md5($details['sessionId'] . '|' . $details['rateBasisId']);
            $validatedKey = 'hotel_rate_rules_validated_' . $rateHash;
            $priceKey = 'hotel_verified_price_' . $rateHash;
            session([
                $validatedKey => now()->timestamp,
                $priceKey => (float) ($details['total_amount'] ?? 0),
            ]);
            \Illuminate\Support\Facades\Cache::put($priceKey, (float) ($details['total_amount'] ?? 0), now()->addMinutes(30));
        }

        return view('frontend.hotels.booking', [
            'details' => $details,
            'countries' => $countries,
        ]);
    }

    /**
     * Process Hotel Booking
     */
    public function processHotelBooking(Request $request)
    {
        if (!auth()->check()) {
            session()->put('pending_hotel_booking', $request->all());
            session()->put('url.intended', route('hotels.book.process.resume'));
            return redirect()->route('login');
        }

        if (auth()->check() && !auth()->user()->canBookDirectly()) {
            return redirect()->route('hotels')->with('error', app()->getLocale() == 'ar' 
                ? 'عذراً، حسابات الوكلاء والمسؤولين مخصصة لإدارة العمليات ولا يمكنها إجراء حجوزات استهلاكية مباشرة. يرجى استخدام حساب عميل.' 
                : 'Agent and Admin accounts are not permitted to make direct consumer bookings. Please use a customer account.');
        }

        // 1. Validate Input
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'hotelId' => 'required',
            'hotelName' => 'required',
            'checkIn' => 'required|date',
            'checkOut' => 'required|date',
            'total_amount' => 'required|numeric',
            'customerEmail' => 'required|email',
            'customerPhone' => ['required', 'string', 'regex:/^(\+?[0-9]{1,4}[\s-]?)?[0-9]{7,15}$/'],
            'pax' => 'required|array',
        ], [
            'hotelId.required' => __('Hotel ID is missing.'),
            'pax.required' => __('Please fill all passenger details.'),
            'customerEmail.required' => __('Email is required.'),
            'customerEmail.email' => __('Please enter a valid email address.'),
            'customerPhone.required' => __('Phone number is required.'),
            'customerPhone.regex' => __('Please enter a valid phone number (minimum 7 to 15 digits).'),
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        // Sanitize and format customer phone
        $rawPhone = trim($request->get('customerPhone'));
        $cleanedPhone = preg_replace('/[^\+0-9]/', '', $rawPhone);
        if (auth()->check()) {
            $user = auth()->user();
            // If user's profile phone is empty or was a placeholder like '-', update it with valid phone
            if (empty($user->phone) || in_array(trim($user->phone), ['-', '--', 'N/A'])) {
                $user->update(['phone' => $cleanedPhone]);
            }
        }

        $rooms = (int) $request->get('rooms', 1);
        $paxInput = $request->get('pax', []);
        $paxDetails = [];
        $checkInCarbon = \Carbon\Carbon::parse($request->get('checkIn'))->startOfDay();
        $todayCarbon = \Carbon\Carbon::today();
        $adultMaxDob = $checkInCarbon->copy()->subYears(13);
        $adultMinDob = $todayCarbon->copy()->subYears(120);

        for ($i = 1; $i <= $rooms; $i++) {
            $roomPax = [
                'room_no' => $i,
                'pax' => []
            ];

            // Capture all adults for this room
            $roomAdults = $paxInput[$i]['adult'] ?? [];
            foreach ($roomAdults as $adultIdx => $adult) {
                if (empty($adult['firstName']) || empty($adult['lastName'])) {
                     return back()->with('error', __('Please enter first and last name for all adults in Room :n', ['n' => $i]))->withInput();
                }

                $adultDob = trim((string)($adult['dob'] ?? ''));
                if (empty($adultDob)) {
                    $msg = app()->getLocale() == 'ar'
                        ? "يرجى إدخال تاريخ الميلاد لجميع البالغين في الغرفة {$i}."
                        : "Please enter the date of birth for all adults in Room {$i}.";
                    return back()->with('error', $msg)->withInput();
                }
                try {
                    $dobCarbon = \Carbon\Carbon::parse($adultDob)->startOfDay();
                    if ($dobCarbon->gt($todayCarbon) || $dobCarbon->gt($adultMaxDob) || $dobCarbon->lt($adultMinDob)) {
                        $msg = app()->getLocale() == 'ar'
                            ? "تاريخ ميلاد البالغ في الغرفة {$i} غير صالح. يجب أن يكون عمر البالغ 13 سنة فأكثر."
                            : "Invalid Adult Date of Birth in Room {$i}. Adult guest must be at least 13 years old.";
                        return back()->with('error', $msg)->withInput();
                    }
                    $adultDob = $dobCarbon->format('Y-m-d');
                } catch (\Exception $e) {
                    $msg = app()->getLocale() == 'ar'
                        ? "صيغة تاريخ الميلاد غير صالحة للبالغ في الغرفة {$i}."
                        : "Invalid Date of Birth format for adult in Room {$i}.";
                    return back()->with('error', $msg)->withInput();
                }

                $adultNationality = strtoupper(trim((string)($adult['nationality'] ?? '')));
                if (empty($adultNationality)) {
                    $msg = app()->getLocale() == 'ar'
                        ? "يرجى اختيار الجنسية لجميع البالغين في الغرفة {$i}."
                        : "Please select nationality for all adults in Room {$i}.";
                    return back()->with('error', $msg)->withInput();
                }

                $roomPax['pax'][] = [
                    'type' => 'AD',
                    'Title' => $adult['title'] ?? 'Mr',
                    'FirstName' => $adult['firstName'] ?? '',
                    'LastName' => $adult['lastName'] ?? '',
                    'dob' => $adultDob,
                    'Age' => $dobCarbon->diffInYears($checkInCarbon),
                    'nationality' => $adultNationality,
                ];
            }

            // Capture all children for this room
            $roomChildren = $paxInput[$i]['child'] ?? [];
            foreach ($roomChildren as $childIdx => $child) {
                if (empty($child['firstName']) || empty($child['lastName'])) {
                     return back()->with('error', __('Please enter first and last name for all children in Room :n', ['n' => $i]))->withInput();
                }

                $childAge = (int) ($child['age'] ?? 0);
                $childDob = trim((string)($child['dob'] ?? ''));
                if (empty($childDob)) {
                    $msg = app()->getLocale() == 'ar'
                        ? "يرجى إدخال تاريخ الميلاد لجميع الأطفال في الغرفة {$i}."
                        : "Please enter the date of birth for all children in Room {$i}.";
                    return back()->with('error', $msg)->withInput();
                }
                try {
                    $dobCarbon = \Carbon\Carbon::parse($childDob)->startOfDay();
                    $childMinDob = $checkInCarbon->copy()->subYears($childAge + 1)->addDay();
                    $childMaxDob = $checkInCarbon->copy()->subYears($childAge);
                    if ($childMaxDob->gt($todayCarbon)) {
                        $childMaxDob = $todayCarbon->copy();
                    }
                    if ($dobCarbon->gt($todayCarbon) || $dobCarbon->lt($childMinDob) || $dobCarbon->gt($childMaxDob)) {
                        $ageLabel = $childAge === 0
                            ? (app()->getLocale() == 'ar' ? 'أقل من سنة' : '< 1 year')
                            : (app()->getLocale() == 'ar' ? "{$childAge} سنوات" : "{$childAge} years");
                        $msg = app()->getLocale() == 'ar'
                            ? "تاريخ ميلاد الطفل في الغرفة {$i} غير صالح. يجب أن يطابق العمر المحدد ({$ageLabel}): بين {$childMinDob->format('Y-m-d')} و {$childMaxDob->format('Y-m-d')}."
                            : "Invalid Child Date of Birth in Room {$i}. DOB must match the selected age ({$ageLabel}): between {$childMinDob->format('Y-m-d')} and {$childMaxDob->format('Y-m-d')}.";
                        return back()->with('error', $msg)->withInput();
                    }
                    $childDob = $dobCarbon->format('Y-m-d');
                } catch (\Exception $e) {
                    $msg = app()->getLocale() == 'ar'
                        ? "صيغة تاريخ الميلاد غير صالحة للطفل في الغرفة {$i}."
                        : "Invalid Date of Birth format for child in Room {$i}.";
                    return back()->with('error', $msg)->withInput();
                }

                $childNationality = strtoupper(trim((string)($child['nationality'] ?? '')));
                if (empty($childNationality)) {
                    $msg = app()->getLocale() == 'ar'
                        ? "يرجى اختيار الجنسية لجميع الأطفال في الغرفة {$i}."
                        : "Please select nationality for all children in Room {$i}.";
                    return back()->with('error', $msg)->withInput();
                }

                $childTitle = $child['title'] ?? 'Master';
                if (in_array(strtoupper($childTitle), ['MR', 'MR.'])) {
                    $childTitle = 'Master';
                }
                $computedChildAge = (int) $dobCarbon->diffInYears($checkInCarbon);
                $minorPassengerType = $computedChildAge < 2 ? 'infant' : 'child';
                $roomPax['pax'][] = [
                    'type' => 'CH',
                    'passenger_type' => $minorPassengerType,
                    'Title' => $childTitle,
                    'FirstName' => $child['firstName'] ?? '',
                    'LastName' => $child['lastName'] ?? '',
                    'Age' => $computedChildAge,
                    'dob' => $childDob,
                    'nationality' => $childNationality,
                ];
            }

            // Fallback if no pax provided for this room - though validation should handle this
            if (empty($roomPax['pax'])) {
                return back()->with('error', __('No passenger details found for Room :n', ['n' => $i]))->withInput();
            }

            $paxDetails[] = $roomPax;
        }

        $referenceNum = 'HTL-' . strtoupper(uniqid());

        $bookingData = [
            'sessionId'    => $request->get('sessionId'),
            'productId'    => $request->get('productId'),
            'tokenId'      => $request->get('tokenId'),
            'rateBasisId'  => $request->get('rateBasisId'),
            'clientRef'    => $referenceNum,
            'customerEmail' => $request->get('customerEmail'),
            'customerPhone' => $request->get('customerPhone'),
            'bookingNote'  => 'Hotel Booking - ' . $request->get('hotelName'),
            'paxDetails'   => $paxDetails,
        ];

        // ── PRE-PAYMENT AVAILABILITY CHECK (Mandatory get_rate_rules) ──
        // Verify via Travelopro Room Rate Rules API (get_rate_rules) and lock authoritative server price
        $authoritativeHotelBase = null;
        if ($request->filled('rateBasisId') && $request->filled('sessionId') && $request->filled('productId') && $request->filled('tokenId')) {
            $rateHash = md5($request->get('sessionId') . '|' . $request->get('rateBasisId'));
            $validatedKey = 'hotel_rate_rules_validated_' . $rateHash;
            $priceKey = 'hotel_verified_price_' . $rateHash;
            $validatedAt = (int) session($validatedKey, 0);
            $needsRevalidation = ($validatedAt <= 0 || (now()->timestamp - $validatedAt) > 300);

            if (!$needsRevalidation) {
                $cachedPrice = session($priceKey) ?? \Illuminate\Support\Facades\Cache::get($priceKey);
                if (is_numeric($cachedPrice) && (float) $cachedPrice > 0) {
                    $authoritativeHotelBase = (float) $cachedPrice;
                }
            }

            if ($needsRevalidation || $authoritativeHotelBase === null) {
                try {
                    $checkRate = $this->hotelService->checkRoomRates([
                        'sessionId'   => $request->get('sessionId'),
                        'productId'   => $request->get('productId'),
                        'tokenId'     => $request->get('tokenId'),
                        'rateBasisId' => $request->get('rateBasisId'),
                    ]);

                    if ($this->hotelService->hasRateRulesError($checkRate)) {
                        Log::warning('Hotel room check before payment returned error: ' . json_encode($checkRate));
                        $errMsg = app()->getLocale() == 'ar'
                            ? 'عذراً، لم تعد هذه الغرفة أو هذا السعر متاحاً لدى الفندق نظراً لانتهاء صلاحية جلسة البحث. يرجى إعادة البحث واختيار غرفة متاحة.'
                            : 'Sorry, this room or rate is no longer available from the hotel due to session expiration. Please search again.';
                        return back()->with('error', $errMsg)->withInput();
                    }

                    $latestRate = $this->hotelService->extractRevalidatedPrice($checkRate);
                    if ($latestRate !== null && $latestRate > 0) {
                        $authoritativeHotelBase = (float) $latestRate;
                        $request->merge(['total_amount' => number_format($latestRate, 2, '.', '')]);
                        session([$priceKey => $authoritativeHotelBase]);
                        \Illuminate\Support\Facades\Cache::put($priceKey, $authoritativeHotelBase, now()->addMinutes(30));
                    }
                    session([$validatedKey => now()->timestamp]);
                } catch (\Throwable $e) {
                    Log::warning('Hotel room check exception: ' . $e->getMessage());
                }
            }
        }

        // ── ACTUAL FIX: DO NOT call hotel_book before payment ──
        // This avoids financial liability for abandoned or failed payments.
        // Confirmation will happen in HotelBookingFinalizer after successful payment.
        $supplierConfirmationNum = null;
        $initialStatus = 'pending';

        try {
            $baseTotal = $authoritativeHotelBase !== null
                ? $authoritativeHotelBase
                : floatval($request->get('total_amount', 0));

            if ($baseTotal <= 0) {
                return back()->with('error', __('Invalid hotel room price. Please search again.'))->withInput();
            }

            // ALWAYS resolve real Sitata quote server-side when selected (never trust client insurance_amount)
            $includeInsurance = ($request->get('include_insurance') == '1');
            $insuranceAmount = 0.0;
            $insuranceQuoteId = null;
            if ($includeInsurance) {
                if (!$request->boolean('insurance_consent')) {
                    return back()->with('error', __('Please review and accept the travel insurance disclaimer and policy documents before continuing.'))->withInput();
                }
                try {
                    $insuranceService = app(\App\Services\SitataInsuranceService::class);
                    $paxCount = max(1, (int) $request->get('adults', 1) + (int) $request->get('childs', 0));
                    $guestDobs = [];
                    foreach (($paxDetails ?? []) as $roomItem) {
                        foreach (($roomItem['pax'] ?? []) as $gp) {
                            if (!empty($gp['dob'])) {
                                $guestDobs[] = $gp['dob'];
                            }
                        }
                    }
                    $resolvedQuote = $insuranceService->resolveQuoteForBooking([
                        'origin_country'      => 'SA',
                        'destination_country' => $request->get('countryCode') ?: ($request->get('countryName') ?: $request->get('cityName')),
                        'departure_date'      => $request->get('checkIn'),
                        'return_date'         => $request->get('checkOut'),
                        'trip_cost'           => $baseTotal,
                        'passengers_count'    => $paxCount,
                        'passengers_dobs'     => $guestDobs,
                        'booking_type'        => 'hotel',
                        'currency'            => $request->get('currency', 'SAR'),
                        'user_id'             => auth()->id(),
                    ], $request->filled('insurance_quote_id') ? (int) $request->input('insurance_quote_id') : null);
                    $insuranceAmount = max(0.0, floatval($resolvedQuote->selling_price));
                    $insuranceQuoteId = $resolvedQuote->id;
                } catch (\Throwable $e) {
                    Log::warning('Hotel insurance server pricing failed: ' . $e->getMessage());
                    return back()->with('error', __('Unable to verify travel insurance price with Sitata. Please try again or continue without insurance.'))->withInput();
                }
            }

            // Calculate Hotel Platform Profit Margin on base hotel stay (excluding Sitata insurance)
            $hotelMargin = floatval(\App\Models\Setting::get('hotel_margin', 0));
            $hotelMarginType = \App\Models\Setting::get('hotel_margin_type', 'percentage');
            $hotelProfit = 0.0;
            $hotelProviderPrice = $baseTotal;
            if ($hotelMargin > 0) {
                if ($hotelMarginType === 'fixed') {
                    $hotelProfit = $hotelMargin;
                    $hotelProviderPrice = max(0.0, $baseTotal - $hotelProfit);
                } else {
                    $hotelProviderPrice = $baseTotal / (1 + ($hotelMargin / 100));
                    $hotelProfit = $baseTotal - $hotelProviderPrice;
                }
            }

            $finalTotal = $baseTotal + $insuranceAmount;

            $hotelBooking = \App\Models\HotelBooking::create([
                'user_id'   => auth()->id(),
                'hotel_name'  => $request->get('hotelName', 'Hotel Booking'),
                'hotel_id'    => $request->get('hotelId', 'N/A'),
                'city_name'   => $request->get('cityName'),
                'country_name' => $request->get('countryName'),
                'check_in'    => $request->get('checkIn'),
                'check_out'   => $request->get('checkOut'),
                'rooms'       => $rooms,
                'adults'      => (int) $request->get('adults', 1),
                'childs'      => (int) $request->get('childs', 0),
                'total_price' => $finalTotal,
                'provider_price' => round($hotelProviderPrice, 2),
                'platform_profit' => round($hotelProfit, 2),
                'insurance_quote_id' => $insuranceQuoteId,
                'insurance_amount' => $insuranceAmount,
                'currency'    => $request->get('currency', 'SAR'),
                'status'      => $initialStatus,
                'reference_num' => $referenceNum,
                'supplier_confirmation_num' => $supplierConfirmationNum,
                'session_id'  => $request->get('sessionId'),
                'product_id'  => $request->get('productId'),
                'token_id'    => $request->get('tokenId'),
                'rate_basis_id' => $request->get('rateBasisId'),
                'pax_details' => $paxDetails,
                'contact_email' => $request->get('customerEmail'),
                'contact_phone' => $cleanedPhone ?: $rawPhone,
                'room_name'   => $request->get('roomName'),
                'board_type'  => $request->get('boardType'),
            ]);

            // Save individual passengers
            foreach ($paxDetails as $room) {
                $roomPax = $room['pax'] ?? [];
                foreach ($roomPax as $pax) {
                    $isMinor = isset($pax['type']) && in_array(strtoupper((string)$pax['type']), ['CH', 'INF', 'CHILD', 'INFANT'], true);
                    if (!empty($pax['passenger_type'])) {
                        $type = strtolower((string)$pax['passenger_type']);
                    } elseif ($isMinor) {
                        $paxAgeVal = isset($pax['Age']) && $pax['Age'] !== '' ? (int)$pax['Age'] : null;
                        $type = ($paxAgeVal !== null && $paxAgeVal < 2) ? 'infant' : 'child';
                    } else {
                        $type = 'adult';
                    }
                    $title = $pax['Title'] ?? ($isMinor ? 'Master' : 'Mr');
                    if ($isMinor && in_array(strtoupper($title), ['MR', 'MR.'])) {
                        $title = 'Master';
                    }
                    \App\Models\BookingPassenger::create([
                        'hotel_booking_id' => $hotelBooking->id,
                        'name'             => $title . ' ' . ($pax['FirstName'] ?? '') . ' ' . ($pax['LastName'] ?? ''),
                        'first_name'       => $pax['FirstName'] ?? '',
                        'last_name'        => $pax['LastName'] ?? '',
                        'title'            => $title,
                        'dob'              => $pax['dob'] ?? null,
                        'nationality'      => $pax['nationality'] ?? null,
                        'passenger_type'   => $type,
                    ]);
                }
            }

            return redirect()->route('hotels.payment.select', ['booking_id' => $hotelBooking->id]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Local Hotel Save Error: ' . $e->getMessage());
            return back()->with('error', __('Local save failed: :msg', ['msg' => $e->getMessage()]))->withInput();
        }
    }

    /**
     * Resume Hotel Booking after Login
     */
    public function resumeHotelBooking(Request $request)
    {
        if (session()->has('pending_hotel_booking')) {
            $pendingData = session()->pull('pending_hotel_booking');
            $request->replace($pendingData);
            return $this->processHotelBooking($request);
        }
        return redirect()->route('hotels');
    }

    /**
     * Hotel Payment Method Selection Page
     */
    public function hotelSelectPayment(Request $request, $booking_id)
    {
        $booking = \App\Models\HotelBooking::where('id', $booking_id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        if ($booking->status === 'confirmed') {
            return redirect()->route('customer.bookings.show', ['id' => $booking_id, 'type' => 'hotel'])
                ->with('info', __('This hotel booking is already paid and confirmed.'));
        }

        if ($booking->status === 'cancelled' || ($booking->status === 'pending' && $booking->created_at->diffInMinutes(now()) >= 10)) {
            if ($booking->status !== 'cancelled') {
                $booking->update(['status' => 'cancelled']);
            }
            return redirect()->route('hotels')
                ->with('error', app()->getLocale() == 'ar'
                    ? 'عذراً، انتهت صلاحية هذا الحجز نظراً لتجاوز مهلة الـ 10 دقائق المحددة للدفع. يرجى إعادة البحث واختيار الغرفة مجدداً.'
                    : 'Sorry, this hotel booking has expired (10-minute payment limit). Please search and book again.');
        }

        return view('frontend.hotels.payment_select', compact('booking'));
    }

    /**
     * Flight Search Results
     */
    public function flightResults(Request $request)
    {
        @set_time_limit(120);

        $from = strtoupper(trim((string)$request->get('from', '')));
        $to = strtoupper(trim((string)$request->get('to', '')));

        if (empty($from) || empty($to)) {
            $msg = app()->getLocale() == 'ar'
                ? 'يرجى تحديد مطار المغادرة ومطار الوصول.'
                : 'Please select both departure and arrival airports.';
            if ($request->ajax() || $request->get('ajax') == '1') {
                return view('frontend.flights.results_partial', [
                    'results' => [],
                    'searchParams' => $request->all(),
                    'customErrorMessage' => $msg
                ]);
            }
            return redirect()->route('flights')->with('error', $msg);
        }

        if ($from === $to) {
            $msg = app()->getLocale() == 'ar'
                ? 'لا يمكن أن تكون نقطة المغادرة ونقطة الوصول نفس المطار. يرجى اختيار وجهة مختلفة.'
                : 'Departure and arrival airports cannot be the same. Please select different destinations.';
            if ($request->ajax() || $request->get('ajax') == '1') {
                return view('frontend.flights.results_partial', [
                    'results' => [],
                    'searchParams' => $request->all(),
                    'customErrorMessage' => $msg
                ]);
            }
            return redirect()->route('flights')->with('error', $msg);
        }

        $journeyType = $request->get('journeyType', 'OneWay');
        $departDate = $request->get('departDate');
        $returnDate = $request->get('returnDate');

        // Automatically infer Return if returnDate is present
        if (!empty($returnDate) && $journeyType !== 'Return') {
            $journeyType = 'Return';
        }

        // Sanitize & enforce returnDate >= departDate for Return trips
        if ($journeyType === 'Return' && $returnDate && $departDate) {
            if ($returnDate < $departDate) {
                $returnDate = $departDate;
            }
        }

        $originDestInfo = [
            'departureDate'          => $departDate,
            'airportOriginCode'      => $request->get('from'),
            'airportDestinationCode' => $request->get('to'),
        ];

        if ($journeyType === 'Return' && !empty($returnDate)) {
             $originDestInfo['returnDate'] = $returnDate;
        }

        // Prepare search request for Travelopro
        $searchData = [
            'journeyType'           => $journeyType,
            'class'                 => $request->get('class', 'Economy'),
            'adults'                => (int)$request->get('adults', 1),
            'childs'                => (int)$request->get('childs', 0),
            'infants'               => (int)$request->get('infants', 0),
            'OriginDestinationInfo' => [$originDestInfo]
        ];

        $results = $this->traveloproService->searchFlights($searchData);

        // Extract itineraries; if error or timeout occurs, treat gracefully as 0 flights
        $itineraries = $results['AirSearchResponse']['AirSearchResult']['FareItineraries'] ?? [];
        if (!empty($itineraries) && !isset($itineraries[0])) {
            $itineraries = [$itineraries];
        }

        $params = $request->all();
        $params['journeyType'] = $journeyType;
        if ($journeyType === 'Return' && $returnDate) {
            $params['returnDate'] = $returnDate;
        }

        // If AJAX request, return partial view only
        if ($request->ajax() || $request->get('ajax') == '1') {
            return view('frontend.flights.results_partial', [
                'results' => $results,
                'searchParams' => $params
            ]);
        }

        return view('frontend.flights.results', [
            'results' => $results,
            'searchParams' => $params
        ]);
    }

    /**
     * Flight Revalidate & Details before booking
     */
    public function flightRevalidate(Request $request)
    {
        $data = $request->all();
        $revalidate = $this->traveloproService->validateFare($data);
        
        return response()->json($revalidate);
    }

    /**
     * Fetch Flight Fare Rules
     */
    public function getFareRules(Request $request)
    {
        $sessionId = $request->input('session_id');
        $fareSourceCode = $request->input('fare_source_code');
        $inboundCode = $request->input('fare_source_code_inbound');

        if (empty($sessionId) || empty($fareSourceCode)) {
            return response()->json([
                'success' => false,
                'message' => __('Session ID and Fare Source Code are required.')
            ], 422);
        }

        try {
            $result = $this->traveloproService->getFareRules([
                'session_id' => $sessionId,
                'fare_source_code' => $fareSourceCode,
                'fare_source_code_inbound' => $inboundCode,
            ]);

            if (isset($result['status']) && $result['status'] === 'error') {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'] ?? __('Failed to retrieve fare rules.'),
                    'details' => $result['details'] ?? null
                ], 200);
            }

            // Extract the result node from possible Travelopro API response versions
            $resNode = $result['FareRules1_1Response']['FareRules1_1Result'] 
                    ?? ($result['FareRulesResponse']['FareRulesResult'] 
                    ?? ($result['AirFareRulesResponse']['AirFareRulesResult'] 
                    ?? $result));

            // Extract BaggageInfos
            $baggageList = [];
            $rawBaggage = $resNode['BaggageInfos'] ?? [];
            if (isset($rawBaggage['BaggageInfo'])) {
                $rawBaggage = isset($rawBaggage['BaggageInfo'][0]) ? $rawBaggage['BaggageInfo'] : [$rawBaggage['BaggageInfo']];
            }
            if (is_array($rawBaggage)) {
                foreach ($rawBaggage as $bItem) {
                    $b = $bItem['BaggageInfo'] ?? $bItem;
                    if (!empty($b) && is_array($b)) {
                        $baggageList[] = [
                            'flight_no' => $b['FlightNo'] ?? '',
                            'departure' => $b['Departure'] ?? '',
                            'arrival' => $b['Arrival'] ?? '',
                            'baggage' => $b['Baggage'] ?? '',
                        ];
                    }
                }
            }

            // Extract FareRules
            $rulesList = [];
            $rawRules = $resNode['FareRules'] ?? ($resNode['FareRule'] ?? ($resNode['RuleDetails'] ?? []));
            if (isset($rawRules['FareRule'])) {
                $rawRules = isset($rawRules['FareRule'][0]) ? $rawRules['FareRule'] : [$rawRules['FareRule']];
            }
            if (is_array($rawRules)) {
                foreach ($rawRules as $rItem) {
                    $r = $rItem['FareRule'] ?? $rItem;
                    if (!empty($r) && is_array($r)) {
                        $rulesList[] = [
                            'airline' => $r['Airline'] ?? '',
                            'city_pair' => $r['CityPair'] ?? '',
                            'category' => $r['Category'] ?? 'GENERAL',
                            'rules' => $r['Rules'] ?? ($r['RuleDetails'] ?? ($r['Text'] ?? '')),
                        ];
                    }
                }
            }

            // Check if any rule actually has textual content
            $hasValidText = false;
            foreach ($rulesList as $rItem) {
                if (!empty(trim((string)($rItem['rules'] ?? '')))) {
                    $hasValidText = true;
                    break;
                }
            }

            $newFareSourceCode = $result['_resolved_fare_source_code'] ?? null;
            unset($result['_resolved_fare_source_code']);

            // If no detailed textual rules were returned and we haven't already resolved a new revalidated code,
            // fallback to revalidating once more to obtain official GDS tariff rules.
            if (!$hasValidText && empty($newFareSourceCode)) {
                try {
                    $revalidate = $this->traveloproService->validateFare([
                        'session_id' => $sessionId,
                        'fare_source_code' => $fareSourceCode,
                        'fare_source_code_inbound' => $inboundCode
                    ]);

                    $revalResult = $revalidate['AirRevalidateResponse']['AirRevalidateResult'] ?? [];
                    $valItin = $revalResult['FareItineraries']['FareItinerary'] 
                        ?? ($revalResult['FareItineraries'][0] ?? null);
                    $newFareSource = $valItin['AirItineraryFareInfo']['FareSourceCode'] ?? null;

                    if (!empty($newFareSource) && $newFareSource !== $fareSourceCode) {
                        $newFareSourceCode = $newFareSource;
                        $revalResultRules = $this->traveloproService->getFareRules([
                            'session_id' => $sessionId,
                            'fare_source_code' => $newFareSource,
                            'fare_source_code_inbound' => $inboundCode,
                        ]);

                        if (!isset($revalResultRules['status']) || $revalResultRules['status'] !== 'error') {
                            $resNode2 = $revalResultRules['FareRules1_1Response']['FareRules1_1Result'] 
                                     ?? ($revalResultRules['FareRulesResponse']['FareRulesResult'] 
                                     ?? ($revalResultRules['AirFareRulesResponse']['AirFareRulesResult'] 
                                     ?? $revalResultRules));

                            $newRulesList = [];
                            $rawRules2 = $resNode2['FareRules'] ?? ($resNode2['FareRule'] ?? ($resNode2['RuleDetails'] ?? []));
                            if (isset($rawRules2['FareRule'])) {
                                $rawRules2 = isset($rawRules2['FareRule'][0]) ? $rawRules2['FareRule'] : [$rawRules2['FareRule']];
                            }
                            if (is_array($rawRules2)) {
                                foreach ($rawRules2 as $rItem) {
                                    $r = $rItem['FareRule'] ?? $rItem;
                                    if (!empty($r) && is_array($r)) {
                                        $newRulesList[] = [
                                            'airline' => $r['Airline'] ?? '',
                                            'city_pair' => $r['CityPair'] ?? '',
                                            'category' => $r['Category'] ?? 'GENERAL',
                                            'rules' => $r['Rules'] ?? ($r['RuleDetails'] ?? ($r['Text'] ?? '')),
                                        ];
                                    }
                                }
                            }

                            if (!empty($newRulesList)) {
                                $rulesList = $newRulesList;
                                $result = $revalResultRules;

                                if (empty($baggageList)) {
                                    $rawBaggage2 = $resNode2['BaggageInfos'] ?? [];
                                    if (isset($rawBaggage2['BaggageInfo'])) {
                                        $rawBaggage2 = isset($rawBaggage2['BaggageInfo'][0]) ? $rawBaggage2['BaggageInfo'] : [$rawBaggage2['BaggageInfo']];
                                    }
                                    if (is_array($rawBaggage2)) {
                                        foreach ($rawBaggage2 as $bItem) {
                                            $b = $bItem['BaggageInfo'] ?? $bItem;
                                            if (!empty($b) && is_array($b)) {
                                                $baggageList[] = [
                                                    'flight_no' => $b['FlightNo'] ?? '',
                                                    'departure' => $b['Departure'] ?? '',
                                                    'arrival' => $b['Arrival'] ?? '',
                                                    'baggage' => $b['Baggage'] ?? '',
                                                ];
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                } catch (\Exception $ex) {
                    Log::warning('Fare rules auto-revalidation exception: ' . $ex->getMessage());
                }
            }

            return response()->json([
                'success' => true,
                'data' => $result,
                'baggage_infos' => $baggageList,
                'fare_rules' => $rulesList,
                'new_fare_source_code' => $newFareSourceCode,
            ]);
        } catch (\Exception $e) {
            Log::error('Frontend Fare Rules Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 200);
        }
    }

    /**
     * Flight Booking Form
     */
    public function flightBookingForm(Request $request)
    {
        if (auth()->check() && !auth()->user()->canBookDirectly()) {
            return redirect()->route('flights')->with('error', app()->getLocale() == 'ar' 
                ? 'عذراً، حسابات الوكلاء والمسؤولين مخصصة لإدارة العمليات ولا يمكنها إجراء حجوزات استهلاكية مباشرة. يرجى استخدام حساب عميل.' 
                : 'Agent and Admin accounts are not permitted to make direct consumer bookings. Please use a customer account.');
        }

        if (auth()->check() && !auth()->user()->isProfileComplete()) {
            session()->put('url.intended', url()->full());
            return redirect()->route('profile.complete.form');
        }

        // Validate the fare before proceeding
        $revalidatePayload = [
            'session_id' => $request->get('session_id'),
            'fare_source_code' => $request->get('fare_source_code'),
        ];
        if ($request->filled('fare_source_code_inbound')) {
            $revalidatePayload['fare_source_code_inbound'] = $request->get('fare_source_code_inbound');
        }

        $revalidate = $this->traveloproService->validateFare($revalidatePayload);

        if (isset($revalidate['status']) && $revalidate['status'] === 'error') {
            return redirect()->route('flights')->with('error', __('Fare is no longer available.'));
        }

        $result = $revalidate['AirRevalidateResponse']['AirRevalidateResult'] ?? [];
        $isValid = $result['IsValid'] ?? false;

        if ($isValid !== true && $isValid !== 'true' && $isValid !== 'True') {
            return redirect()->route('flights')->with('error', __('Fare is no longer valid or available.'));
        }

        $details = $request->all();
        
        // Correct path for IsPassportMandatory
        $isPassport = $result['FareItineraries']['FareItinerary']['IsPassportMandatory'] ?? null;
        if ($isPassport === null && isset($result['FareItineraries']['FareItinerary'][0]['IsPassportMandatory'])) {
            $isPassport = $result['FareItineraries']['FareItinerary'][0]['IsPassportMandatory'];
        }
        if ($isPassport === null && isset($result['IsPassportMandatory'])) {
            $isPassport = $result['IsPassportMandatory'];
        }
        
        // If Travelopro returns null, manually check if it's an international flight
        if ($isPassport === null && isset($details['from']) && isset($details['to'])) {
            $originAirport = \App\Models\Airport::where('airport_code', $details['from'])->first();
            $destAirport = \App\Models\Airport::where('airport_code', $details['to'])->first();
            
            if ($originAirport && $destAirport) {
                // If countries differ, it's international, so passport is mandatory
                if ($originAirport->country_code !== $destAirport->country_code) {
                    $isPassport = true;
                } else {
                    $isPassport = false;
                }
            }
        }
        
        // Normalize boolean string
        $details['IsPassportMandatory'] = ($isPassport === true || $isPassport === 'true' || $isPassport === '1' || $isPassport === 1) ? 'true' : 'false';
        
        $details['visual_seat_map'] = \App\Models\Setting::get('visual_seat_map', '1');

        $searchPrice = round(floatval($request->get('total_amount', 0)), 2);
        $validatedItin = $this->traveloproService->extractFirstItinerary(is_array($result) ? $result : []);
        $resultInbound = $revalidate['AirRevalidateResponse']['AirRevalidateResultInbound'] ?? null;
        $inboundItin = is_array($resultInbound) ? $this->traveloproService->extractFirstItinerary($resultInbound) : null;

        // Extract authoritative revalidated total (summing outbound + inbound for domestic split round-trips)
        $outboundAmount = $validatedItin['AirItineraryFareInfo']['ItinTotalFares']['TotalFare']['Amount']
            ?? ($result['FareItineraries']['FareItinerary']['AirItineraryFareInfo']['ItinTotalFares']['TotalFare']['Amount'] ?? null);
        $inboundAmount = $inboundItin['AirItineraryFareInfo']['ItinTotalFares']['TotalFare']['Amount'] ?? null;

        if (is_numeric($outboundAmount)) {
            $combinedTotal = (float) $outboundAmount + (is_numeric($inboundAmount) ? (float) $inboundAmount : 0.0);
            $details['total_amount'] = number_format($combinedTotal, 2, '.', '');
        }

        // Flag genuine airline fare updates between search results and revalidation
        $revalidatedPrice = round(floatval($details['total_amount'] ?? 0), 2);
        $details['price_changed'] = false;
        if ($searchPrice > 0 && $revalidatedPrice > 0 && abs($revalidatedPrice - $searchPrice) > 0.01) {
            $details['price_changed'] = true;
            $details['previous_total_amount'] = number_format($searchPrice, 2, '.', '');
        }

        // IMPORTANT: Validate Fare returns a new FareSourceCode that MUST be used for ExtraServices and Booking!
        if ($validatedItin && isset($validatedItin['AirItineraryFareInfo']['FareSourceCode'])) {
            $details['fare_source_code'] = $validatedItin['AirItineraryFareInfo']['FareSourceCode'];
        } elseif (isset($result['FareItineraries']['FareItinerary']['AirItineraryFareInfo']['FareSourceCode'])) {
            $details['fare_source_code'] = $result['FareItineraries']['FareItinerary']['AirItineraryFareInfo']['FareSourceCode'];
        }

        // Fare Type from revalidation or request
        if ($validatedItin && isset($validatedItin['AirItineraryFareInfo']['FareType'])) {
            $details['fareType'] = $validatedItin['AirItineraryFareInfo']['FareType'];
        } elseif ($validatedItin && isset($validatedItin['FareType'])) {
            $details['fareType'] = $validatedItin['FareType'];
        } elseif ($request->filled('fareType')) {
            $details['fareType'] = $request->get('fareType');
        }

        // Check Inbound Fare Source Code for Domestic Round-Trip flights
        if ($inboundItin && isset($inboundItin['AirItineraryFareInfo']['FareSourceCode'])) {
            $details['fare_source_code_inbound'] = $inboundItin['AirItineraryFareInfo']['FareSourceCode'];
        } elseif ($request->filled('fare_source_code_inbound')) {
            $details['fare_source_code_inbound'] = $request->get('fare_source_code_inbound');
        }

        // Also check if there is a new SessionId
        if (isset($revalidate['SessionId'])) {
            $details['session_id'] = $revalidate['SessionId'];
        } elseif (isset($revalidate['AirRevalidateResponse']['SessionId'])) {
            $details['session_id'] = $revalidate['AirRevalidateResponse']['SessionId'];
        }

        // Cache authoritative server-validated flight fare so processFlightBooking cannot be price-tampered
        if (!empty($details['session_id']) && !empty($details['fare_source_code']) && !empty($details['total_amount'])) {
            $flightPriceKey = 'flight_verified_price_' . md5($details['session_id'] . '|' . $details['fare_source_code']);
            $verifiedFlightFare = (float) $details['total_amount'];
            session([$flightPriceKey => $verifiedFlightFare]);
            \Illuminate\Support\Facades\Cache::put($flightPriceKey, $verifiedFlightFare, now()->addMinutes(30));
        }

        // Pre-fetch Fare Rules using the NEW revalidated fareSourceCode (matches Travelopro required flow: revalidate -> fare_rules -> extra_services -> booking)
        if (!empty($details['session_id']) && !empty($details['fare_source_code'])) {
            try {
                $this->traveloproService->getFareRules([
                    'session_id' => $details['session_id'],
                    'fare_source_code' => $details['fare_source_code'],
                    'fare_source_code_inbound' => $details['fare_source_code_inbound'] ?? null,
                ]);
            } catch (\Throwable $e) {
                Log::warning('Pre-booking fare_rules fetch skipped: ' . $e->getMessage());
            }
        }

        // Enrich itinerary / segments / return date if available in validate response
        if ($validatedItin && isset($validatedItin['OriginDestinationOptions'])) {
            $valOptions = $validatedItin['OriginDestinationOptions'];
            if (isset($valOptions['OriginDestinationOption'])) {
                $valOptions = [$valOptions];
            }
            if (is_array($valOptions) && count($valOptions) > 1) {
                $details['journeyType'] = 'Return';
                if (empty($details['returnDate'])) {
                    $retSegs = isset($valOptions[1]['OriginDestinationOption']['FlightSegment']) ? [$valOptions[1]['OriginDestinationOption']] : ($valOptions[1]['OriginDestinationOption'] ?? []);
                    if (!empty($retSegs)) {
                        $details['returnDate'] = \Carbon\Carbon::parse($retSegs[0]['FlightSegment']['DepartureDateTime'] ?? now())->format('Y-m-d');
                    }
                }
            }
        }

        // Populate Refundability, Penalties, and Fare Basis from revalidation or request
        if ($validatedItin) {
            $fareInfo = $validatedItin['AirItineraryFareInfo'] ?? [];
            if (!empty($fareInfo['IsRefundable'])) {
                $details['refundable'] = $fareInfo['IsRefundable'];
            }
            
            $fb = $fareInfo['FareBreakdown'] ?? [];
            $firstFb = isset($fb[0]) ? $fb[0] : (isset($fb['FareBreakdown']) ? (isset($fb['FareBreakdown'][0]) ? $fb['FareBreakdown'][0] : $fb['FareBreakdown']) : $fb);
            
            if (isset($firstFb['PenaltyDetails'])) {
                $pd = $firstFb['PenaltyDetails'];
                if (isset($pd['RefundAllowed'])) {
                    $details['refund_allowed'] = $pd['RefundAllowed'] ? 'true' : 'false';
                }
                if (isset($pd['RefundPenaltyAmount'])) {
                    $details['refund_penalty'] = $pd['RefundPenaltyAmount'];
                }
                if (isset($pd['ChangeAllowed'])) {
                    $details['change_allowed'] = $pd['ChangeAllowed'] ? 'true' : 'false';
                }
                if (isset($pd['ChangePenaltyAmount'])) {
                    $details['change_penalty'] = $pd['ChangePenaltyAmount'];
                }
            }
            if (!empty($firstFb['FareBasisCode'])) {
                $details['fare_basis'] = $firstFb['FareBasisCode'];
            }
        }

        // Fallbacks from request query params
        if (empty($details['refundable']) && $request->filled('refundable')) {
            $details['refundable'] = $request->get('refundable');
        }
        if (empty($details['refund_allowed']) && $request->filled('refund_allowed')) {
            $details['refund_allowed'] = $request->get('refund_allowed');
        }
        if (empty($details['refund_penalty']) && $request->filled('refund_penalty')) {
            $details['refund_penalty'] = $request->get('refund_penalty');
        }
        if (empty($details['change_allowed']) && $request->filled('change_allowed')) {
            $details['change_allowed'] = $request->get('change_allowed');
        }
        if (empty($details['change_penalty']) && $request->filled('change_penalty')) {
            $details['change_penalty'] = $request->get('change_penalty');
        }
        if (empty($details['fare_basis']) && $request->filled('fare_basis')) {
            $details['fare_basis'] = $request->get('fare_basis');
        }

        // Sanitize string attributes: guarantee they are scalar strings and never arrays
        foreach (['fare_basis', 'refundable', 'refund_allowed', 'refund_penalty', 'change_allowed', 'change_penalty', 'baggage', 'airline', 'flight_class', 'from', 'to'] as $key) {
            if (isset($details[$key]) && is_array($details[$key])) {
                $details[$key] = implode('/', array_filter($details[$key], 'is_scalar'));
            }
        }

        $countries = \App\Models\Country::all();
        
        return view('frontend.flights.booking', [
            'details' => $details,
            'countries' => $countries
        ]);
    }

    /**
     * Process Flight Booking
     */
    public function processFlightBooking(Request $request)
    {
        if (!auth()->check()) {
            session()->put('pending_flight_booking', $request->all());
            session()->put('url.intended', route('flights.book.process.resume'));
            return redirect()->route('login');
        }

        if (auth()->check() && !auth()->user()->canBookDirectly()) {
            return redirect()->route('flights')->with('error', app()->getLocale() == 'ar' 
                ? 'عذراً، حسابات الوكلاء والمسؤولين مخصصة لإدارة العمليات ولا يمكنها إجراء حجوزات استهلاكية مباشرة. يرجى استخدام حساب عميل.' 
                : 'Agent and Admin accounts are not permitted to make direct consumer bookings. Please use a customer account.');
        }

        // Validate Contact Details (Phone & Email)
        $customerEmail = trim($request->input('customerEmail', ''));
        $customerPhone = trim($request->input('customerPhone', ''));

        if (empty($customerEmail) || !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
            $msg = app()->getLocale() == 'ar'
                ? 'يرجى إدخال بريد إلكتروني صحيح لاستلام تفاصيل الحجز وتذاكر الطيران.'
                : 'Please enter a valid email address to receive your flight booking confirmation and e-tickets.';
            return back()->with('error', $msg)->withInput();
        }

        if (empty($customerPhone) || !preg_match('/^(\+?[0-9]{1,4}[\s-]?)?[0-9]{7,15}$/', $customerPhone)) {
            $msg = app()->getLocale() == 'ar'
                ? 'يرجى إدخال رقم هاتف صحيح للتواصل (من 7 إلى 15 رقماً).'
                : 'Please enter a valid contact phone number (7 to 15 digits).';
            return back()->with('error', $msg)->withInput();
        }

        // Sitata compliance: affirmative acceptance of disclaimer & policy documents before booking with insurance
        if ($request->get('include_insurance') == '1' && !$request->boolean('insurance_consent')) {
            $msg = app()->getLocale() == 'ar'
                ? 'يرجى مراجعة إخلاء المسؤولية ومستندات وثيقة التأمين والموافقة عليها قبل المتابعة.'
                : 'Please review and accept the travel insurance disclaimer and policy documents before continuing.';
            return back()->with('error', $msg)->withInput();
        }

        // Sanitize phone and sync with user profile if previously missing/invalid
        $cleanedFlightPhone = preg_replace('/[^\+0-9]/', '', $customerPhone);
        if (auth()->check()) {
            $u = auth()->user();
            if (empty($u->phone) || in_array(trim($u->phone), ['-', '--', 'N/A'])) {
                $u->update(['phone' => $cleanedFlightPhone]);
            }
        }

        // Validate Passenger DOB & Passport Expiration Dates
        $passengers = $request->input('passengers', []);
        $isPassportMandatory = $request->input('IsPassportMandatory') === 'true' || $request->input('IsPassportMandatory') === '1' || $request->input('IsPassportMandatory') === true;
        $departDateStr = $request->input('departDate');
        $returnDateStr = $request->input('returnDate');
        $departDate = $departDateStr ? \Carbon\Carbon::parse($departDateStr)->startOfDay() : \Carbon\Carbon::today();
        $lastTravelDate = $returnDateStr ? \Carbon\Carbon::parse($returnDateStr)->startOfDay() : $departDate->copy();

        if (is_array($passengers)) {
            foreach ($passengers as $idx => $pax) {
                $paxType = strtolower(trim($pax['type'] ?? 'adult'));
                $dob = trim((string)($pax['dob'] ?? ''));
                $expiry = $pax['passport_expiry_date'] ?? ($pax['passport_expiry'] ?? null);
                $passportNo = trim($pax['passport_no'] ?? '');
                $issueCountry = trim($pax['passport_issue_country'] ?? '');
                $paxNum = $idx + 1;
                $paxName = trim(($pax['first_name'] ?? '') . ' ' . ($pax['last_name'] ?? ''));
                $paxLabel = $paxName ? "($paxName)" : "#$paxNum";

                // Validate Date of Birth (DOB)
                if (empty($dob)) {
                    $msg = app()->getLocale() == 'ar'
                        ? "يرجى إدخال تاريخ الميلاد للمسافر $paxLabel."
                        : "Please enter the date of birth for passenger $paxLabel.";
                    return back()->with('error', $msg)->withInput();
                }

                try {
                    $dobCarbon = \Carbon\Carbon::parse($dob)->startOfDay();
                    if ($dobCarbon->gt(\Carbon\Carbon::today())) {
                        $msg = app()->getLocale() == 'ar'
                            ? "تاريخ الميلاد للمسافر $paxLabel لا يمكن أن يكون في المستقبل."
                            : "Date of birth for passenger $paxLabel cannot be in the future.";
                        return back()->with('error', $msg)->withInput();
                    }

                    if ($paxType === 'infant') {
                        // Must be strictly under 2 years old on the last travel date
                        $infantMinDob = $lastTravelDate->copy()->subYears(2)->addDay();
                        if ($dobCarbon->lt($infantMinDob)) {
                            $msg = app()->getLocale() == 'ar'
                                ? "تاريخ ميلاد الرضيع $paxLabel ($dob) غير صالح. يجب أن يكون عمر الرضيع أقل من سنتين في تاريخ الرحلة."
                                : "Invalid Infant DOB for $paxLabel ($dob). Infant must be under 2 years old on the travel date.";
                            return back()->with('error', $msg)->withInput();
                        }
                    } elseif ($paxType === 'child') {
                        $childMinDob = $lastTravelDate->copy()->subYears(12)->addDay();
                        $childMaxDob = $departDate->copy()->subYears(2);
                        if ($dobCarbon->lt($childMinDob) || $dobCarbon->gt($childMaxDob)) {
                            $msg = app()->getLocale() == 'ar'
                                ? "تاريخ ميلاد الطفل $paxLabel ($dob) غير صالح. يجب أن يكون عمر الطفل بين سنتين و 12 سنة في تاريخ الرحلة."
                                : "Invalid Child DOB for $paxLabel ($dob). Child must be between 2 and 12 years old on the travel date.";
                            return back()->with('error', $msg)->withInput();
                        }
                    } elseif ($paxType === 'adult') {
                        $adultMaxDob = $departDate->copy()->subYears(12);
                        if ($dobCarbon->gt($adultMaxDob)) {
                            $msg = app()->getLocale() == 'ar'
                                ? "تاريخ ميلاد البالغ $paxLabel ($dob) غير صالح. يجب أن يكون عمر البالغ 12 سنة فأكثر."
                                : "Invalid Adult DOB for $paxLabel ($dob). Adult must be at least 12 years old.";
                            return back()->with('error', $msg)->withInput();
                        }
                    }
                } catch (\Exception $e) {
                    $msg = app()->getLocale() == 'ar'
                        ? "صيغة تاريخ الميلاد غير صالحة للمسافر $paxLabel."
                        : "Invalid date of birth format for passenger $paxLabel.";
                    return back()->with('error', $msg)->withInput();
                }

                if ($isPassportMandatory) {
                    if (empty($passportNo)) {
                        $msg = app()->getLocale() == 'ar'
                            ? "يرجى إدخال رقم جواز السفر للمسافر $paxLabel."
                            : "Please enter the passport number for passenger $paxLabel.";
                        return back()->with('error', $msg)->withInput();
                    }

                    if (empty($issueCountry)) {
                        $msg = app()->getLocale() == 'ar'
                            ? "يرجى اختيار دولة إصدار جواز السفر للمسافر $paxLabel."
                            : "Please select the passport issue country for passenger $paxLabel.";
                        return back()->with('error', $msg)->withInput();
                    }

                    if (empty($expiry)) {
                        $msg = app()->getLocale() == 'ar'
                            ? "يرجى إدخال تاريخ انتهاء جواز السفر للمسافر $paxLabel."
                            : "Please enter the passport expiry date for passenger $paxLabel.";
                        return back()->with('error', $msg)->withInput();
                    }
                }

                if (!empty($expiry)) {
                    try {
                        $expiryCarbon = \Carbon\Carbon::parse($expiry)->startOfDay();
                        if ($expiryCarbon->isPast() || $expiryCarbon->isToday()) {
                            $msg = app()->getLocale() == 'ar'
                                ? "جواز السفر للمسافر $paxLabel منتهي الصلاحية ($expiry). لا يمكن إتمام الحجز بجواز سفر منتهي، يرجى إدخال تاريخ انتهاء ساري المفعول."
                                : "Passport for passenger $paxLabel is expired ($expiry). Flight booking cannot be completed with an expired passport. Please enter a valid expiration date.";
                            return back()->with('error', $msg)->withInput();
                        }

                        if ($departDate && $expiryCarbon->lt($departDate)) {
                            $msg = app()->getLocale() == 'ar'
                                ? "تاريخ انتهاء جواز السفر للمسافر $paxLabel ($expiry) ينتهي قبل موعد الرحلة ($departDateStr). يرجى تقديم جواز سفر سارٍ خلال فترة السفر."
                                : "Passport for passenger $paxLabel expires ($expiry) before departure date ($departDateStr). Please provide a valid passport for travel.";
                            return back()->with('error', $msg)->withInput();
                        }
                    } catch (\Exception $e) {
                        $msg = app()->getLocale() == 'ar'
                            ? "تاريخ انتهاء الجواز غير صالح للمسافر $paxLabel."
                            : "Invalid passport expiry date for passenger $paxLabel.";
                        return back()->with('error', $msg)->withInput();
                    }
                }
            }
        }

        // 1. Call Travelopro Create Booking
        $result = $this->traveloproService->createBooking($request->all());

        $hasError = false;
        $errorMsg = null;

        if (isset($result['status']) && $result['status'] === 'error') {
            $hasError = true;
            $errorMsg = $result['message'] ?? null;
            if (!empty($result['error'])) {
                $errorMsg .= ': ' . $result['error'];
            }
        }

        // Top-level Errors object/array from Travelopro API
        if (!empty($result['Errors'])) {
            $hasError = true;
            if (is_array($result['Errors'])) {
                $errorMsg = $result['Errors']['ErrorMessage'] 
                    ?? ($result['Errors'][0]['ErrorMessage'] 
                    ?? ($result['Errors']['Error']['ErrorMessage'] 
                    ?? null));
                if (!$errorMsg) {
                    $errorMsg = is_string($result['Errors']) ? $result['Errors'] : json_encode($result['Errors']);
                }
            } elseif (is_string($result['Errors']) && trim($result['Errors']) !== '') {
                $errorMsg = trim($result['Errors']);
            }
        }

        $bookingData = $result['BookFlightResponse'] ?? $result['CreateBookingResponse'] ?? $result['AirBookingResponse'] ?? null;
        $bookingResult = $bookingData['BookFlightResult'] ?? $bookingData['CreateBookingResult'] ?? $bookingData['AirBookingResult'] ?? ($result['AirBookingResult'] ?? []);

        // Validate Success flag (handles boolean true/false or string "true"/"false")
        $isSuccess = true;
        if (isset($bookingResult['Success'])) {
            $isSuccess = is_bool($bookingResult['Success']) 
                ? $bookingResult['Success'] 
                : (strtolower(strval($bookingResult['Success'])) === 'true');
        }

        // Validate non-empty Errors inside bookingResult
        $hasErrors = false;
        if (!empty($bookingResult['Errors'])) {
            if (is_array($bookingResult['Errors']) && count($bookingResult['Errors']) > 0) {
                $hasErrors = true;
                $extractedError = $bookingResult['Errors']['ErrorMessage'] 
                    ?? ($bookingResult['Errors'][0]['ErrorMessage'] 
                    ?? ($bookingResult['Errors'][0]['Errors']['ErrorMessage'] 
                    ?? ($bookingResult['Errors']['Error']['ErrorMessage'] 
                    ?? null)));
                if ($extractedError) {
                    $errorMsg = $extractedError;
                } elseif (empty($errorMsg)) {
                    $errorMsg = json_encode($bookingResult['Errors']);
                }
            } elseif (is_string($bookingResult['Errors']) && trim($bookingResult['Errors']) !== '') {
                $hasErrors = true;
                $errorMsg = trim($bookingResult['Errors']);
            }
        }

        $uniqueId = $bookingResult['UniqueID'] ?? $bookingResult['uniqueID'] ?? null;

        if ($hasError || !$isSuccess || $hasErrors || empty($uniqueId)) {
            Log::warning('Flight Booking Rejected / Failed: ' . json_encode($result));
            
            $userFriendlyMsg = $errorMsg ?: (app()->getLocale() == 'ar'
                ? 'عذراً، لم يعد هذا الحجز أو المقاعد متاحة لدى شركة الطيران نظراً لانتهاء صلاحية جلسة الحجز. يرجى إعادة البحث واختيار الرحلة مجدداً.'
                : 'Sorry, this flight fare or seat availability has expired with the airline due to session timeout. Please search again.');

            return back()->with('error', $userFriendlyMsg)->withInput();
        }

        // 1. Lock flight base fare against server-validated cache (prevent client total_amount tampering)
        $submittedTotal = floatval($request->get('total_amount'));
        $submittedInsHint = max(0.0, floatval($request->get('insurance_amount', 0)));
        $flightSessionId = (string) ($request->get('flight_session_id') ?? $request->get('session_id') ?? '');
        $fareSourceCode = (string) ($request->get('fare_source_code') ?? '');
        $verifiedFlightFare = null;
        if ($flightSessionId !== '' && $fareSourceCode !== '') {
            $flightPriceKey = 'flight_verified_price_' . md5($flightSessionId . '|' . $fareSourceCode);
            $cachedFare = session($flightPriceKey) ?? \Illuminate\Support\Facades\Cache::get($flightPriceKey);
            if (is_numeric($cachedFare) && (float) $cachedFare > 0) {
                $verifiedFlightFare = (float) $cachedFare;
            }
        }

        $submittedFlightFare = max(0, $submittedTotal - $submittedInsHint);
        $flightFare = $verifiedFlightFare !== null
            ? max($verifiedFlightFare, $submittedFlightFare)
            : $submittedFlightFare;

        // 2. ALWAYS resolve real Sitata insurance quote server-side when selected (never trust client insurance_amount)
        $includeInsurance = ($request->get('include_insurance') == '1');
        $insuranceAmount = 0.0;
        $insuranceQuoteId = null;
        if ($includeInsurance && $request->boolean('insurance_consent')) {
            try {
                $insuranceService = app(\App\Services\SitataInsuranceService::class);
                $rawPassengers = $request->input('passengers', []);
                $paxCount = max(1, count($rawPassengers));
                $paxDobs = array_values(array_filter(array_map(fn($p) => $p['dob'] ?? null, $rawPassengers)));
                $resolvedQuote = $insuranceService->resolveQuoteForBooking([
                    'origin_country'      => $request->get('from') ?: 'SA',
                    'destination_country' => $request->get('to'),
                    'departure_date'      => $request->get('departDate'),
                    'return_date'         => $request->get('returnDate'),
                    'trip_cost'           => $flightFare,
                    'passengers_count'    => $paxCount,
                    'passengers_dobs'     => $paxDobs,
                    'booking_type'        => 'flight',
                    'currency'            => 'SAR',
                    'user_id'             => auth()->id(),
                ], $request->filled('insurance_quote_id') ? (int) $request->input('insurance_quote_id') : null);
                $insuranceAmount = max(0.0, floatval($resolvedQuote->selling_price));
                $insuranceQuoteId = $resolvedQuote->id;
            } catch (\Throwable $e) {
                Log::warning('Flight insurance server pricing failed (continuing booking without insurance): ' . $e->getMessage());
                $insuranceAmount = 0.0;
                $insuranceQuoteId = null;
            }
        }

        // Calculate Profit Margin
        $margin = floatval(\App\Models\Setting::get('flight_margin', 0));
        $marginType = \App\Models\Setting::get('flight_margin_type', 'percentage');

        $totalAmount = $flightFare + $insuranceAmount;
        $providerPrice = $flightFare;
        
        $profit = 0;
        if ($margin > 0) {
            if ($marginType === 'fixed') {
                $profit = $margin;
                $providerPrice = max(0, $flightFare - $profit);
            } else {
                $providerPrice = $flightFare / (1 + ($margin / 100));
                $profit = $flightFare - $providerPrice;
            }
        }

        // 3. Persist in local DB (Booking model)
        try {
            $booking = \App\Models\Booking::create([
                'user_id' => auth()->id(),
                'booking_reference' => $uniqueId,
                'supplier_session_id' => $bookingResult['SessionId'] ?? ($request->get('flight_session_id') ?? 'N/A'),
                'status' => 'pending',
                'total_amount' => $totalAmount,
                'provider_price' => $providerPrice,
                'platform_profit' => $profit,
                'insurance_quote_id' => $insuranceQuoteId,
                'insurance_amount' => $insuranceAmount,
                'currency' => 'SAR',
                'contact_email' => $request->get('customerEmail'),
                'contact_phone' => $request->get('customerPhone'),
                'airline_code' => $request->get('airline') ?? ($bookingResult['Itineraries']['Itinerary'][0]['ValidatingAirlineCode'] ?? null),
                'airline_name' => $request->get('airline') ?? ($bookingResult['Itineraries']['Itinerary'][0]['ValidatingAirlineCode'] ?? null),
                'pnr_created_at' => now(),
                'ticketing_time_limit' => (function() use ($bookingResult) {
                    $rawTtl = isset($bookingResult['TicketingTimeLimit']) 
                        ? \Carbon\Carbon::parse($bookingResult['TicketingTimeLimit']) 
                        : now()->addMinutes(15);
                    $diffM = now()->diffInMinutes($rawTtl, false);
                    $buffer = $diffM > 10 ? 5 : ($diffM > 5 ? 2 : 0);
                    return $rawTtl->copy()->subMinutes($buffer);
                })(),
            ]);

            // Link API Log
            if (isset($result['_api_log_id'])) {
                \App\Models\FlightApiLog::where('id', $result['_api_log_id'])->update(['booking_id' => $booking->id]);
            }

            // 3. Structure and save Itinerary Segments
            $submittedSegments = $request->get('segments', []);
            $itineraryPayload = null;
            $flightNumber = $request->get('flight_number');

            if (!empty($submittedSegments) && is_array($submittedSegments)) {
                $legsGrouped = [];
                foreach ($submittedSegments as $s) {
                    $legIdx = (int)($s['leg_index'] ?? 0);
                    $sDep = $s['dep_datetime'] ?? (!empty($s['dep']) ? ($request->get('departDate') . 'T' . $s['dep'] . ':00') : null);
                    $sArr = $s['arr_datetime'] ?? (!empty($s['arr']) ? (($request->get('returnDate') && $legIdx > 0 ? $request->get('returnDate') : $request->get('departDate')) . 'T' . $s['arr'] . ':00') : null);
                    $sFlight = $s['flight_no'] ?? $flightNumber ?? '';
                    $sAirline = $s['airline'] ?? $request->get('airline') ?? $booking->airline_code ?? '';

                    if (empty($flightNumber) && !empty($sFlight)) {
                        $flightNumber = $sFlight;
                    }

                    $legsGrouped[$legIdx][] = [
                        'DepartureAirportLocationCode' => $s['from'] ?? '',
                        'ArrivalAirportLocationCode'   => $s['to'] ?? '',
                        'DepartureDateTime'            => $sDep,
                        'ArrivalDateTime'              => $sArr,
                        'FlightNumber'                 => $sFlight,
                        'MarketingAirlineCode'         => $sAirline,
                        'MarketingAirlineName'         => $booking->airline_name ?? $request->get('airline') ?? '',
                        'Baggage'                      => $s['baggage'] ?? null,
                        'Layover'                      => $s['layover'] ?? null,
                    ];
                }
                $segmentsPayload = [];
                foreach ($legsGrouped as $legSegs) {
                    $segmentsPayload[] = ['legs' => $legSegs];
                }
                $itineraryPayload = ['segments' => $segmentsPayload];
            }

            if (!$itineraryPayload && isset($result['AirBookingResponse']['AirBookingResult'])) {
                $itineraryPayload = $result['AirBookingResponse']['AirBookingResult'];
            }

            // Persist fare_type and is_lcc flag so post-payment ticketing calls Ticket Order API ONLY for Non-LCC bookings
            $bookedFareType = $request->get('fareType')
                ?? ($bookingResult['FareType'] ?? ($bookingResult['AirItineraryFareInfo']['FareType'] ?? 'Private'));
            $isLccBooked = \App\Services\TraveloproService::isLccFareType(is_string($bookedFareType) ? $bookedFareType : null)
                || (isset($bookingResult['IsLCC']) && filter_var($bookingResult['IsLCC'], FILTER_VALIDATE_BOOLEAN))
                || (strtoupper((string) ($bookingResult['TicketStatus'] ?? ($bookingResult['Status'] ?? ''))) === 'TICKETED');

            if (!is_array($itineraryPayload)) {
                $itineraryPayload = [];
            }
            $itineraryPayload['fare_type'] = $bookedFareType;
            $itineraryPayload['is_lcc'] = $isLccBooked;

            \App\Models\FlightBooking::create([
                'user_id' => auth()->id(),
                'booking_id' => $booking->id,
                'origin' => $request->get('from'),
                'destination' => $request->get('to'),
                'departure_date' => $request->get('departDate'),
                'return_date' => $request->get('returnDate'),
                'flight_number' => $flightNumber,
                'flight_class' => $request->get('flight_class', $request->get('class', 'Economy')),
                'adults' => (int)$request->get('adults', 1),
                'childs' => (int)$request->get('childs', 0),
                'infants' => (int)$request->get('infants', 0),
                'itinerary_data' => $itineraryPayload,
                'total_amount' => $totalAmount,
                'currency' => 'SAR',
                'extra_services' => $request->get('passengers', [])
            ]);

            // 4. Save Passengers for detailed view and ticketing
            $passengersInput = $request->get('passengers', []);
            foreach ($passengersInput as $index => $pax) {
                $passportImagePath = null;
                if ($request->hasFile("passengers.{$index}.passport_image")) {
                    $file = $request->file("passengers.{$index}.passport_image");
                    $passportImagePath = $file->store('passports', 'local');
                }

                \App\Models\BookingPassenger::create([
                    'booking_id'      => $booking->id,
                    'hotel_booking_id' => null,
                    'passenger_type'  => $pax['type'] ?? 'adult',
                    'title'           => $pax['title'] ?? 'Mr',
                    'first_name'      => $pax['first_name'] ?? '',
                    'last_name'       => $pax['last_name'] ?? '',
                    'name'            => ($pax['title'] ?? 'Mr') . ' ' . ($pax['first_name'] ?? '') . ' ' . ($pax['last_name'] ?? ''),
                    'dob'             => $pax['dob'] ?? null,
                    'passport_number' => $pax['passport_no'] ?? null,
                    'nationality'      => $pax['nationality'] ?? null,
                    'passport_issue_country' => $pax['passport_issue_country'] ?? null,
                    'passport_expiry'   => $pax['passport_expiry_date'] ?? null,
                    'passport_image'   => $passportImagePath,
                ]);
            }

            // 5. Redirect to flight-specific payment selection page
            return redirect()->route('flights.payment.select', ['booking_id' => $booking->id]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Local Flight Save Error: ' . $e->getMessage());
            return back()->with('error', __('Booking saved on provider but failed locally. Contact support. Reference: ') . ($result['AirBookingResponse']['AirBookingResult']['Pnrs']['Pnr'] ?? 'N/A'));
        }
    }

    /**
     * Resume Flight Booking after Login
     */
    public function resumeFlightBooking(Request $request)
    {
        if (session()->has('pending_flight_booking')) {
            $pendingData = session()->pull('pending_flight_booking');
            $request->replace($pendingData);
            return $this->processFlightBooking($request);
        }
        return redirect()->route('flights');
    }

    /**
     * Flight-specific Payment Selection Page
     */
    public function flightSelectPayment(Request $request, $booking_id)
    {
        $flightBooking = \App\Models\FlightBooking::with('user')->where('booking_id', $booking_id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $booking = \App\Models\Booking::where('id', $booking_id)
            ->where('user_id', auth()->id())
            ->first();

        if ($booking) {
            if ($booking->status === 'confirmed') {
                return redirect()->route('customer.bookings.show', ['id' => $booking_id, 'type' => 'flight'])
                    ->with('info', __('This flight booking is already paid and confirmed.'));
            }

            if ($booking->status === 'cancelled') {
                return redirect()->route('flights')
                    ->with('error', app()->getLocale() == 'ar'
                        ? 'عذراً، تم إلغاء هذا الحجز نظراً لانتهاء المهلة الزمنية المحددة من قبل مزود الخدمة. يرجى البحث والحجز مجدداً.'
                        : 'Sorry, this booking has been cancelled due to expiration. Please search and book again.');
            }

            if ($booking->ticketing_time_limit && now()->greaterThan($booking->ticketing_time_limit)) {
                $booking->update(['status' => 'cancelled']);
                return redirect()->route('flights')
                    ->with('error', app()->getLocale() == 'ar'
                        ? 'عذراً، انتهت المهلة المحددة لتأكيد ودفع هذا الحجز من قبل شركة الطيران. يرجى البحث والحجز مجدداً لضمان توفر المقاعد والسعر.'
                        : 'Sorry, the payment time limit for this flight has expired. Please search and book again.');
            }
        }

        return view('frontend.flights.payment_select', ['booking' => $flightBooking, 'mainBooking' => $booking]);
    }

    /**
     * Trip-specific Payment Selection Page
     */
    public function tripSelectPayment(Request $request, $booking_id)
    {
        $booking = \App\Models\TripBooking::with(['trip', 'user'])->where('id', $booking_id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        return view('frontend.trips.payment_select', compact('booking'));
    }

    /**
     * Destinations page
     */
    public function destinations()
    {
        $destinations = Country::active()
            ->withCount(['cities' => fn($q) => $q->where('active', true)])
            ->get()
            ->map(function($dest) {
                $dest->trips_count = Trip::active()->where('to_country_id', $dest->id)->count();
                return $dest;
            })
            ->sortByDesc('trips_count');

        return view('frontend.destinations', compact('destinations'));
    }

    /**
     * About page
     */
    public function about()
    {
        $stats = [
            'trips' => Trip::active()->count(),
            'destinations' => Country::active()->count(),
            'customers' => User::where('user_type', 'customer')->count(),
            'rating' => round(TripRate::avg('rate') ?? 4.8, 1),
        ];

        $questions = Question::where('active', true)->get();

        return view('frontend.about', compact('stats', 'questions'));
    }

    /**
     * Search page
     */
    public function search(Request $request)
    {
        $query = $request->get('q', '');
        
        $trips = Trip::active()
            ->with(['images', 'toCountry', 'toCity', 'rates'])
            ->where(function(\Illuminate\Database\Eloquent\Builder $q) use ($query) {
                $q->where('title_ar', 'like', "%{$query}%")
                  ->orWhere('title_en', 'like', "%{$query}%")
                  ->orWhere('description_ar', 'like', "%{$query}%")
                  ->orWhere('description_en', 'like', "%{$query}%");
            })
            ->paginate(12)
            ->withQueryString();

        return view('frontend.search', compact('trips', 'query'));
    }

    /**
     * Display dynamic page
     */
    public function showPage($slug)
    {
        $page = \App\Models\Page::where('slug', $slug)
            ->where('status', true)
            ->firstOrFail();

        return view('frontend.pages.show', compact('page'));
    }

    /**
     * Show passenger details form before booking a trip
     */
    public function tripBookingForm(Request $request)
    {
        if (auth()->check() && !auth()->user()->canBookDirectly()) {
            return redirect()->route('trips.show', $request->trip_id ?: 1)->with('error', app()->getLocale() == 'ar' 
                ? 'عذراً، حسابات الوكلاء والمسؤولين مخصصة لإدارة العمليات ولا يمكنها إجراء حجوزات استهلاكية مباشرة. يرجى استخدام حساب عميل.' 
                : 'Agent and Admin accounts are not permitted to make direct consumer bookings. Please use a customer account.');
        }

        $request->validate([
            'trip_id' => 'required|exists:trips,id',
            'tickets_count' => 'required|integer|min:1',
            'package_id' => 'nullable|exists:trip_packages,id',
            'season_id' => 'nullable|exists:trip_seasons,id',
            'occupancy_type' => 'nullable|in:single,double,triple,child',
            'booking_date' => 'nullable|date',
        ]);

        $trip = Trip::active()->with(['seasons', 'packages.prices'])->findOrFail($request->trip_id);
        
        $selectedPackage = $request->package_id ? \App\Models\TripPackage::find($request->package_id) : null;
        $selectedSeason = $request->season_id ? \App\Models\TripSeason::find($request->season_id) : null;

        $unitPrice = $trip->price;
        if ($selectedPackage && $selectedSeason && $request->occupancy_type) {
            $priceRecord = \App\Models\TripPackagePrice::where([
                'package_id' => $request->package_id,
                'season_id' => $request->season_id,
                'occupancy_type' => $request->occupancy_type
            ])->first();
            if ($priceRecord) {
                $unitPrice = $priceRecord->price;
            }
        }

        // Handle Add-ons
        $selectedAddons = [];
        $addonsCostPerPax = 0;
        if ($request->has('addons') && is_array($request->addons)) {
            $selectedAddons = \App\Models\TripAddon::whereIn('id', $request->addons)->get();
            foreach ($selectedAddons as $addon) {
                $addonsCostPerPax += $addon->extra_cost;
            }
        }

        $ticketsCount = max(1, (int) ($request->tickets_count ?? 1));
        $baseCapacity = (int) ($trip->base_capacity ?? 1);
        $extraPassengerPrice = (float) ($trip->extra_passenger_price ?? 0);

        if (!$request->package_id && $baseCapacity > 0) {
            if ($ticketsCount > $baseCapacity && $extraPassengerPrice > 0) {
                $extraPassengers = $ticketsCount - $baseCapacity;
                $totalPrice = $trip->price + ($extraPassengerPrice * $extraPassengers) + ($addonsCostPerPax * $ticketsCount);
            } else {
                $totalPrice = $trip->price + ($addonsCostPerPax * $ticketsCount);
            }
        } else {
            $totalPrice = ($unitPrice + $addonsCostPerPax) * $ticketsCount;
        }

        return view('frontend.trips.booking', [
            'trip' => $trip,
            'tickets_count' => $ticketsCount,
            'package_id' => $request->package_id,
            'season_id' => $request->season_id,
            'occupancy_type' => $request->occupancy_type,
            'selectedPackage' => $selectedPackage,
            'selectedSeason' => $selectedSeason,
            'selectedAddons' => $selectedAddons,
            'unitPrice' => $unitPrice,
            'totalPrice' => $totalPrice,
            'booking_date' => $request->booking_date,
            'notes' => $request->notes
        ]);
    }

    /**
     * Book a trip (After passing through passenger form)
     */
    public function bookTrip(Request $request)
    {
        if (!auth()->check()) {
            session()->put('pending_trip_booking', $request->all());
            session()->put('url.intended', route('trips.book.process.resume'));
            return redirect()->route('login');
        }

        if (auth()->check() && !auth()->user()->canBookDirectly()) {
            return redirect()->route('trips.index')->with('error', app()->getLocale() == 'ar' 
                ? 'عذراً، حسابات الوكلاء والمسؤولين مخصصة لإدارة العمليات ولا يمكنها إجراء حجوزات استهلاكية مباشرة. يرجى استخدام حساب عميل.' 
                : 'Agent and Admin accounts are not permitted to make direct consumer bookings. Please use a customer account.');
        }

        $request->validate([
            'trip_id' => 'required|exists:trips,id',
            'tickets_count' => 'required|integer|min:1',
            'package_id' => 'nullable|exists:trip_packages,id',
            'season_id' => 'nullable|exists:trip_seasons,id',
            'occupancy_type' => 'nullable|in:single,double,triple,child',
            'addons' => 'nullable|array',
            'addons.*' => 'exists:trip_addons,id',
            'passengers' => 'required|array|min:1',
            'passengers.*.first_name' => 'required|string|max:255',
            'passengers.*.last_name' => 'required|string|max:255',
            'passengers.*.title' => 'nullable|string|max:10',
            'passengers.*.dob' => 'nullable|date',
            'passengers.*.passport_issue_country' => 'nullable|string|max:50',
            'passengers.*.phone' => 'required|string|max:50',
            'passengers.*.nationality' => 'required|string|max:100',
            'passengers.*.passport_number' => 'required|string|max:100',
            'passengers.*.passport_expiry' => 'required|date',
            'passengers.*.passport_image' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $trip = Trip::active()->findOrFail($request->trip_id);

        // Enforce strict scoping of package_id, season_id, and addons to THIS trip (prevent cross-trip price manipulation)
        $unitPrice = $trip->price; // Default to legacy price

        if ($request->filled('package_id')) {
            $packageBelongs = \App\Models\TripPackage::where('id', $request->package_id)
                ->where('trip_id', $trip->id)
                ->exists();
            if (!$packageBelongs) {
                return back()->withErrors(['package_id' => __('Selected package does not belong to this trip.')])->withInput();
            }
        }

        if ($request->filled('season_id')) {
            $seasonBelongs = \App\Models\TripSeason::where('id', $request->season_id)
                ->where('trip_id', $trip->id)
                ->exists();
            if (!$seasonBelongs) {
                return back()->withErrors(['season_id' => __('Selected season does not belong to this trip.')])->withInput();
            }
        }

        if ($request->package_id && $request->season_id && $request->occupancy_type) {
            $priceRecord = \App\Models\TripPackagePrice::where([
                'package_id' => $request->package_id,
                'season_id' => $request->season_id,
                'occupancy_type' => $request->occupancy_type
            ])->first();

            if ($priceRecord) {
                $unitPrice = $priceRecord->price;
            }
        }

        // Handle Add-ons Snapshot and Cost — strictly scoped to THIS trip
        $addonsSnapshot = [];
        $addonsCostPerPax = 0;
        if ($request->has('addons') && is_array($request->addons) && count($request->addons) > 0) {
            $uniqueAddonIds = array_values(array_unique(array_map('intval', $request->addons)));
            $selectedAddons = \App\Models\TripAddon::where('trip_id', $trip->id)
                ->whereIn('id', $uniqueAddonIds)
                ->get();
            if ($selectedAddons->count() !== count($uniqueAddonIds)) {
                return back()->withErrors(['addons' => __('One or more selected add-ons do not belong to this trip.')])->withInput();
            }
            foreach ($selectedAddons as $addon) {
                $addonsCostPerPax += $addon->extra_cost;
                $addonsSnapshot[] = [
                    'id'    => $addon->id,
                    'name'  => $addon->name, // uses accessor
                    'price' => $addon->extra_cost,
                ];
            }
        }

        // Enforce tickets_count >= number of submitted passengers
        $passengerCount = count($request->input('passengers', []));
        $ticketsCount = max(1, (int) $request->tickets_count, $passengerCount);
        $baseCapacity = (int) ($trip->base_capacity ?? 1);
        $extraPassengerPrice = (float) ($trip->extra_passenger_price ?? 0);

        if (!$request->package_id && $baseCapacity > 0) {
            if ($ticketsCount > $baseCapacity && $extraPassengerPrice > 0) {
                $extraPassengers = $ticketsCount - $baseCapacity;
                $totalPrice = $trip->price + ($extraPassengerPrice * $extraPassengers) + ($addonsCostPerPax * $ticketsCount);
            } else {
                $totalPrice = $trip->price + ($addonsCostPerPax * $ticketsCount);
            }
        } else {
            $totalPrice = ($unitPrice + $addonsCostPerPax) * $ticketsCount;
        }

        // Calculate Platform Commission & Company Earnings
        $company = $trip->company;
        $companyId = $company ? $company->id : ($trip->company_id ?? null);
        $commType = 'percentage';
        $commVal = 0.00;
        $platformProfit = 0.00;

        if ($company) {
            $commType = $company->commission_type ?? 'percentage';
            $commVal = floatval($company->commission_value ?? $company->commission_rate ?? 0);
            if ($commVal > 0) {
                if ($commType === 'percentage') {
                    $platformProfit = ($totalPrice * $commVal) / 100;
                } else {
                    $platformProfit = $commVal * $ticketsCount;
                }
            }
        } elseif ($trip->percentage_profit_margin > 0) {
            $commType = 'percentage';
            $commVal = floatval($trip->percentage_profit_margin);
            $platformProfit = ($totalPrice * $commVal) / 100;
        } elseif ($trip->profit > 0) {
            $commType = 'fixed';
            $commVal = floatval($trip->profit);
            $platformProfit = $commVal * $ticketsCount;
        }

        $providerPrice = max(0, $totalPrice - $platformProfit);

        // Travel Insurance (real Sitata API quote, opt-in with mandatory consent)
        $includeInsurance = ($request->get('include_insurance') == '1');
        $insuranceAmount = 0.0;
        $insuranceQuoteId = null;
        $bookingDateCarbon = \Carbon\Carbon::parse($request->booking_date ?? $trip->expiry_date ?? now()->addDay());
        if ($includeInsurance) {
            if (!$request->boolean('insurance_consent')) {
                return back()->with('error', __('Please review and accept the travel insurance disclaimer and policy documents before continuing.'))->withInput();
            }
            try {
                $insuranceService = app(\App\Services\SitataInsuranceService::class);
                $paxDobs = array_values(array_filter(array_map(fn($p) => $p['dob'] ?? null, $request->input('passengers', []))));
                $trip->loadMissing(['fromCountry', 'toCountry']);
                $resolvedQuote = $insuranceService->resolveQuoteForBooking([
                    'origin_country'      => $trip->fromCountry?->iso ?: 'SA',
                    'destination_country' => $trip->toCountry?->iso ?: ($trip->toCountry?->name_en ?: null),
                    'departure_date'      => $bookingDateCarbon->format('Y-m-d'),
                    'return_date'         => $bookingDateCarbon->copy()->addDays($trip->duration_days ?: 7)->format('Y-m-d'),
                    'trip_cost'           => $totalPrice,
                    'passengers_count'    => $ticketsCount,
                    'passengers_dobs'     => $paxDobs,
                    'booking_type'        => 'trip',
                    'currency'            => 'SAR',
                    'user_id'             => auth()->id(),
                ], $request->filled('insurance_quote_id') ? (int) $request->input('insurance_quote_id') : null);
                $insuranceAmount = max(0.0, floatval($resolvedQuote->selling_price));
                $insuranceQuoteId = $resolvedQuote->id;
                $totalPrice += $insuranceAmount;
            } catch (\Throwable $e) {
                Log::warning('Trip insurance server pricing failed: ' . $e->getMessage());
                return back()->with('error', __('Unable to verify travel insurance price with Sitata. Please try again or continue without insurance.'))->withInput();
            }
        }

        try {
            $booking = \Illuminate\Support\Facades\DB::transaction(function () use (
                $trip,
                $request,
                $companyId,
                $totalPrice,
                $commType,
                $commVal,
                $platformProfit,
                $providerPrice,
                $ticketsCount,
                $addonsSnapshot,
                $insuranceAmount,
                $insuranceQuoteId
            ) {
                $lockedTrip = Trip::where('id', $trip->id)->lockForUpdate()->firstOrFail();
                if ($lockedTrip->tickets !== null && $lockedTrip->tickets > 0 && $lockedTrip->tickets < $ticketsCount) {
                    throw new \RuntimeException('INSUFFICIENT_TRIP_TICKETS');
                }

                $createdBooking = TripBooking::create([
                    'user_id' => auth()->id(),
                    'trip_id' => $lockedTrip->id,
                    'company_id' => $companyId,
                    'package_id' => $request->package_id,
                    'season_id' => $request->season_id,
                    'occupancy' => $request->occupancy_type,
                    'status' => 'pending',
                    'booking_state' => TripBooking::STATE_RECEIVED,
                    'total_price' => $totalPrice,
                    'commission_type' => $commType,
                    'commission_value' => $commVal,
                    'platform_profit' => $platformProfit,
                    'provider_price' => $providerPrice,
                    'insurance_quote_id' => $insuranceQuoteId,
                    'insurance_amount' => $insuranceAmount,
                    'booking_date' => $request->booking_date ?? $lockedTrip->expiry_date ?? now()->addDay(),
                    'tickets_count' => $ticketsCount,
                    'notes' => $request->notes,
                    'addons' => $addonsSnapshot,
                ]);

                foreach ($request->passengers as $index => $pax) {
                    $passportImagePath = null;
                    if ($request->hasFile("passengers.{$index}.passport_image")) {
                        $file = $request->file("passengers.{$index}.passport_image");
                        $passportImagePath = $file->store('passports', 'local');
                    }

                    $fullName = trim(($pax['first_name'] ?? '') . ' ' . ($pax['last_name'] ?? ''));

                    \App\Models\BookingPassenger::create([
                        'trip_booking_id' => $createdBooking->id,
                        'name' => $fullName,
                        'first_name' => $pax['first_name'] ?? '',
                        'last_name' => $pax['last_name'] ?? '',
                        'title' => $pax['title'] ?? 'Mr',
                        'dob' => $pax['dob'] ?? null,
                        'passport_issue_country' => $pax['passport_issue_country'] ?? null,
                        'phone' => $pax['phone'],
                        'nationality' => $pax['nationality'],
                        'passport_number' => $pax['passport_number'],
                        'passport_expiry' => $pax['passport_expiry'],
                        'passport_image' => $passportImagePath,
                    ]);
                }

                return $createdBooking;
            });
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'INSUFFICIENT_TRIP_TICKETS') {
                return back()->withErrors(['tickets_count' => __('Requested number of tickets exceeds available capacity.')])->withInput();
            }
            throw $e;
        }

        // Redirect to the trip-specific payment selection page
        return redirect()->route('trips.payment.select', ['booking_id' => $booking->id])
            ->with('success', __('Booking created successfully! Please proceed with payment.'));
    }

    /**
     * Resume Trip Booking after Login
     */
    public function resumeTripBooking(Request $request)
    {
        if (session()->has('pending_trip_booking')) {
            $pendingData = session()->pull('pending_trip_booking');
            $request->replace($pendingData);
            return $this->bookTrip($request);
        }
        return redirect()->route('trips.index');
    }
        /**
     * Search Airports locally (for Select2)
     */
    public function searchAirports(Request $request)
    {
        $q = $request->get('q');
        $isArabic = app()->getLocale() === 'ar';
        
        $airports = Airport::where(function($query) use ($q) {
                $query->where('airport_name', 'like', "%{$q}%")
                    ->orWhere('airport_name_ar', 'like', "%{$q}%")
                    ->orWhere('airport_code', 'like', "%{$q}%")
                    ->orWhere('city_name', 'like', "%{$q}%")
                    ->orWhere('city_name_ar', 'like', "%{$q}%")
                    ->orWhere('country_name_ar', 'like', "%{$q}%");
            })
            ->orderBy('airport_name')
            ->limit(50)
            ->get();

        $formatted = $airports->map(function($item) use ($isArabic) {
            $name = ($isArabic && $item->airport_name_ar) ? $item->airport_name_ar : $item->airport_name;
            $city = ($isArabic && $item->city_name_ar) ? $item->city_name_ar : $item->city_name;
            
            return [
                'id' => $item->airport_code,
                'airport_name' => $item->airport_name,
                'airport_name_ar' => $item->airport_name_ar,
                'city_name' => $item->city_name,
                'city_name_ar' => $item->city_name_ar,
                'airport_code' => $item->airport_code,
                'text' => "{$name} ({$item->airport_code}) - {$city}"
            ];
        });

        return response()->json(['results' => $formatted]);
    }

    /**
     * 1-Click Quick Re-Book for Flights
     */
    public function quickRebookFlight($id)
    {
        $booking = \App\Models\Booking::with(['flightBooking', 'passengers'])->where('user_id', auth()->id())->findOrFail($id);
        $fb = $booking->flightBooking;

        // 1. Save passengers and contact in session for pre-filling on the new booking form
        $paxData = [];
        if ($booking->passengers) {
            foreach ($booking->passengers as $pax) {
                $paxData[] = [
                    'type'             => $pax->passenger_type ?? 'adult',
                    'title'            => $pax->title ?? 'Mr',
                    'first_name'       => $pax->first_name,
                    'last_name'        => $pax->last_name,
                    'dob'              => $pax->dob ? \Carbon\Carbon::parse($pax->dob)->format('Y-m-d') : null,
                    'nationality'      => $pax->nationality ?? 'SA',
                    'passport_number'  => $pax->passport_number,
                    'passport_expiry'  => $pax->passport_expiry ? \Carbon\Carbon::parse($pax->passport_expiry)->format('Y-m-d') : null,
                    'passport_country' => $pax->passport_issue_country ?? 'SA',
                ];
            }
        }

        session([
            'quick_rebook_flight_passengers' => $paxData,
            'quick_rebook_contact_email'     => $booking->contact_email,
            'quick_rebook_contact_phone'     => $booking->contact_phone,
        ]);

        // 2. Determine trip search parameters
        $origin = $fb->origin ?? 'RUH';
        $dest = $fb->destination ?? 'JED';
        $depDate = $fb->departure_date ? \Carbon\Carbon::parse($fb->departure_date)->format('Y-m-d') : now()->addDays(2)->format('Y-m-d');
        if (\Carbon\Carbon::parse($depDate)->isPast()) {
            $depDate = now()->addDays(2)->format('Y-m-d');
        }

        $retDate = null;
        if (!empty($fb->return_date)) {
            $retDate = \Carbon\Carbon::parse($fb->return_date)->format('Y-m-d');
            if (\Carbon\Carbon::parse($retDate)->isPast()) {
                $retDate = \Carbon\Carbon::parse($depDate)->addDays(5)->format('Y-m-d');
            }
        }

        $adults = $booking->passengers ? $booking->passengers->where('passenger_type', 'adult')->count() : 1;
        $children = $booking->passengers ? $booking->passengers->where('passenger_type', 'child')->count() : 0;
        $infants = $booking->passengers ? $booking->passengers->where('passenger_type', 'infant')->count() : 0;
        $cabinClass = $fb->flight_class ?? 'Economy';

        $searchParams = [
            'trip_type'   => !empty($retDate) ? 'round' : 'oneway',
            'origin'      => $origin,
            'destination' => $dest,
            'depart_date' => $depDate,
            'adults'      => max(1, $adults),
            'children'    => $children,
            'infants'     => $infants,
            'class'       => $cabinClass,
        ];
        if (!empty($retDate)) {
            $searchParams['return_date'] = $retDate;
        }

        return redirect()->route('flights.search', $searchParams)
            ->with('success', __('تم تجهيز بيانات بحث الرحلة والمسافرين تلقائياً لإعادة الحجز السريع.'));
    }

    /**
     * 1-Click Quick Re-Book for Hotels
     */
    public function quickRebookHotel($id)
    {
        $booking = \App\Models\HotelBooking::with(['passengers'])->where('user_id', auth()->id())->findOrFail($id);

        $guestsData = [];
        if ($booking->passengers) {
            foreach ($booking->passengers as $pax) {
                $guestsData[] = [
                    'type'       => $pax->passenger_type ?? 'adult',
                    'title'      => $pax->title ?? 'Mr',
                    'first_name' => $pax->first_name,
                    'last_name'  => $pax->last_name,
                    'email'      => $pax->email,
                    'phone'      => $pax->phone,
                ];
            }
        }

        session([
            'quick_rebook_hotel_guests' => $guestsData,
        ]);

        $checkIn = $booking->check_in ? \Carbon\Carbon::parse($booking->check_in)->format('Y-m-d') : now()->addDays(2)->format('Y-m-d');
        if (\Carbon\Carbon::parse($checkIn)->isPast()) {
            $checkIn = now()->addDays(2)->format('Y-m-d');
        }

        $checkOut = $booking->check_out ? \Carbon\Carbon::parse($booking->check_out)->format('Y-m-d') : \Carbon\Carbon::parse($checkIn)->addDays(3)->format('Y-m-d');
        if (\Carbon\Carbon::parse($checkOut)->isPast()) {
            $checkOut = \Carbon\Carbon::parse($checkIn)->addDays(3)->format('Y-m-d');
        }

        $searchParams = [
            'city_name' => $booking->city_name,
            'checkIn'   => $checkIn,
            'checkOut'  => $checkOut,
            'rooms'     => $booking->rooms_count ?? 1,
            'adults'    => $booking->adults_count ?? 1,
            'children'  => $booking->children_count ?? 0,
        ];

        return redirect()->route('hotels.search', $searchParams)
            ->with('success', __('تم تجهيز بيانات بحث الفندق والضيوف تلقائياً لإعادة الحجز السريع.'));
    }
}
