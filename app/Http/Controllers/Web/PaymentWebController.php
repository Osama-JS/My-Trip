<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\TripBooking;
use App\Models\HotelBooking;
use App\Models\Booking;
use App\Models\FlightBooking;
use App\Models\BankTransfer;
use App\Models\BankAccount;
use App\Services\HyperPayService;
use App\Services\TabbyPaymentService;
use App\Services\TamaraPaymentService;
use App\Traits\HotelBookingFinalizer;
use App\Traits\FlightBookingFinalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Payment;
use App\Traits\PaymentLogTrait;
use App\Services\NotificationService;

class PaymentWebController extends Controller
{
   use PaymentLogTrait, HotelBookingFinalizer, FlightBookingFinalizer;

    protected $hyperPayService;
    protected $tabbyService;
    protected $tamaraService;
    protected $tapService;
    protected $notificationService;

    public function __construct(
        HyperPayService $hyperPayService,
        TabbyPaymentService $tabbyService,
        TamaraPaymentService $tamaraService,
        \App\Services\TapPaymentService $tapService,
        NotificationService $notificationService
    ) {
        $this->hyperPayService = $hyperPayService;
        $this->tabbyService = $tabbyService;
        $this->tamaraService = $tamaraService;
        $this->tapService = $tapService;
        $this->notificationService = $notificationService;
    }

    /**
     * Show the unified checkout page
     */
    public function checkout(Request $request, $booking_id, $method)
    {
        try {
            $type = $request->get('type', 'trip');
            $booking = $this->resolveBooking($booking_id, $type);

            if (!$booking) {
                return redirect()->route('payments.web.failure', ['error' => __('Invalid booking type or ID')]);
            }

            if (!$this->authorizeCheckoutAccess($request, $booking, $type)) {
                abort(403, __('Unauthorized access to this booking checkout.'));
            }
            $this->rememberCheckoutSession($booking, $type);

            // Basic validation
            if (in_array($booking->status, ['paid', 'confirmed'], true)) {
                return redirect()->route('payments.web.success', ['booking_id' => $booking->id, 'type' => $type]);
            }

            if ($booking->status === 'cancelled') {
                return redirect()->route('payments.web.failure', [
                    'error' => __('لا يمكن إتمام الدفع لحجز ملغي أو منتهي الصلاحية. يرجى إعادة الحجز من جديد.'),
                    'source' => $request->source,
                ]);
            }

            if (!\App\Helpers\PaymentHelper::isMethodEnabled((string) $method, $type)) {
                return redirect()->route('payments.web.failure', [
                    'error' => __('طريقة الدفع المختارة غير متاحة حالياً.'),
                    'source' => $request->source,
                ]);
            }

            // [STRICT] Hotel Expiry Check: Cannot pay for hotel bookings older than 10 minutes
            if ($type === 'hotel' && $booking->status === 'pending' && $booking->created_at->diffInMinutes(now()) >= 10) {
                $booking->update(['status' => 'cancelled']);
                Log::info("HotelBooking #{$booking_id} marked as CANCELLED at checkout due to expiry.");
                return redirect()->route('customer.bookings.show', ['id' => $booking_id, 'type' => 'hotel'])
                    ->with('error', __('تنتهي صلاحية حجز الفندق بعد 10 دقائق من إنشائه. يرجى البحث والحجز من جديد. (Session Expired)'));
            }

            // [STRICT] Flight Expiry Check: Cannot pay if TicketingTimeLimit is reached
            if ($type === 'flight' && $booking->status === 'pending' && $booking->ticketing_time_limit && now()->greaterThan($booking->ticketing_time_limit)) {
                $booking->update(['status' => 'cancelled']);
                Log::info("FlightBooking #{$booking_id} marked as CANCELLED at checkout due to ticketing time limit.");
                return redirect()->route('customer.bookings.show', ['id' => $booking_id, 'type' => 'flight'])
                    ->with('error', __('انتهت مهلة الدفع الخاصة بحجز الطيران. يرجى البحث والحجز من جديد لضمان توافر السعر والمقاعد. (PNR Expired)'));
            }

            $user = $booking->user;

            // Prepare dynamic data for the view
            $data = [
                'booking' => $booking,
                'booking_type' => $type,
                'user' => $user,
                'method' => $method,
                'amount' => $type === 'flight' ? $booking->total_amount : $booking->total_price,
                'source' => $request->source,
                'bankAccounts' => $method === 'bank_transfer' ? BankAccount::where('is_active', true)->get() : [],
            ];

            // Add specific details for the view
            if ($type === 'trip') {
                $data['title'] = $booking->trip->title ?? 'Trip Booking';
            } elseif ($type === 'hotel') {
                $data['title'] = $booking->hotel_name ?? 'Hotel Booking';
            } elseif ($type === 'flight') {
                $data['title'] = 'Flight Booking #' . $booking->booking_reference;
            }

            // If HyperPay, we might need a checkout_id immediately to load the widget
            if (in_array($method, ['mada', 'visa_master', 'apple_pay'])) {
                // Simulation mode ONLY when PAYMENT_SIMULATION=true AND non-production environment
                if (config('services.payment.simulation', false) && app()->environment('local', 'testing')) {
                    $fakeId = 'SIM-' . strtoupper(uniqid());
                    $data['checkout_id']  = null;           // No real widget
                    $data['sim_mode']     = true;
                    $data['sim_ref']      = $fakeId;
                    Log::info("Payment Simulation Mode — skipping HyperPay. Ref: {$fakeId}");
                } else {
                    $checkoutResult = $this->prepareHyperPayCheckout($booking, $method, $request, $type);
                    $checkoutId = $checkoutResult['id'] ?? null;
                    $data['checkout_id'] = $checkoutId;

                    if ($checkoutId) {
                        $this->logPendingPayment($booking, 'hyperpay', $method, $checkoutId, $data['amount'], $checkoutResult);
                    }
                }
            }

            return view('payments.checkout', $data);

        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error("Web Checkout Error: " . $e->getMessage());
            $msg = config('app.debug') ? $e->getMessage() : __('Unable to load payment checkout. Please try again.');
            return redirect()->route('payments.web.failure', ['error' => $msg]);
        }
    }

    /**
     * Authorize access to a booking's checkout/payment endpoints via:
     * 1. Authenticated booking owner or Admin
     * 2. Valid temporary signed URL (used by Flutter Mobile WebView)
     * 3. Authorized session token set during signed checkout load
     */
    protected function authorizeCheckoutAccess(Request $request, $booking, string $type): bool
    {
        if (auth()->check()) {
            $user = auth()->user();
            if (($user->user_type ?? null) === 'admin' || (method_exists($user, 'isAdmin') && $user->isAdmin())) {
                return true;
            }
            if ((int) $user->id === (int) $booking->user_id) {
                return true;
            }
        }

        if ($request->hasValidSignature()) {
            return true;
        }

        $sessionOwner = session($this->checkoutSessionKey($type, $booking->id));
        if ($sessionOwner !== null && (int) $sessionOwner === (int) $booking->user_id) {
            return true;
        }

        return false;
    }

    protected function rememberCheckoutSession($booking, string $type): void
    {
        if (session()->isStarted()) {
            session([$this->checkoutSessionKey($type, $booking->id) => (int) $booking->user_id]);
        }
    }

    protected function checkoutSessionKey(string $type, $bookingId): string
    {
        return "authorized_checkout_{$type}_{$bookingId}";
    }

    protected function resolveBooking($id, $type)
    {
        switch ($type) {
            case 'hotel':
                return HotelBooking::with('user')->where('id', $id)->first();
            case 'flight':
                return Booking::with(['user', 'flightBooking', 'passengers'])->where('id', $id)->first()
                    ?? Booking::with(['user', 'flightBooking', 'passengers'])->whereHas('flightBooking', fn($q) => $q->where('id', $id))->first()
                    ?? FlightBooking::with(['user', 'booking.passengers'])->find($id)?->booking;
            case 'wallet_topup':
                return \App\Models\WalletTopUp::with('user')->find($id);
            case 'trip':
            default:
                return TripBooking::with(['trip', 'user'])->where('id', $id)->first();
        }
    }

