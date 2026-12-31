<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\HotelApiLog;
use Illuminate\Support\Facades\Auth;

class TraveloproHotelService
{
    protected $userId;
    protected $password;
    protected $access;
    protected $baseUrl;

    /** Path to SSL certificate for secure API calls. */
    protected string $certPath;

    public function __construct()
    {
        $cfg = TraveloproConfig::active();

        $this->userId   = $cfg['user_id'];
        $this->password = $cfg['password'];
        $this->access   = $cfg['access'];
        $this->baseUrl  = $cfg['hotel_url'];
        $this->certPath = base_path('cacert.pem');
    }

    /**
     * Return a pre-configured HTTP client with SSL via cacert.pem.
     * Falls back to insecure only when the cert file is missing (local dev).
     */
    private function httpClient(int $connectTimeout = 60, int $timeout = 120): \Illuminate\Http\Client\PendingRequest
    {
        $verifySsl = env('TRAVELOPRO_VERIFY_SSL');
        if ($verifySsl !== null) {
            $verify = filter_var($verifySsl, FILTER_VALIDATE_BOOLEAN);
        } else {
            $verify = !app()->isLocal();
        }

        if ($verify && file_exists($this->certPath)) {
            $options = ['verify' => $this->certPath];
        } else {
            $options = ['verify' => $verify];
        }

        return Http::withOptions($options)
            ->connectTimeout($connectTimeout)
            ->timeout($timeout);
    }

    /**
     * Base authentication payload added to every request.
     */
    private function authPayload(): array
    {
        return [
            'user_id'       => $this->userId,
            'user_password' => $this->password,
            'access'        => $this->access,
            'ip_address'    => TraveloproConfig::resolveIpAddress(),
        ];
    }

