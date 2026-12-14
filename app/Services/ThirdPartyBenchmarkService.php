<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use App\Models\Setting;

class ThirdPartyBenchmarkService
{
    /**
     * Return an instant, non-blocking initial payload for initial page loads.
     */
    public function getInitialBenchmarks(): array
    {
        $readyBadge = $this->getStatusBadge('idle');
        $idleMsg = __('Click "Ping & Benchmark All Suppliers" to run live probe.');

        $makeIdle = fn (string $name, string $type, string $icon, string $endpoint, bool $isConfigured) => [
            'name'          => $name,
            'type'          => $type,
            'icon'          => $icon,
            'endpoint'      => $endpoint,
            'is_configured' => $isConfigured,
            'status'        => 'idle',
            'latency_ms'    => 0,
            'http_code'     => null,
            'message'       => $idleMsg,
            'badge'         => $readyBadge,
        ];

        $traveloproConfigured = !empty(config('services.travelopro.user_id'));

        return [
            'flights'   => $makeIdle(
                __('Travelopro Flight GDS Engine'),
                'flights',
                'fas fa-plane-departure',
                config('services.travelopro.url', 'https://travelnext.works/api/aeroVE5/availability'),
                $traveloproConfigured
            ),
            'hotels'    => $makeIdle(
                __('Travelopro Hotel API Supplier'),
                'hotels',
                'fas fa-hotel',
                config('services.travelopro.hotel_url', 'https://travelnext.works/api/hotel-api-v6'),
                $traveloproConfigured
            ),
            'payments'  => [
                'tabby'  => $makeIdle('Tabby Installments', 'payment', 'fas fa-wallet', config('services.tabby.base_url', 'https://api.tabby.ai/api/v2'), !empty(config('services.tabby.public_key'))),
                'tamara' => $makeIdle('Tamara Split Payments', 'payment', 'fas fa-money-check-alt', config('services.tamara.base_url', 'https://api.tamara.co'), !empty(config('services.tamara.api_token'))),
                'tap'    => $makeIdle('Tap Payments (Mada / Apple Pay)', 'payment', 'fas fa-credit-card', config('services.tap.base_url', 'https://api.tap.company/v2'), !empty(config('services.tap.secret_key'))),
            ],
            'insurance' => $makeIdle(
                __('Sitata Travel Insurance Engine'),
                'insurance',
                'fas fa-shield-alt',
                Setting::get('sitata_api_url', 'https://staging.sitata.com/api/v2'),
                !empty(Setting::get('sitata_api_key', config('insurance.api_key', ''))) || (bool) Setting::get('insurance_mock_mode', '1')
            ),
            'messaging' => $makeIdle(
                __('Automize WhatsApp & SMS Gateway'),
                'messaging',
                'fab fa-whatsapp',
                config('services.automize.url', 'https://api.saei.automize.sa/api'),
                !empty(config('services.automize.token')) || (bool) config('services.whatsapp.simulation', false)
            ),
            'summary'   => [
                'total_services'    => 7,
                'last_probed_at'    => __('Not probed yet'),
                'last_probed_human' => __('Never'),
            ],
        ];
    }

    /**
     * Test and benchmark all third-party travel, payments, and messaging APIs.
     */
    public function benchmarkAll(): array
    {
        return [
            'flights'   => $this->testFlightSuppliers(),
            'hotels'    => $this->testHotelSuppliers(),
            'payments'  => $this->testPaymentGateways(),
            'insurance' => $this->testInsuranceGateway(),
            'messaging' => $this->testMessagingGateways(),
            'summary'   => $this->getSummaryMetrics(),
        ];
    }

    /**
     * Benchmark flight providers (Travelopro / GDS).
     */
    public function testFlightSuppliers(): array
    {
        $traveloproConfig = config('services.travelopro', []);
        $userId = $traveloproConfig['user_id'] ?? null;
        $url = $traveloproConfig['url'] ?? 'https://travelnext.works/api/aeroVE5/availability';

        $isConfigured = !empty($userId);
        $start = microtime(true);
        $status = 'unconfigured';
        $httpCode = null;
        $latency = 0;
        $message = __('API credentials not configured in .env');

        if ($isConfigured) {
            try {
                // Lightweight ping / options probe
                $response = Http::timeout(4)->connectTimeout(2)->get($url);
                $latency = round((microtime(true) - $start) * 1000, 2);
                $httpCode = $response->status();

                if ($response->successful() || $httpCode === 400 || $httpCode === 405 || $httpCode === 401) {
                    // API endpoint is reachable
                    $status = ($httpCode === 401) ? 'auth_warning' : 'operational';
                    $message = ($httpCode === 401) 
                        ? __('Endpoint reachable, but verify API access token.')
                        : __('Travelopro Flight Gateway is live and responding normally.');
                } else {
                    $status = 'degraded';
                    $message = __('API returned HTTP code: ') . $httpCode;
                }
            } catch (\Throwable $e) {
                $latency = round((microtime(true) - $start) * 1000, 2);
                $status = 'down';
                $message = __('Connection timeout or host unreachable: ') . $e->getMessage();
            }
        }

        return [
            'name'         => __('Travelopro Flight GDS Engine'),
            'type'         => 'flights',
            'icon'         => 'fas fa-plane-departure',
            'endpoint'     => $url,
            'is_configured'=> $isConfigured,
            'status'       => $status,
            'latency_ms'   => $latency,
            'http_code'    => $httpCode,
            'message'      => $message,
            'badge'        => $this->getStatusBadge($status),
        ];
    }