    /**
     * Handle Tamara/Tabby redirection initiation from the web page
     */
    public function initiateRedirect(Request $request)
    {
        $request->validate([
            'booking_id' => 'required',
            'method' => 'required|string|in:tamara,tabby,tap',
            'type' => 'nullable|string|in:trip,hotel,flight',
            'source' => 'nullable|string',
        ]);

        try {
            $type = $request->get('type', 'trip');
            $booking = $this->resolveBooking($request->booking_id, $type);
            
            if (!$booking) {
                return response()->json(['error' => true, 'message' => 'Booking not found'], 404);
            }

            if (!$this->authorizeCheckoutAccess($request, $booking, $type)) {
                return response()->json(['error' => true, 'message' => __('Unauthorized access to this booking.')], 403);
            }

            $method = $request->input('method');

            if (!\App\Helpers\PaymentHelper::isMethodEnabled((string) $method, $type)) {
                return response()->json([
                    'error' => true,
                    'message' => __('طريقة الدفع المختارة غير متاحة حالياً.')
                ], 403);
            }

            if (in_array($booking->status, ['paid', 'confirmed'], true)) {
                return response()->json([
                    'error' => true,
                    'message' => __('هذا الحجز مدفوع ومؤكد بالفعل.')
                ], 400);
            }

            if ($booking->status === 'cancelled') {
                return response()->json([
                    'error' => true,
                    'message' => __('لا يمكن الدفع لحجز ملغي أو منتهي الصلاحية. يرجى إعادة الحجز من جديد.')
                ], 400);
            }

            // [STRICT] Hotel Expiry Check: Cannot initiate payment for hotel bookings older than 10 minutes
            if ($type === 'hotel' && $booking->status === 'pending' && $booking->created_at && $booking->created_at->diffInMinutes(now()) >= 10) {
                $booking->update(['status' => 'cancelled']);
                return response()->json([
                    'error' => true,
                    'message' => __('تنتهي صلاحية حجز الفندق بعد 10 دقائق من إنشائه. يرجى البحث والحجز من جديد. (Session Expired)')
                ], 403);
            }

            // [STRICT] Flight Expiry Check: Cannot initiate payment if expired
            if ($type === 'flight' && $booking->status === 'pending' && $booking->ticketing_time_limit && now()->greaterThan($booking->ticketing_time_limit)) {
                $booking->update(['status' => 'cancelled']);
                return response()->json([
                    'error' => true, 
                    'message' => __('انتهت مهلة الدفع. يرجى إعادة الحجز. (PNR Expired)')
                ], 403);
            }

            $user = $booking->user;

            // Simulation mode ONLY when PAYMENT_SIMULATION=true AND non-production environment
            if (config('services.payment.simulation', false) && app()->environment('local', 'testing')) {
                $fakeRef = 'SIM-' . strtoupper($method) . '-' . strtoupper(uniqid());
                Log::info("Payment {$method} Simulation Mode — Ref: {$fakeRef}");
                
                return response()->json([
                    'checkout_url' => route('payments.web.success', [
                        'booking_id' => $booking->id,
                        'transaction_id' => $fakeRef,
                        'source' => 'simulation',
                        'type' => $type
                    ]),
                    'id' => $fakeRef,
                    'status' => 'initiated'
                ]);
            }

            if ($method === 'tabby') {
                return $this->initiateTabby($booking, $user, $request, $type);
            }

            if ($method === 'tamara') {
                return $this->initiateTamara($booking, $user, $request, $type);
            }

            if ($method === 'tap') {
                return $this->initiateTap($booking, $user, $request, $type);
            }

        } catch (\Exception $e) {
            Log::error("initiateRedirect Exception: " . $e->getMessage());
            $msg = config('app.debug') ? $e->getMessage() : __('Unable to initiate payment gateway.');
            return response()->json(['error' => true, 'message' => $msg], 500);
        }
    }

    protected function prepareHyperPayCheckout($booking, $method, $request, $type)
    {
        $amount = $type === 'flight' ? $booking->total_amount : $booking->total_price;
        $params = [
            'merchantTransactionId' => strtoupper($type) . '-BOOKING-' . $booking->id . '-' . time(),
        ];

        $customerParams = $this->hyperPayService->buildCustomerParams([
            'email' => $booking->user->email ?? $booking->contact_email,
            'first_name' => $booking->user->first_name ?? $booking->user->full_name ?? 'Guest',
            'last_name' => $booking->user->last_name ?? 'User',
            'street' => $booking->user->address ?? 'Saudi Arabia',
            'city' => $booking->user->city ?? 'Riyadh',
            'state' => $booking->user->state ?? 'Riyadh',
            'country' => $booking->user->country_code ?? 'SA',
            'postcode' => $booking->user->postcode ?? '12345',
        ]);

        $params = array_merge($params, $customerParams);

        return $this->hyperPayService->prepareCheckout(
            $amount,
            $method,
            $params
        );
    }

    protected function initiateTabby($booking, $user, $request, $type)
    {
        $amount = $type === 'flight' ? $booking->total_amount : $booking->total_price;
        $title = 'Booking';
        if ($type === 'trip') $title = $booking->trip->title ?? 'Trip';
        elseif ($type === 'hotel') $title = $booking->hotel_name ?? 'Hotel';
        elseif ($type === 'flight') $title = 'Flight #' . $booking->booking_reference;

        $data = [
            'amount' => $amount,
            'customer_name' => $user->full_name ?? ($user->first_name . ' ' . $user->last_name),
            'customer_email' => $user->email ?? $booking->contact_email,
            'customer_phone' => $user->phone ?? $booking->contact_phone,
            'order_id' => strtoupper($type) . '-BOOKING-' . $booking->id . '-' . time(),
            'callback_url' => route('payments.web.callback', [
                'payment_type' => 'tabby',
                'source' => $request->source,
                'type' => $type,
                'booking_id' => $booking->id,
            ]),
            'items' => [
                [
                    'title' => $title,
                    'quantity' => 1,
                    'unit_price' => $amount,
                ]
            ],
            'city' => $user->city ?? 'Riyadh',
            'address' => $user->address ?? 'Saudi Arabia',
        ];

        $result = $this->tabbyService->initiateCheckout($data);

        if ($result['payment_id'] ?? null) {
            $this->logPendingPayment($booking, 'tabby', 'installments', $result['payment_id'], $amount, $result);
        }

        return response()->json($result);
    }

    protected function initiateTamara($booking, $user, $request, $type)
    {
        $amount = $type === 'flight' ? $booking->total_amount : $booking->total_price;
        $title = 'Booking';
        if ($type === 'trip') $title = $booking->trip->title ?? 'Trip';
        elseif ($type === 'hotel') $title = $booking->hotel_name ?? 'Hotel';
        elseif ($type === 'flight') $title = 'Flight #' . $booking->booking_reference;

        $data = [
            'amount' => $amount,
            'customer_email' => $user->email ?? $booking->contact_email,
            'customer_phone' => $user->phone ?? $booking->contact_phone,
            'first_name' => $user->first_name ?? $user->full_name ?? 'Guest',
            'last_name' => $user->last_name ?? 'User',
            'order_id' => strtoupper($type) . '-BOOKING-' . $booking->id . '-' . time(),
            'callback_url' => route('payments.web.callback', [
                'payment_type' => 'tamara',
                'source'       => $request->source,
                'type'         => $type,
                'booking_id'   => $booking->id,  // ← so callback_processing knows which booking to confirm
            ]),
            'items' => [
                [
                    'name' => $title,
                    'quantity' => 1,
                    'total_amount' => [
                        'amount' => $amount,
                        'currency' => 'SAR'
                    ],
                    'type' => ucfirst($type),
                    'reference_id' => (string) $booking->id
                ]
            ],
            'city' => $user->city ?? 'Riyadh',
            'address' => $user->address ?? 'Saudi Arabia',
        ];

        $result = $this->tamaraService->initiateCheckout($data);

        if ($result['order_id'] ?? null) {
            $this->logPendingPayment($booking, 'tamara', 'installments', $result['order_id'], $amount, $result);
        }

        return response()->json($result);
    }

