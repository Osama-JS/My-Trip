<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\FlightApiLog;
use App\Models\HotelApiLog;
use App\Models\HotelBooking;
use App\Services\TraveloproService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use ZipArchive;

class ExportTraveloproCertificationLogs extends Command
{
    protected $signature = 'travelopro:export-certification-logs
                            {--flight-ref=* : Specific Flight booking reference(s) (UniqueID) or local Booking ID(s)}
                            {--hotel-ref=* : Specific Hotel booking reference(s) or local HotelBooking ID(s)}
                            {--days=30 : Number of past days to search for recent test bookings when refs are not specified}
                            {--output= : Custom output directory path}
                            {--zip : Also create a ready-to-send ZIP archive}';

    protected $description = 'Export complete Travelopro Flight (Non-LCC & LCC) and Hotel API request/response logs for certification.';

    public function handle(): int
    {
        $timestamp = now()->format('Ymd_His');
        $baseDir = $this->option('output')
            ?: storage_path("app/certification_logs/flyvio_certification_{$timestamp}");

        File::ensureDirectoryExists($baseDir . DIRECTORY_SEPARATOR . 'Flights');
        File::ensureDirectoryExists($baseDir . DIRECTORY_SEPARATOR . 'Hotels');

        $manifest = [
            'platform'     => 'FlyVio (https://flyvio.net)',
            'generated_at' => now()->toIso8601String(),
            'notes'        => [
                'Flights: fareSourceCode obtained from the Revalidate API response is passed to fare_rules, extra_services, and booking.',
                'Flights: Ticket Order API (ticket_order) is included ONLY for applicable Non-LCC flight bookings; LCC / WebFare bookings skip ticket_order.',
                'Hotels: Room Rate Rules API (get_rate_rules) is called after get_room_rates and prior to hotel_book.',
                'Sensitive user_password fields are masked as ***.',
            ],
            'flights'      => [],
            'hotels'       => [],
        ];

        $this->info('Exporting Flight API Certification Logs...');
        $manifest['flights'] = $this->exportFlightLogs($baseDir . DIRECTORY_SEPARATOR . 'Flights');

        $this->info('Exporting Hotel API Certification Logs...');
        $manifest['hotels'] = $this->exportHotelLogs($baseDir . DIRECTORY_SEPARATOR . 'Hotels');

        File::put(
            $baseDir . DIRECTORY_SEPARATOR . 'MANIFEST.json',
            json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );

        $this->newLine();
        $this->info("Certification logs exported successfully to:");
        $this->line("  {$baseDir}");

        if ($this->option('zip')) {
            $zipPath = $baseDir . '.zip';
            if ($this->createZip($baseDir, $zipPath)) {
                $this->info("ZIP archive created: {$zipPath}");
            } else {
                $this->warn('ZipArchive PHP extension not available; please zip the output folder manually.');
            }
        }

        return self::SUCCESS;
    }

