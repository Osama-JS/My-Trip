{{-- Flight Results Partial - loaded via AJAX into fe-results-section --}}
@php
    // The Travelopro response for this specific version/search returns 
    // FareItineraries as a sequential array where each item contains a 'FareItinerary' key.
    $itineraries = $results['AirSearchResponse']['AirSearchResult']['FareItineraries'] ?? [];
    
    // Normalize to array of itineraries
    if (!empty($itineraries) && !isset($itineraries[0])) {
        $itineraries = [$itineraries];
    }

    $sessionId = $results['AirSearchResponse']['session_id'] ?? ($results['AirSearchResponse']['AirSearchResult']['SessionId'] ?? '');
@endphp

@if(!empty($customErrorMessage))
    {{-- Validation Notice --}}
    <div class="fr-no-results">
        <div class="fr-no-results-icon" style="color: #ef4444;"><i class="fas fa-exclamation-triangle"></i></div>
        <h3>{{ __('Notice') }}</h3>
        <p style="color: #64748b; font-weight: 500;">{{ $customErrorMessage }}</p>
        <a href="{{ route('flights') }}" class="fe-btn fe-btn-outline" style="margin-top:var(--space-4);">
            <i class="fas fa-arrow-left"></i> {{ __('New Search') }}
        </a>
    </div>
@elseif(empty($itineraries))
    {{-- No Results --}}
    <div class="fr-no-results">
        <div class="fr-no-results-icon"><i class="fas fa-plane-slash"></i></div>
        <h3>{{ __('No Flights Found') }}</h3>
        <p>{{ app()->getLocale() == 'ar' ? 'لا توجد أي رحلات متاحة للوجهة والتواريخ المحددة حالياً. يرجى تجربة مواعيد أخرى أو وجهات بديلة.' : __("We couldn't find flights for your route and dates. Try different dates or airports.") }}</p>
        <a href="{{ route('flights') }}" class="fe-btn fe-btn-outline" style="margin-top:var(--space-4);">
            <i class="fas fa-arrow-left"></i> {{ __('New Search') }}
        </a>
    </div>
