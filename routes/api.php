<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AppSettingController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\FlightController;
use App\Http\Controllers\Api\HotelController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Discovery Routes
Route::prefix('v1')->group(function () {
    Route::get('/home', [\App\Http\Controllers\Api\V1\HomeController::class, 'index']);
    Route::get('/countries', [\App\Http\Controllers\Api\V1\DiscoveryController::class, 'getCountries']);
    Route::get('/cities', [\App\Http\Controllers\Api\V1\DiscoveryController::class, 'getCities']);
    Route::get('/banners', [\App\Http\Controllers\Api\V1\DiscoveryController::class, 'getBanners']);
    Route::get('/locations', [\App\Http\Controllers\Api\V1\DiscoveryController::class, 'getLocations']);
    Route::get('/faqs', [\App\Http\Controllers\Api\V1\DiscoveryController::class, 'getFaqs']);
    Route::get('/categories', [\App\Http\Controllers\Api\V1\DiscoveryController::class, 'getCategories']);
    Route::get('/settings', [\App\Http\Controllers\Api\V1\DiscoveryController::class, 'getContactSettings']);

    // Trips
    Route::get('/trips/featured', [\App\Http\Controllers\Api\V1\TripController::class, 'featured']);
    Route::get('/trips', [\App\Http\Controllers\Api\V1\TripController::class, 'index']);
    Route::get('/trips/{id}', [\App\Http\Controllers\Api\V1\TripController::class, 'show']);
    Route::post('/trips/book', [\App\Http\Controllers\Api\V1\TripController::class, 'book'])->middleware(['auth:sanctum', 'operations.lock', 'throttle:payment-action']);

    // My Bookings & Favorites
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/my-bookings', [\App\Http\Controllers\Api\V1\TripController::class, 'myBookings']);
        Route::get('/bookings/{id}', [\App\Http\Controllers\Api\V1\TripController::class, 'bookingDetails']);
        Route::get('/bookings/{id}/invoice', [\App\Http\Controllers\Api\V1\TripController::class, 'downloadInvoice'])->middleware('throttle:pdf-export');
        Route::get('/bookings/{id}/ticket', [\App\Http\Controllers\Api\V1\TripController::class, 'downloadTicket'])->middleware('throttle:pdf-export');
        Route::post('/bookings/{id}/cancel', [\App\Http\Controllers\Api\V1\TripController::class, 'cancelPendingBooking']);
        Route::get('/favorites', [\App\Http\Controllers\Api\V1\TripController::class, 'getFavorites']);
        Route::post('/trips/{id}/favorite', [\App\Http\Controllers\Api\V1\TripController::class, 'toggleFavorite']);

        // Notifications
        Route::get('/notifications', [\App\Http\Controllers\Api\NotificationController::class, 'index']);
        Route::get('/notifications/unread-count', [\App\Http\Controllers\Api\NotificationController::class, 'unreadCount']);
        Route::post('/notifications/{id}/read', [\App\Http\Controllers\Api\NotificationController::class, 'markAsRead']);
        Route::post('/notifications/read-all', [\App\Http\Controllers\Api\NotificationController::class, 'markAllAsRead']);
        Route::delete('/notifications/{id}', [\App\Http\Controllers\Api\NotificationController::class, 'destroy']);
    });
});

// Public Routes with Rate Limiting for Security
Route::get('/app-settings', [AppSettingController::class, 'index']);

Route::middleware('throttle:otp-request')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/resend-otp', [AuthController::class, 'resendOtp']);
    Route::post('/phone/request-otp', [AuthController::class, 'requestPhoneOtp']);
});

Route::middleware('throttle:otp-verify')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
    Route::post('/phone/verify-otp', [AuthController::class, 'verifyPhoneOtp']);
});

// Automize / Meta Webhook
Route::get('/webhooks/whatsapp', [\App\Http\Controllers\Api\WebhookController::class, 'verifyAutomize'])->middleware('throttle:webhook');
Route::post('/webhooks/whatsapp', [\App\Http\Controllers\Api\WebhookController::class, 'handleAutomize'])->middleware('throttle:webhook');

// Signed Payment Gateway Webhooks (server-to-server fallback when customer closes browser early)
Route::post('/webhooks/tamara', [\App\Http\Controllers\Api\PaymentWebhookController::class, 'handleTamara'])->middleware('throttle:webhook')->name('webhooks.tamara');
Route::post('/webhooks/tabby', [\App\Http\Controllers\Api\PaymentWebhookController::class, 'handleTabby'])->middleware('throttle:webhook')->name('webhooks.tabby');

