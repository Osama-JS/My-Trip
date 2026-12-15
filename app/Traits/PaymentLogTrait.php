<?php

namespace App\Traits;

use App\Models\Payment;
use Illuminate\Support\Facades\Log;

trait PaymentLogTrait
{
    /**
     * Log a pending payment.
     */
    protected function logPendingPayment($payable, $provider, $method, $transactionId, $amount, $details = null)
    {
        try {
            Payment::updateOrCreate(
                ['transaction_id' => (string) $transactionId],
                [
                    'trip_booking_id' => ($payable instanceof \App\Models\TripBooking) ? $payable->id : null,
                    'payable_id' => $payable->id,
                    'payable_type' => get_class($payable),
                    'user_id' => auth()->id() ?? ($payable->user_id ?? null),
                    'payment_gateway' => $provider,
                    'payment_method' => $method,
                    'amount' => $amount,
                    'currency' => $payable->currency ?? 'SAR',
                    'status' => 'pending',
                    'raw_response' => is_array($details) ? $details : ['raw' => $details],
                ]
            );
        } catch (\Throwable $e) {
            Log::error("Failed to log pending payment: " . $e->getMessage());
        }
    }
}
