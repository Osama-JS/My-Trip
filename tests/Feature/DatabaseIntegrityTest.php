<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\HotelBooking;
use App\Models\Trip;
use App\Models\TripBooking;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\AuditService;
use App\Services\WalletService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use LogicException;
use Tests\TestCase;

class DatabaseIntegrityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'http://localhost']);
        URL::forceRootUrl('http://localhost');

        $migrations = [
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/2026_01_11_124553_add_user_type_to_users_table.php',
            'database/migrations/2026_01_13_060451_add_extra_fields_to_users_table.php',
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

        if (!Schema::hasTable('bookings')) {
            Schema::create('bookings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('booking_reference')->unique();
                $table->string('status')->default('pending');
                $table->decimal('total_amount', 12, 2)->default(0);
                $table->string('currency', 3)->default('SAR');
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('trip_bookings')) {
            Schema::create('trip_bookings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('trip_id')->default(1);
                $table->decimal('total_price', 12, 2)->default(0);
                $table->string('status', 40)->default('pending');
                $table->string('booking_state', 40)->default('awaiting_payment');
                $table->string('occupancy', 40)->nullable();
                $table->string('ticket_file_path')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('flight_api_logs')) {
            Schema::create('flight_api_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('booking_id')->nullable();
                $table->string('action', 100);
                $table->timestamp('created_at')->nullable();
                $table->timestamp('updated_at')->nullable();
            });
        }
    }

    private function createUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'first_name' => 'Audit',
            'last_name' => 'Tester',
            'email' => 'db_' . uniqid() . '@example.com',
            'phone' => '5' . random_int(10000000, 99999999),
            'country_code' => '+966',
            'password' => Hash::make('Password123!'),
            'user_type' => User::TYPE_CUSTOMER,
            'status' => 'active',
            'is_guest' => false,
        ], $overrides));
    }

    public function test_wallet_transaction_ledger_is_strictly_immutable(): void
    {
        $user = $this->createUser();
        $this->actingAs($user);

        $walletService = app(WalletService::class);
        $wallet = $walletService->getOrCreateWallet($user->id);
        $tx = $walletService->credit($wallet->id, 250.00, 'Initial credit');

        $this->assertSame($user->id, $tx->created_by);

        $this->expectException(LogicException::class);
        $tx->update(['amount' => 9999.00]);
    }

    public function test_wallet_transaction_cannot_be_deleted(): void
    {
        $user = $this->createUser();
        $walletService = app(WalletService::class);
        $wallet = $walletService->getOrCreateWallet($user->id);
        $tx = $walletService->credit($wallet->id, 100.00, 'Credit');

        $this->expectException(LogicException::class);
        $tx->delete();
    }

    public function test_audit_service_records_redacted_immutable_entries(): void
    {
        $admin = $this->createUser(['user_type' => User::TYPE_ADMIN]);
        $this->actingAs($admin);

        AuditService::log('settings.updated', $admin, [
            'payment_api_key' => 'secret_123',
            'margin' => 5,
        ], [
            'payment_api_key' => 'secret_456',
            'margin' => 7,
        ]);

        $entry = AuditLog::latest('id')->first();
        $this->assertNotNull($entry);
        $this->assertSame($admin->id, $entry->actor_id);
        $this->assertSame('***REDACTED***', $entry->old_values['payment_api_key']);
        $this->assertSame('***REDACTED***', $entry->new_values['payment_api_key']);
        $this->assertSame(7, $entry->new_values['margin']);

        $this->expectException(LogicException::class);
        $entry->delete();
    }

    public function test_users_and_bookings_soft_delete_preserves_financial_history(): void
    {
        $user = $this->createUser();
        $booking = Booking::create([
            'user_id' => $user->id,
            'booking_reference' => 'TR-SOFTDEL-01',
            'status' => 'confirmed',
            'total_amount' => 1500.00,
            'currency' => 'SAR',
        ]);

        $user->delete();

        // Excluded from default queries, preserved with withTrashed()
        $this->assertNull(User::find($user->id));
        $this->assertNotNull(User::withTrashed()->find($user->id));
        $this->assertNotNull(Booking::find($booking->id));
    }

    public function test_trip_booking_accepts_tickets_sent_and_quadruple_and_private_ticket_url(): void
    {
        $user = $this->createUser();
        $tripBooking = TripBooking::create([
            'user_id' => $user->id,
            'trip_id' => 1,
            'total_price' => 2000.00,
            'status' => 'confirmed',
            'booking_state' => TripBooking::STATE_TICKETS_SENT,
            'occupancy' => 'quadruple',
            'ticket_file_path' => 'tickets/sample.pdf',
        ]);

        $this->assertSame('tickets_sent', $tripBooking->fresh()->booking_state);
        $this->assertSame('quadruple', $tripBooking->fresh()->occupancy);
        $this->assertStringContainsString('/private-files/tickets/sample.pdf', (string) $tripBooking->ticket_url);
        $this->assertStringNotContainsString('/storage/', (string) $tripBooking->ticket_url);
    }

    public function test_prune_api_logs_command_deletes_old_unlinked_search_logs_only(): void
    {
        // Old unlinked search log -> should be pruned
        DB::table('flight_api_logs')->insert([
            'booking_id' => null,
            'action' => 'search',
            'created_at' => now()->subDays(20),
        ]);
        // Recent unlinked search log -> must be kept
        DB::table('flight_api_logs')->insert([
            'booking_id' => null,
            'action' => 'search',
            'created_at' => now()->subDays(2),
        ]);
        // Old booking-linked log -> must be kept
        DB::table('flight_api_logs')->insert([
            'booking_id' => 99,
            'action' => 'book',
            'created_at' => now()->subDays(120),
        ]);

        $this->artisan('logs:prune-api --search-days=14 --booking-days=90')
            ->assertExitCode(0);

        $this->assertSame(2, DB::table('flight_api_logs')->count());
        $this->assertSame(1, DB::table('flight_api_logs')->where('booking_id', 99)->count());
    }
}