@else
    {{-- Results Header --}}
    <div class="fr-results-header">
        <div class="fr-results-count">
            <span class="fr-count-badge">{{ count($itineraries) }}</span>
            <span>{{ __('flights found') }}</span>
            @if(!empty($searchParams['from']) && !empty($searchParams['to']))
                <span class="fr-route">
                    <strong>{{ $searchParams['from'] }}</strong>
                    <i class="fas fa-long-arrow-alt-{{ app()->isLocale('ar') ? 'left' : 'right' }}" style="margin:0 8px;color:var(--accent)"></i>
                    <strong>{{ $searchParams['to'] }}</strong>
                </span>
            @endif
        </div>
        <div class="fr-sort-bar">
            <span class="fr-sort-label" style="color: var(--gray-500); font-weight: 700;"><i class="fas fa-sort-amount-down me-1"></i>{{ __('Sort by') }}:</span>
            <button type="button" class="fr-sort-btn active" data-sort="price" title="{{ __('Sort by lowest to highest price') }}">
                <i class="fas fa-tag me-1"></i>
                <span>{{ __('Price') }}</span>
                <i class="fas fa-arrow-up-long ms-1 sort-dir-icon" id="sortDirIcon_price"></i>
            </button>
            <button type="button" class="fr-sort-btn" data-sort="duration" title="{{ __('Sort by shortest flight duration') }}">
                <i class="fas fa-clock me-1"></i>
                <span>{{ __('Duration') }}</span>
                <i class="fas fa-arrow-up-long ms-1 sort-dir-icon" id="sortDirIcon_duration" style="display:none;"></i>
            </button>
            <button type="button" class="fr-sort-btn" data-sort="departure" title="{{ __('Sort by earliest departure time') }}">
                <i class="fas fa-plane-departure me-1"></i>
                <span>{{ __('Departure') }}</span>
                <i class="fas fa-arrow-up-long ms-1 sort-dir-icon" id="sortDirIcon_departure" style="display:none;"></i>
            </button>
            
            <button type="button" class="fr-order-toggle-btn" id="sortOrderToggleBtn" title="{{ __('Toggle Ascending / Descending order') }}">
                <i class="fas fa-sort-amount-down-alt" id="mainSortOrderIcon"></i>
                <span id="sortOrderText">{{ __('Ascending') }}</span>
            </button>
        </div>
    </div>

    {{-- Flights List --}}
    <div id="flightResultsList">
        @foreach($itineraries as $index => $itin)
            @php
                // Handle nested structure: each item is usually ['FareItinerary' => [...]]
                $itineraryData = $itin['FareItinerary'] ?? $itin;
                
                $fareInfo = $itineraryData['AirItineraryFareInfo'];
                $price = floatval($fareInfo['ItinTotalFares']['TotalFare']['Amount']);
                $currency = $fareInfo['ItinTotalFares']['TotalFare']['CurrencyCode'];
                $validatingCarrier = $itineraryData['ValidatingAirlineCode'];
                $rawOptions = $itineraryData['OriginDestinationOptions'] ?? [];
                $options = [];
                if (isset($rawOptions['OriginDestinationOption'])) {
                    $options = [$rawOptions];
                } elseif (is_array($rawOptions)) {
                    $options = $rawOptions;
                }
                
                $isRoundTrip = (count($options) > 1) || (($searchParams['journeyType'] ?? '') === 'Return') || !empty($searchParams['returnDate']);
                $maxStops = 0;
                $totalDurationMinutes = 0;
                $firstDepTime = null;
                $lastArrTime = null;
                $totalDurationStr = '';
                $allSegmentsData = [];
                $mainBaggageDisplay = __('Per Airline Policy');

                foreach($options as $optIdx => $opt) {
                    $rawSegs = $opt['OriginDestinationOption'] ?? [];
                    $segs = isset($rawSegs['FlightSegment'])
                        ? [$rawSegs]
                        : (is_array($rawSegs) ? $rawSegs : []);
                    
                    if (empty($segs)) continue;

                    $d1 = \Carbon\Carbon::parse($segs[0]['FlightSegment']['DepartureDateTime']);
                    $d2 = \Carbon\Carbon::parse(end($segs)['FlightSegment']['ArrivalDateTime']);
                    $totalDurationMinutes += $d1->diffInMinutes($d2);
                    
                    if ($optIdx === 0) {
                        $firstDepTime = $d1->format('H:i');
                        $totalDurationStr = $d1->diff($d2)->format('%hh %im');
                    }
                    $lastArrTime = $d2->format('H:i');

                    $sCount = count($segs) - 1;
                    if ($sCount > $maxStops) $maxStops = $sCount;

                    // Extract all segments for summary and booking
                    $segsCount = count($segs);
                    for ($si = 0; $si < $segsCount; $si++) {
                        $s = $segs[$si]['FlightSegment'];
                        $layStr = null;
                        if ($si < $segsCount - 1) {
                            $curArr = \Carbon\Carbon::parse($s['ArrivalDateTime']);
                            $nextDep = \Carbon\Carbon::parse($segs[$si+1]['FlightSegment']['DepartureDateTime']);
                            $diffM = $curArr->diffInMinutes($nextDep);
                            $lh = floor($diffM / 60);
                            $lm = $diffM % 60;
                            $layStr = ($lh > 0 ? "{$lh}h " : '') . "{$lm}m";
                        }

                        // Pure Travelopro API Baggage Extraction from Segments & FareBreakdown
                        $fareBreakdowns = $fareInfo['FareBreakdown'] ?? [];
                        $firstFb = isset($fareBreakdowns[0]) ? $fareBreakdowns[0] : (is_array($fareBreakdowns) ? $fareBreakdowns : []);
                        
                        $fbBaggage = null;
                        if (isset($firstFb['Baggage'])) {
                            $fbBaggage = is_array($firstFb['Baggage']) 
                                ? ($firstFb['Baggage'][$si] ?? ($firstFb['Baggage'][0] ?? null)) 
                                : $firstFb['Baggage'];
                        }
                        
                        $fbCabin = null;
                        if (isset($firstFb['CabinBaggage'])) {
                            $rawCabin = is_array($firstFb['CabinBaggage']) 
                                ? ($firstFb['CabinBaggage'][$si] ?? ($firstFb['CabinBaggage'][0] ?? null)) 
                                : $firstFb['CabinBaggage'];
                            if ($rawCabin && strtoupper($rawCabin) !== 'SB') {
                                $fbCabin = $rawCabin;
                            }
                        }

                        $rawB = $s['Baggage'] 
                             ?? $s['baggage']
                             ?? $s['BaggageInfo'] 
                             ?? $s['BaggageAllowance'] 
                             ?? $s['BaggageInformation']
                             ?? $s['IncludedCheckedBags']
                             ?? $s['FreeBaggage']
                             ?? $fbBaggage
                             ?? ($fareInfo['Baggage'] ?? ($fareInfo['BaggageInfo'] ?? ($itineraryData['Baggage'] ?? null)));

                        if (is_array($rawB)) $rawB = $rawB[0] ?? null;

                        $bDisplay = __('Per Airline Policy');

                        if (!empty($rawB)) {
                            $bUpper = strtoupper(trim(strval($rawB)));
                            if (preg_match('/^(\d+)\s*(K|KG|KGS)$/i', $bUpper, $m)) {
                                $bDisplay = ($m[1] == 0) ? ($fbCabin ? __('Cabin Bag Only') . " ({$fbCabin})" : __('Cabin Bag Only')) : ($m[1] . ' KG');
                            } elseif (preg_match('/^(\d+)\s*(P|PC|PIECE|PIECES)$/i', $bUpper, $m)) {
                                $bDisplay = ($m[1] == 0) ? ($fbCabin ? __('Cabin Bag Only') . " ({$fbCabin})" : __('Cabin Bag Only')) : ($m[1] . ' ' . ($m[1] > 1 ? __('Pieces') : __('Piece')));
                            } elseif ($bUpper === '0' || $bUpper === '0P' || $bUpper === '0PC' || $bUpper === '0K' || $bUpper === '0KG' || $bUpper === 'NIL' || $bUpper === 'NO') {
                                $bDisplay = $fbCabin ? __('Cabin Bag Only') . " ({$fbCabin})" : __('Cabin Bag Only');
                            } elseif (is_numeric($bUpper)) {
                                $bDisplay = ($bUpper == 0) ? ($fbCabin ? __('Cabin Bag Only') . " ({$fbCabin})" : __('Cabin Bag Only')) : ($bUpper . ' KG');
                            } else {
                                $bDisplay = $rawB; // Exact raw string from Travelopro API
                            }
                        } elseif (!empty($fbCabin)) {
                            $bDisplay = __('Cabin Bag Only') . " ({$fbCabin})";
                        }

                        if ($optIdx === 0 && $si === 0) $mainBaggageDisplay = $bDisplay;

                        $allSegmentsData[] = [
                            'leg_index' => $optIdx,
                            'is_return' => ($optIdx > 0),
                            'leg_type' => ($optIdx > 0 ? 'return' : 'outbound'),
                            'from' => $s['DepartureAirportLocationCode'] ?? '',
                            'to' => $s['ArrivalAirportLocationCode'] ?? '',
                            'dep' => \Carbon\Carbon::parse($s['DepartureDateTime'])->format('H:i'),
                            'arr' => \Carbon\Carbon::parse($s['ArrivalDateTime'])->format('H:i'),
                            'dep_datetime' => $s['DepartureDateTime'] ?? '',
                            'arr_datetime' => $s['ArrivalDateTime'] ?? '',
                            'layover' => $layStr,
                            'layover_airport' => $s['ArrivalAirportLocationCode'] ?? '',
                            'baggage' => $bDisplay,
                            'flight_no' => ($s['MarketingAirlineCode'] ?? $validatingCarrier) . ' ' . ($s['FlightNumber'] ?? ''),
                        ];
                    }
                }

                $retDateVal = $searchParams['returnDate'] ?? null;
                if (!$retDateVal && $isRoundTrip && isset($options[1])) {
                    $rSegs = isset($options[1]['OriginDestinationOption']['FlightSegment']) ? [$options[1]['OriginDestinationOption']] : ($options[1]['OriginDestinationOption'] ?? []);
                    if (!empty($rSegs)) {
                        $retDateVal = \Carbon\Carbon::parse($rSegs[0]['FlightSegment']['DepartureDateTime'] ?? now())->format('Y-m-d');
                    }
                }
            @endphp

            <div class="fr-flight-card flight-item"
                 data-price="{{ $price }}"
                 data-airline="{{ $validatingCarrier }}"
                 data-stops="{{ $maxStops }}"
                 data-dep-time="{{ $firstDepTime }}"
                 data-duration-min="{{ $totalDurationMinutes }}"
                 style="animation-delay:{{ $index * 0.07 }}s">

                <div class="fr-airline-col">
                    <img src="https://travelnext.works/api/airlines/{{ $validatingCarrier }}.gif"
                         alt="{{ $validatingCarrier }}" class="fr-airline-logo"
                         onerror="this.src='https://via.placeholder.com/48x30?text={{ $validatingCarrier }}'">
                    <span class="fr-airline-code">{{ $validatingCarrier }}</span>
                </div>

                <div class="fr-legs-col">
                    {{-- Trip Type Header Badge --}}
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: -5px;">
                        @if($isRoundTrip)
                            <span style="display: inline-flex; align-items: center; gap: 6px; font-size: 0.75rem; font-weight: 800; background: #eff6ff; color: #1d4ed8; padding: 3px 10px; border-radius: 20px; border: 1px solid #bfdbfe;">
                                <i class="fas fa-sync-alt fa-spin-hover"></i> {{ __('Round Trip') }}
                            </span>
                        @else
                            <span style="display: inline-flex; align-items: center; gap: 6px; font-size: 0.75rem; font-weight: 800; background: #f8fafc; color: #475569; padding: 3px 10px; border-radius: 20px; border: 1px solid #e2e8f0;">
                                <i class="fas fa-plane"></i> {{ __('One Way') }}
                            </span>
                        @endif
                        <span style="font-size: 0.75rem; color: #64748b; font-weight: 600;">
                            <i class="far fa-clock me-1"></i> {{ __('Total Duration') }}: {{ $totalDurationStr }}
                        </span>
                    </div>

                    @foreach($options as $optIndex => $option)
                        @php
                            $segments = $option['OriginDestinationOption'];
                            if (isset($segments['FlightSegment'])) {
                                $segments = [$segments];
                            }
                            $firstSeg = $segments[0]['FlightSegment'];
                            $lastSeg  = end($segments)['FlightSegment'];
                            $stops    = count($segments) - 1;
                            $dep  = \Carbon\Carbon::parse($firstSeg['DepartureDateTime']);
                            $arr  = \Carbon\Carbon::parse($lastSeg['ArrivalDateTime']);
                            $dur  = $dep->diff($arr)->format('%hh %im');

                            $optLayovers = [];
                            $optSegCount = count($segments);
                            for ($si = 0; $si < $optSegCount - 1; $si++) {
                                $cArr = \Carbon\Carbon::parse($segments[$si]['FlightSegment']['ArrivalDateTime']);
                                $nDep = \Carbon\Carbon::parse($segments[$si+1]['FlightSegment']['DepartureDateTime']);
                                $dM = $cArr->diffInMinutes($nDep);
                                $lh = floor($dM / 60);
                                $lm = $dM % 60;
                                $optLayovers[] = $segments[$si]['FlightSegment']['ArrivalAirportLocationCode'] . ' (' . ($lh > 0 ? "{$lh}h " : '') . "{$lm}m)";
                            }
                        @endphp
                        
                        {{-- Leg Label / Divider --}}
                        @if($optIndex > 0)
                            <div class="fr-return-divider" style="margin: 4px 0; font-size: 0.78rem; color: #0284c7; font-weight: 800; display: flex; align-items: center; gap: 8px;">
                                <span style="background: #e0f2fe; color: #0369a1; padding: 2px 8px; border-radius: 6px; border: 1px solid #bae6fd;">
                                    <i class="fas fa-plane-arrival me-1"></i> {{ __('Return Flight') }}
                                </span>
                                <span style="font-size: 0.72rem; color: #64748b; font-weight: 600;">{{ $dep->format('d M Y') }}</span>
                            </div>
                        @elseif($isRoundTrip)
                            <div style="margin-bottom: -10px; font-size: 0.78rem; color: #2563eb; font-weight: 800; display: flex; align-items: center; gap: 8px;">
                                <span style="background: #eff6ff; color: #1d4ed8; padding: 2px 8px; border-radius: 6px; border: 1px solid #dbeafe;">
                                    <i class="fas fa-plane-departure me-1"></i> {{ __('Outbound Flight') }}
                                </span>
                                <span style="font-size: 0.72rem; color: #64748b; font-weight: 600;">{{ $dep->format('d M Y') }}</span>
                            </div>
                        @endif

                        <div class="fr-leg" style="{{ $optIndex > 0 ? 'background: #f8fafc; padding: 10px 14px; border-radius: 10px; border: 1px dashed #cbd5e1;' : ($isRoundTrip ? 'background: #ffffff; padding: 10px 14px; border-radius: 10px; border: 1px solid #e2e8f0;' : '') }}">
                            <div class="fr-leg-time">
                                <span class="fr-time">{{ $dep->format('H:i') }}</span>
                                <span class="fr-airport">{{ $firstSeg['DepartureAirportLocationCode'] }}</span>
                                <span class="fr-date-label">{{ $dep->format('d M') }}</span>
                            </div>
                            <div class="fr-leg-middle">
                                <span class="fr-dur-label">{{ $dur }}</span>
                                <div class="fr-path">
                                    <span class="fr-dot"></span>
                                    <span class="fr-line"></span>
                                    <i class="fas fa-plane fr-plane-icon"></i>
                                    <span class="fr-line"></span>
                                    <span class="fr-dot"></span>
                                </div>
                                <div class="d-flex flex-column align-items-center gap-1">
                                    <span class="fr-stop-badge {{ $stops == 0 ? 'nonstop' : '' }}">
                                        {{ $stops == 0 ? __('Non-stop') : ($stops . ' ' . ($stops == 1 ? __('Stop') : __('Stops'))) }}
                                    </span>
                                    @if(!empty($optLayovers))
                                        <span class="fr-layover-badge" style="font-size: 0.72rem; color: #b45309; font-weight: 700; background: #fffbeb; padding: 2px 6px; border-radius: 4px; border: 1px solid #fde68a;">
                                            <i class="far fa-clock me-1"></i>{{ __('Layover') }}: {{ implode(', ', $optLayovers) }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <div class="fr-leg-time" style="text-align: end;">
                                <span class="fr-time">{{ $arr->format('H:i') }}</span>
                                <span class="fr-airport">{{ $lastSeg['ArrivalAirportLocationCode'] }}</span>
                                <span class="fr-date-label">{{ $arr->format('d M') }}</span>
                            </div>
                        </div>
                    @endforeach
                    
                    {{-- Baggage Allowance & Perks info bar --}}
                    <div class="fr-card-perks" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; margin-top: 8px; padding-top: 8px; border-top: 1px dashed var(--gray-100); font-size: 0.78rem; color: var(--gray-600);">
                        <div style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
                            <span style="display: inline-flex; align-items: center; gap: 5px; color: #0f766e; font-weight: 700; background: #f0fdfa; padding: 3px 8px; border-radius: 5px; border: 1px solid #ccfbf1;">
                                <i class="fas fa-suitcase-rolling"></i> {{ __('Baggage') }}: {{ $mainBaggageDisplay }}
                            </span>
                            <span style="display: inline-flex; align-items: center; gap: 5px; color: #475569;">
                                <i class="fas fa-couch"></i> {{ $searchParams['class'] ?? 'Economy' }}
                            </span>
                        </div>
                        <button type="button" class="btn-fare-rules-trigger"
                                data-session="{{ $sessionId }}" 
                                data-fare-source="{{ $fareInfo['FareSourceCode'] }}"
                                data-inbound="{{ $inboundCode ?? '' }}"
                                data-airline="{{ $validatingCarrier }}"
                                data-airline-name="{{ $firstSeg['MarketingAirlineName'] ?? $validatingCarrier }}"
                                data-from="{{ $searchParams['from'] ?? '' }}"
                                data-to="{{ $searchParams['to'] ?? '' }}"
                                data-refundable="{{ $itineraryData['AirItineraryFareInfo']['IsRefundable'] ?? '' }}"
                                data-change-allowed="{{ isset($firstFb['PenaltyDetails']['ChangeAllowed']) ? ($firstFb['PenaltyDetails']['ChangeAllowed'] ? 'true' : 'false') : '' }}"
                                data-change-penalty="{{ $firstFb['PenaltyDetails']['ChangePenaltyAmount'] ?? '' }}"
                                data-refund-allowed="{{ isset($firstFb['PenaltyDetails']['RefundAllowed']) ? ($firstFb['PenaltyDetails']['RefundAllowed'] ? 'true' : 'false') : '' }}"
                                data-refund-penalty="{{ $firstFb['PenaltyDetails']['RefundPenaltyAmount'] ?? '' }}"
                                data-baggage="{{ $mainBaggageDisplay }}"
                                data-cabin-baggage="{{ $fbCabin ?? '' }}"
                                data-fare-basis="{{ $firstFb['FareBasisCode'] ?? '' }}"
                                title="{{ __('View ticket cancellation and refund rules') }}"
                                style="background: #f0f9ff; border: 1px solid #bae6fd; color: #0284c7; font-weight: 700; border-radius: 6px; padding: 3px 9px; font-size: 0.75rem; cursor: pointer; display: inline-flex; align-items: center; gap: 5px; transition: all 0.2s;">
                            <i class="fas fa-file-contract text-primary"></i> {{ __('Fare Rules') }}
                        </button>
                    </div>
                </div>

                <div class="fr-price-col">
                    <div class="fr-price">
                        <span class="fr-price-amount">{{ number_format($price, 0) }}</span>
                        <span class="fr-price-currency">{{ $currency }}</span>
                    </div>
                    <span class="fr-price-note">{{ __('per person') }}</span>
                    @php
                        $inboundCode = $fareInfo['FareSourceCodeInbound'] ?? ($fareInfo['fare_source_code_inbound'] ?? ($itin['FareSourceCodeInbound'] ?? ($itin['fare_source_code_inbound'] ?? null)));
                    @endphp
                    <a href="{{ route('flights.booking.form', array_merge($searchParams ?? [], [
                        'fare_source_code' => $fareInfo['FareSourceCode'],
                        'fare_source_code_inbound' => $inboundCode,
                        'session_id' => $sessionId,
                        'fareType' => $fareInfo['FareType'] ?? ($itin['FareType'] ?? 'Private'),
                        'total_amount' => $price,
                        'airline' => $validatingCarrier,
                        'dep_time' => $firstDepTime,
                        'arr_time' => $lastArrTime,
                        'stops' => $maxStops,
                        'duration' => $totalDurationStr,
                        'baggage' => $mainBaggageDisplay,
                        'journeyType' => $isRoundTrip ? 'Return' : 'OneWay',
                        'returnDate' => $retDateVal,
                        'segments' => $allSegmentsData,
                        'refundable' => $itineraryData['AirItineraryFareInfo']['IsRefundable'] ?? '',
                        'change_allowed' => isset($firstFb['PenaltyDetails']['ChangeAllowed']) ? ($firstFb['PenaltyDetails']['ChangeAllowed'] ? 'true' : 'false') : '',
                        'change_penalty' => $firstFb['PenaltyDetails']['ChangePenaltyAmount'] ?? '',
                        'refund_allowed' => isset($firstFb['PenaltyDetails']['RefundAllowed']) ? ($firstFb['PenaltyDetails']['RefundAllowed'] ? 'true' : 'false') : '',
                        'refund_penalty' => $firstFb['PenaltyDetails']['RefundPenaltyAmount'] ?? '',
                        'fare_basis' => is_array($firstFb['FareBasisCode'] ?? '') ? implode('/', array_filter($firstFb['FareBasisCode'])) : ($firstFb['FareBasisCode'] ?? '')
                    ])) }}" class="fe-btn fe-btn-primary fr-select-btn">
                        {{ __('Select') }} <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        @endforeach
    </div>
@endif