    protected function exportFlightLogs(string $flightsDir): array
    {
        $days = max(1, (int) $this->option('days'));
        $refs = (array) $this->option('flight-ref');
        $travelopro = app(TraveloproService::class);
        $summary = [];

        $bookings = collect();
        if (!empty($refs)) {
            foreach ($refs as $ref) {
                $b = Booking::with('flightBooking')
                    ->where('booking_reference', $ref)
                    ->orWhere('id', is_numeric($ref) ? (int) $ref : -1)
                    ->first();
                if ($b) {
                    $bookings->push($b);
                } else {
                    $this->warn("Flight booking not found for ref/id: {$ref}");
                }
            }
        } else {
            // Auto-select latest Non-LCC and latest LCC bookings from recent history
            $recent = Booking::with('flightBooking')
                ->whereHas('flightBooking')
                ->where('created_at', '>=', now()->subDays($days))
                ->latest('id')
                ->limit(50)
                ->get();

            $nonLcc = $recent->first(fn ($b) => !$travelopro->isLccBooking($b));
            $lcc    = $recent->first(fn ($b) => $travelopro->isLccBooking($b));

            if ($nonLcc) {
                $bookings->push($nonLcc);
            }
            if ($lcc && (!$nonLcc || $lcc->id !== $nonLcc->id)) {
                $bookings->push($lcc);
            }
        }

        if ($bookings->isEmpty()) {
            $this->warn('No matching flight bookings found. Exporting latest raw FlightApiLog entries as fallback...');
            $latestLogs = FlightApiLog::where('created_at', '>=', now()->subDays($days))
                ->orderBy('id', 'asc')
                ->limit(50)
                ->get();

            if ($latestLogs->isNotEmpty()) {
                $fallbackDir = $flightsDir . DIRECTORY_SEPARATOR . 'Recent_Flight_Logs';
                File::ensureDirectoryExists($fallbackDir);
                $step = 1;
                foreach ($latestLogs as $log) {
                    $this->writeLogPair($fallbackDir, $step++, $log);
                }
                $summary[] = [
                    'folder' => 'Recent_Flight_Logs',
                    'count'  => $latestLogs->count(),
                ];
            }
            return $summary;
        }

        foreach ($bookings as $booking) {
            $isLcc = $travelopro->isLccBooking($booking);
            $typeLabel = $isLcc ? 'LCC' : 'Non_LCC';
            $safeRef = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($booking->booking_reference ?: "ID_{$booking->id}"));
            $folderName = "{$typeLabel}_Booking_{$safeRef}";
            $targetDir = $flightsDir . DIRECTORY_SEPARATOR . $folderName;
            File::ensureDirectoryExists($targetDir);

            // Gather session_id from booking or createBooking log
            $sessionId = $booking->supplier_session_id;
            $bookLog = FlightApiLog::where('action', 'createBooking')
                ->where(function ($q) use ($booking) {
                    $q->where('booking_id', $booking->id);
                    if (!empty($booking->booking_reference)) {
                        $q->orWhere('response_payload', 'like', '%' . $booking->booking_reference . '%');
                    }
                })
                ->latest('id')
                ->first();

            if ($bookLog) {
                $req = $this->decodePayload($bookLog->request_payload);
                $sessionId = $req['flightBookingInfo']['flight_session_id'] ?? $sessionId;
                $bookedFareSourceCode = $req['flightBookingInfo']['fare_source_code'] ?? ($req['fare_source_code'] ?? null);
            } else {
                $bookedFareSourceCode = null;
            }

            // Collect all logs belonging to this session and/or booking
            $logs = FlightApiLog::query()
                ->where(function ($q) use ($booking, $sessionId) {
                    $q->where('booking_id', $booking->id);
                    if (!empty($booking->booking_reference)) {
                        $q->orWhere('request_payload', 'like', '%' . $booking->booking_reference . '%')
                          ->orWhere('response_payload', 'like', '%' . $booking->booking_reference . '%');
                    }
                    if (!empty($sessionId) && $sessionId !== 'N/A') {
                        $q->orWhere('request_payload', 'like', '%' . $sessionId . '%')
                          ->orWhere('response_payload', 'like', '%' . $sessionId . '%');
                    }
                })
                ->orderBy('id', 'asc')
                ->get();

            // Select the exact matching API chain for this booking (matching the booked revalidated fareSourceCode!)
            $selectedLogs = $this->selectMatchedFlightChain($logs, $bookLog, $bookedFareSourceCode, $isLcc, $folderName);

            $step = 1;
            $exportedActions = [];
            foreach ($selectedLogs as $log) {
                $this->writeLogPair($targetDir, $step++, $log);
                $exportedActions[] = [
                    'action'      => $log->action,
                    'endpoint'    => $log->endpoint,
                    'status_code' => $log->status_code,
                    'timestamp'   => optional($log->created_at)->toIso8601String(),
                ];
            }

            $this->line("  Exported {$folderName} ({$typeLabel}): " . count($exportedActions) . ' API step(s).');
            $summary[] = [
                'folder'            => $folderName,
                'booking_id'        => $booking->id,
                'booking_reference' => $booking->booking_reference,
                'carrier_type'      => $typeLabel,
                'session_id'        => $sessionId,
                'steps'             => $exportedActions,
            ];
        }

