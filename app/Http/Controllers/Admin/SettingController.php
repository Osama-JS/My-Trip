<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Setting;
use App\Services\EmailWhitelistService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\ValidationException;

class SettingController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        $viewAny = implode('|', [
            'settings.access',
            'settings.general.view', 'settings.media.view', 'settings.contact.view',
            'settings.apps.view', 'settings.pricing.view', 'settings.ai.view',
            'settings.payments.view', 'settings.travelopro.view',
            'settings.email_whitelist.view', 'settings.about_us.view',
        ]);
        $editAny = implode('|', [
            'settings.general.edit', 'settings.media.edit', 'settings.contact.edit',
            'settings.apps.edit', 'settings.pricing.edit', 'settings.ai.edit',
            'settings.payments.edit', 'settings.travelopro.edit',
            'settings.email_whitelist.edit', 'settings.about_us.edit',
        ]);

        return [
            new Middleware("permission:{$viewAny}", only: ['index']),
            new Middleware("permission:{$editAny}", only: ['update']),
        ];
    }
    public function index()
    {
        return view('admin.settings.index');
    }

    public function update(Request $request)
    {
        try {
            // Validate request data
            $request->validate([
                'site_logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
                'site_logo_light' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
                'site_logo_dark' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
                'site_favicon' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,ico|max:1024',
                'navbar_brand_display' => 'nullable|in:both,logo_only,name_only',
                'about_story_image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
                'contact_email' => 'nullable|email',
                'contact_address_en' => 'nullable|string|max:255',
                'contact_address_ar' => 'nullable|string|max:255',
                'facebook_url' => 'nullable|url',
                'twitter_url' => 'nullable|url',
                'instagram_url' => 'nullable|url',
                'android_url' => 'nullable|url',
                'ios_url' => 'nullable|url',
                'snapchat_url' => 'nullable|url',
                'tiktok_url' => 'nullable|url',
                'maintenance_mode' => 'nullable|in:0,1',
                'auth_maintenance_mode' => 'nullable|in:0,1',
                'auth_maintenance_secret' => 'nullable|string|max:100',
                'booking_operations_lock' => 'nullable|in:0,1',
                'booking_operations_lock_message_ar' => 'nullable|string|max:1000',
                'booking_operations_lock_message_en' => 'nullable|string|max:1000',
                'flight_margin'      => 'nullable|numeric|min:0',
                'flight_margin_type' => 'nullable|in:percentage,fixed',
                'hotel_margin'       => 'nullable|numeric|min:0',
                'hotel_margin_type'  => 'nullable|in:percentage,fixed',
                'otp_method'         => 'nullable|in:whatsapp,email',
                'ai_passport_prompt' => 'nullable|string',
                'payment_mada_enabled'        => 'nullable|in:0,1',
                'payment_visa_master_enabled' => 'nullable|in:0,1',
                'payment_apple_pay_enabled'   => 'nullable|in:0,1',
                'payment_tabby_enabled'       => 'nullable|in:0,1',
                'payment_tamara_enabled'      => 'nullable|in:0,1',
                'payment_tap_enabled'         => 'nullable|in:0,1',
                'payment_wallet_enabled'      => 'nullable|in:0,1',
                'payment_bank_transfer_enabled' => 'nullable|in:0,1',
                'wallet_topup_min'            => 'nullable|numeric|min:1|max:10000',
                'wallet_topup_max'            => 'nullable|numeric|min:10|max:100000',
                'email_whitelist_enabled'          => 'nullable|in:0,1',
                'email_whitelist_enforce_on_login' => 'nullable|in:0,1',
                'email_whitelist_domains'          => 'nullable|string|max:5000',
                'hyperpay_active_mode'             => 'nullable|in:test,live',
                'hyperpay_test_mode_type'          => 'nullable|in:INTERNAL,EXTERNAL',
                'hyperpay_merchant_url'            => 'nullable|url|max:255',
                'hyperpay_merchant_phone'          => 'nullable|string|max:40',
                'hyperpay_test_base_url'           => 'nullable|string|max:255',
                'hyperpay_test_widget_url'         => 'nullable|string|max:255',
                'hyperpay_test_access_token'       => 'nullable|string|max:500',
                'hyperpay_test_entity_id_mada'     => 'nullable|string|max:120',
                'hyperpay_test_entity_id_visa_master' => 'nullable|string|max:120',
                'hyperpay_test_entity_id_apple'    => 'nullable|string|max:120',
                'hyperpay_test_currency'           => 'nullable|string|max:10',
                'hyperpay_live_base_url'           => 'nullable|string|max:255',
                'hyperpay_live_widget_url'         => 'nullable|string|max:255',
                'hyperpay_live_access_token'       => 'nullable|string|max:500',
                'hyperpay_live_entity_id_mada'     => 'nullable|string|max:120',
                'hyperpay_live_entity_id_visa_master' => 'nullable|string|max:120',
                'hyperpay_live_entity_id_apple'    => 'nullable|string|max:120',
                'hyperpay_live_currency'           => 'nullable|string|max:10',
                'tabby_active_mode'                => 'nullable|in:test,live',
                'tabby_test_base_url'              => 'nullable|string|max:255',
                'tabby_test_public_key'            => 'nullable|string|max:500',
                'tabby_test_secret_key'            => 'nullable|string|max:500',
                'tabby_test_merchant_code'         => 'nullable|string|max:120',
                'tabby_live_base_url'              => 'nullable|string|max:255',
                'tabby_live_public_key'            => 'nullable|string|max:500',
                'tabby_live_secret_key'            => 'nullable|string|max:500',
                'tabby_live_merchant_code'         => 'nullable|string|max:120',
                'tamara_active_mode'               => 'nullable|in:test,live',
                'tamara_test_base_url'             => 'nullable|string|max:255',
                'tamara_test_api_token'            => 'nullable|string|max:2000',
                'tamara_test_notification_key'     => 'nullable|string|max:500',
                'tamara_live_base_url'             => 'nullable|string|max:255',
                'tamara_live_api_token'            => 'nullable|string|max:2000',
                'tamara_live_notification_key'     => 'nullable|string|max:500',
                'travelopro_active_mode'           => 'nullable|in:test,live',
                'travelopro_server_ip'             => 'nullable|ip',
                'travelopro_timeout'               => 'nullable|integer|min:15|max:300',
                'travelopro_test_user_id'          => 'nullable|string|max:200',
                'travelopro_test_password'         => 'nullable|string|max:500',
                'travelopro_test_access'           => 'nullable|string|max:60',
                'travelopro_test_flight_url'       => 'nullable|string|max:255',
                'travelopro_test_hotel_url'        => 'nullable|string|max:255',
                'travelopro_live_user_id'          => 'nullable|string|max:200',
                'travelopro_live_password'         => 'nullable|string|max:500',
                'travelopro_live_access'           => 'nullable|string|max:60',
                'travelopro_live_flight_url'       => 'nullable|string|max:255',
                'travelopro_live_hotel_url'        => 'nullable|string|max:255',
                'admin_confirm_password'           => 'required|string',
            ], [
                'admin_confirm_password.required' => app()->getLocale() == 'ar'
                    ? 'يجب إدخال كلمة مرور المشرف لتأكيد حفظ الإعدادات.'
                    : 'Please enter your admin password to confirm settings changes.',
            ]);

            // Verify authenticated admin's password before mutating ANY setting
            $adminUser = $request->user();
            if (!$adminUser || !\Illuminate\Support\Facades\Hash::check((string) $request->input('admin_confirm_password'), $adminUser->password)) {
                \App\Services\AuditService::log('settings.password_confirmation_failed', null, null, [
                    'actor_email' => $adminUser?->email,
                ]);
                throw ValidationException::withMessages([
                    'admin_confirm_password' => app()->getLocale() == 'ar'
                        ? 'كلمة المرور غير صحيحة. لم يتم حفظ أي تغيير.'
                        : 'Incorrect password. No settings were changed.',
                ]);
            }

            $data = $request->except([
                '_token',
                'admin_confirm_password',
                'site_logo',
                'site_logo_light',
                'site_logo_dark',
                'site_favicon',
                'about_story_image',
                'hyperpay_test_access_token',
                'hyperpay_live_access_token',
                'tabby_test_secret_key',
                'tabby_live_secret_key',
                'tamara_test_api_token',
                'tamara_live_api_token',
                'tamara_test_notification_key',
                'tamara_live_notification_key',
                'travelopro_test_password',
                'travelopro_live_password',
            ]);

            // Normalize Travelopro URLs if supplied
            foreach (['test', 'live'] as $tpMode) {
                $flightKey = "travelopro_{$tpMode}_flight_url";
                $hotelKey = "travelopro_{$tpMode}_hotel_url";
                if (!empty($data[$flightKey])) {
                    $data[$flightKey] = \App\Services\TraveloproConfig::normalizeFlightBaseUrl($data[$flightKey]);
                }
                if (!empty($data[$hotelKey])) {
                    $data[$hotelKey] = \App\Services\TraveloproConfig::normalizeHotelBaseUrl($data[$hotelKey]);
                }
            }

            // Normalize HyperPay URLs if supplied
            foreach (['test', 'live'] as $hpMode) {
                $baseKey = "hyperpay_{$hpMode}_base_url";
                $widgetKey = "hyperpay_{$hpMode}_widget_url";
                if (!empty($data[$baseKey])) {
                    $data[$baseKey] = \App\Services\HyperPayConfig::normalizeBaseUrl($data[$baseKey]);
                }
                if (!empty($data[$widgetKey])) {
                    $data[$widgetKey] = \App\Services\HyperPayConfig::normalizeWidgetUrl($data[$widgetKey]);
                }
            }

            if (
                $request->has('email_whitelist_enabled')
                || $request->has('email_whitelist_enforce_on_login')
                || $request->has('email_whitelist_domains')
            ) {
                $whitelistService = app(EmailWhitelistService::class);
                $parsed = $whitelistService->parseAndValidateDomains($request->input('email_whitelist_domains'));

                if (!empty($parsed['invalid'])) {
                    throw ValidationException::withMessages([
                        'email_whitelist_domains' => __('Invalid email domain format: :domains', [
                            'domains' => implode(', ', $parsed['invalid']),
                        ]),
                    ]);
                }

                $enabled = $request->input('email_whitelist_enabled') === '1' ? '1' : '0';
                $enforceOnLogin = $request->input('email_whitelist_enforce_on_login') === '1' ? '1' : '0';

                if ($enabled === '1' && empty($parsed['domains'])) {
                    throw ValidationException::withMessages([
                        'email_whitelist_domains' => __('Please add at least one allowed email domain before enabling the whitelist.'),
                    ]);
                }

                $data['email_whitelist_enabled'] = $enabled;
                $data['email_whitelist_enforce_on_login'] = $enforceOnLogin;
                $data['email_whitelist_domains'] = json_encode($parsed['domains']);
            }

            $prevLock = Setting::get('booking_operations_lock', '0');
            $prevHpMode = \App\Services\HyperPayConfig::activeMode();
            $prevTabbyMode = \App\Services\PaymentGatewayConfig::activeMode('tabby');
            $prevTamaraMode = \App\Services\PaymentGatewayConfig::activeMode('tamara');
            $prevTpMode = \App\Services\TraveloproConfig::activeMode();

            // Update text settings
            foreach ($data as $key => $value) {
                Setting::set($key, $value);
            }

            // Encrypt and store HyperPay access tokens only if newly provided
            $tokensUpdated = [];
            foreach (['test', 'live'] as $hpMode) {
                $tokenKey = "hyperpay_{$hpMode}_access_token";
                $plainToken = trim((string) $request->input($tokenKey, ''));
                if ($plainToken !== '') {
                    \App\Services\HyperPayConfig::storeEncryptedToken($hpMode, $plainToken);
                    $tokensUpdated[] = $hpMode;
                }
            }

            if (array_key_exists('hyperpay_active_mode', $data) && $data['hyperpay_active_mode'] !== $prevHpMode) {
                \App\Services\AuditService::log('settings.hyperpay_mode_changed', null, [
                    'hyperpay_active_mode' => $prevHpMode,
                ], [
                    'hyperpay_active_mode' => $data['hyperpay_active_mode'],
                ]);
            }

            if (!empty($tokensUpdated)) {
                \App\Services\AuditService::log('settings.hyperpay_tokens_updated', null, null, [
                    'modes_updated' => $tokensUpdated,
                ]);
            }

            // Encrypt and store Tabby & Tamara secrets only if newly provided
            $encryptedKeys = [
                'tabby_test_secret_key',
                'tabby_live_secret_key',
                'tamara_test_api_token',
                'tamara_live_api_token',
                'tamara_test_notification_key',
                'tamara_live_notification_key',
            ];
            $gwSecretsUpdated = [];
            foreach ($encryptedKeys as $secretKey) {
                $plainSecret = trim((string) $request->input($secretKey, ''));
                if ($plainSecret !== '') {
                    \App\Services\PaymentGatewayConfig::storeEncryptedSecret($secretKey, $plainSecret);
                    $gwSecretsUpdated[] = $secretKey;
                }
            }
            if (!empty($gwSecretsUpdated)) {
                \App\Services\AuditService::log('settings.bnpl_secrets_updated', null, null, [
                    'keys_updated' => $gwSecretsUpdated,
                ]);
            }
            if (array_key_exists('tabby_active_mode', $data) && $data['tabby_active_mode'] !== $prevTabbyMode) {
                \App\Services\AuditService::log('settings.tabby_mode_changed', null, [
                    'tabby_active_mode' => $prevTabbyMode,
                ], [
                    'tabby_active_mode' => $data['tabby_active_mode'],
                ]);
            }
            if (array_key_exists('tamara_active_mode', $data) && $data['tamara_active_mode'] !== $prevTamaraMode) {
                \App\Services\AuditService::log('settings.tamara_mode_changed', null, [
                    'tamara_active_mode' => $prevTamaraMode,
                ], [
                    'tamara_active_mode' => $data['tamara_active_mode'],
                ]);
            }

            // Encrypt and store Travelopro passwords only if newly provided
            $tpPasswordsUpdated = [];
            foreach (['test', 'live'] as $tpMode) {
                $plainPass = trim((string) $request->input("travelopro_{$tpMode}_password", ''));
                if ($plainPass !== '') {
                    \App\Services\TraveloproConfig::storeEncryptedPassword($tpMode, $plainPass);
                    $tpPasswordsUpdated[] = $tpMode;
                }
            }
            if (!empty($tpPasswordsUpdated)) {
                \App\Services\AuditService::log('settings.travelopro_passwords_updated', null, null, [
                    'modes_updated' => $tpPasswordsUpdated,
                ]);
            }
            if (array_key_exists('travelopro_active_mode', $data) && $data['travelopro_active_mode'] !== $prevTpMode) {
                \App\Services\AuditService::log('settings.travelopro_mode_changed', null, [
                    'travelopro_active_mode' => $prevTpMode,
                ], [
                    'travelopro_active_mode' => $data['travelopro_active_mode'],
                ]);
            }

            if (array_key_exists('booking_operations_lock', $data) && (string) $data['booking_operations_lock'] !== (string) $prevLock) {
                \App\Services\AuditService::log('settings.booking_operations_lock_changed', null, [
                    'booking_operations_lock' => (string) $prevLock,
                ], [
                    'booking_operations_lock' => (string) $data['booking_operations_lock'],
                    'message_ar' => $data['booking_operations_lock_message_ar'] ?? Setting::get('booking_operations_lock_message_ar'),
                    'message_en' => $data['booking_operations_lock_message_en'] ?? Setting::get('booking_operations_lock_message_en'),
                ]);
            }

            // Handle File Uploads
            $logoPath = $this->handleFileUpload($request, 'site_logo');
            $logoLightPath = $this->handleFileUpload($request, 'site_logo_light');
            $logoDarkPath = $this->handleFileUpload($request, 'site_logo_dark');
            $faviconPath = $this->handleFileUpload($request, 'site_favicon');
            $aboutStoryImagePath = $this->handleFileUpload($request, 'about_story_image');

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => __('Settings updated successfully!'),
                    'logo_url' => $logoPath ? asset($logoPath) : null,
                    'logo_light_url' => $logoLightPath ? asset($logoLightPath) : null,
                    'logo_dark_url' => $logoDarkPath ? asset($logoDarkPath) : null,
                    'favicon_url' => $faviconPath ? asset($faviconPath) : null,
                    'about_story_image_url' => $aboutStoryImagePath ? asset($aboutStoryImagePath) : null,
                ]);
            }

            return redirect()->back()->with('success', __('Settings updated successfully!'));
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => __('An error occurred while updating settings: ') . $e->getMessage(),
                ], 500);
            }
            return redirect()->back()->with('error', __('An error occurred while updating settings.'));
        }
    }

    private function handleFileUpload($request, $key)
    {
        if ($request->hasFile($key)) {
            // Delete old file if exists
            $oldFile = Setting::get($key);
            if ($oldFile && file_exists(public_path($oldFile))) {
                @unlink(public_path($oldFile));
            }

            // Resize & convert to WebP (preserves SVG/ICO)
            $maxWidth = $key === 'site_favicon' ? 128 : ($key === 'about_story_image' ? 1600 : 800);
            $path = app(\App\Services\ImageUploadService::class)->storeInPublicAsWebp(
                $request->file($key),
                'images/settings',
                time() . '_' . $key,
                $maxWidth,
                85
            );

            // Save path to DB
            Setting::set($key, $path);
            return $path;
        }
        return null;
    }
}
