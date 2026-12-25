<?php

namespace App\Services;

use App\Models\InsuranceApiLog;
use App\Models\InsurancePolicy;
use App\Models\InsuranceQuote;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SitataInsuranceService
{
    protected string $apiKey;
    protected string $organizationId;
    protected string $apiUrl;
    protected string $mode;
    protected string $currency;

    public function __construct(?string $mode = null)
    {
        $cfg = $mode ? SitataConfig::forMode($mode) : SitataConfig::active();
        $this->mode = $cfg['mode'];
        $this->apiKey = $cfg['api_key'];
        $this->organizationId = $cfg['organization_id'];
        $this->apiUrl = $cfg['api_url'];
        $this->currency = $cfg['currency'] ?: 'SAR';
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== '' && $this->organizationId !== '' && $this->apiUrl !== '';
    }

    public function getMode(): string
    {
        return $this->mode;
    }

    /**
     * Build Sitata HTTP client. Never disables TLS verification in production.
     */
    protected function httpClient(int $timeout = 25, ?string $locale = null): PendingRequest
    {
        $lang = $locale ?: (app()->getLocale() === 'ar' ? 'ar' : 'en');
        $client = Http::timeout($timeout)
            ->acceptJson()
            ->asJson()
            ->withHeaders([
                'Authorization'   => 'TKN ' . $this->apiKey,
                'Organization'    => $this->organizationId,
                'Accept-Language' => $lang,
            ]);

        if (app()->isLocal()) {
            $client = $client->withoutVerifying();
        }

        return $client;
    }

    /**
     * Resolve IATA airport code, city name, or country name to ISO 3166-1 alpha-2 code.
     */
    public function resolveCountryCode(?string $code, string $fallback = 'SA'): string
    {
        if (empty($code)) {
            return $fallback;
        }
        $raw = trim($code);
        $clean = strtoupper($raw);

        if ($clean === 'GLOBAL' || $clean === 'WORLDWIDE' || $clean === 'N/A') {
            return $fallback;
        }

        if (strlen($clean) === 2 && ctype_alpha($clean)) {
            return $clean;
        }

        if (strlen($clean) === 3 && ctype_alpha($clean)) {
            try {
                $airport = \App\Models\Airport::where('airport_code', $clean)->first();
                if ($airport && !empty($airport->country_code)) {
                    $iso = strtoupper(substr(trim($airport->country_code), 0, 2));
                    if (strlen($iso) === 2 && ctype_alpha($iso)) {
                        return $iso;
                    }
                }
            } catch (\Throwable $e) {
            }

            $common = [
                'JED' => 'SA', 'RUH' => 'SA', 'DMM' => 'SA', 'MED' => 'SA', 'AHB' => 'SA', 'TIF' => 'SA', 'ELQ' => 'SA',
                'GIZ' => 'SA', 'HAS' => 'SA', 'ABT' => 'SA', 'HOF' => 'SA', 'TUU' => 'SA', 'YNB' => 'SA',
                'IST' => 'TR', 'SAW' => 'TR', 'AYT' => 'TR', 'ADB' => 'TR', 'ESB' => 'TR', 'TZX' => 'TR',
                'DXB' => 'AE', 'AUH' => 'AE', 'SHJ' => 'AE', 'DWC' => 'AE',
                'CAI' => 'EG', 'HBE' => 'EG', 'SSH' => 'EG', 'HRG' => 'EG', 'LXR' => 'EG',
                'AMM' => 'JO', 'AQJ' => 'JO', 'BEY' => 'LB', 'BAH' => 'BH', 'KWI' => 'KW', 'DOH' => 'QA', 'MCT' => 'OM',
                'MLE' => 'MV', 'ZRH' => 'CH', 'GVA' => 'CH', 'VIE' => 'AT', 'ATH' => 'GR', 'TBS' => 'GE', 'GYD' => 'AZ',
                'SJJ' => 'BA', 'LHR' => 'GB', 'LGW' => 'GB', 'MAN' => 'GB', 'STN' => 'GB',
                'CDG' => 'FR', 'ORY' => 'FR', 'NCE' => 'FR', 'LYS' => 'FR',
                'FRA' => 'DE', 'MUC' => 'DE', 'BER' => 'DE', 'HAM' => 'DE',
                'FCO' => 'IT', 'MXP' => 'IT', 'VCE' => 'IT', 'BLQ' => 'IT',
                'MAD' => 'ES', 'BCN' => 'ES', 'AGP' => 'ES', 'VLC' => 'ES',
                'AMS' => 'NL', 'JFK' => 'US', 'LAX' => 'US', 'ORD' => 'US', 'MIA' => 'US', 'SFO' => 'US',
                'YYZ' => 'CA', 'YVR' => 'CA', 'KUL' => 'MY', 'BKK' => 'TH', 'SIN' => 'SG', 'CGK' => 'ID', 'DPS' => 'ID',
                'DEL' => 'IN', 'BOM' => 'IN', 'DAC' => 'BD', 'ISB' => 'PK', 'KHI' => 'PK', 'CMN' => 'MA', 'TUN' => 'TN',
            ];

            if (isset($common[$clean])) {
                return $common[$clean];
            }
        }

        $countryMap = [
            'المملكة العربية السعودية' => 'SA', 'السعودية' => 'SA', 'SAUDI ARABIA' => 'SA', 'KSA' => 'SA',
            'جزر المالديف' => 'MV', 'المالديف' => 'MV', 'MALDIVES' => 'MV',
            'سويسرا' => 'CH', 'SWITZERLAND' => 'CH',
            'تركيا' => 'TR', 'TURKEY' => 'TR', 'TURKIYE' => 'TR', 'TÜRKIYE' => 'TR',
            'مصر' => 'EG', 'جمهورية مصر العربية' => 'EG', 'EGYPT' => 'EG',
            'الإمارات العربية المتحدة' => 'AE', 'الإمارات' => 'AE', 'UNITED ARAB EMIRATES' => 'AE', 'UAE' => 'AE',
            'المملكة المتحدة' => 'GB', 'بريطانيا' => 'GB', 'إنجلترا' => 'GB', 'UNITED KINGDOM' => 'GB', 'UK' => 'GB',
            'فرنسا' => 'FR', 'FRANCE' => 'FR',
            'إيطاليا' => 'IT', 'ITALY' => 'IT',
            'إسبانيا' => 'ES', 'SPAIN' => 'ES',
            'ألمانيا' => 'DE', 'GERMANY' => 'DE',
            'النمسا' => 'AT', 'AUSTRIA' => 'AT',
            'اليونان' => 'GR', 'GREECE' => 'GR',
            'جورجيا' => 'GE', 'GEORGIA' => 'GE',
            'أذربيجان' => 'AZ', 'AZERBAIJAN' => 'AZ',
            'البوسنة والهرسك' => 'BA', 'البوسنة' => 'BA', 'BOSNIA' => 'BA', 'BOSNIA AND HERZEGOVINA' => 'BA',
            'ماليزيا' => 'MY', 'MALAYSIA' => 'MY',
            'تايلاند' => 'TH', 'THAILAND' => 'TH',
            'إندونيسيا' => 'ID', 'INDONESIA' => 'ID', 'BALI' => 'ID',
            'قطر' => 'QA', 'QATAR' => 'QA',
            'البحرين' => 'BH', 'BAHRAIN' => 'BH',
            'الكويت' => 'KW', 'KUWAIT' => 'KW',
            'سلطنة عمان' => 'OM', 'عمان' => 'OM', 'OMAN' => 'OM',
            'الأردن' => 'JO', 'JORDAN' => 'JO',
            'لبنان' => 'LB', 'LEBANON' => 'LB',
            'المغرب' => 'MA', 'MOROCCO' => 'MA',
            'تونس' => 'TN', 'TUNISIA' => 'TN',
            'الولايات المتحدة' => 'US', 'أمريكا' => 'US', 'UNITED STATES' => 'US', 'USA' => 'US',
            'كندا' => 'CA', 'CANADA' => 'CA',
            'سنغافورة' => 'SG', 'SINGAPORE' => 'SG',
            'الهند' => 'IN', 'INDIA' => 'IN',
            'باكستان' => 'PK', 'PAKISTAN' => 'PK',
        ];

        if (isset($countryMap[$raw])) {
            return $countryMap[$raw];
        }
        if (isset($countryMap[$clean])) {
            return $countryMap[$clean];
        }

        try {
            $country = \App\Models\Country::where('iso', $clean)
                ->orWhere('name_en', $raw)
                ->orWhere('name_ar', $raw)
                ->orWhere('nicename', $raw)
                ->first();
            if ($country && !empty($country->iso)) {
                $iso = strtoupper(substr(trim($country->iso), 0, 2));
                if (strlen($iso) === 2 && ctype_alpha($iso)) {
                    return $iso;
                }
            }
        } catch (\Throwable $e) {
        }

        try {
            $city = \App\Models\HotelCity::where('city_name_ar', $raw)
                ->orWhere('city_name_en', $raw)
                ->orWhere('country_name_ar', $raw)
                ->orWhere('country_name_en', $raw)
                ->first();
            if ($city && !empty($city->country_code)) {
                $iso = strtoupper(substr(trim($city->country_code), 0, 2));
                if (strlen($iso) === 2 && ctype_alpha($iso)) {
                    return $iso;
                }
            }
        } catch (\Throwable $e) {
        }

        return $fallback;
    }

    /**
     * Request a live Travel Insurance Quote directly from Sitata API v2:
     * POST /api/v2/products/with_quotes
     */
    public function getQuote(array $params): array
    {
        if (!SitataConfig::isEnabled()) {
            return [
                'success' => false,
                'message' => __('Travel insurance service is currently disabled.'),
            ];
        }

        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'message' => __('Travel insurance provider is not configured.'),
            ];
        }

        $startTime = microtime(true);
        $quoteRef = 'QUO-' . strtoupper(Str::random(8));

        $originCountry = $this->resolveCountryCode($params['origin_country'] ?? 'SA', 'SA');
        $destCountry = $this->resolveCountryCode($params['destination_country'] ?? null, 'TR');
        $regionCode = !empty($params['region_code']) ? strtoupper(trim((string) $params['region_code'])) : null;
        $currency = strtoupper(trim((string) ($params['currency'] ?? $this->currency ?: 'SAR')));
        $bookingType = (string) ($params['booking_type'] ?? 'flight');

        [$startCarbon, $finishCarbon, $durationDays] = $this->normalizeFutureTripDates(
            $params['departure_date'] ?? null,
            $params['return_date'] ?? null
        );

        $tripCost = max(0.0, floatval($params['trip_cost'] ?? 0));
        $paxCount = max(1, min(20, intval($params['passengers_count'] ?? 1)));

        $subscriptionBlock = $this->buildQuoteSubscriptionBlock($params, $originCountry, $paxCount);

        $payload = [
            'currency_code' => $currency,
            'country_code'  => $originCountry,
            'region_code'   => $regionCode,
            'subscriptions' => [$subscriptionBlock],
            'trip'          => [
                'destinations' => [[
                    'country_code' => $destCountry,
                    'entry_date'   => $startCarbon->timestamp,
                    'exit_date'    => $finishCarbon->timestamp,
                    'type'         => 0,
                ]],
                'start'         => $startCarbon->timestamp,
                'finish'        => $finishCarbon->timestamp,
                'total_cost'    => (int) round($tripCost * 100),
                'currency_code' => $currency,
            ],
        ];

        if (!empty($params['product_ids']) && is_array($params['product_ids'])) {
            $payload['product_ids'] = array_values($params['product_ids']);
        } elseif (!empty($params['product_identifier'])) {
            $payload['product_ids'] = [(string) $params['product_identifier']];
        }

        $endpoint = $this->apiUrl . '/products/with_quotes';

        try {
            $response = $this->httpClient(20)->post($endpoint, $payload);
            $statusCode = $response->status();
            $rawBody = $response->json();
        } catch (\Throwable $e) {
            $execTime = microtime(true) - $startTime;
            $this->logApi('quote', $endpoint, 'POST', $payload, ['error' => $e->getMessage()], 0, $execTime, null);
            Log::error('Sitata with_quotes connection error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => __('Unable to reach travel insurance provider right now. You may continue your booking without insurance.'),
            ];
        }

        $execTime = microtime(true) - $startTime;
        $this->logApi('quote', $endpoint, 'POST', $payload, $rawBody ?? ['body' => substr($response->body(), 0, 500)], $statusCode, $execTime, null);

        if (!$response->successful() || !is_array($rawBody)) {
            $apiErr = is_array($rawBody) ? ($rawBody['error'] ?? $rawBody['message'] ?? null) : null;
            Log::warning("Sitata with_quotes HTTP {$statusCode}", ['error' => $apiErr]);

            return [
                'success' => false,
                'message' => $apiErr ?: __('No travel insurance quotes are available for this trip.'),
            ];
        }

        // Normalize list of quote items returned by Sitata
        $quoteItems = isset($rawBody[0]) && is_array($rawBody[0])
            ? $rawBody
            : (isset($rawBody['products']) ? [$rawBody] : []);

        // Filter valid quote items with at least 1 product and positive total
        $quoteItems = array_values(array_filter($quoteItems, function ($item) {
            return is_array($item) && !empty($item['products']) && isset($item['total']) && intval($item['total']) > 0;
        }));

        if (empty($quoteItems)) {
            return [
                'success' => false,
                'message' => __('No travel insurance plans are available for this destination or dates.'),
            ];
        }

        // Pick requested product identifier if passed, otherwise primary Sitata recommendation / first item
        $selectedQuote = $quoteItems[0];
        $preferredIdentifier = $params['product_identifier'] ?? null;
        if ($preferredIdentifier) {
            foreach ($quoteItems as $item) {
                foreach (($item['products'] ?? []) as $prod) {
                    if (($prod['identifier'] ?? null) === $preferredIdentifier || ($prod['id'] ?? null) === $preferredIdentifier) {
                        $selectedQuote = $item;
                        break 2;
                    }
                }
            }
        }

        $products = $selectedQuote['products'] ?? [];
        $primaryProduct = $products[0] ?? [];

        // Exact Sitata pricing rules: ALWAYS display & charge `total`, never `cost` alone
        $modifier = floatval($selectedQuote['cost_modifier'] ?? 0.01);
        if ($modifier <= 0) {
            $modifier = 0.01;
        }
        $basePremium = round(floatval($selectedQuote['cost'] ?? 0) * $modifier, 2);
        $taxes = round((floatval($selectedQuote['taxes'] ?? 0) + floatval($selectedQuote['insurance_taxes'] ?? 0)) * $modifier, 2);
        $sellingPrice = round(floatval($selectedQuote['total'] ?? 0) * $modifier, 2);
        $quoteCurrency = strtoupper((string) ($selectedQuote['currency_code'] ?? $currency));

        // Built-in distributor commission from Sitata `splits`
        $platformProfit = 0.0;
        foreach (($selectedQuote['splits'] ?? []) as $split) {
            if (($split['company_id'] ?? null) === $this->organizationId) {
                $platformProfit = round(floatval($split['amount'] ?? 0) * $modifier, 2);
                break;
            }
        }
        $netCost = round(max(0.0, $sellingPrice - $platformProfit), 2);
        $unitPrice = $paxCount > 0 ? round($sellingPrice / $paxCount, 2) : $sellingPrice;

        $locale = app()->getLocale() === 'ar' ? 'ar' : 'en';
        $documents = $this->selectProductDocuments($products, $originCountry, $regionCode, $locale);
        $benefits = $this->formatSitataBenefits($primaryProduct['benefits'] ?? []);
        $productIdentifier = (string) ($primaryProduct['identifier'] ?? $primaryProduct['id'] ?? '');
        $productName = (string) ($primaryProduct['name'] ?? 'Sitata Travel Protection');
        $disclaimer = (string) ($primaryProduct['disclaimer'] ?? '');
        $schengenCompliant = (bool) ($primaryProduct['schengen_compliant'] ?? false);
        $refundWindow = isset($primaryProduct['refund_window']) ? (int) $primaryProduct['refund_window'] : null;

        $normalizedRaw = [
            'mode'                   => $this->mode,
            'sitata_quote_id'        => $selectedQuote['id'] ?? null,
            'product_quote_group_id' => $selectedQuote['product_quote_group_id'] ?? null,
            'origin_country'         => $originCountry,
            'destination_country'    => $destCountry,
            'region_code'            => $regionCode,
            'product_id'             => $primaryProduct['id'] ?? null,
            'product_identifier'     => $productIdentifier,
            'product_name'           => $productName,
            'product_description'    => $primaryProduct['description'] ?? null,
            'schengen_compliant'     => $schengenCompliant,
            'refund_window'          => $refundWindow,
            'max_age'                => $primaryProduct['max_age'] ?? null,
            'max_trip_length'        => $primaryProduct['max_trip_length'] ?? null,
            'disclaimer'             => $disclaimer,
            'documents'              => $documents,
            'benefits'               => $benefits,
            'base_premium'           => $basePremium,
            'taxes'                  => $taxes,
            'total'                  => $sellingPrice,
            'cost_modifier'          => $modifier,
            'cost_symbol'            => $selectedQuote['cost_symbol'] ?? $quoteCurrency,
            'splits'                 => $selectedQuote['splits'] ?? [],
        ];

        $ages = $this->extractPassengerAges($params, $paxCount);

        $insuranceQuote = InsuranceQuote::create([
            'user_id'             => auth()->id() ?? ($params['user_id'] ?? null),
            'quote_reference'     => $quoteRef,
            'external_quote_id'   => $selectedQuote['id'] ?? null,
            'booking_type'        => $bookingType,
            'destination_country' => $destCountry,
            'departure_date'      => $startCarbon->toDateString(),
            'return_date'         => $finishCarbon->toDateString(),
            'duration_days'       => $durationDays,
            'trip_cost'           => $tripCost,
            'passengers_count'    => $paxCount,
            'passengers_ages'     => $ages,
            'coverage_type'       => $productIdentifier ?: 'sitata',
            'net_cost'            => $netCost,
            'selling_price'       => $sellingPrice,
            'platform_profit'     => $platformProfit,
            'currency'            => $quoteCurrency,
            'raw_quote_data'      => $normalizedRaw,
            'expires_at'          => now()->addHours(2),
        ]);

        return [
            'success'                => true,
            'provider'               => 'Sitata',
            'mode'                   => $this->mode,
            'quote_id'               => $insuranceQuote->id,
            'quote_reference'        => $quoteRef,
            'external_quote_id'      => $selectedQuote['id'] ?? null,
            'product_identifier'     => $productIdentifier,
            'product_name'           => $productName,
            'product_description'    => $primaryProduct['description'] ?? '',
            'coverage_title'         => $productName,
            'schengen_compliant'     => $schengenCompliant,
            'refund_window'          => $refundWindow,
            'disclaimer'             => $disclaimer,
            'documents'              => $documents,
            'benefits'               => $benefits,
            'base_premium'           => $basePremium,
            'taxes'                  => $taxes,
            'net_cost'               => $netCost,
            'selling_price'          => $sellingPrice,
            'unit_price'             => $unitPrice,
            'platform_profit'        => $platformProfit,
            'currency'               => $quoteCurrency,
            'duration_days'          => $durationDays,
            'passengers_count'       => $paxCount,
            'origin_country'         => $originCountry,
            'destination_country'    => $destCountry,
            'departure_date'         => $startCarbon->toDateString(),
            'return_date'            => $finishCarbon->toDateString(),
            'expires_at'             => $insuranceQuote->expires_at->toIso8601String(),
        ];
    }

    /**
     * Resolve an authoritative server-side InsuranceQuote for booking creation.
     * Reuses a valid unexpired quote if parameters match, otherwise requests a fresh live Sitata quote.
     * Never trusts client-supplied insurance_amount.
     */
    public function resolveQuoteForBooking(array $params, ?int $quoteId = null): InsuranceQuote
    {
        if (!SitataConfig::isEnabled()) {
            throw new \RuntimeException(__('Travel insurance service is currently unavailable.'));
        }

        $bookingType = (string) ($params['booking_type'] ?? 'flight');
        $paxCount = max(1, (int) ($params['passengers_count'] ?? 1));
        $destCountry = $this->resolveCountryCode($params['destination_country'] ?? null, 'TR');
        $originCountry = $this->resolveCountryCode($params['origin_country'] ?? 'SA', 'SA');
        $currentUserId = auth()->id() ?? ($params['user_id'] ?? null);

        if ($quoteId) {
            $existing = InsuranceQuote::find($quoteId);
            if ($existing) {
                $ownerMatches = $existing->user_id === null || ($currentUserId !== null && (int) $existing->user_id === (int) $currentUserId);
                $notExpired = $existing->expires_at === null || $existing->expires_at->isFuture();
                $rawOrigin = $existing->raw_quote_data['origin_country'] ?? 'SA';
                $sameParams = $existing->booking_type === $bookingType
                    && (int) $existing->passengers_count === $paxCount
                    && strtoupper((string) $existing->destination_country) === $destCountry
                    && strtoupper((string) $rawOrigin) === $originCountry
                    && !empty($existing->raw_quote_data['product_identifier'])
                    && floatval($existing->selling_price) > 0;

                if ($ownerMatches && $notExpired && $sameParams) {
                    if ($existing->user_id === null && $currentUserId !== null) {
                        $existing->update(['user_id' => $currentUserId]);
                    }
                    return $existing;
                }
            }
        }

        // Request a fresh live quote from Sitata
        $fresh = $this->getQuote($params);
        if (empty($fresh['success']) || empty($fresh['quote_id'])) {
            throw new \RuntimeException($fresh['message'] ?? __('Unable to verify travel insurance quote with Sitata.'));
        }

        return InsuranceQuote::findOrFail($fresh['quote_id']);
    }

    /**
     * Issue a REAL Sitata Insurance Policy / Subscription:
     * POST /api/v2/org/{company_id}/subscriptions
     *
     * Fail-closed: throws RuntimeException if Sitata rejects or fails the purchase.
     */
    public function issuePolicy(InsuranceQuote $quote, array $travelersData, $booking = null, string $bookingType = 'flight'): InsurancePolicy
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('Sitata API credentials are not configured.');
        }

        // Idempotency: return existing active policy for the same booking
        if ($booking) {
            $existingQuery = InsurancePolicy::where('status', 'active');
            if ($bookingType === 'flight') {
                $existingQuery->where('booking_id', $booking->id);
            } elseif ($bookingType === 'trip') {
                $existingQuery->where('trip_booking_id', $booking->id);
            } elseif ($bookingType === 'hotel') {
                $existingQuery->where('hotel_booking_id', $booking->id);
            }
            $existing = $existingQuery->first();
            if ($existing) {
                return $existing;
            }
        }

        $startTime = microtime(true);
        $rawQuote = is_array($quote->raw_quote_data) ? $quote->raw_quote_data : [];
        $productIdentifier = (string) ($rawQuote['product_identifier'] ?? '');
        if ($productIdentifier === '') {
            throw new \RuntimeException('Missing Sitata product identifier on insurance quote #' . $quote->id);
        }

        $originCountry = $this->resolveCountryCode($rawQuote['origin_country'] ?? 'SA', 'SA');
        $destCountry = $this->resolveCountryCode($quote->destination_country, 'TR');
        $regionCode = $rawQuote['region_code'] ?? null;
        $currency = strtoupper((string) ($quote->currency ?: $this->currency ?: 'SAR'));

        [$startCarbon, $finishCarbon, $durationDays] = $this->normalizeFutureTripDates(
            $quote->departure_date,
            $quote->return_date
        );

        // Normalize lead traveler + beneficiaries per Sitata spec
        $normalizedTravelers = $this->normalizeTravelersForPurchase($travelersData, $booking, $originCountry);
        $lead = $normalizedTravelers[0];
        $beneficiaries = [];
        foreach (array_slice($normalizedTravelers, 1) as $pax) {
            $beneficiaries[] = [
                'name'     => $pax['full_name'],
                'birthday' => $pax['dob'],
                'relation' => $pax['relation'],
            ];
        }

        $bookingRef = $booking
            ? (string) ($booking->booking_reference ?? $booking->reference_num ?? ('BK-' . $booking->id))
            : $quote->quote_reference;

        $payload = [
            'currency_code' => $currency,
            'country_code'  => $originCountry,
            'region_code'   => $regionCode,
            'metadata'      => [
                'flyvio_booking_type' => $bookingType,
                'flyvio_booking_id'   => $booking ? (string) $booking->id : '',
                'flyvio_booking_ref'  => $bookingRef,
                'flyvio_quote_ref'    => $quote->quote_reference,
            ],
            'subscriptions' => [[
                'product_ids'   => [$productIdentifier],
                'beneficiaries' => $beneficiaries,
                'user'          => [
                    'name'         => $lead['full_name'],
                    'email'        => $lead['email'],
                    'birthday'     => $lead['dob'],
                    'home_country' => $lead['home_country'],
                ],
            ]],
            'trip' => [
                'destinations' => [[
                    'country_code' => $destCountry,
                    'entry_date'   => $startCarbon->timestamp,
                    'exit_date'    => $finishCarbon->timestamp,
                    'type'         => 0,
                ]],
                'start'         => $startCarbon->timestamp,
                'finish'        => $finishCarbon->timestamp,
                'total_cost'    => (int) round(max(0, floatval($quote->trip_cost)) * 100),
                'currency_code' => $currency,
            ],
        ];

        $endpoint = $this->apiUrl . '/org/' . $this->organizationId . '/subscriptions';

        // Retry transient 409 (prepaid_balance_busy) or 5xx/network errors per Sitata docs; never retry 422
        $response = null;
        $statusCode = 0;
        $rawResponse = null;
        $lastError = null;
        $maxAttempts = 3;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                $response = $this->httpClient(30)->post($endpoint, $payload);
                $statusCode = $response->status();
                $rawResponse = $response->json();

                if ($response->successful()) {
                    break;
                }

                $errorCode = is_array($rawResponse) ? ($rawResponse['error_code'] ?? null) : null;
                $lastError = is_array($rawResponse)
                    ? ($rawResponse['error'] ?? $rawResponse['message'] ?? json_encode($rawResponse))
                    : substr($response->body(), 0, 300);

                // Never retry insufficient balance or client validation errors
                if ($statusCode === 422 || ($statusCode >= 400 && $statusCode < 500 && $statusCode !== 409)) {
                    break;
                }

                if ($attempt < $maxAttempts) {
                    usleep($attempt * 700000);
                }
            } catch (\Throwable $e) {
                $lastError = $e->getMessage();
                if ($attempt < $maxAttempts) {
                    usleep($attempt * 700000);
                }
            }
        }

        $execTime = microtime(true) - $startTime;

        if (!$response || !$response->successful() || !is_array($rawResponse)) {
            $this->logApi('issue', $endpoint, 'POST', $payload, $rawResponse ?? ['error' => $lastError], $statusCode, $execTime, null);
            Log::error("Sitata policy purchase failed (HTTP {$statusCode}): {$lastError}", [
                'booking_type' => $bookingType,
                'booking_id'   => $booking?->id,
                'quote_id'     => $quote->id,
            ]);
            throw new \RuntimeException("Sitata policy issuance failed (HTTP {$statusCode}): " . ($lastError ?: 'Unknown error'));
        }

        $sub = (isset($rawResponse[0]) && is_array($rawResponse[0])) ? $rawResponse[0] : $rawResponse;
        $externalPolicyId = $sub['id'] ?? null;

        if (empty($externalPolicyId)) {
            $this->logApi('issue', $endpoint, 'POST', $payload, $rawResponse, $statusCode, $execTime, null);
            throw new \RuntimeException('Sitata API returned 2xx but no subscription ID was found.');
        }

        $humanId = $sub['human_id'] ?? null;
        $thirdPartyNum = $sub['third_party_policy_num'] ?? null;
        $policyNumber = $thirdPartyNum ?: ($humanId ?: ('SIT-' . strtoupper(Str::random(8))));
        $certNumber = $humanId ?: ($sub['invoices'][0]['sitata_invoice_id'] ?? ('CERT-' . date('Ymd') . '-' . strtoupper(Str::random(6))));

        // Extract Sitata's official post-purchase documents & stable certificate links
        $officialDocs = $this->extractSubscriptionDocuments($sub);
        $primaryPdfUrl = $officialDocs[0]['url'] ?? null;

        // Sanitize subscription snapshot before storing (strip traveller authentication_token)
        $sanitizedSub = $this->redactSensitiveData($sub);
        $sanitizedSub['sitata_mode'] = $this->mode;
        $sanitizedSub['official_documents'] = $officialDocs;
        $sanitizedSub['product_name'] = $sub['products'][0]['name'] ?? ($rawQuote['product_name'] ?? 'Sitata Travel Protection');
        $sanitizedSub['product_identifier'] = $sub['products'][0]['identifier'] ?? $productIdentifier;
        $sanitizedSub['disclaimer'] = $rawQuote['disclaimer'] ?? ($sub['products'][0]['disclaimer'] ?? '');

        $bookingId = ($bookingType === 'flight' && $booking) ? $booking->id : null;
        $tripBookingId = ($bookingType === 'trip' && $booking) ? $booking->id : null;
        $hotelBookingId = ($bookingType === 'hotel' && $booking) ? $booking->id : null;

        $policy = InsurancePolicy::create([
            'user_id'             => $quote->user_id ?? (auth()->id() ?: ($booking?->user_id ?? null)),
            'insurance_quote_id'  => $quote->id,
            'booking_id'          => $bookingId,
            'trip_booking_id'     => $tripBookingId,
            'hotel_booking_id'    => $hotelBookingId,
            'booking_type'        => $bookingType,
            'policy_number'       => $policyNumber,
            'external_policy_id'  => $externalPolicyId,
            'certificate_number'  => $certNumber,
            'status'              => 'active',
            'coverage_type'       => $sanitizedSub['product_name'],
            'destination_country' => $destCountry,
            'departure_date'      => $startCarbon->toDateString(),
            'return_date'         => $finishCarbon->toDateString(),
            'duration_days'       => $durationDays,
            'insured_passengers'  => $normalizedTravelers,
            'net_cost'            => $quote->net_cost,
            'selling_price'       => $quote->selling_price,
            'platform_profit'     => $quote->platform_profit,
            'currency'            => $currency,
            'pdf_url'             => $primaryPdfUrl,
            'emergency_phone'     => Setting::get('insurance_emergency_phone', config('insurance.emergency_phone')),
            'raw_policy_data'     => $sanitizedSub,
            'issued_at'           => now(),
        ]);

        // Generate FlyVio companion summary PDF on private 'local' disk
        try {
            $invoiceService = app(InvoiceService::class);
            if (method_exists($invoiceService, 'generateInsurancePolicyPdf')) {
                $pdfPath = $invoiceService->generateInsurancePolicyPdf($policy);
                if ($pdfPath) {
                    $policy->update(['pdf_path' => $pdfPath]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Local Insurance PDF generation error: ' . $e->getMessage());
        }

        // Link policy back to booking
        if ($booking) {
            $booking->insurance_policy_id = $policy->id;
            if (empty($booking->insurance_quote_id)) {
                $booking->insurance_quote_id = $quote->id;
            }
            if ((float) ($booking->insurance_amount ?? 0) <= 0) {
                $booking->insurance_amount = $policy->selling_price;
            }
            $booking->save();
        }

        $this->logApi('issue', $endpoint, 'POST', $payload, $sanitizedSub, $statusCode, $execTime, $policy->id);

        return $policy;
    }

    /**
     * Cancel / Close a Sitata Subscription:
     * POST /api/v2/subscriptions/{subscription_id}/close
     */
    public function cancelPolicy(InsurancePolicy $policy, string $reason = ''): array
    {
        $startTime = microtime(true);

        if ($policy->status === 'cancelled') {
            return ['success' => true, 'message' => __('Policy is already cancelled.')];
        }

        // Legacy simulated record without a real Sitata subscription UUID
        if (empty($policy->external_policy_id) || str_starts_with($policy->external_policy_id, 'sit_pol_demo_')) {
            $policy->update([
                'status'       => 'cancelled',
                'cancelled_at' => now(),
            ]);
            return [
                'success' => true,
                'message' => __('Legacy local policy marked as cancelled.'),
                'local_only' => true,
            ];
        }

        if (!$this->isConfigured()) {
            return ['success' => false, 'message' => __('Sitata API is not configured.')];
        }

        $endpoint = $this->apiUrl . '/subscriptions/' . $policy->external_policy_id . '/close';
        $payload = array_filter(['reason' => $reason ?: 'Cancelled by customer/admin']);

        try {
            $response = $this->httpClient(20)->post($endpoint, $payload);
            $statusCode = $response->status();
            $rawResponse = $response->json();
        } catch (\Throwable $e) {
            $execTime = microtime(true) - $startTime;
            $this->logApi('cancel', $endpoint, 'POST', $payload, ['error' => $e->getMessage()], 0, $execTime, $policy->id);
            Log::error('Sitata close subscription connection error: ' . $e->getMessage());

            return ['success' => false, 'message' => __('Could not reach Sitata to cancel policy.')];
        }

        $execTime = microtime(true) - $startTime;
        $this->logApi('cancel', $endpoint, 'POST', $payload, $rawResponse ?? ['body' => substr($response->body(), 0, 500)], $statusCode, $execTime, $policy->id);

        if (!$response->successful()) {
            $apiErr = is_array($rawResponse) ? ($rawResponse['error'] ?? $rawResponse['message'] ?? null) : null;
            return [
                'success' => false,
                'status_code' => $statusCode,
                'message' => $apiErr ?: __('Sitata refused cancellation (HTTP :code).', ['code' => $statusCode]),
            ];
        }

        $policy->update([
            'status'       => 'cancelled',
            'cancelled_at' => now(),
        ]);

        return [
            'success' => true,
            'status_code' => $statusCode,
            'message' => __('Policy cancelled successfully with Sitata.'),
            'data' => $rawResponse,
        ];
    }

    /**
     * Cancel any active Sitata policy linked to a Flight, Hotel, or Trip booking.
     * Returns exact financial guidance on whether the insurance premium is refundable to the customer.
     */
    public function cancelLinkedPolicyForBooking($booking, string $bookingType, string $reason = 'Linked booking cancelled by customer'): array
    {
        $insAmount = round(max(0.0, floatval($booking->insurance_amount ?? 0)), 2);

        // Find active linked InsurancePolicy
        $policy = null;
        if (!empty($booking->insurance_policy_id)) {
            $policy = InsurancePolicy::find($booking->insurance_policy_id);
        }
        if (!$policy) {
            $q = InsurancePolicy::query();
            if ($bookingType === 'flight') {
                $q->where('booking_id', $booking->id);
            } elseif ($bookingType === 'hotel') {
                $q->where('hotel_booking_id', $booking->id);
            } elseif ($bookingType === 'trip') {
                $q->where('trip_booking_id', $booking->id);
            }
            $policy = $q->latest()->first();
        }

        // Check if an automatic issuance-failure refund was already credited to wallet
        $alreadyAutoRefunded = \App\Models\WalletTransaction::where('reference_type', "insurance_issue_refund_{$bookingType}")
            ->where('reference_id', (int) $booking->id)
            ->exists();

        if (!$policy) {
            $refundable = ($insAmount > 0 && !$alreadyAutoRefunded) ? $insAmount : 0.0;
            return [
                'has_policy'               => false,
                'cancelled'                => false,
                'refundable_insurance'     => $refundable,
                'non_refundable_insurance' => 0.0,
                'policy'                   => null,
                'message'                  => null,
            ];
        }

        $policyValue = $insAmount > 0 ? $insAmount : round(floatval($policy->selling_price ?? 0), 2);

        if ($policy->status === 'cancelled') {
            return [
                'has_policy'               => true,
                'cancelled'                => true,
                'refundable_insurance'     => $alreadyAutoRefunded ? 0.0 : $policyValue,
                'non_refundable_insurance' => 0.0,
                'policy'                   => $policy,
                'message'                  => __('Linked insurance policy was already cancelled.'),
            ];
        }

        $cancelResult = $this->cancelPolicy($policy, $reason);

        if (!empty($cancelResult['success'])) {
            return [
                'has_policy'               => true,
                'cancelled'                => true,
                'refundable_insurance'     => $alreadyAutoRefunded ? 0.0 : $policyValue,
                'non_refundable_insurance' => 0.0,
                'policy'                   => $policy->fresh(),
                'message'                  => $cancelResult['message'] ?? __('Linked insurance policy cancelled with Sitata.'),
            ];
        }

        // Sitata refused cancellation (e.g. past 14-day cooling-off window or trip already started):
        // Policy remains ACTIVE for the traveler, so do NOT refund insurance premium out of platform funds.
        return [
            'has_policy'               => true,
            'cancelled'                => false,
            'refundable_insurance'     => 0.0,
            'non_refundable_insurance' => $policyValue,
            'policy'                   => $policy->fresh(),
            'message'                  => $cancelResult['message'] ?? __('Insurance policy could not be cancelled with Sitata and remains active.'),
        ];
    }

    /**
     * Fetch organization's prepaid balance status from Sitata:
     * GET /api/v2/org/{company_id}/prepaid
     */
    public function getPrepaidBalance(): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'message' => __('Sitata API is not configured.')];
        }

        try {
            $response = $this->httpClient(15)->get($this->apiUrl . '/org/' . $this->organizationId . '/prepaid');
            if ($response->successful()) {
                return ['success' => true, 'data' => $response->json()];
            }
            return ['success' => false, 'status_code' => $response->status(), 'message' => $response->body()];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Test connectivity, list enabled products, and read prepaid balance for a given config.
     */
    public function testConnection(?array $override = null): array
    {
        $apiKey = trim((string) ($override['api_key'] ?? $this->apiKey));
        $orgId = trim((string) ($override['organization_id'] ?? $this->organizationId));
        $apiUrl = SitataConfig::normalizeApiUrl((string) ($override['api_url'] ?? $this->apiUrl));

        if ($apiKey === '' || $orgId === '') {
            return [
                'success' => false,
                'message' => __('Please provide both Organization ID and Private API Key.'),
            ];
        }

        $startTime = microtime(true);
        $client = Http::timeout(15)->acceptJson()->withHeaders([
            'Authorization' => 'TKN ' . $apiKey,
            'Organization'  => $orgId,
        ]);
        if (app()->isLocal()) {
            $client = $client->withoutVerifying();
        }

        try {
            $prodResp = $client->get($apiUrl . '/products');
            $latency = (int) round((microtime(true) - $startTime) * 1000);

            if (!$prodResp->successful()) {
                return [
                    'success'     => false,
                    'status_code' => $prodResp->status(),
                    'latency_ms'  => $latency,
                    'endpoint'    => $apiUrl,
                    'message'     => __('Sitata API error HTTP :status: :msg', [
                        'status' => $prodResp->status(),
                        'msg'    => $prodResp->json('error') ?? $prodResp->json('message') ?? substr($prodResp->body(), 0, 200),
                    ]),
                ];
            }

            $products = $prodResp->json();
            $productSummaries = [];
            if (is_array($products)) {
                foreach ($products as $p) {
                    if (is_array($p) && !empty($p['name'])) {
                        $productSummaries[] = [
                            'name'               => $p['name'],
                            'identifier'         => $p['identifier'] ?? '',
                            'schengen_compliant' => (bool) ($p['schengen_compliant'] ?? false),
                            'max_age'            => $p['max_age'] ?? null,
                            'max_trip_length'    => $p['max_trip_length'] ?? null,
                        ];
                    }
                }
            }

            $prepaidData = null;
            try {
                $prepaidResp = $client->get($apiUrl . '/org/' . $orgId . '/prepaid');
                if ($prepaidResp->successful()) {
                    $prepaidData = $prepaidResp->json();
                }
            } catch (\Throwable $e) {
            }

            return [
                'success'     => true,
                'status_code' => $prodResp->status(),
                'latency_ms'  => $latency,
                'endpoint'    => $apiUrl,
                'products'    => $productSummaries,
                'prepaid'     => $prepaidData,
                'message'     => __('Connected to Sitata successfully! (:count active product(s) in :ms ms)', [
                    'count' => count($productSummaries),
                    'ms'    => $latency,
                ]),
            ];
        } catch (\Throwable $e) {
            return [
                'success'    => false,
                'latency_ms' => (int) round((microtime(true) - $startTime) * 1000),
                'endpoint'   => $apiUrl,
                'message'    => __('Connection failed: :error', ['error' => $e->getMessage()]),
            ];
        }
    }

    /**
     * Exact Sitata Product Document Selection Algorithm
     * per https://docs.sitata.com/docs/embedded-insurance/product-documents
     * Never filters by document `type` (regulatory compliance requirement).
     */
    public function selectProductDocuments(array $products, string $countryCode, ?string $regionCode, string $lang): array
    {
        $allDocs = [];
        foreach ($products as $product) {
            foreach (($product['product_documents'] ?? []) as $doc) {
                if (!is_array($doc)) {
                    continue;
                }
                // Drop other distributors' whitelabel documents
                if (!empty($doc['owner_company_id']) && $doc['owner_company_id'] !== $this->organizationId) {
                    continue;
                }
                $allDocs[] = $doc;
            }
        }

        $groups = [];
        $ungrouped = [];
        foreach ($allDocs as $doc) {
            if (!empty($doc['group_ident'])) {
                $groups[$doc['group_ident']][] = $doc;
            } else {
                $ungrouped[] = $doc;
            }
        }

        $picked = $this->filterDocsByLanguage($ungrouped, $lang);

        foreach ($groups as $variants) {
            $mine = array_values(array_filter($variants, fn($d) => !empty($d['owner_company_id']) && $d['owner_company_id'] === $this->organizationId));
            $standard = array_values(array_filter($variants, fn($d) => empty($d['owner_company_id'])));

            $ownPick = !empty($mine)
                ? $this->filterDocsByLanguage($this->filterDocsByLocation($mine, $countryCode, $regionCode), $lang)
                : [];

            $chosen = !empty($ownPick)
                ? $ownPick
                : $this->filterDocsByLanguage($this->filterDocsByLocation($standard, $countryCode, $regionCode), $lang);

            foreach ($chosen as $c) {
                $picked[] = $c;
            }
        }

        // Deduplicate by identifier
        $unique = [];
        foreach ($picked as $doc) {
            $key = $doc['identifier'] ?? $doc['id'] ?? md5(json_encode($doc));
            if (!isset($unique[$key])) {
                $unique[$key] = $doc;
            }
        }

        $list = array_values($unique);
        usort($list, fn($a, $b) => ((int) ($a['sort_order'] ?? 0)) <=> ((int) ($b['sort_order'] ?? 0)));

        $result = [];
        foreach ($list as $doc) {
            $url = $doc['download_path'] ?? $doc['url'] ?? ($doc['file']['original'] ?? null);
            if (!$url) {
                continue;
            }
            if (str_starts_with($url, '/')) {
                $baseHost = preg_replace('#/api/v\d+/?$#i', '', $this->apiUrl);
                $url = rtrim($baseHost, '/') . $url;
            }
            $result[] = [
                'id'          => $doc['id'] ?? null,
                'identifier'  => $doc['identifier'] ?? null,
                'name'        => $doc['name'] ?? __('Policy Document'),
                'type'        => $doc['type'] ?? 99,
                'language'    => $doc['language'] ?? 'en',
                'sort_order'  => (int) ($doc['sort_order'] ?? 0),
                'url'         => $url,
            ];
        }

        return $result;
    }

    /**
     * Extract official post-purchase documents and certificate links from a Sitata Subscription payload.
     */
    protected function extractSubscriptionDocuments(array $sub): array
    {
        $docs = [];
        $seen = [];
        $baseHost = preg_replace('#/api/v\d+/?$#i', '', $this->apiUrl);

        $resolveUrl = function (?string $u) use ($baseHost): ?string {
            if (!$u) {
                return null;
            }
            if (str_starts_with($u, '/')) {
                return rtrim($baseHost, '/') . $u;
            }
            return $u;
        };

        // Prefer stable download_path over short-lived signed certificate_url
        if (!empty($sub['download_path'])) {
            $u = $resolveUrl($sub['download_path']);
            $docs[] = ['name' => __('Official Policy Certificate'), 'type' => 'certificate', 'url' => $u];
            $seen[$u] = true;
        } elseif (!empty($sub['certificate_url'])) {
            $u = $resolveUrl($sub['certificate_url']);
            $docs[] = ['name' => __('Official Policy Certificate'), 'type' => 'certificate', 'url' => $u];
            $seen[$u] = true;
        }

        foreach (($sub['policy_urls'] ?? []) as $idx => $pUrl) {
            $u = is_array($pUrl)
                ? $resolveUrl($pUrl['download_path'] ?? $pUrl['url'] ?? null)
                : $resolveUrl((string) $pUrl);
            if ($u && !isset($seen[$u])) {
                $docs[] = [
                    'name' => is_array($pUrl) ? ($pUrl['name'] ?? __('Policy Certificate')) : (__('Policy Document') . ($idx > 0 ? ' #' . ($idx + 1) : '')),
                    'type' => 'policy_url',
                    'url'  => $u,
                ];
                $seen[$u] = true;
            }
        }

        // Post-purchase product_documents on Subscription are already filtered by Sitata for the traveller
        $rawDocs = !empty($sub['product_documents'])
            ? $sub['product_documents']
            : ($sub['products'][0]['product_documents'] ?? []);

        foreach ($rawDocs as $doc) {
            if (!is_array($doc)) {
                continue;
            }
            $u = $resolveUrl($doc['download_path'] ?? $doc['url'] ?? ($doc['file']['original'] ?? null));
            if ($u && !isset($seen[$u])) {
                $docs[] = [
                    'name'     => $doc['name'] ?? __('Policy Wording'),
                    'type'     => $doc['type'] ?? 0,
                    'language' => $doc['language'] ?? 'en',
                    'url'      => $u,
                ];
                $seen[$u] = true;
            }
        }

        return $docs;
    }

    /**
     * Format Sitata API benefits verbatim (no fabricated coverage claims).
     */
    protected function formatSitataBenefits(array $rawBenefits): array
    {
        if (empty($rawBenefits)) {
            return [];
        }

        usort($rawBenefits, function ($a, $b) {
            $promCmp = ((int) !empty($b['prominent'])) <=> ((int) !empty($a['prominent']));
            if ($promCmp !== 0) {
                return $promCmp;
            }
            return ((int) ($a['sort_order'] ?? 0)) <=> ((int) ($b['sort_order'] ?? 0));
        });

        $isAr = app()->getLocale() === 'ar';
        $formatted = [];

        foreach ($rawBenefits as $b) {
            if (!is_array($b) || empty($b['name'])) {
                continue;
            }

            $limitText = $isAr ? 'مشمول بالكامل' : 'Included';
            if (isset($b['limit']) && is_array($b['limit']) && isset($b['limit']['limit']) && $b['limit']['limit'] !== null) {
                $mod = floatval($b['limit']['cost_modifier'] ?? 0.01);
                $amt = floatval($b['limit']['limit']) * $mod;
                $sym = $b['limit']['cost_symbol'] ?? ($b['limit']['currency_code'] ?? '$');
                $cur = $b['limit']['currency_code'] ?? '';
                $limitText = ($isAr ? 'حتى ' : 'Up to ') . $sym . number_format($amt, 0) . ($cur && $sym !== $cur ? " {$cur}" : '');
            }

            $excessText = null;
            if (isset($b['excess']) && is_array($b['excess']) && isset($b['excess']['amount']) && $b['excess']['amount'] !== null && floatval($b['excess']['amount']) > 0) {
                $eMod = floatval($b['excess']['cost_modifier'] ?? 0.01);
                $eAmt = floatval($b['excess']['amount']) * $eMod;
                $eSym = $b['excess']['cost_symbol'] ?? ($b['excess']['currency_code'] ?? '$');
                $excessText = ($isAr ? 'تحمّل: ' : 'Excess: ') . $eSym . number_format($eAmt, 0);
            }

            $formatted[] = [
                'id'          => $b['id'] ?? null,
                'identifier'  => $b['identifier'] ?? null,
                'title'       => (string) $b['name'],
                'description' => (string) ($b['description'] ?? ''),
                'limit'       => $limitText,
                'excess'      => $excessText,
                'prominent'   => (bool) ($b['prominent'] ?? false),
            ];
        }

        return $formatted;
    }

    protected function normalizeLang(string $code): string
    {
        $c = strtolower(str_replace('_', '-', trim($code)));
        if (!str_starts_with($c, 'zh')) {
            return $c;
        }
        return (in_array($c, ['zh-tw', 'zh-hk', 'zh-mo'], true) || str_contains($c, 'hant'))
            ? 'zh-hant'
            : 'zh-hans';
    }

    protected function filterDocsByLanguage(array $docs, string $lang): array
    {
        if (empty($docs)) {
            return [];
        }
        $target = $this->normalizeLang($lang);
        $exact = array_values(array_filter($docs, fn($d) => $this->normalizeLang((string) ($d['language'] ?? '')) === $target));
        if (!empty($exact)) {
            return $exact;
        }
        $english = array_values(array_filter($docs, fn($d) => $this->normalizeLang((string) ($d['language'] ?? '')) === 'en'));
        if (!empty($english)) {
            return $english;
        }
        return $docs;
    }

    protected function filterDocsByLocation(array $docs, string $countryCode, ?string $regionCode): array
    {
        $cc = strtoupper($countryCode);
        if ($regionCode) {
            $rc = strtoupper($regionCode);
            $region = array_values(array_filter($docs, function ($d) use ($rc) {
                foreach (($d['country_divisions'] ?? []) as $cd) {
                    if (strtoupper((string) ($cd['iso_a2'] ?? '')) === $rc) {
                        return true;
                    }
                }
                return false;
            }));
            if (!empty($region)) {
                return $region;
            }
        }

        $country = array_values(array_filter($docs, function ($d) use ($cc) {
            if (!empty($d['country_divisions'])) {
                return false;
            }
            foreach (($d['countries'] ?? []) as $c) {
                if (strtoupper((string) ($c['country_code'] ?? '')) === $cc) {
                    return true;
                }
            }
            return false;
        }));
        if (!empty($country)) {
            return $country;
        }

        return array_values(array_filter($docs, fn($d) => empty($d['countries']) && empty($d['country_divisions'])));
    }

    protected function normalizeFutureTripDates($departureDate, $returnDate): array
    {
        $minStart = now()->addHours(2);
        try {
            $start = $departureDate ? Carbon::parse($departureDate) : now()->addDay();
        } catch (\Throwable $e) {
            $start = now()->addDay();
        }
        if ($start->lte($minStart)) {
            $start = $minStart->copy();
        }

        try {
            $finish = $returnDate ? Carbon::parse($returnDate) : $start->copy()->addDays(7);
        } catch (\Throwable $e) {
            $finish = $start->copy()->addDays(7);
        }
        if ($finish->lte($start)) {
            $finish = $start->copy()->addDay();
        }

        $durationDays = max(1, (int) ceil($start->diffInHours($finish) / 24));
        return [$start, $finish, $durationDays];
    }

    protected function buildQuoteSubscriptionBlock(array $params, string $originCountry, int $paxCount): array
    {
        $ages = $this->extractPassengerAges($params, $paxCount);
        $dobs = $params['passengers_dobs'] ?? [];

        $dobForIndex = function (int $idx) use ($dobs, $ages): string {
            if (!empty($dobs[$idx])) {
                try {
                    return Carbon::parse($dobs[$idx])->format('Y-m-d');
                } catch (\Throwable $e) {
                }
            }
            $age = max(1, min(74, (int) ($ages[$idx] ?? 30)));
            return now()->subYears($age)->format('Y-m-d');
        };

        $authUser = auth()->user();
        $leadEmail = $params['email'] ?? ($authUser?->email ?: 'quote-preview@flyvio.net');
        $leadName = trim((string) ($params['name'] ?? ($authUser?->name ?: 'FlyVio Traveler')));

        $beneficiaries = [];
        for ($i = 1; $i < $paxCount; $i++) {
            $beneficiaries[] = [
                'name'     => 'Traveler ' . ($i + 1),
                'birthday' => $dobForIndex($i),
                'relation' => 0,
            ];
        }

        return [
            'beneficiaries' => $beneficiaries,
            'user'          => [
                'name'         => $leadName !== '' ? $leadName : 'FlyVio Traveler',
                'email'        => $leadEmail,
                'birthday'     => $dobForIndex(0),
                'home_country' => $originCountry,
            ],
        ];
    }

    protected function extractPassengerAges(array $params, int $paxCount): array
    {
        if (!empty($params['passengers_dobs']) && is_array($params['passengers_dobs'])) {
            $ages = [];
            foreach ($params['passengers_dobs'] as $dob) {
                try {
                    $ages[] = max(1, (int) Carbon::parse($dob)->age);
                } catch (\Throwable $e) {
                    $ages[] = 30;
                }
            }
            if (count($ages) >= $paxCount) {
                return array_slice($ages, 0, $paxCount);
            }
        }

        if (!empty($params['passengers_ages']) && is_array($params['passengers_ages'])) {
            $ages = array_map(fn($a) => max(1, min(90, (int) $a)), array_values($params['passengers_ages']));
            while (count($ages) < $paxCount) {
                $ages[] = 30;
            }
            return array_slice($ages, 0, $paxCount);
        }

        return array_fill(0, $paxCount, 30);
    }

    protected function normalizeTravelersForPurchase(array $travelersData, $booking, string $originCountry): array
    {
        $fallbackEmail = trim((string) ($booking?->contact_email ?: ($booking?->user?->email ?: '')));
        if ($fallbackEmail === '' || !filter_var($fallbackEmail, FILTER_VALIDATE_EMAIL)) {
            $fallbackEmail = 'customer+' . ($booking?->id ?? Str::random(6)) . '@flyvio.net';
        }

        if (empty($travelersData)) {
            $user = $booking?->user;
            $travelersData = [[
                'first_name'  => $user?->name ?? 'Traveler',
                'last_name'   => '',
                'email'       => $fallbackEmail,
                'dob'         => '1990-01-01',
                'nationality' => $originCountry,
                'type'        => 'adult',
            ]];
        }

        $out = [];
        foreach ($travelersData as $idx => $t) {
            $first = trim((string) ($t['first_name'] ?? ''));
            $last = trim((string) ($t['last_name'] ?? ''));
            $full = trim($first . ' ' . $last);
            if ($full === '') {
                $full = trim((string) ($t['name'] ?? ('Traveler ' . ($idx + 1))));
            }

            $dob = '1990-01-01';
            if (!empty($t['dob'])) {
                try {
                    $dob = Carbon::parse($t['dob'])->format('Y-m-d');
                } catch (\Throwable $e) {
                }
            } elseif (in_array(strtolower((string) ($t['type'] ?? '')), ['child', 'ch'], true)) {
                $dob = now()->subYears(8)->format('Y-m-d');
            } elseif (in_array(strtolower((string) ($t['type'] ?? '')), ['infant', 'inf'], true)) {
                $dob = now()->subYear()->format('Y-m-d');
            }

            $email = trim((string) ($t['email'] ?? ''));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $email = $fallbackEmail;
            }

            $homeCountry = !empty($t['nationality'])
                ? $this->resolveCountryCode($t['nationality'], $originCountry)
                : $originCountry;

            $paxType = strtolower((string) ($t['type'] ?? 'adult'));
            $relation = in_array($paxType, ['child', 'ch', 'infant', 'inf'], true) ? 1 : 0;

            $out[] = [
                'first_name'   => $first ?: $full,
                'last_name'    => $last,
                'full_name'    => $full,
                'email'        => $email,
                'dob'          => $dob,
                'passport_no'  => $t['passport_no'] ?? $t['passport_number'] ?? null,
                'nationality'  => $homeCountry,
                'home_country' => $homeCountry,
                'phone'        => $t['phone'] ?? ($booking?->contact_phone ?? null),
                'type'         => $paxType,
                'relation'     => $relation,
            ];
        }

        return $out;
    }

    protected function redactSensitiveData(mixed $data): mixed
    {
        if (!is_array($data)) {
            return $data;
        }
        $sensitiveKeys = ['authentication_token', 'authorization', 'api_key', 'password', 'token'];
        $clean = [];
        foreach ($data as $k => $v) {
            if (is_string($k) && in_array(strtolower($k), $sensitiveKeys, true)) {
                $clean[$k] = '***REDACTED***';
            } else {
                $clean[$k] = is_array($v) ? $this->redactSensitiveData($v) : $v;
            }
        }
        return $clean;
    }

    protected function logApi(string $action, ?string $endpoint, string $method, mixed $req, mixed $res, ?int $code, float $time, ?int $policyId = null): void
    {
        try {
            $reqPayload = $this->redactSensitiveData(is_array($req) ? $req : ['data' => $req]);
            $resPayload = $this->redactSensitiveData(is_array($res) ? $res : ['response' => $res]);

            InsuranceApiLog::create([
                'user_id'          => auth()->id(),
                'policy_id'        => $policyId,
                'action'           => $action,
                'endpoint'         => $endpoint,
                'method'           => $method,
                'request_payload'  => $reqPayload,
                'response_payload' => $resPayload,
                'status_code'      => $code,
                'execution_time'   => round($time, 4),
                'ip_address'       => request()->ip() ?? '127.0.0.1',
            ]);
        } catch (\Throwable $e) {
            Log::warning('Could not write to insurance_api_logs: ' . $e->getMessage());
        }
    }
}