        return $summary;
    }

    protected function exportHotelLogs(string $hotelsDir): array
    {
        $days = max(1, (int) $this->option('days'));
        $refs = (array) $this->option('hotel-ref');
        $summary = [];

        $hotelBookings = collect();
        if (!empty($refs)) {
            foreach ($refs as $ref) {
                $hb = HotelBooking::where('reference_num', $ref)
                    ->orWhere('supplier_confirmation_num', $ref)
                    ->orWhere('id', is_numeric($ref) ? (int) $ref : -1)
                    ->first();
                if ($hb) {
                    $hotelBookings->push($hb);
                } else {
                    $this->warn("Hotel booking not found for ref/id: {$ref}");
                }
            }
        } else {
            $latestHotel = HotelBooking::where('created_at', '>=', now()->subDays($days))
                ->latest('id')
                ->first();
            if ($latestHotel) {
                $hotelBookings->push($latestHotel);
            }
        }

        // Also fallback to the latest Hotel Booking API log if no local HotelBooking record exists
        if ($hotelBookings->isEmpty()) {
            $latestBookLog = HotelApiLog::where('action', 'Hotel Booking')
                ->where('created_at', '>=', now()->subDays($days))
                ->latest('id')
                ->first();

            if ($latestBookLog) {
                $req = $this->decodePayload($latestBookLog->request_payload);
                $res = $this->decodePayload($latestBookLog->response_payload);
                $sessionId = $req['sessionId'] ?? null;
                $refNum = $res['referenceNum'] ?? ($res['supplierConfirmationNum'] ?? "Log_{$latestBookLog->id}");
                $summary[] = $this->exportHotelSession($hotelsDir, (string) $refNum, $sessionId, null);
                return $summary;
            }

            $this->warn('No recent Hotel bookings or Hotel Booking API logs found.');
            return $summary;
        }

        foreach ($hotelBookings as $hb) {
            $refNum = $hb->reference_num ?: ($hb->supplier_confirmation_num ?: "ID_{$hb->id}");
            $sessionId = $hb->session_id ?? null;

            if (empty($sessionId)) {
                $bookLog = HotelApiLog::where('action', 'Hotel Booking')
                    ->where(function ($q) use ($hb) {
                        $q->where('booking_id', $hb->id);
                        if (!empty($hb->reference_num)) {
                            $q->orWhere('response_payload', 'like', '%' . $hb->reference_num . '%');
                        }
                        if (!empty($hb->supplier_confirmation_num)) {
                            $q->orWhere('response_payload', 'like', '%' . $hb->supplier_confirmation_num . '%');
                        }
                    })
                    ->latest('id')
                    ->first();

                if ($bookLog) {
                    $req = $this->decodePayload($bookLog->request_payload);
                    $sessionId = $req['sessionId'] ?? null;
                }
            }

            $summary[] = $this->exportHotelSession($hotelsDir, (string) $refNum, $sessionId, $hb);
        }

        return $summary;
    }

    protected function exportHotelSession(string $hotelsDir, string $refNum, ?string $sessionId, ?HotelBooking $hb): array
    {
        $safeRef = preg_replace('/[^A-Za-z0-9_\-]/', '_', $refNum);
        $folderName = "Hotel_Booking_{$safeRef}";
        $targetDir = $hotelsDir . DIRECTORY_SEPARATOR . $folderName;
        File::ensureDirectoryExists($targetDir);

        $logs = HotelApiLog::query()
            ->where(function ($q) use ($hb, $sessionId, $refNum) {
                if ($hb) {
                    $q->where('booking_id', $hb->id);
                    if (!empty($hb->reference_num)) {
                        $q->orWhere('request_payload', 'like', '%' . $hb->reference_num . '%')
                          ->orWhere('response_payload', 'like', '%' . $hb->reference_num . '%');
                    }
                    if (!empty($hb->supplier_confirmation_num)) {
                        $q->orWhere('request_payload', 'like', '%' . $hb->supplier_confirmation_num . '%')
                          ->orWhere('response_payload', 'like', '%' . $hb->supplier_confirmation_num . '%');
                    }
                } elseif (!empty($refNum)) {
                    $q->where('response_payload', 'like', '%' . $refNum . '%');
                }
                if (!empty($sessionId)) {
                    $q->orWhere('request_payload', 'like', '%' . $sessionId . '%')
                      ->orWhere('response_payload', 'like', '%' . $sessionId . '%');
                }
            })
            ->orderBy('id', 'asc')
            ->get();

        $selectedLogs = $this->selectMatchedHotelChain($logs, $folderName);

        $step = 1;
        $exportedActions = [];
        foreach ($selectedLogs as $log) {
            $this->writeLogPair($targetDir, $step++, $log);
            $exportedActions[] = [
                'action'      => $log->action,
                'endpoint'    => $log->endpoint,
                'status_code' => $log->status_code,
                'timestamp'   => optional($log->created_at)->toIso8601String(),
            ];
        }

        $this->line("  Exported {$folderName}: " . count($exportedActions) . ' API step(s).');

        return [
            'folder'        => $folderName,
            'reference_num' => $refNum,
            'session_id'    => $sessionId,
            'steps'         => $exportedActions,
        ];
    }

    /**
     * Select the exact ordered Flight API chain whose validateFare response FareSourceCode
     * matches fareRules, extraServices, and createBooking.
     */
    protected function selectMatchedFlightChain($logs, $bookLog, ?string $bookedFareSourceCode, bool $isLcc, string $folderName): array
    {
        $byAction = [];
        foreach ($logs as $log) {
            if ($isLcc && in_array($log->action, ['orderTicket', 'ticket_order'], true)) {
                $this->warn("  [{$folderName}] Skipped legacy Ticket Order log #{$log->id} (LCC booking).");
                continue;
            }
            $key = strtolower((string) $log->action);
            $byAction[$key][] = $log;
        }

        $selected = [];

        // 1. search (first search in session)
        if (!empty($byAction['search'])) {
            $selected[] = $byAction['search'][0];
        }

        // 2. validateFare (exact match where response returned $bookedFareSourceCode)
        $matchedValidate = null;
        if (!empty($byAction['validatefare'])) {
            if (!empty($bookedFareSourceCode)) {
                foreach (array_reverse($byAction['validatefare']) as $vLog) {
                    $res = $this->decodePayload($vLog->response_payload);
                    $revalItin = $res['AirRevalidateResponse']['AirRevalidateResult']['FareItineraries']['FareItinerary']
                        ?? ($res['AirRevalidateResponse']['AirRevalidateResult']['FareItineraries'][0]['FareItinerary']
                        ?? ($res['AirRevalidateResponse']['AirRevalidateResult']['FareItineraries'][0] ?? null));
                    $outCode = $revalItin['AirItineraryFareInfo']['FareSourceCode'] ?? null;
                    if ($outCode === $bookedFareSourceCode) {
                        $matchedValidate = $vLog;
                        break;
                    }
                }
            }
            if (!$matchedValidate) {
                $matchedValidate = end($byAction['validatefare']);
            }
            if ($matchedValidate) {
                $selected[] = $matchedValidate;
            }
        }

        // 3. fareRules (exact match where request used $bookedFareSourceCode)
        if (!empty($byAction['farerules'])) {
            $matchedRules = null;
            if (!empty($bookedFareSourceCode)) {
                foreach (array_reverse($byAction['farerules']) as $rLog) {
                    $req = $this->decodePayload($rLog->request_payload);
                    if (($req['fare_source_code'] ?? null) === $bookedFareSourceCode) {
                        $matchedRules = $rLog;
                        break;
                    }
                }
            }
            $selected[] = $matchedRules ?: end($byAction['farerules']);
        }

        // 4. extraServices (exact match where request used $bookedFareSourceCode)
        if (!empty($byAction['extraservices'])) {
            $matchedExtra = null;
            if (!empty($bookedFareSourceCode)) {
                foreach (array_reverse($byAction['extraservices']) as $eLog) {
                    $req = $this->decodePayload($eLog->request_payload);
                    if (($req['fare_source_code'] ?? null) === $bookedFareSourceCode) {
                        $matchedExtra = $eLog;
                        break;
                    }
                }
            }
            $selected[] = $matchedExtra ?: end($byAction['extraservices']);
        }

        // 5. createBooking
        if ($bookLog) {
            $selected[] = $bookLog;
        } elseif (!empty($byAction['createbooking'])) {
            $selected[] = end($byAction['createbooking']);
        }

        // 6. orderTicket (ONLY for Non-LCC)
        if (!$isLcc) {
            $ticketLogs = $byAction['orderticket'] ?? ($byAction['ticket_order'] ?? []);
            if (!empty($ticketLogs)) {
                $selected[] = end($ticketLogs);
            }
        }

        // 7. getTripDetails
        if (!empty($byAction['gettripdetails'])) {
            $selected[] = end($byAction['gettripdetails']);
        }

        return $selected;
    }

    /**
     * Select the exact ordered Hotel API chain including mandatory Check Room Rates (get_rate_rules).
     */
    protected function selectMatchedHotelChain($logs, string $folderName): array
    {
        $byAction = [];
        foreach ($logs as $log) {
            $key = strtolower((string) $log->action);
            $byAction[$key][] = $log;
        }

        $bookLog = !empty($byAction['hotel booking']) ? end($byAction['hotel booking']) : null;
        $bookedRateBasisId = null;
        if ($bookLog) {
            $req = $this->decodePayload($bookLog->request_payload);
            $bookedRateBasisId = $req['rateBasisId'] ?? null;
        }

        $selected = [];

        // 1. Hotel Search
        if (!empty($byAction['hotel search'])) {
            $selected[] = $byAction['hotel search'][0];
        }

        // 2. Get Hotel Content
        if (!empty($byAction['get hotel content'])) {
            $selected[] = end($byAction['get hotel content']);
        }

        // 3. Get Room Rates
        if (!empty($byAction['get room rates'])) {
            $selected[] = end($byAction['get room rates']);
        }

        // 4. Check Room Rates (get_rate_rules — MANDATORY before hotel_book!)
        if (!empty($byAction['check room rates'])) {
            $matchedRule = null;
            if (!empty($bookedRateBasisId)) {
                foreach (array_reverse($byAction['check room rates']) as $cLog) {
                    $req = $this->decodePayload($cLog->request_payload);
                    if (($req['rateBasisId'] ?? null) === $bookedRateBasisId) {
                        $matchedRule = $cLog;
                        break;
                    }
                }
            }
            $selected[] = $matchedRule ?: end($byAction['check room rates']);
        } else {
            $this->warn("  [{$folderName}] WARNING: No 'Check Room Rates' (get_rate_rules) log found before Hotel Booking!");
        }

        // 5. Hotel Booking
        if ($bookLog) {
            $selected[] = $bookLog;
        }

        // 6. Get Booking Details (if logged)
        foreach (['get booking details', 'booking details'] as $k) {
            if (!empty($byAction[$k])) {
                $selected[] = end($byAction[$k]);
                break;
            }
        }

        return $selected;
    }

    protected function writeLogPair(string $dir, int $step, $log): void
    {
        $prefix = str_pad((string) $step, 2, '0', STR_PAD_LEFT);
        $slug = strtolower(preg_replace('/[^A-Za-z0-9]+/', '_', (string) $log->action));
        $slug = trim($slug, '_');

        $req = $this->maskSecrets($this->decodePayload($log->request_payload));
        $res = $this->decodePayload($log->response_payload);

        $meta = [
            'step'           => $step,
            'action'         => $log->action,
            'method'         => $log->method,
            'endpoint'       => $log->endpoint,
            'http_status'    => $log->status_code,
            'execution_time' => $log->execution_time,
            'timestamp'      => optional($log->created_at)->toIso8601String(),
        ];

        $reqWrapper = [
            '_meta'   => $meta,
            'request' => $req,
        ];

        $resWrapper = [
            '_meta'    => $meta,
            'response' => $res,
        ];

        File::put(
            $dir . DIRECTORY_SEPARATOR . "{$prefix}_{$slug}_request.json",
            json_encode($reqWrapper, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
        File::put(
            $dir . DIRECTORY_SEPARATOR . "{$prefix}_{$slug}_response.json",
            json_encode($resWrapper, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
    }

    protected function decodePayload($payload)
    {
        if (is_string($payload)) {
            $decoded = json_decode($payload, true);
            return json_last_error() === JSON_ERROR_NONE ? $decoded : $payload;
        }
        return $payload;
    }

    protected function maskSecrets($data)
    {
        if (!is_array($data)) {
            return $data;
        }
        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), ['user_password', 'password'], true)) {
                $data[$key] = '***';
            } elseif (is_array($value)) {
                $data[$key] = $this->maskSecrets($value);
            }
        }
        return $data;
    }

    protected function createZip(string $sourceDir, string $zipPath): bool
    {
        if (!class_exists(ZipArchive::class)) {
            return false;
        }
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return false;
        }

        $files = File::allFiles($sourceDir);
        foreach ($files as $file) {
            $relativePath = str_replace($sourceDir . DIRECTORY_SEPARATOR, '', $file->getPathname());
            $zip->addFile($file->getPathname(), str_replace('\\', '/', $relativePath));
        }

        $zip->close();
        return true;
    }
}
