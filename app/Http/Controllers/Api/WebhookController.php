<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AutomizeWebhookLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    /**
     * Verify the Webhook URL with Meta/Automize
     * They will send a GET request with hub.mode, hub.challenge, and hub.verify_token
     */
    public function verifyAutomize(Request $request)
    {
        $mode = $request->query('hub_mode'); // Sometimes passed as hub.mode, PHP converts . to _
        $challenge = $request->query('hub_challenge');
        $verifyToken = $request->query('hub_verify_token');

        $ourVerifyToken = (string) config('services.automize.webhook_verify_token', '');

        if ($mode === 'subscribe' && $ourVerifyToken !== '' && is_string($verifyToken) && hash_equals($ourVerifyToken, $verifyToken)) {
            Log::info('Automize Webhook Verified successfully.');
            // Meta expects the raw challenge string as a response
            return response($challenge, 200)->header('Content-Type', 'text/plain');
        }

        Log::warning('Automize Webhook Verification Failed.', [
            'mode' => $mode,
            'token_provided' => !empty($verifyToken),
            'ip' => $request->ip(),
        ]);

        return response('Forbidden', 403);
    }

    /**
     * Handle incoming Webhook Events from Meta/Automize
     */
    public function handleAutomize(Request $request)
    {
        try {
            // Verify HMAC-SHA256 signature (fail-closed in production if META_APP_SECRET is not configured)
            $appSecret = (string) (config('services.automize.webhook_secret') ?? env('META_APP_SECRET', ''));
            if ($appSecret !== '') {
                $signature = (string) $request->header('X-Hub-Signature-256', '');
                $expected = 'sha256=' . hash_hmac('sha256', $request->getContent(), $appSecret);
                if ($signature === '' || !hash_equals($expected, $signature)) {
                    Log::warning('Automize Webhook signature mismatch.', ['ip' => $request->ip()]);
                    return response('Invalid signature', 403);
                }
            } elseif (app()->isProduction()) {
                Log::error('Automize Webhook rejected: META_APP_SECRET is not configured in production.', ['ip' => $request->ip()]);
                return response('Webhook secret not configured', 403);
            }

            // Cap raw payload size to prevent DB log flooding
            if (strlen($request->getContent()) > 65536) {
                Log::warning('Automize Webhook payload exceeded 64KB limit.', ['ip' => $request->ip()]);
                return response('Payload too large', 413);
            }

            $payload = $request->json()->all();

            // Meta wraps events in an 'entry' array
            $eventType = 'unknown';
            if (isset($payload['entry'][0]['changes'][0]['value']['messages'])) {
                $eventType = 'incoming_message';
            } elseif (isset($payload['entry'][0]['changes'][0]['value']['statuses'])) {
                $eventType = 'message_status_update';
            }

            // Save the log to the database
            AutomizeWebhookLog::create([
                'event_type' => $eventType,
                'payload' => $payload
            ]);

            Log::info("Automize Webhook Event Received: {$eventType}");

            // Must always return 200 OK so Meta knows we received it
            return response('EVENT_RECEIVED', 200);

        } catch (\Exception $e) {
            Log::error('Automize Webhook Error: ' . $e->getMessage());
            // Return 200 even on error to prevent Meta from disabling the webhook
            return response('EVENT_RECEIVED', 200);
        }
    }
}
