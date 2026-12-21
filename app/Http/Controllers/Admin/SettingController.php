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
        return [
            new Middleware('permission:manage settings'),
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
                'payment_bank_transfer_enabled' => 'nullable|in:0,1',
                'email_whitelist_enabled'          => 'nullable|in:0,1',
                'email_whitelist_enforce_on_login' => 'nullable|in:0,1',
                'email_whitelist_domains'          => 'nullable|string|max:5000',
            ]);

            $data = $request->except(['_token', 'site_logo', 'site_logo_light', 'site_logo_dark', 'site_favicon', 'about_story_image']);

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

            // Update text settings
            foreach ($data as $key => $value) {
                Setting::set($key, $value);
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