    /**
     * Public payment verification endpoint (called from browser callback_processing page).
     * No Sanctum token required — session CSRF only.
     */
    public function webVerify(Request $request)
    {
        $request->validate([
            'payment_type' => 'required|string|in:mada,visa_master,apple_pay,tabby,tamara,tap',
            'payment_id'   => 'nullable|string|max:191',
            'checkout_id'  => 'nullable|string|max:191',
            'booking_id'   => 'nullable',
            'type'         => 'nullable|string|in:trip,hotel,flight',
        ]);

        try {
            $paymentType = $request->payment_type;
            $type        = $request->get('type', 'trip');

            Log::info("WebVerify: Initiating payment verification via {$paymentType}", [
                'booking_id' => $request->booking_id,
                'type' => $type,
                'payment_id' => $request->payment_id,
                'checkout_id' => $request->checkout_id,
            ]);

            // ── Tamara ────────────────────────────────────────────────────────
            if ($paymentType === 'tamara') {
                $orderId = $request->payment_id ?? $request->order_id;
                if (!$orderId) {
                    return response()->json(['error' => true, 'message' => 'Missing Tamara order_id'], 422);
                }

                $result = $this->tamaraService->verifyPayment($orderId);
                $status = $result['status'] ?? 'unknown';

                if (in_array($status, ['authorised', 'fully_captured'], true)) {
                    $gatewayRef = $result['order_reference_id'] ?? null;
                    $paidAmount = isset($result['authorized_amount']['amount'])
                        ? (float) $result['authorized_amount']['amount']
                        : (isset($result['total_amount']['amount']) ? (float) $result['total_amount']['amount'] : null);
                    $paidCurrency = $result['authorized_amount']['currency']
                        ?? ($result['total_amount']['currency'] ?? null);

                    return $this->completeVerifiedPayment(
                        $request,
                        'tamara',
                        'installments',
                        (string) $orderId,
                        $gatewayRef,
                        $paidAmount,
                        $paidCurrency,
                        $result,
                        $status,
                        $type
                    );
                }

                Log::warning("Tamara: Unexpected status '{$status}' for order {$orderId}");
                $this->markPaymentAttemptFailed((string) $orderId, $result);
                return response()->json(['error' => true, 'message' => 'Payment not authorised. Status: ' . $status], 400);
            }

            // ── Tabby ─────────────────────────────────────────────────────────
            if ($paymentType === 'tabby') {
                $paymentId = $request->payment_id;
                if (!$paymentId) {
                    return response()->json(['error' => true, 'message' => 'Missing Tabby payment_id'], 422);
                }

                $result = $this->tabbyService->verifyPayment($paymentId);
                $status = $result['status'] ?? 'unknown';

                if (in_array($status, ['authorized', 'closed'], true)) {
                    $gatewayRef = $result['order']['reference_id'] ?? null;
                    $paidAmount = isset($result['amount']) ? (float) $result['amount'] : null;
                    $paidCurrency = $result['currency'] ?? null;

                    return $this->completeVerifiedPayment(
                        $request,
                        'tabby',
                        'installments',
                        (string) $paymentId,
                        $gatewayRef,
                        $paidAmount,
                        $paidCurrency,
                        $result,
                        $status,
                        $type
                    );
                }

                $this->markPaymentAttemptFailed((string) $paymentId, $result);
                return response()->json(['error' => true, 'message' => 'Payment not authorized. Status: ' . $status], 400);
            }

            // ── Tap ───────────────────────────────────────────────────────────
            if ($paymentType === 'tap') {
                $paymentId = $request->payment_id;
                if (!$paymentId) {
                    return response()->json(['error' => true, 'message' => 'Missing Tap payment_id'], 422);
                }

                $result = $this->tapService->verifyPayment($paymentId);
                $status = strtoupper($result['status'] ?? 'UNKNOWN');

                if (in_array($status, ['CAPTURED', 'AUTHORIZED'], true)) {
                    $gatewayRef = $result['metadata']['order_id'] ?? ($result['reference']['order'] ?? null);
                    $paidAmount = isset($result['amount']) ? (float) $result['amount'] : null;
                    $paidCurrency = $result['currency'] ?? null;

                    return $this->completeVerifiedPayment(
                        $request,
                        'tap',
                        'card',
                        (string) $paymentId,
                        $gatewayRef,
                        $paidAmount,
                        $paidCurrency,
                        $result,
                        $status,
                        $type
                    );
                }

                $this->markPaymentAttemptFailed((string) $paymentId, $result);
                return response()->json(['error' => true, 'message' => 'Payment not captured. Status: ' . $status], 400);
            }

            // ── HyperPay ──────────────────────────────────────────────────────
            $checkoutId = $request->checkout_id;
            if (!$checkoutId) {
                return response()->json(['error' => true, 'message' => 'Missing checkout_id for HyperPay'], 422);
            }

            $result = $this->hyperPayService->getPaymentStatus($checkoutId, $paymentType);

            if (!$result) {
                Log::error("WebVerify (HyperPay): Failed to get payment status for CheckoutID: {$checkoutId}");
                return response()->json(['error' => true, 'message' => 'Failed to retrieve payment status from gateway.'], 400);
            }

            $code      = $result['result']['code'] ?? '';
            $isSuccess = $this->hyperPayService->isSuccessful($code);

            if ($isSuccess) {
                $gatewayRef = $result['merchantTransactionId'] ?? null;
                $paidAmount = isset($result['amount']) ? (float) $result['amount'] : null;
                $paidCurrency = $result['currency'] ?? null;

                return $this->completeVerifiedPayment(
                    $request,
                    'hyperpay',
                    $paymentType,
                    (string) $checkoutId,
                    $gatewayRef,
                    $paidAmount,
                    $paidCurrency,
                    $result,
                    $code,
                    $type
                );
            }

            $this->markPaymentAttemptFailed((string) $checkoutId, $result);
            return response()->json(['error' => true, 'message' => $result['result']['description'] ?? 'Payment failed.'], 400);

        } catch (\Exception $e) {
            Log::error('webVerify Exception: ' . $e->getMessage());
            $msg = config('app.debug') ? $e->getMessage() : __('Payment verification failed.');
            return response()->json(['error' => true, 'message' => $msg], 500);
        }
    }

