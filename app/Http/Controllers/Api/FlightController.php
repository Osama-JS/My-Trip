<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\TraveloproService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use OpenApi\Attributes as OA;
use App\Models\Booking;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Traits\FlightBookingFinalizer;

class FlightController extends Controller
{
    use FlightBookingFinalizer;

    protected $traveloproService;
    protected $invoiceService;

    public function __construct(TraveloproService $traveloproService, \App\Services\InvoiceService $invoiceService)
    {
        $this->traveloproService = $traveloproService;
        $this->invoiceService = $invoiceService;
    }

    #[OA\Post(
        path: "/api/flights/search",
        summary: "البحث عن الرحلات (Search for flights)",
        operationId: "searchFlights",
        description: "البحث عن رحلات الطيران المتاحة عبر Travelopro API مع عرض كافة التفاصيل والأسعار. (Search for flight availability using Travelopro API).",
        tags: ["Flights"],
        parameters: [
            new OA\Parameter(
                name: "Accept-Language",
                in: "header",
                description: "لغة الاستجابة (ar, en)",
                required: false,
                schema: new OA\Schema(type: "string", default: "en", enum: ["en", "ar"])
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["journeyType", "OriginDestinationInfo", "class", "adults"],
                properties: [
                    new OA\Property(property: "journeyType", type: "string", enum: ["OneWay", "Return", "Circle"], example: "OneWay"),
                    new OA\Property(
                        property: "OriginDestinationInfo",
                        type: "array",
                        items: new OA\Items(
                            type: "object",
                            required: ["departureDate", "airportOriginCode", "airportDestinationCode"],
                            properties: [
                                new OA\Property(property: "departureDate", type: "string", format: "date", example: "2024-12-01"),
                                new OA\Property(property: "returnDate", type: "string", format: "date", example: "2024-12-10", description: "Required if journeyType is Return"),
                                new OA\Property(property: "airportOriginCode", type: "string", example: "DXB"),
                                new OA\Property(property: "airportDestinationCode", type: "string", example: "LHR")
                            ]
                        )
                    ),
                    new OA\Property(property: "class", type: "string", enum: ["First", "Business", "Economy", "PremiumEconomy"], example: "Economy"),
                    new OA\Property(property: "adults", type: "integer", example: 1),
                    new OA\Property(property: "childs", type: "integer", example: 0),
                    new OA\Property(property: "infants", type: "integer", example: 0),
                    new OA\Property(property: "requiredCurrency", type: "string", example: "SAR"),
                    new OA\Property(property: "airlineCode", type: "string", example: "", description: "Two letter code of the preferred airline"),
                    new OA\Property(property: "directFlight", type: "boolean", example: false, description: "True for only direct flights, false for all (or 1/0)")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "تم استرجاع الرحلات بنجاح",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Flights retrieved successfully."),
                        new OA\Property(property: "data", type: "object")
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: "خطأ في التحقق من البيانات",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Validation failed."),
                        new OA\Property(property: "data", type: "object")
                    ]
                )
            )
        ]
    )]
    public function search(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'journeyType' => 'required|string|in:OneWay,Return,Circle',
            'OriginDestinationInfo' => 'required|array|min:1',
            'OriginDestinationInfo.*.departureDate' => 'required|date_format:Y-m-d',
            'OriginDestinationInfo.*.returnDate' => 'nullable|date_format:Y-m-d|after_or_equal:OriginDestinationInfo.*.departureDate',
            'OriginDestinationInfo.*.airportOriginCode' => 'required|string|size:3',
            'OriginDestinationInfo.*.airportDestinationCode' => 'required|string|size:3',
            'class' => 'required|string|in:First,Business,Economy,PremiumEconomy',
            'adults' => 'required|integer|min:1',
            'childs' => 'nullable|integer|min:0',
            'infants' => 'nullable|integer|min:0',
            'requiredCurrency' => 'nullable|string|size:3',
            'airlineCode' => 'nullable|string|size:2',
            'directFlight' => 'nullable',
        ]);

        if ($validator->fails()) {
            return $this->apiResponse(true, __('Validation failed.'), $validator->errors(), null, 422);
        }

        $data = $request->all();
        // Cast directFlight to integer 0 or 1 as expected by Travelopro
        if ($request->has('directFlight')) {
            $data['directFlight'] = filter_var($request->directFlight, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        }

        $result = $this->traveloproService->searchFlights($data);

        if (isset($result['status']) && $result['status'] === 'error') {
            $message = $result['message'] ?? __('Failed to fetch flight data');
            return $this->apiResponse(true, $message, $result, null, 500);
        }

        return $this->apiResponse(false, __('Flights retrieved successfully.'), $result, null, 200);
    }

    #[OA\Get(
        path: "/api/flights/airports",
        summary: "Get list of airports",
        operationId: "getAirports",
        description: "Retrieve a list of supported airports from local database.",
        tags: ["Flights"],
        parameters: [
            new OA\Parameter(
                name: "Accept-Language",
                in: "header",
                description: "The language of the response (ar, en)",
                required: false,
                schema: new OA\Schema(type: "string", default: "en", enum: ["en", "ar"])
            ),
            new OA\Parameter(
                name: "q",
                in: "query",
                description: "Search keyword for airport name, code, or city",
                required: false,
                schema: new OA\Schema(type: "string")
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Successful retrieval",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Airports retrieved successfully."),
                        new OA\Property(property: "data", type: "array", items: new OA\Items(
                            properties: [
                                new OA\Property(property: "AirportCode", type: "string", example: "DXB"),
                                new OA\Property(property: "AirportName", type: "string", example: "Dubai International Airport"),
                                new OA\Property(property: "City", type: "string", example: "Dubai"),
                                new OA\Property(property: "Country", type: "string", example: "United Arab Emirates")
                            ]
                        ))
                    ]
                )
            )
        ]
    )]
    public function getAirports(Request $request)
    {
        $q = $request->get('q');
        $lang = $request->get('lang');

        if ($lang) {
            app()->setLocale($lang);
        }

        $query = \App\Models\Airport::query();

        if ($q) {
            $query->where(function ($query) use ($q) {
                $query->where('airport_name', 'like', "%{$q}%")
                    ->orWhere('airport_name_ar', 'like', "%{$q}%")
                    ->orWhere('airport_code', 'like', "%{$q}%")
                    ->orWhere('city_name', 'like', "%{$q}%")
                    ->orWhere('city_name_ar', 'like', "%{$q}%");
            });
        }

        $locale = app()->getLocale();
        $isArabic = ($locale === 'ar');

        $airports = $query->orderBy('airport_name')
            ->get()
            ->map(function ($airport) {
                return [
                    'AirportCode' => $airport->airport_code,
                    'AirportName' => $airport->airport_name,
                    'AirportNameAr' => $airport->airport_name_ar ?? $airport->airport_name,
                    'City' => $airport->city_name,
                    'CityAr' => $airport->city_name_ar ?? $airport->city_name,
                    'Country' => $airport->country_name,
                    'CountryAr' => $airport->country_name_ar ?? $airport->country_name,
                ];
            });

        return $this->apiResponse(false, __('Airports retrieved successfully.'), $airports, null, 200);
    }

    #[OA\Get(
        path: "/api/flights/airlines",
        summary: "Get list of airlines",
        operationId: "getAirlines",
        description: "Retrieve a list of supported airlines from Travelopro.",
        tags: ["Flights"],
        parameters: [
            new OA\Parameter(
                name: "Accept-Language",
                in: "header",
                description: "The language of the response (ar, en)",
                required: false,
                schema: new OA\Schema(type: "string", default: "en", enum: ["en", "ar"])
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Successful retrieval",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Airlines retrieved successfully."),
                        new OA\Property(property: "data", type: "array", items: new OA\Items(
                            properties: [
                                new OA\Property(property: "AirLineCode", type: "string", example: "EK"),
                                new OA\Property(property: "AirLineName", type: "string", example: "Emirates"),
                                new OA\Property(property: "AirLineLogo", type: "string", example: "https://travelnext.works/api/airlines/EK.gif")
                            ]
                        ))
                    ]
                )
            )
        ]
    )]
    public function getAirlines()
    {
        $airlines = $this->traveloproService->getAirlineList();
        return $this->apiResponse(false, __('Airlines retrieved successfully.'), $airlines, null, 200);
    }

    #[OA\Post(
        path: "/api/flights/validate-fare",
        summary: "التحقق من صحة السعر (Validate flight fare)",
        operationId: "validateFare",
        description: "التحقق مما إذا كان سعر الرحلة المحدد لا يزال متاحاً وصحيحاً قبل البدء بعملية الحجز. (Verify if the selected flight fare is still available).",
        tags: ["Flights"],
        parameters: [
            new OA\Parameter(
                name: "Accept-Language",
                in: "header",
                description: "لغة الاستجابة (ar, en)",
                required: false,
                schema: new OA\Schema(type: "string", default: "en", enum: ["en", "ar"])
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["session_id", "fare_source_code"],
                properties: [
                    new OA\Property(property: "session_id", type: "string", example: "7906efba-09db-4481-8c60-0d7f5b5e6c44"),
                    new OA\Property(property: "fare_source_code", type: "string", example: "MTY2ODE2Njg2Ml8yNjA5Mzk"),
                    new OA\Property(property: "fare_source_code_inbound", type: "string", example: "", description: "Required for Indian Domestic RoundTrip")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "تم التحقق من السعر بنجاح",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Fare is valid."),
                        new OA\Property(property: "data", type: "object")
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: "السعر غير متاح أو خطأ في البيانات",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Fare is no longer valid or available."),
                        new OA\Property(property: "data", type: "object")
                    ]
                )
            )
        ]
    )]
    public function validateFare(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|string',
            'fare_source_code' => 'required|string',
            'fare_source_code_inbound' => 'nullable|string',
            'total_amount' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return $this->apiResponse(true, __('Validation failed.'), $validator->errors(), null, 422);
        }

        $result = $this->traveloproService->validateFare($request->all());

        if (isset($result['status']) && $result['status'] === 'error') {
            return $this->apiResponse(true, $result['message'] ?? __('Failed to validate fare.'), $result['details'] ?? ($result['error'] ?? null), null, 500);
        }

        $isValid = $result['AirRevalidateResponse']['AirRevalidateResult']['IsValid'] ?? false;
        
        $apiResult = $result['AirRevalidateResponse']['AirRevalidateResult'] ?? [];
        $isPassport = $apiResult['FareItineraries']['FareItinerary']['IsPassportMandatory'] ?? null;
        if ($isPassport === null && isset($apiResult['FareItineraries']['FareItinerary'][0]['IsPassportMandatory'])) {
            $isPassport = $apiResult['FareItineraries']['FareItinerary'][0]['IsPassportMandatory'];
        }
        
        // Manual fallback check for international flights
        if ($isPassport === null && isset($request->origin) && isset($request->destination)) {
            $originAirport = \App\Models\Airport::where('code', $request->origin)->first();
            $destAirport = \App\Models\Airport::where('code', $request->destination)->first();
            
            if ($originAirport && $destAirport) {
                if ($originAirport->country_code !== $destAirport->country_code) {
                    $isPassport = true;
                } else {
                    $isPassport = false;
                }
            }
        }
        
        // Inject into the response root for easy access by Flutter
        if (!isset($result['is_passport_mandatory'])) {
            $result['is_passport_mandatory'] = $isPassport ?? false;
            // Also inject into result data
            $result['AirRevalidateResponse']['AirRevalidateResult']['IsPassportMandatory'] = $isPassport ?? false;
        }

        // Inject the updated revalidated FareSourceCode at root so mobile/API clients pass it to extra_services, fare_rules & booking
        $revalidatedFareSourceCode = $this->traveloproService->extractRevalidatedFareSourceCode($result);
        if (!empty($revalidatedFareSourceCode)) {
            $result['fare_source_code'] = $revalidatedFareSourceCode;
        }

        // Extract outbound + optional domestic inbound itineraries safely
        $validatedItin = $this->traveloproService->extractFirstItinerary(is_array($apiResult) ? $apiResult : []);
        $resultInbound = $result['AirRevalidateResponse']['AirRevalidateResultInbound'] ?? null;
        $inboundItin = is_array($resultInbound) ? $this->traveloproService->extractFirstItinerary($resultInbound) : null;

        // Inject Inbound Fare Source Code if present (for Domestic Round-Trip)
        if ($inboundItin && isset($inboundItin['AirItineraryFareInfo']['FareSourceCode'])) {
            $result['fare_source_code_inbound'] = $inboundItin['AirItineraryFareInfo']['FareSourceCode'];
        }

        // Cache authoritative server-validated flight fare (outbound + inbound if domestic split round-trip)
        $outboundTotal = $validatedItin['AirItineraryFareInfo']['ItinTotalFares']['TotalFare']['Amount']
            ?? ($apiResult['FareItineraries']['FareItinerary'][0]['AirItineraryFareInfo']['ItinTotalFares']['TotalFare']['Amount'] ?? null);
        $inboundTotal = $inboundItin['AirItineraryFareInfo']['ItinTotalFares']['TotalFare']['Amount'] ?? null;
        $validatedTotal = is_numeric($outboundTotal)
            ? round((float) $outboundTotal + (is_numeric($inboundTotal) ? (float) $inboundTotal : 0.0), 2)
            : null;

        $cacheSessionId = $result['SessionId'] ?? ($result['AirRevalidateResponse']['SessionId'] ?? $request->session_id);
        $cacheFareCode = $revalidatedFareSourceCode ?: $request->fare_source_code;
        if ($validatedTotal !== null && $validatedTotal > 0) {
            $result['validated_total_amount'] = number_format($validatedTotal, 2, '.', '');
            if (!empty($cacheSessionId) && !empty($cacheFareCode)) {
                \Illuminate\Support\Facades\Cache::put(
                    'flight_verified_price_' . md5($cacheSessionId . '|' . $cacheFareCode),
                    (float) $validatedTotal,
                    now()->addMinutes(30)
                );
            }

            if ($request->filled('total_amount')) {
                $searchPrice = round((float) $request->input('total_amount'), 2);
                $result['price_changed'] = ($searchPrice > 0 && abs($validatedTotal - $searchPrice) > 0.01);
                $result['previous_total_amount'] = number_format($searchPrice, 2, '.', '');
            }
        }

        if ($isValid === true || $isValid === 'true' || $isValid === 'True') {
            return $this->apiResponse(false, __('Fare is valid.'), $result, null, 200);
        }

        return $this->apiResponse(true, __('Fare is no longer valid or available.'), $result, null, 422);
    }

    #[OA\Post(
        path: "/api/flights/extra-services",
        summary: "الخدمات الإضافية (Extra Services: Baggage, Meals, Seats)",
        operationId: "getExtraServices",
        description: "Fetch extra services (DynamicBaggage, DynamicMeal, DynamicSeat) for a specific flight session.",
        tags: ["Flights"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["session_id", "fare_source_code"],
                properties: [
                    new OA\Property(property: "session_id", type: "string"),
                    new OA\Property(property: "fare_source_code", type: "string")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Success",
                content: new OA\JsonContent(properties: [new OA\Property(property: "error", type: "boolean", example: false)])
            )
        ]
    )]
    public function getExtraServices(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|string',
            'fare_source_code' => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->apiResponse(true, __('Validation failed.'), $validator->errors(), null, 422);
        }

        $result = $this->traveloproService->getExtraServices($request->all());

        if (isset($result['status']) && $result['status'] === 'error') {
            return $this->apiResponse(true, $result['message'] ?? __('Error fetching extra services.'), $result['details'] ?? ($result['error'] ?? null), null, 500);
        }

        if (isset($result['Errors'])) {
            return $this->apiResponse(true, $result['Errors']['ErrorMessage'] ?? __('Error fetching extra services.'), $result['Errors'], null, 400);
        }

        if (isset($result['ExtraServicesResponse']['Errors'])) {
            return $this->apiResponse(true, $result['ExtraServicesResponse']['Errors']['ErrorMessage'] ?? __('Error fetching extra services.'), $result['ExtraServicesResponse']['Errors'], null, 400);
        }

        $formattedServices = [];
        $extraServicesData = $result['ExtraServicesData'] ?? $result['ExtraServicesResponse']['ExtraServicesResult']['ExtraServicesData'] ?? $result['ExtraServicesResponse']['ExtraServicesData'] ?? $result['ExtraServicesResponse'] ?? [];

        // Helper to recursively flatten nested service items
        $flattenServices = function($items) use (&$flattenServices) {
            $res = [];
            if (!is_array($items)) return $res;
            if (isset($items['ServiceId'])) {
                $res[] = $items;
                return $res;
            }
            foreach ($items as $item) {
                if (is_array($item)) {
                    if (isset($item['ServiceId'])) {
                        $res[] = $item;
                    } else {
                        $res = array_merge($res, $flattenServices($item));
                    }
                }
            }
            return $res;
        };

        // Helper to recursively unwrap nested DeckSeats
        $extractDecks = function($node) use (&$extractDecks) {
            $decks = [];
            if (!is_array($node)) return $decks;
            if (isset($node['DeckSeats']) && is_array($node['DeckSeats'])) {
                return $node['DeckSeats'];
            }
            if (isset($node['RowSeats']) && is_array($node['RowSeats'])) {
                return [$node];
            }
            foreach ($node as $child) {
                if (is_array($child)) {
                    if (isset($child['DeckSeats']) && is_array($child['DeckSeats'])) {
                        $decks = array_merge($decks, $child['DeckSeats']);
                    } else {
                        $decks = array_merge($decks, $extractDecks($child));
                    }
                }
            }
            return $decks;
        };

        // Helper to filter out dummy/none services returned by GDS (e.g. NoBaggage 0kg, NoMeal)
        $isDummyOrNoOpService = function($svc) {
            $code = strtoupper(trim((string)($svc['ServiceId'] ?? '')));
            $desc = strtolower(trim((string)($svc['Description'] ?? ($svc['FareDescription'] ?? ''))));
            $amount = (float)($svc['ServiceCost']['Amount'] ?? ($svc['Fare']['Amount'] ?? ($svc['TotalCost']['Amount'] ?? 0)));

            if (in_array($code, ['NOMEAL', 'NOBAGGAGE', 'NOSEAT', 'NONE', 'NIL', 'NO_MEAL', 'NO_BAGGAGE', 'NO_SEAT'])) {
                return true;
            }
            if (str_starts_with($code, 'NO') && $amount <= 0 && strlen($code) <= 10) {
                return true;
            }
            if (in_array($desc, ['0 kg', '0kg', '0 kgs', '0 k', '0lbs', '0', 'no meal', 'no baggage', 'none', 'no extra meal', 'no extra baggage'])) {
                return true;
            }
            if (empty($desc) && $amount <= 0 && (empty($code) || $code === 'NOMEAL' || $code === 'NOBAGGAGE')) {
                return true;
            }
            return false;
        };

        // 1. Parse Dynamic Baggage
        $baggages = $extraServicesData['DynamicBaggage'] ?? [];
        if (isset($baggages['Behavior'])) $baggages = [$baggages];
        foreach ($baggages as $baggageGroup) {
            $flightType = str_contains($baggageGroup['Behavior'] ?? '', 'INBOUND') ? 'inbound' : 'outbound';
            $services = $flattenServices($baggageGroup['Services'] ?? []);
            foreach ($services as $svc) {
                if ($isDummyOrNoOpService($svc)) {
                    continue;
                }
                $desc = $svc['Description'] ?? ($svc['FareDescription'] ?? __('Extra Baggage'));
                if (empty($desc) && !empty($svc['ServiceId'])) {
                    $desc = $svc['ServiceId'];
                }
                $formattedServices[] = [
                    'type' => 'baggage',
                    'flight_type' => $flightType,
                    'code' => $svc['ServiceId'] ?? '',
                    'price' => (float)($svc['ServiceCost']['Amount'] ?? ($svc['Fare']['Amount'] ?? ($svc['TotalCost']['Amount'] ?? 0))),
                    'currency' => $svc['ServiceCost']['CurrencyCode'] ?? ($svc['Fare']['CurrencyCode'] ?? 'SAR'),
                    'description' => $desc,
                ];
            }
        }

        // 2. Parse Dynamic Meals
        $meals = $extraServicesData['DynamicMeal'] ?? [];
        if (isset($meals['Behavior'])) $meals = [$meals];
        foreach ($meals as $mealGroup) {
            $flightType = str_contains($mealGroup['Behavior'] ?? '', 'INBOUND') ? 'inbound' : 'outbound';
            $services = $flattenServices($mealGroup['Services'] ?? []);
            foreach ($services as $svc) {
                if ($isDummyOrNoOpService($svc)) {
                    continue;
                }
                $desc = $svc['Description'] ?? ($svc['FareDescription'] ?? __('Meal'));
                if (empty($desc) && !empty($svc['ServiceId'])) {
                    $desc = $svc['ServiceId'];
                }
                $formattedServices[] = [
                    'type' => 'meal',
                    'flight_type' => $flightType,
                    'code' => $svc['ServiceId'] ?? '',
                    'price' => (float)($svc['ServiceCost']['Amount'] ?? ($svc['Fare']['Amount'] ?? ($svc['TotalCost']['Amount'] ?? 0))),
                    'currency' => $svc['ServiceCost']['CurrencyCode'] ?? ($svc['Fare']['CurrencyCode'] ?? 'SAR'),
                    'description' => $desc,
                ];
            }
        }

        // 3. Parse Dynamic Seats
        $seats = $extraServicesData['DynamicSeat'] ?? [];
        $decks = $extractDecks($seats);
        foreach ($decks as $deck) {
            $rows = $deck['RowSeats'] ?? [];
            if (isset($rows['Seats'])) $rows = [$rows];
            foreach ($rows as $row) {
                $rowSeats = $row['Seats'] ?? [];
                if (isset($rowSeats['SeatCode']) || isset($rowSeats['ServiceId'])) $rowSeats = [$rowSeats];
                foreach ($rowSeats as $seat) {
                    $seatCode = $seat['SeatCode'] ?? '';
                    if ($seatCode === 'NoSeat' || empty($seat['RowNo'])) {
                        continue;
                    }
                    $availCode = $seat['AvailablityType']['Code'] ?? ($seat['AvailablityType'] ?? '1');
                    $availText = $seat['AvailablityType']['Text'] ?? '';
                    $isOpen = ($availCode == '1' || $availCode === 1 || $availCode === true || strtolower($availText) === 'open' || $availCode === 'open');

                    $seatLabel = $seatCode ?: (($seat['RowNo'] ?? '') . ($seat['SeatNo'] ?? ''));
                    $typeText = $seat['SeatType']['Text'] ?? '';
                    if (empty($typeText) || $typeText === 'Invalid') {
                        $seatLetter = strtoupper($seat['SeatNo'] ?? substr($seatLabel, -1));
                        if (in_array($seatLetter, ['A', 'F'])) $typeText = 'Window';
                        elseif (in_array($seatLetter, ['C', 'D'])) $typeText = 'Aisle';
                        elseif (in_array($seatLetter, ['B', 'E'])) $typeText = 'Middle';
                    }

                    $formattedServices[] = [
                        'type' => 'seat',
                        'flight_type' => 'outbound',
                        'code' => $seat['ServiceId'] ?? ($seatCode ?: ''),
                        'price' => (float)($seat['Fare']['Amount'] ?? ($seat['ServiceCost']['Amount'] ?? 0)),
                        'currency' => $seat['Fare']['CurrencyCode'] ?? ($seat['ServiceCost']['CurrencyCode'] ?? 'SAR'),
                        'description' => 'Seat ' . $seatLabel . ' (' . ($typeText ?: 'Seat') . ')' . ($isOpen ? '' : ' - ' . __('Occupied')),
                        'row' => (string)($seat['RowNo'] ?? ''),
                        'seat' => (string)($seat['SeatNo'] ?? ''),
                        'seat_label' => $seatLabel,
                        'type_text' => $typeText,
                        'available' => $isOpen,
                        'status' => $isOpen ? 'available' : 'occupied',
                    ];
                }
            }
        }

        return $this->apiResponse(false, __('Extra services retrieved successfully.'), $formattedServices, null, 200);
    }

    #[OA\Post(
        path: "/api/flights/book",
        summary: "إنشاء سجل حجز PNR (Create flight booking)",
        operationId: "bookFlight",
        description: "إنشاء سجل حجز (PNR) مبدئي وحفظ بيانات المسافرين قبل عملية الدفع وإصدار التذكرة. (Create a PNR using passenger details).",
        tags: ["Flights"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "Accept-Language",
                in: "header",
                description: "لغة الاستجابة (ar, en)",
                required: false,
                schema: new OA\Schema(type: "string", default: "en", enum: ["en", "ar"])
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["flight_session_id", "fare_source_code", "customerEmail", "customerPhone", "passengers"],
                properties: [
                    new OA\Property(property: "flight_session_id", type: "string", example: "7906efba-09db-4481-8c60-0d7f5b5e6c44"),
                    new OA\Property(property: "fare_source_code", type: "string", example: "MTY2ODE2Njg2Ml8yNjA5Mzk"),
                    new OA\Property(property: "fare_source_code_inbound", type: "string", example: ""),
                    new OA\Property(property: "customerEmail", type: "string", format: "email", example: "test@example.com"),
                    new OA\Property(property: "customerPhone", type: "string", example: "966500000000"),
                    new OA\Property(property: "areaCode", type: "string", example: "080"),
                    new OA\Property(property: "countryCode", type: "string", example: "966"),
                    new OA\Property(property: "fareType", type: "string", example: "Private"),
                    new OA\Property(property: "bookingNote", type: "string", example: ""),
                    new OA\Property(property: "airline_code", type: "string", example: "XY"),
                    new OA\Property(property: "airline_name", type: "string", example: "Flynas"),
                    new OA\Property(property: "flight_number", type: "string", example: "XY123"),
                    new OA\Property(
                        property: "passengers",
                        type: "array",
                        items: new OA\Items(
                            type: "object",
                            required: ["type", "title", "first_name", "last_name", "dob", "nationality"],
                            properties: [
                                new OA\Property(property: "type", type: "string", enum: ["adult", "child", "infant"], example: "adult"),
                                new OA\Property(property: "title", type: "string", enum: ["Mr", "Mrs", "Miss", "Master"], example: "Mr"),
                                new OA\Property(property: "first_name", type: "string", example: "John"),
                                new OA\Property(property: "last_name", type: "string", example: "Doe"),
                                new OA\Property(property: "dob", type: "string", format: "date", example: "1990-01-01"),
                                new OA\Property(property: "nationality", type: "string", example: "SA"),
                                new OA\Property(property: "passport_no", type: "string", example: "A1234567"),
                                new OA\Property(property: "passport_issue_country", type: "string", example: "SA"),
                                new OA\Property(property: "passport_expiry_date", type: "string", format: "date", example: "2030-01-01")
                            ]
                        )
                    )
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "تم إنشاء سجل الحجز بنجاح",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Booking created successfully. Please proceed to payment."),
                        new OA\Property(property: "data", type: "object", properties: [
                            new OA\Property(property: "payment_url", type: "string", example: "https://mysite.com/payment/1"),
                            new OA\Property(property: "payment_api_url", type: "string", example: "https://mysite.com/api/payment/initiate"),
                            new OA\Property(property: "booking_id", type: "integer", example: 1),
                            new OA\Property(property: "BookFlightResponse", type: "object")
                        ])
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: "خطأ في بيانات المسافرين أو الطلب",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Validation failed."),
                        new OA\Property(property: "data", type: "object")
                    ]
                )
            )
        ]
    )]
    public function book(Request $request)
    {
        $user = auth()->user();
        if ($user && !$user->isProfileComplete()) {
            return $this->apiResponse(true, __('PROFILE_INCOMPLETE'), null, null, 403);
        }

        $validator = Validator::make($request->all(), [
            'flight_session_id' => 'required|string',
            'fare_source_code' => 'required|string',
            'fare_source_code_inbound' => 'nullable|string',
            'customerEmail' => 'required|email',
            'customerPhone' => 'required|string',
            'areaCode' => 'nullable|string',
            'countryCode' => 'nullable|string',
            'fareType' => 'nullable|string',
            'bookingNote' => 'nullable|string',
            'passengers' => 'required|array|min:1',
            'passengers.*.type' => 'required|string|in:adult,child,infant',
            'passengers.*.title' => 'required|string|in:Mr,Mrs,Miss,Master,Mstr',
            'passengers.*.first_name' => 'required|string',
            'passengers.*.last_name' => 'required|string',
            'passengers.*.dob' => 'required|date_format:Y-m-d',
            'passengers.*.nationality' => 'required|string|size:2',
            'passengers.*.passport_no' => 'nullable|string',
            'passengers.*.passport_issue_country' => 'nullable|string|size:2',
            'passengers.*.passport_expiry_date' => 'nullable|date_format:Y-m-d',
            // ✅ P1: Collect passport issue date — sent when IsPassportFullDetailsMandatory=true
            'passengers.*.passport_issue_date' => 'nullable|date_format:Y-m-d',
            'passengers.*.passport_image' => 'nullable',
            // Ancillaries
            'passengers.*.extra_services_outbound' => 'nullable|array',
            'passengers.*.extra_services_inbound' => 'nullable|array',
            'passengers.*.seat_outbound' => 'nullable|array',
            'passengers.*.seat_inbound' => 'nullable|array',
            'airline_code' => 'nullable|string',
            'airline_name' => 'nullable|string',
            'flight_number' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->apiResponse(true, __('Validation failed.'), $validator->errors(), null, 422);
        }

        // Check if a booking already exists for this session to prevent duplicate requests
        $existingBooking = \App\Models\Booking::where('user_id', Auth::id())
            ->where('supplier_session_id', $request->flight_session_id)
            ->first();

        if ($existingBooking) {
            // Check if existing booking has expired
            if ($existingBooking->status === 'cancelled' || ($existingBooking->ticketing_time_limit && now()->greaterThan($existingBooking->ticketing_time_limit))) {
                $existingBooking->update(['status' => 'cancelled']);
                return $this->apiResponse(true, app()->getLocale() == 'ar'
                    ? 'عذراً، انتهت المهلة المحددة لتأكيد ودفع هذا الحجز من قبل شركة الطيران. يرجى البحث والحجز مجدداً.'
                    : 'Sorry, the payment time limit for this flight has expired. Please search and book again.', null, null, 400);
            }

            Log::info('Duplicate Booking Request Prevented', ['booking_id' => $existingBooking->id]);
            
            $payment_info = [
                'booking_id' => $existingBooking->id,
                'amount' => $existingBooking->total_amount,
                'currency' => $existingBooking->currency,
                'methods' => \App\Helpers\PaymentHelper::getAvailableMethods($existingBooking->id, 'flight')
            ];

            return $this->apiResponse(false, __('Booking already exists. Redirecting...'), [
                'payment_info' => $payment_info,
                'payment_url' => $payment_info['methods'][0]['url'] ?? '',
                'payment_api_url' => url('/api/payment/initiate'),
                'booking_id' => $existingBooking->id,
            ], null, 200);
        }

        Log::info('Initiating Travelopro Booking Request', ['user_id' => Auth::id()]);
        $result = $this->traveloproService->createBooking($request->all());

        if (isset($result['status']) && $result['status'] === 'error') {
            Log::error('Travelopro Booking Service Error', ['error' => $result]);
            $msg = app()->getLocale() == 'ar'
                ? 'عذراً، لم يعد هذا الحجز أو المقاعد متاحة لدى شركة الطيران نظراً لانتهاء صلاحية جلسة الحجز. يرجى إعادة البحث واختيار الرحلة مجدداً.'
                : ($result['message'] ?? 'Flight booking session expired or unavailable.');
            return $this->apiResponse(true, $msg, $result['details'] ?? ($result['error'] ?? null), null, 400);
        }

        // Persist booking to local database
        try {
            Log::info('Travelopro API Response Received', ['keys' => array_keys($result)]);

            // Handle both possible response keys: BookFlightResponse (Docs) or CreateBookingResponse (Current Code potentially)
            $bookingData = $result['BookFlightResponse'] ?? $result['CreateBookingResponse'] ?? null;

            if (!$bookingData) {
                Log::error('Booking response structure unknown', ['full_response' => $result]);
            }

            $bookingResult = $bookingData['BookFlightResult'] ?? $bookingData['CreateBookingResult'] ?? null;
            if ($bookingResult) {
                $isSuccess = is_bool($bookingResult['Success'] ?? true) 
                    ? ($bookingResult['Success'] ?? true) 
                    : (strtolower(strval($bookingResult['Success'])) === 'true');

                // Check for non-empty errors
                $hasApiErrors = false;
                if (!empty($bookingResult['Errors'])) {
                    if (is_array($bookingResult['Errors']) && count($bookingResult['Errors']) > 0) {
                        $hasApiErrors = true;
                    } elseif (is_string($bookingResult['Errors']) && trim($bookingResult['Errors']) !== '') {
                        $hasApiErrors = true;
                    }
                }

                if (!$isSuccess || $hasApiErrors) {
                    $errorMessage = $bookingResult['Errors']['Error']['ErrorMessage'] ?? $bookingResult['Errors']['ErrorMessage'] ?? (app()->getLocale() == 'ar' ? 'عذراً، لم يعد هذا الحجز متاحاً لدى شركة الطيران نظراً لانتهاء صلاحية جلسة الحجز.' : __('Booking failed at provider.'));
                    Log::warning('Travelopro API returned error/failure', ['message' => $errorMessage]);
                    return $this->apiResponse(true, $errorMessage, $result, null, 400);
                }
            }

            $uniqueId = $bookingData['BookFlightResult']['UniqueID'] ?? $bookingData['BookFlightResult']['uniqueID'] ?? $bookingData['CreateBookingResult']['UniqueID'] ?? null;

            // Lock flight base fare against Travelopro response & cached revalidated fare (prevent downward total_amount tampering)
            $supplierFare = floatval($bookingData['BookFlightResult']['TotalAmount']
                ?? $bookingData['CreateBookingResult']['TotalAmount']
                ?? 0);
            $flightSessionId = (string) ($request->flight_session_id ?? $request->session_id ?? '');
            $fareSourceCode = (string) ($request->fare_source_code ?? '');
            $cachedFare = 0.0;
            if ($flightSessionId !== '' && $fareSourceCode !== '') {
                $cachedVal = \Illuminate\Support\Facades\Cache::get('flight_verified_price_' . md5($flightSessionId . '|' . $fareSourceCode));
                if (is_numeric($cachedVal) && (float) $cachedVal > 0) {
                    $cachedFare = (float) $cachedVal;
                }
            }
            $submittedInsHint = max(0.0, floatval($request->input('insurance_amount', 0)));
            $submittedBase = max(0.0, floatval($request->input('total_amount', 0)) - $submittedInsHint);
            $authoritativeFloor = max($supplierFare, $cachedFare);
            $flightFare = $authoritativeFloor > 0 ? max($authoritativeFloor, $submittedBase) : $submittedBase;

            // ALWAYS resolve real Sitata quote server-side when requested (never trust client insurance_amount)
            $includeInsurance = ($request->get('include_insurance') == '1' || $request->boolean('include_insurance'));
            $insuranceAmount = 0.0;
            $insuranceQuoteId = null;
            if ($includeInsurance) {
                try {
                    $insuranceService = app(\App\Services\SitataInsuranceService::class);
                    $rawPassengers = $request->input('passengers', []);
                    $paxCount = max(1, count($rawPassengers));
                    $paxDobs = array_values(array_filter(array_map(fn($p) => $p['dob'] ?? null, $rawPassengers)));
                    $originDest = $request->OriginDestinationInfo[0] ?? [];
                    $resolvedQuote = $insuranceService->resolveQuoteForBooking([
                        'origin_country'      => $originDest['airportOriginCode'] ?? $request->input('origin', 'SA'),
                        'destination_country' => $originDest['airportDestinationCode'] ?? $request->input('destination'),
                        'departure_date'      => $originDest['departureDate'] ?? $request->input('departure_date'),
                        'return_date'         => ($request->OriginDestinationInfo[1]['departureDate'] ?? null) ?? $request->input('return_date'),
                        'trip_cost'           => $flightFare,
                        'passengers_count'    => $paxCount,
                        'passengers_dobs'     => $paxDobs,
                        'booking_type'        => 'flight',
                        'currency'            => 'SAR',
                        'user_id'             => Auth::id(),
                    ], $request->filled('insurance_quote_id') ? (int) $request->input('insurance_quote_id') : null);
                    $insuranceAmount = max(0.0, floatval($resolvedQuote->selling_price));
                    $insuranceQuoteId = $resolvedQuote->id;
                } catch (\Throwable $e) {
                    Log::warning('API Flight insurance server pricing failed: ' . $e->getMessage());
                    $insuranceAmount = 0.0;
                    $insuranceQuoteId = null;
                }
            }

            $totalAmount = $flightFare + $insuranceAmount;

            Log::info('Extracted Booking Identity', ['uniqueId' => $uniqueId, 'totalAmount' => $totalAmount]);

            // Calculate Profit Margin
            $margin = floatval(\App\Models\Setting::get('flight_margin', 0));
            $marginType = \App\Models\Setting::get('flight_margin_type', 'percentage');
            $profit = 0;
            $providerPrice = $flightFare;
            if ($margin > 0) {
                if ($marginType === 'fixed') {
                    $profit = $margin;
                    $providerPrice = max(0, $flightFare - $profit);
                } else {
                    $providerPrice = $flightFare / (1 + ($margin / 100));
                    $profit = $flightFare - $providerPrice;
                }
            }

            if ($uniqueId) {
                $itinerary = $bookingResult['Itineraries']['Itinerary'][0] ?? null;

                $booking = Booking::create([
                    'user_id' => Auth::id(),
                    'booking_reference' => $uniqueId,
                    'supplier_session_id' => $request->flight_session_id,
                    'status' => 'pending',
                    'ticket_status' => 'booked',
                    'total_amount' => $totalAmount,
                    'provider_price' => $providerPrice,
                    'platform_profit' => $profit,
                    'insurance_quote_id' => $insuranceQuoteId,
                    'insurance_amount' => $insuranceAmount,
                    'currency' => 'SAR',
                    'contact_email' => $request->customerEmail,
                    'contact_phone' => $request->customerPhone,
                    'pnr_created_at' => now(),
                    'ticketing_time_limit' => (function() use ($bookingResult) {
                        $rawTtl = isset($bookingResult['TicketingTimeLimit']) 
                            ? \Carbon\Carbon::parse($bookingResult['TicketingTimeLimit']) 
                            : now()->addMinutes(15);
                        $diffM = now()->diffInMinutes($rawTtl, false);
                        $buffer = $diffM > 10 ? 5 : ($diffM > 5 ? 2 : 0);
                        return $rawTtl->copy()->subMinutes($buffer);
                    })(),
                    'airline_code' => $request->airline_code ?? ($itinerary['ValidatingAirlineCode'] ?? null),
                    'airline_name' => $request->airline_name ?? ($itinerary['ValidatingAirlineCode'] ?? null),
                ]);

                Log::info('Local Booking Record Created', ['booking_id' => $booking->id]);

                // Link createBooking API Log to local Booking ID
                if (isset($result['_api_log_id'])) {
                    \App\Models\FlightApiLog::where('id', $result['_api_log_id'])->update(['booking_id' => $booking->id]);
                }

                // ── Save FlightBooking details (route, class, pax counts) ──────
                try {
                    $originDest = $request->OriginDestinationInfo[0] ?? [];
                    
                    // Build structured segments from request data for invoice rendering
                    // The request contains departure_date/return_date as full ISO datetimes with time
                    $requestSegments = [];
                    // Try to fetch segments from validateFare log
                    $validateLog = \App\Models\FlightApiLog::where('action', 'validateFare')
                        ->where(function($q) use ($request) {
                            $q->whereJsonContains('request_payload->session_id', $request->session_id)
                              ->orWhere('request_payload', 'like', '%"session_id":"' . $request->session_id . '"%')
                              ->orWhere('request_payload', 'like', "%\"session_id\":\"" . $request->session_id . "\"%");
                        })
                        ->latest()->first();
                    if ($validateLog) {
                        $valRes = is_string($validateLog->response_payload) ? json_decode($validateLog->response_payload, true) : $validateLog->response_payload;
                        $apiResult = $valRes['AirRevalidateResponse']['AirRevalidateResult'] ?? [];
                        $fareItineraries = $apiResult['FareItineraries']['FareItinerary'] ?? [];
                        if (isset($fareItineraries['OriginDestinationOptions'])) {
                            $fareItineraries = [$fareItineraries];
                        }
                        $fi = $fareItineraries[0] ?? [];
                        $odo = $fi['OriginDestinationOptions'] ?? [];
                        foreach ($odo as $wrapper) {
                            $odOpts = $wrapper['OriginDestinationOption'] ?? [];
                            if (!isset($odOpts[0])) $odOpts = [$odOpts];
                            $legSegs = [];
                            foreach ($odOpts as $opt) {
                                $seg = $opt['FlightSegment'] ?? null;
                                if ($seg) $legSegs[] = $seg;
                            }
                            if (!empty($legSegs)) $requestSegments[] = ['legs' => $legSegs];
                        }
                    }

                    if (empty($requestSegments)) {
                        $originReq = $request->origin ?? ($originDest['airportOriginCode'] ?? 'N/A');
                        $destReq   = $request->destination ?? ($originDest['airportDestinationCode'] ?? 'N/A');
                        $depDt     = $request->departure_date ?? now()->toIso8601String();
                        $retDt     = $request->return_date ?? null;
                        $flightNo  = $request->flight_number ?? 'N/A';
                        $airCode   = $request->airline_code ?? ($itinerary['ValidatingAirlineCode'] ?? 'N/A');

                        $requestSegments[] = [
                            'legs' => [
                                [
                                    'DepartureAirportLocationCode' => $originReq,
                                    'ArrivalAirportLocationCode'   => $destReq,
                                    'DepartureDateTime'            => $depDt,
                                    'ArrivalDateTime'              => null,
                                    'FlightNumber'                 => $flightNo,
                                    'MarketingAirlineCode'         => $airCode,
                                    'MarketingAirlineName'         => $request->airline_name ?? $airCode,
                                ]
                            ]
                        ];

                        if ($retDt) {
                            $requestSegments[] = [
                                'legs' => [
                                    [
                                        'DepartureAirportLocationCode' => $destReq,
                                        'ArrivalAirportLocationCode'   => $originReq,
                                        'DepartureDateTime'            => $retDt,
                                        'ArrivalDateTime'              => null,
                                        'FlightNumber'                 => $flightNo,
                                        'MarketingAirlineCode'         => $airCode,
                                        'MarketingAirlineName'         => $request->airline_name ?? $airCode,
                                    ]
                                ]
                            ];
                        }
                    }

                    $bookedFareType = $request->input('fareType', $request->input('fare_type', 'Private'));
                    $isLccBooked = \App\Services\TraveloproService::isLccFareType(is_string($bookedFareType) ? $bookedFareType : null)
                        || (isset($bookingResult['IsLCC']) && filter_var($bookingResult['IsLCC'], FILTER_VALIDATE_BOOLEAN))
                        || (strtoupper((string) ($bookingResult['TicketStatus'] ?? ($bookingResult['Status'] ?? ''))) === 'TICKETED');

                    \App\Models\FlightBooking::create([
                        'user_id'        => Auth::id(),
                        'booking_id'     => $booking->id,
                        'origin'         => $originReq,
                        'destination'    => $destReq,
                        'departure_date' => $depDt,
                        'return_date'    => $retDt,
                        'adults'         => (int)($request->adults ?? 1),
                        'childs'         => (int)($request->childs ?? 0),
                        'infants'        => (int)($request->infants ?? 0),
                        'flight_class'   => $request->class ?? 'Economy',
                        'flight_number'  => $flightNo,
                        'airline_code'   => $airCode,
                        'airline_name'   => $request->airline_name ?? $airCode,
                        'itinerary_data' => [
                            'segments'  => $requestSegments,
                            'fare_type' => $bookedFareType,
                            'is_lcc'    => $isLccBooked,
                        ],
                        'total_amount'   => $totalAmount,
                        'currency'       => 'SAR',
                        'extra_services' => $request->passengers ?? [],
                    ]);
                    Log::info('FlightBooking details saved.', ['booking_id' => $booking->id]);
                } catch (\Exception $e) {
                    Log::warning('Could not save FlightBooking details: ' . $e->getMessage());
                }
                // ─────────────────────────────────────────────────────────────

                foreach ($request->passengers as $index => $pax) {
                    $imagePath = null;
                    $uploadedImage = $request->file("passengers.{$index}.passport_image") ?? ($pax['passport_image'] ?? null);

                    if ($uploadedImage instanceof \Illuminate\Http\UploadedFile) {
                        $imagePath = $uploadedImage->store('passports', 'local');
                    } elseif (is_string($uploadedImage) && preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,/i', $uploadedImage, $mimeMatch)) {
                        $imageParts = explode(';base64,', $uploadedImage, 2);
                        $imageBase64 = base64_decode($imageParts[1], true);
                        // Validate decoded binary size (<= 5MB) and actual image magic bytes before storing privately
                        if ($imageBase64 !== false && strlen($imageBase64) <= 5 * 1024 * 1024 && @getimagesizefromstring($imageBase64) !== false) {
                            $ext = strtolower($mimeMatch[1]) === 'jpeg' ? 'jpg' : strtolower($mimeMatch[1]);
                            $fileName = \Illuminate\Support\Str::uuid() . '.' . $ext;
                            $imagePath = 'passports/' . $fileName;
                            \Illuminate\Support\Facades\Storage::disk('local')->put($imagePath, $imageBase64);
                        }
                    }

                    $passenger = $booking->passengers()->create([
                        'name'           => ($pax['title'] ?? '') . ' ' . ($pax['first_name'] ?? '') . ' ' . ($pax['last_name'] ?? ''),
                        'title'          => $pax['title'],
                        'first_name'     => $pax['first_name'],
                        'last_name'      => $pax['last_name'],
                        'passenger_type' => $pax['type'],
                        'dob'            => $pax['dob'],
                        'nationality'    => $pax['nationality'],
                        'passport_number' => $pax['passport_no'] ?? null,
                        'passport_expiry' => $pax['passport_expiry_date'] ?? null,
                        'passport_issue_country' => $pax['passport_issue_country'] ?? null,
                        'passport_image' => $imagePath,
                    ]);
                    Log::info('Passenger Saved', ['passenger_id' => $passenger->id]);
                }

                // Add Payment and Tracking details to response
                $payment_info = [
                    'booking_id' => $booking->id,
                    'amount' => $totalAmount,
                    'currency' => 'SAR',
                    'methods' => \App\Helpers\PaymentHelper::getAvailableMethods($booking->id, 'flight')
                ];

                $result['payment_info'] = $payment_info;
                $result['payment_url'] = $payment_info['methods'][0]['url']; // Legacy support
                $result['payment_api_url'] = url('/api/payment/initiate');
                $result['booking_id']      = $booking->id;

                if (isset($result['_api_log_id'])) {
                    \App\Models\FlightApiLog::where('id', $result['_api_log_id'])->update(['booking_id' => $booking->id]);
                }

                Log::info('Booking Persistence Successfully Completed', ['booking_id' => $booking->id]);
            } else {
                Log::warning('No UniqueID found in booking response, persistence skipped.');
            }
        } catch (\Exception $e) {
            Log::error('CRITICAL: Failed to persist booking to database', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }

        return $this->apiResponse(false, __('Booking created successfully. Please proceed to payment.'), $result, null, 200);
    }

    #[OA\Post(
        path: "/api/flights/order-ticket",
        summary: "إصدار التذكرة (Order ticket / Issuance)",
        operationId: "orderTicket",
        description: "إصدار التذكرة النهائية وحجزها بشكل قطعي بعد عملية الحجز المبدئي (PNR) والتأكد من الدفع. (Issue ticket for a confirmed booking).",
        tags: ["Flights"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "Accept-Language",
                in: "header",
                description: "لغة الاستجابة (ar, en)",
                required: false,
                schema: new OA\Schema(type: "string", default: "en", enum: ["en", "ar"])
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["uniqueId"],
                properties: [
                    new OA\Property(property: "uniqueId", type: "string", example: "TR123456", description: "The UniqueID returned from the booking response")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "تم إصدار التذكرة بنجاح",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Ticket ordered successfully."),
                        new OA\Property(property: "data", type: "object")
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: "خطأ في البيانات المرسلة",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Validation failed."),
                        new OA\Property(property: "data", type: "object")
                    ]
                )
            )
        ]
    )]
    /**
     * Resolve a flight booking owned by the authenticated user (or Admin).
     */
    protected function findOwnedFlightBooking(string $uniqueId): ?Booking
    {
        $user = Auth::user();
        if (!$user) {
            return null;
        }
        $query = Booking::where('booking_reference', $uniqueId);
        if (($user->user_type ?? null) !== 'admin') {
            $query->where('user_id', $user->id);
        }
        return $query->first();
    }

    public function orderTicket(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'uniqueId' => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->apiResponse(true, __('Validation failed.'), $validator->errors(), null, 422);
        }

        // 1. Verify Ownership & Payment Status
        $booking = $this->findOwnedFlightBooking($request->uniqueId);

        if (!$booking) {
            return $this->apiResponse(true, __('Booking not found or unauthorized.'), null, null, 403);
        }

        // Bypass check to allow testing IF needed, otherwise enforce strict check
        // Ideally: if ($booking->status !== 'paid') ....
        if ($booking->status !== 'paid') {
            return $this->apiResponse(true, __('Payment required before ticket issuance.'), null, null, 402);
        }

        $booking->loadMissing('flightBooking');
        if ($this->traveloproService->isLccBooking($booking)) {
            Log::info('Skipping Travelopro Ticket Order API for LCC/WebFare Booking', ['uniqueId' => $request->uniqueId, 'booking_id' => $booking->id]);
            $result = [
                'ticket_order_skipped' => true,
                'reason' => 'LCC/WebFare booking is auto-ticketed during booking creation.',
                'trip_details' => $this->traveloproService->getTripDetails($request->uniqueId, $booking->id),
            ];
        } else {
            Log::info('Initiating Travelopro Order Ticket Request (Non-LCC)', ['uniqueId' => $request->uniqueId, 'booking_id' => $booking->id]);
            $result = $this->traveloproService->orderTicket($request->uniqueId, $booking->id);

            if (isset($result['status']) && $result['status'] === 'error') {
                Log::error('Travelopro Order Ticket Service Error', ['error' => $result, 'booking_id' => $booking->id]);
                return $this->apiResponse(true, $result['message'] ?? __('Failed to issue ticket.'), $result['details'] ?? ($result['error'] ?? null), null, 500);
            }
        }

        try {
            if ($booking) {
                $booking->update([
                    'status' => 'confirmed',
                    'ticket_status' => 'ticketed',
                    'updated_at' => now()
                ]);
                Log::info('Booking Status Updated to Confirmed', ['booking_id' => $booking->id]);

                // Generate Invoice & Send Confirmation Email
                $voucherPath = $this->invoiceService->generateInvoice($booking);
                $absVoucherPath = \App\Services\InvoiceService::resolveAbsolutePath($voucherPath ?: null);
                if ($absVoucherPath) {
                    $invoiceContent = base64_encode(file_get_contents($absVoucherPath));
                    Log::info('Invoice Generated Successfully', ['booking_id' => $booking->id]);
                }
                $this->sendFlightConfirmationEmail($booking, $voucherPath);
            }
        } catch (\Exception $e) {
            Log::error('Failed to update booking status or generate invoice', [
                'error' => $e->getMessage(),
                'booking_id' => $booking->id
            ]);
        }

        $response = $result;
        if ($invoiceContent) {
            $response['invoice_pdf_base64'] = $invoiceContent;
        }

        return $this->apiResponse(false, __('Ticket ordered successfully.'), $response, null, 200);
    }

    #[OA\Post(
        path: "/api/flights/trip-details",
        summary: "تفاصيل الرحلة المحجوزة (Get trip details)",
        operationId: "getTripDetails",
        description: "استرجاع كافة تفاصيل الرحلة، بما في ذلك أرقام التذاكر وحالة الحجز النهائية. (Get full details of a trip including ticket numbers).",
        tags: ["Flights"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "Accept-Language",
                in: "header",
                description: "لغة الاستجابة (ar, en)",
                required: false,
                schema: new OA\Schema(type: "string", default: "en", enum: ["en", "ar"])
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["uniqueId"],
                properties: [
                    new OA\Property(property: "uniqueId", type: "string", example: "TR123456", description: "The UniqueID returned from the booking response")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "تم استرجاع تفاصيل الرحلة بنجاح",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Trip details retrieved successfully."),
                        new OA\Property(property: "data", type: "object")
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: "خطأ في البيانات المرسلة",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Validation failed."),
                        new OA\Property(property: "data", type: "object")
                    ]
                )
            )
        ]
    )]
    public function getTripDetails(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'uniqueId' => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->apiResponse(true, __('Validation failed.'), $validator->errors(), null, 422);
        }

        $booking = $this->findOwnedFlightBooking($request->uniqueId);

        if (!$booking) {
            return $this->apiResponse(true, __('Booking not found or unauthorized.'), null, null, 403);
        }

        $booking->load(['passengers', 'flightBooking', 'insurancePolicy']);

        $result = $this->traveloproService->getTripDetails($request->uniqueId, $booking->id);

        if (!is_array($result) || (isset($result['status']) && $result['status'] === 'error') || !isset($result['TripDetailsResponse'])) {
            Log::warning('Travelopro getTripDetails unavailable; serving local booking fallback', [
                'booking_id' => $booking->id,
                'unique_id' => $request->uniqueId,
                'supplier_message' => is_array($result) ? ($result['message'] ?? null) : null,
            ]);

            $result = $this->buildLocalTripDetailsFallback($booking);
            $result['supplier_synced'] = false;
        } else {
            $result['supplier_synced'] = true;
        }

        $result['local_booking_status'] = $booking->status;
        $result['local_booking_id'] = $booking->id;
        $result['local_passengers'] = $booking->passengers;
        $result['local_extra_services'] = $booking->flightBooking?->extra_services ?? [];

        $originCode = $booking->flightBooking?->origin ?? null;
        $destCode = $booking->flightBooking?->destination ?? null;
        $airportNames = [];
        $codesToFetch = [];

        if ($originCode && $originCode !== 'N/A') {
            $codesToFetch[] = $originCode;
        }
        if ($destCode && $destCode !== 'N/A') {
            $codesToFetch[] = $destCode;
        }

        // Extract from Travelopro / fallback result
        $resItems = $result['TripDetailsResponse']['TripDetailsResult']['TravelItinerary']['ItineraryInfo']['ReservationItems'] ?? [];
        // Handle single item or array of items
        if (isset($resItems['ReservationItem'])) {
            $resItems = [$resItems];
        } elseif (isset($resItems[0]) && !isset($resItems[0]['ReservationItem'])) {
            $resItems = array_map(function($i) { return ['ReservationItem' => $i]; }, $resItems);
        }
        foreach ($resItems as $item) {
            $rItem = $item['ReservationItem'] ?? $item;
            $depCode = $rItem['DepartureAirport']['LocationCode'] ?? ($rItem['DepartureAirportLocationCode'] ?? null);
            $arrCode = $rItem['ArrivalAirport']['LocationCode'] ?? ($rItem['ArrivalAirportLocationCode'] ?? null);
            if (!empty($depCode) && $depCode !== 'N/A') {
                $codesToFetch[] = $depCode;
            }
            if (!empty($arrCode) && $arrCode !== 'N/A') {
                $codesToFetch[] = $arrCode;
            }
        }

        $codesToFetch = array_unique($codesToFetch);

        $isAr = app()->getLocale() === 'ar';
        if (!empty($codesToFetch)) {
            $apts = \App\Models\Airport::whereIn('airport_code', $codesToFetch)->get();
            foreach ($apts as $apt) {
                $city = $isAr ? ($apt->city_name_ar ?: $apt->city_name) : ($apt->city_name ?: $apt->city_name_ar);
                $name = $isAr ? ($apt->airport_name_ar ?: $apt->airport_name) : ($apt->airport_name ?: $apt->airport_name_ar);
                $airportNames[$apt->airport_code] = trim($city . ($name ? ' - ' . $name : ''));
            }
        }

        $result['airport_names'] = empty($airportNames) ? new \stdClass() : $airportNames;
        $result['invoice_url'] = route('customer.bookings.invoice', ['id' => $booking->id, 'type' => 'flight']);
        $result['pnr_code'] = (string) ($booking->pnr_code ?? '');
        $result['ticket_numbers'] = is_array($booking->ticket_numbers) ? array_values($booking->ticket_numbers) : [];
        $result['contact_email'] = (string) ($booking->contact_email ?? '');
        $result['contact_phone'] = (string) ($booking->contact_phone ?? '');
        $result['total_amount'] = (float) ($booking->total_amount ?? 0);
        $result['currency'] = (string) ($booking->currency ?: 'SAR');
        $result['flight_fare'] = max(0.0, (float) ($booking->total_amount ?? 0) - (float) ($booking->insurance_amount ?? 0));
        $result['payment_status'] = $booking->payments()->where('status', 'paid')->exists() ? 'paid' : 'unpaid';

        $policy = $booking->insurancePolicy;
        $result['insurance_amount'] = (float)($booking->insurance_amount ?? 0);
        $result['has_insurance'] = ($booking->insurance_amount ?? 0) > 0 || !empty($booking->insurance_policy_id) || (bool)$policy;
        $result['insurance_policy'] = $policy ? [
            'id' => $policy->id,
            'policy_number' => $policy->policy_number,
            'plan_name' => $policy->plan_name ?? 'Sitata Travel Protection',
            'status' => $policy->status,
            'coverage_amount' => $policy->coverage_amount ?? 500000,
            'certificate_url' => route('customer.insurances.certificate', $policy->id),
        ] : null;

        return $this->apiResponse(false, __('Trip details retrieved successfully.'), $result, null, 200);
    }

    /**
     * Build a Travelopro TripDetailsResponse-compatible payload from local DB records
     * when the upstream supplier cannot return live details (e.g., cross-environment or expired/cancelled booking).
     */
    private function buildLocalTripDetailsFallback(\App\Models\Booking $booking): array
    {
        $fb = $booking->flightBooking;
        $currency = $booking->currency ?: ($fb?->currency ?: 'SAR');
        $flightFare = $fb && is_numeric($fb->total_amount)
            ? (float) $fb->total_amount
            : max(0.0, (float) $booking->total_amount - (float) ($booking->insurance_amount ?? 0));

        $statusMap = [
            'confirmed' => 'Confirmed',
            'ticketed'  => 'Ticketed',
            'paid'      => 'Confirmed',
            'pending'   => 'Pending',
            'cancelled' => 'Cancelled',
            'failed'    => 'Failed',
        ];
        $normalizedStatus = $statusMap[strtolower((string) $booking->status)] ?? ucfirst((string) ($booking->status ?: 'Pending'));

        $ticketNumbers = is_array($booking->ticket_numbers) ? array_values($booking->ticket_numbers) : [];
        $customerInfos = [];
        foreach ($booking->passengers as $idx => $pax) {
            $rawType = strtolower((string) ($pax->passenger_type ?? 'adult'));
            $paxType = match (true) {
                str_starts_with($rawType, 'chd') || str_starts_with($rawType, 'child') => 'CHD',
                str_starts_with($rawType, 'inf') => 'INF',
                default => 'ADT',
            };
            $firstName = $pax->first_name ?: explode(' ', trim((string) ($pax->name ?? '')))[0];
            $lastName = $pax->last_name ?: trim(substr(trim((string) ($pax->name ?? '')), strlen($firstName)));

            $customerInfos[] = [
                'CustomerInfo' => [
                    'PassengerType' => $paxType,
                    'PassengerFirstName' => (string) $firstName,
                    'PassengerLastName' => (string) $lastName,
                    'PassengerTitle' => (string) ($pax->title ?? ''),
                    'eTicketNumber' => (string) ($pax->e_ticket_no ?? ($ticketNumbers[$idx] ?? '')),
                    'PassportNumber' => (string) ($pax->passport_number ?? ''),
                    'PassengerNationality' => (string) ($pax->nationality ?? ''),
                ],
            ];
        }

        $reservationItems = [];
        $itineraryData = is_array($fb?->itinerary_data) ? $fb->itinerary_data : [];
        $segments = $itineraryData['segments'] ?? [];
        if (is_array($segments) && !empty($segments)) {
            foreach ($segments as $seg) {
                if (!is_array($seg)) {
                    continue;
                }
                $flightNo = (string) ($seg['FlightNumber'] ?? ($seg['flight_number'] ?? ($seg['flight_no'] ?? ($fb?->flight_number ?? ''))));
                $airlineCode = (string) ($seg['MarketingAirlineCode'] ?? ($seg['airline_code'] ?? ($fb?->airline_code ?? ($booking->airline_code ?? ''))));
                $reservationItems[] = [
                    'ReservationItem' => [
                        'AirlinePNR' => (string) ($seg['AirlinePNR'] ?? ($booking->pnr_code ?? '')),
                        'FlightNumber' => $flightNo,
                        'DepartureAirportLocationCode' => (string) ($seg['DepartureAirportLocationCode'] ?? ($seg['from'] ?? ($seg['origin'] ?? ($fb?->origin ?? '')))),
                        'ArrivalAirportLocationCode' => (string) ($seg['ArrivalAirportLocationCode'] ?? ($seg['to'] ?? ($seg['destination'] ?? ($fb?->destination ?? '')))),
                        'DepartureDateTime' => (string) ($seg['DepartureDateTime'] ?? ($seg['dep_datetime'] ?? ($seg['departure_date'] ?? ($fb?->departure_date?->format('Y-m-d') ?? '')))),
                        'ArrivalDateTime' => (string) ($seg['ArrivalDateTime'] ?? ($seg['arr_datetime'] ?? ($seg['arrival_date'] ?? ''))),
                        'MarketingAirlineCode' => $airlineCode,
                        'Baggage' => (string) ($seg['Baggage'] ?? ($seg['baggage'] ?? '')),
                        'CabinClassText' => (string) ($seg['CabinClassText'] ?? ($seg['cabin_class'] ?? ($fb?->flight_class ?? 'Economy'))),
                        'JourneyDuration' => (string) ($seg['JourneyDuration'] ?? ($seg['duration'] ?? '')),
                    ],
                ];
            }
        }

        if (empty($reservationItems) && $fb) {
            $reservationItems[] = [
                'ReservationItem' => [
                    'AirlinePNR' => (string) ($booking->pnr_code ?? ''),
                    'FlightNumber' => (string) ($fb->flight_number ?? ''),
                    'DepartureAirportLocationCode' => (string) ($fb->origin ?? ''),
                    'ArrivalAirportLocationCode' => (string) ($fb->destination ?? ''),
                    'DepartureDateTime' => $fb->departure_date ? $fb->departure_date->format('Y-m-d\T00:00:00') : '',
                    'ArrivalDateTime' => '',
                    'MarketingAirlineCode' => (string) ($fb->airline_code ?? ($booking->airline_code ?? '')),
                    'Baggage' => '',
                    'CabinClassText' => (string) ($fb->flight_class ?? 'Economy'),
                    'JourneyDuration' => '',
                ],
            ];
            if ($fb->return_date) {
                $reservationItems[] = [
                    'ReservationItem' => [
                        'AirlinePNR' => (string) ($booking->pnr_code ?? ''),
                        'FlightNumber' => (string) ($fb->flight_number ?? ''),
                        'DepartureAirportLocationCode' => (string) ($fb->destination ?? ''),
                        'ArrivalAirportLocationCode' => (string) ($fb->origin ?? ''),
                        'DepartureDateTime' => $fb->return_date->format('Y-m-d\T00:00:00'),
                        'ArrivalDateTime' => '',
                        'MarketingAirlineCode' => (string) ($fb->airline_code ?? ($booking->airline_code ?? '')),
                        'Baggage' => '',
                        'CabinClassText' => (string) ($fb->flight_class ?? 'Economy'),
                        'JourneyDuration' => '',
                    ],
                ];
            }
        }

        $formattedFare = number_format($flightFare, 2, '.', '');

        return [
            'TripDetailsResponse' => [
                'TripDetailsResult' => [
                    'Success' => 'true',
                    'Target' => 'LocalFallback',
                    'TravelItinerary' => [
                        'BookingStatus' => $normalizedStatus,
                        'UniqueID' => (string) $booking->booking_reference,
                        'Origin' => (string) ($fb?->origin ?? ''),
                        'ItineraryInfo' => [
                            'CustomerInfos' => $customerInfos,
                            'ReservationItems' => $reservationItems,
                            'ItineraryPricing' => [
                                'TotalFare' => [
                                    'Amount' => $formattedFare,
                                    'CurrencyCode' => $currency,
                                    'DecimalPlaces' => '2',
                                ],
                                'EquiFare' => [
                                    'Amount' => $formattedFare,
                                    'CurrencyCode' => $currency,
                                    'DecimalPlaces' => '2',
                                ],
                                'Tax' => [
                                    'Amount' => '0.00',
                                    'CurrencyCode' => $currency,
                                    'DecimalPlaces' => '2',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    #[OA\Post(
        path: "/api/flights/booking-notes",
        summary: "إضافة ملاحظات للحجز (Add booking notes)",
        operationId: "addBookingNotes",
        description: "إضافة ملاحظات نصية على الحجز الحالي. (Add textual remarks to an existing booking).",
        tags: ["Flights"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["uniqueId", "notes"],
                properties: [
                    new OA\Property(property: "uniqueId", type: "string", example: "TR123456"),
                    new OA\Property(property: "notes", type: "string", example: "Wheel chair needed at airport.")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "تم إضافة الملاحظات بنجاح",
                content: new OA\JsonContent(properties: [new OA\Property(property: "error", type: "boolean", example: false)])
            )
        ]
    )]
    public function addBookingNotes(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'uniqueId' => 'required|string',
            'notes' => 'required|string'
        ]);

        if ($validator->fails())
            return $this->apiResponse(true, __('Validation failed.'), $validator->errors(), null, 422);

        $booking = $this->findOwnedFlightBooking($request->uniqueId);
        if (!$booking) {
            return $this->apiResponse(true, __('Booking not found or unauthorized.'), null, null, 403);
        }

        $result = $this->traveloproService->addBookingNotes($request->all());

        if (isset($result['status']) && $result['status'] === 'error') {
            return $this->apiResponse(true, $result['message'], $result['details'] ?? ($result['error'] ?? null), null, 500);
        }

        return $this->apiResponse(false, __('Booking notes added successfully.'), $result, null, 200);
    }

    #[OA\Post(
        path: "/api/flights/cancel",
        summary: "إلغاء الحجز (Cancel booking)",
        operationId: "cancelBooking",
        description: "إلغاء حجز (PNR) قبل إصدار التذكرة. (Cancel a PNR before ticket issuance).",
        tags: ["Flights"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["uniqueId"],
                properties: [
                    new OA\Property(property: "uniqueId", type: "string", example: "TR123456")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "تم إلغاء الحجز بنجاح",
                content: new OA\JsonContent(properties: [new OA\Property(property: "error", type: "boolean", example: false)])
            )
        ]
    )]
    public function cancelBooking(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'uniqueId' => 'required|string',
        ]);

        if ($validator->fails())
            return $this->apiResponse(true, __('Validation failed.'), $validator->errors(), null, 422);

        $booking = $this->findOwnedFlightBooking($request->uniqueId);
        if (!$booking) {
            return $this->apiResponse(true, __('Booking not found or unauthorized.'), null, null, 403);
        }

        $result = $this->traveloproService->cancelBooking($request->all(), $booking->id);

        if (isset($result['status']) && $result['status'] === 'error') {
            return $this->apiResponse(true, $result['message'], $result['details'] ?? null, null, 500);
        }

        // Cancel linked Sitata insurance policy if present
        $insCancel = null;
        if (($booking->insurance_amount ?? 0) > 0 || !empty($booking->insurance_policy_id)) {
            try {
                $insCancel = app(\App\Services\SitataInsuranceService::class)->cancelLinkedPolicyForBooking(
                    $booking,
                    'flight',
                    'Flight booking cancelled via API'
                );
            } catch (\Throwable $e) {
                Log::error("API Flight #{$booking->id} Sitata policy cancel exception: " . $e->getMessage());
            }
        }

        // Update local DB
        try {
            $booking->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'updated_at' => now()
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to update booking status on cancel', ['error' => $e->getMessage()]);
        }

        $result['insurance_cancellation'] = $insCancel;

        return $this->apiResponse(false, __('Booking cancelled successfully.'), $result, null, 200);
    }


    #[OA\Post(
        path: "/api/flights/fare-rules",
        summary: "شروط وقواعد السعر والأمتعة (Get fare rules & baggage)",
        operationId: "getFareRules",
        description: "عرض شروط وأحكام السعر المختار (مثل غرامات الإلغاء، التعديل، الأمتعة المسموحة). يتم استخراج مصفوفة مبوبة بالقواعد والأمتعة بالإضافة إلى إعادة التحقق التلقائي (Auto-Revalidation) إذا كانت القواعد النصية تتطلب تفعيل من الـ GDS.",
        tags: ["Flights"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["session_id", "fare_source_code"],
                properties: [
                    new OA\Property(property: "session_id", type: "string", description: "Session ID from flight search", example: "7906efba-09db..."),
                    new OA\Property(property: "fare_source_code", type: "string", description: "Fare source code for the selected flight", example: "MTY2ODE2Njg2Ml8yNjA5Mzk..."),
                    new OA\Property(property: "fare_source_code_inbound", type: "string", description: "Optional inbound fare source code for round-trips", example: "")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "تم استرجاع شروط السعر بنجاح",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Fare rules retrieved successfully."),
                        new OA\Property(
                            property: "data",
                            type: "object",
                            properties: [
                                new OA\Property(
                                    property: "fare_rules",
                                    type: "array",
                                    description: "مصفوفة شروط السعر مصنفة حسب الفئة والشركة",
                                    items: new OA\Items(
                                        properties: [
                                            new OA\Property(property: "airline", type: "string", example: "GF"),
                                            new OA\Property(property: "city_pair", type: "string", example: "RUH-BAH"),
                                            new OA\Property(property: "category", type: "string", example: "CANCELLATIONS"),
                                            new OA\Property(property: "rules", type: "string", example: "CANCELLATIONS PERMITTED BEFORE DEPARTURE WITH FEE...")
                                        ]
                                    )
                                ),
                                new OA\Property(
                                    property: "baggage_infos",
                                    type: "array",
                                    description: "مصفوفة الأوزان المسموحة لكل مقطع",
                                    items: new OA\Items(
                                        properties: [
                                            new OA\Property(property: "flight_no", type: "string", example: "GF 168"),
                                            new OA\Property(property: "departure", type: "string", example: "RUH"),
                                            new OA\Property(property: "arrival", type: "string", example: "BAH"),
                                            new OA\Property(property: "baggage", type: "string", example: "30 KG")
                                        ]
                                    )
                                ),
                                new OA\Property(property: "new_fare_source_code", type: "string", nullable: true, description: "Updated fare source code if revalidated", example: null),
                                new OA\Property(property: "raw_data", type: "object", description: "الرد الخام من المزود")
                            ]
                        )
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: "Validation failed"
            )
        ]
    )]
    public function getFareRules(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|string',
            'fare_source_code' => 'required|string',
            'fare_source_code_inbound' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->apiResponse(true, __('Validation failed.'), $validator->errors(), null, 422);
        }

        $sessionId = $request->input('session_id');
        $fareSourceCode = $request->input('fare_source_code');
        $inboundCode = $request->input('fare_source_code_inbound');

        try {
            $result = $this->traveloproService->getFareRules([
                'session_id' => $sessionId,
                'fare_source_code' => $fareSourceCode,
                'fare_source_code_inbound' => $inboundCode,
            ]);

            if (isset($result['status']) && $result['status'] === 'error') {
                return $this->apiResponse(true, $result['message'] ?? __('Failed to retrieve fare rules.'), $result['details'] ?? null, null, 200);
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
                    Log::warning('Api Flight Fare rules auto-revalidation exception: ' . $ex->getMessage());
                }
            }

            return $this->apiResponse(false, __('Fare rules retrieved successfully.'), [
                'fare_rules' => $rulesList,
                'baggage_infos' => $baggageList,
                'new_fare_source_code' => $newFareSourceCode,
                'raw_data' => $result,
            ], null, 200);

        } catch (\Exception $e) {
            Log::error('Api Flight Fare Rules Error: ' . $e->getMessage());
            return $this->apiResponse(true, $e->getMessage(), null, null, 500);
        }
    }

    #[OA\Post(
        path: "/api/flights/refund-quote",
        summary: "طلب عرض سعر استرجاع (Refund Quote)",
        operationId: "refundQuote",
        description: "الحصول على عرض سعر وقيمة المبلغ المسترد قبل تنفيذ عملية الاسترجاع. (Get a quote for refund amount).",
        tags: ["Flights"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["uniqueId", "paxDetails"],
                properties: [
                    new OA\Property(property: "uniqueId", type: "string", example: "TR123456"),
                    new OA\Property(property: "remark", type: "string", example: "Refund requested due to illness"),
                    new OA\Property(
                        property: "paxDetails",
                        type: "array",
                        items: new OA\Items(
                            required: ["type", "title", "firstName", "lastName", "eTicket"],
                            properties: [
                                new OA\Property(property: "type", type: "string", example: "ADT"),
                                new OA\Property(property: "title", type: "string", example: "Mr"),
                                new OA\Property(property: "firstName", type: "string", example: "John"),
                                new OA\Property(property: "lastName", type: "string", example: "Doe"),
                                new OA\Property(property: "eTicket", type: "string", example: "TKT123456789")
                            ]
                        )
                    )
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "تم استرجاع عرض الاسترجاع بنجاح"
            )
        ]
    )]
    public function refundQuote(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'uniqueId' => 'required|string',
            'paxDetails' => 'required|array|min:1',
            'paxDetails.*.type' => 'required|string',
            'paxDetails.*.title' => 'required|string',
            'paxDetails.*.firstName' => 'required|string',
            'paxDetails.*.lastName' => 'required|string',
            'paxDetails.*.eTicket' => 'required|string',
        ]);

        if ($validator->fails())
            return $this->apiResponse(true, __('Validation failed.'), $validator->errors(), null, 422);

        if (!$this->findOwnedFlightBooking($request->uniqueId)) {
            return $this->apiResponse(true, __('Booking not found or unauthorized.'), null, null, 403);
        }

        $result = $this->traveloproService->refundQuote($request->all());

        if (isset($result['status']) && $result['status'] === 'error') {
            return $this->apiResponse(true, $result['message'], $result['details'] ?? null, null, 500);
        }

        return $this->apiResponse(false, __('Refund quote retrieved successfully.'), $result, null, 200);
    }

    #[OA\Post(
        path: "/api/flights/refund-ticket",
        summary: "تنفيذ استرجاع التذكرة (Refund Ticket)",
        operationId: "refundTicket",
        description: "تنفيذ عملية استرجاع التذكرة فعلياً. (Process ticket refund).",
        tags: ["Flights"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["uniqueId", "paxDetails"],
                properties: [
                    new OA\Property(property: "uniqueId", type: "string", example: "TR123456"),
                    new OA\Property(property: "remark", type: "string", example: "Process refund"),
                    new OA\Property(
                        property: "paxDetails",
                        type: "array",
                        items: new OA\Items(
                            required: ["type", "title", "firstName", "lastName", "eTicket"],
                            properties: [
                                new OA\Property(property: "type", type: "string", example: "ADT"),
                                new OA\Property(property: "title", type: "string", example: "Mr"),
                                new OA\Property(property: "firstName", type: "string", example: "John"),
                                new OA\Property(property: "lastName", type: "string", example: "Doe"),
                                new OA\Property(property: "eTicket", type: "string", example: "TKT123456789")
                            ]
                        )
                    )
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "تم طلب الاسترجاع بنجاح"
            )
        ]
    )]
    public function refundTicket(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'uniqueId' => 'required|string',
            'paxDetails' => 'required|array|min:1',
        ]);

        if ($validator->fails())
            return $this->apiResponse(true, __('Validation failed.'), $validator->errors(), null, 422);

        if (!$this->findOwnedFlightBooking($request->uniqueId)) {
            return $this->apiResponse(true, __('Booking not found or unauthorized.'), null, null, 403);
        }

        $result = $this->traveloproService->refundTicket($request->all());

        if (isset($result['status']) && $result['status'] === 'error') {
            return $this->apiResponse(true, $result['message'], $result['details'] ?? null, null, 500);
        }

        return $this->apiResponse(false, __('Refund request processed successfully.'), $result, null, 200);
    }

    #[OA\Post(
        path: "/api/flights/reissue-quote",
        summary: "طلب عرض سعر تعديل (Reissue Quote)",
        operationId: "reissueQuote",
        description: "الحصول على تكلفة تعديل الحجز. (Get a quote for ticket reissue/change).",
        tags: ["Flights"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["uniqueId", "paxDetails", "OriginDestinationInfo"],
                properties: [
                    new OA\Property(property: "uniqueId", type: "string", example: "TR123456"),
                    new OA\Property(
                        property: "paxDetails",
                        type: "array",
                        items: new OA\Items(
                            required: ["type", "title", "firstName", "lastName", "eTicket"],
                            properties: [
                                new OA\Property(property: "type", type: "string", example: "ADT"),
                                new OA\Property(property: "title", type: "string", example: "Mr"),
                                new OA\Property(property: "firstName", type: "string", example: "John"),
                                new OA\Property(property: "lastName", type: "string", example: "Doe"),
                                new OA\Property(property: "eTicket", type: "string", example: "TKT123456789")
                            ]
                        )
                    ),
                    new OA\Property(
                        property: "OriginDestinationInfo",
                        type: "array",
                        items: new OA\Items(
                            properties: [
                                new OA\Property(property: "departureDate", type: "string", format: "date"),
                                new OA\Property(property: "airportOriginCode", type: "string"),
                                new OA\Property(property: "airportDestinationCode", type: "string")
                            ]
                        )
                    )
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "تم استرجاع عرض التعديل بنجاح"
            )
        ]
    )]
    public function reissueQuote(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'uniqueId' => 'required|string',
            'paxDetails' => 'required|array|min:1',
            'OriginDestinationInfo' => 'required|array|min:1'
        ]);

        if ($validator->fails())
            return $this->apiResponse(true, __('Validation failed.'), $validator->errors(), null, 422);

        if (!$this->findOwnedFlightBooking($request->uniqueId)) {
            return $this->apiResponse(true, __('Booking not found or unauthorized.'), null, null, 403);
        }

        $result = $this->traveloproService->reissueQuote($request->all());

        if (isset($result['status']) && $result['status'] === 'error') {
            return $this->apiResponse(true, $result['message'], $result['details'] ?? null, null, 500);
        }

        return $this->apiResponse(false, __('Reissue quote retrieved successfully.'), $result, null, 200);
    }

    #[OA\Post(
        path: "/api/flights/reissue-ticket",
        summary: "تنفيذ تعديل التذكرة (Reissue Ticket)",
        operationId: "reissueTicket",
        description: "تنفيذ عملية تعديل التذكرة فعلياً بناءً على العرض المختار. (Process ticket reissue).",
        tags: ["Flights"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["uniqueId", "ptrUniqueID", "PreferenceOption"],
                properties: [
                    new OA\Property(property: "uniqueId", type: "string", example: "TR123456"),
                    new OA\Property(property: "ptrUniqueID", type: "string", example: "9154"),
                    new OA\Property(property: "PreferenceOption", type: "string", example: "1"),
                    new OA\Property(property: "remark", type: "string", example: "Reissue please")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "تم طلب التعديل بنجاح"
            )
        ]
    )]
    public function reissueTicket(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'uniqueId' => 'required|string',
            'ptrUniqueID' => 'required|string',
            'PreferenceOption' => 'required',
        ]);

        if ($validator->fails())
            return $this->apiResponse(true, __('Validation failed.'), $validator->errors(), null, 422);

        if (!$this->findOwnedFlightBooking($request->uniqueId)) {
            return $this->apiResponse(true, __('Booking not found or unauthorized.'), null, null, 403);
        }

        $result = $this->traveloproService->reissueTicket($request->all());

        if (isset($result['status']) && $result['status'] === 'error') {
            return $this->apiResponse(true, $result['message'], $result['details'] ?? null, null, 500);
        }

        return $this->apiResponse(false, __('Reissue request processed successfully.'), $result, null, 200);
    }

    #[OA\Post(
        path: "/api/flights/void-quote",
        summary: "طلب عرض تكلفة الإلغاء (Void Quote)",
        operationId: "voidQuote",
        description: "الحصول على تكلفة إلغاء التذكرة (Void) قبل تنفيذها. (Get void ticket quote).",
        tags: ["Flights"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["uniqueId", "paxDetails"],
                properties: [
                    new OA\Property(property: "uniqueId", type: "string", example: "TR123456"),
                    new OA\Property(
                        property: "paxDetails",
                        type: "array",
                        items: new OA\Items(
                            required: ["type", "title", "firstName", "lastName", "eTicket"],
                            properties: [
                                new OA\Property(property: "type", type: "string", example: "ADT"),
                                new OA\Property(property: "title", type: "string", example: "Mr"),
                                new OA\Property(property: "firstName", type: "string", example: "John"),
                                new OA\Property(property: "lastName", type: "string", example: "Doe"),
                                new OA\Property(property: "eTicket", type: "string", example: "TKT123456789")
                            ]
                        )
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "تم استرجاع عرض الإلغاء بنجاح"
            )
        ]
    )]
    public function voidQuote(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'uniqueId' => 'required|string',
            'paxDetails' => 'required|array|min:1',
        ]);

        if ($validator->fails())
            return $this->apiResponse(true, __('Validation failed.'), $validator->errors(), null, 422);

        if (!$this->findOwnedFlightBooking($request->uniqueId)) {
            return $this->apiResponse(true, __('Booking not found or unauthorized.'), null, null, 403);
        }

        $result = $this->traveloproService->voidQuote($request->all());

        if (isset($result['status']) && $result['status'] === 'error') {
            return $this->apiResponse(true, $result['message'], $result['details'] ?? null, null, 500);
        }

        return $this->apiResponse(false, __('Void quote retrieved successfully.'), $result, null, 200);
    }

    #[OA\Post(
        path: "/api/flights/void-ticket",
        summary: "تنفيذ إلغاء التذكرة (Void Ticket)",
        operationId: "voidTicket",
        description: "إلغاء التذكرة (Void) في نفس يوم الإصدار. (Void ticket within same day).",
        tags: ["Flights"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["uniqueId", "paxDetails"],
                properties: [
                    new OA\Property(property: "uniqueId", type: "string", example: "TR123456"),
                    new OA\Property(property: "remark", type: "string", example: "Voiding ticket"),
                    new OA\Property(
                        property: "paxDetails",
                        type: "array",
                        items: new OA\Items(
                            required: ["type", "title", "firstName", "lastName", "eTicket"],
                            properties: [
                                new OA\Property(property: "type", type: "string", example: "ADT"),
                                new OA\Property(property: "title", type: "string", example: "Mr"),
                                new OA\Property(property: "firstName", type: "string", example: "John"),
                                new OA\Property(property: "lastName", type: "string", example: "Doe"),
                                new OA\Property(property: "eTicket", type: "string", example: "TKT123456789")
                            ]
                        )
                    )
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "تم طلب الإلغاء بنجاح"
            )
        ]
    )]
    public function voidTicket(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'uniqueId' => 'required|string',
            'paxDetails' => 'required|array|min:1',
        ]);

        if ($validator->fails())
            return $this->apiResponse(true, __('Validation failed.'), $validator->errors(), null, 422);

        if (!$this->findOwnedFlightBooking($request->uniqueId)) {
            return $this->apiResponse(true, __('Booking not found or unauthorized.'), null, null, 403);
        }

        $result = $this->traveloproService->voidTicket($request->all());

        if (isset($result['status']) && $result['status'] === 'error') {
            return $this->apiResponse(true, $result['message'], $result['details'] ?? null, null, 500);
        }

        return $this->apiResponse(false, __('Void request processed successfully.'), $result, null, 200);
    }

    #[OA\Post(
        path: "/api/flights/post-ticket-status",
        summary: "حالة طلب ما بعد التذكرة (Post-ticket status)",
        operationId: "searchPostTicketStatus",
        description: "الاستعلام عن حالة طلبات الاسترجاع، الإلغاء، أو التعديل. (Check status of Refund/Void/Reissue requests).",
        tags: ["Flights"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["uniqueId", "ptrUniqueID"],
                properties: [
                    new OA\Property(property: "uniqueId", type: "string", example: "TR123456"),
                    new OA\Property(property: "ptrUniqueID", type: "string", example: "9154")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "تم استرجاع حالة الطلب بنجاح"
            )
        ]
    )]
    public function searchPostTicketStatus(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'uniqueId' => 'required|string',
            'ptrUniqueID' => 'required|string'
        ]);

        if ($validator->fails())
            return $this->apiResponse(true, __('Validation failed.'), $validator->errors(), null, 422);

        if (!$this->findOwnedFlightBooking($request->uniqueId)) {
            return $this->apiResponse(true, __('Booking not found or unauthorized.'), null, null, 403);
        }

        $result = $this->traveloproService->searchPostTicketStatus($request->all());

        if (isset($result['status']) && $result['status'] === 'error') {
            return $this->apiResponse(true, $result['message'], $result['details'] ?? null, null, 500);
        }

        return $this->apiResponse(false, __('Status retrieved successfully.'), $result, null, 200);
    }

    /**
     * Get post-ticket booking status (polling endpoint for P2 implementation).
     */
    public function getPostTicketStatus(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'UniqueID' => 'required|string',
        ]);

        if ($validator->fails())
            return $this->apiResponse(true, __('Validation failed.'), $validator->errors(), null, 422);

        if (!$this->findOwnedFlightBooking($request->UniqueID)) {
            return $this->apiResponse(true, __('Booking not found or unauthorized.'), null, null, 403);
        }

        $result = $this->traveloproService->getPostTicketStatus($request->all());

        if (isset($result['status']) && $result['status'] === 'error') {
            return $this->apiResponse(true, $result['message'], null, null, 500);
        }

        return $this->apiResponse(false, __('Post-ticket status retrieved.'), $result, null, 200);
    }

}
