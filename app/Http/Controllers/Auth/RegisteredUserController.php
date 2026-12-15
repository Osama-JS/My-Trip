<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\AllowedEmailDomain;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(Request $request)
    {
        if ($safeReturn = \App\Helpers\SafeRedirect::sanitize($request->query('return_url'))) {
            session(['url.intended' => $safeReturn]);
        }

        if (\App\Models\Setting::get('auth_maintenance_mode') == '1') {
            $secret = \App\Models\Setting::get('auth_maintenance_secret');
            
            // We no longer store it in the session
        }

        return view('auth.register');
    }

    /**
     * Request OTP for full registration.
     */
    public function requestOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'first_name'   => ['required', 'string', 'max:100'],
            'last_name'    => ['required', 'string', 'max:100'],
            'email'        => ['required', 'string', 'lowercase', 'email', 'max:255', new AllowedEmailDomain()],
            'phone'        => ['required', 'string', 'max:20'],
            'country_code' => ['required', 'string', 'max:10'],
            'password'     => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $phone = ltrim($request->phone, '0');
        $countryCode = '+' . ltrim($request->country_code, '+');
        $fullPhone = ltrim($countryCode, '+') . $phone;

        // Check if user already exists
        $user = User::where('phone', $phone)->where('country_code', $countryCode)->first();
        $emailExists = User::where('email', $request->email)->where('id', '!=', $user?->id)->exists();

        if ($emailExists) {
            return response()->json(['success' => false, 'message' => __('Email is already registered.')], 422);
        }

        if ($user && !$user->is_guest && $user->status === 'active') {
            return response()->json(['success' => false, 'message' => __('Phone number is already registered.')], 422);
        }

        $otpMethod = \App\Models\Setting::get('otp_method', 'whatsapp');
        $expiresAt = Carbon::now()->addMinutes(10);

        if ($otpMethod === 'email') {
            $verificationId = \App\Helpers\OtpSecurity::generate();
        } else {
            $whatsAppService = new WhatsAppService();
            $verificationId = $whatsAppService->startVerification($fullPhone);

            if (!$verificationId) {
                return response()->json(['success' => false, 'message' => __('Failed to send OTP. Please try again later.')], 500);
            }
        }

        if (!$user) {
            $user = User::create([
                'first_name'     => $request->first_name,
                'last_name'      => $request->last_name,
                'email'          => strtolower(trim($request->email)),
                'phone'          => $phone,
                'country_code'   => $countryCode,
                'password'       => Hash::make($request->password),
                'user_type'      => User::TYPE_CUSTOMER,
                'is_guest'       => false,
                'status'         => 'pending',
                'otp_code'       => $verificationId, // Store plain verification_id
                'otp_expires_at' => $expiresAt,
            ]);
        } else {
            // Upgrade guest or update pending user
            $user->first_name     = $request->first_name;
            $user->last_name      = $request->last_name;
            $user->email          = strtolower(trim($request->email));
            $user->password       = Hash::make($request->password);
            $user->is_guest       = false;
            $user->status         = 'pending';
            $user->otp_code       = $verificationId; // Store plain verification_id
            $user->otp_expires_at = $expiresAt;
            $user->save();
        }

        if ($otpMethod === 'email') {
            try {
                \Illuminate\Support\Facades\Mail::to($user->email)->queue(new \App\Mail\OtpMail($verificationId));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error("Register Email OTP Failed: " . $e->getMessage(), [
                    'exception' => get_class($e),
                    'email' => $user->email,
                    'mailer' => config('mail.default'),
                    'queue_connection' => config('queue.default'),
                ]);
                return response()->json(['success' => false, 'message' => __('Failed to send OTP email. Please try again later.')], 500);
            }
        }

        return response()->json(['success' => true]);
    }

    /**
     * Verify OTP for full registration.
     */
    public function verifyOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone'        => 'required|string',
            'country_code' => 'required|string',
            'otp_code'     => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => __('Validation failed.')], 422);
        }

        $phone = ltrim($request->phone, '0');
        $countryCode = '+' . ltrim($request->country_code, '+');
        $user = User::where('phone', $phone)->where('country_code', $countryCode)->first();

        if (!$user) {
            return response()->json(['success' => false, 'message' => __('User not found.')], 404);
        }

        if (!$user->otp_code || !$user->otp_expires_at || $user->otp_expires_at->isPast()) {
            return response()->json(['success' => false, 'message' => __('OTP expired or invalid.')], 422);
        }

        $otpMethod = \App\Models\Setting::get('otp_method', 'whatsapp');

        if ($otpMethod === 'email') {
            if (!\App\Helpers\OtpSecurity::verify($user, (string) $request->otp_code)) {
                return response()->json(['success' => false, 'message' => __('Invalid or expired OTP.')], 422);
            }
            $isApproved = true;
        } else {
            $whatsAppService = new WhatsAppService();
            $isApproved = $whatsAppService->checkVerification($user->otp_code, $request->otp_code);
            if (!$isApproved) {
                \App\Helpers\OtpSecurity::recordFailure($user);
            } else {
                \App\Helpers\OtpSecurity::clearFailures($user);
            }
        }

        if (!$isApproved) {
            return response()->json(['success' => false, 'message' => __('Invalid OTP.')], 422);
        }

        $user->phone_verified_at = Carbon::now();
        $user->email_verified_at = Carbon::now();
        $user->status = 'active';
        $user->otp_code = null;
        $user->otp_expires_at = null;
        $user->is_guest = false;
        $user->save();

        app(\App\Services\WalletService::class)->getOrCreateWallet($user->id);

        if (!empty($user->email) && !str_ends_with($user->email, '@guest.flyvio.com')) {
            app(\App\Services\MailService::class)->sendWelcomeEmail($user);
        }

        Auth::login($user, true);

        if ($safeReturn = \App\Helpers\SafeRedirect::sanitize($request->input('return_url'))) {
            session(['url.intended' => $safeReturn]);
        }

        $redirectUrl = \App\Helpers\SafeRedirect::sanitize(
            session()->pull('url.intended'),
            route('customer.dashboard')
        );
        return response()->json(['success' => true, 'redirect' => $redirectUrl]);
    }
}