Route::get('/payment/callback', [PaymentController::class, 'handleCallback'])->name('payment.callback');

// Flight Routes (Rate Limited & Operations Lock)
Route::middleware(['operations.lock', 'throttle:supplier-search'])->group(function () {
    Route::post('/flights/search', [FlightController::class, 'search']);
    Route::post('/flights/validate-fare', [FlightController::class, 'validateFare']);
    // Available without auth — needed on the booking form before session is established
    Route::post('/flights/extra-services', [FlightController::class, 'getExtraServices'])->name('api.flights.extra-services');
    Route::post('/flights/fare-rules', [FlightController::class, 'getFareRules'])->name('api.flights.fare-rules');
});
Route::get('/flights/airports', [FlightController::class, 'getAirports']);
Route::get('/flights/airlines', [FlightController::class, 'getAirlines']);

// Hotel Routes (Rate Limited & Operations Lock)
Route::middleware(['operations.lock', 'throttle:supplier-search'])->group(function () {
    Route::post('/hotels/search', [HotelController::class, 'search']);
    Route::post('/hotels/next-page', [HotelController::class, 'nextToken']);
    Route::post('/hotels/filter', [HotelController::class, 'filter']);
    Route::post('/hotels/content', [HotelController::class, 'getHotelContent']);
    Route::post('/hotels/room-rates', [HotelController::class, 'roomRates']);
    Route::post('/hotels/check-rates', [HotelController::class, 'checkRates']);
});
Route::get('/hotels/cities', [HotelController::class, 'getCities']);
Route::get('/hotels/languages', [HotelController::class, 'getLanguages']);

Route::get('/payment/methods', [PaymentController::class, 'methods']);