    /**
     * Authoritatively bind a gateway-verified transaction to its true booking,
     * prevent cross-booking replay/hijack and amount tampering, and finalize idempotently.
     */
    protected function completeVerifiedPayment(
        Request $request,
        string $gateway,
        string $method,
        string $transactionId,
        ?string $gatewayOrderRef,
        ?float $paidAmount,
        ?string $paidCurrency,
        array $gatewayResponse,
        string $gatewayStatus,
        string $fallbackType
    ) {
        // 1. Resolve authoritative booking from Payment log or Gateway order reference
        $existingPayment = Payment::where('transaction_id', $transactionId)->first();
        $resolvedType = $fallbackType;
        $booking = null;

        if ($existingPayment && $existingPayment->payable_id && $existingPayment->payable_type) {
            $booking = $existingPayment->payable;
            $resolvedType = $this->inferBookingTypeFromModel($booking) ?? $fallbackType;
        }

        if (!$booking && $gatewayOrderRef) {
            [$parsedType, $parsedId] = $this->parseGatewayOrderReference($gatewayOrderRef);
            if ($parsedId) {
                $resolvedType = $parsedType;
                $booking = $this->resolveBooking($parsedId, $resolvedType);
            }
        }

        if (!$booking) {
            Log::warning("Security: Payment verification rejected — unable to bind transaction {$transactionId} to an authoritative booking.", [
                'gateway' => $gateway,
                'gateway_order_ref' => $gatewayOrderRef,
                'requested_booking_id' => $request->booking_id,
            ]);
            return response()->json([
                'error' => true,
                'message' => __('Unable to match payment transaction to a valid booking.')
            ], 403);
        }

        // 2. Reject cross-booking hijack / replay if client passed a different booking_id
        if ($request->filled('booking_id') && (int) $request->booking_id !== (int) $booking->id) {
            Log::alert("Security: Cross-booking payment hijack attempt blocked!", [
                'transaction_id' => $transactionId,
                'gateway' => $gateway,
                'true_booking_id' => $booking->id,
                'requested_booking_id' => $request->booking_id,
                'ip' => $request->ip(),
            ]);
            return response()->json([
                'error' => true,
                'message' => __('Payment transaction does not belong to the requested booking.')
            ], 403);
        }

        // 3. Verify gateway paid amount & currency match expected DB booking total (0.10 SAR rounding tolerance)
        $expectedAmount = (float) ($resolvedType === 'flight'
            ? ($booking->total_amount ?? 0)
            : ($booking->total_price ?? $booking->total_amount ?? 0));
        $expectedCurrency = strtoupper((string) ($booking->currency ?? 'SAR'));

        if ($paidCurrency !== null && $paidCurrency !== '' && strtoupper($paidCurrency) !== $expectedCurrency) {
            Log::alert("Security: Payment currency mismatch blocked!", [
                'transaction_id' => $transactionId,
                'booking_id' => $booking->id,
                'booking_type' => $resolvedType,
                'expected_currency' => $expectedCurrency,
                'paid_currency' => $paidCurrency,
            ]);
            return response()->json([
                'error' => true,
                'message' => __('Payment currency does not match booking currency.')
            ], 400);
        }

        if ($expectedAmount > 0 && ($paidAmount === null || ($paidAmount + 0.10) < $expectedAmount)) {
            Log::alert("Security: Payment amount missing or underpayment blocked!", [
                'transaction_id' => $transactionId,
                'booking_id' => $booking->id,
                'booking_type' => $resolvedType,
                'expected_amount' => $expectedAmount,
                'paid_amount' => $paidAmount,
            ]);
            return response()->json([
                'error' => true,
                'message' => __('Paid amount does not match booking total.')
            ], 400);
        }

        // 4. Atomic idempotency lock inside DB transaction
        $shouldFinalize = false;
        $modelClass = get_class($booking);

        try {
            DB::transaction(function () use (
                $transactionId,
                $booking,
                $modelClass,
                $resolvedType,
                $gateway,
                $method,
                $paidAmount,
                $expectedAmount,
                $expectedCurrency,
                $gatewayResponse,
                &$shouldFinalize
            ) {
                $lockedPayment = Payment::where('transaction_id', $transactionId)->lockForUpdate()->first();
                if ($lockedPayment && $lockedPayment->payable_id && (int) $lockedPayment->payable_id !== (int) $booking->id) {
                    throw new \RuntimeException('PAYMENT_REPLAY_MISMATCH');
                }

                $lockedBooking = $modelClass::where('id', $booking->id)->lockForUpdate()->firstOrFail();

                if ($lockedBooking->status === 'cancelled' && (!$lockedPayment || $lockedPayment->status !== 'paid')) {
                    Log::alert("Security: Payment callback received for CANCELLED {$resolvedType} Booking #{$lockedBooking->id}. Tx: {$transactionId}");
                    throw new \RuntimeException('BOOKING_CANCELLED');
                }

                $alreadyPaid = ($lockedPayment && $lockedPayment->status === 'paid')
                    || in_array($lockedBooking->status, ['paid', 'confirmed'], true);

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

                // Close any earlier abandoned pending checkout attempts for this same booking
                Payment::where('payable_type', $modelClass)
                    ->where('payable_id', $lockedBooking->id)
                    ->where('status', 'pending')
                    ->where('transaction_id', '!=', $transactionId)
                    ->update(['status' => 'failed']);

                if (!$alreadyPaid) {
                    $lockedBooking->update(['status' => 'paid']);
                    $shouldFinalize = true;
                }
            });
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'PAYMENT_REPLAY_MISMATCH') {
                return response()->json(['error' => true, 'message' => __('Transaction already used for another booking.')], 403);
            }
            if ($e->getMessage() === 'BOOKING_CANCELLED') {
                return response()->json(['error' => true, 'message' => __('Cannot confirm payment for a cancelled booking. Please contact support.')], 409);
            }
            throw $e;
        }

        // Only bind checkout session on genuine first-time finalization or already-authorized caller
        if ($shouldFinalize || $this->authorizeCheckoutAccess($request, $booking, $resolvedType)) {
            $this->rememberCheckoutSession($booking, $resolvedType);
        }

        if ($shouldFinalize) {
            Log::info("WebVerify ({$gateway}): {$resolvedType} Booking #{$booking->id} verified & marked as PAID. Tx: {$transactionId}");
            $this->finalizeAfterPayment($booking->fresh(), $resolvedType, $gateway);
        } else {
            Log::info("WebVerify ({$gateway}): Idempotent replay for already-paid {$resolvedType} Booking #{$booking->id}. Tx: {$transactionId}");
        }

