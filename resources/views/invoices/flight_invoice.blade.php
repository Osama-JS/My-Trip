<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('Flight Invoice') }} - {{ $booking->booking_reference }}</title>
    <style>
        @page {
            margin-top: 35mm;
            margin-bottom: 25mm;
            margin-left: 10mm;
            margin-right: 10mm;
            header: page-header;
            footer: page-footer;
        }

        body {
            font-family: 'tajawal', sans-serif;
            direction: {{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }};
            text-align: {{ app()->getLocale() == 'ar' ? 'right' : 'left' }};
            color: #2d3748;
            line-height: 1.6;
            font-size: 11px;
            background: #ffffff;
            margin: 0;
            padding: 0;
        }

        /* ── Main Paper ── */
        .paper {
            background: #ffffff;
            padding: 0;
            border-radius: 2px;
            width: 100%;
        }

        /* ── Top Banner ── */
        .top-banner {
            background-color: #041741;
            padding: 20px 30px 16px 30px;
            color: #ffffff;
        }
        .top-banner-inner {
            width: 100%;
            border-collapse: collapse;
        }
        .brand-name {
            font-size: 22px;
            font-weight: 900;
            color: #ffffff;
            letter-spacing: 2px;
            text-transform: uppercase;
        }
        .brand-tag {
            font-size: 8px;
            color: #f2cb57;
            letter-spacing: 3px;
            text-transform: uppercase;
            font-weight: 700;
            margin-top: 2px;
        }
        .doc-type {
            font-size: 15px;
            color: #f2cb57;
            font-weight: 300;
            letter-spacing: 2px;
            text-transform: uppercase;
        }
        .doc-date {
            font-size: 10px;
            color: rgba(255,255,255,0.55);
            margin-top: 3px;
        }

        /* ── Gold Accent Strip ── */
        .gold-strip {
            height: 3px;
            background-color: #f2cb57;
        }

        /* ── Content Area ── */
        .content {
            padding: 22px 30px 16px 30px;
        }

        /* ── PNR Block ── */
        .pnr-block {
            border: 1.5px solid #041741;
            border-radius: 8px;
            padding: 0;
            margin-bottom: 20px;
            overflow: hidden;
            page-break-inside: avoid;
        }
        .pnr-block-top {
            background: #f9f8f3;
            padding: 10px 16px;
            border-bottom: 1px dashed #d5d0c4;
        }
        .pnr-label {
            font-size: 8px;
            color: #8a8575;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 2px;
        }
        .pnr-value {
            font-size: 20px;
            font-weight: 900;
            color: #041741;
            letter-spacing: 2px;
            font-family: 'Courier New', monospace, 'Cairo';
        }
        .pnr-status {
            display: inline-block;
            color: #16a34a;
            font-size: 10px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-top: 6px;
        }
        .pnr-block-bottom {
            padding: 8px 16px;
            background: #ffffff;
        }

        /* ── Section Title ── */
        .section-title {
            font-size: 10px;
            font-weight: 800;
            color: #041741;
            text-transform: uppercase;
            letter-spacing: 2px;
            padding-bottom: 6px;
            margin-bottom: 10px;
            border-bottom: 2px solid #f2cb57;
            page-break-after: avoid;
        }

        /* ── Info Grid ── */
        .info-label {
            font-size: 8px;
            color: #9ca3af;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 1px;
        }
        .info-value {
            font-size: 11px;
            color: #1a1f36;
            font-weight: 700;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .info-row {
            margin-bottom: 10px;
            page-break-inside: avoid;
        }

        /* ── Flight Route Card & Legs ── */
        .route-card {
            margin-bottom: 18px;
            page-break-inside: avoid;
            width: 100%;
        }
        .flight-leg-box {
            border: 1.5px solid #041741;
            border-radius: 6px;
            margin-bottom: 14px;
            overflow: hidden;
            background-color: #ffffff;
            page-break-inside: avoid;
        }
        .flight-leg-header {
            background-color: #041741;
            color: #ffffff;
            padding: 8px 14px;
            border-bottom: 1.5px solid #041741;
        }
        .leg-title {
            font-size: 10px;
            font-weight: 900;
            color: #ffffff;
            text-transform: uppercase;
            letter-spacing: 1.5px;
        }
        .leg-flight-badge {
            background-color: #f2cb57;
            color: #041741;
            font-size: 10px;
            font-weight: 900;
            padding: 2px 8px;
            border-radius: 4px;
            letter-spacing: 0.5px;
            display: inline-block;
        }
        .flight-route-body {
            padding: 12px 14px 10px 14px;
            background-color: #ffffff;
        }
        .airport-code {
            font-size: 24px;
            font-weight: 900;
            color: #041741;
            letter-spacing: 1.5px;
            font-family: 'Courier New', monospace, 'Cairo';
        }
        .airport-city {
            font-size: 11px;
            font-weight: 700;
            color: #1e293b;
            margin-top: 2px;
            margin-bottom: 2px;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .airport-label {
            font-size: 8px;
            font-weight: 800;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin-bottom: 3px;
        }
        .airport-time {
            font-size: 10px;
            color: #041741;
            font-weight: 800;
            background-color: #f1f5f9;
            padding: 3px 8px;
            border-radius: 4px;
            display: inline-block;
            margin-top: 2px;
            border: 1px solid #e2e8f0;
        }
        .flight-mid-line {
            font-size: 10px;
            color: #94a3b8;
            margin-bottom: 4px;
        }
        .flight-plane-icon {
            display: inline-block;
            vertical-align: middle;
            margin: 0 4px;
            transform: rotate(90deg);
        }
        [dir="rtl"] .flight-plane-icon,
        html[dir="rtl"] .flight-plane-icon {
            transform: rotate(-90deg);
        }
        .stops-badge-direct {
            display: inline-block;
            background-color: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 9px;
            font-weight: 800;
        }
        .stops-badge-transit {
            display: inline-block;
            background-color: #fffbeb;
            color: #92400e;
            border: 1px solid #fde68a;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 9px;
            font-weight: 800;
        }
        .stops-layover-text {
            font-size: 8px;
            color: #64748b;
            margin-top: 3px;
            font-weight: 600;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .baggage-strip {
            background-color: #f8fafc;
            border-top: 1px dashed #d5d0c4;
            padding: 7px 14px;
            text-align: center;
            font-size: 9.5px;
            color: #475569;
        }
        .baggage-strip strong {
            color: #041741;
            font-weight: 800;
        }

        /* ── Premium Tables ── */
        .p-table {
            width: 100%;
            margin-bottom: 18px;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .p-table tr {
            page-break-inside: avoid;
        }
        .p-table th {
            background: #041741;
            color: #f2cb57;
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            padding: 8px 12px;
            text-align: {{ app()->getLocale() == 'ar' ? 'right' : 'left' }};
            font-weight: 700;
        }
        .p-table td {
            padding: 9px 12px;
            font-size: 11px;
            border-bottom: 1px solid #f0f1f5;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .p-table tr:nth-child(even) td {
            background: #fafbfc;
        }

        /* ── Ticket Number Badge ── */
        .e-ticket-badge {
            font-family: 'Courier New', monospace, 'Cairo';
            background: #f9f8f3;
            border: 1px solid #e8e4d9;
            padding: 2px 8px;
            border-radius: 4px;
            color: #041741;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1px;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        /* ── Total Box ── */
        .total-row {
            margin-top: 6px;
            margin-bottom: 8px;
            page-break-inside: avoid;
        }
        .total-box {
            background: #041741;
            padding: 14px 18px;
            border-radius: 8px;
            width: 260px;
            float: {{ app()->getLocale() == 'ar' ? 'left' : 'right' }};
            page-break-inside: avoid;
        }
        .total-label {
            font-size: 8px;
            color: rgba(255,255,255,0.5);
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        .total-amount {
            font-size: 22px;
            font-weight: 900;
            color: #f2cb57;
            letter-spacing: 1px;
        }

        /* Clearfix */
        .clearfix::after {
            content: "";
            clear: both;
            display: table;
        }

        /* ── Terms ── */
        .terms-section {
            margin-top: 18px;
            padding: 10px 14px;
            background: #fffcf2;
            border: 1px solid #f9eed3;
            border-{{ app()->getLocale() == 'ar' ? 'right' : 'left' }}: 3px solid #f2cb57;
            border-radius: 6px;
            font-size: 9px;
            color: #5c5541;
            line-height: 1.6;
            page-break-inside: avoid;
        }
        .terms-title {
            font-size: 9px;
            font-weight: 800;
            color: #041741;
            margin-bottom: 4px;
        }

        /* ── Details Grid Section ── */
        .details-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
            page-break-inside: avoid;
        }
        .details-grid td {
            vertical-align: top;
        }
        .details-cell {
            padding: 14px;
        }
        .details-section-title {
            font-size: 11px;
            font-weight: 800;
            color: #041741;
            margin-bottom: 10px;
            border: none;
        }

        /* ── Insurance Badge ── */
        .insurance-badge {
            margin-top: 10px;
            margin-bottom: 10px;
            background: #f0fdf4;
            border: 1px solid #86efac;
            border-radius: 6px;
            padding: 8px 12px;
            page-break-inside: avoid;
        }

        /* ── Bottom Gold Bar ── */
        .bottom-bar {
            height: 3px;
            background: #f2cb57;
            border-radius: 0 0 2px 2px;
        }



    </style>
</head>
<body>

<!-- WATERMARK -->
<watermarktext content="{{ __('Fly Vio') }}" alpha="0.03" />

<div class="paper">

    <!-- ═══ PAGE HEADER ═══ -->
    <htmlpageheader name="page-header">
        <div class="top-banner">
            <table class="top-banner-inner">
                <tr>
                    <td width="28%" valign="middle" style="text-align: {{ app()->getLocale() == 'ar' ? 'right' : 'left' }};">
                        <div class="brand-name">{{ __('Fly Vio') }}</div>
                        <div class="brand-tag">{{ __('Premium Travel Services') }}</div>
                    </td>
                    <td width="44%" valign="middle" style="text-align: center;">
                        @php
                            $siteLogoPath = \App\Models\Setting::get('site_logo', 'images/logo-full.png');
                            if (filter_var($siteLogoPath, FILTER_VALIDATE_URL)) {
                                $logoImgSrc = $siteLogoPath;
                            } else {
                                $logoImgSrc = public_path($siteLogoPath);
                            }
                        @endphp
                        @if(filter_var($siteLogoPath, FILTER_VALIDATE_URL) || file_exists(public_path($siteLogoPath)))
                            <img src="{{ $logoImgSrc }}" alt="Logo" style="max-height: 48px; max-width: 130px;">
                        @endif
                    </td>
                    <td width="28%" valign="middle" style="text-align: {{ app()->getLocale() == 'ar' ? 'left' : 'right' }};">
                        <div class="doc-type">{{ __('E-Ticket Receipt') }}</div>
                        <div class="doc-date">{{ __('Issued on') }}: {{ $booking->created_at->translatedFormat('d M Y, H:i') }}</div>
                    </td>
                </tr>
            </table>
        </div>
        <div class="gold-strip"></div>
    </htmlpageheader>

    <!-- ═══ CONTENT ═══ -->
    <div class="content">

        <!-- DATA EXTRACTION -->
        @php
            $fb = $booking->flightBooking;
            $origin = $fb->origin ?? 'N/A';
            $destination = $fb->destination ?? 'N/A';
            $airlineCode = $booking->airline_code;
            $baggageInfo = null;

            if (!$airlineCode && $booking->airline_name) {
                $dummyCodes = ['Saudia' => 'SV', 'Flynas' => 'XY', 'Emirates' => 'EK', 'Qatar Airways' => 'QR'];
                $airlineCode = $dummyCodes[$booking->airline_name] ?? null;
            }
            $airlineLogo = $airlineCode ? "https://travelnext.works/api/airlines/{$airlineCode}.gif" : null;

            $primaryPax = $booking->passengers->first();
            $paxFullName = $primaryPax ? trim(strtoupper($primaryPax->first_name . ' ' . $primaryPax->last_name)) : 'N/A';
            $qrData = "PNR: {$booking->booking_reference}\nPAX: {$paxFullName}\nFLIGHT: {$booking->airline_name}";
            $qrDataEncoded = urlencode($qrData);

            $legs = [];
            $baggageInfo = null;
            $tripDetails = $tripDetails ?? $apiTripDetails ?? null;
            $resItems = [];

            // ── 1. Read from itinerary_data (saved at booking time or recovered) ──
            $itinData = $fb->itinerary_data ?? null;
            if (is_string($itinData)) $itinData = json_decode($itinData, true);

            if (!empty($itinData['segments'])) {
                foreach ($itinData['segments'] as $legData) {
                    if (isset($legData['legs']) && is_array($legData['legs'])) {
                        $legs[] = $legData['legs'];
                    } elseif (isset($legData['from']) || isset($legData['DepartureAirportLocationCode'])) {
                        $legIdx = (int)($legData['leg_index'] ?? (isset($legData['is_return']) && $legData['is_return'] ? 1 : 0));
                        $legs[$legIdx][] = $legData;
                    }
                }
                $legs = array_values($legs);
            } elseif (!empty($itinData) && is_array($itinData) && (isset($itinData[0]['from']) || isset($itinData[0]['DepartureAirportLocationCode']))) {
                $legsGrouped = [];
                foreach ($itinData as $s) {
                    $legIdx = (int)($s['leg_index'] ?? (isset($s['is_return']) && $s['is_return'] ? 1 : 0));
                    $legsGrouped[$legIdx][] = $s;
                }
                $legs = array_values($legsGrouped);
            } elseif (!empty($itinData['FareItineraries']['FareItinerary']['OriginDestinationOptions'])) {
                // Legacy format from FareItineraries
                $options = $itinData['FareItineraries']['FareItinerary']['OriginDestinationOptions'];
                $options = isset($options['OriginDestinationOption']['FlightSegment'])
                    ? [$options['OriginDestinationOption']]
                    : ($options['OriginDestinationOption'] ?? []);
                if (isset($options[0]['OriginDestinationOption'])) {
                    $flat = [];
                    foreach ($options as $wrapper) {
                        $odOpts = $wrapper['OriginDestinationOption'] ?? [];
                        if (!isset($odOpts[0])) $odOpts = [$odOpts];
                        foreach ($odOpts as $opt) {
                            $flat[] = $opt;
                        }
                    }
                    $options = $flat;
                }
                foreach ($options as $opt) {
                    $segs = $opt['FlightSegment'] ?? $opt;
                    $legSegments = [];
                    if (isset($segs['FlightNumber'])) {
                        $legSegments[] = $segs;
                    } else {
                        foreach ($segs as $s) {
                            $legSegments[] = $s['FlightSegment'] ?? $s;
                        }
                    }
                    if (!empty($legSegments)) $legs[] = $legSegments;
                }
            } elseif (!empty($itinData) && isset($itinData[0]['OriginDestinationOption'])) {
                foreach ($itinData as $wrapper) {
                    $odOpts = $wrapper['OriginDestinationOption'] ?? [];
                    if (!isset($odOpts[0])) $odOpts = [$odOpts];
                    $legSegments = [];
                    foreach ($odOpts as $opt) {
                        $seg = $opt['FlightSegment'] ?? null;
                        if ($seg) $legSegments[] = $seg;
                    }
                    if (!empty($legSegments)) $legs[] = $legSegments;
                }
            }

            // ── 2. Enrich from TripDetailsResponse or extract legs if empty ──
            if (!empty($tripDetails['TripDetailsResponse']['TripDetailsResult']['TravelItinerary']['ItineraryInfo']['ReservationItems']['ReservationItem'])) {
                $resItems = $tripDetails['TripDetailsResponse']['TripDetailsResult']['TravelItinerary']['ItineraryInfo']['ReservationItems']['ReservationItem'];
                if (isset($resItems['FlightNumber'])) $resItems = [$resItems];
                $baggageInfo = ($resItems[0] ?? $resItems)['Baggage'] ?? null;

                if (empty($legs) && !empty($resItems)) {
                    $currentLeg = [];
                    $lastArrivalAirport = null;
                    $lastArrivalDateTime = null;
                    $originCode = $fb->origin ?? null;
                    $destCode   = $fb->destination ?? null;
                    $journeyOrigin = $originCode;

                    foreach ($resItems as $idx => $item) {
                        $itemDep = $item['DepartureAirport']['LocationCode'] ?? ($item['DepartureAirportLocationCode'] ?? '');
                        $itemArr = $item['ArrivalAirport']['LocationCode'] ?? ($item['ArrivalAirportLocationCode'] ?? '');
                        $itemDepDt = $item['DepartureDateTime'] ?? null;

                        if (!$journeyOrigin && $itemDep) {
                            $journeyOrigin = $itemDep;
                        }

                        $isNewLeg = false;
                        if (!empty($currentLeg)) {
                            // 1. Discontinuous airport connection
                            if ($lastArrivalAirport && strtoupper($itemDep) !== strtoupper($lastArrivalAirport)) {
                                $isNewLeg = true;
                            }
                            // 2. Reached turnaround destination
                            elseif ($destCode && $lastArrivalAirport && strtoupper($lastArrivalAirport) === strtoupper($destCode)) {
                                $isNewLeg = true;
                            }
                            // 3. Returning back to initial journey origin
                            elseif ($journeyOrigin && strtoupper($itemArr) === strtoupper($journeyOrigin) && strtoupper($itemDep) !== strtoupper($journeyOrigin)) {
                                $isNewLeg = true;
                            }
                            // 4. Layover >= 18 hours (stopover in multi-city)
                            elseif ($lastArrivalDateTime && $itemDepDt) {
                                try {
                                    $arrC = \Carbon\Carbon::parse($lastArrivalDateTime);
                                    $depC = \Carbon\Carbon::parse($itemDepDt);
                                    if ($arrC->diffInHours($depC) >= 18) {
                                        $isNewLeg = true;
                                    }
                                } catch (\Exception $e) {}
                            }
                        }

                        if ($isNewLeg) {
                            $legs[] = $currentLeg;
                            $currentLeg = [];
                        }

                        $currentLeg[] = $item;
                        $lastArrivalAirport = $itemArr;
                        $lastArrivalDateTime = $item['ArrivalDateTime'] ?? null;
                    }
                    if (!empty($currentLeg)) {
                        $legs[] = $currentLeg;
                    }
                }
            }

            // ── 3. Fallback: Build from FlightBooking & Booking database fields ──
            if (empty($legs)) {
                $depDt = null;
                try {
                    $rawDep = $fb->getOriginal('departure_date') ?? $fb->departure_date;
                    if ($rawDep) $depDt = \Carbon\Carbon::parse($rawDep)->toIso8601String();
                } catch (\Exception $e) {}

                $mainAirlineCode = $booking->airline_code ?? ($fb->airline_code ?? '');
                $mainAirlineName = $booking->airline_name ?? ($fb->airline_name ?? 'Flight');
                $mainFlightNo    = $fb->flight_number ?? ($mainAirlineCode ? "{$mainAirlineCode}" : 'Flight');

                $outSeg = [
                    'DepartureAirportLocationCode' => $fb->origin ?? 'N/A',
                    'ArrivalAirportLocationCode'   => $fb->destination ?? 'N/A',
                    'DepartureDateTime'            => $depDt,
                    'ArrivalDateTime'              => $depDt ? \Carbon\Carbon::parse($depDt)->addHours(2)->toIso8601String() : null,
                    'FlightNumber'                 => $mainFlightNo,
                    'MarketingAirlineCode'         => $mainAirlineCode,
                    'MarketingAirlineName'         => $mainAirlineName,
                ];
                $legs[] = [$outSeg];

                if ($fb->return_date) {
                    $retDt = null;
                    try { $retDt = \Carbon\Carbon::parse($fb->getOriginal('return_date'))->toIso8601String(); } catch (\Exception $e) {}
                    $legs[] = [[
                        'DepartureAirportLocationCode' => $fb->destination ?? 'N/A',
                        'ArrivalAirportLocationCode'   => $fb->origin ?? 'N/A',
                        'DepartureDateTime'            => $retDt,
                        'ArrivalDateTime'              => $retDt ? \Carbon\Carbon::parse($retDt)->addHours(2)->toIso8601String() : null,
                        'FlightNumber'                 => $mainFlightNo,
                        'MarketingAirlineCode'         => $mainAirlineCode,
                        'MarketingAirlineName'         => $mainAirlineName,
                    ]];
                }
            }

            // ── 4. Ensure Round-Trip Return Leg is Present ──
            $originCodeVal = $fb->origin ?? 'N/A';
            $destCodeVal   = $fb->destination ?? 'N/A';

            if (!empty($resItems)) {
                $firstItem = $resItems[0]['ReservationItem'] ?? $resItems[0];
                $lastItem = end($resItems)['ReservationItem'] ?? end($resItems);
                if ($originCodeVal === 'N/A' || empty($originCodeVal)) {
                    $originCodeVal = $firstItem['DepartureAirport']['LocationCode'] ?? ($firstItem['DepartureAirportLocationCode'] ?? $originCodeVal);
                }
                if ($destCodeVal === 'N/A' || empty($destCodeVal)) {
                    $destCodeVal = $lastItem['ArrivalAirport']['LocationCode'] ?? ($lastItem['ArrivalAirportLocationCode'] ?? $destCodeVal);
                }
            }

            if (($originCodeVal === 'N/A' || $destCodeVal === 'N/A') && !empty($legs)) {
                $firstSeg = $legs[0][0] ?? [];
                $lastSeg = end($legs[0]) ?? [];
                if ($originCodeVal === 'N/A') $originCodeVal = $firstSeg['DepartureAirportLocationCode'] ?? ($firstSeg['DepartureAirport']['LocationCode'] ?? ($firstSeg['from'] ?? $originCodeVal));
                if ($destCodeVal === 'N/A') $destCodeVal = $lastSeg['ArrivalAirportLocationCode'] ?? ($lastSeg['ArrivalAirport']['LocationCode'] ?? ($lastSeg['to'] ?? $destCodeVal));
            }

            $isRoundTripBooking = !empty($fb->return_date) || count($legs) > 1;

            if ($isRoundTripBooking && count($legs) === 1) {
                $retDt = null;
                if (!empty($fb->return_date)) {
                    try { $retDt = \Carbon\Carbon::parse($fb->getOriginal('return_date') ?? $fb->return_date)->toIso8601String(); } catch (\Exception $e) {}
                }
                $mainAirlineCode = $booking->airline_code ?? ($fb->airline_code ?? '');
                $mainAirlineName = $booking->airline_name ?? ($fb->airline_name ?? 'Flight');
                $mainFlightNo    = $fb->flight_number ?? ($mainAirlineCode ?: 'Flight');

                $legs[] = [[
                    'DepartureAirportLocationCode' => $destCodeVal !== 'N/A' ? $destCodeVal : ($fb->destination ?? 'N/A'),
                    'ArrivalAirportLocationCode'   => $originCodeVal !== 'N/A' ? $originCodeVal : ($fb->origin ?? 'N/A'),
                    'DepartureDateTime'            => $retDt,
                    'ArrivalDateTime'              => $retDt ? \Carbon\Carbon::parse($retDt)->addHours(2)->toIso8601String() : null,
                    'FlightNumber'                 => $mainFlightNo,
                    'MarketingAirlineCode'         => $mainAirlineCode,
                    'MarketingAirlineName'         => $mainAirlineName,
                ]];
            }

            if (!$baggageInfo) $baggageInfo = '1x 23KG (Checked) + 1x 7KG (Cabin)';
        @endphp

        <!-- ─── PNR BLOCK ─── -->
        <div class="pnr-block">
            <div class="pnr-block-top">
                <table width="100%" cellpadding="0" cellspacing="0">
                    <tr>
                        <td width="50%" valign="middle">
                            <div class="pnr-label">{{ __('Booking Reference (PNR)') }}</div>
                            <div class="pnr-value">{{ $booking->booking_reference }}</div>
                            <div class="pnr-status">{{ __('Confirmed & Paid') }}</div>
                        </td>
                        <td width="22%" align="center" valign="middle">
                            @if($airlineLogo)
                                <img src="{{ $airlineLogo }}" alt="{{ $airlineCode }}" height="28" style="border-radius: 4px; border: 1px solid #e8e4d9; padding: 2px; background: #fff;">
                            @endif
                        </td>
                        <td width="28%" align="{{ app()->getLocale() == 'ar' ? 'left' : 'right' }}" valign="middle">
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data={{ $qrDataEncoded }}&color=041741" alt="QR" width="52" style="border: 1.5px solid #041741; padding: 2px; background: white; border-radius: 5px;">
                        </td>
                    </tr>
                </table>
            </div>
            <div class="pnr-block-bottom">
                <table width="100%" cellpadding="0" cellspacing="0">
                    <tr>
                        <td width="33%" valign="top">
                            <span class="info-label">{{ __('Airline') }}</span><br>
                            <span class="info-value">{{ $booking->airline_name ?? ($booking->airline_code ?? 'N/A') }}</span>
                        </td>
                        <td width="34%" align="center" valign="top">
                            <span class="info-label">{{ __('Invoice No.') }}</span><br>
                            <span class="info-value">INV-{{ str_pad($booking->id, 6, '0', STR_PAD_LEFT) }}</span>
                        </td>
                        <td width="33%" style="text-align: {{ app()->getLocale() == 'ar' ? 'left' : 'right' }};" valign="top">
                            <span class="info-label">{{ __('Payment Status') }}</span><br>
                            <span class="info-value" style="color: #059669;">{{ __('Fully Paid') }}</span>
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        @php
            $bookingExtras = \App\Helpers\FlightExtraServiceHelper::getBookingAllExtras($booking);
            $allPassengersExtras = $bookingExtras['passengers'] ?? [];
            $totalExtraPrice = (float)($bookingExtras['total_price'] ?? 0);
            
            // Extract any extra baggage summary across passengers
            $extraBaggageList = [];
            foreach ($allPassengersExtras as $pxList) {
                foreach ($pxList as $ex) {
                    if (($ex['type'] ?? '') === 'baggage') {
                        $extraBaggageList[] = $ex['title'] ?? $ex['code'];
                    }
                }
            }
        @endphp

        <!-- ─── FLIGHT ROUTE SECTION ─── -->
        <div class="route-card">
            @if(count($legs) > 0)
                @php
                    $totalLegsCount = count($legs);
                @endphp
                @foreach($legs as $legIndex => $segments)
                    @php
                        $firstSeg = $segments[0];
                        $lastSeg = end($segments);
                        $depCode = $firstSeg['DepartureAirportLocationCode'] ?? ($firstSeg['DepartureAirport']['LocationCode'] ?? ($firstSeg['from'] ?? ($legIndex === 0 ? ($fb->origin ?? '') : ($fb->destination ?? ''))));
                        $arrCode = $lastSeg['ArrivalAirportLocationCode'] ?? ($lastSeg['ArrivalAirport']['LocationCode'] ?? ($lastSeg['to'] ?? ($legIndex === 0 ? ($fb->destination ?? '') : ($fb->origin ?? ''))));
                        
                        $depAir = \App\Models\Airport::where('airport_code', $depCode)->first();
                        $arrAir = \App\Models\Airport::where('airport_code', $arrCode)->first();
                        $depCity = $depAir ? (app()->getLocale() == 'ar' ? ($depAir->city_name_ar ?? $depAir->city_name) : $depAir->city_name) : $depCode;
                        $arrCity = $arrAir ? (app()->getLocale() == 'ar' ? ($arrAir->city_name_ar ?? $arrAir->city_name) : $arrAir->city_name) : $arrCode;

                        // Header Title for this leg
                        $legHeaderTitle = '';
                        if ($totalLegsCount === 2) {
                            $legHeaderTitle = $legIndex == 0 ? __('Outbound Flight') : __('Return Flight');
                        } elseif ($totalLegsCount > 2) {
                            $legHeaderTitle = __('Flight :num (:from ➔ :to)', [
                                'num'  => $legIndex + 1,
                                'from' => $depCity ?: $depCode,
                                'to'   => $arrCity ?: $arrCode
                            ]);
                        } else {
                            $legHeaderTitle = __('Outbound Flight');
                        }

                        // Departure Date/Time calculation
                        $depDateTimeRaw = $firstSeg['DepartureDateTime'] ?? ($firstSeg['dep_datetime'] ?? (!empty($firstSeg['dep']) ? (($legIndex > 0 && $fb->return_date ? $fb->return_date : $fb->departure_date) . ' ' . $firstSeg['dep']) : ($legIndex > 0 && $fb->return_date ? $fb->return_date : $fb->departure_date)));
                        $depDate = 'N/A';
                        if ($depDateTimeRaw) {
                            try { $depDate = \Carbon\Carbon::parse($depDateTimeRaw)->translatedFormat('d M Y, H:i'); } catch (\Exception $e) { $depDate = $depDateTimeRaw; }
                        }

                        // Arrival Date/Time calculation
                        $arrDateTimeRaw = $lastSeg['ArrivalDateTime'] ?? ($lastSeg['arr_datetime'] ?? (!empty($lastSeg['arr']) ? (($legIndex > 0 && $fb->return_date ? $fb->return_date : $fb->departure_date) . ' ' . $lastSeg['arr']) : null));
                        $arrDate = 'N/A';
                        if ($arrDateTimeRaw) {
                            try { $arrDate = \Carbon\Carbon::parse($arrDateTimeRaw)->translatedFormat('d M Y, H:i'); } catch (\Exception $e) { $arrDate = $arrDateTimeRaw; }
                        } elseif ($depDateTimeRaw && $depDate !== 'N/A') {
                            try { $arrDate = \Carbon\Carbon::parse($depDateTimeRaw)->addHours(2)->translatedFormat('d M Y, H:i'); } catch (\Exception $e) {}
                        }

                        // Flight number and airline code/name calculation
                        $airlineCodeVal = $firstSeg['MarketingAirlineCode'] ?? ($firstSeg['airline'] ?? ($booking->airline_code ?? ''));
                        $airlineNameVal = $firstSeg['MarketingAirlineName'] ?? ($booking->airline_name ?? ($booking->airline_code ?? ''));
                        $flightNumberVal = $firstSeg['FlightNumber'] ?? ($firstSeg['flight_no'] ?? ($fb->flight_number ?? ''));

                        $flightNo = trim($flightNumberVal);
                        if (empty($flightNo) || $flightNo === 'N/A') {
                            $flightNo = trim($airlineCodeVal . ' ' . ($airlineNameVal ?: 'Flight'));
                        } elseif ($airlineCodeVal && !str_contains($flightNo, $airlineCodeVal)) {
                            $flightNo = $airlineCodeVal . ' ' . $flightNo;
                        }

                        // Calculate transit layovers between connecting flights
                        $layovers = [];
                        $segCount = count($segments);
                        for ($si = 0; $si < $segCount - 1; $si++) {
                            $curArrRaw = $segments[$si]['ArrivalDateTime'] ?? ($segments[$si]['arr_datetime'] ?? null);
                            $nextDepRaw = $segments[$si+1]['DepartureDateTime'] ?? ($segments[$si+1]['dep_datetime'] ?? null);
                            $curArr = $curArrRaw ? \Carbon\Carbon::parse($curArrRaw) : null;
                            $nextDep = $nextDepRaw ? \Carbon\Carbon::parse($nextDepRaw) : null;
                            $transitAirportCode = $segments[$si]['ArrivalAirportLocationCode'] ?? ($segments[$si]['ArrivalAirport']['LocationCode'] ?? ($segments[$si]['to'] ?? ''));
                            
                            $layDuration = '';
                            if ($curArr && $nextDep) {
                                $diffM = $curArr->diffInMinutes($nextDep);
                                $lh = floor($diffM / 60);
                                $lm = $diffM % 60;
                                $layDuration = ($lh > 0 ? "{$lh}h " : '') . "{$lm}m";
                            } elseif (!empty($segments[$si]['layover'])) {
                                $layDuration = $segments[$si]['layover'];
                            }
                            $layovers[] = $transitAirportCode . ($layDuration ? " ({$layDuration})" : '');
                        }
                        $stopsCount = $segCount - 1;
                    @endphp

                    <div class="flight-leg-box">
                        <!-- Leg Header Bar -->
                        <div class="flight-leg-header">
                            <table width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td width="70%" valign="middle" style="text-align: {{ app()->getLocale() == 'ar' ? 'right' : 'left' }};">
                                        <span class="leg-title">
                                            ✈ {{ $legHeaderTitle }}
                                        </span>
                                    </td>
                                    <td width="30%" valign="middle" style="text-align: {{ app()->getLocale() == 'ar' ? 'left' : 'right' }};">
                                        <span class="leg-flight-badge">{{ $flightNo }}</span>
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <!-- Leg Route Body -->
                        <div class="flight-route-body">
                            <table width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <!-- Departure Airport & Time -->
                                    <td width="34%" align="center" valign="middle">
                                        <div class="airport-code">{{ $depCode }}</div>
                                        <div class="airport-city">{{ $depCity }}</div>
                                        <div class="airport-label">{{ __('Departure') }}</div>
                                        <div class="airport-time" dir="ltr">{{ $depDate }}</div>
                                    </td>

                                    <!-- Flight Transit / Stops -->
                                    <td width="32%" align="center" valign="middle">
                                        <div class="flight-mid-line">
                                            ────
                                            <svg width="14" height="14" viewBox="0 0 24 24" class="flight-plane-icon">
                                                <path fill="#041741" d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/>
                                            </svg>
                                            ────
                                        </div>
                                        @if($stopsCount > 0)
                                            <div class="stops-badge-transit">
                                                {{ $stopsCount }} {{ $stopsCount == 1 ? __('Stop') : __('Stops') }}
                                            </div>
                                            @if(!empty($layovers))
                                                <div class="stops-layover-text">({{ implode(', ', $layovers) }})</div>
                                            @endif
                                        @else
                                            <div class="stops-badge-direct">
                                                ✓ {{ __('Non-stop') }}
                                            </div>
                                        @endif
                                    </td>

                                    <!-- Arrival Airport & Time -->
                                    <td width="34%" align="center" valign="middle">
                                        <div class="airport-code">{{ $arrCode }}</div>
                                        <div class="airport-city">{{ $arrCity }}</div>
                                        <div class="airport-label">{{ __('Arrival') }}</div>
                                        <div class="airport-time" dir="ltr">{{ $arrDate }}</div>
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <!-- Baggage Strip -->
                        <div class="baggage-strip">
                            <span style="color: #64748b; font-weight: 700;">🧳 {{ __('Baggage Allowance') }}:</span>
                            <strong>{{ is_array($baggageInfo) ? implode(', ', $baggageInfo) : $baggageInfo }}</strong>
                            @if(!empty($extraBaggageList))
                                <span style="margin-{{ app()->getLocale() == 'ar' ? 'right' : 'left' }}: 8px; color: #059669; font-weight: 700;">
                                    (+ {{ implode(', ', array_unique($extraBaggageList)) }} {{ __('Confirmed') }})
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            @else
                <!-- FALLBACK FOR OLD BOOKINGS WITHOUT ITINERARY_DATA -->
                <div class="flight-leg-box">
                    <div class="flight-leg-header">
                        <table width="100%" cellpadding="0" cellspacing="0">
                            <tr>
                                <td width="70%" valign="middle" style="text-align: {{ app()->getLocale() == 'ar' ? 'right' : 'left' }};">
                                    <span class="leg-title">✈ {{ __('Flight Itinerary') }}</span>
                                </td>
                                <td width="30%" valign="middle" style="text-align: {{ app()->getLocale() == 'ar' ? 'left' : 'right' }};">
                                    <span class="leg-flight-badge">{{ $fb->airline_name ?? 'Flight' }}</span>
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div class="flight-route-body">
                        <table width="100%" cellpadding="0" cellspacing="0">
                            <tr>
                                <td width="35%" align="center" valign="middle">
                                    <div class="airport-code">{{ $fb->origin ?? 'N/A' }}</div>
                                    <div class="airport-label">{{ __('Departure') }}</div>
                                    <div class="airport-time" dir="ltr">{{ $fb->departure_date ?? 'N/A' }}</div>
                                </td>
                                <td width="30%" align="center" valign="middle">
                                    <div class="flight-mid-line">
                                        ────
                                        <svg width="14" height="14" viewBox="0 0 24 24" class="flight-plane-icon">
                                            <path fill="#041741" d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/>
                                        </svg>
                                        ────
                                    </div>
                                    <div class="stops-badge-direct">{{ __('Scheduled Flight') }}</div>
                                </td>
                                <td width="35%" align="center" valign="middle">
                                    <div class="airport-code">{{ $fb->destination ?? 'N/A' }}</div>
                                    <div class="airport-label">{{ __('Arrival') }}</div>
                                    <div class="airport-time" dir="ltr">{{ $fb->return_date ?? $fb->departure_date ?? 'N/A' }}</div>
                                </td>
                            </tr>
                        </table>
                    </div>
                    @if($baggageInfo)
                    <div class="baggage-strip">
                        <span style="color: #64748b; font-weight: 700;">🧳 {{ __('Baggage Allowance') }}:</span>
                        <strong>{{ is_array($baggageInfo) ? implode(', ', $baggageInfo) : $baggageInfo }}</strong>
                        @if(!empty($extraBaggageList))
                            <span style="margin-{{ app()->getLocale() == 'ar' ? 'right' : 'left' }}: 8px; color: #059669; font-weight: 700;">
                                (+ {{ implode(', ', array_unique($extraBaggageList)) }} {{ __('Confirmed') }})
                            </span>
                        @endif
                    </div>
                    @endif
                </div>
            @endif
        </div>

        <!-- ─── DETAILS GRID ─── -->
        <table class="details-grid" width="100%" cellpadding="0" cellspacing="0">
            <tr>
                <td width="48%" valign="top">
                    <div class="details-cell">
                        <div class="details-section-title">
                            <img src="https://cdnjs.cloudflare.com/ajax/libs/twemoji/14.0.2/72x72/1f464.png" width="12" height="12" style="vertical-align: text-bottom; margin-{{ app()->getLocale() == 'ar' ? 'left' : 'right' }}: 5px;">
                            {{ __('Passenger Details') }}
                        </div>
                        <table width="100%" cellpadding="0" cellspacing="0">
                            <tr>
                                <td width="50%" valign="top" style="padding-bottom: 8px;">
                                    <span class="info-label">{{ __('Primary Contact') }}</span><br>
                                    <span class="info-value">{{ $booking->passengers->first()->title ?? '' }} {{ $booking->passengers->first()->first_name ?? 'N/A' }} {{ $booking->passengers->first()->last_name ?? '' }}</span>
                                </td>
                                <td width="50%" valign="top" style="padding-bottom: 8px;">
                                    <span class="info-label">{{ __('Phone') }}</span><br>
                                    <span class="info-value" dir="ltr">{{ $booking->contact_phone ?? '—' }}</span>
                                </td>
                            </tr>
                            @if(isset($booking->user) && $booking->user->email)
                            <tr>
                                <td colspan="2" valign="top">
                                    <span class="info-label">{{ __('Email') }}</span><br>
                                    <span class="info-value">{{ $booking->user->email }}</span>
                                </td>
                            </tr>
                            @endif
                        </table>
                    </div>
                </td>
                <td width="4%"></td>
                <td width="48%" valign="top">
                    <div class="details-cell">
                        <div class="details-section-title">
                            <img src="https://cdnjs.cloudflare.com/ajax/libs/twemoji/14.0.2/72x72/1f4b3.png" width="12" height="12" style="vertical-align: text-bottom; margin-{{ app()->getLocale() == 'ar' ? 'left' : 'right' }}: 5px;">
                            {{ __('Payment Summary') }}
                        </div>
                        <table width="100%" cellpadding="0" cellspacing="0">
                            <tr>
                                <td width="50%" valign="top" style="padding-bottom: 8px;">
                                    <span class="info-label">{{ __('Payment Method') }}</span><br>
                                    <span class="info-value">{{ __('Electronic Payment') }}</span>
                                </td>
                                <td width="50%" valign="top" style="padding-bottom: 8px;">
                                    <span class="info-label">{{ __('Booking Date') }}</span><br>
                                    <span class="info-value">{{ $booking->created_at->translatedFormat('d M Y') }}</span>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="2" valign="top">
                                    <span class="info-label">{{ __('Total Amount') }}</span><br>
                                    <span class="info-value" style="color: #041741; font-size: 16px; font-weight: 900;">{{ number_format($booking->total_amount, 2) }} {{ $booking->currency }}</span>
                                </td>
                            </tr>
                        </table>
                    </div>
                </td>
            </tr>
        </table>

        <!-- ─── PASSENGERS TABLE ─── -->
        @if($booking->passengers && $booking->passengers->count() > 0)
        <div class="section-title" style="margin-top: 4px;">
            <img src="https://cdnjs.cloudflare.com/ajax/libs/twemoji/14.0.2/72x72/1f9f3.png" width="12" height="12" style="vertical-align: text-bottom; margin-{{ app()->getLocale() == 'ar' ? 'left' : 'right' }}: 4px;">
            {{ __('Travelers List') }}
        </div>
        <table class="p-table">
            <thead>
                <tr>
                    <th width="7%">#</th>
                    <th width="38%">
                        <img src="https://cdnjs.cloudflare.com/ajax/libs/twemoji/14.0.2/72x72/1f464.png" width="9" height="9" style="vertical-align: text-bottom; margin-{{ app()->getLocale() == 'ar' ? 'left' : 'right' }}: 3px; opacity: 0.8;">
                        {{ __('Passenger Name') }}
                    </th>
                    <th width="20%">
                        <img src="https://cdnjs.cloudflare.com/ajax/libs/twemoji/14.0.2/72x72/1f3ab.png" width="9" height="9" style="vertical-align: text-bottom; margin-{{ app()->getLocale() == 'ar' ? 'left' : 'right' }}: 3px; opacity: 0.8;">
                        {{ __('Type') }}
                    </th>
                    <th width="35%" style="text-align: {{ app()->getLocale() == 'ar' ? 'left' : 'right' }};">
                        <img src="https://cdnjs.cloudflare.com/ajax/libs/twemoji/14.0.2/72x72/1f4c4.png" width="9" height="9" style="vertical-align: text-bottom; margin-{{ app()->getLocale() == 'ar' ? 'left' : 'right' }}: 3px; opacity: 0.8;">
                        {{ __('E-Ticket Number') }}
                    </th>
                </tr>
            </thead>
            <tbody>
                @php
                    $bookingExtras = \App\Helpers\FlightExtraServiceHelper::getBookingAllExtras($booking);
                    $allPassengersExtras = $bookingExtras['passengers'] ?? [];
                    $totalExtraPrice = (float)($bookingExtras['total_price'] ?? 0);
                @endphp
                @foreach($booking->passengers as $paxIndex => $pax)
                @php
                    $paxName = trim(strtoupper($pax->first_name ?? '') . ' ' . strtoupper($pax->last_name ?? ''));
                    $ticket = isset($eTickets) && isset($eTickets[$paxName]) ? $eTickets[$paxName] : null;
                    $paxExtras = $allPassengersExtras[$paxIndex] ?? [];
                @endphp
                <tr>
                    <td style="color:#9ca3af; font-weight:700;">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</td>
                    <td style="font-weight: 700; color: #1a1f36;">{{ $pax->title }} {{ $pax->first_name }} {{ $pax->last_name }}</td>
                    <td>{{ __(ucfirst(strtolower($pax->passenger_type))) }}</td>
                    <td style="text-align: {{ app()->getLocale() == 'ar' ? 'left' : 'right' }};">
                        @if($ticket)
                            <span class="e-ticket-badge">{{ $ticket }}</span>
                        @else
                            <span style="color:#c0c5d0; font-style:italic; font-size:11px;">{{ __('Pending') }}</span>
                        @endif
                    </td>
                </tr>
                @if(!empty($paxExtras))
                <tr>
                    <td style="border-top: none; background: #fafbfc;"></td>
                    <td colspan="3" style="border-top: none; background: #fafbfc; padding-top: 3px; padding-bottom: 7px;">
                        <div style="font-size: 9.5px; color: #374151;">
                            <strong style="color: #041741; margin-{{ app()->getLocale() == 'ar' ? 'left' : 'right' }}: 6px;">{{ __('Extra Services') }}:</strong>
                            @foreach($paxExtras as $extra)
                                <span style="background: #ffffff; border: 1px solid #d1d5db; border-radius: 4px; padding: 2px 7px; margin-{{ app()->getLocale() == 'ar' ? 'left' : 'right' }}: 5px; display: inline-block; margin-bottom: 3px; font-size: 9px; color: #1e293b;">
                                    <span style="margin-{{ app()->getLocale() == 'ar' ? 'left' : 'right' }}: 3px;">{{ $extra['emoji'] ?? '✨' }}</span>
                                    <strong style="color: #0f172a;">{{ $extra['title'] ?? $extra['description'] ?? $extra['code'] }}</strong>
                                    @if(isset($extra['price']) && (float)$extra['price'] > 0)
                                        <span style="color: #059669; font-weight: 800;">(+{{ number_format($extra['price'], 2) }} {{ $extra['currency'] ?? 'SAR' }})</span>
                                    @endif
                                </span>
                            @endforeach
                        </div>
                    </td>
                </tr>
                @endif
                @endforeach
            </tbody>
        </table>
        @endif

        @if(!empty($bookingExtras['has_extras']))
        <!-- ─── CONFIRMED EXTRA SERVICES SECTION ─── -->
        <div class="section-title" style="margin-top: 8px;">
            <img src="https://cdnjs.cloudflare.com/ajax/libs/twemoji/14.0.2/72x72/1f9f3.png" width="12" height="12" style="vertical-align: text-bottom; margin-{{ app()->getLocale() == 'ar' ? 'left' : 'right' }}: 4px;">
            {{ __('Confirmed Extra Services') }}
        </div>
        <table class="p-table" style="margin-bottom: 8px;">
            <thead>
                <tr>
                    <th width="30%">{{ __('Passenger') }}</th>
                    <th width="20%">{{ __('Service Type') }}</th>
                    <th width="35%">{{ __('Details') }}</th>
                    <th width="15%" style="text-align: {{ app()->getLocale() == 'ar' ? 'left' : 'right' }};">{{ __('Status') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($booking->passengers as $pIndex => $pax)
                    @php $pExtras = $allPassengersExtras[$pIndex] ?? []; @endphp
                    @foreach($pExtras as $pe)
                    <tr>
                        <td style="font-weight: 700; color: #1a1f36;">{{ $pax->title }} {{ $pax->first_name }} {{ $pax->last_name }}</td>
                        <td>{{ $pe['emoji'] ?? '' }} {{ $pe['category'] ?? ucfirst($pe['type']) }}</td>
                        <td style="font-weight: 600; color: #041741;">{{ $pe['title'] ?? $pe['description'] ?? $pe['code'] }}</td>
                        <td style="text-align: {{ app()->getLocale() == 'ar' ? 'left' : 'right' }}; color: #059669; font-weight: 800;">
                            ✓ {{ __('Confirmed') }}
                        </td>
                    </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
        @endif

        <!-- ─── FARE BREAKDOWN ─── -->
        <div class="section-title" style="margin-top: 8px;">
            <img src="https://cdnjs.cloudflare.com/ajax/libs/twemoji/14.0.2/72x72/1f4b8.png" width="12" height="12" style="vertical-align: text-bottom; margin-{{ app()->getLocale() == 'ar' ? 'left' : 'right' }}: 4px;">
            {{ __('Fare Breakdown') }}
        </div>
        @php
            $insAmount = (float)($booking->insurance_amount ?? 0);
            $baseFare = max(0, $booking->total_amount - $totalExtraPrice - $insAmount);
        @endphp

        @if($insAmount > 0 || $booking->insurancePolicy)
        @php
            $policy = $booking->insurancePolicy;
        @endphp
        <!-- ─── TRAVEL INSURANCE BADGE ─── -->
        <div class="insurance-badge">
            <table width="100%" cellpadding="0" cellspacing="0">
                <tr>
                    <td width="70%" valign="middle">
                        <div style="font-weight: 800; color: #166534; font-size: 10px;">
                            🛡️ {{ __('Comprehensive Travel & Medical Insurance Included') }}
                        </div>
                        <div style="font-size: 8.5px; color: #15803d; margin-top: 2px; word-wrap: break-word;">
                            {{ __('Policy No:') }} <strong>{{ $policy->policy_number ?? ('POL-'.strtoupper(substr(md5($booking->id), 0, 8))) }}</strong> · 
                            {{ __('Coverage Limit:') }} <strong>$500,000 USD</strong> · 
                            {{ __('Status:') }} <strong style="color:#059669;">{{ __('Active / Insured') }}</strong>
                        </div>
                    </td>
                    <td width="30%" style="text-align: {{ app()->getLocale() == 'ar' ? 'left' : 'right' }}; vertical-align: middle;">
                        <span style="background: #16a34a; color: #fff; font-size: 8.5px; font-weight: 800; padding: 3px 7px; border-radius: 10px; text-transform: uppercase;">
                            ✓ {{ __('INSURED') }}
                        </span>
                    </td>
                </tr>
            </table>
        </div>
        @endif

        <table class="p-table">
            <thead>
                <tr>
                    <th width="65%">{{ __('Description') }}</th>
                    <th width="35%" style="text-align: {{ app()->getLocale() == 'ar' ? 'left' : 'right' }};">{{ __('Amount') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div style="font-weight: 700; color: #1a1f36;">{{ __('Flight Ticket Fare') }}</div>
                        <div style="font-size: 9px; color: #9ca3af; margin-top: 2px; word-wrap: break-word;">
                            @if($airlineLogo)
                                <img src="{{ $airlineLogo }}" height="10" style="vertical-align: middle; margin-right: 3px; margin-left: 3px;">
                            @endif
                            {{ $booking->airline_name ?? 'N/A' }} · {{ $origin }} → {{ $destination }} · {{ __('Reference') }}: {{ $booking->booking_reference }}
                        </div>
                    </td>
                    <td style="text-align: {{ app()->getLocale() == 'ar' ? 'left' : 'right' }}; font-weight: 800; color: #1a1f36; font-size: 12px; vertical-align: middle;">
                        {{ number_format($baseFare, 2) }} {{ $booking->currency }}
                    </td>
                </tr>
                @if($totalExtraPrice > 0)
                <tr>
                    <td>
                        <div style="font-weight: 700; color: #1a1f36;">{{ __('Extra Services') }}</div>
                        <div style="font-size: 9px; color: #9ca3af; margin-top: 2px;">{{ __('Baggage, Meals, Seats') }}</div>
                    </td>
                    <td style="text-align: {{ app()->getLocale() == 'ar' ? 'left' : 'right' }}; font-weight: 800; color: #1a1f36; font-size: 12px; vertical-align: middle;">
                        {{ number_format($totalExtraPrice, 2) }} {{ $booking->currency }}
                    </td>
                </tr>
                @endif
                @if($insAmount > 0)
                <tr>
                    <td>
                        <div style="font-weight: 700; color: #1a1f36;">🛡️ {{ __('Comprehensive Travel & Medical Insurance') }}</div>
                        <div style="font-size: 9px; color: #9ca3af; margin-top: 2px;">{{ __('Emergency Medical ($500k), Trip Delay, Baggage Protection') }}</div>
                    </td>
                    <td style="text-align: {{ app()->getLocale() == 'ar' ? 'left' : 'right' }}; font-weight: 800; color: #1a1f36; font-size: 12px; vertical-align: middle;">
                        {{ number_format($insAmount, 2) }} {{ $booking->currency }}
                    </td>
                </tr>
                @endif
                <tr>
                    <td style="background: #041741; color: #ffffff; font-size: 11px; font-weight: 700; padding: 12px 14px; text-transform: uppercase; letter-spacing: 1px;">
                        {{ __('Total Paid') }}
                    </td>
                    <td style="background: #041741; color: #f2cb57; font-size: 16px; font-weight: 900; padding: 12px 14px; text-align: {{ app()->getLocale() == 'ar' ? 'left' : 'right' }};">
                        {{ number_format($booking->total_amount, 2) }} {{ $booking->currency }}
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- ─── TERMS ─── -->
        <div class="terms-section">
            <div class="terms-title">
                <img src="https://cdnjs.cloudflare.com/ajax/libs/twemoji/14.0.2/72x72/26a0.png" width="12" height="12" style="vertical-align: text-bottom; margin-{{ app()->getLocale() == 'ar' ? 'left' : 'right' }}: 4px;">
                {{ __('Important Notes:') }}
            </div>
            1. {{ __('This document serves as an e-ticket receipt and tax invoice. No signature is required.') }}<br>
            2. {{ __('Check-in opens 3 hours prior to departure. Boarding gates close 20 minutes before departure.') }}<br>
            3. {{ __('Please ensure you have valid travel documents (passport, visa) for your entire journey.') }}
        </div>



    </div><!-- /content -->



</div><!-- /paper -->

<!-- ═══ PAGE FOOTER ═══ -->
<htmlpagefooter name="page-footer">
    <div style="height: 3px; background: #f2cb57; margin: 0 30px; border-radius: 3px;"></div>
    <div style="padding-top: 6px; font-size: 8px; color: #9ca3af; margin: 0 30px;">
        <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
                <td width="33%" style="color: #041741; font-weight: 700;">{{ __('Fly Vio') }} &copy; {{ date('Y') }}</td>
                <td width="34%" align="center">{{ __('System Generated Document') }}</td>
                <td width="33%" style="text-align: {{ app()->getLocale() == 'ar' ? 'left' : 'right' }}; direction: ltr;">
                    Page {PAGENO} of {nbpg}
                </td>
            </tr>
        </table>
    </div>
</htmlpagefooter>

</body>
</html>
