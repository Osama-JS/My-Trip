<?php

namespace Tests\Feature;

use App\Mail\OtpMail;
use App\Models\Setting;
use App\Models\User;
use App\Services\EmailWhitelistService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class EmailWhitelistTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'http://localhost']);
        URL::forceRootUrl('http://localhost');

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

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function createUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'user' . uniqid() . '@gmail.com',
            'phone' => '5' . rand(10000000, 99999999),
            'country_code' => '+966',
            'password' => Hash::make('Password123!'),
            'user_type' => User::TYPE_CUSTOMER,
            'status' => 'active',
            'is_guest' => false,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ], $overrides));
    }

    private function enableWhitelist(array $domains = ['gmail.com'], bool $enforceOnLogin = false): void
    {
        Setting::set('email_whitelist_enabled', '1');
        Setting::set('email_whitelist_enforce_on_login', $enforceOnLogin ? '1' : '0');
        Setting::set('email_whitelist_domains', json_encode($domains));
    }

    public function test_service_normalizes_and_performs_exact_domain_matching(): void
    {
        $service = app(EmailWhitelistService::class);

        $parsed = $service->parseAndValidateDomains(['@Gmail.com', ' gmail.com ', 'OUTLOOK.COM', 'invalid_domain']);
        $this->assertSame(['gmail.com', 'outlook.com'], $parsed['domains']);
        $this->assertSame(['invalid_domain'], $parsed['invalid']);

        $this->enableWhitelist(['gmail.com', 'outlook.com']);

        $this->assertTrue($service->isEmailAllowed('User@Gmail.com'));
        $this->assertTrue($service->isEmailAllowed('name@outlook.com'));
        $this->assertFalse($service->isEmailAllowed('attacker@fakegmail.com'));
        $this->assertFalse($service->isEmailAllowed('attacker@sub.gmail.com'));
        $this->assertFalse($service->isEmailAllowed('user@yahoo.com'));
    }

    public function test_admin_settings_validates_and_saves_email_whitelist(): void
    {
        $admin = $this->createUser([
            'email' => 'admin@company.com',
            'user_type' => User::TYPE_ADMIN,
        ]);
        $perm = Permission::firstOrCreate(['name' => 'manage settings']);
        $admin->givePermissionTo($perm);

        // Enabling with empty domains fails validation (422 JSON for ajax)
        $this->actingAs($admin)
            ->postJson(route('admin.settings.update'), [
                'email_whitelist_enabled' => '1',
                'email_whitelist_enforce_on_login' => '0',
                'email_whitelist_domains' => '[]',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email_whitelist_domains']);

        // Invalid domain syntax fails validation
        $this->actingAs($admin)
            ->postJson(route('admin.settings.update'), [
                'email_whitelist_enabled' => '1',
                'email_whitelist_enforce_on_login' => '1',
                'email_whitelist_domains' => json_encode(['gmail.com', 'not-a-domain']),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email_whitelist_domains']);

        // Valid domains save normalized JSON & toggles (Admin v1 AJAX path)
        $this->actingAs($admin)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->postJson(route('admin.settings.update'), [
                'email_whitelist_enabled' => '1',
                'email_whitelist_enforce_on_login' => '1',
                'email_whitelist_domains' => json_encode(['@Gmail.com', 'outlook.com', 'gmail.com']),
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSame('1', Setting::get('email_whitelist_enabled'));
        $this->assertSame('1', Setting::get('email_whitelist_enforce_on_login'));
        $this->assertSame('["gmail.com","outlook.com"]', Setting::get('email_whitelist_domains'));

        // Admin v2 standard form POST redirects back with success
        $this->flushHeaders()
            ->actingAs($admin)
            ->from(route('admin.settings.index'))
            ->post(route('admin.settings.update'), [
                'email_whitelist_enabled' => '1',
                'email_whitelist_enforce_on_login' => '0',
                'email_whitelist_domains' => json_encode(['icloud.com']),
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success');

        $this->assertSame('0', Setting::get('email_whitelist_enforce_on_login'));
        $this->assertSame('["icloud.com"]', Setting::get('email_whitelist_domains'));
    }

    public function test_web_full_registration_enforces_email_whitelist(): void
    {
        Mail::fake();
        Setting::set('otp_method', 'email');
        $this->enableWhitelist(['gmail.com']);

        // Disallowed domain is rejected before sending OTP or creating user
        $this->postJson(route('web.register.request.otp'), [
            'first_name' => 'Ali',
            'last_name' => 'Saleh',
            'email' => 'ali@yahoo.com',
            'phone' => '512345678',
            'country_code' => '+966',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertStatus(422);

        $this->assertDatabaseMissing('users', ['email' => 'ali@yahoo.com']);
        Mail::assertNothingQueued();

        // Whitelisted domain succeeds
        $this->postJson(route('web.register.request.otp'), [
            'first_name' => 'Ali',
            'last_name' => 'Saleh',
            'email' => 'ali@gmail.com',
            'phone' => '512345678',
            'country_code' => '+966',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('users', ['email' => 'ali@gmail.com']);
        Mail::assertQueued(OtpMail::class);
    }

    public function test_web_guest_otp_enforces_email_whitelist(): void
    {
        Mail::fake();
        Setting::set('otp_method', 'email');
        $this->enableWhitelist(['gmail.com']);

        $this->postJson(route('web.request.otp'), [
            'email' => 'guest@hotmail.com',
        ])->assertStatus(422);

        $this->assertDatabaseMissing('users', ['email' => 'guest@hotmail.com']);
        Mail::assertNothingQueued();

        $this->postJson(route('web.request.otp'), [
            'email' => 'guest@gmail.com',
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('users', ['email' => 'guest@gmail.com']);
        Mail::assertQueued(OtpMail::class);
    }

    public function test_web_login_enforcement_respects_toggle_and_exempts_admin_and_agent(): void
    {
        $customer = $this->createUser([
            'email' => 'oldcustomer@yahoo.com',
            'user_type' => User::TYPE_CUSTOMER,
        ]);
        $admin = $this->createUser([
            'email' => 'boss@company.com',
            'user_type' => User::TYPE_ADMIN,
        ]);
        $agent = $this->createUser([
            'email' => 'agent@agency.sa',
            'user_type' => User::TYPE_AGENT,
        ]);

        // Whitelist enabled, login enforcement OFF -> existing customer CAN log in
        $this->enableWhitelist(['gmail.com'], false);
        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'Password123!',
        ])->assertRedirect();
        $this->assertAuthenticatedAs($customer);
        $this->post('/logout');

        // Login enforcement ON -> customer with disallowed email CANNOT log in
        $this->enableWhitelist(['gmail.com'], true);
        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'Password123!',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Admin with company domain CAN still log in
        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'Password123!',
        ])->assertRedirect(route('admin.dashboard', absolute: false));
        $this->assertAuthenticatedAs($admin);
        $this->post('/logout');

        // Agent with agency domain CAN still log in
        $this->post('/login', [
            'email' => $agent->email,
            'password' => 'Password123!',
        ])->assertRedirect(route('agent.dashboard', absolute: false));
        $this->assertAuthenticatedAs($agent);
    }

    public function test_web_profile_completion_enforces_email_whitelist(): void
    {
        $guest = $this->createUser([
            'email' => '500000001@guest.flyvio.com',
            'is_guest' => true,
        ]);

        $this->enableWhitelist(['gmail.com']);

        $this->actingAs($guest)
            ->post(route('profile.complete.submit'), [
                'first_name' => 'Guest',
                'last_name' => 'User',
                'email' => 'guest@yahoo.com',
            ])
            ->assertSessionHasErrors('email');

        $this->actingAs($guest)
            ->post(route('profile.complete.submit'), [
                'first_name' => 'Guest',
                'last_name' => 'User',
                'email' => 'guest.valid@gmail.com',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame('guest.valid@gmail.com', $guest->fresh()->email);
    }

    public function test_api_endpoints_and_app_settings_enforce_and_expose_whitelist(): void
    {
        Mail::fake();
        $this->enableWhitelist(['gmail.com'], true);

        // /api/app-settings exposes whitelist config
        $this->getJson('/api/app-settings')
            ->assertOk()
            ->assertJsonPath('data.email_whitelist_enabled', true)
            ->assertJsonPath('data.email_whitelist_enforce_on_login', true)
            ->assertJsonPath('data.allowed_email_domains', ['gmail.com']);

        // /api/register rejects disallowed domain
        $this->postJson('/api/register', [
            'first_name' => 'Api',
            'last_name' => 'User',
            'email' => 'api@yahoo.com',
            'phone' => '555111222',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertStatus(422);

        // /api/register allows whitelisted domain
        $this->postJson('/api/register', [
            'first_name' => 'Api',
            'last_name' => 'User',
            'email' => 'api@gmail.com',
            'phone' => '555111222',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertOk();

        // /api/phone/request-otp with email method enforces whitelist
        Setting::set('otp_method', 'email');
        $this->postJson('/api/phone/request-otp', [
            'email' => 'blocked@outlook.com',
        ])->assertStatus(422);

        $this->postJson('/api/phone/request-otp', [
            'email' => 'allowed@gmail.com',
        ])->assertOk();

        // /api/profile/complete enforces whitelist
        $guest = $this->createUser([
            'email' => '555999000@guest.flyvio.com',
            'is_guest' => true,
        ]);
        Sanctum::actingAs($guest);

        $this->postJson('/api/profile/complete', [
            'first_name' => 'Api',
            'last_name' => 'Guest',
            'email' => 'guest@yahoo.com',
        ])->assertStatus(422);

        $this->postJson('/api/profile/complete', [
            'first_name' => 'Api',
            'last_name' => 'Guest',
            'email' => 'apiguest@gmail.com',
        ])->assertOk();

        // /api/login blocks disallowed customer when login enforcement is ON
        $oldCustomer = $this->createUser([
            'email' => 'legacy@yahoo.com',
            'user_type' => User::TYPE_CUSTOMER,
        ]);
        $this->postJson('/api/login', [
            'email' => $oldCustomer->email,
            'password' => 'Password123!',
            'fcm_token' => 'token123',
            'device_type' => 'android',
        ])->assertStatus(403);
    }

    public function test_disabled_whitelist_allows_any_valid_email_domain(): void
    {
        Mail::fake();
        Setting::set('otp_method', 'email');
        Setting::set('email_whitelist_enabled', '0');
        Setting::set('email_whitelist_domains', json_encode(['gmail.com']));

        $this->postJson(route('web.register.request.otp'), [
            'first_name' => 'Open',
            'last_name' => 'User',
            'email' => 'open@customdomain.org',
            'phone' => '511223344',
            'country_code' => '+966',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertOk()->assertJson(['success' => true]);
    }

    public function test_profile_update_enforces_whitelist_for_customers_only(): void
    {
        $this->enableWhitelist(['gmail.com']);

        $customer = $this->createUser([
            'email' => 'cust@gmail.com',
            'user_type' => User::TYPE_CUSTOMER,
        ]);

        $this->actingAs($customer)
            ->patchJson(route('profile.update'), [
                'first_name' => 'Cust',
                'last_name' => 'One',
                'email' => 'cust@yahoo.com',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        $admin = $this->createUser([
            'email' => 'admin@company.com',
            'user_type' => User::TYPE_ADMIN,
        ]);

        $this->actingAs($admin)
            ->patchJson(route('profile.update'), [
                'first_name' => 'Admin',
                'last_name' => 'User',
                'email' => 'admin2@company.com',
            ])
            ->assertOk();

        $this->assertSame('admin2@company.com', $admin->fresh()->email);
    }

    public function test_admin_settings_and_auth_views_render_cleanly(): void
    {
        $this->enableWhitelist(['gmail.com', 'outlook.com'], true);

        $registerHtml = view('auth.register')->render();
        $this->assertStringContainsString('@gmail.com, @outlook.com', $registerHtml);

        $loginHtml = view('auth.login', ['errors' => new \Illuminate\Support\ViewErrorBag()])->render();
        $this->assertStringContainsString('email_input', $loginHtml);

        $admin = $this->createUser([
            'email' => 'admin@company.com',
            'user_type' => User::TYPE_ADMIN,
        ]);
        $perm = Permission::firstOrCreate(['name' => 'manage settings']);
        $admin->givePermissionTo($perm);

        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('email_whitelist_enabled', false)
            ->assertSee('email_whitelist_enforce_on_login', false)
            ->assertSee('email_whitelist_domains_input', false);
    }
}
