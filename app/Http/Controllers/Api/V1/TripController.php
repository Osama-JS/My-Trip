<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponseTrait;
use App\Models\Trip;
use App\Models\TripBooking;
use App\Models\Favorite;
use App\Models\Notification;
use App\Models\BookingPassenger;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;

class TripController extends Controller
{
   use ApiResponseTrait;
    /**
     * Get list of trips with filters.
     */
    #[OA\Get(
        path: "/api/v1/trips",
        summary: "Get trips list",
        operationId: "getTrips",
        description: "Retrieve a list of active trips with optional filters.",
        tags: ["Trips"],
        parameters: [
            new OA\Parameter(
                name: "Accept-Language",
                in: "header",
                description: "The language of the response (ar, en)",
                required: false,
                schema: new OA\Schema(type: "string", default: "en", enum: ["en", "ar"])
            ),
            new OA\Parameter(
                name: "search",
                in: "query",
                description: "Search by trip title",
                required: false,
                schema: new OA\Schema(type: "string")
            ),
            new OA\Parameter(
                name: "destination_id",
                in: "query",
                description: "Filter by city or country ID",
                required: false,
                schema: new OA\Schema(type: "integer")
            ),
            new OA\Parameter(
                name: "price_min",
                in: "query",
                description: "Minimum price",
                required: false,
                schema: new OA\Schema(type: "number")
            ),
            new OA\Parameter(
                name: "price_max",
                in: "query",
                description: "Maximum price",
                required: false,
                schema: new OA\Schema(type: "number")
            ),
            new OA\Parameter(
                name: "category_id",
                in: "query",
                description: "Filter by category ID",
                required: false,
                schema: new OA\Schema(type: "integer")
            ),
            new OA\Parameter(
                name: "page",
                in: "query",
                description: "Page number",
                required: false,
                schema: new OA\Schema(type: "integer", default: 1)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Trips retrieved successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Trips retrieved successfully"),
                        new OA\Property(property: "data", type: "array", items: new OA\Items(
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "title", type: "string", example: "Amazing Paris"),
                                new OA\Property(property: "price", type: "number", example: 1500.00),
                                new OA\Property(property: "tickets", type: "integer", example: 10),
                                new OA\Property(property: "image", type: "string", example: "http://example.com/trips/1.jpg"),
                                new OA\Property(property: "to_country", type: "string", example: "France"),
                                new OA\Property(property: "is_favorite", type: "boolean", example: false),
                                new OA\Property(property: "is_featured", type: "boolean", example: true),
                                new OA\Property(property: "base_capacity", type: "integer", example: 2),
                                new OA\Property(property: "extra_passenger_price", type: "number", example: 100.00),
                            ]
                        )),
                        new OA\Property(property: "pagination", type: "object", properties: [
                            new OA\Property(property: "pageNumber", type: "integer", example: 1),
                            new OA\Property(property: "pageSize", type: "integer", example: 10),
                            new OA\Property(property: "count", type: "integer", example: 50),
                            new OA\Property(property: "totalPages", type: "integer", example: 5),
                            new OA\Property(property: "hasNextPage", type: "boolean", example: true),
                            new OA\Property(property: "hasPreviousPage", type: "boolean", example: false),
                            new OA\Property(property: "nextPage", type: "string", example: "http://example.com/api/v1/trips?page=2"),
                            new OA\Property(property: "previousPage", type: "string", example: null),
                        ])
                    ]
                )
            )
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $query = Trip::query()->active();

        if ($request->has('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('title_ar', 'like', "%$search%")
                ->orWhere('title_en', 'like', "%$search%");
            });
        }

        if ($request->has('destination_ids') || $request->has('destination_id')) {
            $ids = $request->input('destination_ids');
            if (empty($ids)) {
                $ids = [$request->input('destination_id')];
            }
            if (is_string($ids)) {
                $ids = explode(',', $ids);
            }
            
            $query->where(function($q) use ($ids) {
                $q->whereIn('to_city_id', $ids)
                  ->orWhereIn('to_country_id', $ids);
            });
        }

        if ($request->has('price_min')) {
            $query->where('price', '>=', $request->price_min);
        }

        if ($request->has('price_max')) {
            $query->where('price', '<=', $request->price_max);
        }

        if ($request->has('category_id')) {
            $query->whereHas('categories', function($q) use ($request) {
                $q->where('trip_categories.id', $request->category_id);
            });
        }

        $trips = $query->with(['images', 'toCountry', 'toCity', 'categories'])
            ->active()
            ->latest()
            ->paginate($request->per_page ?? 10);

        // Get user favorites if logged in
        $userFavoriteIds = [];
        $user = Auth::guard('sanctum')->user();
        if ($user) {
            $userFavoriteIds = Favorite::where('user_id', $user->id)->pluck('trip_id')->toArray();
        }

        // Transform data
        $transformedData = $trips->getCollection()->map(function ($trip) use ($userFavoriteIds) {
            return [
                'id' => $trip->id,
                'title' => app()->getLocale() == 'ar' ? $trip->title_ar : $trip->title_en,
                'description' => app()->getLocale() == 'ar' ? $trip->description_ar : $trip->description_en,
                'price' => $trip->price,
                'price_before_discount' => $trip->price_before_discount,
                'duration' => $trip->duration,
                'tickets' => $trip->tickets,
                'image' => $trip->image_url,
                'images' => $trip->images->values()->map(function ($img) {
                    return asset('storage/' . $img->image_path);
                })->values()->all(),
                'to_country' => $trip->toCountry ? $trip->toCountry->name : null,
                'to_city' => $trip->toCity ? $trip->toCity->name : null,
                'is_active' => $trip->active,
                'expiry_date' => $trip->expiry_date,
                'is_favorite' => in_array($trip->id, $userFavoriteIds),
                'is_featured' => (bool)$trip->is_featured,
                'base_capacity' => $trip->base_capacity ?? 2,
                'extra_passenger_price' => $trip->extra_passenger_price ?? 0,
                'categories' => $trip->categories->map(function ($cat) {
                    return [
                        'id' => $cat->id,
                        'name' => $cat->name_attribute,
                    ];
                }),
            ];
        });

        $trips->setCollection($transformedData);

        return $this->apiResponse(false, __('Trips retrieved successfully'), $trips);
    }

    /**
     * Get trip details.
     */
    #[OA\Get(
        path: "/api/v1/trips/{id}",
        summary: "Get trip details",
        operationId: "getTouristTripDetails",
        description: "Retrieve full details of a specific trip including itineraries.",
        tags: ["Trips"],
        parameters: [
            new OA\Parameter(
                name: "Accept-Language",
                in: "header",
                description: "The language of the response (ar, en)",
                required: false,
                schema: new OA\Schema(type: "string", default: "en", enum: ["en", "ar"])
            ),
            new OA\Parameter(
                name: "id",
                in: "path",
                description: "Trip ID",
                required: true,
                schema: new OA\Schema(type: "integer")
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Trip details retrieved successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Trip details retrieved successfully"),
                        new OA\Property(property: "data", type: "object", properties: [
                            new OA\Property(property: "id", type: "integer", example: 1),
                            new OA\Property(property: "title", type: "string", example: "Amazing Paris"),
                            new OA\Property(property: "duration", type: "string", example: "3 Days"),
                            new OA\Property(property: "tickets_available", type: "integer", example: 10),
                            new OA\Property(property: "expiry_date", type: "string", format: "date", example: "2024-12-31"),
                            new OA\Property(property: "company", type: "object", properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "name", type: "string", example: "Wjhtak Tourism"),
                                new OA\Property(property: "logo", type: "string", example: "http://example.com/logo.png"),
                            ]),
                            new OA\Property(property: "location", type: "object", properties: [
                                new OA\Property(property: "country", type: "string", example: "France"),
                                new OA\Property(property: "city", type: "string", example: "Paris"),
                            ]),
                            new OA\Property(property: "base_capacity", type: "integer", example: 2),
                            new OA\Property(property: "extra_passenger_price", type: "number", example: 100.00),
                            new OA\Property(property: "images", type: "array", items: new OA\Items(type: "string")),
                            new OA\Property(property: "itineraries", type: "array", items: new OA\Items(
                                properties: [
                                    new OA\Property(property: "day", type: "integer", example: 1),
                                    new OA\Property(property: "title", type: "string", example: "Arrival"),
                                    new OA\Property(property: "description", type: "string", example: "Arrive at airport..."),
                                ]
                            )),
                            new OA\Property(property: "is_favorite", type: "boolean", example: false),
                        ])
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: "Trip not found"
            )
        ]
    )]
    public function show($id): JsonResponse
    {
        $trip = Trip::with(['images', 'toCountry', 'toCity', 'itineraries', 'company', 'categories', 'packages.prices', 'seasons', 'addons'])
            ->active()
            ->find($id);

        if (!$trip) {
            return $this->apiResponse(true, __('Trip not found or expired'), null, null, 404);
        }

        $data = [
            'id' => $trip->id,
            'title' => app()->getLocale() == 'ar' ? $trip->title_ar : $trip->title_en,
            'description' => app()->getLocale() == 'ar' ? $trip->description_ar : $trip->description_en,
            'price' => $trip->price,
            'price_before_discount' => $trip->price_before_discount,
            'duration' => $trip->duration,
            'tickets_available' => $trip->tickets,
            'expiry_date' => $trip->expiry_date,
            'company' => $trip->company ? [
                'id' => $trip->company->id,
                'name' => $trip->company->name,
                'logo' => $trip->company->logo_url,
            ] : null,
            'location' => [
                'country' => $trip->toCountry ? $trip->toCountry->name : null,
                'city' => $trip->toCity ? $trip->toCity->name : null,
            ],
            'base_capacity' => $trip->base_capacity ?? 2,
            'extra_passenger_price' => $trip->extra_passenger_price ?? 0,
            'images' => $trip->images->values()->map(function ($img) {
                return asset('storage/' . $img->image_path);
            }),
            'itineraries' => $trip->itineraries->sortBy('sort_order')->values()->map(function ($itinerary) {
                return [
                    'day' => $itinerary->day_number,
                    'title' => $itinerary->title,
                    'description' => $itinerary->description,
                ];
            }),
            'categories' => $trip->categories->values()->map(function ($cat) {
                return [
                    'id' => $cat->id,
                    'name' => $cat->name_attribute,
                ];
            }),
            'packages' => $trip->packages->values()->map(function ($pkg) {
                return [
                    'id' => $pkg->id,
                    'name' => app()->getLocale() == 'ar' ? $pkg->name_ar : $pkg->name_en,
                    'tier' => $pkg->tier,
                    'hotel_name' => $pkg->hotel_name,
                    'hotel_stars' => $pkg->hotel_stars,
                    'prices' => $pkg->prices->values()->map(function ($price) {
                        return [
                            'id' => $price->id,
                            'season_id' => $price->season_id,
                            'occupancy_type' => $price->occupancy_type,
                            'price' => $price->price,
                        ];
                    }),
                ];
            }),
            'seasons' => $trip->seasons->values()->map(function ($season) {
                return [
                    'id' => $season->id,
                    'name' => app()->getLocale() == 'ar' ? $season->name_ar : $season->name_en,
                    'start_date' => $season->start_date,
                    'end_date' => $season->end_date,
                ];
            }),
            'addons' => $trip->addons->values()->map(function ($addon) {
                return [
                    'id' => $addon->id,
                    'name' => app()->getLocale() == 'ar' ? $addon->name_ar : $addon->name_en,
                    'extra_cost' => $addon->extra_cost,
                    'pricing_type' => $addon->pricing_type,
                ];
            }),
            'includes' => $trip->includes,
            'excludes' => $trip->excludes,
            'children_policy' => $trip->children_policy,
            'is_favorite' => Auth::guard('sanctum')->check() && Favorite::where('user_id', Auth::guard('sanctum')->id())->where('trip_id', $trip->id)->exists(),
        ];

        return $this->apiResponse(false, __('Trip details retrieved successfully'), $data);
    }

    /**
     * Book a trip.
     */
    #[OA\Post(
        path: "/api/v1/trips/book",
        summary: "Book a trip",
        operationId: "bookTrip",
        description: "Book tickets for a specific trip. Requires authentication.",
        tags: ["Trips"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "Accept-Language",
                in: "header",
                description: "The language of the response (ar, en)",
                required: false,
                schema: new OA\Schema(type: "string", default: "en", enum: ["en", "ar"])
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["trip_id", "tickets_count"],
                properties: [
                    new OA\Property(property: "trip_id", type: "integer", example: 1),
                    new OA\Property(property: "tickets_count", type: "integer", example: 2),
                    new OA\Property(property: "notes", type: "string", example: "Allergic to peanuts"),
                    new OA\Property(
                        property: "passengers",
                        type: "array",
                        items: new OA\Items(
                            properties: [
                                new OA\Property(property: "name", type: "string", example: "John Doe"),
                                new OA\Property(property: "phone", type: "string", example: "+123456789"),
                                new OA\Property(property: "passport_number", type: "string", example: "A1234567"),
                                new OA\Property(property: "passport_expiry", type: "string", format: "date", example: "2030-12-31"),
                                new OA\Property(property: "nationality", type: "string", example: "USA"),
                                new OA\Property(property: "passport_image", type: "string", format: "binary", description: "Optional passport image upload"),
                            ]
                        )
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Booking successful",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Booking created successfully"),
                        new OA\Property(property: "data", type: "object")
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 422, description: "Validation Error or Not enough tickets")
        ]
    )]
    public function book(Request $request): JsonResponse
    {
        $ticketsRuleCount = max(1, (int) $request->input('tickets_count', 1));

        $validator = Validator::make($request->all(), [
            'trip_id' => 'required|exists:trips,id',
            'package_id' => 'nullable|exists:trip_packages,id',
            'season_id' => 'nullable|exists:trip_seasons,id',
            'occupancy_type' => 'nullable|in:single,double,triple,quadruple,quintuple',
            'addons' => 'nullable|array',
            'tickets_count' => 'required|integer|min:1|max:50',
            'notes' => 'nullable|string|max:500',
            'passengers' => 'required|array|min:' . $ticketsRuleCount . '|max:' . $ticketsRuleCount,
            'passengers.*.name' => 'required|string|max:255',
            'passengers.*.phone' => 'nullable|string|max:20',
            'passengers.*.passport_number' => 'nullable|string|max:50',
            'passengers.*.passport_expiry' => 'nullable|date',
            'passengers.*.nationality' => 'nullable|string|max:100',
            'passengers.*.passport_image' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        if ($validator->fails()) {
            return $this->apiResponse(true, __('Validation failed'), $validator->errors(), null, 422);
        }

        $trip = Trip::active()->find($request->trip_id);

        if (!$trip) {
            return $this->apiResponse(true, __('Trip not found or expired'), null, null, 404);
        }

        if ($trip->tickets < $request->tickets_count) {
             return $this->apiResponse(true, __('Not enough tickets available. Only :count left.', ['count' => $trip->tickets]), null, null, 422);
        }

        $user = Auth::guard('sanctum')->user();
        if (!$user) {
             return $this->apiResponse(true, __('Unauthenticated'), null, null, 401);
        }

        try {
            DB::beginTransaction();

            // Calculate dynamic price
            $passengersCount = count($request->passengers);
            $unitPrice = $trip->price;

            if ($request->filled('package_id')) {
                $pkgExists = \App\Models\TripPackage::where('id', $request->package_id)
                    ->where('trip_id', $trip->id)
                    ->exists();
                if (!$pkgExists) {
                    DB::rollBack();
                    return $this->apiResponse(true, __('Selected package does not belong to this trip.'), null, null, 422);
                }
            }

            if ($request->filled('season_id')) {
                $seasonExists = \App\Models\TripSeason::where('id', $request->season_id)
                    ->where('trip_id', $trip->id)
                    ->exists();
                if (!$seasonExists) {
                    DB::rollBack();
                    return $this->apiResponse(true, __('Selected season does not belong to this trip.'), null, null, 422);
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

            $addonsSnapshot = [];
            $addonsCostTotal = 0;
            if ($request->has('addons') && is_array($request->addons)) {
                $addonIds = [];
                $isLegacy = false;

                // Determine if legacy format (array of IDs) or new format (array of objects)
                if (count($request->addons) > 0) {
                    if (is_array($request->addons[0])) {
                        $addonIds = array_values(array_unique(array_map('intval', array_column($request->addons, 'id'))));
                    } else {
                        $addonIds = array_values(array_unique(array_map('intval', $request->addons)));
                        $isLegacy = true;
                    }
                }

                if (!empty($addonIds)) {
                    $selectedAddons = \App\Models\TripAddon::where('trip_id', $trip->id)
                        ->whereIn('id', $addonIds)
                        ->get();

                    if ($selectedAddons->count() !== count($addonIds)) {
                        DB::rollBack();
                        return $this->apiResponse(true, __('One or more selected add-ons do not belong to this trip.'), null, null, 422);
                    }

                    foreach ($selectedAddons as $addon) {
                        $qty = 1;
                        if (!$isLegacy) {
                            foreach ($request->addons as $reqAddon) {
                                if (isset($reqAddon['id']) && (int) $reqAddon['id'] === (int) $addon->id) {
                                    // Strictly enforce positive quantity >= 1 (prevents negative quantity price manipulation)
                                    $qty = max(1, (int) ($reqAddon['quantity'] ?? 1));
                                    break;
                                }
                            }
                        } else {
                            // Legacy fallback
                            $qty = $passengersCount;
                            if ($addon->pricing_type === 'fixed_per_booking') {
                                $qty = 1;
                            }
                        }

                        $totalCostForThisAddon = max(0, (float) $addon->extra_cost) * $qty;
                        $addonsCostTotal += $totalCostForThisAddon;
                        $addonsSnapshot[] = [
                            'id'       => $addon->id,
                            'name'     => $addon->name,
                            'price'    => $addon->extra_cost,
                            'quantity' => $qty,
                            'total'    => $totalCostForThisAddon,
                        ];
                    }
                }
            }

            $baseCapacity = (int) ($trip->base_capacity ?? 1);
            $extraPassengerPrice = (float) ($trip->extra_passenger_price ?? 0);

            if (!$request->package_id && $baseCapacity > 0) {
                if ($passengersCount > $baseCapacity && $extraPassengerPrice > 0) {
                    $extraPassengers = $passengersCount - $baseCapacity;
                    $totalPrice = $trip->price + ($extraPassengerPrice * $extraPassengers) + $addonsCostTotal;
                } else {
                    $totalPrice = $trip->price + $addonsCostTotal;
                }
            } else {
                $totalPrice = ($unitPrice * $passengersCount) + $addonsCostTotal;
            }

            // ALWAYS resolve real Sitata quote server-side when requested (never trust client-supplied insurance_amount)
            $includeInsurance = ($request->get('include_insurance') == '1' || $request->boolean('include_insurance'));
            $insuranceAmount = 0.0;
            $insuranceQuoteId = null;
            if ($includeInsurance) {
                try {
                    $insuranceService = app(\App\Services\SitataInsuranceService::class);
                    $trip->loadMissing(['fromCountry', 'toCountry']);
                    $bookingDateCarbon = \Carbon\Carbon::parse($request->booking_date ?? $trip->expiry_date ?? now()->addDay());
                    $paxDobs = array_values(array_filter(array_map(fn($p) => $p['dob'] ?? null, $request->input('passengers', []))));
                    $resolvedQuote = $insuranceService->resolveQuoteForBooking([
                        'origin_country'      => $trip->fromCountry?->iso ?: 'SA',
                        'destination_country' => $trip->toCountry?->iso ?: ($trip->toCountry?->name_en ?: null),
                        'departure_date'      => $bookingDateCarbon->format('Y-m-d'),
                        'return_date'         => $bookingDateCarbon->copy()->addDays($trip->duration_days ?: 7)->format('Y-m-d'),
                        'trip_cost'           => $totalPrice,
                        'passengers_count'    => max(1, $passengersCount),
                        'passengers_dobs'     => $paxDobs,
                        'booking_type'        => 'trip',
                        'currency'            => 'SAR',
                        'user_id'             => $user->id,
                    ], $request->filled('insurance_quote_id') ? (int) $request->input('insurance_quote_id') : null);
                    $insuranceAmount = max(0.0, floatval($resolvedQuote->selling_price));
                    $insuranceQuoteId = $resolvedQuote->id;
                } catch (\Throwable $e) {
                    Log::warning('API Trip insurance server pricing failed: ' . $e->getMessage());
                    return $this->apiResponse(true, __('Unable to verify travel insurance price with Sitata. Please try again or continue without insurance.'), null, null, 422);
                }
            }
            $totalPrice += $insuranceAmount;

            $booking = TripBooking::create([
                'user_id' => $user->id,
                'trip_id' => $trip->id,
                'package_id' => $request->package_id,
                'season_id' => $request->season_id,
                'occupancy' => $request->occupancy_type,
                'tickets_count' => $passengersCount,
                'total_price' => $totalPrice,
                'insurance_quote_id' => $insuranceQuoteId,
                'insurance_amount' => $insuranceAmount,
                'status' => 'pending',
                'booking_state' => TripBooking::STATE_AWAITING_PAYMENT,
                'notes' => $request->notes,
                'addons' => $addonsSnapshot,
                'booking_date' => now(),
            ]);

            // Save passengers (passports stored privately on 'local' disk)
            foreach ($request->passengers as $index => $passengerData) {
                $passportImagePath = null;
                if ($request->hasFile("passengers.{$index}.passport_image")) {
                    $file = $request->file("passengers.{$index}.passport_image");
                    $passportImagePath = $file->store('passports', 'local');
                }

                $booking->passengers()->create([
                    'name' => $passengerData['name'] ?? '',
                    'phone' => $passengerData['phone'] ?? null,
                    'nationality' => $passengerData['nationality'] ?? null,
                    'passport_number' => $passengerData['passport_number'] ?? null,
                    'passport_expiry' => $passengerData['passport_expiry'] ?? null,
                    'passport_image' => $passportImagePath,
                    'first_name' => isset($passengerData['name']) ? explode(' ', $passengerData['name'])[0] : '',
                    'last_name' => isset($passengerData['name']) && count(explode(' ', $passengerData['name'])) > 1 ? explode(' ', $passengerData['name'])[1] : '',
                    'title' => 'Mr',
                ]);
            }

            // Add history
            \App\Models\BookingHistory::create([
                'trip_booking_id' => $booking->id,
                'user_id' => $user->id,
                'action' => 'booking_created',
                'description' => __('Customer created a new booking.'),
                'new_state' => TripBooking::STATE_AWAITING_PAYMENT,
            ]);

            DB::commit();

            $payment_info = [
                'booking_id' => $booking->id,
                'amount' => $totalPrice,
                'currency' => 'SAR',
                'methods' => \App\Helpers\PaymentHelper::getAvailableMethods($booking->id, 'trip')
            ];

            return $this->apiResponse(false, __('Booking created successfully'), [
                'booking' => $booking->load('passengers'),
                'payment_info' => $payment_info
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Trip Booking Error: ' . $e->getMessage());
            return $this->apiResponse(true, __('An error occurred while creating the booking'), null, null, 500);
        }
    }

    /**
     * Get current user bookings.
     */
    #[OA\Get(
        path: "/api/v1/my-bookings",
        summary: "Get my bookings",
        operationId: "getMyBookings",
        description: "Retrieve a list of bookings for the authenticated user.",
        tags: ["Trips"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "Accept-Language",
                in: "header",
                description: "The language of the response (ar, en)",
                required: false,
                schema: new OA\Schema(type: "string", default: "en", enum: ["en", "ar"])
            ),
            new OA\Parameter(
                name: "page",
                in: "query",
                description: "Page number",
                required: false,
                schema: new OA\Schema(type: "integer", default: 1)
            ),
            new OA\Parameter(
                name: "per_page",
                in: "query",
                description: "Number of items per page",
                required: false,
                schema: new OA\Schema(type: "integer", default: 10)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Bookings retrieved successful",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Bookings retrieved successful"),
                        new OA\Property(property: "data", type: "array", items: new OA\Items(
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 101),
                                new OA\Property(property: "trip_id", type: "integer", example: 1),
                                new OA\Property(property: "tickets_count", type: "integer", example: 2),
                                new OA\Property(property: "total_price", type: "number", example: 3000.00),
                                new OA\Property(property: "status", type: "string", example: "pending"),
                                new OA\Property(property: "booking_date", type: "string", format: "date-time", example: "2024-05-20 10:00:00"),
                                new OA\Property(property: "trip", type: "object", properties: [
                                    new OA\Property(property: "id", type: "integer", example: 1),
                                    new OA\Property(property: "title", type: "string", example: "Amazing Paris"),
                                    new OA\Property(property: "image", type: "string", example: "http://example.com/trips/1.jpg"),
                                ])
                            ]
                        )),
                        new OA\Property(property: "pagination", type: "object", properties: [
                            new OA\Property(property: "pageNumber", type: "integer", example: 1),
                            new OA\Property(property: "pageSize", type: "integer", example: 10),
                            new OA\Property(property: "count", type: "integer", example: 50),
                            new OA\Property(property: "totalPages", type: "integer", example: 5),
                            new OA\Property(property: "hasNextPage", type: "boolean", example: true),
                            new OA\Property(property: "hasPreviousPage", type: "boolean", example: false),
                            new OA\Property(property: "nextPage", type: "string", example: "http://example.com/api/v1/my-bookings?page=2"),
                            new OA\Property(property: "previousPage", type: "string", example: null),
                        ])
                    ]
                )
            )
        ]
    )]
    public function myBookings(Request $request): JsonResponse
    {
        $user = Auth::guard('sanctum')->user();
        if (!$user) {
            return $this->apiResponse(true, __('Unauthenticated'), null, null, 401);
        }

        $bookings = TripBooking::with(['trip.toCountry', 'trip.toCity'])
            ->where('user_id', $user->id)
            ->latest()
            ->paginate($request->per_page ?? 10);

        // Transform results
        $transformed = $bookings->getCollection()->map(function($booking) {
            $trip = $booking->trip;
            return [
                'id' => $booking->id,
                'trip_id' => $booking->trip_id,
                'tickets_count' => $booking->tickets_count,
                'total_price' => $booking->total_price,
                'booking_state' => $booking->booking_state,
                'booking_date' => $booking->booking_date,
                'trip' => [
                    'id' => $trip->id,
                    'title' => app()->getLocale() == 'ar' ? $trip->title_ar : $trip->title_en,
                    'image' => $trip->image_url,
                'images' => $trip->images->values()->map(function ($img) {
                    return asset('storage/' . $img->image_path);
                })->values()->all(),
                    'location' => [
                        'country' => $trip->toCountry ? $trip->toCountry->name : null,
                        'city' => $trip->toCity ? $trip->toCity->name : null,
                    ],
                ]
            ];
        });

        $bookings->setCollection($transformed);

        return $this->apiResponse(false, __('Bookings retrieved successful'), $bookings);
    }

    /**
     * Get details for a specific trip booking.
     */
    #[OA\Get(
        path: "/api/v1/bookings/{id}",
        summary: "Get booking details",
        operationId: "getBookingDetails",
        description: "Retrieve complete details for a specific booking. Requires authentication.",
        tags: ["Trips"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "Accept-Language",
                in: "header",
                description: "The language of the response (ar, en)",
                required: false,
                schema: new OA\Schema(type: "string", default: "en", enum: ["en", "ar"])
            ),
            new OA\Parameter(
                name: "id",
                in: "path",
                description: "Booking ID",
                required: true,
                schema: new OA\Schema(type: "integer")
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: "Booking details"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 404, description: "Booking not found"),
        ]
    )]
    public function bookingDetails($id): JsonResponse
    {
        $user = Auth::guard('sanctum')->user();
        if (!$user) {
            return $this->apiResponse(true, __('Unauthenticated'), null, null, 401);
        }

        $booking = TripBooking::with(['trip.toCountry', 'trip.toCity', 'trip.images', 'passengers', 'package', 'season', 'insurancePolicy'])
            ->where('user_id', $user->id)
            ->find($id);

        if (!$booking) {
            return $this->apiResponse(true, __('Booking not found'), null, null, 404);
        }

        $trip = $booking->trip;

        $payment_info = null;
        if ($booking->booking_state === TripBooking::STATE_AWAITING_PAYMENT || $booking->status === 'pending') {
            $payment_info = [
                'booking_id' => $booking->id,
                'amount' => $booking->total_price,
                'currency' => 'SAR',
                'methods' => \App\Helpers\PaymentHelper::getAvailableMethods($booking->id, 'trip')
            ];
        }

        $policy = $booking->insurancePolicy;
        $insuranceData = [
            'has_insurance' => (($booking->insurance_amount ?? 0) > 0 || $policy != null),
            'amount' => $booking->insurance_amount ?? 0,
            'policy_number' => $policy?->policy_number,
            'certificate_number' => $policy?->certificate_number,
            'certificate_url' => $policy?->pdf_path ? asset('storage/' . $policy->pdf_path) : ($policy?->pdf_url ?? null),
            'status' => $policy?->status ?? (($booking->insurance_amount ?? 0) > 0 ? 'active' : 'none'),
        ];

        $data = [
            'id' => $booking->id,
            'trip_id' => $booking->trip_id,
            'tickets_count' => $booking->tickets_count,
            'total_price' => $booking->total_price,
            'insurance_amount' => $booking->insurance_amount ?? 0,
            'insurance' => $insuranceData,
            'booking_state' => $booking->booking_state,
            'status' => $booking->status,
            'booking_date' => $booking->booking_date,
            'addons' => $booking->addons,
            'occupancy' => $booking->occupancy,
            'notes' => $booking->notes,
            'trip' => [
                'id' => $trip->id,
                'title' => app()->getLocale() == 'ar' ? $trip->title_ar : $trip->title_en,
                'image' => $trip->image_url,
                'images' => $trip->images->values()->map(function ($img) {
                    return asset('storage/' . $img->image_path);
                })->values()->all(),
                'location' => [
                    'country' => $trip->toCountry ? $trip->toCountry->name : null,
                    'city' => $trip->toCity ? $trip->toCity->name : null,
                ],
            ],
            'package' => $booking->package ? [
                'id' => $booking->package->id,
                'name' => $booking->package->name,
                'tier' => $booking->package->tier,
                'hotel_name' => $booking->package->hotel_name,
                'hotel_stars' => $booking->package->hotel_stars,
            ] : null,
            'season' => $booking->season ? [
                'id' => $booking->season->id,
                'name' => $booking->season->name,
                'start_date' => $booking->season->start_date,
                'end_date' => $booking->season->end_date,
            ] : null,
            'passengers' => $booking->passengers->map(function($p) {
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'passport_number' => $p->passport_number,
                ];
            }),
            'payment_info' => $payment_info,
        ];

        return $this->apiResponse(false, __('Booking retrieved successfully'), $data);
    }

    /**
     * Toggle trip favorite state.
     */
    #[OA\Post(
        path: "/api/v1/trips/{id}/favorite",
        summary: "Toggle favorite",
        operationId: "toggleFavorite",
        description: "Add or remove a trip from user favorites. Requires authentication.",
        tags: ["Trips"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "Accept-Language",
                in: "header",
                description: "The language of the response (ar, en)",
                required: false,
                schema: new OA\Schema(type: "string", default: "en", enum: ["en", "ar"])
            ),
            new OA\Parameter(
                name: "id",
                in: "path",
                description: "Trip ID",
                required: true,
                schema: new OA\Schema(type: "integer")
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Operation successful",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Trip added to favorites"),
                        new OA\Property(property: "data", type: "object", properties: [
                            new OA\Property(property: "is_favorite", type: "boolean", example: true)
                        ])
                    ]
                )
            )
        ]
    )]
    public function toggleFavorite($id): JsonResponse
    {
        $user = Auth::guard('sanctum')->user();
        if (!$user) {
            return $this->apiResponse(true, 'Unauthenticated', null, null, 401);
        }

        $trip = Trip::find($id);
        if (!$trip) {
            return $this->apiResponse(true, __('Trip not found'), null, null, 404);
        }

        $favorite = Favorite::where('user_id', $user->id)->where('trip_id', $id)->first();

        if ($favorite) {
            $favorite->delete();
            return $this->apiResponse(false, __('Trip removed from favorites'), ['is_favorite' => false]);
        } else {
            Favorite::create([
                'user_id' => $user->id,
                'trip_id' => $id
            ]);
            return $this->apiResponse(false, __('Trip added to favorites'), ['is_favorite' => true]);
        }
    }

    /**
     * Get user favorite trips.
     */
    #[OA\Get(
        path: "/api/v1/favorites",
        summary: "Get my favorites",
        operationId: "getMyFavorites",
        description: "Retrieve a list of favorite trips for the authenticated user.",
        tags: ["Trips"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "Accept-Language",
                in: "header",
                description: "The language of the response (ar, en)",
                required: false,
                schema: new OA\Schema(type: "string", default: "en", enum: ["en", "ar"])
            ),
            new OA\Parameter(
                name: "page",
                in: "query",
                description: "Page number",
                required: false,
                schema: new OA\Schema(type: "integer", default: 1)
            ),
            new OA\Parameter(
                name: "per_page",
                in: "query",
                description: "Number of items per page",
                required: false,
                schema: new OA\Schema(type: "integer", default: 10)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Favorites retrieved successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Favorites retrieved successfully"),
                        new OA\Property(property: "data", type: "array", items: new OA\Items(
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "title", type: "string", example: "Amazing Paris"),
                                new OA\Property(property: "price", type: "number", example: 1500.00),
                                new OA\Property(property: "image", type: "string", example: "http://example.com/trips/1.jpg"),
                                new OA\Property(property: "to_country", type: "string", example: "France"),
                                new OA\Property(property: "to_city", type: "string", example: "Paris"),
                                new OA\Property(property: "is_favorite", type: "boolean", example: true),
                            ]
                        )),
                        new OA\Property(property: "pagination", type: "object", properties: [
                            new OA\Property(property: "pageNumber", type: "integer", example: 1),
                            new OA\Property(property: "pageSize", type: "integer", example: 10),
                            new OA\Property(property: "count", type: "integer", example: 50),
                            new OA\Property(property: "totalPages", type: "integer", example: 5),
                            new OA\Property(property: "hasNextPage", type: "boolean", example: true),
                            new OA\Property(property: "hasPreviousPage", type: "boolean", example: false),
                            new OA\Property(property: "nextPage", type: "string", example: "http://example.com/api/v1/favorites?page=2"),
                            new OA\Property(property: "previousPage", type: "string", example: null),
                        ])
                    ]
                )
            )
        ]
    )]
    public function getFavorites(Request $request): JsonResponse
    {
        $user = Auth::guard('sanctum')->user();
        if (!$user) {
            return $this->apiResponse(true, 'Unauthenticated', null, null, 401);
        }

        $favorites = Favorite::with(['trip.images', 'trip.toCountry', 'trip.toCity'])
            ->where('user_id', $user->id)
            ->paginate($request->per_page ?? 10);

        $favorites->getCollection()->transform(function ($favorite) {
            $trip = $favorite->trip;
            if (!$trip) return null;
            return [
                'id' => $trip->id,
                'title' => app()->getLocale() == 'ar' ? $trip->title_ar : $trip->title_en,
                'price' => $trip->price,
                'image' => $trip->image_url,
                'images' => $trip->images->values()->map(function ($img) {
                    return asset('storage/' . $img->image_path);
                })->values()->all(),
                'to_country' => $trip->toCountry ? $trip->toCountry->name : null,
                'to_city' => $trip->toCity ? $trip->toCity->name : null,
                'is_favorite' => true,
            ];
        });

        return $this->apiResponse(false, __('Favorites retrieved successfully'), $favorites);
    }

    /**
     * Get booking details.
     */
    #[OA\Get(
        path: "/api/v1/bookings/{id}/invoice",
        summary: "Download booking invoice",
        operationId: "downloadInvoice",
        description: "Generate and get the URL to download the PDF invoice for a confirmed booking.",
        tags: ["Trips"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                description: "Booking ID",
                required: true,
                schema: new OA\Schema(type: "integer")
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Success",
                content: new OA\MediaType(
                    mediaType: "application/json",
                    schema: new OA\Schema(
                        properties: [
                            new OA\Property(property: "error", type: "boolean", example: false),
                            new OA\Property(property: "message", type: "string", example: "Invoice retrieved successfully"),
                            new OA\Property(property: "data", type: "object", properties: [
                                new OA\Property(property: "invoice_url", type: "string", example: "https://example.com/storage/invoices/invoice_1_1234.pdf")
                            ])
                        ]
                    )
                )
            ),
            new OA\Response(response: 404, description: "Booking not found"),
            new OA\Response(response: 403, description: "Invoice not available for this booking status"),
            new OA\Response(response: 401, description: "Unauthenticated")
        ]
    )]
    public function downloadInvoice($id, \App\Services\InvoiceService $invoiceService): JsonResponse
    {
        $user = Auth::guard('sanctum')->user();
        if (!$user) {
            return $this->apiResponse(true, 'Unauthenticated', null, null, 401);
        }

        $booking = TripBooking::where('user_id', $user->id)->find($id);

        if (!$booking) {
            return $this->apiResponse(true, __('Booking not found'), null, null, 404);
        }

        if ($booking->status !== 'confirmed') {
             return $this->apiResponse(true, __('Invoice is only available for confirmed bookings'), null, null, 403);
        }

        try {
            $path = $invoiceService->generateInvoice($booking);
            if ($path && \App\Services\InvoiceService::resolveAbsolutePath($path)) {
                $fileUrl = \App\Services\InvoiceService::signedDownloadUrl($path);
                return $this->apiResponse(false, __('Invoice retrieved successfully'), ['invoice_url' => $fileUrl]);
            }
        } catch (\Exception $e) {
            \Log::error('Invoice Generation Failed: ' . $e->getMessage());
        }

        return $this->apiResponse(true, __('Failed to generate invoice'), null, null, 500);
    }

    /**
     * Download booking ticket
     */
    #[OA\Get(
        path: "/api/v1/bookings/{id}/ticket",
        summary: "Download booking ticket",
        operationId: "downloadTicket",
        description: "Get the URL to download the travel ticket for a confirmed booking. If the ticket has not been uploaded by the admin yet, an error message is returned.",
        tags: ["Trips"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                description: "Booking ID",
                required: true,
                schema: new OA\Schema(type: "integer")
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Success",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Ticket retrieved successfully"),
                        new OA\Property(property: "data", type: "object", properties: [
                            new OA\Property(property: "ticket_url", type: "string", example: "https://example.com/storage/tickets/ticket_123.pdf")
                        ])
                    ]
                )
            ),
            new OA\Response(response: 404, description: "Booking not found or Ticket not yet uploaded"),
            new OA\Response(response: 401, description: "Unauthenticated")
        ]
    )]
    public function downloadTicket($id): JsonResponse
    {
        $user = Auth::guard('sanctum')->user();
        if (!$user) {
            return $this->apiResponse(true, 'Unauthenticated', null, null, 401);
        }

        $booking = TripBooking::where('user_id', $user->id)->find($id);

        if (!$booking) {
            return $this->apiResponse(true, __('Booking not found'), null, null, 404);
        }

        if (!$booking->ticket_file_path) {
            return $this->apiResponse(true, __('Tickets have not been uploaded yet'), null, null, 404);
        }

        $fileUrl = \App\Services\InvoiceService::signedDownloadUrl($booking->ticket_file_path);

        return $this->apiResponse(false, __('Ticket retrieved successfully'), ['ticket_url' => $fileUrl]);
    }

    /**
     * Cancel a pending (unpaid) booking.
     */
    #[OA\Post(
        path: "/api/v1/bookings/{id}/cancel",
        summary: "Cancel a pending booking",
        operationId: "cancelPendingBooking",
        description: "Cancel a booking that has not been paid for yet (status = pending). Confirmed/paid bookings cannot be cancelled through this endpoint.\n\nThis will:\n- Set the booking status to 'cancelled'\n- Delete associated passenger records",
        tags: ["Trips"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "Accept-Language",
                in: "header",
                description: "Response language: ar or en",
                required: false,
                schema: new OA\Schema(type: "string", default: "en", enum: ["en", "ar"])
            ),
            new OA\Parameter(
                name: "id",
                in: "path",
                description: "Booking ID",
                required: true,
                schema: new OA\Schema(type: "integer")
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Booking cancelled successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "تم إلغاء الحجز بنجاح"),
                        new OA\Property(property: "data", type: "object", properties: [
                            new OA\Property(property: "booking_id", type: "integer", example: 101),
                            new OA\Property(property: "status", type: "string", example: "cancelled"),
                        ])
                    ]
                )
            ),
            new OA\Response(
                response: 400,
                description: "Booking cannot be cancelled (already confirmed/paid)",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "لا يمكن إلغاء حجز تم تأكيده أو دفعه"),
                        new OA\Property(property: "data", type: "object", properties: [
                            new OA\Property(property: "current_status", type: "string", example: "confirmed"),
                        ])
                    ]
                )
            ),
            new OA\Response(response: 404, description: "Booking not found"),
            new OA\Response(response: 401, description: "Unauthenticated")
        ]
    )]
    public function cancelPendingBooking($id): JsonResponse
    {
        $user = Auth::guard('sanctum')->user();
        if (!$user) {
            return $this->apiResponse(true, 'Unauthenticated', null, null, 401);
        }

        // Find booking belonging to the authenticated user
        $booking = TripBooking::where('user_id', $user->id)->find($id);

        if (!$booking) {
            return $this->apiResponse(true, __('Booking not found'), null, null, 404);
        }

        // Only allow cancellation of pending (unpaid) bookings
        if ($booking->status !== 'pending') {
            return $this->apiResponse(true, __('Cannot cancel a booking that has been confirmed or paid.'), [
                'current_status' => $booking->status,
            ], null, 400);
        }

        // Safety-net: cancel any linked Sitata insurance policy if present
        try {
            app(\App\Services\SitataInsuranceService::class)->cancelLinkedPolicyForBooking(
                $booking,
                'trip',
                'Customer cancelled pending trip booking via API'
            );
        } catch (\Throwable $e) {
            Log::warning("API Trip #{$booking->id} linked insurance cancel warning: " . $e->getMessage());
        }

        // Delete associated passengers
        $booking->passengers()->delete();

        // Update status to cancelled
        $booking->update([
            'status' => 'cancelled',
        ]);

        Log::info("Booking #{$id} cancelled by user #{$user->id}");

        // Send cancellation notification
        $tripTitle = $booking->trip
            ? $booking->trip->{app()->getLocale() == 'ar' ? 'title_ar' : 'title_en'}
            : __('Trip');   
        app(NotificationService::class)->sendToUser(
            $user,
            Notification::TYPE_BOOKING_CANCELLED,
            __('Booking Cancelled'),
            __('Your booking for ":trip" has been cancelled.', ['trip' => $tripTitle]),
            [
                'booking_id' => (string) $booking->id,
                'trip_id' => (string) ($booking->trip_id ?? ''),
            ]
        );

        return $this->apiResponse(false, __('Booking cancelled successfully.'), [
            'booking_id' => $booking->id,
            'status' => 'cancelled',
        ]);
    }

    /**
     * Get featured trips.
     */
    #[OA\Get(
        path: "/api/v1/trips/featured",
        summary: "Get featured trips",
        operationId: "getFeaturedTrips",
        description: "Retrieve a list of featured trips with the same full details as the trips list.",
        tags: ["Trips"],
        parameters: [
            new OA\Parameter(
                name: "Accept-Language",
                in: "header",
                description: "The language of the response (ar, en)",
                required: false,
                schema: new OA\Schema(type: "string", default: "en", enum: ["en", "ar"])
            ),
            new OA\Parameter(
                name: "page",
                in: "query",
                description: "Page number",
                required: false,
                schema: new OA\Schema(type: "integer", default: 1)
            ),
            new OA\Parameter(
                name: "per_page",
                in: "query",
                description: "Number of items per page",
                required: false,
                schema: new OA\Schema(type: "integer", default: 10)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Featured trips retrieved successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Featured trips retrieved successfully"),
                        new OA\Property(property: "data", type: "array", items: new OA\Items(
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "title", type: "string", example: "Amazing Paris"),
                                new OA\Property(property: "price", type: "number", example: 1500.00),
                                new OA\Property(property: "price_before_discount", type: "number", example: 1800.00, nullable: true),
                                new OA\Property(property: "duration", type: "string", example: "5 Days"),
                                new OA\Property(property: "tickets", type: "integer", example: 10),
                                new OA\Property(property: "image", type: "string", example: "http://example.com/trips/1.jpg"),
                                new OA\Property(property: "to_country", type: "string", example: "France"),
                                new OA\Property(property: "to_city", type: "string", example: "Paris"),
                                new OA\Property(property: "is_active", type: "boolean", example: true),
                                new OA\Property(property: "expiry_date", type: "string", format: "date", example: "2024-12-31"),
                                new OA\Property(property: "is_favorite", type: "boolean", example: false),
                                new OA\Property(property: "is_featured", type: "boolean", example: true),
                                new OA\Property(property: "base_capacity", type: "integer", example: 2),
                                new OA\Property(property: "extra_passenger_price", type: "number", example: 100.00),
                            ]
                        )),
                        new OA\Property(property: "pagination", type: "object", properties: [
                            new OA\Property(property: "pageNumber", type: "integer", example: 1),
                            new OA\Property(property: "pageSize", type: "integer", example: 10),
                            new OA\Property(property: "count", type: "integer", example: 50),
                            new OA\Property(property: "totalPages", type: "integer", example: 5),
                            new OA\Property(property: "hasNextPage", type: "boolean", example: true),
                            new OA\Property(property: "hasPreviousPage", type: "boolean", example: false),
                            new OA\Property(property: "nextPage", type: "string", example: "http://example.com/api/v1/trips/featured?page=2"),
                            new OA\Property(property: "previousPage", type: "string", example: null),
                        ])
                    ]
                )
            )
        ]
    )]
    public function featured(Request $request): JsonResponse
    {
        try {
            $trips = Trip::active()->where('is_featured', true)
                ->with(['images', 'toCountry', 'toCity', 'categories'])
                ->latest()
                ->take(10)
                ->get();

            // Get user favorites if logged in
            $userFavoriteIds = [];
            $user = Auth::guard('sanctum')->user();
            if ($user) {
                $userFavoriteIds = \App\Models\Favorite::where('user_id', $user->id)->pluck('trip_id')->toArray();
            }

            // Transform collection to match index structure
            $transformedData = $trips->map(function ($trip) use ($userFavoriteIds) {
                return [
                    'id' => $trip->id,
                    'title' => app()->getLocale() == 'ar' ? $trip->title_ar : $trip->title_en,
                    'description' => app()->getLocale() == 'ar' ? $trip->description_ar : $trip->description_en,
                    'price' => $trip->price,
                    'price_before_discount' => $trip->price_before_discount,
                    'duration' => $trip->duration,
                    'tickets' => $trip->tickets,
                    'image' => $trip->image_url,
                'images' => $trip->images->values()->map(function ($img) {
                    return asset('storage/' . $img->image_path);
                })->values()->all(),
                    'to_country' => $trip->toCountry ? $trip->toCountry->name : null,
                    'to_city' => $trip->toCity ? $trip->toCity->name : null,
                    'is_active' => $trip->active,
                    'expiry_date' => $trip->expiry_date,
                    'is_favorite' => in_array($trip->id, $userFavoriteIds),
                    'is_featured' => (bool)$trip->is_featured,
                    'base_capacity' => $trip->base_capacity ?? 2,
                    'extra_passenger_price' => $trip->extra_passenger_price ?? 0,
                    'categories' => $trip->categories->map(function ($cat) {
                        return [
                            'id' => $cat->id,
                            'name' => $cat->name_attribute,
                        ];
                    }),
                ];
            });

            return $this->apiResponse(false, __('Featured trips retrieved successfully'), $transformedData);
        } catch (\Exception $e) {
            return $this->apiResponse(true, $e->getMessage(), []);
        }
    }
}