    private function logApiCall($action, $url, $payload, $response, $statusCode, $startTime, $bookingId = null, $method = 'POST')
    {
        $executionTime = microtime(true) - $startTime;

        // Mask password
        if (isset($payload['user_password'])) {
            $payload['user_password'] = '***';
        }

        try {
            HotelApiLog::create([
                'user_id' => Auth::id(),
                'booking_id' => $bookingId,
                'action' => $action,
                'endpoint' => $url,
                'method' => $method,
                'request_payload' => $payload,
                'response_payload' => $response,
                'status_code' => $statusCode,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'execution_time' => $executionTime
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to log Hotel API call: ' . $e->getMessage());
        }
    }

    private function sendRequest($endpoint, $data, $actionName, $method = 'POST', $bookingId = null)
    {
        $url = "{$this->baseUrl}/{$endpoint}";

        $startTime = microtime(true);
        Log::info("Travelopro Hotel {$actionName} Request", ['url' => $url, 'method' => $method, 'data' => $data]);

        try {
            $payload = array_merge($this->authPayload(), $data);

            if ($method === 'GET') {
                $response = $this->httpClient()->get($url, $payload);
            } else {
                $response = $this->httpClient()->post($url, $payload);
            }

            Log::info("Travelopro Hotel {$actionName} Response received.", ['status' => $response->status()]);

            $this->logApiCall($actionName, $url, $payload, $response->json(), $response->status(), $startTime, $bookingId, $method);

            if ($response->successful()) {
                return $response->json();
            }

            Log::error("Travelopro Hotel {$actionName} Error", [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);

            return [
                'status'  => 'error',
                'message' => "Failed to perform {$actionName}",
                'details' => $response->json() ?? ['raw_body' => $response->body()],
            ];
        } catch (\Exception $e) {
            $this->logApiCall($actionName, $url, $data, ['error' => $e->getMessage()], 500, $startTime, $bookingId, $method);
            Log::error("Travelopro Hotel {$actionName} Exception", ['message' => $e->getMessage()]);
            return [
                'status'  => 'error',
                'message' => 'Service unavailable',
                'error'   => $e->getMessage(),
            ];
        }
    }

    /**
     * ✅ P0 FIX: Centralized sessionId extraction.
     *
     * Travelopro can return sessionId in different locations depending on the
     * API version and endpoint. This helper checks all known structures so we
     * never silently lose it between booking stages.
     *
     * Known locations:
     *  1. Top-level: response['sessionId']
     *  2. Nested under 'status' object: response['status']['sessionId']
     *  3. Snake-case variant: response['session_id'] / response['status']['session_id']
     */
    private function extractSessionId(?array $response): ?string
    {
        if (empty($response)) {
            return null;
        }

        // Location 1 — top level
        if (!empty($response['sessionId']))  return (string) $response['sessionId'];
        if (!empty($response['session_id'])) return (string) $response['session_id'];

        // Location 2 — nested under 'status' object
        $status = $response['status'] ?? null;
        if (is_array($status)) {
            if (!empty($status['sessionId']))  return (string) $status['sessionId'];
            if (!empty($status['session_id'])) return (string) $status['session_id'];
        }

        // Location 3 — sometimes embedded inside the first hotel result
        $firstHotel = current(
            $response['HotelResults'] ?? $response['HotelList'] ?? $response['hotels'] ?? []
        );
        if (is_array($firstHotel) && !empty($firstHotel['sessionId'])) {
            return (string) $firstHotel['sessionId'];
        }

        Log::warning('TraveloproHotelService: sessionId not found in response', [
            'top_keys' => array_keys($response),
        ]);

        return null;
    }

    /**
     * Resolve city and country names to English for Travelopro API.
     * Travelopro Hotel API v6 requires English city and country names.
     */
    public function resolveEnglishCityAndCountry(array $data): array
    {
        $cityName = trim($data['cityName'] ?? $data['city_name'] ?? '');
        $countryName = trim($data['countryName'] ?? $data['country_name'] ?? '');
        $cityCode = trim($data['cityCode'] ?? $data['city_id'] ?? '');

        // 1. Check HotelCity database table first
        if (!empty($cityCode) || !empty($cityName) || !empty($countryName)) {
            $city = null;
            if (!empty($cityCode)) {
                $city = \App\Models\HotelCity::where('city_code', $cityCode)->first();
            }
            if (!$city && !empty($cityName)) {
                $city = \App\Models\HotelCity::where('city_name_ar', $cityName)
                    ->orWhere('city_name_en', $cityName)
                    ->first();
            }
            if (!$city && !empty($cityName) && preg_match('/[\x{0600}-\x{06FF}]/u', $cityName)) {
                $city = \App\Models\HotelCity::where('city_name_ar', 'like', "%{$cityName}%")->first();
            }

            if ($city) {
                return [
                    'city_name' => $city->city_name_en ?: $cityName,
                    'country_name' => $city->country_name_en ?: $countryName,
                    'city_id' => $city->city_code ?: $cityCode,
                ];
            }
        }

        // 2. Comprehensive fallback dictionary for Arabic city & country names
        $commonCities = [
            'جدة' => 'Jeddah', 'مكة المكرمة' => 'Makkah', 'مكة' => 'Makkah',
            'الرياض' => 'Riyadh', 'المدينة المنورة' => 'Medina', 'المدينة' => 'Medina',
            'الدمام' => 'Dammam', 'الخبر' => 'Khobar', 'أبها' => 'Abha', 'تبوك' => 'Tabuk',
            'الطائف' => 'Taif', 'جازان' => 'Jazan', 'نجران' => 'Najran', 'حائل' => 'Hail',
            'ينبع' => 'Yanbu', 'الهفوف' => 'Hofuf', 'الجبيل' => 'Jubail', 'بريدة' => 'Buraidah',
            'دبي' => 'Dubai', 'أبو ظبي' => 'Abu Dhabi', 'أبوظبي' => 'Abu Dhabi', 'الشارقة' => 'Sharjah',
            'عجمان' => 'Ajman', 'رأس الخيمة' => 'Ras Al Khaimah',
            'القاهرة' => 'Cairo', 'الإسكندرية' => 'Alexandria', 'شرم الشيخ' => 'Sharm El Sheikh',
            'الغردقة' => 'Hurghada', 'الأقصر' => 'Luxor', 'أسوان' => 'Aswan',
            'إسطنبول' => 'Istanbul', 'اسطنبول' => 'Istanbul', 'أنطاليا' => 'Antalya',
            'طرابزون' => 'Trabzon', 'بورصة' => 'Bursa', 'كابادوكيا' => 'Cappadocia',
            'لندن' => 'London', 'مانشستر' => 'Manchester', 'باريس' => 'Paris', 'نيس' => 'Nice',
            'روما' => 'Rome', 'ميلانو' => 'Milan', 'البندقية' => 'Venice', 'فلورنسا' => 'Florence',
            'مدريد' => 'Madrid', 'برشلونة' => 'Barcelona', 'فيينا' => 'Vienna', 'جنيف' => 'Geneva',
            'زيورخ' => 'Zurich', 'كوالالمبور' => 'Kuala Lumpur', 'لنكاوي' => 'Langkawi', 'بينانج' => 'Penang',
            'بانكوك' => 'Bangkok', 'بوكيت' => 'Phuket', 'بالي' => 'Bali', 'جاكرتا' => 'Jakarta',
            'الدوحة' => 'Doha', 'المنامة' => 'Manama', 'الكويت' => 'Kuwait City', 'مسقط' => 'Muscat',
            'صلالة' => 'Salalah', 'عمان' => 'Amman', 'بيروت' => 'Beirut', 'نيويورك' => 'New York',
            'واشنطن' => 'Washington', 'لوس أنجلوس' => 'Los Angeles', 'ميامي' => 'Miami',
        ];

        $commonCountries = [
            'المملكة العربية السعودية' => 'Saudi Arabia', 'السعودية' => 'Saudi Arabia',
            'الإمارات العربية المتحدة' => 'United Arab Emirates', 'الإمارات' => 'United Arab Emirates',
            'جمهورية مصر العربية' => 'Egypt', 'مصر' => 'Egypt', 'تركيا' => 'Turkey',
            'المملكة المتحدة' => 'United Kingdom', 'بريطانيا' => 'United Kingdom', 'إنجلترا' => 'United Kingdom',
            'فرنسا' => 'France', 'إيطاليا' => 'Italy', 'إسبانيا' => 'Spain', 'ألمانيا' => 'Germany',
            'سويسرا' => 'Switzerland', 'النمسا' => 'Austria', 'اليونان' => 'Greece', 'جورجيا' => 'Georgia',
            'أذربيجان' => 'Azerbaijan', 'البوسنة والهرسك' => 'Bosnia and Herzegovina',
            'ماليزيا' => 'Malaysia', 'تايلاند' => 'Thailand', 'إندونيسيا' => 'Indonesia',
            'قطر' => 'Qatar', 'البحرين' => 'Bahrain', 'الكويت' => 'Kuwait', 'سلطنة عمان' => 'Oman',
            'عمان' => 'Oman', 'الأردن' => 'Jordan', 'لبنان' => 'Lebanon', 'الولايات المتحدة' => 'United States',
            'أمريكا' => 'United States',
        ];

        $resolvedCity = $commonCities[$cityName] ?? $cityName;
        $resolvedCountry = $commonCountries[$countryName] ?? $countryName;

        return [
            'city_name' => $resolvedCity,
            'country_name' => $resolvedCountry,
            'city_id' => $cityCode,
        ];
    }

    /**
     * Search Hotels.
     */
    public function search(array $data)
    {
        $locale = app()->getLocale();
        $langCode = ($locale === 'ar') ? 'ARA' : 'ENG';

        // Automatically resolve English city and country names required by Travelopro
        $resolvedLocation = $this->resolveEnglishCityAndCountry($data);

        $payload = [
            'checkin' => $data['checkIn'] ?? null,
            'checkout' => $data['checkOut'] ?? null,
            'city_name' => $resolvedLocation['city_name'],
            'city_id' => !empty($resolvedLocation['city_id']) ? $resolvedLocation['city_id'] : ($data['cityCode'] ?? null),
            'country_name' => $resolvedLocation['country_name'],
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'radius' => $data['radius'] ?? 20,
            'maxResult' => $data['maxResult'] ?? 100,
            'requiredCurrency' => $data['requiredCurrency'] ?? 'SAR',
            'requiredLanguage' => $data['requiredLanguage'] ?? $langCode,
            'nationality' => $data['residentNationality'] ?? 'SA',
        ];

        // Format occupancy with strict capacity enforcement (Max 4 guests per room)
        $payload['occupancy'] = [];
        if (isset($data['distribution_mode']) && $data['distribution_mode'] === 'manual' && isset($data['occupancy'])) {
            foreach ($data['occupancy'] as $index => $roomData) {
                $rAdult = min(4, max(1, (int) ($roomData['adult'] ?? 1)));
                $rChild = min(3, max(0, (int) ($roomData['child'] ?? 0)));
                if ($rAdult + $rChild > 4) {
                    $rChild = max(0, 4 - $rAdult);
                }
                $rAges = (isset($roomData['child_age']) && is_array($roomData['child_age'])) ? array_slice($roomData['child_age'], 0, $rChild) : [];
                $payload['occupancy'][] = [
                    'room_no' => $index + 1,
                    'adult' => $rAdult,
                    'child' => $rChild,
                    'child_age' => ($rChild > 0 && !empty($rAges)) ? array_values($rAges) : []
                ];
            }
        } else {
            $rooms = min(5, max(1, (int) ($data['rooms'] ?? 1)));
            $maxAllowedGuests = $rooms * 4;
            $adults = min($rooms * 4, max($rooms, (int) ($data['adults'] ?? 1)));
            $childs = min($rooms * 3, max(0, (int) ($data['childs'] ?? 0)));
            if ($adults + $childs > $maxAllowedGuests) {
                $childs = max(0, $maxAllowedGuests - $adults);
            }
            $childAge = (isset($data['childAge']) && is_array($data['childAge'])) ? $data['childAge'] : [];

            $remainingAdults = $adults;
            $remainingChilds = $childs;
            $ageIndex = 0;

            for ($i = 1; $i <= $rooms; $i++) {
                // Distribute adults
                $roomAdults = min(4, max(1, ceil($remainingAdults / ($rooms - $i + 1))));
                $remainingAdults -= $roomAdults;

                // Distribute children
                $roomChilds = min(max(0, 4 - $roomAdults), ceil($remainingChilds / ($rooms - $i + 1)));
                $remainingChilds -= $roomChilds;

                // Distribute child ages
                $roomAges = [];
                for ($j = 0; $j < $roomChilds; $j++) {
                    if (isset($childAge[$ageIndex])) {
                        $roomAges[] = (int) $childAge[$ageIndex++];
                    }
                }

                $payload['occupancy'][] = [
                    'room_no' => $i,
                    'adult' => (int) $roomAdults,
                    'child' => (int) $roomChilds,
                    'child_age' => ($roomChilds > 0 && !empty($roomAges)) ? $roomAges : []
                ];
            }
        }

        $response = $this->sendRequest('hotel_search', $payload, 'Hotel Search');

        $hotelCount = 0;
        if (isset($response['hotels'])) $hotelCount = count($response['hotels']);
        elseif (isset($response['HotelResults'])) $hotelCount = count($response['HotelResults']);
        elseif (isset($response['HotelList'])) $hotelCount = count($response['HotelList']);

        Log::info("Hotel Search Response received. Count: {$hotelCount}");

        // ✅ P0 FIX: use centralized extraction so we never silently lose the sessionId
        $sessionId = $this->extractSessionId($response);
        Log::info('Hotel Search - Extracted sessionId', [
            'sessionId'  => $sessionId,
            'top_keys'   => array_keys($response ?? []),
            'status_val' => $response['status'] ?? null,
        ]);

        $normalized = $this->normalizeHotelResults($response);

        // Store hotel list in session — sessionId attached to EVERY hotel entry
        // and also stored at the top-level session key for later stages
        if (!empty($normalized['hotels'])) {
            $hotelMap = [];
            foreach ($normalized['hotels'] as $h) {
                if (!empty($h['hotelId'])) {
                    $h['sessionId'] = $sessionId ?? $h['sessionId'] ?? null;
                    $hotelMap[$h['hotelId']] = $h;
                }
            }
            session(['hotel_search_results'    => $hotelMap]);
            session(['hotel_search_session_id' => $sessionId]);
        }

        return $normalized;
    }

    /**
     * Normalize hotel API results for consistent frontend display.
     */
    private function normalizeHotelResults($response)
    {
        if (!$response || isset($response['status']) && $response['status'] === 'error') {
            return $response;
        }

        // Log all top-level keys for debugging
        Log::info('normalizeHotelResults - top-level keys', ['keys' => array_keys($response ?? [])]);
        
        // Preserve critical session fields BEFORE any unset()
        $sessionId  = $this->extractSessionId($response);
        $tokenId    = $response['tokenId']    ?? $response['token_id']    ?? null;
        $moreResults = $response['moreResults'] ?? false;
        $nextToken   = $response['nextToken']   ?? null;
        $currency    = $response['requiredCurrency'] ?? $response['currency'] ?? 'SAR';

        $rawKey = isset($response['itineraries']) ? 'itineraries' : (isset($response['hotels']) ? 'hotels' : (isset($response['HotelResults']) ? 'HotelResults' : (isset($response['HotelList']) ? 'HotelList' : null)));
        $rawHotels = $rawKey ? $response[$rawKey] : [];

        if (!empty($rawHotels) && is_array($rawHotels)) {
            // Log one hotel item's keys to understand the structure
            Log::info('normalizeHotelResults - sample hotel keys', ['keys' => array_keys($rawHotels[0] ?? [])]);

            // Also capture tokenId / productId from a hotel item if not found at top level
            if (!$tokenId) {
                $tokenId = $rawHotels[0]['tokenId'] ?? $rawHotels[0]['token_id'] ?? null;
            }
            $batchProductId = $this->extractFirstProductId($response, $rawHotels);

            $normalizedHotels = [];
            foreach ($rawHotels as $hotel) {
                // Limit facilities to save memory and space
                $facilities = $hotel['facilities'] ?? [];
                if (count($facilities) > 10) {
                    $facilities = array_slice($facilities, 0, 10);
                }

                // Per-hotel sessionId/tokenId/productId (some APIs embed them per item)
                $hSessionId = $hotel['sessionId'] ?? $hotel['session_id'] ?? $sessionId;
                $hTokenId   = $hotel['tokenId']   ?? $hotel['token_id']   ?? $tokenId;
                $hProductId = $this->resolveHotelProductId(
                    $hotel['productId'] ?? $hotel['product_id'] ?? $hotel['ProductId'] ?? null,
                    $batchProductId
                );

                $normalizedHotels[] = [
                    'hotelId'     => $hotel['hotelId']     ?? null,
                    'productId'   => $hProductId,
                    'name'        => $hotel['hotelName']   ?? $hotel['name']   ?? 'Unknown Hotel',
                    'hotelRating' => (int) ($hotel['hotelRating'] ?? 0),
                    'address'     => $hotel['address']     ?? null,
                    'city'        => $hotel['city']        ?? null,
                    'minPrice'    => $this->applyHotelMargin($hotel['total'] ?? $hotel['minPrice'] ?? 0),
                    'hotelImages' => !empty($hotel['thumbNailUrl']) ? [['url' => $hotel['thumbNailUrl']]] : [],
                    'facilities'  => $facilities,
                    'latitude'    => $hotel['latitude']    ?? null,
                    'longitude'   => $hotel['longitude']   ?? null,
                    'perNightArray' => $hotel['perNightArray'] ?? [],
                    'sessionId'   => $hSessionId,
                    'tokenId'     => $hTokenId,
                ];
            }

            // Clean up raw data to free memory
            if ($rawKey) unset($response[$rawKey]);
            
            $response['hotels']      = $normalizedHotels;
            $response['HotelResults'] = $normalizedHotels;
        }

        // Always ensure session keys are on the top-level response
        $response['sessionId']   = $sessionId;
        $response['tokenId']     = $tokenId;
        $response['moreResults'] = $moreResults;
        $response['nextToken']   = $nextToken;
        $response['currency']    = $currency;

        return $response;
    }

    /**
     * Get more hotels (Pagination).
     */
    public function nextToken(array $data)
    {
        // Requires sessionId and nextToken
        $response = $this->sendRequest('moreResultsPagination', $data, 'Hotel Pagination', 'GET');
        return $this->normalizeHotelResults($response);
    }

    /**
     * Filter Hotels.
     */
    public function filter(array $data)
    {
        $payload = [
            'sessionId' => $data['sessionId'] ?? null,
            'maxResult' => $data['maxResult'] ?? 100,
            'filters' => [
                'price' => [
                    'min' => $data['minPrice'] ?? 0,
                    'max' => $data['maxPrice'] ?? 1000000,
                ],
                'rating' => $data['starRating'] ?? "0,1,2,3,4,5",
                'hotelName' => $data['hotelName'] ?? '',
            ]
        ];

        // Travelopro filterResults also accepts requiredLanguage occasionally in some v6 versions,
        // we include it in case it's supported for dynamic content update.
        if (isset($data['requiredLanguage'])) {
            $payload['requiredLanguage'] = $data['requiredLanguage'];
        }

        return $this->sendRequest('filterResults', $payload, 'Hotel Filter');
    }

    /**
     * Find the first non-empty productId from top-level response or hotel items.
     */
    private function extractFirstProductId(array $response, array $hotels): ?string
    {
        foreach ([$response['productId'] ?? null, $response['product_id'] ?? null, $response['status']['productId'] ?? null] as $candidate) {
            $val = trim((string) ($candidate ?? ''));
            if ($val !== '') {
                return $val;
            }
        }
        foreach ($hotels as $h) {
            if (!is_array($h)) continue;
            foreach ([$h['productId'] ?? null, $h['product_id'] ?? null, $h['ProductId'] ?? null] as $candidate) {
                $val = trim((string) ($candidate ?? ''));
                if ($val !== '') {
                    return $val;
                }
            }
        }
        return null;
    }

    /**
     * Resolve hotel productId safely when Travelopro returns an empty string ("").
     */
    public function resolveHotelProductId($productId, ?string $batchFallback = null): string
    {
        $val = trim((string) ($productId ?? ''));
        if ($val !== '') {
            return $val;
        }
        if ($batchFallback !== null && trim($batchFallback) !== '') {
            return trim($batchFallback);
        }
        return (string) config('services.travelopro.hotel_product_id', 'trx109');
    }

    /**
     * Get Hotel Content.
     */
    public function getHotelContent(array $data)
    {
        $locale = app()->getLocale();
        $data['requiredLanguage'] = ($locale === 'ar') ? 'ARA' : 'ENG';
        $data['productId'] = $this->resolveHotelProductId($data['productId'] ?? null);
        
        // Requires hotelId, sessionId, productId, tokenId
        $result = $this->sendRequest('hotelDetails', $data, 'Get Hotel Content', 'GET');

        // Many Travelopro hotels return empty or error content when requiredLanguage=ARA; fallback to ENG automatically
        $isEmptyResult = empty($result)
            || (isset($result['status']) && $result['status'] === 'error')
            || (empty($result['name']) && empty($result['hotelDetails']) && empty($result['hotel']) && empty($result['description']) && empty($result['hotelImages']));

        if ($isEmptyResult && $data['requiredLanguage'] === 'ARA') {
            Log::info('Hotel Details empty for ARA; retrying with ENG', ['hotelId' => $data['hotelId'] ?? null]);
            $data['requiredLanguage'] = 'ENG';
            $engResult = $this->sendRequest('hotelDetails', $data, 'Get Hotel Content (ENG Fallback)', 'GET');
            if (!empty($engResult) && (!isset($engResult['status']) || $engResult['status'] !== 'error')) {
                $result = $engResult;
            }
        }

        // Unwrap nested Travelopro response wrappers if present
        if (isset($result['hotelDetails']) && is_array($result['hotelDetails'])) {
            $result = $result['hotelDetails'];
        } elseif (isset($result['hotel']) && is_array($result['hotel'])) {
            $result = $result['hotel'];
        }

        // Normalize image gallery array so both web & mobile always receive hotelImages:[{url:...}]
        if (is_array($result) && empty($result['hotelImages']) && !empty($result['images']) && is_array($result['images'])) {
            $normalizedImages = [];
            foreach ($result['images'] as $img) {
                $url = is_array($img) ? ($img['url'] ?? $img['Image'] ?? $img['image'] ?? '') : (string) $img;
                if ($url !== '') {
                    $normalizedImages[] = [
                        'url' => $url,
                        'caption' => is_array($img) ? ($img['caption'] ?? '') : '',
                    ];
                }
            }
            if (!empty($normalizedImages)) {
                $result['hotelImages'] = $normalizedImages;
            }
        }

        return $result;
    }

    /**
     * Get Room Rates.
     */
    public function getRoomRates(array $data)
    {
        $locale = app()->getLocale();
        $data['requiredLanguage'] = $data['requiredLanguage'] ?? (($locale === 'ar') ? 'ARA' : 'ENG');
        $data['productId'] = $this->resolveHotelProductId($data['productId'] ?? null);

        // Requires hotelId, sessionId, productId, tokenId
        $response = $this->sendRequest('get_room_rates', $data, 'Get Room Rates');

        // Fallback to ENG if ARA returns empty rates or error
        $hasRates = !empty($response['roomRates']['perBookingRates'])
            || !empty($response['roomRates']['RoomResults']);
        if (!$hasRates && strtoupper((string) $data['requiredLanguage']) === 'ARA') {
            Log::info('Room Rates empty for ARA; retrying with ENG', ['hotelId' => $data['hotelId'] ?? null]);
            $engData = $data;
            $engData['requiredLanguage'] = 'ENG';
            $engResponse = $this->sendRequest('get_room_rates', $engData, 'Get Room Rates (ENG Fallback)');
            if (!empty($engResponse['roomRates']['perBookingRates']) || !empty($engResponse['roomRates']['RoomResults'])) {
                $response = $engResponse;
            }
        }

        // Apply Margin & normalize per-room productId / roomImages
        if (!empty($response['roomRates']['perBookingRates'])) {
            foreach ($response['roomRates']['perBookingRates'] as &$room) {
                if (isset($room['netPrice'])) {
                    $room['netPrice'] = $this->applyHotelMargin($room['netPrice']);
                }
                $room['productId'] = $this->resolveHotelProductId($room['productId'] ?? null, $data['productId']);
                if (isset($room['roomImages']) && is_string($room['roomImages'])) {
                    $room['roomImages'] = $room['roomImages'] !== '' ? [$room['roomImages']] : [];
                }
            }
            unset($room);
        } elseif (!empty($response['roomRates']['RoomResults'])) {
            foreach ($response['roomRates']['RoomResults'] as &$room) {
                if (isset($room['net_price'])) {
                    $room['net_price'] = $this->applyHotelMargin($room['net_price']);
                } elseif (isset($room['netPrice'])) {
                    $room['netPrice'] = $this->applyHotelMargin($room['netPrice']);
                }
                $room['productId'] = $this->resolveHotelProductId($room['productId'] ?? null, $data['productId']);
                if (isset($room['roomImages']) && is_string($room['roomImages'])) {
                    $room['roomImages'] = $room['roomImages'] !== '' ? [$room['roomImages']] : [];
                }
            }
            unset($room);
        } else {
            Log::warning('Travelopro Hotel Get Room Rates returned no rates', [
                'hotelId' => $data['hotelId'] ?? null,
                'top_keys' => is_array($response) ? array_keys($response) : gettype($response),
                'status' => $response['status'] ?? null,
            ]);
        }

        return $response;
    }

    /**
     * Check Room Rates / Room Rate Rules (Revalidate via get_rate_rules).
     */
    public function checkRoomRates(array $data)
    {
        $locale = app()->getLocale();
        $data['requiredLanguage'] = ($locale === 'ar') ? 'ARA' : 'ENG';
        $data['productId'] = $this->resolveHotelProductId($data['productId'] ?? null);

        // Requires rateBasisId, sessionId, productId, tokenId
        $response = $this->sendRequest('get_rate_rules', $data, 'Check Room Rates');

        // Apply Margin to revalidated price across all known Travelopro response shapes
        if (isset($response['rateBasis']['TotalFare']['Amount'])) {
            $response['rateBasis']['TotalFare']['Amount'] = $this->applyHotelMargin($response['rateBasis']['TotalFare']['Amount']);
        }
        if (!empty($response['roomRates']['perBookingRates']) && is_array($response['roomRates']['perBookingRates'])) {
            foreach ($response['roomRates']['perBookingRates'] as &$room) {
                if (isset($room['netPrice'])) {
                    $room['netPrice'] = $this->applyHotelMargin($room['netPrice']);
                }
            }
            unset($room);
        } elseif (isset($response['roomRates']['netPrice'])) {
            $response['roomRates']['netPrice'] = $this->applyHotelMargin($response['roomRates']['netPrice']);
        }

        return $response;
    }

    /**
     * Check whether a get_rate_rules response indicates an error or unavailable rate.
     */
    public function hasRateRulesError($response): bool
    {
        if (!is_array($response) || empty($response)) {
            return true;
        }
        if (isset($response['status']) && $response['status'] === 'error') {
            return true;
        }
        if (!empty($response['status']['errors']) || !empty($response['errors']) || !empty($response['error'])) {
            return true;
        }
        return false;
    }

    /**
     * Extract the latest revalidated price (margin already applied) from get_rate_rules response.
     */
    public function extractRevalidatedPrice($response): ?float
    {
        if (!is_array($response)) {
            return null;
        }
        $candidates = [
            $response['rateBasis']['TotalFare']['Amount'] ?? null,
            $response['roomRates']['perBookingRates'][0]['netPrice'] ?? null,
            $response['roomRates']['netPrice'] ?? null,
            $response['netPrice'] ?? null,
        ];
        foreach ($candidates as $val) {
            if ($val !== null && is_numeric($val) && floatval($val) > 0) {
                return floatval($val);
            }
        }
        return null;
    }

    /**
     * Helper to apply hotel profit margin.
     * Supports two modes: 'percentage' (default) or 'fixed' (flat SAR amount).
     */
    private function applyHotelMargin($price)
    {
        $margin     = floatval(\App\Models\Setting::get('hotel_margin', 0));
        $marginType = \App\Models\Setting::get('hotel_margin_type', 'percentage');

        if ($margin <= 0) return $price;

        $basePrice = floatval($price);

        if ($marginType === 'fixed') {
            $newPrice = $basePrice + $margin;
        } else {
            // percentage (default)
            $newPrice = $basePrice * (1 + ($margin / 100));
        }

        return number_format($newPrice, 2, '.', '');
    }

    /**
     * Create Hotel Booking.
     *
     * Transforms our internal paxDetails structure:
     *   paxDetails[]{room_no, pax[]{type, Title, FirstName, LastName, Age}}
     *
     * Into the official Travelopro format:
     *   paxDetails[]{room_no, adult:{title:[], firstName:[], lastName:[]}, child:{title:[], firstName:[], lastName:[]}}
     */
    public function book(array $data)
    {
        $payload = $data;

        // Transform paxDetails to match Travelopro's official spec
        if (!empty($data['paxDetails']) && is_array($data['paxDetails'])) {
            $transformedPax = [];

            foreach ($data['paxDetails'] as $room) {
                $roomNo = $room['room_no'] ?? 1;
                $transformed = ['room_no' => $roomNo];

                $adultTitles     = [];
                $adultFirstNames = [];
                $adultLastNames  = [];
                $childTitles     = [];
                $childFirstNames = [];
                $childLastNames  = [];

                // Handle our internal flat pax[] structure
                if (!empty($room['pax']) && is_array($room['pax'])) {
                    foreach ($room['pax'] as $pax) {
                        $type      = strtoupper($pax['type'] ?? 'AD');
                        $title     = $pax['Title']     ?? $pax['title']     ?? 'Mr';
                        $firstName = $pax['FirstName'] ?? $pax['firstName'] ?? '';
                        $lastName  = $pax['LastName']  ?? $pax['lastName']  ?? '';

                        if (in_array($type, ['CH', 'INF', 'CHILD', 'INFANT'], true)) {
                            $childTitles[]     = $title;
                            $childFirstNames[] = $firstName;
                            $childLastNames[]  = $lastName;
                        } else {
                            $adultTitles[]     = $title;
                            $adultFirstNames[] = $firstName;
                            $adultLastNames[]  = $lastName;
                        }
                    }
                }

                // Handle legacy adult/child object structure (already in Travelopro format)
                if (!empty($room['adult']) && is_array($room['adult'])) {
                    $adultTitles     = $room['adult']['title']     ?? [];
                    $adultFirstNames = $room['adult']['firstName'] ?? [];
                    $adultLastNames  = $room['adult']['lastName']  ?? [];
                }
                if (!empty($room['child']) && is_array($room['child'])) {
                    $childTitles     = $room['child']['title']     ?? [];
                    $childFirstNames = $room['child']['firstName'] ?? [];
                    $childLastNames  = $room['child']['lastName']  ?? [];
                }

                // Build the official Travelopro paxDetails structure
                if (!empty($adultFirstNames)) {
                    $transformed['adult'] = [
                        'title'     => $adultTitles,
                        'firstName' => $adultFirstNames,
                        'lastName'  => $adultLastNames,
                    ];
                }

                if (!empty($childFirstNames)) {
                    $transformed['child'] = [
                        'title'     => $childTitles,
                        'firstName' => $childFirstNames,
                        'lastName'  => $childLastNames,
                    ];
                }

                $transformedPax[] = $transformed;
            }

            $payload['paxDetails'] = $transformedPax;
        }

        Log::info('Travelopro Hotel Book - Final paxDetails payload', ['paxDetails' => $payload['paxDetails'] ?? []]);

        return $this->sendRequest('hotel_book', $payload, 'Hotel Booking');
    }


    /**
     * Get Hotel Booking Details.
     */
    public function getBookingDetails(array $data)
    {
        return $this->sendRequest('bookingDetails', $data, 'Hotel Booking Details');
    }

    /**
     * Get Hotel Cancellation Charge.
     */
    public function getCancelCharge(array $data)
    {
        // Requires supplierConfirmationNum, referenceNum, sessionId, productId, tokenId
        return $this->sendRequest('hotel_cancel_charge', $data, 'Get Cancellation Charge');
    }

    /**
     * Cancel Hotel Booking.
     */
    public function cancel(array $data)
    {
        return $this->sendRequest('cancel', $data, 'Cancel Booking');
    }

    /**
     * Sync cities to local database.
     */
    public function syncCities($startFrom = 1)
    {
        $batchSize = 500;
        $from = $startFrom;
        $totalSynced = 0;
        $retryLimit = 3;
        $syncedCityCodes = [];

        // --- FIRST PASS: English Names ---
        Log::info("Starting Hotel Cities sync: English Pass from index {$from} with batch size {$batchSize}");
        
        $currentPage = 1;

        while (true) {
            $to = $from + $batchSize - 1;
            $cities = [];
            $attempts = 0;

            Log::info("SYNC_PROCESS: Syncing cities starting from index {$from}...");

            while ($attempts < $retryLimit) {
                try {
                    $response = $this->getCities(['from' => $from, 'to' => $to, 'requiredLanguage' => 'ENG']);
                    $cities = $response['cities'] ?? $response['Cities'] ?? [];
                    
                    if (!empty($cities)) break;
                    
                    if (isset($response['cities']) || isset($response['Cities'])) break;

                    Log::warning("SYNC_PROCESS: Empty response for range {$from}-{$to}. Retrying...");
                    $attempts++;
                    sleep(1);
                } catch (\Exception $e) {
                    $attempts++;
                    Log::warning("SYNC_PROCESS: Error at index {$from}: " . $e->getMessage());
                    if ($attempts >= $retryLimit) break;
                    sleep(1);
                }
            }

            if (empty($cities)) {
                Log::info("SYNC_PROCESS: Completed English pass at index {$from}.");
                break;
            }

            $data = [];
            foreach ($cities as $city) {
                $cityCode = $city['id'] ?? $city['CityCode'] ?? null;
                $cityName = $city['city_name'] ?? $city['CityName'] ?? null;
                $countryName = $city['country_name'] ?? $city['CountryName'] ?? null;
                $countryCode = $city['country_code'] ?? $city['CountryCode'] ?? null;
                $latitude = $city['latitude'] ?? $city['Latitude'] ?? null;
                $longitude = $city['longitude'] ?? $city['Longitude'] ?? null;

                if (!$cityCode || !$cityName) continue;

                $data[] = [
                    'city_code' => (string) $cityCode,
                    'city_name_en' => $cityName,
                    'country_code' => $countryCode,
                    'country_name_en' => $countryName,
                    'latitude' => ($latitude !== null && $latitude !== '') ? (string) $latitude : null,
                    'longitude' => ($longitude !== null && $longitude !== '') ? (string) $longitude : null,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                $syncedCityCodes[] = (string) $cityCode;
            }

            if (!empty($data)) {
                \App\Models\HotelCity::upsert($data, ['city_code'], ['city_name_en', 'country_name_en', 'country_code', 'latitude', 'longitude', 'updated_at']);
                $totalSynced += count($data);
                Log::info("SYNC_PROCESS: Total Synced: {$totalSynced}");
            }

            // Standard advance logic
            if (count($cities) < $batchSize) {
                 Log::info("SYNC_PROCESS: Finalizing English pass.");
                 break;
            }
            
            $from += $batchSize;
        }

        // --- SECOND PASS: Arabic Names (For all synced codes) ---
        if (!empty($syncedCityCodes)) {
            Log::info("Starting Hotel Cities sync: Arabic Pass for " . count($syncedCityCodes) . " cities.");
            $fromAr = $startFrom;
            while ($fromAr < ($startFrom + count($syncedCityCodes))) {
                $toAr = $fromAr + $batchSize - 1;
                $citiesAr = [];
                $attempts = 0;

                while ($attempts < $retryLimit) {
                    try {
                        $response = $this->getCities(['from' => $fromAr, 'to' => $toAr, 'requiredLanguage' => 'ARA']);
                        $citiesAr = $response['cities'] ?? $response['Cities'] ?? [];
                        break;
                    } catch (\Exception $e) {
                        $attempts++;
                        Log::warning("Batch sync (AR) attempt {$attempts} failed for range {$fromAr}-{$toAr}");
                        sleep(2);
                    }
                }

                if (empty($citiesAr)) break;

                $knownCodesLookup = array_flip($syncedCityCodes);
                $dataAr = [];
                foreach ($citiesAr as $city) {
                    $id = $city['id'] ?? $city['CityCode'] ?? null;
                    $cityNameAr = $city['city_name'] ?? $city['CityName'] ?? null;
                    $countryNameAr = $city['country_name'] ?? $city['CountryName'] ?? null;

                    if (!$id || !$cityNameAr || !isset($knownCodesLookup[(string) $id])) {
                        continue;
                    }

                    $dataAr[] = [
                        'city_code' => (string) $id,
                        'city_name_ar' => $cityNameAr,
                        'country_name_ar' => $countryNameAr,
                        'updated_at' => now(),
                    ];
                }

                if (!empty($dataAr)) {
                    \App\Models\HotelCity::upsert($dataAr, ['city_code'], ['city_name_ar', 'country_name_ar', 'updated_at']);
                }
                
                Log::info("Arabic names updated for batch {$fromAr}-{$toAr}");
                if (count($citiesAr) < $batchSize) break;
                $fromAr += $batchSize;
            }
        }

        // --- FALLBACK: Standard prominent cities (Optional, but using real IDs if possible) ---
        // Note: In a real environment, you'd want these IDs to match the supplier's actual IDs.
        $prominentCities = [
            ['city_code' => '13217', 'city_name_en' => 'Makkah', 'city_name_ar' => 'مكة المكرمة', 'country_code' => 'SA', 'country_name_en' => 'Saudi Arabia', 'country_name_ar' => 'المملكة العربية السعودية'],
            ['city_code' => '13191', 'city_name_en' => 'Madinah', 'city_name_ar' => 'المدينة المنورة', 'country_code' => 'SA', 'country_name_en' => 'Saudi Arabia', 'country_name_ar' => 'المملكة العربية السعودية'],
            ['city_code' => '13233', 'city_name_en' => 'Riyadh', 'city_name_ar' => 'الرياض', 'country_code' => 'SA', 'country_name_en' => 'Saudi Arabia', 'country_name_ar' => 'المملكة العربية السعودية'],
            ['city_code' => '13184', 'city_name_en' => 'Jeddah', 'city_name_ar' => 'جدة', 'country_code' => 'SA', 'country_name_en' => 'Saudi Arabia', 'country_name_ar' => 'المملكة العربية السعودية'],
            ['city_code' => '13158', 'city_name_en' => 'Dammam', 'city_name_ar' => 'الدمام', 'country_code' => 'SA', 'country_name_en' => 'Saudi Arabia', 'country_name_ar' => 'المملكة العربية السعودية'],
            ['city_code' => '1792',  'city_name_en' => 'Dubai', 'city_name_ar' => 'دبي', 'country_code' => 'AE', 'country_name_en' => 'United Arab Emirates', 'country_name_ar' => 'الإمارات العربية المتحدة'],
        ];

        foreach ($prominentCities as $city) {
            \App\Models\HotelCity::updateOrCreate(['city_code' => $city['city_code']], array_merge($city, ['is_active' => true]));
        }

        return [
            'status' => 'success',
            'count' => max($totalSynced, count($prominentCities)),
            'message' => $totalSynced > 0 ? "Full sync complete. Synced {$totalSynced} cities." : "API Timeout or no cities found. Fallback major cities seeded."
        ];
    }

    /**
     * Get Cities.
     */
    public function getCities(array $data = [])
    {
        return $this->sendRequest('cities', $data, 'Get Cities', 'GET');
    }

    /**
     * Get Languages.
     */
    public function getLanguages(array $data = [])
    {
        $data = array_merge(['from' => 1, 'to' => 100], $data);
        return $this->sendRequest('languages', $data, 'Get Languages', 'GET');
    }
}
