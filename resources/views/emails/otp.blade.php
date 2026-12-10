@extends('emails.layouts.master')

@section('content')
    @php
        $code = $otp ?? $otpCode ?? '';
    @endphp
    <h2 style="color: #1e293b; margin-top: 0;">Your Verification Code / رمز التحقق الخاص بك</h2>
    <p>Hello,</p>
    <p>Please use the following One-Time Password (OTP) to complete your login or verification on <strong>{{ config('app.name', 'FlyVio') }}</strong>:</p>

    <div class="otp-box">
        {{ $code }}
    </div>

    <p>This code is valid for <strong>10 minutes</strong>. Do not share it with anyone. If you did not request this code, please ignore this email.</p>

    <hr style="border: 0; border-top: 1px solid #e2e8f0; margin: 24px 0;">

    <div dir="rtl" style="text-align: right; font-family: 'Segoe UI', Tahoma, Arial, sans-serif;">
        <p style="margin: 0 0 8px 0;">مرحباً،</p>
        <p style="margin: 0 0 8px 0;">يرجى استخدام رمز التحقق أعلاه لإتمام تسجيل الدخول أو تأكيد حسابك في <strong>{{ config('app.name', 'FlyVio') }}</strong>.</p>
        <p style="margin: 0; color: #64748b; font-size: 13px;">الرمز صالح لمدة <strong>10 دقائق</strong> فقط. إذا لم تطلب هذا الرمز يمكنك تجاهل هذه الرسالة.</p>
    </div>

    <p style="margin-top: 24px;">Best regards,<br>The {{ config('app.name', 'FlyVio') }} Team</p>
@endsection
