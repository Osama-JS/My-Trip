<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trust reverse proxy / Cloudflare headers so $request->ip() reflects the real client IP for rate limiting
        $middleware->trustProxies(at: env('TRUSTED_PROXIES', '*'));

        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\AdminVersionMiddleware::class,
            \App\Http\Middleware\TrackLivePresence::class,
        ]);
        $middleware->api(append: [
            'throttle:api',
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\EnsureActiveUser::class,
            \App\Http\Middleware\LogApiRequests::class,
            \App\Http\Middleware\TrackLivePresence::class,
        ]);
        $middleware->alias([
           'isAdmin' => \App\Http\Middleware\IsAdmin::class,
            'isCustomer' => \App\Http\Middleware\IsCustomer::class,
            'isAgent' => \App\Http\Middleware\IsAgent::class,
            'operations.lock' => \App\Http\Middleware\CheckBookingOperationsLock::class,
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, \Illuminate\Http\Request $request) {
            if ($request->is('ocr/passport') || $request->is('api/ocr/passport')) {
                $isAr = app()->getLocale() === 'ar'
                    || str_starts_with(strtolower((string) $request->header('Accept-Language', '')), 'ar');

                $ocrAuthMessage = $isAr
                    ? 'يجب تسجيل الدخول أولاً لاستخدام ميزة قراءة جواز السفر بالذكاء الاصطناعي. يمكنك تسجيل الدخول أو إدخال بيانات المسافر يدوياً.'
                    : 'Please sign in first to use AI passport scanning. You can log in or enter passenger details manually.';

                if ($request->is('api/*')) {
                    return response()->json([
                        'error' => true,
                        'message' => $ocrAuthMessage,
                        'data' => ['requires_login' => true],
                    ], 401);
                }

                return response()->json([
                    'success' => false,
                    'requires_login' => true,
                    'login_url' => route('login'),
                    'message' => $ocrAuthMessage,
                ], 401);
            }
        });

        $exceptions->render(function (\Throwable $e, \Illuminate\Http\Request $request) {
            if ($request->is('api/*')) {
                $status = 500;
                $message = $e->getMessage() ?: 'Server Error';

                if ($e instanceof \Illuminate\Validation\ValidationException) {
                    $status = 422;
                    $message = __('Validation failed.');
                    return response()->json([
                        'error' => true,
                        'message' => $message,
                        'data' => $e->errors(),
                    ], $status);
                }

                if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpException) {
                    $status = $e->getStatusCode();
                } elseif ($e instanceof \Illuminate\Auth\AuthenticationException) {
                    $status = 401;
                    $message = __('Unauthenticated.');
                } elseif ($e instanceof \Illuminate\Auth\Access\AuthorizationException) {
                    $status = 403;
                    $message = __('Forbidden.');
                }

                // Map 408 Timeout if caught
                if ($status == 408) {
                    $message = __('Request timeout.');
                }

                // Never leak raw exception / SQL / stack details in production 5xx responses
                if ($status >= 500 && !config('app.debug')) {
                    $message = __('An unexpected server error occurred.');
                }

                return response()->json([
                    'error' => true,
                    'message' => $message,
                    'data' => null,
                ], $status);
            }
        });
    })->create();