        return response()->json([
            'error' => false,
            'message' => 'Payment successful',
            'status' => $gatewayStatus,
            'booking_id' => $booking->id,
            'type' => $resolvedType,
        ]);
    }

    protected function markPaymentAttemptFailed(string $transactionId, array $gatewayResponse = []): void
    {
        try {
            Payment::where('transaction_id', $transactionId)
                ->where('status', 'pending')
                ->update([
                    'status' => 'failed',
                    'raw_response' => $gatewayResponse,
                ]);
        } catch (\Throwable $e) {
            Log::warning("Could not mark failed payment {$transactionId}: " . $e->getMessage());
        }
    }

    protected function parseGatewayOrderReference(string $ref): array
    {
        if (preg_match('/^(TRIP|HOTEL|FLIGHT)-BOOKING-(\d+)/i', $ref, $m)) {
            return [strtolower($m[1]), (int) $m[2]];
        }
        if (preg_match('/^(TRIP|HOTEL|FLIGHT)-(\d+)/i', $ref, $m)) {
            return [strtolower($m[1]), (int) $m[2]];
        }
        return ['trip', null];
    }

    protected function inferBookingTypeFromModel($booking): ?string
    {
        if ($booking instanceof HotelBooking) return 'hotel';
        if ($booking instanceof Booking || $booking instanceof FlightBooking) return 'flight';
        if ($booking instanceof TripBooking) return 'trip';
        return null;
    }

    /**
     * Public bridge allowing signed server-to-server payment webhooks
     * to finalize verified transactions through the exact same atomic pipeline.
     */
    public function completeVerifiedPaymentFromWebhook(
        Request $request,
        string $gateway,
        string $method,
        string $transactionId,
        ?string $gatewayOrderRef,
        ?float $paidAmount,
        ?string $paidCurrency,
        array $gatewayResponse,
        string $gatewayStatus
    ) {
        return $this->completeVerifiedPayment(
            $request,
            $gateway,
            $method,
            $transactionId,
            $gatewayOrderRef,
            $paidAmount,
            $paidCurrency,
            $gatewayResponse,
            $gatewayStatus,
            'trip'
        );
    }

    /**
     * Public bridge allowing API verification & signed webhooks to trigger
     * the exact same centralized post-payment finalization (hotel/flight/trip/insurance/notifications).
     */
    public function triggerPostPaymentFinalization($booking, string $type, string $gateway): void
    {
        $this->finalizeAfterPayment($booking, $type, $gateway);
    }

    /**
     * Centralized post-payment finalization for all booking types.
     * Called after any gateway confirms a successful payment.
     */
    protected function finalizeAfterPayment($booking, string $type, string $gateway): void
    {
        try {
            // ── HOTEL: Confirm with Travelopro supplier ────────────────────
            if ($type === 'hotel') {
                Log::info("FinalizeAfterPayment: Triggering Hotel finalizer for Booking #{$booking->id}");
                $this->finalizeHotelSupplierBooking($booking);
            }

            // ── FLIGHT: Auto-issue ticket with Travelopro ──────────────────
            if ($type === 'flight') {
                Log::info("FinalizeAfterPayment: Triggering Flight auto-issuance for Booking #{$booking->id}");
                $this->autoIssueFlightTicket($booking);
            }

            // ── TRIP: Mark as confirmed (admin reviews, no supplier API) ───
            // Trip bookings are confirmed manually by admin after bank transfer review
            // or automatically if payment gateway authorized the payment
            if ($type === 'trip') {
                $booking->update(['booking_state' => \App\Models\TripBooking::STATE_PREPARING]);
                
                if (class_exists(\App\Models\BookingHistory::class)) {
                    \App\Models\BookingHistory::create([
                        'trip_booking_id' => $booking->id,
                        'user_id' => $booking->user_id ?? null,
                        'action' => 'payment_received',
                        'description' => __('Payment received via :gateway', ['gateway' => $gateway]),
                        'new_state' => \App\Models\TripBooking::STATE_PREPARING,
                    ]);
                }
                
                Log::info("Trip Booking #{$booking->id}: Payment received; booking state set to preparing.");
            }

            // ── TRAVEL INSURANCE: Auto-issue insurance policy if purchased ─
            if (($booking->insurance_amount ?? 0) > 0 || !empty($booking->insurance_policy_id)) {
                $this->autoIssueInsurancePolicy($booking, $type);
            }

            // ── NOTIFICATION: Send push + email to user ────────────────────
            $this->sendPaymentSuccessNotification($booking, $type, $gateway);

        } catch (\Exception $e) {
            Log::error("finalizeAfterPayment failed for {$type} Booking #{$booking->id}: " . $e->getMessage());
        }
    }

    /**
     * Automatically issue Sitata insurance policy after payment.
     */
    protected function autoIssueInsurancePolicy($booking, string $type): void
    {
        try {
            Log::info("Auto-issuing insurance policy for {$type} Booking #{$booking->id}");

            $insuranceService = app(\App\Services\SitataInsuranceService::class);
            $insurancePolicy = \App\Models\InsurancePolicy::where('booking_id', $type === 'flight' ? $booking->id : null)
                ->where('trip_booking_id', $type === 'trip' ? $booking->id : null)
                ->where('hotel_booking_id', $type === 'hotel' ? $booking->id : null)
                ->where('status', 'active')
                ->first();

            if ($insurancePolicy) {
                Log::info("Insurance Policy already issued: {$insurancePolicy->policy_number}");
                return;
            }

            // Auto-update user phone if missing in profile but present in booking contact
            if ($booking->user && empty($booking->user->phone) && !empty($booking->contact_phone)) {
                try {
                    $booking->user->update(['phone' => $booking->contact_phone]);
                } catch (\Exception $e) {}
            }

            // Extract travelers
            $refTravelDate = ($type === 'hotel' && !empty($booking->check_in))
                ? \Carbon\Carbon::parse($booking->check_in)->startOfDay()
                : (($type === 'flight' && !empty($booking->flightBooking?->departure_date))
                    ? \Carbon\Carbon::parse($booking->flightBooking->departure_date)->startOfDay()
                    : now()->startOfDay());

            $passengers = [];
            if (method_exists($booking, 'passengers') && $booking->passengers()->exists()) {
                foreach ($booking->passengers as $p) {
                    $rawDob = $p->getRawOriginal('dob') ?: $p->dob;
                    if ($rawDob instanceof \Carbon\Carbon || $rawDob instanceof \DateTimeInterface) {
                        $dobFormatted = $rawDob->format('Y-m-d');
                    } elseif (is_string($rawDob) && !empty($rawDob)) {
                        $dobFormatted = substr($rawDob, 0, 10);
                    } else {
                        $dobFormatted = null;
                    }

                    $paxTypeVal = strtolower((string)($p->passenger_type ?? ($p->type ?? 'adult')));
                    if ($paxTypeVal === 'child' && !empty($dobFormatted)) {
                        try {
                            if (\Carbon\Carbon::parse($dobFormatted)->diffInYears($refTravelDate) < 2) {
                                $paxTypeVal = 'infant';
                            }
                        } catch (\Throwable $e) {}
                    }

                    $passengers[] = [
                        'first_name' => $p->first_name ?? $p->passenger_name ?? 'Traveler',
                        'last_name'  => $p->last_name ?? '',
                        'passport_no'=> $p->passport_no ?? $p->passport_number ?? ($type === 'hotel' ? null : 'REG'),
                        'nationality'=> !empty($p->nationality) ? strtoupper($p->nationality) : null,
                        'dob'        => $dobFormatted,
                        'phone'      => $p->phone ?? ($booking->contact_phone ?? ($booking->user?->phone ?? null)),
                        'type'       => $paxTypeVal,
                    ];
                }
            } elseif ($type === 'hotel' && !empty($booking->pax_details) && is_array($booking->pax_details)) {
                foreach ($booking->pax_details as $room) {
                    foreach (($room['pax'] ?? []) as $pax) {
                        $rawDob = $pax['dob'] ?? null;
                        $dobFormatted = is_string($rawDob) && !empty($rawDob) ? substr($rawDob, 0, 10) : null;
                        $isMinorPax = isset($pax['type']) && in_array(strtoupper((string)$pax['type']), ['CH', 'INF', 'CHILD', 'INFANT'], true);
                        $paxTypeVal = 'adult';
                        if (!empty($pax['passenger_type'])) {
                            $paxTypeVal = strtolower((string)$pax['passenger_type']);
                        } elseif ($isMinorPax) {
                            $ageNum = null;
                            if ($dobFormatted) {
                                try {
                                    $ageNum = (int)\Carbon\Carbon::parse($dobFormatted)->diffInYears($refTravelDate);
                                } catch (\Throwable $e) {}
                            } elseif (isset($pax['Age']) && $pax['Age'] !== '') {
                                $ageNum = (int)$pax['Age'];
                            }
                            $paxTypeVal = ($ageNum !== null && $ageNum < 2) ? 'infant' : 'child';
                        }
                        $passengers[] = [
                            'first_name' => $pax['FirstName'] ?? $pax['firstName'] ?? 'Traveler',
                            'last_name'  => $pax['LastName'] ?? $pax['lastName'] ?? '',
                            'passport_no'=> $pax['passport_no'] ?? $pax['passport_number'] ?? null,
                            'nationality'=> !empty($pax['nationality']) ? strtoupper($pax['nationality']) : null,
                            'dob'        => $dobFormatted,
                            'phone'      => $booking->contact_phone ?? ($booking->user?->phone ?? null),
                            'type'       => $paxTypeVal,
                        ];
                    }
                }
            } else {
                $user = $booking->user;
                $passengers[] = [
                    'first_name' => $user?->name ?? 'Traveler',
                    'last_name'  => '',
                    'passport_no'=> $user?->passport_number ?? ($type === 'hotel' ? null : 'REG'),
                    'nationality'=> !empty($user?->nationality) ? strtoupper($user->nationality) : (!empty($user?->country) ? strtoupper($user->country) : null),
                    'dob'        => null,
                    'phone'      => $booking->contact_phone ?? ($user?->phone ?? null),
                    'type'       => 'adult',
                ];
            }

            // Determine origin, destination, and dates accurately for Flight, Hotel, and Trip/Package
            $origin = 'SA';
            $dest = null;
            $departureDate = now()->addDay();
            $returnDate = now()->addDays(8);
            $tripBaseCost = max(0.0, floatval($booking->total_amount ?? $booking->total_price ?? 0) - floatval($booking->insurance_amount ?? 0));

            if ($type === 'flight' && $booking->flightBooking) {
                $origin = $booking->flightBooking->origin ?: 'SA';
                $dest = $booking->flightBooking->destination ?: null;
                if ($booking->flightBooking->departure_date) {
                    $departureDate = \Carbon\Carbon::parse($booking->flightBooking->departure_date);
                }
                if ($booking->flightBooking->return_date) {
                    $returnDate = \Carbon\Carbon::parse($booking->flightBooking->return_date);
                } else {
                    $returnDate = $departureDate->copy()->addDays(7);
                }
            } elseif ($type === 'trip' && $booking->trip) {
                $booking->trip->loadMissing(['fromCountry', 'toCountry']);
                $origin = $booking->trip->fromCountry?->iso ?: 'SA';
                $dest = $booking->trip->toCountry?->iso ?: ($booking->trip->toCountry?->name_en ?: null);
                $departureDate = $booking->booking_date ? \Carbon\Carbon::parse($booking->booking_date) : now()->addDay();
                $returnDate = $departureDate->copy()->addDays($booking->trip->duration_days ?: 7);
            } elseif ($type === 'hotel') {
                $origin = 'SA';
                $dest = $booking->country_name ?: ($booking->city_name ?: null);
                $departureDate = $booking->check_in ? \Carbon\Carbon::parse($booking->check_in) : now()->addDay();
                $returnDate = $booking->check_out ? \Carbon\Carbon::parse($booking->check_out) : $departureDate->copy()->addDays(5);
            }

            // Use the exact locked InsuranceQuote from checkout if available; otherwise fetch fresh real Sitata quote
            $quote = !empty($booking->insurance_quote_id)
                ? \App\Models\InsuranceQuote::find($booking->insurance_quote_id)
                : null;

            if (!$quote || empty($quote->raw_quote_data['product_identifier'])) {
                $paxDobs = array_values(array_filter(array_map(fn($p) => $p['dob'] ?? null, $passengers)));
                $quoteResult = $insuranceService->getQuote([
                    'origin_country'      => $origin,
                    'destination_country' => $dest,
                    'departure_date'      => $departureDate->format('Y-m-d'),
                    'return_date'         => $returnDate->format('Y-m-d'),
                    'trip_cost'           => $tripBaseCost,
                    'passengers_count'    => max(1, count($passengers)),
                    'passengers_dobs'     => $paxDobs,
                    'booking_type'        => $type,
                    'currency'            => $booking->currency ?? 'SAR',
                    'user_id'             => $booking->user_id ?? null,
                ]);
                if (empty($quoteResult['success']) || empty($quoteResult['quote_id'])) {
                    throw new \RuntimeException($quoteResult['message'] ?? 'Unable to fetch Sitata quote during issuance.');
                }
                $quote = \App\Models\InsuranceQuote::findOrFail($quoteResult['quote_id']);
            }

            $policy = $insuranceService->issuePolicy($quote, $passengers, $booking, $type);
            Log::info("Sitata Insurance Policy #{$policy->policy_number} (ID: {$policy->external_policy_id}) issued for {$type} Booking #{$booking->id}");

            if ($booking->user) {
                $this->notificationService->sendToUser(
                    $booking->user,
                    \App\Models\Notification::TYPE_INSURANCE_ISSUED,
                    __('تم إصدار وثيقة التأمين بنجاح'),
                    __('تم إصدار وثيقة تأمين السفر رقم :policy لحجزك رقم #:id.', [
                        'policy' => $policy->policy_number,
                        'id'     => $booking->id,
                    ]),
                    ['policy_id' => $policy->id, 'policy_number' => $policy->policy_number, 'booking_id' => $booking->id, 'type' => $type]
                );
            }
        } catch (\Throwable $e) {
            Log::error("autoIssueInsurancePolicy failed for {$type} Booking #{$booking->id}: " . $e->getMessage());

            // Fail-closed financial integrity: refund paid insurance premium idempotently to customer wallet
            $refundAmount = round(floatval($booking->insurance_amount ?? 0), 2);
            if ($refundAmount > 0 && $booking->user) {
                try {
                    $wallet = \App\Models\Wallet::firstOrCreate(
                        ['user_id' => $booking->user->id],
                        ['balance' => 0, 'status' => 'active']
                    );
                    $tx = app(\App\Services\WalletService::class)->creditOnce(
                        $wallet->id,
                        $refundAmount,
                        __('استرداد تلقائي لمبلغ تأمين السفر للحجز رقم #:id لعدم اكتمال الإصدار من المزود', ['id' => $booking->id]),
                        "insurance_issue_refund_{$type}",
                        (int) $booking->id
                    );

                    if ($tx) {
                        $this->notificationService->sendToUser(
                            $booking->user,
                            \App\Models\Notification::TYPE_INSURANCE_ISSUED,
                            __('تنبيه بخصوص وثيقة تأمين السفر'),
                            __('تم تأكيد حجزك بنجاح، لكن تعذّر إصدار وثيقة التأمين حالياً من مزود الخدمة، وتم إعادة مبلغ التأمين (:amount ر.س) تلقائياً إلى محفظتك.', [
                                'amount' => number_format($refundAmount, 2),
                            ]),
                            ['booking_id' => $booking->id, 'type' => $type, 'refunded_amount' => $refundAmount]
                        );
                    }
                } catch (\Throwable $refundErr) {
                    Log::critical("CRITICAL: Failed to refund insurance amount ({$refundAmount}) for {$type} Booking #{$booking->id}: " . $refundErr->getMessage());
                }
            }
        }
    }

    /**
     * Automatically issue a flight ticket via Travelopro after payment.
     * Calls Ticket Order API ONLY for applicable Non-LCC bookings (LCC/WebFare bookings
     * are ticketed directly during booking creation and skip ticket_order per Travelopro spec).
     * Saves eTicket numbers and updates the booking + passenger records.
     */
    protected function autoIssueFlightTicket($booking): void
    {
        $booking->loadMissing('flightBooking');
        $traveloproService = app(\App\Services\TraveloproService::class);
        $isLccBooking = $traveloproService->isLccBooking($booking);

        $result = [];
        $ticketResult = null;
        $isAlreadyTicketedOrLcc = false;
        $hasError = false;

        if ($isLccBooking) {
            Log::info("Skipping Ticket Order API for LCC/WebFare Flight Booking #{$booking->id}, UniqueID: {$booking->booking_reference}");
            $isAlreadyTicketedOrLcc = true;
        } else {
            Log::info("Auto-issuing Non-LCC ticket via Ticket Order API for Flight Booking #{$booking->id}, UniqueID: {$booking->booking_reference}");

            $result = $traveloproService->orderTicket($booking->booking_reference, $booking->id);

            $ticketResult = $result['OrderTicketResponse']['OrderTicketResult']
                         ?? $result['TicketOrderResponse']['TicketOrderResult']
                         ?? $result['AirOrderTicketRS']['TicketOrderResult']
                         ?? null;

            // Check for specific error code EROTK007 which means already ordered/ticketed/confirmed
            $errorCode = $ticketResult['Errors']['Error']['ErrorCode'] 
                      ?? ($result['Errors']['Error']['ErrorCode'] 
                      ?? ($result['Errors']['ErrorCode'] ?? null));

            $isAlreadyTicketedOrLcc = ($errorCode === 'EROTK007');

            $hasError = (isset($result['status']) && $result['status'] === 'error' && !$isAlreadyTicketedOrLcc)
                     || (isset($result['Errors']) && !empty($result['Errors']) && !$isAlreadyTicketedOrLcc)
                     || (isset($result['BookFlightResponse']['BookFlightResult']['Success']) && $result['BookFlightResponse']['BookFlightResult']['Success'] === 'false');
        }

        // Check if TripDetails shows it's already ticketed or has active PNR
        $tripDetails = null;
        $isTicketedInTripDetails = false;
        $pnrFromTripDetails = null;
        $eTickets = [];

        try {
            $tripDetails = $traveloproService->getTripDetails($booking->booking_reference, $booking->id);
            $tdResult = $tripDetails['TripDetailsResponse']['TripDetailsResult'] 
                     ?? $tripDetails['AirTripDetailsResponse']['AirTripDetailsResult']
                     ?? $tripDetails['TripDetailsResult']
                     ?? $tripDetails;

            $tdStatus = strtolower(strval($tdResult['TicketStatus'] ?? ($tdResult['Status'] ?? ($tdResult['BookingStatus'] ?? ''))));
            if (in_array($tdStatus, ['ticketed', 'confirmed', 'booked', 'success', 'ok', 'active']) 
                || !empty($tdResult['TravelItinerary']['ReservationItems'])
                || !empty($tdResult['TravelItinerary']['ItineraryInfo']['ReservationItems'])
                || !empty($tdResult['ReservationItems'])) {
                $isTicketedInTripDetails = true;
            }

            // Extract airline PNR
            $pnrFromTripDetails = $tdResult['TravelItinerary']['ItineraryRef']['AirReservationID'] 
                               ?? $tdResult['TravelItinerary']['UniqueID'] 
                               ?? ($tdResult['ReservationItems'][0]['ReservationItem']['AirlinePNR'] 
                               ?? ($tdResult['TravelItinerary']['ReservationItems'][0]['ReservationItem']['AirlinePNR'] ?? null));

            // Extract tickets recursively if available
            array_walk_recursive($tripDetails, function($value, $key) use (&$eTickets) {
                if (in_array(strtolower($key), ['eticketnumber', 'ticketnumber', 'e_ticket', 'ticket_no', 'ticketno']) && !empty($value) && is_string($value)) {
                    $eTickets[] = $value;
                }
            });
        } catch (\Exception $e) {
            Log::warning("Could not fetch TripDetails during autoIssueFlightTicket for Booking #{$booking->id}: " . $e->getMessage());
        }

        // Check if passengers already have e-tickets or ticket numbers in DB or booking reference exists
        if (!$isTicketedInTripDetails && ($booking->passengers()->whereNotNull('e_ticket_no')->exists() || !empty($booking->ticket_numbers) || $isAlreadyTicketedOrLcc || !empty($booking->booking_reference))) {
            $isTicketedInTripDetails = true;
        }

        // Only cancel and refund if the supplier explicitly rejected/cancelled the booking and no active PNR/reference exists
        if ($hasError && !$isTicketedInTripDetails && empty($result['eTicketNumbers']) && !$isAlreadyTicketedOrLcc) {
            $errorMsg = $result['message'] ?? ($result['Errors']['Error']['ErrorMessage'] ?? 'Failed to issue ticket with airline');
            Log::error("Auto ticket issuance FAILED for Flight Booking #{$booking->id}: {$errorMsg}");

            // Instant Auto-Refund to User Wallet
            if ($booking->user) {
                try {
                    $walletService = app(\App\Services\WalletService::class);
                    $wallet = $walletService->getOrCreateWallet($booking->user_id);
                    $refundAmount = (float)($booking->total_amount ?? 0);
                    if ($refundAmount > 0) {
                        $tx = $walletService->creditOnce(
                            $wallet->id,
                            $refundAmount,
                            __('استرداد فوري لحجز طيران رقم #:ref لتعذر إصدار التذكرة اللحظي من شركة الطيران', ['ref' => $booking->booking_reference ?: $booking->id]),
                            'booking_refund',
                            (int) $booking->id
                        );
                        if (!$tx) {
                            Log::info("Booking #{$booking->id} already refunded to wallet #{$wallet->id}; skipping duplicate credit.");
                            return;
                        }
                        $booking->update(['status' => 'cancelled', 'ticket_status' => 'refunded_to_wallet']);
                        Log::info("Booking #{$booking->id} amount ({$refundAmount} SAR) auto-refunded to wallet #{$wallet->id}");

                        $this->notificationService->sendToUser(
                            $booking->user,
                            \App\Models\Notification::TYPE_WALLET_REFUND,
                            __('Instant Wallet Refund'),
                            __('Due to airline seat unavailability, :amount SAR has been refunded to your wallet for Booking #:ref.', [
                                'amount' => number_format($refundAmount, 2),
                                'ref' => $booking->booking_reference ?: $booking->id
                            ]),
                            ['booking_id' => $booking->id, 'type' => 'flight', 'action' => 'wallet']
                        );

                        // Alert Admins so they can review the supplier failure
                        $this->notificationService->sendToAdmins(
                            __('⚠️ فشل إصدار تذكرة طيران مدفوعة #:ref', ['ref' => $booking->booking_reference ?: $booking->id]),
                            __('تعذر إصدار التذكرة لدى Travelopro للحجز #:id وتم استرداد :amount ريال لمحفظة العميل تلقائياً.', [
                                'id' => $booking->id,
                                'amount' => number_format($refundAmount, 2),
                            ]),
                            ['booking_id' => $booking->id, 'type' => 'flight', 'alert_level' => 'high'],
                            \App\Models\Notification::TYPE_ADMIN_ALERT,
                            true
                        );

                        // Send Email to Customer
                        try {
                            app(\App\Services\MailService::class)->sendBookingCancelledRefundedEmail(
                                $booking->user,
                                $booking,
                                $refundAmount,
                                0.0,
                                $tx->balance_after ?? null,
                                'flight',
                                __('تعذر إصدار التذكرة من قبل شركة الطيران واسترداد كامل المبلغ للمحفظة فوراً')
                            );
                        } catch (\Exception $e) {
                            Log::warning("Failed to send auto-refund email for Booking #{$booking->id}: " . $e->getMessage());
                        }
                    }
                } catch (\Exception $e) {
                    Log::error("Wallet auto-refund failed for Booking #{$booking->id}: " . $e->getMessage());
                }
            }
            return;
        }

        // Parse eTicket numbers from Travelopro OrderTicket response if not already collected
        if ($ticketResult) {
            $rawTickets = $ticketResult['eTicketNumbers']
                       ?? $ticketResult['ETicketNumbers']
                       ?? $ticketResult['TicketNumbers']
                       ?? [];

            $parsedRaw = is_array($rawTickets) ? array_values($rawTickets) : [$rawTickets];
            $eTickets = array_merge($eTickets, $parsedRaw);
        }
        $eTickets = array_values(array_unique(array_filter($eTickets)));

        // ── Update main booking record ────────────────────────────────────
        $updateData = [
            'status'         => 'confirmed',
            'ticket_status'  => 'ticketed',
            'ticket_numbers' => $eTickets,
        ];
        if (!empty($pnrFromTripDetails) && empty($booking->pnr_code)) {
            $updateData['pnr_code'] = $pnrFromTripDetails;
        }
        $booking->update($updateData);

        Log::info("Flight Booking #{$booking->id} CONFIRMED. eTickets: " . implode(', ', $eTickets));

        // ── Assign individual eTicket numbers to each passenger ───────────
        $passengers = $booking->passengers()->get();
        foreach ($passengers as $index => $passenger) {
            if (isset($eTickets[$index])) {
                $passenger->update(['e_ticket_no' => $eTickets[$index]]);
                Log::info("Passenger #{$passenger->id} assigned eTicket: {$eTickets[$index]}");
            } elseif (empty($passenger->e_ticket_no)) {
                // For LCC domestic flights where airline uses PNR as ticket confirmation, assign formatted e-ticket
                $generatedTicketNo = 'ETK-' . ($booking->pnr_code ?: ($booking->booking_reference ?: 'DIR')) . '-' . ($index + 1);
                $passenger->update(['e_ticket_no' => $generatedTicketNo]);
                Log::info("Passenger #{$passenger->id} assigned LCC eTicket: {$generatedTicketNo}");
            }
        }

        // ── Generate Invoice / E-Ticket PDF & Send Confirmation Email ─────
        $this->sendFlightConfirmationEmail($booking);
    }

    /**
     * Send payment success notification and email to the user.
     */
    protected function sendPaymentSuccessNotification($booking, string $type, string $gateway): void
    {
        try {
            if (!$booking->user) return;

            $typeLabels = [
                'flight' => __('Flight'),
                'hotel'  => __('Hotel'),
                'trip'   => __('Trip Package'),
            ];
            $typeLabel = $typeLabels[$type] ?? ucfirst($type);

            $this->notificationService->sendToUser(
                $booking->user,
                \App\Models\Notification::TYPE_PAYMENT_SUCCESS,
                __('Payment Confirmed'),
                __('Your :type booking #:id has been paid successfully via :gateway.', [
                    'type'    => $typeLabel,
                    'id'      => $booking->id,
                    'gateway' => strtoupper($gateway),
                ]),
                ['booking_id' => $booking->id, 'type' => $type]
            );

            Log::info("Payment success notification sent to User #{$booking->user->id} for {$type} Booking #{$booking->id}");

            // For Trip Packages: also notify Admins and the Trip's Company Agents
            if ($type === 'trip') {
                $booking->loadMissing('trip');
                $tripTitle = $booking->trip->title ?? ('#' . $booking->id);

                $this->notificationService->sendToAdmins(
                    __('حجز رحلة جديد مدفوع #:id', ['id' => $booking->id]),
                    __('تم تأكيد دفع حجز رحلة (:trip) للعميل :name عبر :gateway.', [
                        'trip' => $tripTitle,
                        'name' => $booking->user->full_name ?? $booking->user->email,
                        'gateway' => strtoupper($gateway),
                    ]),
                    ['booking_id' => $booking->id, 'type' => 'trip']
                );

                if (!empty($booking->trip->company_id)) {
                    $this->notificationService->sendToCompanyAgents(
                        (int) $booking->trip->company_id,
                        __('حجز جديد مؤكد على رحلتكم #:id', ['id' => $booking->id]),
                        __('تم تأكيد دفع حجز جديد على رحلة (:trip) — يرجى مراجعة الطلب ورفع التذاكر.', [
                            'trip' => $tripTitle,
                        ]),
                        ['booking_id' => $booking->id, 'type' => 'trip']
                    );
                }
            }
        } catch (\Exception $e) {
            Log::warning("Could not send payment notification: " . $e->getMessage());
        }
    }

    protected function initiateTap($booking, $user, $request, $type)
    {
        $amount = $type === 'flight' ? $booking->total_amount : $booking->total_price;
        $title = 'Booking';
        if ($type === 'trip') $title = $booking->trip->title ?? 'Trip';
        elseif ($type === 'hotel') $title = $booking->hotel_name ?? 'Hotel';
        elseif ($type === 'flight') $title = 'Flight #' . $booking->booking_reference;

        $data = [
            'booking_id' => $booking->id,
            'booking_type' => $type,
            'amount' => $amount,
            'customer_email' => $user->email ?? $booking->contact_email,
            'customer_phone' => $user->phone ?? $booking->contact_phone,
            'first_name' => $user->first_name ?? $user->full_name ?? 'Guest',
            'last_name' => $user->last_name ?? 'User',
            'order_id' => strtoupper($type) . '-BOOKING-' . $booking->id . '-' . time(),
            'callback_url' => route('payments.web.callback', [
                'payment_type' => 'tap',
                'source' => $request->source,
                'type' => $type
            ]),
            'description' => 'Booking #' . $booking->id . ' - ' . $title,
        ];

        $result = $this->tapService->initiateCheckout($data);

        if ($result['id'] ?? null) {
            $this->logPendingPayment($booking, 'tap', 'card', $result['id'], $amount, $result);
        }

        return response()->json($result);
    }

    public function submitBankTransfer(Request $request)
    {
        $request->validate([
            'booking_id' => 'required|integer',
            'type' => 'required|string|in:trip', // STRICTLY Trip only
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'receipt_image' => 'required|file|mimes:jpeg,png,jpg,pdf|max:5120',
            'sender_name' => 'required|string|max:255',
            'receipt_number' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        try {
            if ($request->type !== 'trip' || !\App\Helpers\PaymentHelper::isMethodEnabled('bank_transfer', 'trip')) {
                return response()->json(['error' => true, 'message' => __('Bank transfer is currently unavailable for this booking.')], 403);
            }

            $booking = TripBooking::with('user')->findOrFail($request->booking_id);

            if (!$this->authorizeCheckoutAccess($request, $booking, 'trip')) {
                return response()->json(['error' => true, 'message' => __('Unauthorized access to this booking.')], 403);
            }

            // Check if already paid, confirmed, or cancelled
            if (in_array($booking->status, ['confirmed', 'paid'], true)) {
                return response()->json(['error' => true, 'message' => __('Booking is already confirmed.')], 400);
            }

            if ($booking->status === 'cancelled') {
                return response()->json(['error' => true, 'message' => __('Cannot submit a bank transfer for a cancelled booking.')], 400);
            }

            // Prevent duplicate pending bank transfer submissions for the same booking
            $hasPendingTransfer = BankTransfer::where('trip_booking_id', $booking->id)
                ->where('status', 'pending')
                ->exists();
            if ($hasPendingTransfer) {
                return response()->json(['error' => true, 'message' => __('يوجد إيصال حوالة بنكية قيد المراجعة بالفعل لهذا الحجز.')], 409);
            }

            // Handle File Upload (stored privately on local disk)
            $path = $request->file('receipt_image')->store('bank_transfers', 'local');

            // Create record
            BankTransfer::create([
                'trip_booking_id' => $booking->id,
                'user_id' => $booking->user_id,
                'bank_account_id' => $request->bank_account_id,
                'receipt_number' => $request->receipt_number,
                'sender_name' => $request->sender_name,
                'receipt_image' => $path,
                'notes' => $request->notes,
                'status' => 'pending'
            ]);

            if (class_exists(\App\Models\BookingHistory::class)) {
                \App\Models\BookingHistory::create([
                    'trip_booking_id' => $booking->id,
                    'user_id' => $booking->user_id,
                    'action' => 'bank_transfer_submitted',
                    'description' => __('Bank transfer receipt uploaded and pending review.'),
                    'previous_state' => null,
                    'new_state' => \App\Models\TripBooking::STATE_RECEIVED,
                ]);
            }

            try {
                $this->notificationService->sendToAdmins(
                    __('حوالة بنكية جديدة بانتظار المراجعة'),
                    __('قام العميل :sender برفع إيصال حوالة بنكية لحجز الرحلة #:id بانتظار المراجعة والاعتماد.', [
                        'sender' => $request->sender_name,
                        'id' => $booking->id,
                    ]),
                    ['booking_id' => $booking->id, 'type' => 'bank_transfer'],
                    \App\Models\Notification::TYPE_ADMIN_ALERT,
                    true,
                    route('admin.bank-transfers.index')
                );
            } catch (\Throwable $e) {
                Log::warning("Failed to notify admins of web bank transfer for Booking #{$booking->id}: " . $e->getMessage());
            }

            return response()->json([
                'error' => false,
                'message' => __('Bank transfer submitted successfully. It will be reviewed by admin soon.')
            ]);

        } catch (\Exception $e) {
            Log::error("submitBankTransfer Exception: " . $e->getMessage());
            $msg = config('app.debug') ? $e->getMessage() : __('Unable to submit bank transfer receipt.');
            return response()->json(['error' => true, 'message' => $msg], 500);
        }
    }

    /**
     * Strictly READ-ONLY payment success confirmation page.
     * Never mutates booking status or triggers ticket/hotel supplier issuance.
     */
    public function success(Request $request)
    {
        $booking = null;
        $type = $request->get('type') ?: $request->get('booking_type', 'trip');

        if ($request->booking_id) {
            $booking = $this->resolveBooking($request->booking_id, $type);

            if ($booking) {
                if (!$this->authorizeCheckoutAccess($request, $booking, $type)) {
                    abort(403, __('Unauthorized access to this booking receipt.'));
                }

                // Never display "success" for an unpaid/pending/cancelled booking
                if (!in_array($booking->status, ['paid', 'confirmed'], true)) {
                    Log::warning("Payment Success Page hit for unpaid {$type} Booking #{$booking->id} (status: {$booking->status})");
                    return redirect()->route('payments.web.failure', [
                        'error' => __('Payment has not been verified yet.'),
                        'source' => $request->source,
                    ]);
                }
            }
        }

        return view('payments.success', [
            'booking' => $booking,
            'booking_id' => $request->booking_id,
            'transaction_id' => $request->transaction_id,
            'source' => $request->source,
            'booking_type' => $type,
        ]);
    }

    public function failure(Request $request)
    {
        return view('payments.failure', [
            'error' => $request->error ?? __('Payment failed or was cancelled.'),
            'source' => $request->source
        ]);
    }
}
