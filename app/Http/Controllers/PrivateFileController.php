<?php

namespace App\Http\Controllers;

use App\Models\BankTransfer;
use App\Models\BookingPassenger;
use App\Models\HotelBooking;
use App\Models\Payment;
use App\Models\TicketMessage;
use App\Models\TripBooking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PrivateFileController extends Controller
{
    /**
     * Serve sensitive user/booking documents (passports, receipts, invoices, ticket attachments)
     * with strict authentication, path traversal validation, and per-resource ownership checks.
     */
    public function show(Request $request, string $path)
    {
        $user = $request->user();
        if (!$user) {
            abort(401);
        }

        // Normalize and reject directory traversal
        $cleanPath = ltrim(str_replace('\\', '/', $path), '/');
        if ($cleanPath === '' || str_contains($cleanPath, '..') || str_contains($cleanPath, "\0")) {
            abort(403, __('Invalid file path.'));
        }

        $allowedPrefixes = [
            'passports/',
            'invoices/',
            'bank_transfers/',
            'tickets/attachments/',
            'tickets/',
            'bookings/tickets/',
        ];

        $matchedPrefix = null;
        foreach ($allowedPrefixes as $prefix) {
            if (str_starts_with($cleanPath, $prefix)) {
                $matchedPrefix = $prefix;
                break;
            }
        }

        if (!$matchedPrefix) {
            abort(403, __('Access denied.'));
        }

        if (!$this->isAuthorizedForFile($user, $matchedPrefix, $cleanPath)) {
            abort(403, __('You do not have permission to access this file.'));
        }

        // Prefer private 'local' disk, fallback to legacy 'public' disk for historical files
        return $this->streamPrivateFile($cleanPath);
    }

    /**
     * Serve a sensitive document via a Laravel temporary signed URL (used by Flutter Mobile App PDF viewers).
     * Signature validity is enforced by the 'signed' route middleware.
     */
    public function showSigned(Request $request, string $path)
    {
        if (!$request->hasValidSignature()) {
            abort(403, __('Invalid or expired download link.'));
        }

        $cleanPath = ltrim(str_replace('\\', '/', $path), '/');
        if ($cleanPath === '' || str_contains($cleanPath, '..') || str_contains($cleanPath, "\0")) {
            abort(403, __('Invalid file path.'));
        }

        $allowedPrefixes = [
            'passports/',
            'invoices/',
            'bank_transfers/',
            'tickets/attachments/',
            'tickets/',
            'bookings/tickets/',
        ];

        $allowed = false;
        foreach ($allowedPrefixes as $prefix) {
            if (str_starts_with($cleanPath, $prefix)) {
                $allowed = true;
                break;
            }
        }

        if (!$allowed) {
            abort(403, __('Access denied.'));
        }

        return $this->streamPrivateFile($cleanPath);
    }

    protected function streamPrivateFile(string $cleanPath)
    {
        if (Storage::disk('local')->exists($cleanPath)) {
            return response()->file(Storage::disk('local')->path($cleanPath));
        }

        if (Storage::disk('public')->exists($cleanPath)) {
            return response()->file(Storage::disk('public')->path($cleanPath));
        }

        abort(404);
    }

    protected function isAuthorizedForFile($user, string $prefix, string $path): bool
    {
        if (($user->user_type ?? null) === 'admin' || (method_exists($user, 'isAdmin') && $user->isAdmin())) {
            return true;
        }

        $userId = (int) $user->id;
        $companyId = $user->company_id ?? null;

        switch ($prefix) {
            case 'passports/':
                $pax = BookingPassenger::with(['booking', 'tripBooking', 'hotelBooking'])
                    ->where('passport_image', $path)
                    ->first();
                if (!$pax) return false;
                if ($pax->booking && (int) $pax->booking->user_id === $userId) return true;
                if ($pax->hotelBooking && (int) $pax->hotelBooking->user_id === $userId) return true;
                if ($pax->tripBooking) {
                    if ((int) $pax->tripBooking->user_id === $userId) return true;
                    if ($companyId && (int) $pax->tripBooking->company_id === (int) $companyId) return true;
                }
                return false;

            case 'bank_transfers/':
                return BankTransfer::where('receipt_image', $path)
                    ->where('user_id', $userId)
                    ->exists();

            case 'invoices/':
                if (Payment::where('invoice_path', $path)->where('user_id', $userId)->exists()) {
                    return true;
                }
                if (HotelBooking::where('invoice_path', $path)->where('user_id', $userId)->exists()) {
                    return true;
                }
                if (\App\Models\InsurancePolicy::where('pdf_path', $path)->where('user_id', $userId)->exists()) {
                    return true;
                }
                return false;

            case 'bookings/tickets/':
            case 'tickets/':
                $tripBooking = TripBooking::where('ticket_file_path', $path)->first();
                if (!$tripBooking) return false;
                if ((int) $tripBooking->user_id === $userId) return true;
                if ($companyId && (int) $tripBooking->company_id === (int) $companyId) return true;
                return false;

            case 'tickets/attachments/':
                // Escape SQL LIKE wildcards (%, _, \) and verify exact path membership on a ticket owned by this user
                $escaped = addcslashes($path, '\\%_');
                $candidateMessages = TicketMessage::whereHas('ticket', fn($q) => $q->where('user_id', $userId))
                    ->where('attachments', 'like', '%' . $escaped . '%')
                    ->get(['id', 'attachments']);

                foreach ($candidateMessages as $msg) {
                    $attachments = is_array($msg->attachments)
                        ? $msg->attachments
                        : (json_decode((string) $msg->attachments, true) ?: []);
                    foreach ($attachments as $att) {
                        $attPath = is_array($att) ? ($att['path'] ?? $att['url'] ?? '') : (string) $att;
                        if (ltrim(str_replace('\\', '/', $attPath), '/') === $path) {
                            return true;
                        }
                    }
                }
                return false;
        }

        return false;
    }
}
