<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckBookingOperationsLock;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BookingOperationsLockTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropAllTables();

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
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
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('action');
            $table->string('auditable_type')->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function test_middleware_allows_requests_when_unlocked(): void
    {
        Setting::set('booking_operations_lock', '0');

        $middleware = new CheckBookingOperationsLock();
        $request = Request::create('/flights/results', 'GET');

        $response = $middleware->handle($request, fn () => response('OK', 200));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('OK', $response->getContent());
    }

    public function test_middleware_blocks_web_and_api_for_everyone_including_admin(): void
    {
        Setting::set('booking_operations_lock', '1');
        Setting::set('booking_operations_lock_message_ar', 'صيانة مؤقتة مخصصة');
        Setting::set('booking_operations_lock_message_en', 'Custom temporary maintenance');

        $admin = User::create([
            'first_name' => 'Admin',
            'last_name' => 'User',
            'email' => 'admin@flyvio.test',
            'password' => Hash::make('secret'),
            'user_type' => User::TYPE_ADMIN,
            'status' => 'active',
        ]);

        $middleware = new CheckBookingOperationsLock();

        // API request by admin must still be blocked (503 JSON)
        app()->setLocale('en');
        $apiReq = Request::create('/api/flights/search', 'POST');
        $apiReq->setUserResolver(fn () => $admin);
        $apiRes = $middleware->handle($apiReq, fn () => response('OK', 200));

        $this->assertSame(503, $apiRes->getStatusCode());
        $payload = json_decode($apiRes->getContent(), true);
        $this->assertTrue($payload['error']);
        $this->assertSame('OPERATIONS_LOCKED', $payload['code']);
        $this->assertSame('Custom temporary maintenance', $payload['message']);

        // Web request by admin must still be blocked (503 HTML)
        app()->setLocale('ar');
        $webReq = Request::create('/flights/results', 'GET');
        $webReq->setUserResolver(fn () => $admin);
        $webRes = $middleware->handle($webReq, fn () => response('OK', 200));

        $this->assertSame(503, $webRes->getStatusCode());
        $this->assertStringContainsString('صيانة مؤقتة مخصصة', $webRes->getContent());
    }

    public function test_app_settings_api_exposes_operations_lock_status(): void
    {
        Setting::set('booking_operations_lock', '1');
        Setting::set('booking_operations_lock_message_en', 'Paused for upgrade');
        app()->setLocale('en');

        $response = $this->getJson('/api/app-settings');

        $response->assertOk()
            ->assertJsonPath('data.booking_operations_lock', true)
            ->assertJsonPath('data.booking_operations_lock_message', 'Paused for upgrade');
    }

    public function test_locked_routes_have_operations_lock_while_cancellations_and_verify_stay_open(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes());

        $findRoute = fn (string $method, string $uri) => $routes->first(
            fn ($r) => in_array($method, $r->methods(), true) && ltrim($r->uri(), '/') === ltrim($uri, '/')
        );

        $mustBeLocked = [
            ['GET', 'flights/results'],
            ['POST', 'flights/book'],
            ['GET', 'flights/payment/{booking_id}'],
            ['GET', 'hotels/results'],
            ['POST', 'hotels/book'],
            ['GET', 'hotels/payment/{booking_id}'],
            ['GET', 'book-trip/form'],
            ['POST', 'book-trip'],
            ['GET', 'trips/payment/{booking_id}'],
            ['GET', 'payments/checkout/{booking_id}/{method}'],
            ['POST', 'payments/initiate'],
            ['POST', 'payments/bank-transfer'],
            ['POST', 'api/flights/search'],
            ['POST', 'api/flights/book'],
            ['POST', 'api/flights/order-ticket'],
            ['POST', 'api/hotels/search'],
            ['POST', 'api/hotels/book'],
            ['POST', 'api/v1/trips/book'],
            ['POST', 'api/payment/initiate'],
            ['POST', 'api/insurance/quote'],
        ];

        foreach ($mustBeLocked as [$method, $uri]) {
            $route = $findRoute($method, $uri);
            $this->assertNotNull($route, "Route [{$method} {$uri}] should exist.");
            $this->assertContains(
                'operations.lock',
                $route->gatherMiddleware(),
                "Route [{$method} {$uri}] must have operations.lock middleware."
            );
        }

        $mustStayOpen = [
            ['POST', 'payments/verify'],
            ['GET', 'payments/success'],
            ['GET', 'payments/failure'],
            ['POST', 'api/payment/verify'],
            ['POST', 'api/flights/cancel'],
            ['POST', 'api/hotels/cancel'],
            ['GET', 'flights'],
            ['GET', 'hotels'],
            ['GET', 'trips'],
        ];

        foreach ($mustStayOpen as [$method, $uri]) {
            $route = $findRoute($method, $uri);
            $this->assertNotNull($route, "Route [{$method} {$uri}] should exist.");
            $this->assertNotContains(
                'operations.lock',
                $route->gatherMiddleware(),
                "Route [{$method} {$uri}] must remain open when operations lock is enabled."
            );
        }
    }
}
