<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckBookingOperationsLock
{
    public const DEFAULT_MESSAGE_AR = 'النظام في وضع الصيانة حالياً، عمليات البحث والحجز والدفع متوقفة مؤقتاً وسنعود للعمل قريباً.';
    public const DEFAULT_MESSAGE_EN = 'The system is currently under maintenance. Search, booking, and payment operations are temporarily paused.';

    /**
     * Check whether the global booking/search/payment operations lock is active.
     */
    public static function isLocked(): bool
    {
        return Setting::get('booking_operations_lock', '0') === '1';
    }

    /**
     * Retrieve the localized maintenance message for locked operations.
     */
    public static function getMessage(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();

        if ($locale === 'ar') {
            $msg = trim((string) Setting::get('booking_operations_lock_message_ar', ''));
            return $msg !== '' ? $msg : self::DEFAULT_MESSAGE_AR;
        }

        $msg = trim((string) Setting::get('booking_operations_lock_message_en', ''));
        return $msg !== '' ? $msg : self::DEFAULT_MESSAGE_EN;
    }

    /**
     * Handle an incoming request.
     * Applies strictly to everyone (no role bypass).
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!self::isLocked()) {
            return $next($request);
        }

        $message = self::getMessage();

        if ($request->expectsJson() || $request->is('api/*') || $request->ajax()) {
            return response()->json([
                'error' => true,
                'code' => 'OPERATIONS_LOCKED',
                'message' => $message,
                'data' => null,
            ], 503);
        }

        return response()->view('errors.operations_locked', [
            'message' => $message,
        ], 503);
    }
}
