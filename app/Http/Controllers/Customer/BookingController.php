<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\TripBooking;
use App\Models\HotelBooking;
use App\Models\Trip;
use App\Models\Booking;
use App\Models\BookingPassenger;
use App\Services\InvoiceService;
use App\Traits\HotelBookingFinalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Services\NotificationService;
use App\Services\WalletService;
use App\Models\Wallet;

class BookingController extends Controller
{
    use HotelBookingFinalizer;
    protected InvoiceService $invoiceService;
    protected NotificationService $notificationService;

    public function __construct(InvoiceService $invoiceService, NotificationService $notificationService)
    {
        $this->invoiceService = $invoiceService;
        $this->notificationService = $notificationService;
    }

    /**
     * List all bookings for the authenticated customer (Redirects to trips by default).
     */
    public function index(Request $request)
    {
        return redirect()->route('customer.bookings.trips');
    }

    /**
     * List Trip Bookings
     */
    public function trips(Request $request)
    {
        $status = $request->get('status');
        $search = $request->get('search');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');

        $query = \App\Models\TripBooking::with(['trip.images', 'trip.fromCity', 'trip.toCity', 'trip.toCountry'])
            ->where('user_id', Auth::id());
        
        if ($status && in_array($status, ['pending', 'confirmed', 'cancelled'])) {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                if (is_numeric($search)) {
                    $q->where('id', $search);
                }
                $q->orWhereHas('trip', function ($sub) use ($search) {
                    $sub->where('title_ar', 'like', "%{$search}%")
                        ->orWhere('title_en', 'like', "%{$search}%")
                        ->orWhereHas('toCountry', function($c) use ($search) {
                            $c->where('name_ar', 'like', "%{$search}%")
                              ->orWhere('name_en', 'like', "%{$search}%");
                        })
                        ->orWhereHas('toCity', function($c) use ($search) {
                            $c->where('title_ar', 'like', "%{$search}%")
                              ->orWhere('title_en', 'like', "%{$search}%");
                        });
                });
            });
        }

        $today = now()->toDateString();
        if ($dateFrom && $dateFrom > $today) {
            $dateFrom = $today;
        }
        if ($dateTo && $dateTo > $today) {
            $dateTo = $today;
        }
        if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
            $temp = $dateFrom;
            $dateFrom = $dateTo;
            $dateTo = $temp;
        }

        if ($dateFrom) {
            $query->whereDate('booking_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('booking_date', '<=', $dateTo);
        }

        $bookings = $query->latest()->paginate(10)->withQueryString();
        return view('frontend.customer.bookings.trips', compact('bookings'));
    }

    /**
     * List Flight Bookings
     */
    public function flights(Request $request)
    {
        $status = $request->get('status');
        $search = $request->get('search');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');

        $query = \App\Models\Booking::where('user_id', Auth::id());
        
        if ($status) {
            if ($status === 'confirmed') {
                $query->whereIn('status', ['confirmed', 'paid', 'ticketed', 'completed']);
            } elseif ($status === 'cancelled') {
                $query->whereIn('status', ['cancelled', 'failed', 'expired']);
            } elseif ($status === 'pending') {
                $query->where('status', 'pending');
            }
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                if (is_numeric($search)) {
                    $q->where('id', $search);
                }
                $q->orWhere('booking_reference', 'like', "%{$search}%")
                  ->orWhere('pnr_code', 'like', "%{$search}%")
                  ->orWhere('airline_name', 'like', "%{$search}%");
            });
        }

        $today = now()->toDateString();
        if ($dateFrom && $dateFrom > $today) {
            $dateFrom = $today;
        }
        if ($dateTo && $dateTo > $today) {
            $dateTo = $today;
        }
        if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
            $temp = $dateFrom;
            $dateFrom = $dateTo;
            $dateTo = $temp;
        }

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $bookings = $query->with(['flightBooking', 'passengers', 'user'])->latest()->paginate(10)->withQueryString();
        return view('frontend.customer.bookings.flights', compact('bookings'));
    }

    /**
     * List Hotel Bookings
     */
    public function hotels(Request $request)
    {
        $status = $request->get('status');
        $search = $request->get('search');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');

        $query = \App\Models\HotelBooking::where('user_id', Auth::id());
        
        if ($status && in_array($status, ['pending', 'confirmed', 'cancelled'])) {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                if (is_numeric($search)) {
                    $q->where('id', $search);
                }
                $q->orWhere('hotel_name', 'like', "%{$search}%")
                  ->orWhere('city_name', 'like', "%{$search}%")
                  ->orWhere('country_name', 'like', "%{$search}%")
                  ->orWhere('reference_num', 'like', "%{$search}%")
                  ->orWhere('supplier_confirmation_num', 'like', "%{$search}%");
            });
        }

        $today = now()->toDateString();
        if ($dateFrom && $dateFrom > $today) {
            $dateFrom = $today;
        }
        if ($dateTo && $dateTo > $today) {
            $dateTo = $today;
        }
        if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
            $temp = $dateFrom;
            $dateFrom = $dateTo;
            $dateTo = $temp;
        }

        if ($dateFrom) {
            $query->whereDate('check_in', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('check_in', '<=', $dateTo);
        }

        $bookings = $query->with('user')->latest()->paginate(10)->withQueryString();
        return view('frontend.customer.bookings.hotels', compact('bookings'));
    }

    /**
     * Show booking details.
     */
    public function show($id, Request $request)
    {
        $type = $request->get('type', 'trip');

        if ($type === 'flight') {
            $booking = Booking::with(['passengers', 'payments', 'flightApiLogs'])
                ->where('user_id', Auth::id())
                ->findOrFail($id);

            // AUTO-CANCEL: If pending and expired (passed ticketing_time_limit or older than 15 minutes)
            if ($booking->status === 'pending') {
                $isExpired = false;
                if ($booking->ticketing_time_limit && now()->greaterThan($booking->ticketing_time_limit)) {
                    $isExpired = true;
                } elseif ($booking->created_at && $booking->created_at->diffInMinutes(now()) >= 15) {
                    $isExpired = true;
                }

                if ($isExpired) {
                    $booking->update(['status' => 'cancelled']);
                    Log::info("FlightBooking #{$id} auto-cancelled due to expiry.");
                }
            }

            $apiTripDetails = null;
            // Fetch e_ticket details from API if the booking has a reference
            if ($booking->booking_reference) {
                try {
                    $traveloproService = app(\App\Services\TraveloproService::class);
                    $apiTripDetails = $traveloproService->getTripDetails($booking->booking_reference, $booking->id);

                    if (isset($apiTripDetails['TripDetailsResponse']['TripDetailsResult']['TravelItinerary']['ItineraryInfo']['CustomerInfos'])) {
                        $customerInfos = $apiTripDetails['TripDetailsResponse']['TripDetailsResult']['TravelItinerary']['ItineraryInfo']['CustomerInfos'];
                        
                        foreach ($booking->passengers as $index => $passenger) {
                            $matched = collect($customerInfos)->first(function($info) use ($passenger) {
                                $apiFirstName = strtolower(trim($info['CustomerInfo']['Customer']['PersonName']['FirstName'] ?? ''));
                                $apiLastName = strtolower(trim($info['CustomerInfo']['Customer']['PersonName']['LastName'] ?? ''));
                                $dbFirstName = strtolower(trim($passenger->first_name));
                                $dbLastName = strtolower(trim($passenger->last_name));
                                return $apiFirstName === $dbFirstName && $apiLastName === $dbLastName;
                            });

                            if (!$matched && isset($customerInfos[$index])) {
                                $matched = $customerInfos[$index];
                            }

                            if ($matched) {
                                $passenger->e_ticket_no = $matched['CustomerInfo']['eTicketNumber'] ?? $matched['eTicketNumber'] ?? null;
                            }
                        }
                    }
                } catch (\Exception $e) {
                    Log::error("Failed to fetch e-ticket details for booking {$booking->id}: " . $e->getMessage());
                }
            }

            $refundTransaction = null;
            if ($booking->status === 'cancelled') {
                $refundTransaction = \App\Models\WalletTransaction::where('reference_type', \App\Models\Booking::class)
                    ->where('reference_id', $booking->id)
                    ->where('type', 'credit')
                    ->latest()
                    ->first();
            }

            return view('frontend.customer.bookings.flights_show', compact('booking', 'apiTripDetails', 'refundTransaction'));
        }

        if ($type === 'hotel') {
            $booking = \App\Models\HotelBooking::with('user')->where('user_id', Auth::id())
                ->findOrFail($id);

            // AUTO-FINALIZE: If paid or having supplier ref, ensure finalized and confirmed (never for cancelled)
            if ($booking->status !== 'cancelled' && empty($booking->cancelled_at)) {
                if ($booking->status === 'paid' || (!empty($booking->supplier_confirmation_num) && $booking->status !== 'confirmed')) {
                    $this->finalizeHotelSupplierBooking($booking);
                    $booking->refresh();
                }

                // AUTO-CANCEL: If pending and older than 10 minutes, update status in DB
                if ($booking->status === 'pending' && $booking->created_at->diffInMinutes(now()) >= 10) {
                    $booking->update(['status' => 'cancelled']);
                    Log::info("HotelBooking #{$id} auto-cancelled due to 10-min expiry.");
                }
            }

            $refundTransaction = null;
            if ($booking->status === 'cancelled') {
                $refundTransaction = \App\Models\WalletTransaction::where('wallet_id', function($q) use ($booking) {
                    $q->select('id')->from('wallets')->where('user_id', $booking->user_id)->limit(1);
                })
                ->where('reference_type', \App\Models\HotelBooking::class)
                ->where('reference_id', $booking->id)
                ->where('type', 'deposit')
                ->latest()
                ->first();
            }

            return view('frontend.customer.bookings.hotels_show', compact('booking', 'refundTransaction'));
        }

        $booking = TripBooking::with(['trip.images', 'trip.toCountry', 'trip.toCity', 'passengers', 'payments', 'bankTransfers', 'histories' => function($q) {
            $q->orderBy('created_at', 'asc');
        }])
            ->where('user_id', Auth::id())
            ->findOrFail($id);

        return view('frontend.customer.bookings.show', compact('booking'));
    }

    /**
     * Show the booking form for a specific trip.
     */
    public function create($trip_id)
    {
        $trip = Trip::active()->with(['images', 'fromCountry', 'toCountry'])->findOrFail($trip_id);

        return view('frontend.customer.bookings.create', compact('trip'));
    }

    /**
     * Create a new booking from the trip show page.
     */
    public function store(Request $request)
    {
        $request->validate([
            'trip_id'                      => 'required|exists:trips,id',
            'notes'                        => 'nullable|string|max:500',
            'passengers'                   => 'required|array|min:1|max:20',
            'passengers.*.name'            => 'required|string|max:255',
            'passengers.*.phone'           => 'nullable|string|max:20',
            'passengers.*.passport_number' => 'nullable|string|max:50',
            'passengers.*.passport_expiry' => 'nullable|date',
            'passengers.*.nationality'     => 'nullable|string|max:100',
        ]);

        $trip = Trip::active()->findOrFail($request->trip_id);

        $passengersCount = count($request->passengers);

        if ($trip->tickets < $passengersCount) {
            return back()->withErrors([
                'passengers' => __('لا توجد تذاكر كافية. المتاح: :count', ['count' => $trip->tickets])
            ])->withInput();
        }

        // Dynamic pricing
        $baseCapacity = $trip->base_capacity ?? 2;
        $extraPrice   = $trip->extra_passenger_price ?? 0;
        $totalPrice   = $trip->price;

        if ($passengersCount > $baseCapacity) {
            $totalPrice += ($passengersCount - $baseCapacity) * $extraPrice;
        }

        $booking = \Illuminate\Support\Facades\DB::transaction(function () use ($trip, $passengersCount, $totalPrice, $request) {
            $lockedTrip = Trip::where('id', $trip->id)->lockForUpdate()->firstOrFail();
            if ($lockedTrip->tickets < $passengersCount) {
                throw new \RuntimeException('INSUFFICIENT_TICKETS');
            }

            $created = TripBooking::create([
                'user_id'        => Auth::id(),
                'trip_id'        => $lockedTrip->id,
                'tickets_count'  => $passengersCount,
                'total_price'    => $totalPrice,
                'status'         => 'pending',
                'notes'          => $request->notes,
                'booking_date'   => now(),
            ]);

            foreach ($request->passengers as $passengerData) {
                $created->passengers()->create(\Illuminate\Support\Arr::only($passengerData, [
                    'name', 'phone', 'passport_number', 'passport_expiry', 'nationality',
                ]));
            }

            return $created;
        });

        return redirect()->route('customer.bookings.show', $booking->id)
            ->with('success', __('تم إنشاء الحجز بنجاح! يمكنك الآن إتمام الدفع.'));
    }

    /**
     * Cancel a pending booking.
     */
    public function cancel($id)
    {
        $booking = TripBooking::where('user_id', Auth::id())->findOrFail($id);

        if ($booking->status !== 'pending') {
            return back()->with('error', __('لا يمكن إلغاء حجز تم تأكيده أو دفعه.'));
        }

        $booking->loadMissing('trip');
        try {
            app(\App\Services\SitataInsuranceService::class)->cancelLinkedPolicyForBooking(
                $booking,
                'trip',
                'Customer cancelled pending trip booking'
            );
        } catch (\Throwable $e) {
            Log::warning("Trip #{$booking->id} linked insurance cancel warning: " . $e->getMessage());
        }
        $booking->passengers()->delete();
        $booking->update(['status' => 'cancelled']);

        $this->notificationService->sendToUser(
            Auth::user(),
            \App\Models\Notification::TYPE_BOOKING_CANCELLED,
            __('Booking Cancelled'),
            __('تم إلغاء حجز الرحلة رقم #:id بنجاح.', ['id' => $booking->id]),
            ['booking_id' => $booking->id, 'type' => 'trip']
        );

        if ($booking->trip && !empty($booking->trip->company_id)) {
            $this->notificationService->sendToCompanyAgents(
                (int) $booking->trip->company_id,
                __('إلغاء حجز على رحلتكم #:id', ['id' => $booking->id]),
                __('قام العميل بإلغاء حجزه رقم #:id على رحلة (:trip).', [
                    'id' => $booking->id,
                    'trip' => $booking->trip->title ?? ('#' . $booking->id),
                ]),
                ['booking_id' => $booking->id, 'type' => 'trip']
            );
        }

        return redirect()->route('customer.bookings.index')
            ->with('success', __('تم إلغاء الحجز بنجاح.'));
    }

    /**
     * Get Hotel Cancellation Charge before actual cancellation.
     */
    public function cancelHotelCharge($id, \App\Services\TraveloproHotelService $hotelService)
    {
        $booking = \App\Models\HotelBooking::where('user_id', Auth::id())->findOrFail($id);

        if ($booking->status === 'cancelled') {
            return response()->json(['status' => 'error', 'message' => __('هذا الحجز ملغى بالفعل.')]);
        }

        $policyText = $booking->cancellation_policy ?? '';
        $totalPrice = (float)$booking->total_price;

        if (empty($policyText)) {
            try {
                $bDetails = $hotelService->getBookingDetails([
                    'supplierConfirmationNum' => $booking->supplier_confirmation_num,
                    'referenceNum' => $booking->reference_num,
                    'sessionId' => $booking->session_id,
                    'productId' => $booking->product_id,
                    'tokenId' => $booking->token_id,
                ]);
                $policyText = $bDetails['cancellationPolicy'] ?? ($bDetails['CancellationPolicy'] ?? '');
            } catch (\Exception $e) {
                Log::warning("Could not fetch hotel booking details: " . $e->getMessage());
            }
        }

        $isNonRefundable = false;
        if (!empty($policyText)) {
            $isNonRefundable = (stripos($policyText, 'non-refundable') !== false 
                             || stripos($policyText, 'non refundable') !== false 
                             || stripos($policyText, 'غير قابل') !== false);
        }

        if ($isNonRefundable || ($booking->check_in && $booking->check_in->isPast())) {
            $charge = $totalPrice;
            $refundAmount = 0.0;
            $refundable = false;
        } else {
            $charge = 0.0;
            $refundAmount = $totalPrice;
            $refundable = true;
        }

        return response()->json([
            'status' => 'success',
            'policy' => $policyText ?: __('سياسة الإلغاء القياسية للفندق: الإلغاء مجاني ومتاح قبل تاريخ تسجيل الوصول.'),
            'cancellationPolicy' => $policyText ?: __('سياسة الإلغاء القياسية للفندق: الإلغاء مجاني ومتاح قبل تاريخ تسجيل الوصول.'),
            'charge' => $charge,
            'refund_amount' => $refundAmount,
            'currency' => $booking->currency ?? 'SAR',
            'total_price' => $totalPrice,
            'refundable' => $refundable
        ]);
    }

    /**
     * Finalize Hotel Cancellation.
     */
    public function cancelHotel(Request $request, $id, \App\Services\TraveloproHotelService $hotelService, WalletService $walletService)
    {
        $lock = \Illuminate\Support\Facades\Cache::lock("cancel_hotel_booking_{$id}", 30);
        if (!$lock->get()) {
            $msg = __('جاري معالجة طلب الإلغاء حالياً، يرجى الانتظار قليلاً.');
            return ($request->ajax() || $request->wantsJson())
                ? response()->json(['status' => 'error', 'message' => $msg], 409)
                : back()->with('error', $msg);
        }

        try {
            $booking = \App\Models\HotelBooking::where('user_id', Auth::id())->findOrFail($id);

            if ($booking->status === 'cancelled') {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['status' => 'error', 'message' => __('هذا الحجز ملغى بالفعل.')], 400);
                }
                return back()->with('error', __('هذا الحجز ملغى بالفعل.'));
            }

            $wasPaid = in_array($booking->status, ['paid', 'confirmed', 'completed'], true);
            $totalPrice = (float) $booking->total_price;
            $insuranceAmount = round(max(0.0, (float) ($booking->insurance_amount ?? 0)), 2);
            $hotelBasePrice = max(0.0, round($totalPrice - $insuranceAmount, 2));

            $policyText = $booking->cancellation_policy ?? '';
            $isNonRefundable = false;
            if (!empty($policyText)) {
                $isNonRefundable = (stripos($policyText, 'non-refundable') !== false
                                 || stripos($policyText, 'non refundable') !== false
                                 || stripos($policyText, 'غير قابل') !== false);
            }

            if ($isNonRefundable || ($booking->check_in && $booking->check_in->isPast())) {
                $hotelRefund = 0.0;
            } else {
                $hotelRefund = $hotelBasePrice;
            }

            if (!$wasPaid) {
                $hotelRefund = 0.0;
            }

            $result = $hotelService->cancel([
                'supplierConfirmationNum' => $booking->supplier_confirmation_num,
                'referenceNum' => $booking->reference_num,
                'sessionId' => $booking->session_id,
                'productId' => $booking->product_id,
                'tokenId' => $booking->token_id,
            ]);

            Log::info("Hotel #{$booking->id} cancel result from Travelopro: ", (array) $result);

            $statusStr = '';
            if (isset($result['status'])) {
                $statusStr = is_string($result['status']) ? strtolower($result['status']) : (isset($result['status']['status']) ? strtolower((string) $result['status']['status']) : '');
            }
            $cancelledStr = strtoupper((string) ($result['cancelled'] ?? ''));
            $errorMsg = (string) ($result['status']['error'] ?? $result['message'] ?? $result['errors'][0]['errorMessage'] ?? '');
            $cancelRefNum = $result['cancelReferenceNum'] ?? ($result['cancel_reference_num'] ?? null);

            // Require explicit supplier confirmation (or local-only unpaid pending booking without supplier confirmation)
            $isUnconfirmedLocalOnly = !$wasPaid && empty($booking->supplier_confirmation_num);
            $hasExplicitErrors = !empty($result['errors']) || !empty($result['status']['errors']) || $statusStr === 'error';
            $isSuccess = $isUnconfirmedLocalOnly
                || (!$hasExplicitErrors && (
                    in_array($statusStr, ['success', 'confirmed', 'cancelled', 'ok'], true)
                    || in_array($cancelledStr, ['TRUE', '1'], true)
                    || !empty($cancelRefNum)
                ));

            if ($isSuccess) {
                // Cancel linked Sitata insurance policy BEFORE computing final refund so platform never loses uncancelled premiums
                $insCancel = ['has_policy' => false, 'cancelled' => false, 'refundable_insurance' => 0.0, 'non_refundable_insurance' => 0.0];
                if ($insuranceAmount > 0 || !empty($booking->insurance_policy_id)) {
                    try {
                        $insCancel = app(\App\Services\SitataInsuranceService::class)->cancelLinkedPolicyForBooking(
                            $booking,
                            'hotel',
                            $request->input('reason', 'Hotel booking cancelled by customer')
                        );
                    } catch (\Throwable $e) {
                        Log::error("Hotel #{$booking->id} Sitata policy cancel exception: " . $e->getMessage());
                        $insCancel['refundable_insurance'] = 0.0;
                        $insCancel['non_refundable_insurance'] = $insuranceAmount;
                    }
                }

                $refundAmount = $wasPaid ? round(min($totalPrice, $hotelRefund + ($insCancel['refundable_insurance'] ?? 0.0)), 2) : 0.0;
                $charge = $wasPaid ? round(max(0.0, $totalPrice - $refundAmount), 2) : 0.0;

                $didCancel = false;
                $newWalletBalance = null;
                $creditedAmount = 0.0;

                \Illuminate\Support\Facades\DB::transaction(function () use (
                    $booking,
                    $charge,
                    $refundAmount,
                    $cancelRefNum,
                    $request,
                    $wasPaid,
                    $walletService,
                    &$didCancel,
                    &$newWalletBalance,
                    &$creditedAmount
                ) {
                    $lockedBooking = \App\Models\HotelBooking::where('id', $booking->id)
                        ->where('user_id', Auth::id())
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($lockedBooking->status === 'cancelled') {
                        return;
                    }

                    $lockedBooking->update([
                        'status' => 'cancelled',
                        'cancellation_fee' => $charge,
                        'refund_amount' => $refundAmount,
                        'cancelled_at' => now(),
                        'cancel_reference_num' => $cancelRefNum,
                        'cancellation_reason' => $request->input('reason', 'Customer cancellation request'),
                    ]);
                    $didCancel = true;

                    if ($wasPaid && $refundAmount > 0) {
                        $wallet = $walletService->getOrCreateWallet($lockedBooking->user_id);
                        $tx = $walletService->creditOnce(
                            $wallet->id,
                            $refundAmount,
                            __('استرداد قيمة حجز فندق ملغى: :ref (:hotel)', [
                                'ref' => $lockedBooking->supplier_confirmation_num ?? $lockedBooking->reference_num,
                                'hotel' => $lockedBooking->hotel_name
                            ]),
                            \App\Models\HotelBooking::class,
                            $lockedBooking->id
                        );
                        if ($tx) {
                            $newWalletBalance = $tx->balance_after;
                            $creditedAmount = $refundAmount;
                            Log::info("Credited {$refundAmount} to wallet for user #{$lockedBooking->user_id} on Hotel #{$lockedBooking->id} cancellation.");
                        }
                    }
                });

                if (!$didCancel) {
                    $msg = __('هذا الحجز ملغى بالفعل.');
                    return ($request->ajax() || $request->wantsJson())
                        ? response()->json(['status' => 'error', 'message' => $msg], 400)
                        : back()->with('error', $msg);
                }

                $booking->refresh();

                if ($wasPaid && $creditedAmount > 0) {
                    try {
                        app(\App\Services\MailService::class)->sendBookingCancelledRefundedEmail(
                            Auth::user(),
                            $booking,
                            $creditedAmount,
                            $charge ?? 0.0,
                            $newWalletBalance,
                            'hotel',
                            $booking->cancellation_reason
                        );
                    } catch (\Exception $e) {
                        Log::warning("Failed to send hotel cancellation refund email: " . $e->getMessage());
                    }
                }

                $successMsg = ($wasPaid && $creditedAmount > 0)
                    ? __('تم إلغاء حجز الفندق بنجاح وتم إيداع المبلغ المسترد (:amount :curr) في محفظتك في المنصة.', [
                        'amount' => number_format($creditedAmount, 2),
                        'curr' => $booking->currency ?? 'SAR'
                    ])
                    : __('تم إلغاء حجز الفندق بنجاح.');

                $this->notificationService->sendToUser(
                    Auth::user(),
                    \App\Models\Notification::TYPE_BOOKING_CANCELLED,
                    __('Booking Cancelled'),
                    $successMsg,
                    ['booking_id' => $booking->id, 'type' => 'hotel']
                );

                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['status' => 'success', 'message' => $successMsg]);
                }

                return redirect()->route('customer.bookings.hotels')
                    ->with('success', $successMsg);
            }

            $msg = $errorMsg ?: __('تعذر إلغاء الحجز حالياً. يرجى التواصل مع الدعم.');

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $msg], 400);
            }

            return back()->with('error', $msg);
        } finally {
            optional($lock)->release();
        }
    }

    /**
     * Get Flight Cancellation Quote/Status before cancellation.
     */
    public function cancelFlightQuote($id, \App\Services\TraveloproService $traveloproService)
    {
        $booking = Booking::with('passengers')->where('user_id', Auth::id())->findOrFail($id);

        if ($booking->status === 'cancelled') {
            return response()->json(['status' => 'error', 'message' => __('هذا الحجز ملغى بالفعل.')]);
        }

        // If booking is pending or un-ticketed: cancellation is immediate & free
        if ($booking->status === 'pending' || empty($booking->ticket_numbers)) {
            return response()->json([
                'status' => 'success',
                'is_pending' => true,
                'refundable' => true,
                'penalty' => 0,
                'refund_amount' => (float)$booking->total_amount,
                'currency' => $booking->currency ?? 'SAR',
                'message' => __('الحجز ما زال قيد الانتظار ولم يتم إصدار التذاكر بعد. يمكنك إلغاء الحجز فوراً وبدون أي غرامات.')
            ]);
        }

        // If ticketed: query Travelopro refundQuote
        try {
            $paxDetails = [];
            foreach ($booking->passengers as $pax) {
                $rawType = strtolower((string)($pax->passenger_type ?? ''));
                $typeCode = 'ADT';
                if (str_starts_with($rawType, 'ch')) {
                    $typeCode = 'CHD';
                } elseif (str_starts_with($rawType, 'inf')) {
                    $typeCode = 'INF';
                }

                $paxDetails[] = [
                    'type' => $typeCode,
                    'title' => $pax->title ?: 'Mr',
                    'firstName' => $pax->first_name ?: 'Passenger',
                    'lastName' => $pax->last_name ?: 'Name',
                    'eTicket' => $pax->e_ticket_no ?: ($booking->ticket_numbers[0] ?? 'TKT' . $booking->id)
                ];
            }

            $quoteResult = $traveloproService->refundQuote([
                'uniqueId' => $booking->booking_reference,
                'paxDetails' => $paxDetails
            ], $booking->id);

            // If quote returned ptrUniqueID
            $ptrId = $quoteResult['RefundQuoteResponse']['RefundQuoteResult']['ptrUniqueID'] ?? null;
            if ($ptrId) {
                $statusResult = $traveloproService->getPostTicketStatus([
                    'UniqueID' => $booking->booking_reference,
                    'ptrUniqueID' => $ptrId
                ]);
                
                $ptrDetails = $statusResult['PtrResponse']['PtrResult']['PtrDetails'] ?? null;
                if (isset($ptrDetails[0])) {
                    $ptrDetails = $ptrDetails[0];
                }
                $paxDetailsNode = $ptrDetails['PaxDetails'] ?? null;
                if (isset($paxDetailsNode[0])) {
                    $paxDetailsNode = $paxDetailsNode[0];
                }
                $quotedFares = $paxDetailsNode['QuotedFares'] ?? null;

                if ($quotedFares) {
                    $totalFare = (float)($quotedFares['TotalFare']['Amount'] ?? $booking->total_amount);
                    $penalty = (float)($quotedFares['TotalRefundCharges']['Amount'] ?? $quotedFares['CancellationCharge']['Amount'] ?? 0);
                    $refundAmount = isset($quotedFares['TotalRefundAmount']['Amount'])
                        ? (float)$quotedFares['TotalRefundAmount']['Amount']
                        : max(0, $totalFare - $penalty);

                    $isFullyNonRefundable = ($refundAmount <= 0 && $penalty >= $totalFare);
                    $isPartialTaxRefund = (!$isFullyNonRefundable && $penalty > 0);

                    $badgeText = $isFullyNonRefundable 
                        ? __('تذكرة غير قابلة للاسترداد (NON-REFUNDABLE)')
                        : ($isPartialTaxRefund 
                            ? __('استرداد جزئي / استرداد ضرائب (PARTIAL TAX REFUND)')
                            : __('تذكرة قابلة للاسترداد (REFUNDABLE)'));

                    $message = !$isFullyNonRefundable
                        ? ($isPartialTaxRefund
                            ? __('التذكرة تتبع فئة غير قابلة لاسترداد السعر الأساسي، ولكن وفق لوائح الطيران يُسترد للعميل مبلغ ضرائب ورسوم المطارات غير المستخدمة بعد خصم الغرامة المقررة.')
                            : __('التذكرة قابلة للاسترداد وفق سياسة شركة الطيران بعد خصم الغرامة الموضحة.'))
                        : __('التذكرة تتبع فئة غير قابلة للاسترداد وفق شروط شركة الطيران. الإلغاء سيؤدي لفقدان قيمة التذكرة.');

                    return response()->json([
                        'status' => 'success',
                        'is_pending' => false,
                        'refundable' => !$isFullyNonRefundable,
                        'is_partial' => $isPartialTaxRefund,
                        'badge_text' => $badgeText,
                        'ptr_id' => $ptrId,
                        'penalty' => $penalty,
                        'refund_amount' => max(0, $refundAmount),
                        'currency' => $quotedFares['TotalFare']['CurrencyCode'] ?? ($booking->currency ?? 'SAR'),
                        'message' => $message
                    ]);
                }
            }

            $isError = isset($quoteResult['status']) && $quoteResult['status'] === 'error';
            return response()->json([
                'status' => 'success',
                'is_pending' => false,
                'refundable' => !$isError,
                'penalty' => $isError ? (float)$booking->total_amount : 0,
                'refund_amount' => $isError ? 0 : (float)$booking->total_amount,
                'currency' => $booking->currency ?? 'SAR',
                'message' => $isError 
                    ? __('التذكرة تتبع فئة غير قابلة للاسترداد وفق شروط شركة الطيران. الإلغاء سيؤدي لفقدان قيمة التذكرة.')
                    : __('تم التحقق من إمكانية استرداد التذكرة. سيتم مراجعة المبلغ المسترد واعتماده.')
            ]);

        } catch (\Exception $e) {
            Log::error('Cancel flight quote error: ' . $e->getMessage());
            return response()->json([
                'status' => 'success',
                'is_pending' => false,
                'refundable' => true,
                'penalty' => 0,
                'refund_amount' => (float)$booking->total_amount,
                'currency' => $booking->currency ?? 'SAR',
                'message' => __('سيتم تقديم طلب استرداد التذكرة ومراجعة غرامات شركة الطيران.')
            ]);
        }
    }

    /**
     * Cancel a Flight Booking.
     */
    public function cancelFlight(Request $request, $id, \App\Services\TraveloproService $traveloproService, WalletService $walletService)
    {
        $lock = \Illuminate\Support\Facades\Cache::lock("cancel_flight_booking_{$id}", 30);
        if (!$lock->get()) {
            $msg = __('جاري معالجة طلب الإلغاء حالياً، يرجى الانتظار قليلاً.');
            return ($request->ajax() || $request->wantsJson())
                ? response()->json(['status' => 'error', 'message' => $msg], 409)
                : back()->with('error', $msg);
        }

        try {
            $booking = Booking::with('passengers')->where('user_id', Auth::id())->findOrFail($id);

            if ($booking->status === 'cancelled') {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['status' => 'error', 'message' => __('هذا الحجز ملغى بالفعل.')], 400);
                }
                return back()->with('error', __('هذا الحجز ملغى بالفعل.'));
            }

            $wasPaid = in_array($booking->status, ['paid', 'confirmed', 'ticketed', 'completed'], true);
            $totalAmount = (float) $booking->total_amount;
            $insuranceAmount = round(max(0.0, (float) ($booking->insurance_amount ?? 0)), 2);
            $flightBaseAmount = max(0.0, round($totalAmount - $insuranceAmount, 2));
            $refundAmount = 0.0;
            $penalty = 0.0;

            // 1. If pending or un-ticketed: direct cancellation with Travelopro
            if ($booking->status === 'pending' || empty($booking->ticket_numbers)) {
                if ($booking->booking_reference) {
                    try {
                        $cancelRes = $traveloproService->cancelBooking(['uniqueId' => $booking->booking_reference], $booking->id);
                        if ($wasPaid && isset($cancelRes['status']) && $cancelRes['status'] === 'error') {
                            $errMsg = __('تعذر إلغاء الحجز لدى شركة الطيران حالياً. يرجى المحاولة لاحقاً أو التواصل مع الدعم.');
                            return ($request->ajax() || $request->wantsJson())
                                ? response()->json(['status' => 'error', 'message' => $errMsg], 502)
                                : back()->with('error', $errMsg);
                        }
                    } catch (\Exception $e) {
                        Log::warning("Supplier cancelBooking exception for #{$booking->id}: " . $e->getMessage());
                        if ($wasPaid) {
                            $errMsg = __('تعذر الاتصال بشركة الطيران لتأكيد الإلغاء. يرجى المحاولة لاحقاً أو التواصل مع الدعم.');
                            return ($request->ajax() || $request->wantsJson())
                                ? response()->json(['status' => 'error', 'message' => $errMsg], 502)
                                : back()->with('error', $errMsg);
                        }
                    }
                }

                // Cancel linked Sitata insurance policy BEFORE computing final refund
                $insCancel = ['refundable_insurance' => 0.0, 'non_refundable_insurance' => 0.0];
                if ($insuranceAmount > 0 || !empty($booking->insurance_policy_id)) {
                    try {
                        $insCancel = app(\App\Services\SitataInsuranceService::class)->cancelLinkedPolicyForBooking(
                            $booking,
                            'flight',
                            'Flight booking cancelled prior to ticketing'
                        );
                    } catch (\Throwable $e) {
                        Log::error("Flight #{$booking->id} Sitata policy cancel exception: " . $e->getMessage());
                        $insCancel['refundable_insurance'] = 0.0;
                        $insCancel['non_refundable_insurance'] = $insuranceAmount;
                    }
                }

                $effectiveRefund = $wasPaid ? round(min($totalAmount, $flightBaseAmount + ($insCancel['refundable_insurance'] ?? 0.0)), 2) : 0.0;
                $effectiveFee = $wasPaid ? round(max(0.0, $totalAmount - $effectiveRefund), 2) : 0.0;

                $didCancel = false;
                $newWalletBalance = null;
                $creditedAmount = 0.0;

                \Illuminate\Support\Facades\DB::transaction(function () use (
                    $booking,
                    $wasPaid,
                    $effectiveRefund,
                    $effectiveFee,
                    $walletService,
                    &$didCancel,
                    &$newWalletBalance,
                    &$creditedAmount
                ) {
                    $lockedBooking = Booking::where('id', $booking->id)
                        ->where('user_id', Auth::id())
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($lockedBooking->status === 'cancelled') {
                        return;
                    }

                    $lockedBooking->update([
                        'status' => 'cancelled',
                        'ticket_status' => 'cancelled',
                        'cancellation_fee' => $effectiveFee,
                        'refund_amount' => $effectiveRefund,
                        'cancelled_at' => now(),
                    ]);
                    $didCancel = true;

                    if ($wasPaid && $effectiveRefund > 0) {
                        $wallet = $walletService->getOrCreateWallet($lockedBooking->user_id);
                        $tx = $walletService->creditOnce(
                            $wallet->id,
                            $effectiveRefund,
                            __('استرداد قيمة حجز طيران ملغى: :ref (:airline)', [
                                'ref' => $lockedBooking->booking_reference ?? $lockedBooking->pnr_code ?? '#' . $lockedBooking->id,
                                'airline' => $lockedBooking->airline_name ?? 'Flight'
                            ]),
                            \App\Models\Booking::class,
                            $lockedBooking->id
                        );
                        if ($tx) {
                            $newWalletBalance = $tx->balance_after;
                            $creditedAmount = $effectiveRefund;
                            Log::info("Credited {$effectiveRefund} to wallet for user #{$lockedBooking->user_id} on un-ticketed Flight #{$lockedBooking->id} cancellation.");
                        }
                    }
                });

                if (!$didCancel) {
                    $msg = __('هذا الحجز ملغى بالفعل.');
                    return ($request->ajax() || $request->wantsJson())
                        ? response()->json(['status' => 'error', 'message' => $msg], 400)
                        : back()->with('error', $msg);
                }

                $booking->refresh();
                $refundAmount = $creditedAmount;

                if ($wasPaid && $creditedAmount > 0) {
                    try {
                        app(\App\Services\MailService::class)->sendBookingCancelledRefundedEmail(
                            Auth::user(),
                            $booking,
                            $creditedAmount,
                            0.0,
                            $newWalletBalance,
                            'flight',
                            __('إلغاء الحجز قبل إصدار التذاكر واسترداد المبلغ بالكامل')
                        );
                    } catch (\Exception $e) {
                        Log::warning("Failed to send un-ticketed flight cancellation refund email: " . $e->getMessage());
                    }
                }

                $successMsg = ($wasPaid && $creditedAmount > 0)
                    ? __('تم إلغاء حجز الطيران بنجاح وتم إيداع المبلغ المسترد (:amount :curr) في محفظتك في المنصة.', [
                        'amount' => number_format($creditedAmount, 2),
                        'curr' => $booking->currency ?? 'SAR'
                    ])
                    : __('تم إلغاء حجز الطيران بنجاح.');

                $this->notificationService->sendToUser(
                    Auth::user(),
                    \App\Models\Notification::TYPE_BOOKING_CANCELLED,
                    __('Booking Cancelled'),
                    $successMsg,
                    ['booking_id' => $booking->id, 'type' => 'flight']
                );

                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['status' => 'success', 'message' => $successMsg]);
                }

                return redirect()->route('customer.bookings.flights')
                    ->with('success', $successMsg);
            }

            // 2. If ticketed: call Travelopro refund/void or cancel (MUST succeed before cancelling/refunding!)
            $supplierSuccess = false;
            try {
                $paxDetails = [];
                foreach ($booking->passengers as $pax) {
                    $rawType = strtolower((string) ($pax->passenger_type ?? ''));
                    $typeCode = 'ADT';
                    if (str_starts_with($rawType, 'ch')) {
                        $typeCode = 'CHD';
                    } elseif (str_starts_with($rawType, 'inf')) {
                        $typeCode = 'INF';
                    }

                    $paxDetails[] = [
                        'type' => $typeCode,
                        'title' => $pax->title ?: 'Mr',
                        'firstName' => $pax->first_name ?: 'Passenger',
                        'lastName' => $pax->last_name ?: 'Name',
                        'eTicket' => $pax->e_ticket_no ?: ($booking->ticket_numbers[0] ?? 'TKT' . $booking->id)
                    ];
                }

                $quote = $traveloproService->refundQuote([
                    'uniqueId' => $booking->booking_reference,
                    'paxDetails' => $paxDetails
                ], $booking->id);

                $ptrId = $quote['RefundQuoteResponse']['RefundQuoteResult']['ptrUniqueID'] ?? null;
                if ($ptrId) {
                    try {
                        $statusResult = $traveloproService->getPostTicketStatus([
                            'UniqueID' => $booking->booking_reference,
                            'ptrUniqueID' => $ptrId
                        ]);
                        $ptrDetails = $statusResult['PtrResponse']['PtrResult']['PtrDetails'] ?? null;
                        if (isset($ptrDetails[0])) {
                            $ptrDetails = $ptrDetails[0];
                        }
                        $paxDetailsNode = $ptrDetails['PaxDetails'] ?? null;
                        if (isset($paxDetailsNode[0])) {
                            $paxDetailsNode = $paxDetailsNode[0];
                        }
                        $quotedFares = $paxDetailsNode['QuotedFares'] ?? null;

                        if ($quotedFares) {
                            $totalFare = (float) ($quotedFares['TotalFare']['Amount'] ?? $booking->total_amount);
                            $penalty = (float) ($quotedFares['TotalRefundCharges']['Amount'] ?? $quotedFares['CancellationCharge']['Amount'] ?? 0);
                            $refundAmount = isset($quotedFares['TotalRefundAmount']['Amount'])
                                ? (float) $quotedFares['TotalRefundAmount']['Amount']
                                : max(0, $totalFare - $penalty);
                        }
                    } catch (\Exception $e) {
                        Log::warning("Error parsing quote fares in cancelFlight: " . $e->getMessage());
                    }

                    $refundRes = $traveloproService->refundTicket([
                        'uniqueId' => $booking->booking_reference,
                        'ptrUniqueID' => $ptrId,
                        'paxDetails' => $paxDetails
                    ], $booking->id);
                    $supplierSuccess = !(isset($refundRes['status']) && $refundRes['status'] === 'error') && empty($refundRes['Errors']);
                } else {
                    $cancelRes = $traveloproService->cancelBooking(['uniqueId' => $booking->booking_reference], $booking->id);
                    $supplierSuccess = !(isset($cancelRes['status']) && $cancelRes['status'] === 'error') && empty($cancelRes['Errors']);
                }
            } catch (\Exception $e) {
                Log::error("Flight refund/cancel exception for #{$booking->id}: " . $e->getMessage());
                $supplierSuccess = false;
            }

            if (!$supplierSuccess) {
                $errMsg = __('تعذر إتمام الإلغاء لدى شركة الطيران حالياً. لم يتم إلغاء الحجز أو خصم أي مبلغ، يرجى المحاولة لاحقاً أو التواصل مع الدعم.');
                return ($request->ajax() || $request->wantsJson())
                    ? response()->json(['status' => 'error', 'message' => $errMsg], 502)
                    : back()->with('error', $errMsg);
            }

            // Cancel linked Sitata insurance policy and add its refundable portion ONLY if Sitata confirmed cancellation
            $insCancel = ['refundable_insurance' => 0.0, 'non_refundable_insurance' => 0.0];
            if ($insuranceAmount > 0 || !empty($booking->insurance_policy_id)) {
                try {
                    $insCancel = app(\App\Services\SitataInsuranceService::class)->cancelLinkedPolicyForBooking(
                        $booking,
                        'flight',
                        'Ticketed flight cancelled by customer'
                    );
                } catch (\Throwable $e) {
                    Log::error("Ticketed Flight #{$booking->id} Sitata policy cancel exception: " . $e->getMessage());
                    $insCancel['refundable_insurance'] = 0.0;
                    $insCancel['non_refundable_insurance'] = $insuranceAmount;
                }
            }

            $airlineRefund = min(max(0.0, $refundAmount), $flightBaseAmount);
            $refundAmount = round(min($totalAmount, $airlineRefund + ($insCancel['refundable_insurance'] ?? 0.0)), 2);
            $penalty = round(max(0.0, $totalAmount - $refundAmount), 2);
            $didCancel = false;
            $newWalletBalance = null;
            $creditedAmount = 0.0;

            \Illuminate\Support\Facades\DB::transaction(function () use (
                $booking,
                $penalty,
                $refundAmount,
                $wasPaid,
                $walletService,
                &$didCancel,
                &$newWalletBalance,
                &$creditedAmount
            ) {
                $lockedBooking = Booking::where('id', $booking->id)
                    ->where('user_id', Auth::id())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedBooking->status === 'cancelled') {
                    return;
                }

                $lockedBooking->update([
                    'status' => 'cancelled',
                    'ticket_status' => 'refunded',
                    'cancellation_fee' => $penalty,
                    'refund_amount' => $refundAmount,
                    'cancelled_at' => now(),
                    'cancellation_reason' => __('إلغاء التذكرة بناءً على طلب العميل وفق سياسة شركة الطيران')
                ]);
                $didCancel = true;

                if ($wasPaid && $refundAmount > 0) {
                    $wallet = $walletService->getOrCreateWallet($lockedBooking->user_id);
                    $tx = $walletService->creditOnce(
                        $wallet->id,
                        $refundAmount,
                        __('استرداد قيمة تذكرة طيران ملغاة: :ref (:airline)', [
                            'ref' => $lockedBooking->booking_reference ?? $lockedBooking->pnr_code ?? '#' . $lockedBooking->id,
                            'airline' => $lockedBooking->airline_name ?? 'Flight'
                        ]),
                        \App\Models\Booking::class,
                        $lockedBooking->id
                    );
                    if ($tx) {
                        $newWalletBalance = $tx->balance_after;
                        $creditedAmount = $refundAmount;
                        Log::info("Credited {$refundAmount} to wallet for user #{$lockedBooking->user_id} on Flight #{$lockedBooking->id} cancellation.");
                    }
                }
            });

            if (!$didCancel) {
                $msg = __('هذا الحجز ملغى بالفعل.');
                return ($request->ajax() || $request->wantsJson())
                    ? response()->json(['status' => 'error', 'message' => $msg], 400)
                    : back()->with('error', $msg);
            }

            $booking->refresh();

            if ($wasPaid && $creditedAmount > 0) {
                try {
                    app(\App\Services\MailService::class)->sendBookingCancelledRefundedEmail(
                        Auth::user(),
                        $booking,
                        $creditedAmount,
                        $penalty,
                        $newWalletBalance,
                        'flight',
                        $booking->cancellation_reason
                    );
                } catch (\Exception $e) {
                    Log::warning("Failed to send ticketed flight cancellation refund email: " . $e->getMessage());
                }
            }

            $successMsg = ($wasPaid && $creditedAmount > 0)
                ? __('تم إلغاء حجز الطيران بنجاح وتم إيداع المبلغ المسترد (:amount :curr) في محفظتك في المنصة.', [
                    'amount' => number_format($creditedAmount, 2),
                    'curr' => $booking->currency ?? 'SAR'
                ])
                : __('تم إلغاء حجز الطيران بنجاح.');

            $this->notificationService->sendToUser(
                Auth::user(),
                \App\Models\Notification::TYPE_BOOKING_CANCELLED,
                __('Booking Cancelled'),
                $successMsg,
                ['booking_id' => $booking->id, 'type' => 'flight']
            );

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => 'success', 'message' => $successMsg]);
            }

            return redirect()->route('customer.bookings.flights')
                ->with('success', $successMsg);
        } finally {
            optional($lock)->release();
        }
    }

    /**
     * Sync/Refresh Hotel Booking Status from Provider.
     */
    public function syncHotelBookingStatus($id, \App\Services\TraveloproHotelService $hotelService)
    {
        $booking = \App\Models\HotelBooking::where('user_id', Auth::id())->findOrFail($id);
        $isAjax = request()->ajax() || request()->wantsJson();

        // 0. If already cancelled
        if ($booking->status === 'cancelled' || !empty($booking->cancelled_at)) {
            if ($isAjax) {
                return response()->json([
                    'success' => true,
                    'status'  => 'cancelled',
                    'message' => __('هذا الحجز ملغى بالفعل.')
                ]);
            }
            return back()->with('info', __('هذا الحجز ملغى بالفعل.'));
        }

        // 1. If already confirmed
        if ($booking->status === 'confirmed' || !empty($booking->supplier_confirmation_num)) {
            if ($booking->status !== 'confirmed') {
                $booking->update(['status' => 'confirmed']);
            }
            if ($isAjax) {
                return response()->json([
                    'success' => true,
                    'status'  => 'confirmed',
                    'supplier_confirmation_num' => $booking->supplier_confirmation_num,
                    'message' => __('الحجز مؤكد بنجاح.')
                ]);
            }
            return back()->with('info', __('الحجز مؤكد بنجاح.'));
        }

        // 2. Try to finalize if in paid or pending status
        Log::info("Sync Status calling finalizer for booking {$id}");
        $this->finalizeHotelSupplierBooking($booking);
        $booking->refresh();

        if ($booking->status === 'confirmed' || !empty($booking->supplier_confirmation_num)) {
            if ($booking->status !== 'confirmed') {
                $booking->update(['status' => 'confirmed']);
            }
            if ($isAjax) {
                return response()->json([
                    'success' => true,
                    'status'  => 'confirmed',
                    'supplier_confirmation_num' => $booking->supplier_confirmation_num,
                    'message' => __('تم تأكيد الحجز بنجاح.')
                ]);
            }
            return back()->with('success', __('تم تأكيد الحجز بنجاح.'));
        }

        // 3. If has confirmation num, query supplier details
        if (!empty($booking->supplier_confirmation_num)) {
            $result = $hotelService->getBookingDetails([
                'supplierConfirmationNum' => $booking->supplier_confirmation_num,
                'referenceNum' => $booking->reference_num,
                'sessionId' => $booking->session_id,
                'productId' => $booking->product_id,
                'tokenId' => $booking->token_id,
            ]);

            if (isset($result['status']) && $result['status'] === 'success' && isset($result['bookingDetails'])) {
                $apiStatus = strtolower($result['bookingDetails']['status'] ?? $booking->status);
                
                if ($apiStatus !== $booking->status) {
                    $booking->update(['status' => $apiStatus]);
                }
                if ($isAjax) {
                    return response()->json([
                        'success' => true,
                        'status'  => $apiStatus,
                        'message' => __('تم تحديث حالة الحجز.')
                    ]);
                }
                return back()->with('success', __('تم تحديث حالة الحجز بنجاح.'));
            }
        }

        if ($isAjax) {
            return response()->json([
                'success' => false,
                'status'  => $booking->status,
                'message' => __('الحجز قيد المعالجة والتأكيد مع المزود.')
            ]);
        }

        return back()->with('info', __('الحجز قيد المعالجة والتأكيد مع المزود.'));
    }

    /**
     * Download invoice PDF.
     */
    public function downloadInvoice($id, Request $request)
    {
        $type = $request->get('type', 'trip');

        if ($type === 'flight') {
            $booking = Booking::where('user_id', Auth::id())
                ->where(function($q) {
                    $q->where('status', 'confirmed')
                      ->orWhere('status', 'paid')
                      ->orWhere('status', 'ticketed')
                      ->orWhere('status', 'completed');
                })
                ->findOrFail($id);
        } else {
            $booking = TripBooking::where('user_id', Auth::id())
                ->where('status', 'confirmed')
                ->findOrFail($id);
        }

        // Generate fresh invoice to reflect latest template and itinerary data
        $invoicePath = $this->invoiceService->generateInvoice($booking);

        if (!$invoicePath) {
            // Fallback to existing invoice if available
            $payment = $booking->payments()->latest()->first();
            $existingPath = $payment ? \App\Services\InvoiceService::resolveAbsolutePath($payment->invoice_path) : null;
            if ($existingPath) {
                return response()->download($existingPath, 'invoice-' . $booking->id . '.pdf');
            }
            return back()->with('error', __('تعذّر توليد الفاتورة. الرجاء المحاولة لاحقاً.'));
        }

        $payment = $booking->payments()->latest()->first();
        if ($payment) {
            $payment->update(['invoice_path' => $invoicePath]);
        }

        $filePath = \App\Services\InvoiceService::resolveAbsolutePath($invoicePath);
        if (!$filePath) {
            return back()->with('error', __('تعذّر توليد الفاتورة. الرجاء المحاولة لاحقاً.'));
        }
        return response()->download($filePath, 'invoice-' . $booking->id . '.pdf');
    }

    /**
     * Download hotel voucher PDF.
     */
    public function downloadHotelVoucher($id)
    {
        $booking = \App\Models\HotelBooking::where('user_id', Auth::id())
            ->where(function($q) {
                $q->where('status', 'confirmed')
                  ->orWhereNotNull('supplier_confirmation_num');
            })
            ->findOrFail($id);

        // Always regenerate to reflect latest design
        $voucherPath = $this->invoiceService->generateHotelVoucher($booking);

        if (!$voucherPath) {
            return back()->with('error', __('تعذّر توليد القسيمة. الرجاء المحاولة لاحقاً.'));
        }

        // Save generated path
        $booking->update(['invoice_path' => $voucherPath]);

        $filePath = \App\Services\InvoiceService::resolveAbsolutePath($voucherPath);
        if (!$filePath) {
            return back()->with('error', __('تعذّر توليد القسيمة. الرجاء المحاولة لاحقاً.'));
        }
        return response()->download($filePath, 'voucher-' . $booking->id . '.pdf');
    }
}