// Protected Routes
Route::middleware('auth:sanctum')->group(function () {
    // Flight Booking Routes (Now Protected & Rate-Limited; cancel remains open per policy)
    Route::post('/flights/book', [FlightController::class, 'book'])->middleware(['operations.lock', 'throttle:payment-action']);
    Route::post('/flights/order-ticket', [FlightController::class, 'orderTicket'])->middleware(['operations.lock', 'throttle:payment-action']);
    Route::post('/flights/trip-details', [FlightController::class, 'getTripDetails']);
    Route::post('/flights/cancel', [FlightController::class, 'cancelBooking'])->middleware('throttle:payment-action')->name('api.flights.cancel');
    Route::post('/flights/post-ticket-status', [FlightController::class, 'getPostTicketStatus'])->name('api.flights.post-ticket-status');

    // Hotel Booking Routes (Protected & Rate-Limited; cancel remains open per policy)
    Route::post('/hotels/book', [HotelController::class, 'book'])->middleware(['operations.lock', 'throttle:payment-action']);
    Route::post('/hotels/cancel', [HotelController::class, 'cancel'])->middleware('throttle:payment-action');
    Route::post('/hotels/booking-details', [HotelController::class, 'getBookingDetails']);

    Route::get('/check-token', [AuthController::class, 'checkToken']);
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::post('/profile/update', [AuthController::class, 'updateProfile']);
    Route::post('/profile/complete', [AuthController::class, 'completeProfile']); // Complete Guest Profile
    Route::post('/profile/change-password', [AuthController::class, 'changePassword']);
    Route::post('/update-fcm-token', [AuthController::class, 'updateFcmToken']);

    // Payment Routes (initiate locked during maintenance; verify stays open for in-flight payments)
    Route::prefix('payment')->middleware('throttle:payment-action')->group(function () {
        Route::post('/initiate', [PaymentController::class, 'initiate'])->middleware('operations.lock');
        Route::post('/verify', [PaymentController::class, 'verify']);
    });

    // User Bookings (Unified)
    Route::get('/user/bookings', [App\Http\Controllers\Api\UserBookingController::class, 'index']); // Flights
    Route::get('/user/bookings/{id}', [App\Http\Controllers\Api\UserBookingController::class, 'show']);
    Route::get('/user/bookings/flights/{id}/cancel-quote', [App\Http\Controllers\Api\UserBookingController::class, 'cancelFlightQuote']);
    Route::get('/user/bookings/{id}/cancel-quote', [App\Http\Controllers\Api\UserBookingController::class, 'cancelFlightQuote']);
    Route::post('/user/bookings/flights/{id}/cancel', [App\Http\Controllers\Api\UserBookingController::class, 'cancelFlight']);
    Route::post('/user/bookings/{id}/cancel', [App\Http\Controllers\Api\UserBookingController::class, 'cancelFlight']);

    Route::get('/user/hotel-bookings', [App\Http\Controllers\Api\UserBookingController::class, 'hotelBookings']);
    Route::get('/user/hotel-bookings/{id}', [App\Http\Controllers\Api\UserBookingController::class, 'hotelBookingDetails']);
    Route::get('/user/hotel-bookings/{id}/voucher', [App\Http\Controllers\Api\UserBookingController::class, 'downloadHotelVoucher'])->middleware('throttle:pdf-export');
    Route::get('/user/hotel-bookings/{id}/insurance-certificate', [App\Http\Controllers\Api\UserBookingController::class, 'downloadHotelInsuranceCertificate'])->middleware('throttle:pdf-export');

    Route::get('/user/trip-bookings', [App\Http\Controllers\Api\UserBookingController::class, 'tripBookings']);
    Route::get('/user/trip-bookings/{id}', [App\Http\Controllers\Api\UserBookingController::class, 'tripBookingDetails']);
    Route::get('/user/trip-bookings/{id}/insurance-certificate', [App\Http\Controllers\Api\UserBookingController::class, 'downloadTripInsuranceCertificate'])->middleware('throttle:pdf-export');

    Route::get('/user/bookings/{id}/invoice', [App\Http\Controllers\Api\UserBookingController::class, 'downloadFlightInvoice'])->middleware('throttle:pdf-export');
    Route::post('/user/bookings/{id}/send-email', [App\Http\Controllers\Api\UserBookingController::class, 'sendFlightBookingEmail'])->middleware('throttle:pdf-export');
    Route::get('/user/bookings/{id}/insurance-certificate', [App\Http\Controllers\Api\UserBookingController::class, 'downloadFlightInsuranceCertificate'])->middleware('throttle:pdf-export');

    Route::post('/payment/wallet/pay', [PaymentController::class, 'payWithWallet'])->middleware(['operations.lock', 'throttle:payment-action']);

    // Wallet Routes
    Route::get('/user/wallet', [App\Http\Controllers\Api\WalletController::class, 'getWallet']);
    Route::get('/user/wallet/transactions', [App\Http\Controllers\Api\WalletController::class, 'getTransactions']);
    Route::get('/user/wallet/statement', [App\Http\Controllers\Api\WalletController::class, 'getStatement']);
    Route::get('/user/wallet/statement/pdf', [App\Http\Controllers\Api\WalletController::class, 'downloadStatementPdf'])->middleware('throttle:pdf-export');
    Route::post('/user/wallet/topup/initiate', [App\Http\Controllers\Api\WalletController::class, 'initiateTopUp'])->middleware(['operations.lock', 'throttle:payment-action']);
    Route::post('/user/wallet/topup/verify', [App\Http\Controllers\Api\WalletController::class, 'verifyTopUp'])->middleware('throttle:payment-action');

    // Support Routes
    Route::get('/user/tickets', [App\Http\Controllers\Api\SupportTicketController::class, 'index']);
    Route::post('/user/tickets', [App\Http\Controllers\Api\SupportTicketController::class, 'store']);
    Route::get('/user/tickets/{id}', [App\Http\Controllers\Api\SupportTicketController::class, 'show']);
    Route::post('/user/tickets/{id}/reply', [App\Http\Controllers\Api\SupportTicketController::class, 'reply']);
    Route::post('/user/tickets/{id}/rate', [App\Http\Controllers\Api\SupportTicketController::class, 'rate']);

    // Travel Insurance API Routes
    Route::get('/user/insurance-policies', [\App\Http\Controllers\Api\InsuranceApiController::class, 'myPolicies']);
    Route::get('/user/insurance-policies/{id}', [\App\Http\Controllers\Api\InsuranceApiController::class, 'show']);

    // OCR
    Route::post('/ocr/passport', [\App\Http\Controllers\OcrController::class, 'scanPassport'])->middleware('throttle:ocr-ai');

    Route::post('/logout', [AuthController::class, 'logout']);
});

// Public Insurance Quote API
Route::post('/insurance/quote', [\App\Http\Controllers\Api\InsuranceApiController::class, 'getQuote'])->middleware(['operations.lock', 'throttle:supplier-search']);

