<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\HyperPayService;
use App\Services\TabbyPaymentService;
use App\Services\TamaraPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebPaymentController extends Controller
{
    protected $hyperPayService;
    protected $tabbyService;
    protected $tamaraService;

    public function __construct(
        HyperPayService $hyperPayService,
        TabbyPaymentService $tabbyService,
        TamaraPaymentService $tamaraService
    ) {
        $this->hyperPayService = $hyperPayService;
        $this->tabbyService = $tabbyService;
        $this->tamaraService = $tamaraService;
    }

    /**
     * Show Payment Page
     */
    public function show($bookingId)
    {
        $booking = Booking::where('user_id', auth()->id())->findOrFail($bookingId);

        if (in_array($booking->status, ['paid', 'confirmed'], true)) {
            return redirect()->route('dashboard')->with('success', __('Booking is already paid.'));
        }

        if ($booking->status === 'cancelled') {
            return redirect()->route('dashboard')->with('error', __('Cannot pay for a cancelled booking.'));
        }

        if ($booking->ticketing_time_limit && now()->greaterThan($booking->ticketing_time_limit)) {
            $booking->update(['status' => 'cancelled']);
            return redirect()->route('dashboard')->with('error', __('Payment time limit has expired.'));
        }

        return view('payment.checkout', compact('booking'));
    }

    /**
     * Process Payment
     */
    public function process(Request $request, $bookingId)
    {
        $request->validate([
            'payment_method' => 'required|in:visa_master,mada,apple_pay,tabby,tamara',
        ]);

        $method = $request->payment_method;
        if (!\App\Helpers\PaymentHelper::isMethodEnabled($method, 'flight')) {
            return back()->with('error', __('طريقة الدفع المختارة غير متاحة حالياً.'));
        }

        $booking = Booking::where('user_id', auth()->id())->findOrFail($bookingId);

        if (in_array($booking->status, ['paid', 'confirmed'], true)) {
            return redirect()->route('dashboard')->with('success', __('Booking is already paid.'));
        }

        if ($booking->status === 'cancelled') {
            return redirect()->route('dashboard')->with('error', __('Cannot pay for a cancelled booking.'));
        }

        if ($booking->ticketing_time_limit && now()->greaterThan($booking->ticketing_time_limit)) {
            $booking->update(['status' => 'cancelled']);
            return redirect()->route('dashboard')->with('error', __('Payment time limit has expired.'));
        }

        $user = auth()->user();

        try {
            $data = [
                'amount' => $booking->total_amount ?? $booking->total_price ?? 0,
                'currency' => 'SAR',
                'customer_name' => $user->name ?? 'Guest',
                'customer_email' => $user->email ?? 'guest@example.com',
                'customer_phone' => $user->phone ?? '966500000000',
                'order_id' => $booking->booking_reference ?? 'ORD-' . $booking->id,
                'callback_url' => route('payment.callback.web', ['gateway' => $method]),
                'description' => 'Payment for Booking #' . $booking->booking_reference,
                'city' => $user->city ?? 'Riyadh',
                'address' => $user->address ?? 'Saudi Arabia',
            ];

            if ($method === 'tabby') {
                $response = $this->tabbyService->initiateCheckout($data);
                return redirect($response['checkout_url']);
            }

            if ($method === 'tamara') {
                // Tamara requires first/last name
                $names = explode(' ', $data['customer_name']);
                $data['first_name'] = $names[0];
                $data['last_name'] = $names[1] ?? 'User';

                $response = $this->tamaraService->initiateCheckout($data);
                return redirect($response['checkout_url']);
            }

            // HyperPay (Redirect to a page that renders the widget or handle server-to-server)
            // Usually HyperPay requires rendering a form with the Checkout ID.
            // Let's get the checkout ID and show the payment form view.

            $result = $this->hyperPayService->prepareCheckout(
                $data['amount'],
                $method,
                ['merchantTransactionId' => $data['order_id'], 'customer.email' => $data['customer_email']]
            );

            if ($result && isset($result['id'])) {
                return view('payment.hyperpay', [
                    'checkoutId' => $result['id'],
                    'paymentBrand' => strtoupper($method) == 'VISA_MASTER' ? 'VISA' : strtoupper($method), // Adjust based on HyperPay docs
                    'shopperResultUrl' => route('payment.callback.web', ['gateway' => 'hyperpay'])
                ]);
            }

            return back()->with('error', 'Failed to initialize payment gateway.');

        } catch (\Exception $e) {
            Log::error("Web Payment Error: " . $e->getMessage());
            $msg = config('app.debug') ? ('Payment initialization failed: ' . $e->getMessage()) : __('Payment initialization failed. Please try again.');
            return back()->with('error', $msg);
        }
    }

    /**
     * Handle Callback (Web)
     */
    public function callback(Request $request)
    {
        // Handle Tabby/Tamara redirects
        // They usually append status or payment_id/order_id

        $status = $request->status; // Tabby sends 'status'
        $paymentId = $request->payment_id; // Tabby sends 'payment_id'
        $orderId = $request->order_id; // Tamara sends 'order_id'
        $checkoutId = $request->id; // HyperPay sends 'id' (checkoutId) directly in query string usually

        if ($request->has('payment_id')) {
             // Handle Tabby (it sends payment_id)
             // Or Tamara (it might send payment_id too or order_id)
             // We can differentiate or try both verify methods.
             // Ideally we passed 'gateway' param in callback_url but here I used a generic route.

             // Let's assume generic verify or rely on session?
             // Better: Pass gateway in route. Let's update `process` to use route('payment.callback.web', ['gateway' => 'tabby'])
        }

        return redirect()->route('dashboard')->with('info', 'Payment callback received. Please check booking status.');
    }

    // Improved callback with gateway param (ownership, amount, and idempotency verified)
    public function callbackWithGateway(Request $request, $gateway)
    {
         try {
             $success = false;

             if ($gateway === 'tabby' && $request->payment_id) {
                 $result = $this->tabbyService->verifyPayment($request->payment_id);
                 if (in_array($result['status'] ?? '', ['authorized', 'closed'], true)) {
                     $paid = isset($result['amount']) ? (float) $result['amount'] : null;
                     $curr = $result['currency'] ?? null;
                     $success = $this->updateBookingStatus($result['order']['reference_id'] ?? null, (string) $request->payment_id, 'tabby', $paid, $curr);
                 }
             } elseif ($gateway === 'tamara' && $request->order_id) {
                 $result = $this->tamaraService->verifyPayment($request->order_id);
                 if (in_array($result['status'] ?? '', ['authorised', 'fully_captured'], true)) {
                     $paid = isset($result['authorized_amount']['amount'])
                         ? (float) $result['authorized_amount']['amount']
                         : (isset($result['total_amount']['amount']) ? (float) $result['total_amount']['amount'] : null);
                     $curr = $result['authorized_amount']['currency']
                         ?? ($result['total_amount']['currency'] ?? null);
                     $success = $this->updateBookingStatus($result['order_reference_id'] ?? null, (string) $request->order_id, 'tamara', $paid, $curr);
                 }
             } elseif ($gateway === 'hyperpay' && $request->id) {
                 $result = $this->hyperPayService->getPaymentStatus($request->id, 'visa_master');
                 if ($this->hyperPayService->isSuccessful($result['result']['code'] ?? '')) {
                     $paid = isset($result['amount']) ? (float) $result['amount'] : null;
                     $curr = $result['currency'] ?? null;
                     $success = $this->updateBookingStatus($result['merchantTransactionId'] ?? null, (string) $request->id, 'hyperpay', $paid, $curr);
                 }
             }

             if ($success) {
                 return redirect()->route('dashboard')->with('success', __('Payment successful! Your booking is confirmed.'));
             }

             return redirect()->route('dashboard')->with('error', __('Payment failed or cancelled.'));

         } catch (\Exception $e) {
             Log::error("Payment Callback Error: " . $e->getMessage());
             return redirect()->route('dashboard')->with('error', __('An error occurred during payment verification.'));
         }
    }

    protected function updateBookingStatus(?string $bookingRef, string $transactionId, string $gateway, ?float $paidAmount, ?string $paidCurrency = null): bool
    {
        if (!$bookingRef) {
            return false;
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($bookingRef, $transactionId, $gateway, $paidAmount, $paidCurrency) {
            $booking = Booking::where('booking_reference', $bookingRef)
                ->where('user_id', auth()->id())
                ->lockForUpdate()
                ->first();

            if (!$booking || $booking->status === 'cancelled') {
                return false;
            }

            $expectedCurrency = strtoupper((string) ($booking->currency ?? 'SAR'));
            if ($paidCurrency !== null && $paidCurrency !== '' && strtoupper($paidCurrency) !== $expectedCurrency) {
                Log::alert("WebPaymentController currency mismatch blocked for Booking #{$booking->id}");
                return false;
            }

            $expected = (float) ($booking->total_amount ?? 0);
            if ($expected > 0 && ($paidAmount === null || ($paidAmount + 0.10) < $expected)) {
                Log::alert("WebPaymentController underpayment or missing amount blocked for Booking #{$booking->id}", [
                    'expected' => $expected,
                    'paid' => $paidAmount,
                    'tx' => $transactionId,
                ]);
                return false;
            }

            $existingTx = \App\Models\Payment::where('transaction_id', $transactionId)->lockForUpdate()->first();
            if ($existingTx && $existingTx->payable_id && (int) $existingTx->payable_id !== (int) $booking->id) {
                return false;
            }

            \App\Models\Payment::updateOrCreate(
                ['transaction_id' => $transactionId],
                [
                    'payable_id' => $booking->id,
                    'payable_type' => Booking::class,
                    'user_id' => $booking->user_id,
                    'payment_gateway' => $gateway,
                    'payment_method' => $gateway,
                    'amount' => $paidAmount ?? $expected,
                    'currency' => $booking->currency ?? 'SAR',
                    'status' => 'paid',
                ]
            );

            if (!in_array($booking->status, ['paid', 'confirmed'], true)) {
                $booking->update(['status' => 'paid', 'updated_at' => now()]);
            }

            return true;
        });
    }
}
