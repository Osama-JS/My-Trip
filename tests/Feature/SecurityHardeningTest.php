<?php

namespace Tests\Feature;

use App\Helpers\HtmlSanitizer;
use App\Helpers\OtpSecurity;
use App\Helpers\PaymentHelper;
use App\Helpers\SafeRedirect;
use App\Models\Booking;
use App\Models\HotelBooking;
use App\Models\Payment;
use App\Models\Trip;
use App\Models\TripAddon;
use App\Models\TripBooking;
use App\Models\TripPackage;
use App\Models\TripSeason;
use App\Models\User;
use App\Services\TabbyPaymentService;
use App\Services\WalletService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'http://localhost', 'app.debug' => false]);
        URL::forceRootUrl('http://localhost');

        // Core migrations that are SQLite-compatible
        $migrations = [
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/0001_01_01_000001_create_cache_table.php',
            'database/migrations/2026_01_11_124505_create_permission_tables.php',
            'database/migrations/2026_01_11_124553_add_user_type_to_users_table.php',
            'database/migrations/2026_01_13_060451_add_extra_fields_to_users_table.php',
            'database/migrations/2026_01_13_072354_create_settings_table.php',
            'database/migrations/2026_01_14_064910_create_personal_access_tokens_table.php',
            'database/migrations/2026_01_14_065314_add_otp_fields_to_users_table.php',
            'database/migrations/2026_01_17_000000_add_status_to_users_table.php',
            'database/migrations/2026_01_17_100000_refactor_users_table_fields.php',
            'database/migrations/2026_01_17_230312_add_fcm_fields_to_users_table.php',
            'database/migrations/2026_05_05_000001_create_wallets_table.php',
            'database/migrations/2026_05_05_000002_create_wallet_transactions_table.php',
            'database/migrations/2026_07_08_070501_add_is_guest_to_users_table.php',
            'database/migrations/2026_12_15_000001_harden_financial_schema_enums_types_and_fks.php',
            'database/migrations/2026_12_15_000003_create_audit_logs_and_wallet_ledger_audit_columns.php',
        ];

        foreach ($migrations as $path) {
            Artisan::call('migrate', ['--path' => $path]);
        }

        // Minimal SQLite tables for booking/payment/trip tests (avoids MySQL-only ENUM alter migrations)
        $this->createTestTables();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    protected function createTestTables(): void
    {
        if (!Schema::hasColumn('users', 'company_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('company_id')->nullable();
            });
        }

        if (!Schema::hasTable('bookings')) {
            Schema::create('bookings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('booking_reference')->nullable();
                $table->string('supplier_session_id')->nullable();
                $table->string('status')->default('pending');
                $table->string('ticket_status')->nullable();
                $table->decimal('total_amount', 12, 2)->default(0);
                $table->decimal('insurance_amount', 12, 2)->default(0);
                $table->string('currency')->default('SAR');
                $table->string('contact_email')->nullable();
                $table->string('contact_phone')->nullable();
                $table->string('pnr_code')->nullable();
                $table->timestamp('ticketing_time_limit')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('flight_bookings')) {
            Schema::create('flight_bookings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('booking_id')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('origin')->nullable();
                $table->string('destination')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('hotel_bookings')) {
            Schema::create('hotel_bookings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('hotel_name')->nullable();
                $table->string('hotel_id')->nullable();
                $table->string('reference_num')->nullable();
                $table->string('supplier_confirmation_num')->nullable();
                $table->decimal('total_price', 12, 2)->default(0);
                $table->string('currency')->default('SAR');
                $table->string('status')->default('pending');
                $table->string('invoice_path')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('trip_booking_id')->nullable();
                $table->unsignedBigInteger('payable_id')->nullable();
                $table->string('payable_type')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('payment_gateway')->nullable();
                $table->string('payment_method')->nullable();
                $table->string('transaction_id')->nullable();
                $table->decimal('amount', 12, 2)->default(0);
                $table->string('currency')->default('SAR');
                $table->string('status')->default('pending');
                $table->json('raw_response')->nullable();
                $table->string('invoice_path')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('trips')) {
            Schema::create('trips', function (Blueprint $table) {
                $table->id();
                $table->string('title')->default('Test Trip');
                $table->string('title_ar')->nullable();
                $table->string('title_en')->nullable();
                $table->decimal('price', 12, 2)->default(1000);
                $table->integer('tickets')->default(10);
                $table->integer('base_capacity')->default(1);
                $table->decimal('extra_passenger_price', 12, 2)->default(0);
                $table->decimal('percentage_profit_margin', 8, 2)->default(0);
                $table->decimal('profit', 12, 2)->default(0);
                $table->unsignedBigInteger('company_id')->nullable();
                $table->boolean('active')->default(true);
                $table->boolean('is_public')->default(true);
                $table->date('expiry_date')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('trip_packages')) {
            Schema::create('trip_packages', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('trip_id');
                $table->string('name_ar')->default('باقة');
                $table->string('name_en')->default('Package');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('trip_seasons')) {
            Schema::create('trip_seasons', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('trip_id');
                $table->string('name_ar')->default('موسم');
                $table->string('name_en')->default('Season');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('trip_addons')) {
            Schema::create('trip_addons', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('trip_id');
                $table->string('name_ar')->default('إضافة');
                $table->string('name_en')->default('Addon');
                $table->decimal('extra_cost', 12, 2)->default(100);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('trip_bookings')) {
            Schema::create('trip_bookings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('trip_id');
                $table->unsignedBigInteger('company_id')->nullable();
                $table->unsignedBigInteger('package_id')->nullable();
                $table->unsignedBigInteger('season_id')->nullable();
                $table->string('occupancy')->nullable();
                $table->string('status')->default('pending');
                $table->string('booking_state')->default('received');
                $table->decimal('total_price', 12, 2)->default(0);
                $table->string('commission_type')->nullable();
                $table->decimal('commission_value', 12, 2)->default(0);
                $table->decimal('platform_profit', 12, 2)->default(0);
                $table->decimal('provider_price', 12, 2)->default(0);
                $table->date('booking_date')->nullable();
                $table->integer('tickets_count')->default(1);
                $table->text('notes')->nullable();
                $table->json('addons')->nullable();
                $table->string('ticket_file_path')->nullable();
                $table->decimal('insurance_amount', 12, 2)->default(0);
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('booking_passengers')) {
            Schema::create('booking_passengers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('booking_id')->nullable();
                $table->unsignedBigInteger('trip_booking_id')->nullable();
                $table->unsignedBigInteger('hotel_booking_id')->nullable();
                $table->string('name')->nullable();
                $table->string('first_name')->nullable();
                $table->string('last_name')->nullable();
                $table->string('title')->nullable();
                $table->string('phone')->nullable();
                $table->string('nationality')->nullable();
                $table->string('passport_number')->nullable();
                $table->date('passport_expiry')->nullable();
                $table->string('passport_image')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('bank_accounts')) {
            Schema::create('bank_accounts', function (Blueprint $table) {
                $table->id();
                $table->string('bank_name')->default('Al Rajhi');
                $table->boolean('is_active')->default(true);
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('booking_histories')) {
            Schema::create('booking_histories', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('trip_booking_id');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('action');
                $table->text('description')->nullable();
                $table->string('previous_state')->nullable();
                $table->string('new_state')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('pages')) {
            Schema::create('pages', function (Blueprint $table) {
                $table->id();
                $table->string('slug')->unique();
                $table->string('title_ar')->default('صفحة');
                $table->string('title_en')->default('Page');
                $table->boolean('status')->default(true);
                $table->timestamps();
            });
        }
    }

    private function createUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'sec_' . uniqid() . '@example.com',
            'phone' => '5' . random_int(10000000, 99999999),
            'country_code' => '+966',
            'password' => Hash::make('Password123!'),
            'user_type' => User::TYPE_CUSTOMER,
            'status' => 'active',
            'is_guest' => false,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ], $overrides));
    }

    /** C-01: GET /payments/success must NEVER mark a pending booking as paid */
    public function test_payment_success_page_is_read_only_and_cannot_forge_paid_status(): void
    {
        $owner = $this->createUser();
        $booking = Booking::create([
            'user_id' => $owner->id,
            'booking_reference' => 'TR-FREE-TEST',
            'status' => 'pending',
            'total_amount' => 2500.00,
            'currency' => 'SAR',
        ]);

        // Unauthenticated attacker -> 403
        $this->get(route('payments.web.success', ['booking_id' => $booking->id, 'type' => 'flight']))
            ->assertStatus(403);
        $this->assertSame('pending', $booking->fresh()->status);

        // Even authenticated owner hitting /payments/success directly on pending booking -> redirected to failure, STILL pending
        $this->actingAs($owner)
            ->get(route('payments.web.success', ['booking_id' => $booking->id, 'type' => 'flight']))
            ->assertRedirect();
        $this->assertSame('pending', $booking->fresh()->status);
    }

    /** C-02: POST /payments/verify blocks cross-booking hijack and underpayment */
    public function test_web_verify_blocks_cross_booking_hijack_and_underpayment(): void
    {
        $user = $this->createUser();
        $cheapBooking = HotelBooking::create([
            'user_id' => $user->id,
            'hotel_name' => 'Cheap Hotel',
            'reference_num' => 'HTL-CHEAP',
            'total_price' => 100.00,
            'status' => 'pending',
        ]);
        $expensiveBooking = HotelBooking::create([
            'user_id' => $user->id,
            'hotel_name' => 'Luxury Hotel',
            'reference_num' => 'HTL-LUXURY',
            'total_price' => 5000.00,
            'status' => 'pending',
        ]);

        // Mock Tabby returning a verified 100 SAR payment tied to cheapBooking
        $tabbyMock = Mockery::mock(TabbyPaymentService::class);
        $tabbyMock->shouldReceive('verifyPayment')->with('tabby_tx_100')->andReturn([
            'id' => 'tabby_tx_100',
            'status' => 'closed',
            'amount' => '100.00',
            'order' => ['reference_id' => "HOTEL-BOOKING-{$cheapBooking->id}-1700000000"],
        ]);
        // Mock Tabby returning an underpaid transaction for expensiveBooking
        $tabbyMock->shouldReceive('verifyPayment')->with('tabby_tx_underpaid')->andReturn([
            'id' => 'tabby_tx_underpaid',
            'status' => 'closed',
            'amount' => '10.00',
            'order' => ['reference_id' => "HOTEL-BOOKING-{$expensiveBooking->id}-1700000000"],
        ]);
        $this->app->instance(TabbyPaymentService::class, $tabbyMock);

        // 1. Cross-booking hijack attempt (using cheapBooking's tx against expensiveBooking) -> 403
        $this->postJson(route('payments.web.verify'), [
            'payment_type' => 'tabby',
            'payment_id' => 'tabby_tx_100',
            'booking_id' => $expensiveBooking->id,
            'type' => 'hotel',
        ])->assertStatus(403);
        $this->assertSame('pending', $expensiveBooking->fresh()->status);

        // 2. Underpayment attempt (10 SAR paid vs 5000 SAR expected) -> 400
        $this->postJson(route('payments.web.verify'), [
            'payment_type' => 'tabby',
            'payment_id' => 'tabby_tx_underpaid',
            'booking_id' => $expensiveBooking->id,
            'type' => 'hotel',
        ])->assertStatus(400);
        $this->assertSame('pending', $expensiveBooking->fresh()->status);
    }

    /** C-03: WalletService::creditOnce prevents double-refund race conditions */
    public function test_wallet_credit_once_is_strictly_idempotent(): void
    {
        $user = $this->createUser();
        $walletService = app(WalletService::class);
        $wallet = $walletService->getOrCreateWallet($user->id);

        $tx1 = $walletService->creditOnce($wallet->id, 500.00, 'Refund #1', Booking::class, 999);
        $tx2 = $walletService->creditOnce($wallet->id, 500.00, 'Duplicate Refund #1', Booking::class, 999);

        $this->assertNotNull($tx1);
        $this->assertNull($tx2);
        $this->assertEquals(500.00, (float) $wallet->fresh()->balance);
    }

    /** C-04: bookTrip rejects cross-trip package_id / season_id tampering */
    public function test_book_trip_rejects_foreign_package_and_season_ids(): void
    {
        $user = $this->createUser();
        $tripA = Trip::create(['title' => 'Expensive Trip', 'price' => 5000, 'tickets' => 10, 'active' => true]);
        $tripB = Trip::create(['title' => 'Cheap Trip', 'price' => 100, 'tickets' => 10, 'active' => true]);
        $foreignPackage = TripPackage::create(['trip_id' => $tripB->id, 'name_en' => 'Cheap Pkg']);
        $foreignSeason = TripSeason::create(['trip_id' => $tripB->id, 'name_en' => 'Cheap Season']);

        $response = $this->actingAs($user)->post(route('book.trip'), [
            'trip_id' => $tripA->id,
            'tickets_count' => 1,
            'package_id' => $foreignPackage->id,
            'season_id' => $foreignSeason->id,
            'occupancy_type' => 'single',
            'passengers' => [[
                'first_name' => 'Ali',
                'last_name' => 'Hassan',
                'phone' => '0500000001',
                'nationality' => 'SA',
                'passport_number' => 'A1234567',
                'passport_expiry' => now()->addYear()->format('Y-m-d'),
            ]],
        ]);

        $response->assertSessionHasErrors('package_id');
        $this->assertSame(0, TripBooking::count());
    }

    /** C-05: Checkout & Mobile API IDOR protection + Signed WebView URL compatibility */
    public function test_idor_blocked_on_checkout_and_api_while_signed_webview_url_works(): void
    {
        $victim = $this->createUser();
        $attacker = $this->createUser();

        $flightBooking = Booking::create([
            'user_id' => $victim->id,
            'booking_reference' => 'TR-VICTIM-01',
            'status' => 'pending',
            'total_amount' => 1200.00,
            'currency' => 'SAR',
        ]);

        $hotelBooking = HotelBooking::create([
            'user_id' => $victim->id,
            'hotel_name' => 'Victim Hotel',
            'reference_num' => 'HTL-VICTIM-01',
            'supplier_confirmation_num' => 'SUP-VICTIM-01',
            'total_price' => 900.00,
            'status' => 'pending',
        ]);

        // 1. Unsigned checkout URL blocked (403) for guest and attacker
        $unsignedUrl = route('payments.web.checkout', ['booking_id' => $flightBooking->id, 'method' => 'tamara', 'type' => 'flight']);
        $this->get($unsignedUrl)->assertStatus(403);
        $this->actingAs($attacker)->get($unsignedUrl)->assertStatus(403);

        // 2. Signed checkout URL generated by PaymentHelper works for Mobile WebView (200)
        $methods = PaymentHelper::getAvailableMethods($flightBooking->id, 'flight');
        $tamara = collect($methods)->firstWhere('key', 'tamara');
        $this->assertNotNull($tamara);
        $this->assertStringContainsString('signature=', $tamara['url']);
        $this->get($tamara['url'])->assertStatus(200);

        // 3. API IDOR checks as attacker
        Sanctum::actingAs($attacker);

        $this->postJson('/api/payment/initiate', [
            'booking_id' => $flightBooking->id,
            'booking_type' => 'flight',
            'payment_type' => 'visa_master',
            'amount' => 1.00,
        ])->assertStatus(403);

        $this->postJson('/api/flights/trip-details', ['uniqueId' => 'TR-VICTIM-01'])->assertStatus(403);
        $this->postJson('/api/flights/cancel', ['uniqueId' => 'TR-VICTIM-01'])->assertStatus(403);
        $this->postJson('/api/flights/order-ticket', ['uniqueId' => 'TR-VICTIM-01'])->assertStatus(403);
        $this->postJson('/api/hotels/booking-details', [
            'referenceNum' => 'HTL-VICTIM-01',
            'supplierConfirmationNum' => 'SUP-VICTIM-01',
        ])->assertStatus(403);
        $this->postJson('/api/hotels/cancel', [
            'referenceNum' => 'HTL-VICTIM-01',
            'supplierConfirmationNum' => 'SUP-VICTIM-01',
        ])->assertStatus(403);

        // 4. Legitimate owner calling /api/payment/initiate receives a signed WebView URL
        Sanctum::actingAs($victim);
        $initRes = $this->postJson('/api/payment/initiate', [
            'booking_id' => $flightBooking->id,
            'booking_type' => 'flight',
            'payment_type' => 'tamara',
            'amount' => 1.00, // tampered amount must be ignored
        ])->assertStatus(200);
        $this->assertStringContainsString('signature=', (string) $initRes->json('data.payment_url'));
    }

    /** C-06: PrivateFileController blocks guests, non-owners, and traversal */
    public function test_private_file_controller_enforces_auth_and_blocks_traversal(): void
    {
        Storage::disk('local')->put('passports/test_doc.txt', 'secret-passport');

        // Guest redirected to login
        $this->get('/private-files/passports/test_doc.txt')->assertStatus(302);

        // Non-owner blocked with 403
        $otherUser = $this->createUser();
        $this->actingAs($otherUser)->get('/private-files/passports/test_doc.txt')->assertStatus(403);

        // Path traversal blocked
        $this->actingAs($otherUser)->get('/private-files/passports/../../.env')->assertStatus(403);

        Storage::disk('local')->delete('passports/test_doc.txt');
    }

    /** C-08 / H-01: Rate limiting returns 429 and OCR requires auth; public airports/sync removed */
    public function test_rate_limiting_and_protected_expensive_endpoints(): void
    {
        // Public /airports/sync no longer exists
        $this->get('/airports/sync')->assertStatus(404);

        // Unauthenticated /ocr/passport redirected to login
        $this->post('/ocr/passport')->assertStatus(302);

        // OTP request rate limit (5 per minute per IP) triggers 429 on 6th hit
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/forgot-password', ['email' => 'nobody@example.com']);
        }
        $this->postJson('/api/forgot-password', ['email' => 'nobody@example.com'])
            ->assertStatus(429);
    }

    /** H-02: OTP invalidates automatically after 5 failed attempts */
    public function test_otp_invalidates_after_five_failed_attempts(): void
    {
        $user = $this->createUser([
            'otp_code' => '654321',
            'otp_expires_at' => now()->addMinutes(10),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->assertFalse(OtpSecurity::verify($user->fresh(), '000000'));
        }

        // After 5 failures, OTP must be wiped even if caller now supplies the original code
        $this->assertNull($user->fresh()->otp_code);
        $this->assertFalse(OtpSecurity::verify($user->fresh(), '654321'));
    }

    /** H-03 & M-01: Reflected XSS escaped in callback & Stored XSS stripped by HtmlSanitizer */
    public function test_xss_protections_in_callback_and_html_sanitizer(): void
    {
        $xssPayload = "');alert(1);//<script>alert(2)</script>";
        $res = $this->get('/api/payment/callback?gateway=tabby&status=ok&payment_id=' . urlencode($xssPayload));
        $res->assertStatus(200);
        $res->assertDontSee('<script>alert(2)</script>', false);

        $dirty = '<p>Hello <strong>World</strong></p><script>alert(1)</script><img src=x onerror=alert(2)><a href="javascript:alert(3)">click</a>';
        $clean = HtmlSanitizer::clean($dirty);
        $this->assertStringContainsString('<p>Hello <strong>World</strong></p>', $clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
    }

    /** H-04: User JSON serialization hides otp_code and otp_expires_at */
    public function test_user_serialization_hides_otp_fields(): void
    {
        $user = $this->createUser([
            'otp_code' => '998877',
            'otp_expires_at' => now()->addMinutes(10),
        ]);

        $array = $user->toArray();
        $this->assertArrayNotHasKey('otp_code', $array);
        $this->assertArrayNotHasKey('otp_expires_at', $array);
        $this->assertArrayNotHasKey('password', $array);
    }

    /** H-06 & M-04: Banned/inactive user is logged out, and Security Headers are attached */
    public function test_inactive_user_blocked_and_security_headers_present(): void
    {
        $banned = $this->createUser(['status' => 'banned']);

        $res = $this->actingAs($banned)->get('/customer/dashboard');
        $res->assertRedirect(route('login'));
        $this->assertGuest();

        // Security headers on response
        $res->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $res->assertHeader('X-Content-Type-Options', 'nosniff');
        $res->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    /** Re-audit #1: SafeRedirect blocks Open Redirect payloads */
    public function test_safe_redirect_blocks_external_and_protocol_relative_urls(): void
    {
        $this->assertNull(SafeRedirect::sanitize('https://evil-phishing.com/login'));
        $this->assertNull(SafeRedirect::sanitize('//evil-phishing.com/steal'));
        $this->assertNull(SafeRedirect::sanitize("javascript:alert(1)"));
        $this->assertSame('/customer/dashboard', SafeRedirect::sanitize('/customer/dashboard'));
        $this->assertSame('http://localhost/trips', SafeRedirect::sanitize('http://localhost/trips'));
    }

    /** Re-audit #2: EnsureActiveUser immediately blocks banned Sanctum API tokens */
    public function test_banned_user_cannot_use_existing_sanctum_api_token(): void
    {
        $banned = $this->createUser(['status' => 'banned']);
        Sanctum::actingAs($banned);

        $this->getJson('/api/profile')
            ->assertStatus(403);
    }

    /** Re-audit #3: API Trip booking rejects foreign package/addon and blocks negative addon quantity */
    public function test_api_trip_booking_blocks_foreign_package_and_negative_addon_quantity(): void
    {
        $user = $this->createUser();
        Sanctum::actingAs($user);

        $tripA = Trip::create(['title' => 'Trip A', 'price' => 1000, 'tickets' => 10, 'active' => true]);
        $tripB = Trip::create(['title' => 'Trip B', 'price' => 100, 'tickets' => 10, 'active' => true]);
        $foreignPkg = TripPackage::create(['trip_id' => $tripB->id, 'name_en' => 'Foreign']);
        $addonA = TripAddon::create(['trip_id' => $tripA->id, 'name_en' => 'VIP Transfer', 'extra_cost' => 200]);

        // 1. Foreign package rejected with 422
        $this->postJson('/api/v1/trips/book', [
            'trip_id' => $tripA->id,
            'tickets_count' => 1,
            'package_id' => $foreignPkg->id,
            'passengers' => [['name' => 'Ali Test']],
        ])->assertStatus(422);

        // 2. Negative addon quantity clamped to >= 1 (cannot reduce trip price below base)
        $res = $this->postJson('/api/v1/trips/book', [
            'trip_id' => $tripA->id,
            'tickets_count' => 1,
            'addons' => [['id' => $addonA->id, 'quantity' => -50]],
            'include_insurance' => false,
            'insurance_amount' => -999,
            'passengers' => [['name' => 'Ali Test']],
        ])->assertStatus(200);

        $createdTotal = (float) $res->json('data.booking.total_price');
        $this->assertEquals(1200.00, $createdTotal); // 1000 base + 200 * 1 (clamped), never negative!
    }

    /** Re-audit #4: PrivateFileController serves ticket_file_path only to owner */
    public function test_private_file_controller_protects_trip_tickets_by_owner(): void
    {
        $owner = $this->createUser();
        $stranger = $this->createUser();
        $trip = Trip::create(['title' => 'Ticketed Trip', 'price' => 500, 'tickets' => 5, 'active' => true]);

        Storage::disk('local')->put('tickets/owner_ticket.pdf', '%PDF-1.4 fake');
        TripBooking::create([
            'user_id' => $owner->id,
            'trip_id' => $trip->id,
            'total_price' => 500,
            'status' => 'confirmed',
            'ticket_file_path' => 'tickets/owner_ticket.pdf',
        ]);

        $this->actingAs($stranger)->get('/private-files/tickets/owner_ticket.pdf')->assertStatus(403);
        $this->actingAs($owner)->get('/private-files/tickets/owner_ticket.pdf')->assertStatus(200);

        Storage::disk('local')->delete('tickets/owner_ticket.pdf');
    }
}
