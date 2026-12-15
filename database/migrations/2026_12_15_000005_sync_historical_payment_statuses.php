<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sync historical payments.status with their authoritative booking statuses.
     * Previously, successful HyperPay/Tabby/Tamara/Tap verifications updated bookings.status
     * without updating payments.status from 'pending' to 'paid'.
     */
    public function up(): void
    {
        if (!Schema::hasTable('payments')) {
            return;
        }

        $paidBookingStatuses = ['paid', 'confirmed', 'ticketed', 'completed'];
        $failedBookingStatuses = ['cancelled', 'failed', 'expired'];

        $modelMap = [
            'App\\Models\\Booking'      => 'bookings',
            'App\\Models\\HotelBooking' => 'hotel_bookings',
            'App\\Models\\TripBooking'  => 'trip_bookings',
        ];

        foreach ($modelMap as $morphClass => $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            // 1. Bookings that ARE paid/confirmed: mark latest pending payment as 'paid' (if none paid yet) and older pending attempts as 'failed'
            $paidBookingIds = DB::table($tableName)
                ->whereIn('status', $paidBookingStatuses)
                ->pluck('id');

            foreach ($paidBookingIds as $bookingId) {
                $pendingIds = DB::table('payments')
                    ->where('payable_type', $morphClass)
                    ->where('payable_id', $bookingId)
                    ->where('status', 'pending')
                    ->orderByDesc('id')
                    ->pluck('id');

                if ($pendingIds->isEmpty()) {
                    continue;
                }

                $alreadyHasPaid = DB::table('payments')
                    ->where('payable_type', $morphClass)
                    ->where('payable_id', $bookingId)
                    ->where('status', 'paid')
                    ->exists();

                if (!$alreadyHasPaid) {
                    $latestId = $pendingIds->shift();
                    DB::table('payments')
                        ->where('id', $latestId)
                        ->update(['status' => 'paid', 'updated_at' => now()]);
                }

                if ($pendingIds->isNotEmpty()) {
                    DB::table('payments')
                        ->whereIn('id', $pendingIds->all())
                        ->update(['status' => 'failed', 'updated_at' => now()]);
                }
            }

            // 2. Bookings that are cancelled/failed/expired: mark their leftover pending payments as 'failed'
            $failedBookingIds = DB::table($tableName)
                ->whereIn('status', $failedBookingStatuses)
                ->pluck('id');

            if ($failedBookingIds->isNotEmpty()) {
                DB::table('payments')
                    ->where('payable_type', $morphClass)
                    ->whereIn('payable_id', $failedBookingIds->all())
                    ->where('status', 'pending')
                    ->update(['status' => 'failed', 'updated_at' => now()]);
            }
        }

        // 3. Also handle legacy TripBooking payments linked only via trip_booking_id (without payable_type)
        if (Schema::hasTable('trip_bookings')) {
            $paidTripIds = DB::table('trip_bookings')
                ->whereIn('status', $paidBookingStatuses)
                ->pluck('id');

            foreach ($paidTripIds as $tripBookingId) {
                $pendingIds = DB::table('payments')
                    ->whereNull('payable_type')
                    ->where('trip_booking_id', $tripBookingId)
                    ->where('status', 'pending')
                    ->orderByDesc('id')
                    ->pluck('id');

                if ($pendingIds->isNotEmpty()) {
                    $latestId = $pendingIds->shift();
                    DB::table('payments')
                        ->where('id', $latestId)
                        ->update([
                            'payable_type' => 'App\\Models\\TripBooking',
                            'payable_id' => $tripBookingId,
                            'status' => 'paid',
                            'updated_at' => now(),
                        ]);

                    if ($pendingIds->isNotEmpty()) {
                        DB::table('payments')
                            ->whereIn('id', $pendingIds->all())
                            ->update(['status' => 'failed', 'updated_at' => now()]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        // Data backfill migration — intentionally non-destructive on rollback.
    }
};
