<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\PaymentWebController;
use App\Services\PaymentGatewayConfig;
use App\Services\TabbyPaymentService;
use App\Services\TamaraPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentWebhookController extends Controller
{
    public function __construct(
        protected TamaraPaymentService $tamaraService,
        protected TabbyPaymentService $tabbyService
    ) {}

    /**
     * Tamara Webhook Endpoint (POST /api/webhooks/tamara)
     * Cryptographically verifies Tamara's HS256 JWT signature using notification_key,
     * then authoritatively re-verifies & authorises the order via Tamara API.
     */
    public function handleTamara(Request $request)
    {
        $cfg = PaymentGatewayConfig::tamara();
        $notificationKey = (string) ($cfg['notification_key'] ?? '');

        if ($notificationKey === '') {
            Log::warning('Tamara Webhook rejected: notification_key is not configured.');
            return response()->json(['error' => 'Webhook not configured'], 503);
        }

        $jwt = (string) ($request->bearerToken() ?: $request->query('tamaraToken', ''));
        if (!$this->verifyTamaraJwt($jwt, $notificationKey)) {
            Log::alert('Security: Tamara Webhook signature verification failed.', [
                'ip' => $request->ip(),
            ]);
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        $eventType = strtolower((string) $request->input('event_type', ''));
        $orderId = (string) ($request->input('order_id') ?: $request->input('data.order_id', ''));

        if ($orderId === '') {
            return response()->json(['error' => 'Missing order_id'], 422);
        }

        Log::info('Tamara Webhook verified', [
            'event_type' => $eventType,
            'order_id' => $orderId,
        ]);

        if (!in_array($eventType, ['order_approved', 'order_authorised', 'order_captured'], true)) {
            return response()->json(['received' => true, 'ignored' => true]);
        }

        try {
            $result = $this->tamaraService->verifyPayment($orderId);
            $status = strtolower((string) ($result['status'] ?? 'unknown'));

            if (!in_array($status, ['authorised', 'fully_captured'], true)) {
                return response()->json(['received' => true, 'status' => $status]);
            }

            $gatewayRef = $result['order_reference_id'] ?? null;
            $paidAmount = isset($result['authorized_amount']['amount'])
                ? (float) $result['authorized_amount']['amount']
                : (isset($result['total_amount']['amount']) ? (float) $result['total_amount']['amount'] : null);
            $paidCurrency = $result['authorized_amount']['currency']
                ?? ($result['total_amount']['currency'] ?? null);

            return app(PaymentWebController::class)->completeVerifiedPaymentFromWebhook(
                $request,
                'tamara',
                'installments',
                $orderId,
                $gatewayRef,
                $paidAmount,
                $paidCurrency,
                $result,
                $status
            );
        } catch (\Throwable $e) {
            Log::error('Tamara Webhook processing error: ' . $e->getMessage(), ['order_id' => $orderId]);
            return response()->json(['error' => 'Webhook processing error'], 500);
        }
    }

    /**
     * Tabby Webhook Endpoint (POST /api/webhooks/tabby)
     * Never trusts webhook body directly — always re-verifies payment authoritatively
     * via Tabby API using the secret key before confirming any booking.
     */
    public function handleTabby(Request $request)
    {
        $paymentId = (string) ($request->input('id') ?: $request->input('payment.id', ''));
        if ($paymentId === '' || strlen($paymentId) > 191) {
            return response()->json(['error' => 'Missing payment id'], 422);
        }

        // Optional shared-secret header check if configured in Tabby dashboard
        $configuredHeaderSecret = (string) config('services.tabby.webhook_secret', '');
        if ($configuredHeaderSecret !== '') {
            $incomingSecret = (string) $request->header('X-Tabby-Secret', '');
            if (!hash_equals($configuredHeaderSecret, $incomingSecret)) {
                Log::alert('Security: Tabby Webhook secret mismatch.', ['ip' => $request->ip()]);
                return response()->json(['error' => 'Unauthorized'], 401);
            }
        }

        try {
            $result = $this->tabbyService->verifyPayment($paymentId);
            $status = strtolower((string) ($result['status'] ?? 'unknown'));

            if (!in_array($status, ['authorized', 'closed'], true)) {
                return response()->json(['received' => true, 'status' => $status]);
            }

            $gatewayRef = $result['order']['reference_id'] ?? null;
            $paidAmount = isset($result['amount']) ? (float) $result['amount'] : null;
            $paidCurrency = $result['currency'] ?? null;

            return app(PaymentWebController::class)->completeVerifiedPaymentFromWebhook(
                $request,
                'tabby',
                'installments',
                $paymentId,
                $gatewayRef,
                $paidAmount,
                $paidCurrency,
                $result,
                $status
            );
        } catch (\Throwable $e) {
            Log::error('Tabby Webhook processing error: ' . $e->getMessage(), ['payment_id' => $paymentId]);
            return response()->json(['error' => 'Webhook processing error'], 500);
        }
    }

    /**
     * Verify Tamara HS256 JWT token using constant-time HMAC comparison.
     */
    protected function verifyTamaraJwt(string $jwt, string $secret): bool
    {
        if ($jwt === '') {
            return false;
        }

        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            return false;
        }

        [$headerB64, $payloadB64, $sigB64] = $parts;

        $header = json_decode($this->base64UrlDecode($headerB64), true);
        if (!is_array($header) || strtoupper((string) ($header['alg'] ?? '')) !== 'HS256') {
            return false;
        }

        $expectedSig = hash_hmac('sha256', "{$headerB64}.{$payloadB64}", $secret, true);
        $actualSig = $this->base64UrlDecode($sigB64);

        if ($actualSig === '' || !hash_equals($expectedSig, $actualSig)) {
            return false;
        }

        $payload = json_decode($this->base64UrlDecode($payloadB64), true);
        if (is_array($payload) && isset($payload['exp']) && is_numeric($payload['exp']) && time() > (int) $payload['exp']) {
            return false;
        }

        return true;
    }

    protected function base64UrlDecode(string $input): string
    {
        $remainder = strlen($input) % 4;
        if ($remainder) {
            $input .= str_repeat('=', 4 - $remainder);
        }
        $decoded = base64_decode(strtr($input, '-_', '+/'), true);
        return $decoded === false ? '' : $decoded;
    }
}