    /**
     * Benchmark hotel providers (Travelopro Hotel API).
     */
    public function testHotelSuppliers(): array
    {
        $traveloproConfig = config('services.travelopro', []);
        $userId = $traveloproConfig['user_id'] ?? null;
        $url = $traveloproConfig['hotel_url'] ?? 'https://travelnext.works/api/hotel-api-v6';

        $isConfigured = !empty($userId);
        $start = microtime(true);
        $status = 'unconfigured';
        $httpCode = null;
        $latency = 0;
        $message = __('API credentials not configured in .env');

        if ($isConfigured) {
            try {
                $response = Http::timeout(4)->connectTimeout(2)->get($url);
                $latency = round((microtime(true) - $start) * 1000, 2);
                $httpCode = $response->status();

                if ($response->successful() || $httpCode === 400 || $httpCode === 404 || $httpCode === 405 || $httpCode === 401) {
                    $status = ($httpCode === 401) ? 'auth_warning' : 'operational';
                    $message = ($httpCode === 401)
                        ? __('Endpoint reachable, but verify API access token.')
                        : __('Travelopro Hotel API Gateway is live and responding normally.');
                } else {
                    $status = 'degraded';
                    $message = __('API returned HTTP code: ') . $httpCode;
                }
            } catch (\Throwable $e) {
                $latency = round((microtime(true) - $start) * 1000, 2);
                $status = 'down';
                $message = __('Connection timeout or host unreachable: ') . $e->getMessage();
            }
        }

        return [
            'name'         => __('Travelopro Hotel API Supplier'),
            'type'         => 'hotels',
            'icon'         => 'fas fa-hotel',
            'endpoint'     => $url,
            'is_configured'=> $isConfigured,
            'status'       => $status,
            'latency_ms'   => $latency,
            'http_code'    => $httpCode,
            'message'      => $message,
            'badge'        => $this->getStatusBadge($status),
        ];
    }

    /**
     * Benchmark payment gateways (Tabby, Tamara, Tap, HyperPay).
     */
    public function testPaymentGateways(): array
    {
        $gateways = [];

        // 1. Tabby
        $tabbyUrl = config('services.tabby.base_url', 'https://api.tabby.ai/api/v2');
        $tabbyKey = config('services.tabby.public_key');
        $gateways['tabby'] = $this->probeUrl('Tabby Installments', 'fas fa-wallet', $tabbyUrl, !empty($tabbyKey));

        // 2. Tamara
        $tamaraUrl = config('services.tamara.base_url', 'https://api.tamara.co');
        $tamaraToken = config('services.tamara.api_token');
        $gateways['tamara'] = $this->probeUrl('Tamara Split Payments', 'fas fa-money-check-alt', $tamaraUrl, !empty($tamaraToken));

        // 3. Tap Payments
        $tapUrl = config('services.tap.base_url', 'https://api.tap.company/v2');
        $tapKey = config('services.tap.secret_key');
        $gateways['tap'] = $this->probeUrl('Tap Payments (Mada / Apple Pay)', 'fas fa-credit-card', $tapUrl, !empty($tapKey));

        return $gateways;
    }

    /**
     * Benchmark travel insurance gateway (Sitata API).
     */
    public function testInsuranceGateway(): array
    {
        $apiUrl = Setting::get('sitata_api_url', 'https://staging.sitata.com/api/v2');
        $apiKey = Setting::get('sitata_api_key', config('insurance.api_key', ''));
        $isMock = (bool) Setting::get('insurance_mock_mode', '1');

        $isConfigured = !empty($apiKey) || $isMock;
        $start = microtime(true);
        $status = 'operational';
        $httpCode = 200;
        $message = $isMock 
            ? __('Sitata Mock Sandbox Mode active. Policies generated with instant simulated validation.') 
            : __('Sitata Live Insurance API connected.');

        if (!$isMock && !empty($apiUrl)) {
            try {
                $response = Http::timeout(4)->connectTimeout(2)->get($apiUrl . '/ping');
                $httpCode = $response->status();
                if ($response->failed() && $httpCode !== 401) {
                    $status = 'degraded';
                    $message = __('API responded with HTTP: ') . $httpCode;
                }
            } catch (\Throwable $e) {
                $status = 'down';
                $message = __('Unable to reach Sitata gateway: ') . $e->getMessage();
            }
        }
        $latency = round((microtime(true) - $start) * 1000, 2);

        return [
            'name'         => __('Sitata Travel Insurance Engine'),
            'type'         => 'insurance',
            'icon'         => 'fas fa-shield-alt',
            'endpoint'     => $apiUrl,
            'is_configured'=> $isConfigured,
            'is_mock'      => $isMock,
            'status'       => $status,
            'latency_ms'   => $latency,
            'http_code'    => $httpCode,
            'message'      => $message,
            'badge'        => $this->getStatusBadge($status),
        ];
    }

