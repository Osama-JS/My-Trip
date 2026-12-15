<?php

namespace Tests\Feature;

use App\Jobs\SendNotificationJob;
use App\Mail\AnnouncementMail;
use App\Models\Company;
use App\Models\Notification;
use App\Models\TripBooking;
use App\Models\User;
use App\Notifications\TicketUploadedNotification;
use App\Services\FirebaseService;
use App\Services\NotificationService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NotificationSystemTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropAllTables();

        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->unique();
            $table->string('password');
            $table->string('user_type')->default('customer');
            $table->string('status')->default('active');
            $table->unsignedBigInteger('company_id')->nullable();
            $table->string('fcm_token')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });

        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->string('title');
            $table->text('content');
            $table->string('icon')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->json('data')->nullable();
            $table->boolean('is_read')->default(false);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('booking_reference')->nullable();
            $table->string('pnr_code')->nullable();
            $table->string('status')->default('pending');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('flight_bookings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('booking_id');
            $table->date('departure_date')->nullable();
            $table->timestamps();
        });

        Schema::create('hotel_bookings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('reference_num')->nullable();
            $table->string('hotel_name')->nullable();
            $table->date('check_in')->nullable();
            $table->string('status')->default('pending');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    private function makeUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'user_' . uniqid() . '@flyvio.test',
            'password' => Hash::make('secret123'),
            'user_type' => User::TYPE_CUSTOMER,
            'status' => 'active',
        ], $overrides));
    }

    public function test_all_critical_and_broadcast_types_are_storable(): void
    {
        $expectedTypes = [
            Notification::TYPE_BOOKING_CONFIRMED,
            Notification::TYPE_BOOKING_CANCELLED,
            Notification::TYPE_PAYMENT_SUCCESS,
            Notification::TYPE_PAYMENT_FAILED,
            Notification::TYPE_BOOKING_REMINDER,
            Notification::TYPE_BOOKING_EXPIRY_WARNING,
            Notification::TYPE_SUPPORT_REPLY,
            Notification::TYPE_WALLET_REFUND,
            Notification::TYPE_WALLET_TRANSACTION,
            Notification::TYPE_TICKET_UPLOADED,
            Notification::TYPE_INSURANCE_ISSUED,
            Notification::TYPE_ADMIN_ALERT,
            Notification::TYPE_AGENT_BOOKING,
            Notification::TYPE_GENERAL,
            Notification::TYPE_PROMOTION,
            Notification::TYPE_NEW_TRIP,
        ];

        foreach ($expectedTypes as $type) {
            $this->assertTrue(
                Notification::shouldStore($type),
                "Expected notification type [{$type}] to be storable in DB."
            );
        }
    }

    public function test_send_notification_job_uses_default_queue(): void
    {
        Queue::fake();

        $user = $this->makeUser();
        app(NotificationService::class)->sendToUser(
            $user,
            Notification::TYPE_WALLET_REFUND,
            'Refund',
            'Amount refunded to wallet'
        );

        Queue::assertPushedOn('default', SendNotificationJob::class, function ($job) use ($user) {
            return $job->userId === $user->id && $job->type === Notification::TYPE_WALLET_REFUND;
        });
    }

    public function test_wallet_refund_and_expiry_warning_are_persisted_in_database(): void
    {
        $firebaseMock = $this->createMock(FirebaseService::class);
        $firebaseMock->method('sendToUser')->willReturn(false);

        $service = new NotificationService($firebaseMock);
        $user = $this->makeUser(['fcm_token' => null]);

        $service->processNotification($user, Notification::TYPE_WALLET_REFUND, 'Refund', '150 SAR refunded');
        $service->processNotification($user, Notification::TYPE_BOOKING_EXPIRY_WARNING, 'Expiring', 'Expires in 5m');

        $this->assertDatabaseHas('notifications', [
            'user_id' => $user->id,
            'type' => Notification::TYPE_WALLET_REFUND,
            'is_read' => false,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $user->id,
            'type' => Notification::TYPE_BOOKING_EXPIRY_WARNING,
            'is_read' => false,
        ]);
    }

    public function test_send_to_all_includes_web_users_without_fcm_token(): void
    {
        Queue::fake();

        $webUser = $this->makeUser(['status' => 'active', 'fcm_token' => null]);
        $inactiveUser = $this->makeUser(['status' => 'inactive', 'fcm_token' => 'fake-token']);

        app(NotificationService::class)->sendToAll(
            Notification::TYPE_PROMOTION,
            'Summer Sale',
            '20% off flights'
        );

        Queue::assertPushed(SendNotificationJob::class, fn ($job) => $job->userId === $webUser->id);
        Queue::assertNotPushed(SendNotificationJob::class, fn ($job) => $job->userId === $inactiveUser->id);
    }

    public function test_send_to_admins_notifies_admins_and_optionally_queues_email(): void
    {
        Queue::fake();
        Mail::fake();

        $admin = $this->makeUser([
            'user_type' => User::TYPE_ADMIN,
            'status' => 'active',
            'email' => 'audit-admin@flyvio.test',
        ]);
        $customer = $this->makeUser(['user_type' => User::TYPE_CUSTOMER]);

        app(NotificationService::class)->sendToAdmins(
            'Critical Alert',
            'Paid booking requires attention',
            ['booking_id' => 999],
            Notification::TYPE_ADMIN_ALERT,
            true,
            'https://flyvio.net/admin'
        );

        Queue::assertPushed(SendNotificationJob::class, fn ($job) => $job->userId === $admin->id && $job->type === Notification::TYPE_ADMIN_ALERT);
        Queue::assertNotPushed(SendNotificationJob::class, fn ($job) => $job->userId === $customer->id);
        Mail::assertQueued(AnnouncementMail::class, fn ($mail) => $mail->hasTo('audit-admin@flyvio.test'));
    }

    public function test_send_to_company_agents_only_targets_matching_company_agents(): void
    {
        Queue::fake();

        $companyA = Company::create(['name' => 'Test Company A', 'active' => true]);
        $companyB = Company::create(['name' => 'Test Company B', 'active' => true]);

        $agentA = $this->makeUser(['user_type' => User::TYPE_AGENT, 'company_id' => $companyA->id]);
        $agentB = $this->makeUser(['user_type' => User::TYPE_AGENT, 'company_id' => $companyB->id]);

        app(NotificationService::class)->sendToCompanyAgents(
            $companyA->id,
            'New Trip Booking',
            'Customer booked your package'
        );

        Queue::assertPushed(SendNotificationJob::class, fn ($job) => $job->userId === $agentA->id);
        Queue::assertNotPushed(SendNotificationJob::class, fn ($job) => $job->userId === $agentB->id);
    }

    public function test_ticket_uploaded_notification_uses_mail_channel_only(): void
    {
        $booking = new TripBooking();
        $notification = new TicketUploadedNotification($booking);
        $user = new User();

        $this->assertSame(['mail'], $notification->via($user));
    }

    public function test_booking_reminders_command_dry_run_succeeds(): void
    {
        $this->artisan('bookings:send-reminders', ['--dry-run' => true])
            ->assertExitCode(0);
    }
}
