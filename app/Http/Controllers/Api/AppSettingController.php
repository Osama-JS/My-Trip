<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\EmailWhitelistService;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class AppSettingController extends Controller
{
    #[OA\Get(
        path: "/api/app-settings",
        summary: "Get app configuration and status",
        operationId: "getAppSettings",
        description: "Returns the current app settings including maintenance mode, minimum required version, and app store links.",
        tags: ["System"],
        parameters: [
            new OA\Parameter(
                name: "Accept-Language",
                in: "header",
                description: "The language of the response (ar, en)",
                required: false,
                schema: new OA\Schema(type: "string", default: "en", enum: ["en", "ar"])
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "App settings retrieved successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "App settings retrieved successfully."),
                        new OA\Property(property: "data", type: "object", properties: [
                            new OA\Property(property: "maintenance_mode", type: "boolean", example: false),
                            new OA\Property(property: "app_min_version", type: "string", example: "1.0.0"),
                            new OA\Property(property: "android_url", type: "string", example: "https://play.google.com/..."),
                            new OA\Property(property: "ios_url", type: "string", example: "https://apps.apple.com/..."),
                            new OA\Property(property: "site_name", type: "string", example: "My Trip"),
                            new OA\Property(property: "otp_method", type: "string", example: "whatsapp", description: "The method used for OTP verification (whatsapp or email)")
                        ])
                    ]
                )
            )
        ]
    )]
    public function index()
    {
        $whitelist = app(EmailWhitelistService::class);

        $settings = [
            'maintenance_mode' => (bool) Setting::get('maintenance_mode', '0'),
            'app_min_version' => Setting::get('app_min_version', '1.0.0'),
            'android_url' => Setting::get('android_url', ''),
            'ios_url' => Setting::get('ios_url', ''),
            'site_name' => app()->getLocale() == 'ar' ? Setting::get('site_name_ar') : Setting::get('site_name_en'),
            'otp_method' => Setting::get('otp_method', 'whatsapp'),
            'allow_manual_passport_edit' => (bool) Setting::get('allow_manual_passport_edit', '1'),
            'dev_mode_banner_status' => (bool) Setting::get('dev_mode_banner_status', '0'),
            'dev_mode_banner_text' => app()->getLocale() == 'ar' ? Setting::get('dev_mode_banner_text_ar', 'الموقع قيد التطوير والتجربة') : Setting::get('dev_mode_banner_text_en', 'The site is under development and testing'),
            'insurance_enabled' => Setting::get('insurance_enabled', '1') === '1',
            'booking_operations_lock' => \App\Http\Middleware\CheckBookingOperationsLock::isLocked(),
            'booking_operations_lock_message' => \App\Http\Middleware\CheckBookingOperationsLock::getMessage(),
            'email_whitelist_enabled' => $whitelist->isEnabled(),
            'email_whitelist_enforce_on_login' => $whitelist->isLoginEnforced(),
            'allowed_email_domains' => $whitelist->getAllowedDomains(),
        ];

        return $this->apiResponse(false, __('App settings retrieved successfully.'), $settings);
    }
}
