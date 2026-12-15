<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\HotelBooking;
use App\Models\Notification;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SendBookingRemindersCommand extends Command
{
    protected $signature = 'bookings:send-reminders {--dry-run : Preview reminders without dispatching}';

    protected $description = 'Send 24-hour pre-departure and hotel check-in reminders to customers';

    public function handle(NotificationService $notificationService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $tomorrow = Carbon::tomorrow()->toDateString();

        $flightCount = 0;
        $hotelCount = 0;

        // 1. Flight bookings departing tomorrow
        $flights = Booking::with(['user', 'flightBooking'])
            ->where('status', 'confirmed')
            ->whereHas('flightBooking', function ($q) use ($tomorrow) {
                $q->whereDate('departure_date', $tomorrow);
            })
            ->get();

        foreach ($flights as $booking) {
            if (!$booking->user) {
                continue;
            }

            $cacheKey = "booking_reminder_flight_{$booking->id}_{$tomorrow}";
            if (Cache::has($cacheKey)) {
                continue;
            }

            $flightCount++;
            if ($dryRun) {
                $this->line("[DRY-RUN] Flight #{$booking->id} -> User #{$booking->user->id} (Departs {$tomorrow})");
                continue;
            }

            $notificationService->sendToUser(
                $booking->user,
                Notification::TYPE_BOOKING_REMINDER,
                __('تذكير برحلتك غداً'),
                __('نتمنى لك رحلة سعيدة! موعد إقلاع رحلتك رقم #:ref غداً (:date). يرجى التأكد من جواز السفر والوصول مبكراً للمطار.', [
                    'ref'  => $booking->pnr_code ?: ($booking->booking_reference ?: $booking->id),
                    'date' => $tomorrow,
                ]),
                ['booking_id' => $booking->id, 'type' => 'flight']
            );

            Cache::put($cacheKey, true, now()->addHours(48));
        }

        // 2. Hotel bookings checking in tomorrow
        $hotels = HotelBooking::with('user')
            ->where('status', 'confirmed')
            ->whereDate('check_in', $tomorrow)
            ->get();

        foreach ($hotels as $booking) {
            if (!$booking->user) {
                continue;
            }

            $cacheKey = "booking_reminder_hotel_{$booking->id}_{$tomorrow}";
            if (Cache::has($cacheKey)) {
                continue;
            }

            $hotelCount++;
            if ($dryRun) {
                $this->line("[DRY-RUN] Hotel #{$booking->id} -> User #{$booking->user->id} (Check-in {$tomorrow})");
                continue;
            }

            $notificationService->sendToUser(
                $booking->user,
                Notification::TYPE_BOOKING_REMINDER,
                __('تذكير بموعد تسجيل الوصول غداً'),
                __('نذكّرك بأن موعد تسجيل الوصول في :hotel (رقم المرجع: :ref) هو غداً (:date). نتمنى لك إقامة ممتعة!', [
                    'hotel' => $booking->hotel_name ?: __('الفندق'),
                    'ref'   => $booking->reference_num ?: $booking->id,
                    'date'  => $tomorrow,
                ]),
                ['booking_id' => $booking->id, 'type' => 'hotel']
            );

            Cache::put($cacheKey, true, now()->addHours(48));
        }

        $prefix = $dryRun ? '[DRY-RUN] ' : '';
        $this->info("{$prefix}Booking reminders processed: {$flightCount} flight(s), {$hotelCount} hotel(s).");

        return self::SUCCESS;
    }
}
