<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\HyperPayService;
use App\Services\TabbyPaymentService;
use App\Services\TamaraPaymentService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use App\Models\Payment;
use OpenApi\Attributes as OA;
use App\Models\TripBooking;
use App\Models\HotelBooking;
use App\Models\Booking as FlightBooking;
use App\Traits\HotelBookingFinalizer;

class PaymentController extends Controller
{
    use HotelBookingFinalizer;
    use ApiResponseTrait;

    protected $hyperPayService;
    protected $tabbyService;
    protected $tamaraService;
    protected $tapService;

    public function __construct(
        HyperPayService $hyperPayService,
        TabbyPaymentService $tabbyService,
        TamaraPaymentService $tamaraService,
        \App\Services\TapPaymentService $tapService
    ) {
        $this->hyperPayService = $hyperPayService;
        $this->tabbyService = $tabbyService;
        $this->tamaraService = $tamaraService;
        $this->tapService = $tapService;
    }

    /**
     * Get Available Payment Methods
     */
    #[OA\Get(
        path: "/api/payment/methods",
        summary: "Get available payment methods",
        operationId: "getPaymentMethods",
        description: "Returns a list of active payment gateways. If 'type' is 'trip', bank_transfer is included.",
        tags: ["Payment"],
        parameters: [
            new OA\Parameter(
                name: "type",
                in: "query",
                description: "Booking type: trip, hotel, flight",
                required: false,
                schema: new OA\Schema(type: "string", enum: ["trip", "hotel", "flight"])
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Success",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Payment methods retrieved."),
                        new OA\Property(property: "data", type: "array", items: new OA\Items(
                            properties: [
                                new OA\Property(property: "key", type: "string", example: "visa_master"),
                                new OA\Property(property: "name", type: "string", example: "Visa / MasterCard"),
                                new OA\Property(property: "type", type: "string", example: "card"),
                                new OA\Property(property: "icon", type: "string", example: "url_to_icon")
                            ]
                        ))
                    ]
                )
            )
        ]
    )]
    public function methods(Request $request)
    {
        $methods = \App\Helpers\PaymentHelper::getAvailableMethods(null, $request->type === 'trip' ? 'trip' : ($request->type === 'wallet_topup' ? 'wallet_topup' : 'flight'));
        return $this->apiResponse(false, __('Payment methods retrieved successfully.'), $methods);
    }

    /**
     * POST /api/payment/wallet/pay
     * Pays for a flight, hotel, or trip booking atomically using the user's FlyVio Wallet.
     */
    public function payWithWallet(Request $request)
    {
        if (!\App\Helpers\PaymentHelper::isMethodEnabled('wallet', $request->input('type', 'trip'))) {
            return $this->apiResponse(true, __('Wallet payment is currently disabled.'), null, null, 422);
        }

        $validated = $request->validate([
            'booking_id' => 'required|integer',
            'type'       => 'required|in:flight,hotel,trip',
        ]);

        $type    = $validated['type'];
        $user    = $request->user();
        $booking = $this->resolveBooking($validated['booking_id'], $type);

        if (!$booking || (int) $booking->user_id !== (int) $user->id) {
            return $this->apiResponse(true, __('Booking not found or unauthorized.'), null, null, 403);
        }

        if (in_array(strtolower((string) $booking->status), ['paid', 'confirmed', 'ticketed'], true)) {
            return $this->apiResponse(true, __('This booking has already been paid.'), null, null, 422);
        }

        if (strtolower((string) $booking->status) === 'cancelled') {
            return $this->apiResponse(true, __('Cannot pay for a cancelled booking.'), null, null, 422);
        }

        $amount   = round((float) ($booking->total_amount ?? $booking->total_price ?? 0), 2);
        $currency = $booking->currency ?? 'SAR';
        if ($amount <= 0) {
            return $this->apiResponse(true, __('Invalid booking amount.'), null, null, 422);
        }

        $walletService = app(\App\Services\WalletService::class);
        $wallet        = $walletService->getOrCreateWallet($user->id);

        if ($wallet->status !== 'active') {
            return $this->apiResponse(true, __('Your wallet is currently inactive.'), null, null, 422);
        }

        if ((float) $wallet->balance < $amount) {
            $shortfall = round($amount - (float) $wallet->balance, 2);
            return $this->apiResponse(
                true,
                __('Insufficient wallet balance.'),
                [
                    'balance'   => (float) $wallet->balance,
                    'required'  => $amount,
                    'shortfall' => $shortfall,
                    'currency'  => $currency,
                ],
                null,
                422
            );
        }

        $modelClass = get_class($booking);
        $bookingRef = $booking->booking_reference ?? $booking->reference ?? ('#' . $booking->id);
        $txRef      = 'WLT-' . strtoupper($type[0]) . '-' . $booking->id;

        try {
            $debitTx = $walletService->debitOnce(
                $wallet->id,
                $amount,
                app()->getLocale() === 'ar'
                    ? "الدفع بالمحفظة لحجز ({$bookingRef})"
                    : "Wallet payment for booking ({$bookingRef})",
                $modelClass,
                $booking->id
            );

            \Illuminate\Support\Facades\DB::transaction(function () use ($booking, $modelClass, $user, $txRef, $amount, $currency, $type) {
                $lockedBooking = $modelClass::where('id', $booking->id)->lockForUpdate()->firstOrFail();

                Payment::firstOrCreate(
                    ['transaction_id' => $txRef],
                    [
                        'payable_type'    => $modelClass,
                        'payable_id'      => $lockedBooking->id,
                        'trip_booking_id' => $type === 'trip' ? $lockedBooking->id : null,
                        'user_id'         => $user->id,
                        'payment_gateway' => 'wallet',
                        'payment_method'  => 'wallet',
                        'amount'          => $amount,
                        'currency'        => $currency,
                        'status'          => 'paid',
                        'raw_response'    => ['source' => 'flyvio_wallet', 'paid_at' => now()->toIso8601String()],
                    ]
                );

                if ($type === 'hotel' && !empty($lockedBooking->supplier_confirmation_num)) {
                    $lockedBooking->update(['status' => 'confirmed', 'updated_at' => now()]);
                } else {
                    $lockedBooking->update(['status' => 'paid', 'updated_at' => now()]);
                }
            });

            app(\App\Http\Controllers\Web\PaymentWebController::class)
                ->triggerPostPaymentFinalization($booking->fresh(), $type, 'wallet');

            try {
                $notif = app(\App\Services\NotificationService::class);
                $isAr  = app()->getLocale() === 'ar';
                $notif->sendToUser(
                    $user,
                    \App\Models\Notification::TYPE_WALLET_TRANSACTION,
                    $isAr ? 'تم خصم مبلغ الحجز من المحفظة' : 'Wallet Payment Deducted',
                    $isAr
                        ? "تم خصم {$amount} {$currency} من محفظتك للحجز {$bookingRef}."
                        : "Amount {$amount} {$currency} was deducted from your wallet for booking {$bookingRef}.",
                    ['booking_id' => $booking->id, 'booking_type' => $type, 'reference' => $bookingRef]
                );
                $notif->sendToUser(
                    $user,
                    \App\Models\Notification::TYPE_PAYMENT_SUCCESS,
                    $isAr ? 'تم تأكيد الدفع بنجاح' : 'Payment Confirmed',
                    $isAr
                        ? "تم دفع حجزك {$bookingRef} بنجاح عبر محفظة FlyVio."
                        : "Your booking {$bookingRef} has been paid successfully using your FlyVio Wallet.",
                    ['booking_id' => $booking->id, 'booking_type' => $type, 'reference' => $bookingRef]
                );
            } catch (\Throwable $ne) {
                Log::warning('Wallet pay notification failed: ' . $ne->getMessage());
            }

            return $this->apiResponse(false, __('Booking paid successfully via wallet.'), [
                'booking_id'     => $booking->id,
                'booking_type'   => $type,
                'reference'      => $bookingRef,
                'transaction_id' => $txRef,
                'wallet_tx_id'   => $debitTx->id,
                'amount_paid'    => $amount,
                'currency'       => $currency,
                'balance_after'  => (float) $wallet->fresh()->balance,
            ], null, 200);
        } catch (\Throwable $e) {
            Log::error('Wallet payment failed: ' . $e->getMessage(), [
                'user_id'    => $user->id,
                'booking_id' => $booking->id,
                'type'       => $type,
            ]);
            try {
                app(\App\Services\NotificationService::class)->sendToUser(
                    $user,
                    \App\Models\Notification::TYPE_PAYMENT_FAILED,
                    app()->getLocale() === 'ar' ? 'تعذّر إتمام الدفع' : 'Payment Failed',
                    app()->getLocale() === 'ar'
                        ? "تعذّر دفع الحجز {$bookingRef} عبر المحفظة."
                        : "Failed to pay booking {$bookingRef} via wallet.",
                    ['booking_id' => $booking->id, 'booking_type' => $type, 'reference' => $bookingRef]
                );
            } catch (\Throwable $ignored) {}

            return $this->apiResponse(
                true,
                $e->getMessage() === 'Insufficient funds.' ? __('Insufficient wallet balance.') : __('Failed to process wallet payment.'),
                null,
                null,
                422
            );
        }
    }

    protected function resolveBooking($id, $type)
    {
        switch ($type) {
            case 'hotel':
                return HotelBooking::with('user')->find($id);
            case 'flight':
                return \App\Models\Booking::with(['user', 'flightBooking', 'passengers'])->find($id)
                    ?? \App\Models\Booking::with(['user', 'flightBooking', 'passengers'])->whereHas('flightBooking', fn($q) => $q->where('id', $id))->first()
                    ?? FlightBooking::with('user')->find($id)?->booking;
            case 'wallet_topup':
                return \App\Models\WalletTopUp::with('user')->find($id);
            case 'trip':
            default:
                return TripBooking::with(['trip', 'user'])->find($id);
        }
    }

    /**
     * Initiate Payment Checkout
     */

    /**
     * Initiate Payment Checkout (Standard Flow or WebView Flow)
     */
    #[OA\Post(
        path: "/api/payment/initiate",
        summary: "Initiate payment checkout",
        operationId: "initiatePayment",
        description: "Initializes a payment session. If targeting a Trip, it can return a WebView URL and supports manual bank transfer initiation settings.",
        tags: ["Payment"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["amount", "payment_type"],
                properties: [
                    new OA\Property(property: "amount", type: "number", format: "float", example: 100.50),
                    new OA\Property(property: "payment_type", type: "string", enum: ["mada", "visa_master", "apple_pay", "tabby", "tamara"], example: "visa_master"),
                    new OA\Property(property: "booking_id", type: "integer", example: 1, description: "Required for Trip bookings"),
                    new OA\Property(property: "booking_type", type: "string", enum: ["trip", "hotel", "flight"], example: "trip"),
                    new OA\Property(property: "order_id", type: "string", example: "ORDER-12345"),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "initialized"),
            new OA\Response(response: 422, description: "Validation Error")
        ]
    )]
    public function initiate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'amount' => 'nullable|numeric|min:1',
            'payment_type' => 'required|string|in:mada,visa_master,apple_pay,tabby,tamara,bank_transfer',
            'booking_id' => 'required',
            'booking_type' => 'required|string|in:trip,hotel,hotels,flight,flights,trips',
            'order_id' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->apiResponse(true, __('Validation failed.'), $validator->errors(), null, 422);
        }

        // Normalize booking types
        $rawBookingType = rtrim($request->booking_type, 's'); // 'flights' -> 'flight', 'hotels' -> 'hotel', 'trips' -> 'trip'
        $bookingType = in_array($rawBookingType, ['trip', 'hotel', 'flight']) ? $rawBookingType : 'trip';

        // RESTRICTION: Enforce backend payment gateway enablement & trip-only bank transfer
        if (!\App\Helpers\PaymentHelper::isMethodEnabled((string) $request->payment_type, $bookingType)) {
            return $this->apiResponse(true, __('طريقة الدفع المختارة غير متاحة حالياً.'), null, null, 403);
        }

        try {
            $user = $request->user();
            $paymentType = $request->payment_type;
            
            // Resolve booking FIRST to get the amount if not provided
            $booking = $this->resolveBooking($request->booking_id, $bookingType);

            if (!$booking) {
                return $this->apiResponse(true, __('Booking not found.'), null, null, 404);
            }

            // Ownership enforcement (Prevent IDOR)
            if ((int) $booking->user_id !== (int) $user->id && ($user->user_type ?? null) !== 'admin') {
                return $this->apiResponse(true, __('Unauthorized access to this booking.'), null, null, 403);
            }

            if (in_array($booking->status, ['paid', 'confirmed'], true)) {
                return $this->apiResponse(true, __('This booking is already paid and confirmed.'), null, null, 400);
            }

            if ($booking->status === 'cancelled') {
                return $this->apiResponse(true, app()->getLocale() == 'ar'
                    ? 'عذراً، هذا الحجز ملغي أو انتهت صلاحيته. يرجى إعادة البحث والحجز من جديد.'
                    : 'This booking has been cancelled or has expired. Please make a new reservation.', null, null, 400);
            }

            // Expiry Guard for Flights: TicketingTimeLimit
            if ($bookingType === 'flight' && $booking->status === 'pending' && $booking->ticketing_time_limit && now()->greaterThan($booking->ticketing_time_limit)) {
                $booking->update(['status' => 'cancelled']);
                return $this->apiResponse(true, app()->getLocale() == 'ar'
                    ? 'عذراً، انتهت المهلة المحددة لتأكيد ودفع هذا الحجز من قبل شركة الطيران. يرجى البحث والحجز مجدداً لضمان توفر المقاعد والسعر.'
                    : 'Sorry, the payment time limit for this flight has expired. Please search and book again.', null, null, 400);
            }

            // Expiry Guard for Hotels: 10-minute lock rule
            if ($bookingType === 'hotel' && $booking->status === 'pending' && $booking->created_at && $booking->created_at->diffInMinutes(now()) >= 10) {
                $booking->update(['status' => 'cancelled']);
                return $this->apiResponse(true, app()->getLocale() == 'ar'
                    ? 'عذراً، انتهت صلاحية هذا الحجز نظراً لتجاوز مهلة الـ 10 دقائق المحددة للدفع. يرجى إعادة البحث واختيار الغرفة مجدداً.'
                    : 'Sorry, this hotel booking has expired (10-minute payment limit). Please search and book again.', null, null, 400);
            }

            // ALWAYS compute authoritative amount from DB (ignore client-supplied amount)
            $amount = (float) ($bookingType === 'flight'
                ? ($booking->total_amount ?? 0)
                : ($booking->total_price ?? $booking->total_amount ?? 0));

            if ($amount <= 0) {
                return $this->apiResponse(true, __('Invalid booking amount. Unable to proceed.'), null, null, 422);
            }
            $request->merge(['amount' => $amount]);

            // Signed WebView URL valid for 2 hours (compatible with Flutter Mobile WebView)
            $paymentUrl = URL::temporarySignedRoute('payments.web.checkout', now()->addHours(2), [
                'booking_id' => $booking->id,
                'method' => $paymentType,
                'type' => $bookingType,
                'source' => 'api'
            ]);

            // Handle Bank Transfer Initiation instructions
            if ($paymentType === 'bank_transfer') {
                 return $this->apiResponse(false, __('Bank transfer instructions generated.'), [
                     'action' => 'webview',
                     'payment_url' => $paymentUrl
                 ]);
            }

            // Return the webview URL as the primary way to pay
            return $this->apiResponse(false, __('Checkout initialized successfully.'), [
                'action' => 'webview',
                'payment_url' => $paymentUrl
            ]);

        } catch (\Exception $e) {
            Log::error("Payment Initiation Error: " . $e->getMessage());
            $msg = config('app.debug') ? __('Failed to initialize payment: ') . $e->getMessage() : __('Failed to initialize payment.');
            return $this->apiResponse(true, $msg, null, null, 500);
        }
    }

    protected function initiateHyperPay(Request $request, $user)
    {
        $params = [];
        if ($request->order_id) {
            $params['merchantTransactionId'] = $request->order_id;
        } elseif ($request->booking_id) {
            $params['merchantTransactionId'] = strtoupper($request->booking_type) . '-' . $request->booking_id . '-' . time();
        }

        if ($user->email) {
            $params['customer.email'] = $user->email;
        }

        $result = $this->hyperPayService->prepareCheckout(
            $request->amount,
            $request->payment_type,
            $params
        );

        if ($result && isset($result['id'])) {
             // For Trips, if source is API, we might want to return the webview URL instead
             if ($request->booking_type === 'trip') {
                 $paymentUrl = URL::temporarySignedRoute('payments.web.checkout', now()->addHours(2), [
                    'booking_id' => $request->booking_id,
                    'method' => $request->payment_type,
                    'source' => 'api'
                 ]);
                 return $this->apiResponse(false, __('Checkout link generated successfully.'), [
                     'payment_url' => $paymentUrl
                 ]);
             }
            return $this->apiResponse(false, __('Checkout initialized successfully.'), $result);
        }

        throw new \Exception('HyperPay service returned error.');
    }

    protected function initiateTabby(Request $request, $user)
    {
        $data = [
            'amount' => $request->amount,
            'customer_name' => ($request->first_name && $request->last_name)
                                ? $request->first_name . ' ' . $request->last_name
                                : $user->name,
            'customer_email' => $request->email ?? $user->email,
            'customer_phone' => $request->phone ?? $user->phone,
            'order_id' => $request->order_id ?? (strtoupper($request->booking_type ?? 'OBJ') . '-' . ($request->booking_id ?? uniqid())),
            'callback_url' => route('payment.callback', ['gateway' => 'tabby']),
            'items' => [],
            'city' => $request->city,
            'address' => $request->address,
        ];

        if (!$data['customer_email'] || !$data['customer_phone'] || !$data['customer_name']) {
             throw new \Exception('Missing required customer data for Tabby (name, email, phone).');
        }

        $result = $this->tabbyService->initiateCheckout($data);
        
        if ($request->booking_type === 'trip') {
             $paymentUrl = URL::temporarySignedRoute('payments.web.checkout', now()->addHours(2), [
                'booking_id' => $request->booking_id,
                'method' => 'tabby',
                'source' => 'api'
             ]);
             return $this->apiResponse(false, __('Tabby link generated.'), [
                 'payment_url' => $paymentUrl
             ]);
        }

        return $this->apiResponse(false, __('Tabby checkout initialized.'), $result);
    }

    protected function initiateTamara(Request $request, $user)
    {
        $data = [
            'amount' => $request->amount,
            'customer_email' => $request->email ?? $user->email,
            'customer_phone' => $request->phone ?? $user->phone,
            'first_name' => $request->first_name ?? explode(' ', $user->name)[0],
            'last_name' => $request->last_name ?? (explode(' ', $user->name)[1] ?? 'User'),
            'order_id' => $request->order_id ?? (strtoupper($request->booking_type ?? 'OBJ') . '-' . ($request->booking_id ?? uniqid())),
            'callback_url' => route('payment.callback', ['gateway' => 'tamara']),
            'items' => [],
            'city' => $request->city,
            'address' => $request->address,
        ];

         if (!$data['customer_email'] || !$data['customer_phone']) {
             throw new \Exception('Missing required customer data for Tamara (email, phone).');
        }

        $result = $this->tamaraService->initiateCheckout($data);

        if ($request->booking_type === 'trip') {
             $paymentUrl = URL::temporarySignedRoute('payments.web.checkout', now()->addHours(2), [
                'booking_id' => $request->booking_id,
                'method' => 'tamara',
                'source' => 'api'
             ]);
             return $this->apiResponse(false, __('Tamara link generated.'), [
                 'payment_url' => $paymentUrl
             ]);
        }

        return $this->apiResponse(false, __('Tamara checkout initialized.'), $result);
    }

    /**
     * Submit Bank Transfer Receipt
     */
    #[OA\Post(
        path: '/api/payment/bank-transfer',
        summary: 'Submit bank transfer receipt',
        tags: ['Payment'],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    required: ['booking_id', 'receipt_image', 'sender_name'],
                    properties: [
                        new OA\Property(property: 'booking_id', type: 'integer'),
                        new OA\Property(property: 'receipt_image', type: 'string', format: 'binary'),
                        new OA\Property(property: 'sender_name', type: 'string'),
                        new OA\Property(property: 'notes', type: 'string'),
                    ]
                )
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Success")
        ]
    )]
    public function submitBankTransfer(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'booking_id' => 'required',
            'type' => 'required|string|in:trip', // STRICTLY Trip
            'receipt_image' => 'required|file|mimes:jpeg,png,jpg,pdf|max:5120',
            'sender_name' => 'required|string|max:255',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->apiResponse(true, __('Validation failed.'), $validator->errors(), null, 422);
        }

        try {
            $user = $request->user();
            
            if ($request->type !== 'trip' || !\App\Helpers\PaymentHelper::isMethodEnabled('bank_transfer', 'trip')) {
                 return $this->apiResponse(true, __('Bank transfer is currently unavailable for this booking.'), null, null, 403);
            }

            $booking = TripBooking::where('user_id', $user->id)->findOrFail($request->booking_id);

            if (in_array($booking->status, ['confirmed', 'paid'], true)) {
                return $this->apiResponse(true, __('This booking is already paid and confirmed.'), null, null, 400);
            }

            if ($booking->status === 'cancelled') {
                return $this->apiResponse(true, __('Cannot submit a bank transfer for a cancelled booking.'), null, null, 400);
            }

            $hasPendingTransfer = \App\Models\BankTransfer::where('trip_booking_id', $booking->id)
                ->where('status', 'pending')
                ->exists();
            if ($hasPendingTransfer) {
                return $this->apiResponse(true, __('يوجد إيصال حوالة بنكية قيد المراجعة بالفعل لهذا الحجز.'), null, null, 409);
            }

            // Handle File Upload (stored privately on local disk)
            $path = $request->file('receipt_image')->store('bank_transfers', 'local');

            // Create record
            $bankTransfer = \App\Models\BankTransfer::create([
                'trip_booking_id' => $booking->id,
                'user_id' => $user->id,
                'sender_name' => $request->sender_name,
                'receipt_image' => $path,
                'notes' => $request->notes,
                'status' => 'pending'
            ]);

            // Create History
            if (class_exists(\App\Models\BookingHistory::class)) {
                \App\Models\BookingHistory::create([
                    'trip_booking_id' => $booking->id,
                    'user_id' => $user->id,
                    'action' => 'bank_transfer_submitted',
                    'description' => __('Customer submitted bank transfer receipt.'),
                    'new_state' => TripBooking::STATE_AWAITING_PAYMENT,
                ]);
            }

            try {
                app(\App\Services\NotificationService::class)->sendToAdmins(
                    __('حوالة بنكية جديدة بانتظار المراجعة'),
                    __('قام العميل :sender برفع إيصال حوالة بنكية من التطبيق لحجز الرحلة #:id بانتظار الاعتماد.', [
                        'sender' => $request->sender_name,
                        'id' => $booking->id,
                    ]),
                    ['booking_id' => $booking->id, 'bank_transfer_id' => $bankTransfer->id, 'type' => 'bank_transfer'],
                    \App\Models\Notification::TYPE_ADMIN_ALERT,
                    true,
                    route('admin.bank-transfers.index')
                );
            } catch (\Throwable $e) {
                Log::warning("Failed to notify admins of API bank transfer for Booking #{$booking->id}: " . $e->getMessage());
            }

            return $this->apiResponse(false, __('Bank transfer submitted successfully. It will be reviewed by admin soon.'), $bankTransfer);

        } catch (\Exception $e) {
            Log::error("Bank Transfer Error: " . $e->getMessage());
            $msg = config('app.debug') ? __('Failed to submit transfer: ') . $e->getMessage() : __('Failed to submit transfer.');
            return $this->apiResponse(true, $msg, null, null, 500);
        }
    }

    /**
     * Verify Payment Status
     */
    #[OA\Post(
        path: "/api/payment/verify",
        summary: "Verify payment status",
        operationId: "verifyPayment",
        description: "Checks the status of a payment.",
        tags: ["Payment"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "Accept-Language", in: "header", required: false, schema: new OA\Schema(type: "string", default: "en"))
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["payment_type"], // checkout_id might be payment_id for others
                properties: [
                    new OA\Property(property: "payment_type", type: "string", enum: ["mada", "visa_master", "apple_pay", "tabby", "tamara"]),
                    new OA\Property(property: "checkout_id", type: "string", description: "Required for HyperPay"),
                    new OA\Property(property: "payment_id", type: "string", description: "Required for Tabby/Tamara"),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Payment status retrieved"),
            new OA\Response(response: 400, description: "Payment Failed")
        ]
    )]
    public function verify(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'payment_type' => 'required|string|in:mada,visa_master,apple_pay,tabby,tamara,tap',
            'checkout_id' => 'required_if:payment_type,mada,visa_master,apple_pay', // HyperPay
            'payment_id' => 'required_if:payment_type,tabby,tamara,tap', // Tabby/Tamara/Tap ID
        ]);

        if ($validator->fails()) {
            return $this->apiResponse(true, __('Validation failed.'), $validator->errors(), null, 422);
        }

        try {
            $type = $request->payment_type;

            if ($type === 'tabby') {
                $result = $this->tabbyService->verifyPayment($request->payment_id);
                $status = $result['status'] ?? 'unknown';

                if ($status == 'authorized' || $status == 'closed') {
                     $bookingRef = $result['order']['reference_id'] ?? null;
                     $paidAmount = isset($result['amount']) ? (float) $result['amount'] : null;
                     $paidCurrency = $result['currency'] ?? null;
                     $this->updateBookingStatus($bookingRef, (string) $request->payment_id, 'tabby', 'installments', $paidAmount, $result, $request->user(), $paidCurrency);

                     return $this->apiResponse(false, __('Payment successful.'), $result);
                }
                return $this->apiResponse(true, __('Payment failed or pending.'), $result, null, 400);
            }

            if ($type === 'tamara') {
                $result = $this->tamaraService->verifyPayment($request->payment_id);
                $status = $result['status'] ?? 'unknown';

                 if ($status == 'authorised' || $status == 'fully_captured') {
                     $bookingRef = $result['order_reference_id'] ?? null;
                     $paidAmount = isset($result['authorized_amount']['amount'])
                         ? (float) $result['authorized_amount']['amount']
                         : (isset($result['total_amount']['amount']) ? (float) $result['total_amount']['amount'] : null);
                     $paidCurrency = $result['authorized_amount']['currency']
                         ?? ($result['total_amount']['currency'] ?? null);
                     $this->updateBookingStatus($bookingRef, (string) $request->payment_id, 'tamara', 'installments', $paidAmount, $result, $request->user(), $paidCurrency);

                     return $this->apiResponse(false, __('Payment successful.'), $result);
                }
                return $this->apiResponse(true, __('Payment failed or pending.'), $result, null, 400);
            }

            if ($type === 'tap') {
                $result = $this->tapService->verifyPayment($request->payment_id);
                $status = strtoupper($result['status'] ?? 'UNKNOWN');

                if ($status == 'CAPTURED' || $status == 'AUTHORIZED') {
                    $bookingRef = $result['metadata']['order_id'] ?? null;
                    $paidAmount = isset($result['amount']) ? (float) $result['amount'] : null;
                    $paidCurrency = $result['currency'] ?? null;
                    $this->updateBookingStatus($bookingRef, (string) $request->payment_id, 'tap', 'card', $paidAmount, $result, $request->user(), $paidCurrency);

                    return $this->apiResponse(false, __('Payment successful.'), $result);
                }
                return $this->apiResponse(true, __('Payment failed or pending.'), $result, null, 400);
            }

            // HyperPay Logic
            return $this->verifyHyperPay($request);

        } catch (\Exception $e) {
             Log::error("API Payment Verify Error: " . $e->getMessage());
             $code = in_array((int) $e->getCode(), [400, 403, 409], true) ? (int) $e->getCode() : 500;
             $msg = ($code < 500 || config('app.debug')) ? $e->getMessage() : __('Payment verification failed.');
             return $this->apiResponse(true, $msg, null, null, $code);
        }
    }

    protected function verifyHyperPay(Request $request)
    {
        $result = $this->hyperPayService->getPaymentStatus($request->checkout_id, $request->payment_type);

        if ($result && isset($result['result']['code'])) {
            $isSuccess = $this->hyperPayService->isSuccessful($result['result']['code']);

            if ($isSuccess) {
                $bookingRef = $result['merchantTransactionId'] ?? null;
                $paidAmount = isset($result['amount']) ? (float) $result['amount'] : null;
                $paidCurrency = $result['currency'] ?? null;
                $this->updateBookingStatus($bookingRef, (string) $request->checkout_id, 'hyperpay', $request->payment_type, $paidAmount, $result, $request->user(), $paidCurrency);

                return $this->apiResponse(false, __('Payment successful.'), $result);
            }

            return $this->apiResponse(true, $result['result']['description'] ?? __('Payment failed.'), $result, null, 400);
        }

        throw new \Exception('HyperPay verification failed.');
    }

    protected function updateBookingStatus(
        $bookingRef,
        ?string $transactionId = null,
        string $gateway = 'gateway',
        string $method = 'card',
        ?float $paidAmount = null,
        array $gatewayResponse = [],
        $user = null,
        ?string $paidCurrency = null
    ) {
        $type = 'flight';
        $id = null;
        $booking = null;

        // 1. Prefer Payment log binding if transaction_id is known
        if ($transactionId) {
            $existingPayment = Payment::where('transaction_id', $transactionId)->first();
            if ($existingPayment && $existingPayment->payable) {
                $booking = $existingPayment->payable;
                if ($booking instanceof HotelBooking) $type = 'hotel';
                elseif ($booking instanceof TripBooking) $type = 'trip';
                else $type = 'flight';
            }
        }

        // 2. Fallback to gateway order reference parsing
        if (!$booking && $bookingRef) {
            if (preg_match('/^(TRIP|HOTEL|FLIGHT)-BOOKING-(\d+)/i', $bookingRef, $m)) {
                $type = strtolower($m[1]);
                $id = (int) $m[2];
            } elseif (preg_match('/^(TRIP|HOTEL|FLIGHT)-(\d+)/i', $bookingRef, $m)) {
                $type = strtolower($m[1]);
                $id = (int) $m[2];
            }

            if ($id) {
                $booking = $this->resolveBooking($id, $type);
            } else {
                $booking = \App\Models\Booking::where('booking_reference', $bookingRef)->first()
                    ?? FlightBooking::where('id', $bookingRef)->first()?->booking;
            }
        }

        if (!$booking) {
            return;
        }

        // Enforce ownership if authenticated user triggered verify
        if ($user && ($user->user_type ?? null) !== 'admin' && (int) $booking->user_id !== (int) $user->id) {
            throw new \Exception(__('Unauthorized access to this booking payment.'), 403);
        }

        // Verify paid amount & currency against DB booking total
        $expectedAmount = (float) ($type === 'flight'
            ? ($booking->total_amount ?? 0)
            : ($booking->total_price ?? $booking->total_amount ?? 0));
        $expectedCurrency = strtoupper((string) ($booking->currency ?? 'SAR'));

        if ($paidCurrency !== null && $paidCurrency !== '' && strtoupper($paidCurrency) !== $expectedCurrency) {
            throw new \Exception(__('Payment currency does not match booking currency.'), 400);
        }

        if ($expectedAmount > 0 && ($paidAmount === null || ($paidAmount + 0.10) < $expectedAmount)) {
            throw new \Exception(__('Paid amount does not match booking total.'), 400);
        }

        $shouldFinalize = false;
        $modelClass = get_class($booking);

        DB::transaction(function () use (
            $booking,
            $modelClass,
            $type,
            $bookingRef,
            $transactionId,
            $gateway,
            $method,
            $paidAmount,
            $expectedAmount,
            $expectedCurrency,
            $gatewayResponse,
            &$shouldFinalize
        ) {
            $lockedPayment = null;
            if ($transactionId) {
                $lockedPayment = Payment::where('transaction_id', $transactionId)->lockForUpdate()->first();
                if ($lockedPayment && $lockedPayment->payable_id && (int) $lockedPayment->payable_id !== (int) $booking->id) {
                    throw new \Exception(__('Transaction already used for another booking.'), 403);
                }
            }

            $lockedBooking = $modelClass::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            if ($lockedBooking->status === 'cancelled' && (!$lockedPayment || $lockedPayment->status !== 'paid')) {
                throw new \Exception(__('Cannot confirm payment for a cancelled booking.'), 409);
            }

            if ($transactionId) {
                Payment::updateOrCreate(
                    ['transaction_id' => $transactionId],
                    [
                        'payable_id' => $lockedBooking->id,
                        'payable_type' => $modelClass,
                        'trip_booking_id' => $lockedBooking instanceof TripBooking ? $lockedBooking->id : null,
                        'user_id' => $lockedBooking->user_id,
                        'payment_gateway' => $gateway,
                        'payment_method' => $method,
                        'amount' => $paidAmount ?? $expectedAmount,
                        'currency' => $expectedCurrency,
                        'status' => 'paid',
                        'raw_response' => $gatewayResponse,
                    ]
                );

                Payment::where('payable_type', $modelClass)
                    ->where('payable_id', $lockedBooking->id)
                    ->where('status', 'pending')
                    ->where('transaction_id', '!=', $transactionId)
                    ->update(['status' => 'failed']);
            }

            if (!in_array($lockedBooking->status, ['paid', 'confirmed'], true)) {
                if ($type === 'hotel' && !empty($lockedBooking->supplier_confirmation_num)) {
                    $lockedBooking->update(['status' => 'confirmed', 'updated_at' => now()]);
                    Log::info("Booking {$bookingRef} of type {$type} marked as CONFIRMED directly via Payment Gateway");
                } else {
                    $lockedBooking->update(['status' => 'paid', 'updated_at' => now()]);
                    Log::info("Booking {$bookingRef} of type {$type} marked as PAID via Payment Gateway");
                }
                $shouldFinalize = true;
            }
        });

        if ($shouldFinalize) {
            if ($type === 'wallet_topup') {
                $lockedTopUp = $booking->fresh();
                $walletService = app(\App\Services\WalletService::class);
                $tx = $walletService->creditOnce(
                    $lockedTopUp->wallet_id,
                    (float) $lockedTopUp->amount,
                    __('Electronic wallet top-up (:ref)', ['ref' => $lockedTopUp->reference]),
                    \App\Models\WalletTopUp::class,
                    $lockedTopUp->id
                );
                $lockedTopUp->update(['credited_at' => $lockedTopUp->credited_at ?? now()]);
                if ($tx && $lockedTopUp->user) {
                    try {
                        app(\App\Services\NotificationService::class)->sendToUser(
                            $lockedTopUp->user,
                            \App\Models\Notification::TYPE_WALLET_TRANSACTION,
                            __('Wallet Top-Up Successful'),
                            __('Amount :amount :currency has been added to your wallet.', [
                                'amount' => $lockedTopUp->amount,
                                'currency' => $lockedTopUp->currency,
                            ]),
                            ['topup_id' => $lockedTopUp->id, 'reference' => $lockedTopUp->reference]
                        );
                    } catch (\Throwable $e) {
                        Log::warning('Wallet top-up push failed: ' . $e->getMessage());
                    }
                }
                return;
            }

            app(\App\Http\Controllers\Web\PaymentWebController::class)
                ->triggerPostPaymentFinalization($booking->fresh(), $type, $gateway);
            return;
        }

        // Send payment success notification to user (and admin/agent for trip bookings)
        try {
            $freshBooking = $booking->fresh(['user']);
            if ($freshBooking && $freshBooking->user) {
                $notifService = app(\App\Services\NotificationService::class);
                $typeLabels = [
                    'flight' => __('Flight'),
                    'hotel'  => __('Hotel'),
                    'trip'   => __('Trip Package'),
                ];
                $notifService->sendToUser(
                    $freshBooking->user,
                    \App\Models\Notification::TYPE_PAYMENT_SUCCESS,
                    __('Payment Confirmed'),
                    __('Your :type booking #:id has been paid successfully via :gateway.', [
                        'type'    => $typeLabels[$type] ?? ucfirst($type),
                        'id'      => $freshBooking->id,
                        'gateway' => strtoupper($gateway),
                    ]),
                    ['booking_id' => $freshBooking->id, 'type' => $type]
                );

                if ($type === 'trip') {
                    $freshBooking->loadMissing('trip');
                    $tripTitle = $freshBooking->trip->title ?? ('#' . $freshBooking->id);
                    $notifService->sendToAdmins(
                        __('حجز رحلة جديد مدفوع #:id', ['id' => $freshBooking->id]),
                        __('تم تأكيد دفع حجز رحلة (:trip) من التطبيق عبر :gateway.', [
                            'trip' => $tripTitle,
                            'gateway' => strtoupper($gateway),
                        ]),
                        ['booking_id' => $freshBooking->id, 'type' => 'trip']
                    );
                    if (!empty($freshBooking->trip->company_id)) {
                        $notifService->sendToCompanyAgents(
                            (int) $freshBooking->trip->company_id,
                            __('حجز جديد مؤكد على رحلتكم #:id', ['id' => $freshBooking->id]),
                            __('تم تأكيد دفع حجز جديد على رحلة (:trip) — يرجى مراجعة الطلب ورفع التذاكر.', [
                                'trip' => $tripTitle,
                            ]),
                            ['booking_id' => $freshBooking->id, 'type' => 'trip']
                        );
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning("Api\\PaymentController: Failed to send payment notification: " . $e->getMessage());
        }
    }


    /**
     * Centralized callback handler that provides a server-side landing page
     */
    public function handleCallback(Request $request)
    {
        $gateway = (string) ($request->gateway ?? '');
        $status = (string) ($request->status ?? '');
        $paymentId = (string) ($request->payment_id ?? $request->tap_id ?? $request->id ?? '');

        $callbackPayload = [
            'success' => true,
            'status' => $status,
            'payment_id' => $paymentId,
            'gateway' => $gateway,
            'message' => 'تمت عملية الدفع بنجاح',
        ];

        return response()->view('payments.api_callback', [
            'gateway' => $gateway,
            'status' => $status,
            'paymentId' => $paymentId,
            'callbackPayload' => $callbackPayload,
        ]);
    }
}
