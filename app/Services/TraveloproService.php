<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TraveloproService
{
    protected $userId;
    protected $password;
    protected $access;
    protected $baseUrl;   // e.g. https://travelnext.works/api/aeroVE5

    /**
     * Helper to log API transaction
     */
    protected function logApiTransaction($action, $endpoint, $method, $requestPayload, $responsePayload, $statusCode, $executionTime, $bookingId = null)
    {
        try {
            $sanitizedRequest = is_array($requestPayload) ? $requestPayload : $requestPayload;
            if (is_array($sanitizedRequest) && isset($sanitizedRequest['user_password'])) {
                $sanitizedRequest['user_password'] = '***';
            }

            return \App\Models\FlightApiLog::create([
                'user_id' => auth()->id(),
                'booking_id' => $bookingId,
                'action' => $action,
                'endpoint' => $endpoint,
                'method' => $method,
                'request_payload' => $sanitizedRequest,
                'response_payload' => $responsePayload,
                'status_code' => $statusCode,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'execution_time' => $executionTime,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to save FlightApiLog', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Persist a lightweight record of the flight search query into flight_search_logs.
     */
    protected function logFlightSearch(array $payload): void
    {
        try {
            $legs = $payload['OriginDestinationInfo'] ?? [];
            $firstLeg = is_array($legs[0] ?? null) ? $legs[0] : [];

            $origin = strtoupper(substr(trim((string) ($firstLeg['airportOriginCode'] ?? '')), 0, 3));
            $destination = strtoupper(substr(trim((string) ($firstLeg['airportDestinationCode'] ?? '')), 0, 3));
            $rawDepDate = $firstLeg['departureDate'] ?? null;
            $rawRetDate = $firstLeg['returnDate'] ?? ($legs[1]['departureDate'] ?? null);

            $departureDate = !empty($rawDepDate) ? \Carbon\Carbon::parse($rawDepDate)->toDateString() : null;
            $returnDate = !empty($rawRetDate) ? \Carbon\Carbon::parse($rawRetDate)->toDateString() : null;

            if ($origin === '' || $destination === '' || $departureDate === null) {
                return;
            }

            \App\Models\FlightSearchLog::create([
                'user_id'          => auth()->id(),
                'origin_code'      => $origin,
                'destination_code' => $destination,
                'departure_date'   => $departureDate,
                'return_date'      => $returnDate,
                'adults'           => (int) ($payload['adults'] ?? 1),
                'children'         => (int) ($payload['childs'] ?? 0),
                'infants'          => (int) ($payload['infants'] ?? 0),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to save FlightSearchLog', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Determine whether a Travelopro FareType string represents an LCC (Low-Cost Carrier) fare.
     * In Travelopro Aero API, WebFare = LCC (ticketed directly at Booking step; Ticket Order API must NOT be called).
     * Public / Private = Non-LCC (GDS/NDC fare; requires Ticket Order API after Booking + Payment).
     */
    public static function isLccFareType(?string $fareType): bool
    {
        if (empty($fareType)) {
            return false;
        }

        $normalized = strtolower(trim($fareType));
        return in_array($normalized, ['webfare', 'lcc', 'lowcost', 'low_cost'], true);
    }

    /**
     * Determine whether a local Booking is an LCC flight booking where Ticket Order API must be skipped.
     * Checks FlightBooking itinerary metadata first, then falls back to the stored createBooking API log.
     */
    public function isLccBooking($booking): bool
    {
        if (!$booking) {
            return false;
        }

        // 1. Check persisted itinerary_data metadata on FlightBooking
        $itineraryData = $booking->flightBooking->itinerary_data ?? null;
        if (is_string($itineraryData)) {
            $itineraryData = json_decode($itineraryData, true);
        }
        if (is_array($itineraryData)) {
            if (array_key_exists('is_lcc', $itineraryData)) {
                return filter_var($itineraryData['is_lcc'], FILTER_VALIDATE_BOOLEAN);
            }
            if (!empty($itineraryData['fare_type'])) {
                return self::isLccFareType((string) $itineraryData['fare_type']);
            }
            if (!empty($itineraryData['FareType'])) {
                return self::isLccFareType((string) $itineraryData['FareType']);
            }
        }

        // 2. Fallback: inspect the createBooking FlightApiLog for this booking
        try {
            $log = \App\Models\FlightApiLog::where('action', 'createBooking')
                ->where(function ($q) use ($booking) {
                    $q->where('booking_id', $booking->id);
                    if (!empty($booking->booking_reference)) {
                        $q->orWhere('response_payload', 'like', '%' . $booking->booking_reference . '%');
                    }
                })
                ->latest('id')
                ->first();

            if ($log) {
                $req = is_string($log->request_payload) ? json_decode($log->request_payload, true) : $log->request_payload;
                $res = is_string($log->response_payload) ? json_decode($log->response_payload, true) : $log->response_payload;

                $reqFareType = $req['flightBookingInfo']['fareType'] ?? ($req['fareType'] ?? null);
                if (self::isLccFareType(is_string($reqFareType) ? $reqFareType : null)) {
                    return true;
                }

                $bookResult = $res['BookFlightResponse']['BookFlightResult']
                    ?? $res['CreateBookingResponse']['CreateBookingResult']
                    ?? $res['AirBookingResponse']['AirBookingResult']
                    ?? $res['AirBookingResult']
                    ?? [];

                if (isset($bookResult['IsLCC']) && filter_var($bookResult['IsLCC'], FILTER_VALIDATE_BOOLEAN)) {
                    return true;
                }

                // If Travelopro already returned TicketStatus=TICKETED at booking time, it is auto-ticketed (LCC)
                $bookStatus = strtoupper((string) ($bookResult['TicketStatus'] ?? ($bookResult['Status'] ?? '')));
                if ($bookStatus === 'TICKETED') {
                    return true;
                }
            }
        } catch (\Exception $e) {
            Log::warning("isLccBooking fallback inspection failed for Booking #{$booking->id}: " . $e->getMessage());
        }

        return false;
    }

    /**
     * Explicit endpoint map — avoids fragile str_replace URL building.
     */
    protected const ENDPOINTS = [
        'search'              => 'availability',
        'revalidate'          => 'revalidate',
        'booking'             => 'booking',
        'ticket_order'        => 'ticket_order',
        'trip_details'        => 'trip_details',
        'booking_notes'       => 'booking_notes',
        'cancel'              => 'cancel',
        'void_quote'          => 'void_quote',
        'void_ticket'         => 'void_ticket',
        'refund_quote'        => 'refund_quote',
        'refund_ticket'       => 'refund_ticket',
        'reissue_quote'       => 'reissue_quote',
        'reissue_ticket'      => 'reissue_ticket',
        'post_ticket_status'  => 'search_post_ticket_status',
        'extra_services'      => 'extra_services',
        'fare_rules'          => 'fare_rules',
        'airport_list'        => 'airport_list',
        'airline_list'        => 'airline_list',
    ];

    public function __construct()
    {
        $cfg = TraveloproConfig::active();

        $this->userId   = $cfg['user_id'];
        $this->password = $cfg['password'];
        $this->access   = $cfg['access'];
        $this->baseUrl  = $cfg['flight_url'];
    }

    /**
     * Build a full endpoint URL from the ENDPOINTS map.
     */
    private function endpoint(string $key): string
    {
        $path = self::ENDPOINTS[$key] ?? $key;
        return "{$this->baseUrl}/{$path}";
    }

    /**
     * Return a pre-configured HTTP client with SSL verification via cacert.pem.
     */
    private function httpClient(?int $timeout = null): \Illuminate\Http\Client\PendingRequest
    {
        $timeout = $timeout ?? TraveloproConfig::active()['timeout'];
        $verifySsl = env('TRAVELOPRO_VERIFY_SSL');
        if ($verifySsl !== null) {
            $verify = filter_var($verifySsl, FILTER_VALIDATE_BOOLEAN);
        } else {
            // In local development or testing environments where antivirus SSL inspection (e.g. Avast) intercepts traffic, verify => false
            $verify = !app()->isLocal();
        }

        $certPath = base_path('cacert.pem');
        if ($verify && file_exists($certPath)) {
            $options = ['verify' => $certPath];
        } else {
            $options = ['verify' => $verify];
        }

        $connectTimeout = min(20, $timeout);

        return \Illuminate\Support\Facades\Http::withOptions($options)
            ->connectTimeout($connectTimeout)
            ->timeout($timeout);
    }

    /**
     * Base auth payload appended to every request.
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

    /**
     * Search for flights.
     *
     * @param array $data
     * @return array
     */
    public function searchFlights(array $data)
    {
        $payload = array_merge($this->authPayload(), [
            'requiredCurrency'      => $data['requiredCurrency'] ?? 'SAR',
            'journeyType'           => $data['journeyType'],
            'OriginDestinationInfo' => $this->formatItinerary($data['OriginDestinationInfo']),
            'class'                 => $data['class'] ?? 'Economy',
            'adults'                => (int)($data['adults'] ?? 1),
            'childs'                => (int)($data['childs'] ?? 0),
            'infants'               => (int)($data['infants'] ?? 0),
            'airlineCode'           => $data['airlineCode'] ?? '',
            'directFlight'          => $data['directFlight'] ?? 'false',
        ]);

        $safeLogPayload = $payload;
        if (isset($safeLogPayload['user_password'])) {
            $safeLogPayload['user_password'] = '***MASKED***';
        }
        Log::info('Travelopro Search Request', ['payload' => $safeLogPayload]);
        $this->logFlightSearch($payload);

        $startTime = microtime(true);
        try {
            $response = $this->httpClient()->post($url = $this->endpoint('search'), $payload);
            $executionTime = microtime(true) - $startTime;

            $this->logApiTransaction('search', $url, 'POST', $payload, $response->json(), $response->status(), $executionTime);

            if ($response->successful()) {
                $results = $response->json();
                
                $itineraryCount = 0;
                if (isset($results['AirSearchResponse']['AirSearchResult']['FareItineraries']['FareItinerary'])) {
                    $itineraryCount = count($results['AirSearchResponse']['AirSearchResult']['FareItineraries']['FareItinerary']);
                } elseif (isset($results['AirSearchResponse']['AirSearchResult']['FareItineraries'])) {
                    $itineraryCount = count($results['AirSearchResponse']['AirSearchResult']['FareItineraries']);
                }

                Log::info("Travelopro Search Response received in {$executionTime}s. Count: {$itineraryCount}");

                // Save full formatted raw JSON response to a dedicated file for easy inspection
                try {
                    @file_put_contents(storage_path('logs/travelopro_flight_search.json'), json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                    Log::channel('single')->info("Travelopro Raw Flight Search Payload saved to storage/logs/travelopro_flight_search.json", [
                        'count' => $itineraryCount,
                        'sample_first_itinerary' => $results['AirSearchResponse']['AirSearchResult']['FareItineraries'][0] ?? ($results['AirSearchResponse']['AirSearchResult']['FareItineraries'] ?? null)
                    ]);
                } catch (\Exception $logEx) {
                    Log::warning("Could not write travelopro_flight_search.json: " . $logEx->getMessage());
                }
                
                // Apply Profit Margin
                $margin     = floatval(\App\Models\Setting::get('flight_margin', 0));
                $marginType = \App\Models\Setting::get('flight_margin_type', 'percentage');

                if ($margin > 0 && isset($results['AirSearchResponse']['AirSearchResult']['FareItineraries']) && is_array($results['AirSearchResponse']['AirSearchResult']['FareItineraries'])) {
                    $this->applyMarginToFareItineraries(
                        $results['AirSearchResponse']['AirSearchResult']['FareItineraries'],
                        $margin,
                        $marginType
                    );
                }
                
                return $results;
            }

            Log::error('Travelopro Search Error', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);

            return [
                'status' => 'error',
                'message' => 'Failed to fetch flight data',
                'details' => $response->json()
            ];

        } catch (\Exception $e) {
            Log::error('Travelopro Search Exception', ['message' => $e->getMessage()]);

            return [
                'status' => 'error',
                'message' => 'Service unavailable',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Apply profit margin uniformly to any Travelopro FareItineraries structure
     * (indexed list of ['FareItinerary' => ...], single associative ['FareItinerary' => ...],
     * ['FareItinerary' => [0 => ...]], or direct itinerary entries).
     */
    public function applyMarginToFareItineraries(array &$fareItineraries, float $margin, string $marginType = 'percentage'): void
    {
        if ($margin <= 0) {
            return;
        }

        if (isset($fareItineraries['FareItinerary']) && is_array($fareItineraries['FareItinerary'])) {
            if (isset($fareItineraries['FareItinerary']['AirItineraryFareInfo'])) {
                $this->applyMarginToItinerary($fareItineraries['FareItinerary'], $margin, $marginType);
            } else {
                foreach ($fareItineraries['FareItinerary'] as &$itinerary) {
                    $this->applyMarginToItinerary($itinerary, $margin, $marginType);
                }
                unset($itinerary);
            }
            return;
        }

        if (isset($fareItineraries['AirItineraryFareInfo'])) {
            $this->applyMarginToItinerary($fareItineraries, $margin, $marginType);
            return;
        }

        foreach ($fareItineraries as &$itinerary) {
            $this->applyMarginToItinerary($itinerary, $margin, $marginType);
        }
        unset($itinerary);
    }

    /**
     * Extract the first unwrapped FareItinerary from an AirSearchResult / AirRevalidateResult payload.
     */
    public function extractFirstItinerary(array $airResult): ?array
    {
        $fareItins = $airResult['FareItineraries'] ?? null;
        if (!is_array($fareItins) || empty($fareItins)) {
            return null;
        }

        if (isset($fareItins['FareItinerary']) && is_array($fareItins['FareItinerary'])) {
            if (isset($fareItins['FareItinerary']['AirItineraryFareInfo'])) {
                return $fareItins['FareItinerary'];
            }
            if (isset($fareItins['FareItinerary'][0]) && is_array($fareItins['FareItinerary'][0])) {
                return $fareItins['FareItinerary'][0]['FareItinerary'] ?? $fareItins['FareItinerary'][0];
            }
            return $fareItins['FareItinerary'];
        }

        if (isset($fareItins[0]) && is_array($fareItins[0])) {
            return $fareItins[0]['FareItinerary'] ?? $fareItins[0];
        }

        if (isset($fareItins['AirItineraryFareInfo'])) {
            return $fareItins;
        }

        return null;
    }

    /**
     * Helper to apply margin to a single flight itinerary (handles both wrapped ['FareItinerary' => ...] and unwrapped shapes).
     * Supports two modes: 'percentage' (default) or 'fixed' (flat SAR amount added to total fare).
     */
    private function applyMarginToItinerary(&$itinerary, $margin, $marginType = 'percentage')
    {
        if (!is_array($itinerary) || $margin <= 0) {
            return;
        }

        if (isset($itinerary['FareItinerary']) && is_array($itinerary['FareItinerary'])) {
            $target = &$itinerary['FareItinerary'];
        } else {
            $target = &$itinerary;
        }

        if (isset($target['AirItineraryFareInfo']['ItinTotalFares']['TotalFare']['Amount'])) {
            $oldAmount = floatval($target['AirItineraryFareInfo']['ItinTotalFares']['TotalFare']['Amount']);

            if ($marginType === 'fixed') {
                $newAmount = $oldAmount + $margin;
            } else {
                $newAmount = $oldAmount * (1 + ($margin / 100));
            }

            $target['AirItineraryFareInfo']['ItinTotalFares']['TotalFare']['Amount'] = number_format($newAmount, 2, '.', '');

            // Also update BaseFare proportionally
            if (isset($target['AirItineraryFareInfo']['ItinTotalFares']['BaseFare']['Amount'])) {
                $oldBase = floatval($target['AirItineraryFareInfo']['ItinTotalFares']['BaseFare']['Amount']);
                if ($marginType === 'fixed') {
                    $target['AirItineraryFareInfo']['ItinTotalFares']['BaseFare']['Amount'] = number_format($oldBase + $margin, 2, '.', '');
                } else {
                    $target['AirItineraryFareInfo']['ItinTotalFares']['BaseFare']['Amount'] = number_format($oldBase * (1 + ($margin / 100)), 2, '.', '');
                }
            }
        }
    }

    /**
     * Format OriginDestinationInfo array.
     *
     * @param array $itineraries
     * @return array
     */
    private function formatItinerary(array $itineraries)
    {
        return array_map(function ($segment) {
            $item = [
                'departureDate'          => $segment['departureDate'],
                'airportOriginCode'      => (string)($segment['airportOriginCode'] ?? ''),
                'airportDestinationCode' => (string)($segment['airportDestinationCode'] ?? ''),
            ];

            if (!empty($segment['returnDate'])) {
                $item['returnDate'] = $segment['returnDate'];
            }

            return $item;
        }, $itineraries);
    }

    /**
     * Get list of airports.
     *
     * @return array
     */
    public function getAirportList(array $params = [], $force = false)
    {
        $cacheKey = 'travelopro_airports_' . md5(serialize($params));
        
        if ($force) {
            cache()->forget($cacheKey);
        }

        return cache()->remember($cacheKey, 60 * 24, function () use ($params) {
            $payload = array_merge($this->authPayload(), $params);
            $url = $this->endpoint('airport_list');

            Log::info('Travelopro Airport List Request', ['url' => $url]);

            try {
                $response = $this->httpClient(120)->post($url, $payload);

                if ($response->successful()) {
                    return $response->json();
                }

                Log::error('Travelopro Airport List Error', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);

                return [];

            } catch (\Exception $e) {
                Log::error('Travelopro Airport List Exception', ['message' => $e->getMessage()]);
                return [];
            }
        });
    }

    /**
     * Sync airports to local database.
     *
     * @return array
     */
    public function syncAirports($force = false)
    {
        $maxAttempts = 3;
        $syncResult = [
            'status' => 'error',
            'count' => 0,
            'message' => 'No data received from API'
        ];

        // --- FIRST PASS: English Names ---
        $list = [];
        $attempt = 1;
        while ($attempt <= $maxAttempts) {
            try {
                $response = $this->getAirportList([], $force);
                if (isset($response[0]['AirportCode'])) {
                    $list = $response;
                } elseif (isset($response['Airports']['Airport'])) {
                    $list = $response['Airports']['Airport'];
                }
                
                if (!empty($list)) break;
            } catch (\Exception $e) {
                Log::warning("Airport sync (EN) attempt {$attempt} failed: " . $e->getMessage());
            }
            $attempt++;
            sleep(2);
        }

        if (!empty($list)) {
            $data = [];
            $knownCodes = [];
            foreach ($list as $item) {
                $rawCode = trim((string) ($item['AirportCode'] ?? $item['airport_code'] ?? ''));
                if ($rawCode === '') {
                    continue;
                }
                $code = substr($rawCode, 0, 10);
                $knownCodes[$code] = true;
                $data[] = [
                    'airport_code' => $code,
                    'airport_name' => $item['AirportName'] ?? $item['airport_name'] ?? null,
                    'city_code' => substr(trim((string) ($item['CityCode'] ?? $item['City'] ?? $item['city_code'] ?? '')), 0, 10),
                    'city_name' => $item['CityName'] ?? $item['City'] ?? $item['city_name'] ?? null,
                    'country_code' => substr(trim((string) ($item['CountryCode'] ?? $item['Country'] ?? $item['country_code'] ?? '')), 0, 10),
                    'country_name' => $item['CountryName'] ?? $item['Country'] ?? $item['country_name'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                if (count($data) >= 500) {
                    \App\Models\Airport::upsert($data, ['airport_code'], ['airport_name', 'city_code', 'city_name', 'country_code', 'country_name', 'updated_at']);
                    $data = [];
                }
            }
            if (!empty($data)) {
                \App\Models\Airport::upsert($data, ['airport_code'], ['airport_name', 'city_code', 'city_name', 'country_code', 'country_name', 'updated_at']);
            }
            $syncResult = ['status' => 'success', 'count' => count($knownCodes), 'message' => 'Airports synced successfully (EN pass)'];
        }

        // --- SECOND PASS: Arabic Names (Optional/Conditional) ---
        if (!empty($list) && !empty($knownCodes)) {
            try {
                $responseAr = $this->getAirportList(['requiredLanguage' => 'ARA'], $force);
                $listAr = isset($responseAr[0]['AirportCode']) ? $responseAr : ($responseAr['Airports']['Airport'] ?? []);
                
                if (!empty($listAr)) {
                    $dataAr = [];
                    foreach ($listAr as $item) {
                        $rawCode = trim((string) ($item['AirportCode'] ?? $item['airport_code'] ?? ''));
                        if ($rawCode === '') {
                            continue;
                        }
                        $code = substr($rawCode, 0, 10);
                        if (!isset($knownCodes[$code])) {
                            continue;
                        }
                        $dataAr[] = [
                            'airport_code' => $code,
                            'airport_name_ar' => $item['AirportName'] ?? $item['airport_name'] ?? null,
                            'city_name_ar' => $item['CityName'] ?? $item['City'] ?? $item['city_name'] ?? null,
                            'country_name_ar' => $item['CountryName'] ?? $item['Country'] ?? $item['country_name'] ?? null,
                            'updated_at' => now(),
                        ];

                        if (count($dataAr) >= 500) {
                            \App\Models\Airport::upsert($dataAr, ['airport_code'], ['airport_name_ar', 'city_name_ar', 'country_name_ar', 'updated_at']);
                            $dataAr = [];
                        }
                    }
                    if (!empty($dataAr)) {
                        \App\Models\Airport::upsert($dataAr, ['airport_code'], ['airport_name_ar', 'city_name_ar', 'country_name_ar', 'updated_at']);
                    }
                    $syncResult['message'] = 'Airports synced successfully (EN & AR pass)';
                }
            } catch (\Exception $e) {
                Log::warning("Airport sync (AR pass) failed: " . $e->getMessage());
            }
        }

        // --- FALLBACK / SEEDER: Rich data for all Saudi and major International airports ---
        $fallbackAirports = [
            // KSA Airports
            ['airport_code' => 'JED', 'airport_name' => 'King Abdulaziz International', 'airport_name_ar' => 'مطار الملك عبد العزيز الدولي', 'city_code' => 'JED', 'city_name' => 'Jeddah', 'city_name_ar' => 'جدة', 'country_code' => 'SA', 'country_name' => 'Saudi Arabia', 'country_name_ar' => 'المملكة العربية السعودية'],
            ['airport_code' => 'RUH', 'airport_name' => 'King Khalid International', 'airport_name_ar' => 'مطار الملك خالد الدولي', 'city_code' => 'RUH', 'city_name' => 'Riyadh', 'city_name_ar' => 'الرياض', 'country_code' => 'SA', 'country_name' => 'Saudi Arabia', 'country_name_ar' => 'المملكة العربية السعودية'],
            ['airport_code' => 'DMM', 'airport_name' => 'King Fahd International', 'airport_name_ar' => 'مطار الملك فهد الدولي', 'city_code' => 'DMM', 'city_name' => 'Dammam', 'city_name_ar' => 'الدمام', 'country_code' => 'SA', 'country_name' => 'Saudi Arabia', 'country_name_ar' => 'المملكة العربية السعودية'],
            ['airport_code' => 'MED', 'airport_name' => 'Prince Mohammad bin Abdulaziz', 'airport_name_ar' => 'مطار الأمير محمد بن عبد العزيز', 'city_code' => 'MED', 'city_name' => 'Medina', 'city_name_ar' => 'المدينة المنورة', 'country_code' => 'SA', 'country_name' => 'Saudi Arabia', 'country_name_ar' => 'المملكة العربية السعودية'],
            ['airport_code' => 'AHB', 'airport_name' => 'Abha Airport', 'airport_name_ar' => 'مطار أبها الدولي', 'city_code' => 'Abha', 'city_name' => 'Abha', 'city_name_ar' => 'أبها', 'country_code' => 'SA', 'country_name' => 'Saudi Arabia', 'country_name_ar' => 'المملكة العربية السعودية'],
            ['airport_code' => 'GIZ', 'airport_name' => 'Jizan Regional Airport', 'airport_name_ar' => 'مطار جيزان الإقليمي', 'city_code' => 'Gizan', 'city_name' => 'Gizan', 'city_name_ar' => 'جازان', 'country_code' => 'SA', 'country_name' => 'Saudi Arabia', 'country_name_ar' => 'المملكة العربية السعودية'],
            ['airport_code' => 'ELQ', 'airport_name' => 'Prince Nayef bin Abdulaziz Regional', 'airport_name_ar' => 'مطار الأمير نايف بن عبد العزيز الدولي', 'city_code' => 'Gassim', 'city_name' => 'Gassim', 'city_name_ar' => 'القصيم', 'country_code' => 'SA', 'country_name' => 'Saudi Arabia', 'country_name_ar' => 'المملكة العربية السعودية'],
            ['airport_code' => 'TUU', 'airport_name' => 'Tabuk Regional Airport', 'airport_name_ar' => 'مطار تبوك الإقليمي', 'city_code' => 'Tabuk', 'city_name' => 'Tabuk', 'city_name_ar' => 'تبوك', 'country_code' => 'SA', 'country_name' => 'Saudi Arabia', 'country_name_ar' => 'المملكة العربية السعودية'],
            ['airport_code' => 'HAS', 'airport_name' => 'Ha\'il Regional Airport', 'airport_name_ar' => 'مطار حائل الإقليمي', 'city_code' => 'Hail', 'city_name' => 'Hail', 'city_name_ar' => 'حائل', 'country_code' => 'SA', 'country_name' => 'Saudi Arabia', 'country_name_ar' => 'المملكة العربية السعودية'],
            ['airport_code' => 'TIF', 'airport_name' => 'Taif Regional Airport', 'airport_name_ar' => 'مطار الطائف الإقليمي', 'city_code' => 'Taif', 'city_name' => 'Taif', 'city_name_ar' => 'الطائف', 'country_code' => 'SA', 'country_name' => 'Saudi Arabia', 'country_name_ar' => 'المملكة العربية السعودية'],
            ['airport_code' => 'HOF', 'airport_name' => 'Al-Ahsa International Airport', 'airport_name_ar' => 'مطار الأحساء الدولي', 'city_code' => 'Hofuf', 'city_name' => 'Hofuf', 'city_name_ar' => 'الهفوف', 'country_code' => 'SA', 'country_name' => 'Saudi Arabia', 'country_name_ar' => 'المملكة العربية السعودية'],
            ['airport_code' => 'YNB', 'airport_name' => 'Yanbu Airport', 'airport_name_ar' => 'مطار ينبع الدولي', 'city_code' => 'Yanbu', 'city_name' => 'Yanbu', 'city_name_ar' => 'ينبع', 'country_code' => 'SA', 'country_name' => 'Saudi Arabia', 'country_name_ar' => 'المملكة العربية السعودية'],
            ['airport_code' => 'DWD', 'airport_name' => 'Dawadmi Domestic Airport', 'airport_name_ar' => 'مطار الدوادمي المحلي', 'city_code' => 'Dawadmi', 'city_name' => 'Dawadmi', 'city_name_ar' => 'الدوادمي', 'country_code' => 'SA', 'country_name' => 'Saudi Arabia', 'country_name_ar' => 'المملكة العربية السعودية'],
            ['airport_code' => 'NUM', 'airport_name' => 'Neom Bay Airport', 'airport_name_ar' => 'مطار خليج نيوم', 'city_code' => 'Neom', 'city_name' => 'Neom', 'city_name_ar' => 'نيوم', 'country_code' => 'SA', 'country_name' => 'Saudi Arabia', 'country_name_ar' => 'المملكة العربية السعودية'],
            ['airport_code' => 'ULH', 'airport_name' => 'Al-Ula Airport', 'airport_name_ar' => 'مطار العلا', 'city_code' => 'Al-Ula', 'city_name' => 'Al-Ula', 'city_name_ar' => 'العلا', 'country_code' => 'SA', 'country_name' => 'Saudi Arabia', 'country_name_ar' => 'المملكة العربية السعودية'],
            
            // Regional & Global Hubs
            ['airport_code' => 'DXB', 'airport_name' => 'Dubai International', 'airport_name_ar' => 'مطار دبي الدولي', 'city_code' => 'DXB', 'city_name' => 'Dubai', 'city_name_ar' => 'دبي', 'country_code' => 'AE', 'country_name' => 'United Arab Emirates', 'country_name_ar' => 'الإمارات العربية المتحدة'],
            ['airport_code' => 'AUH', 'airport_name' => 'Abu Dhabi International', 'airport_name_ar' => 'مطار أبو ظبي الدولي', 'city_code' => 'AUH', 'city_name' => 'Abu Dhabi', 'city_name_ar' => 'أبو ظبي', 'country_code' => 'AE', 'country_name' => 'United Arab Emirates', 'country_name_ar' => 'الإمارات العربية المتحدة'],
            ['airport_code' => 'CAI', 'airport_name' => 'Cairo International', 'airport_name_ar' => 'مطار القاهرة الدولي', 'city_code' => 'CAI', 'city_name' => 'Cairo', 'city_name_ar' => 'القاهرة', 'country_code' => 'EG', 'country_name' => 'Egypt', 'country_name_ar' => 'مصر'],
            ['airport_code' => 'AMM', 'airport_name' => 'Queen Alia International', 'airport_name_ar' => 'مطار الملكة علياء الدولي', 'city_code' => 'AMM', 'city_name' => 'Amman', 'city_name_ar' => 'عمان', 'country_code' => 'JO', 'country_name' => 'Jordan', 'country_name_ar' => 'الأردن'],
            ['airport_code' => 'IST', 'airport_name' => 'Istanbul Airport', 'airport_name_ar' => 'مطار اسطنبول', 'city_code' => 'IST', 'city_name' => 'Istanbul', 'city_name_ar' => 'اسطنبول', 'country_code' => 'TR', 'country_name' => 'Turkey', 'country_name_ar' => 'تركيا'],
            ['airport_code' => 'LHR', 'airport_name' => 'Heathrow Airport', 'airport_name_ar' => 'مطار هيثرو', 'city_code' => 'LON', 'city_name' => 'London', 'city_name_ar' => 'لندن', 'country_code' => 'GB', 'country_name' => 'United Kingdom', 'country_name_ar' => 'المملكة المتحدة'],
            ['airport_code' => 'CDG', 'airport_name' => 'Charles de Gaulle Airport', 'airport_name_ar' => 'مطار شارل ديغول', 'city_code' => 'PAR', 'city_name' => 'Paris', 'city_name_ar' => 'باريس', 'country_code' => 'FR', 'country_name' => 'France', 'country_name_ar' => 'فرنسا'],
        ];

        \App\Models\Airport::upsert($fallbackAirports, ['airport_code'], ['airport_name_ar', 'city_name_ar', 'country_name_ar']);

        if ($syncResult['status'] === 'error' && !empty($fallbackAirports)) {
            return [
                'status' => 'warning',
                'count' => count($fallbackAirports),
                'message' => 'API timeout. Major airports seeded with Arabic names.'
            ];
        }

        return $syncResult;
    }

    /**
     * Get list of airlines.
     *
     * @return array
     */
    public function getAirlineList()
    {
        return cache()->remember('travelopro_airlines', 60 * 24, function () {
            $payload = $this->authPayload();
            $url     = $this->endpoint('airline_list');

            Log::info('Travelopro Airline List Request', ['url' => $url]);

            try {
                $response = $this->httpClient(60)->post($url, $payload);

                if ($response->successful()) {
                    return $response->json();
                }

                Log::error('Travelopro Airline List Error', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);

                return [];

            } catch (\Exception $e) {
                Log::error('Travelopro Airline List Exception', ['message' => $e->getMessage()]);
                return [];
            }
        });
    }
        /**
     * Validate flight fare.
     *
     * @param array $data
     * @return array
     */
    public function validateFare(array $data)
    {
        Log::info('Travelopro Validate Fare Request', ['data' => $data]);

        $payload = array_merge($this->authPayload(), [
            'session_id'               => $data['session_id'],
            'fare_source_code'         => $data['fare_source_code'],
            'fare_source_code_inbound' => $data['fare_source_code_inbound'] ?? '',
        ]);

        $url = $this->endpoint('revalidate');
        $startTime = microtime(true);

        try {
            $response = $this->httpClient(60)->post($url, $payload);
            $executionTime = round(microtime(true) - $startTime, 4);
            $rawJson = $response->json();

            // Log raw supplier request & response (before local profit margin mutation) for certification/audit
            $this->logApiTransaction('validateFare', $url, 'POST', $payload, $rawJson ?? ['raw_body' => $response->body()], $response->status(), $executionTime);

            if ($response->successful()) {
                $result = $rawJson;

                // Record search -> revalidated FareSourceCode mapping so extra_services, fare_rules, and booking ALWAYS use the revalidated code
                $revalResult = $result['AirRevalidateResponse']['AirRevalidateResult'] ?? [];
                $isValidReval = $revalResult['IsValid'] ?? false;
                if ($isValidReval === true || $isValidReval === 'true' || $isValidReval === 'True') {
                    $newFareSourceCode = $this->extractRevalidatedFareSourceCode($result);
                    $newInboundCode = $this->extractRevalidatedInboundFareSourceCode($result)
                        ?? ($data['fare_source_code_inbound'] ?? null);
                    $effectiveSession = $result['SessionId']
                        ?? ($result['AirRevalidateResponse']['SessionId'] ?? $data['session_id']);

                    if (!empty($newFareSourceCode)) {
                        $this->rememberRevalidatedFareSourceCode(
                            (string) $data['session_id'],
                            (string) $data['fare_source_code'],
                            (string) $effectiveSession,
                            $newFareSourceCode,
                            is_string($newInboundCode) && $newInboundCode !== '' ? $newInboundCode : null
                        );
                    }
                }

                // Apply Profit Margin
                $margin     = floatval(\App\Models\Setting::get('flight_margin', 0));
                $marginType = \App\Models\Setting::get('flight_margin_type', 'percentage');

                if ($margin > 0 && isset($result['AirRevalidateResponse']['AirRevalidateResult']['FareItineraries']) && is_array($result['AirRevalidateResponse']['AirRevalidateResult']['FareItineraries'])) {
                    $this->applyMarginToFareItineraries(
                        $result['AirRevalidateResponse']['AirRevalidateResult']['FareItineraries'],
                        $margin,
                        $marginType
                    );
                }

                // For domestic split round-trip inbound leg: percentage scales linearly across legs,
                // while fixed margin is already added once on the outbound leg to avoid double-charging.
                if ($margin > 0 && $marginType !== 'fixed' && isset($result['AirRevalidateResponse']['AirRevalidateResultInbound']['FareItineraries']) && is_array($result['AirRevalidateResponse']['AirRevalidateResultInbound']['FareItineraries'])) {
                    $this->applyMarginToFareItineraries(
                        $result['AirRevalidateResponse']['AirRevalidateResultInbound']['FareItineraries'],
                        $margin,
                        $marginType
                    );
                }
                
                return $result;
            }

            Log::error('Travelopro Validate Fare Error', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);

            return [
                'status' => 'error',
                'message' => 'Failed to validate fare',
                'details' => $response->json()
            ];

        } catch (\Exception $e) {
            Log::error('Travelopro Validate Fare Exception', ['message' => $e->getMessage()]);
            return [
                'status' => 'error',
                'message' => 'Service unavailable',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Create flight booking (PNR).
     *
     * @param array $data
     * @return array
     */
    public function createBooking(array $data)
    {
        Log::info('Travelopro Booking Request', ['data' => $data]);

        $isPassportMandatory = false;
        if (isset($data['IsPassportMandatory'])) {
            if (is_bool($data['IsPassportMandatory'])) {
                $isPassportMandatory = $data['IsPassportMandatory'];
            } else {
                $isPassportMandatory = (strtolower(strval($data['IsPassportMandatory'])) === 'true' || $data['IsPassportMandatory'] === '1' || $data['IsPassportMandatory'] === 1);
            }
        }

        $rawPhone = $data['customerPhone'] ?? '';
        $rawCountryCode = $data['countryCode'] ?? '';
        $cleanPhone = preg_replace('/[^\d]/', '', $rawPhone);
        $cleanCountryCode = preg_replace('/[^\d]/', '', $rawCountryCode);

        if (empty($cleanCountryCode)) {
            $cleanCountryCode = '966';
        }

        // If phone starts with country code, remove it from phone so it's not duplicated
        if (!empty($cleanCountryCode) && str_starts_with($cleanPhone, $cleanCountryCode)) {
            $cleanPhone = substr($cleanPhone, strlen($cleanCountryCode));
        }

        // Enforce Travelopro Certification Rule: ALWAYS pass the fareSourceCode obtained from Revalidate API
        $resolvedFare = $this->resolveRevalidatedFareSourceCode(
            (string) ($data['flight_session_id'] ?? ''),
            (string) ($data['fare_source_code'] ?? ''),
            !empty($data['fare_source_code_inbound']) ? (string) $data['fare_source_code_inbound'] : null,
            true
        );

        $bookingInfo = [
            'flight_session_id'        => $resolvedFare['session_id'] ?: $data['flight_session_id'],
            'fare_source_code'         => $resolvedFare['fare_source_code'] ?: $data['fare_source_code'],
            'IsPassportMandatory'      => $isPassportMandatory,
            'areaCode'                 => preg_replace('/[^\d]/', '', $data['areaCode'] ?? '080') ?: '080',
            'countryCode'              => $cleanCountryCode,
            'fareType'                 => $data['fareType'] ?? ($data['fare_type'] ?? 'Private'),
        ];

        $effectiveInbound = $resolvedFare['fare_source_code_inbound'] ?? ($data['fare_source_code_inbound'] ?? null);
        if (!empty($effectiveInbound)) {
            $bookingInfo['fare_source_code_inbound'] = $effectiveInbound;
        }

        // NOTE: paxDetails must be a direct array (not double-wrapped) per Travelopro spec.
        // formatPaxDetails() already returns the correctly shaped array.
        $payload = array_merge($this->authPayload(), [
            'flightBookingInfo' => $bookingInfo,
            'paxInfo' => [
                'clientRef'     => $data['clientRef'] ?? uniqid('TR'),
                'customerEmail' => $data['customerEmail'] ?? '',
                'customerPhone' => $cleanPhone ?: $rawPhone,
                'bookingNote'   => $data['bookingNote'] ?? '',
                // FIX: Travelopro documentation requires paxDetails to be an array of objects
                'paxDetails'    => [$this->formatPaxDetails($data['passengers'] ?? [], $isPassportMandatory)],
            ],
        ]);

        $url = $this->endpoint('booking');

        $startTime = microtime(true);
        try {
            $response = $this->httpClient(90)->post($url, $payload);
            $executionTime = microtime(true) - $startTime;

            $log = $this->logApiTransaction('createBooking', $url, 'POST', $payload, $response->json(), $response->status(), $executionTime);

            if ($response->successful()) {
                $result = $response->json();
                if ($log) {
                    $result['_api_log_id'] = $log->id;
                }
                return $result;
            }

            Log::error('Travelopro Booking Error', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);

            return [
                'status' => 'error',
                'message' => 'Failed to create booking',
                'details' => $response->json()
            ];

        } catch (\Exception $e) {
            Log::error('Travelopro Booking Exception', ['message' => $e->getMessage()]);
            return [
                'status' => 'error',
                'message' => 'Service unavailable',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Format passenger details for booking.
     *
     * @param array $passengers
     * @param bool $isPassportMandatory
     * @return array
     */
    private function formatPaxDetails(array $passengers, bool $isPassportMandatory = false)
    {
        $formatted = [];

        // Group passengers by type (adult, child, infant)
        $groups = [
            'adult' => [],
            'child' => [],
            'infant' => []
        ];

        foreach ($passengers as $pax) {
            $type = strtolower($pax['type'] ?? 'adult');
            if (isset($groups[$type])) {
                $groups[$type][] = $pax;
            }
        }

        foreach ($groups as $type => $paxList) {
            if (empty($paxList)) continue;

            $details = [
                'title'                => array_column($paxList, 'title'),
                'firstName'            => array_column($paxList, 'first_name'),
                'lastName'             => array_column($paxList, 'last_name'),
                'dob'                  => array_column($paxList, 'dob'),
                'nationality'          => array_column($paxList, 'nationality'),
            ];

            // Only send passport fields if passport is mandatory OR if at least one non-empty passport number was provided
            $passportNumbers = array_filter(array_map('trim', array_column($paxList, 'passport_no')));
            if ($isPassportMandatory || !empty($passportNumbers)) {
                $details['passportNo']           = array_column($paxList, 'passport_no');
                $details['passportIssueCountry'] = array_column($paxList, 'passport_issue_country');
                $details['passportExpiryDate']   = array_column($paxList, 'passport_expiry_date');

                // passportIssueDate — sent if provided
                $issueDates = array_filter(array_map('trim', array_column($paxList, 'passport_issue_date')));
                if (!empty($issueDates)) {
                    $details['passportIssueDate'] = array_column($paxList, 'passport_issue_date');
                }
            }

            // Extra services (outbound/inbound) — sent when selected by user
            if (!empty($paxList[0]['extra_services_outbound'])) {
                $details['ExtraServiceOutbound'] = array_column($paxList, 'extra_services_outbound');
            }
            if (!empty($paxList[0]['extra_services_inbound'])) {
                $details['ExtraServiceInbound'] = array_column($paxList, 'extra_services_inbound');
            }

            // Seats: Lap infants NEVER have individual seats per IATA airline rules
            if ($type !== 'infant') {
                if (!empty($paxList[0]['seat_outbound'])) {
                    $details['SeatOutbound'] = array_column($paxList, 'seat_outbound');
                }
                if (!empty($paxList[0]['seat_inbound'])) {
                    $details['SeatInbound'] = array_column($paxList, 'seat_inbound');
                }
            }

            $formatted[$type] = $details;
        }

        return $formatted;
    }

    /**
     * Order ticket for booking.
     *
     * @param string $uniqueId
     * @param int|null $bookingId
     * @return array
     */
    public function orderTicket(string $uniqueId, $bookingId = null)
    {
        Log::info('Travelopro Order Ticket Request', ['UniqueID' => $uniqueId]);

        $payload = array_merge($this->authPayload(), [
            'UniqueID' => $uniqueId,
        ]);

        $url = $this->endpoint('ticket_order');

        $startTime = microtime(true);
        try {
            $response = $this->httpClient(60)->post($url, $payload);
            $executionTime = microtime(true) - $startTime;

            $this->logApiTransaction('orderTicket', $url, 'POST', $payload, $response->json(), $response->status(), $executionTime, $bookingId);

            if ($response->successful()) {
                $result = $response->json();
                
                // If this is for a specific booking, update ticket numbers
                if ($bookingId) {
                    $booking = \App\Models\Booking::find($bookingId);
                    if ($booking) {
                        $tickets = [];
                        array_walk_recursive($result, function($value, $key) use (&$tickets) {
                            if (in_array(strtolower($key), ['eticketnumber', 'ticketnumber', 'e_ticket', 'ticket_no', 'ticketno']) && !empty($value)) {
                                $tickets[] = $value;
                            }
                        });
                        
                        if (!empty($tickets)) {
                            $booking->update(['ticket_numbers' => array_values(array_unique($tickets))]);
                            
                            // Try to assign tickets to passengers
                            foreach ($booking->passengers as $index => $pax) {
                                if (isset($tickets[$index])) {
                                    $pax->update(['e_ticket_no' => $tickets[$index]]);
                                }
                            }
                        }
                    }
                }
                
                return $result;
            }

            Log::error('Travelopro Order Ticket Error', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);

             return [
                'status' => 'error',
                'message' => 'Failed to order ticket',
                'details' => $response->json()
            ];

        } catch (\Exception $e) {
            Log::error('Travelopro Order Ticket Exception', ['message' => $e->getMessage()]);
            return [
                'status' => 'error',
                'message' => 'Service unavailable',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Cancel a booking.
     *
     * @param array $data Must contain 'uniqueId'
     * @param int|null $bookingId
     * @return array
     */
    public function cancelBooking(array $data, $bookingId = null): array
    {
        Log::info('Travelopro Cancel Booking Request', ['UniqueID' => $data['uniqueId'] ?? '']);

        $payload = array_merge($this->authPayload(), [
            'UniqueID' => $data['uniqueId'] ?? '',
        ]);

        $url = $this->endpoint('cancel');

        $startTime = microtime(true);
        try {
            $response = $this->httpClient(60)->post($url, $payload);
            $executionTime = microtime(true) - $startTime;

            $this->logApiTransaction('cancelBooking', $url, 'POST', $payload, $response->json(), $response->status(), $executionTime, $bookingId);

            if ($response->successful()) {
                $result = $response->json();
                $cancelResult = $result['CancelBookingResponse']['CancelBookingResult'] ?? [];
                
                $isSuccess = $cancelResult['Success'] ?? 'false';
                // Success can be boolean false or string 'false'
                if ($isSuccess === 'true' || $isSuccess === true) {
                    return $result;
                }
                
                // If it reached here, Travelopro refused cancellation (e.g. already ticketed)
                $errorMessage = $cancelResult['Errors']['ErrorMessage'] ?? 'Cancellation refused by supplier.';
                
                Log::warning('Travelopro Cancel Booking Refused', [
                    'uniqueId' => $data['uniqueId'] ?? '',
                    'error' => $errorMessage
                ]);

                return [
                    'status' => 'error', 
                    'message' => 'تعذر الإلغاء: ' . $errorMessage,
                    'details' => $result
                ];
            }

            Log::error('Travelopro Cancel Booking Error', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);

            return ['status' => 'error', 'message' => 'Failed to cancel booking with supplier'];

        } catch (\Exception $e) {
            Log::error('Travelopro Cancel Booking Exception', ['message' => $e->getMessage()]);
            return ['status' => 'error', 'message' => 'Service unavailable'];
        }
    }

    /**
     * Get trip details.
     *
     * @param string $uniqueId
     * @param int|null $bookingId
     * @return array
     */
    public function getTripDetails(string $uniqueId, $bookingId = null)
    {
        $payload = array_merge($this->authPayload(), [
            'UniqueID' => $uniqueId,
        ]);

        $url = $this->endpoint('trip_details');

        $startTime = microtime(true);
        try {
            $response = $this->httpClient(60)->post($url, $payload);
            $executionTime = microtime(true) - $startTime;

            $this->logApiTransaction('getTripDetails', $url, 'POST', $payload, $response->json(), $response->status(), $executionTime, $bookingId);

            if ($response->successful()) {
                $result = $response->json();
                $detailsResult = $result['TripDetailsResponse']['TripDetailsResult'] ?? [];
                
                $isSuccess = $detailsResult['Success'] ?? 'false';
                if ($isSuccess === 'true' || $isSuccess === true) {
                    // Extract tickets if booking is provided
                    if ($bookingId) {
                        $booking = \App\Models\Booking::find($bookingId);
                        if ($booking) {
                            $tickets = [];
                            array_walk_recursive($result, function($value, $key) use (&$tickets) {
                                if (in_array(strtolower($key), ['eticketnumber', 'ticketnumber', 'e_ticket', 'ticket_no', 'ticketno']) && !empty($value)) {
                                    $tickets[] = $value;
                                }
                            });
                            
                            if (!empty($tickets)) {
                                $booking->update(['ticket_numbers' => array_values(array_unique($tickets))]);
                                
                                foreach ($booking->passengers as $index => $pax) {
                                    if (isset($tickets[$index])) {
                                        $pax->update(['e_ticket_no' => $tickets[$index]]);
                                    }
                                }
                            }
                        }
                    }
                    
                    return $result;
                }

                $errorMessage = $detailsResult['Errors']['Error']['ErrorMessage']
                    ?? $detailsResult['Errors']['ErrorMessage']
                    ?? $result['Errors']['Error']['ErrorMessage']
                    ?? $result['Errors']['ErrorMessage']
                    ?? 'Failed to retrieve details from supplier.';

                return [
                    'status' => 'error',
                    'message' => 'خطأ من المزود: ' . $errorMessage,
                    'details' => $result,
                    'error' => $errorMessage,
                ];
            }

            Log::error('Travelopro Trip Details Error', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);

            return [
                'status' => 'error',
                'message' => 'Failed to get trip details',
                'details' => $response->json(),
                'error' => 'HTTP ' . $response->status(),
            ];

        } catch (\Exception $e) {
            Log::error('Travelopro Trip Details Exception', ['message' => $e->getMessage()]);
             return [
                'status' => 'error',
                'message' => 'Service unavailable',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Retrieve available extra services (baggage, meals, seats) for a booking.
     *
     * @param  array  $data  Must contain 'session_id' and 'fare_source_code'
     * @return array
     */
    /**
     * Extract the updated outbound FareSourceCode from a /revalidate API response.
     */
    public function extractRevalidatedFareSourceCode(?array $revalidateResponse): ?string
    {
        if (empty($revalidateResponse) || !is_array($revalidateResponse)) {
            return null;
        }
        $revalResult = $revalidateResponse['AirRevalidateResponse']['AirRevalidateResult'] ?? [];
        $itineraries = $revalResult['FareItineraries'] ?? [];
        $itin = $itineraries['FareItinerary'] ?? ($itineraries[0]['FareItinerary'] ?? ($itineraries[0] ?? null));
        $code = $itin['AirItineraryFareInfo']['FareSourceCode'] ?? null;

        return is_string($code) && $code !== '' ? $code : null;
    }

    /**
     * Extract the updated inbound FareSourceCode from a /revalidate API response (domestic round-trip).
     */
    public function extractRevalidatedInboundFareSourceCode(?array $revalidateResponse): ?string
    {
        if (empty($revalidateResponse) || !is_array($revalidateResponse)) {
            return null;
        }
        $revalInbound = $revalidateResponse['AirRevalidateResponse']['AirRevalidateResultInbound'] ?? [];
        $itineraries = $revalInbound['FareItineraries'] ?? [];
        $itin = $itineraries['FareItinerary'] ?? ($itineraries[0]['FareItinerary'] ?? ($itineraries[0] ?? null));
        $code = $itin['AirItineraryFareInfo']['FareSourceCode'] ?? null;

        return is_string($code) && $code !== '' ? $code : null;
    }

    /**
     * Cache mapping from original search FareSourceCode to the Revalidate API's updated FareSourceCode.
     */
    protected function rememberRevalidatedFareSourceCode(
        string $originalSessionId,
        string $originalFareSourceCode,
        string $effectiveSessionId,
        string $revalidatedFareSourceCode,
        ?string $revalidatedInboundCode = null
    ): void {
        try {
            $ttl = now()->addMinutes(30);
            $mapKey = 'travelopro_reval_map_' . md5($originalSessionId . '|' . $originalFareSourceCode);
            $validKey = 'travelopro_reval_valid_' . md5($effectiveSessionId . '|' . $revalidatedFareSourceCode);

            cache()->put($mapKey, [
                'session_id' => $effectiveSessionId,
                'fare_source_code' => $revalidatedFareSourceCode,
                'fare_source_code_inbound' => $revalidatedInboundCode,
            ], $ttl);

            cache()->put($validKey, [
                'session_id' => $effectiveSessionId,
                'fare_source_code' => $revalidatedFareSourceCode,
                'fare_source_code_inbound' => $revalidatedInboundCode,
            ], $ttl);
        } catch (\Throwable $e) {
            Log::warning('Failed to cache revalidated FareSourceCode mapping: ' . $e->getMessage());
        }
    }

    /**
     * Ensure that extra_services, fare_rules, and booking ALWAYS use the FareSourceCode
     * obtained from the Revalidate API response.
     *
     * @return array{session_id: string, fare_source_code: string, fare_source_code_inbound: ?string, revalidated: bool}
     */
    public function resolveRevalidatedFareSourceCode(
        string $sessionId,
        string $fareSourceCode,
        ?string $inboundCode = null,
        bool $autoRevalidateIfMissing = false
    ): array {
        if ($sessionId === '' || $fareSourceCode === '') {
            return [
                'session_id' => $sessionId,
                'fare_source_code' => $fareSourceCode,
                'fare_source_code_inbound' => $inboundCode,
                'revalidated' => false,
            ];
        }

        try {
            $validKey = 'travelopro_reval_valid_' . md5($sessionId . '|' . $fareSourceCode);
            $alreadyValid = cache()->get($validKey);
            if (is_array($alreadyValid) && !empty($alreadyValid['fare_source_code'])) {
                return [
                    'session_id' => (string) ($alreadyValid['session_id'] ?? $sessionId),
                    'fare_source_code' => (string) $alreadyValid['fare_source_code'],
                    'fare_source_code_inbound' => $inboundCode ?: ($alreadyValid['fare_source_code_inbound'] ?? null),
                    'revalidated' => true,
                ];
            }

            $mapKey = 'travelopro_reval_map_' . md5($sessionId . '|' . $fareSourceCode);
            $mapped = cache()->get($mapKey);
            if (is_array($mapped) && !empty($mapped['fare_source_code'])) {
                return [
                    'session_id' => (string) ($mapped['session_id'] ?? $sessionId),
                    'fare_source_code' => (string) $mapped['fare_source_code'],
                    'fare_source_code_inbound' => $mapped['fare_source_code_inbound'] ?? $inboundCode,
                    'revalidated' => true,
                ];
            }
        } catch (\Throwable $e) {
            // Fall through gracefully if cache backend is unavailable
        }

        if ($autoRevalidateIfMissing) {
            $revalidatePayload = [
                'session_id' => $sessionId,
                'fare_source_code' => $fareSourceCode,
            ];
            if (!empty($inboundCode)) {
                $revalidatePayload['fare_source_code_inbound'] = $inboundCode;
            }

            $revalidate = $this->validateFare($revalidatePayload);
            $newCode = $this->extractRevalidatedFareSourceCode(is_array($revalidate) ? $revalidate : null);
            if (!empty($newCode)) {
                $newInbound = $this->extractRevalidatedInboundFareSourceCode(is_array($revalidate) ? $revalidate : null) ?? $inboundCode;
                $newSession = $revalidate['SessionId']
                    ?? ($revalidate['AirRevalidateResponse']['SessionId'] ?? $sessionId);

                return [
                    'session_id' => (string) $newSession,
                    'fare_source_code' => $newCode,
                    'fare_source_code_inbound' => $newInbound,
                    'revalidated' => true,
                ];
            }
        }

        return [
            'session_id' => $sessionId,
            'fare_source_code' => $fareSourceCode,
            'fare_source_code_inbound' => $inboundCode,
            'revalidated' => false,
        ];
    }

    public function getExtraServices(array $data): array
    {
        Log::info('Travelopro Extra Services Request', ['data' => $data]);

        // Enforce Travelopro Certification Rule: pass the fareSourceCode obtained from Revalidate API
        $resolved = $this->resolveRevalidatedFareSourceCode(
            (string) ($data['session_id'] ?? ''),
            (string) ($data['fare_source_code'] ?? ''),
            null,
            true
        );

        $payload = array_merge($this->authPayload(), [
            'session_id'      => $resolved['session_id'],
            'fare_source_code' => $resolved['fare_source_code'],
        ]);

        $url = $this->endpoint('extra_services');
        $startTime = microtime(true);

        try {
            $response = $this->httpClient(60)->post($url, $payload);
            $executionTime = round(microtime(true) - $startTime, 4);
            $raw = $response->json();
            $this->logApiTransaction('extraServices', $url, 'POST', $payload, $raw ?? ['raw_body' => $response->body()], $response->status(), $executionTime);

            if ($response->successful()) {
                if (isset($raw['Errors']) || isset($raw['Error'])) {
                    Log::warning('Travelopro Extra Services Response Error', ['response' => $raw]);
                } else {
                    Log::info('Travelopro Extra Services Response Data', ['data' => $raw]);
                }
                
                // Return raw so frontend can parse DynamicBaggage, DynamicMeal, DynamicSeat
                return $raw;
            }

            Log::error('Travelopro Extra Services Error', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);

            return ['status' => 'error', 'message' => 'Failed to get extra services', 'data' => []];

        } catch (\Exception $e) {
            Log::error('Travelopro Extra Services Exception', ['message' => $e->getMessage()]);
            return ['status' => 'error', 'message' => 'Service unavailable', 'data' => []];
        }
    }

    /**
     * Fetch fare rules for the selected itinerary.
     * Enforces Travelopro rule: ensures fareSourceCode comes from Revalidate API first.
     */
    public function getFareRules(array $data): array
    {
        Log::info('Travelopro Fare Rules Request', ['data' => $data]);

        $resolved = $this->resolveRevalidatedFareSourceCode(
            (string) ($data['session_id'] ?? ''),
            (string) ($data['fare_source_code'] ?? ''),
            !empty($data['fare_source_code_inbound']) ? (string) $data['fare_source_code_inbound'] : null,
            true
        );

        $payload = array_merge($this->authPayload(), [
            'session_id'      => $resolved['session_id'],
            'fare_source_code' => $resolved['fare_source_code'],
        ]);

        $url = $this->endpoint('fare_rules');
        $startTime = microtime(true);

        try {
            $response = $this->httpClient(60)->post($url, $payload);
            $executionTime = round(microtime(true) - $startTime, 4);
            $raw = $response->json();
            $this->logApiTransaction('fareRules', $url, 'POST', $payload, $raw ?? ['raw_body' => $response->body()], $response->status(), $executionTime);

            if ($response->successful()) {
                if (is_array($raw) && $resolved['fare_source_code'] !== ($data['fare_source_code'] ?? '')) {
                    $raw['_resolved_fare_source_code'] = $resolved['fare_source_code'];
                }
                return $raw;
            }

            Log::error('Travelopro Fare Rules Error', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);

            return ['status' => 'error', 'message' => 'Failed to get fare rules'];

        } catch (\Exception $e) {
            Log::error('Travelopro Fare Rules Exception', ['message' => $e->getMessage()]);
            return ['status' => 'error', 'message' => 'Service unavailable'];
        }
    }

    /**
     * Poll post-ticket booking status (P2 – Polling / Webhook support).
     *
     * Used to verify whether the airline has confirmed/rejected a booking
     * after the initial PNR was created.
     */
    public function getPostTicketStatus(array $data): array
    {
        Log::info('Travelopro Post-Ticket Status Request', ['data' => $data]);

        $payload = array_merge($this->authPayload(), [
            'UniqueID' => $data['UniqueID'] ?? $data['uniqueId'] ?? '',
            'ptrUniqueID' => $data['ptrUniqueID'] ?? '',
        ]);

        $url = $this->endpoint('post_ticket_status');
        $startTime = microtime(true);

        try {
            $response = $this->httpClient(60)->post($url, $payload);
            $executionTime = round(microtime(true) - $startTime, 4);
            $raw = $response->json();
            $this->logApiTransaction('postTicketStatus', $url, 'POST', $payload, $raw ?? ['raw_body' => $response->body()], $response->status(), $executionTime);

            if ($response->successful()) {
                return $raw;
            }

            Log::error('Travelopro Post-Ticket Status Error', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);

            return ['status' => 'error', 'message' => 'Failed to get ticket status'];

        } catch (\Exception $e) {
            Log::error('Travelopro Post-Ticket Status Exception', ['message' => $e->getMessage()]);
            return ['status' => 'error', 'message' => 'Service unavailable'];
        }
    }

    /**
     * Request Refund Quote.
     */
    public function refundQuote(array $data, $bookingId = null): array
    {
        Log::info('Travelopro Refund Quote Request', ['UniqueID' => $data['uniqueId'] ?? $data['UniqueID'] ?? '']);

        $payload = array_merge($this->authPayload(), [
            'UniqueID' => $data['uniqueId'] ?? $data['UniqueID'] ?? '',
            'remark' => $data['remark'] ?? 'Customer requested refund quote',
            'paxDetails' => $data['paxDetails'] ?? [],
        ]);

        $url = $this->endpoint('refund_quote');
        $startTime = microtime(true);

        try {
            $response = $this->httpClient(60)->post($url, $payload);
            $executionTime = microtime(true) - $startTime;

            $this->logApiTransaction('refundQuote', $url, 'POST', $payload, $response->json(), $response->status(), $executionTime, $bookingId);

            if ($response->successful()) {
                $result = $response->json();
                $quoteResult = $result['RefundQuoteResponse']['RefundQuoteResult'] ?? $result['RefundResult'] ?? [];
                $isSuccess = $quoteResult['Success'] ?? ($result['Success'] ?? 'false');

                if ($isSuccess === 'true' || $isSuccess === true) {
                    return $result;
                }

                $errorMessage = $quoteResult['Errors']['ErrorMessage'] ?? $result['Errors']['ErrorMessage'] ?? 'Refund quote failed.';
                return ['status' => 'error', 'message' => $errorMessage, 'details' => $result];
            }

            return ['status' => 'error', 'message' => 'Failed to connect to supplier refund quote service'];
        } catch (\Exception $e) {
            Log::error('Travelopro Refund Quote Exception', ['message' => $e->getMessage()]);
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    /**
     * Process Refund Ticket.
     */
    public function refundTicket(array $data, $bookingId = null): array
    {
        Log::info('Travelopro Refund Ticket Request', ['UniqueID' => $data['uniqueId'] ?? $data['UniqueID'] ?? '']);

        $payload = array_merge($this->authPayload(), [
            'UniqueID' => $data['uniqueId'] ?? $data['UniqueID'] ?? '',
            'ptrUniqueID' => $data['ptrUniqueID'] ?? '',
            'remark' => $data['remark'] ?? 'Customer confirmed refund',
            'paxDetails' => $data['paxDetails'] ?? [],
        ]);

        $url = $this->endpoint('refund_ticket');
        $startTime = microtime(true);

        try {
            $response = $this->httpClient(60)->post($url, $payload);
            $executionTime = microtime(true) - $startTime;

            $this->logApiTransaction('refundTicket', $url, 'POST', $payload, $response->json(), $response->status(), $executionTime, $bookingId);

            if ($response->successful()) {
                $result = $response->json();
                $refundResult = $result['RefundTicketResponse']['RefundTicketResult'] ?? $result['RefundResult'] ?? [];
                $isSuccess = $refundResult['Success'] ?? ($result['Success'] ?? 'false');

                if ($isSuccess === 'true' || $isSuccess === true) {
                    return $result;
                }

                $errorMessage = $refundResult['Errors']['ErrorMessage'] ?? $result['Errors']['ErrorMessage'] ?? 'Refund ticket failed.';
                return ['status' => 'error', 'message' => $errorMessage, 'details' => $result];
            }

            return ['status' => 'error', 'message' => 'Failed to process refund ticket with supplier'];
        } catch (\Exception $e) {
            Log::error('Travelopro Refund Ticket Exception', ['message' => $e->getMessage()]);
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    /**
     * Request Void Quote.
     */
    public function voidQuote(array $data, $bookingId = null): array
    {
        Log::info('Travelopro Void Quote Request', ['UniqueID' => $data['uniqueId'] ?? $data['UniqueID'] ?? '']);

        $payload = array_merge($this->authPayload(), [
            'UniqueID' => $data['uniqueId'] ?? $data['UniqueID'] ?? '',
            'remark' => $data['remark'] ?? 'Customer requested void quote',
            'paxDetails' => $data['paxDetails'] ?? [],
        ]);

        $url = $this->endpoint('void_quote');
        $startTime = microtime(true);

        try {
            $response = $this->httpClient(60)->post($url, $payload);
            $executionTime = microtime(true) - $startTime;

            $this->logApiTransaction('voidQuote', $url, 'POST', $payload, $response->json(), $response->status(), $executionTime, $bookingId);

            if ($response->successful()) {
                $result = $response->json();
                $voidResult = $result['VoidQuoteResponse']['VoidQuoteResult'] ?? $result['VoidResult'] ?? [];
                $isSuccess = $voidResult['Success'] ?? ($result['Success'] ?? 'false');

                if ($isSuccess === 'true' || $isSuccess === true) {
                    return $result;
                }

                $errorMessage = $voidResult['Errors']['ErrorMessage'] ?? $result['Errors']['ErrorMessage'] ?? 'Void quote failed.';
                return ['status' => 'error', 'message' => $errorMessage, 'details' => $result];
            }

            return ['status' => 'error', 'message' => 'Failed to connect to supplier void quote service'];
        } catch (\Exception $e) {
            Log::error('Travelopro Void Quote Exception', ['message' => $e->getMessage()]);
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    /**
     * Process Void Ticket.
     */
    public function voidTicket(array $data, $bookingId = null): array
    {
        Log::info('Travelopro Void Ticket Request', ['UniqueID' => $data['uniqueId'] ?? $data['UniqueID'] ?? '']);

        $payload = array_merge($this->authPayload(), [
            'UniqueID' => $data['uniqueId'] ?? $data['UniqueID'] ?? '',
            'ptrUniqueID' => $data['ptrUniqueID'] ?? '',
            'remark' => $data['remark'] ?? 'Customer confirmed void',
            'paxDetails' => $data['paxDetails'] ?? [],
        ]);

        $url = $this->endpoint('void_ticket');
        $startTime = microtime(true);

        try {
            $response = $this->httpClient(60)->post($url, $payload);
            $executionTime = microtime(true) - $startTime;

            $this->logApiTransaction('voidTicket', $url, 'POST', $payload, $response->json(), $response->status(), $executionTime, $bookingId);

            if ($response->successful()) {
                $result = $response->json();
                $voidResult = $result['VoidTicketResponse']['VoidTicketResult'] ?? $result['VoidResult'] ?? [];
                $isSuccess = $voidResult['Success'] ?? ($result['Success'] ?? 'false');

                if ($isSuccess === 'true' || $isSuccess === true) {
                    return $result;
                }

                $errorMessage = $voidResult['Errors']['ErrorMessage'] ?? $result['Errors']['ErrorMessage'] ?? 'Void ticket failed.';
                return ['status' => 'error', 'message' => $errorMessage, 'details' => $result];
            }

            return ['status' => 'error', 'message' => 'Failed to process void ticket with supplier'];
        } catch (\Exception $e) {
            Log::error('Travelopro Void Ticket Exception', ['message' => $e->getMessage()]);
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }
}
