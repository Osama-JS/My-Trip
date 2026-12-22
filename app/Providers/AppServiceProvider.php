<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use App\Http\View\Composers\NotificationViewComposer;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFour();

        // Configure Application-Layer DDoS & Abuse Rate Limiters
        $this->configureRateLimiting();

        // View Composer for notifications in header
        View::composer('partials.header', NotificationViewComposer::class);

        // Share active pages with all views (for footer)
        View::composer('frontend.layouts.app', function ($view) {
            $footer_pages = \App\Models\Page::where('status', true)->select('id', 'slug', 'title_ar', 'title_en')->get();
            $view->with('footer_pages', $footer_pages);
        });

        // Implicitly grant "Super Admin" role all permissions
        \Illuminate\Support\Facades\Gate::before(function ($user, $ability) {
            return $user->hasRole('super-admin') ? true : null;
        });

        // Automatically capture every Eloquent mutation performed in admin sessions
        foreach (['created', 'updated', 'deleted'] as $eventName) {
            \Illuminate\Support\Facades\Event::listen("eloquent.{$eventName}: *", function (string $event, array $payload) use ($eventName) {
                $model = $payload[0] ?? null;
                if ($model instanceof \Illuminate\Database\Eloquent\Model) {
                    \App\Services\AuditService::recordModelEvent($eventName, $model);
                }
            });
        }
    }

    /**
     * Define named rate limiters for critical, expensive, and authentication endpoints.
     */
    protected function configureRateLimiting(): void
    {
        // Baseline global API limiter (generous for mobile app parallel calls, blocks Layer-7 floods)
        RateLimiter::for('api', function (Request $request) {
            $key = $request->user() ? ('user:' . $request->user()->id) : ('ip:' . $request->ip());
            return Limit::perMinute(120)->by('api:' . $key);
        });

        // External webhooks (Meta / Automize)
        RateLimiter::for('webhook', function (Request $request) {
            return Limit::perMinute(60)->by('webhook:' . $request->ip());
        });

        // OTP request / resend: strict per-IP and per-target email/phone limit
        RateLimiter::for('otp-request', function (Request $request) {
            $target = strtolower(trim((string) ($request->input('email') ?? $request->input('phone') ?? 'unknown')));
            return [
                Limit::perMinute(5)->by('otp-req-ip:' . $request->ip()),
                Limit::perMinutes(15, 5)->by('otp-req-target:' . $target),
            ];
        });

        // OTP verification / login brute-force protection
        RateLimiter::for('otp-verify', function (Request $request) {
            $target = strtolower(trim((string) ($request->input('email') ?? $request->input('phone') ?? 'unknown')));
            return [
                Limit::perMinute(5)->by('otp-ver:' . $request->ip() . '|' . $target),
                Limit::perMinute(15)->by('otp-ver-ip:' . $request->ip()),
            ];
        });

        // External supplier search / revalidate / rate rules (prevents Travelopro quota exhaustion & Layer-7 DoS)
        RateLimiter::for('supplier-search', function (Request $request) {
            $key = $request->user() ? ('user:' . $request->user()->id) : ('ip:' . $request->ip());
            return Limit::perMinute(20)->by('supplier:' . $key);
        });

        // AI OCR passport scan (Gemini API quota protection)
        RateLimiter::for('ocr-ai', function (Request $request) {
            $key = $request->user() ? ('user:' . $request->user()->id) : ('ip:' . $request->ip());
            return Limit::perMinute(5)->by('ocr:' . $key);
        });

        // Heavy PDF generation (DomPDF / mPDF CPU exhaustion protection)
        RateLimiter::for('pdf-export', function (Request $request) {
            $key = $request->user() ? ('user:' . $request->user()->id) : ('ip:' . $request->ip());
            return Limit::perMinute(15)->by('pdf:' . $key);
        });

        // Public health status polling
        RateLimiter::for('status-poll', function (Request $request) {
            return Limit::perMinute(20)->by('status:' . $request->ip());
        });

        // Payment checkout / verify / bank-transfer actions
        RateLimiter::for('payment-action', function (Request $request) {
            $key = $request->user() ? ('user:' . $request->user()->id) : ('ip:' . $request->ip());
            return Limit::perMinute(15)->by('payment:' . $key);
        });
    }
}