    /**
     * Benchmark SMS & WhatsApp notifications (Automize REST API).
     */
    public function testMessagingGateways(): array
    {
        $apiUrl = config('services.automize.url', 'https://api.saei.automize.sa/api');
        $token = config('services.automize.token');
        $isSimulated = (bool) config('services.whatsapp.simulation', false);

        $start = microtime(true);
        $status = 'operational';
        $httpCode = 200;
        $latency = 0;
        $message = $isSimulated 
            ? __('WhatsApp simulation mode active (Messages recorded locally).') 
            : __('Automize Messaging API active for instant OTP and booking vouchers.');

        if (!$isSimulated && !empty($apiUrl)) {
            try {
                $response = Http::timeout(3)->connectTimeout(2)->get($apiUrl);
                $latency = round((microtime(true) - $start) * 1000, 2);
                $httpCode = $response->status();
            } catch (\Throwable $e) {
                $latency = round((microtime(true) - $start) * 1000, 2);
                $status = 'degraded';
                $message = __('Gateway probe notice: ') . $e->getMessage();
            }
        }

        return [
            'name'         => __('Automize WhatsApp & SMS Gateway'),
            'type'         => 'messaging',
            'icon'         => 'fab fa-whatsapp',
            'endpoint'     => $apiUrl,
            'is_configured'=> !empty($token) || $isSimulated,
            'status'       => $status,
            'latency_ms'   => $latency,
            'http_code'    => $httpCode,
            'message'      => $message,
            'badge'        => $this->getStatusBadge($status),
        ];
    }

    /**
     * Generic URL probe helper.
     */
    protected function probeUrl(string $name, string $icon, string $url, bool $isConfigured): array
    {
        $start = microtime(true);
        $status = $isConfigured ? 'operational' : 'unconfigured';
        $httpCode = null;
        $latency = 0;
        $message = $isConfigured ? __('Gateway reachable and listening.') : __('API credentials not set.');

        if ($isConfigured) {
            try {
                $response = Http::timeout(3)->connectTimeout(2)->get($url);
                $latency = round((microtime(true) - $start) * 1000, 2);
                $httpCode = $response->status();

                if ($httpCode >= 200 && $httpCode < 500) {
                    $status = 'operational';
                } else {
                    $status = 'degraded';
                    $message = __('Gateway returned HTTP code: ') . $httpCode;
                }
            } catch (\Throwable $e) {
                $latency = round((microtime(true) - $start) * 1000, 2);
                $status = 'degraded';
                $message = __('Connection timeout or DNS failure.');
            }
        }

        return [
            'name'         => $name,
            'type'         => 'payment',
            'icon'         => $icon,
            'endpoint'     => $url,
            'is_configured'=> $isConfigured,
            'status'       => $status,
            'latency_ms'   => $latency,
            'http_code'    => $httpCode,
            'message'      => $message,
            'badge'        => $this->getStatusBadge($status),
        ];
    }

    /**
     * Calculate summary metrics across all probed services.
     */
    protected function getSummaryMetrics(): array
    {
        return [
            'total_services' => 7,
            'last_probed_at' => now()->format('Y-m-d H:i:s'),
            'last_probed_human' => now()->diffForHumans(),
        ];
    }

    /**
     * Format status badge CSS class.
     */
    protected function getStatusBadge(string $status): array
    {
        return match($status) {
            'operational'  => ['class' => 'bg-success-subtle text-success border border-success-subtle', 'label' => __('Operational / Live'), 'icon' => 'fas fa-check-circle'],
            'auth_warning' => ['class' => 'bg-warning-subtle text-warning border border-warning-subtle', 'label' => __('Auth Attention'), 'icon' => 'fas fa-key'],
            'degraded'     => ['class' => 'bg-warning-subtle text-warning border border-warning-subtle', 'label' => __('Degraded / Slow'), 'icon' => 'fas fa-exclamation-triangle'],
            'down'         => ['class' => 'bg-danger-subtle text-danger border border-danger-subtle', 'label' => __('Unreachable'), 'icon' => 'fas fa-times-circle'],
            'idle'         => ['class' => 'bg-secondary-subtle text-secondary border border-secondary-subtle', 'label' => __('Ready to Probe'), 'icon' => 'fas fa-clock'],
            default        => ['class' => 'bg-secondary-subtle text-secondary border border-secondary-subtle', 'label' => __('Not Configured'), 'icon' => 'fas fa-question-circle'],
        };
    }
}
