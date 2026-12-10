<?php

namespace App\Services;

use App\Models\User;
use App\Mail\OtpMail;
use App\Mail\WelcomeMail;
use App\Mail\PasswordResetMail;
use App\Mail\AnnouncementMail;
use App\Mail\BookingCancelledRefundedMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class MailService
{
    /**
     * Send Verification OTP to user.
     */
    public function sendVerificationOtp(User $user, int|string $otp): void
    {
        try {
            Mail::to($user->email)->queue(new OtpMail((string) $otp));
        } catch (\Throwable $e) {
            Log::error("Failed to send verification OTP to {$user->email}: " . $e->getMessage(), [
                'exception' => get_class($e),
            ]);
        }
    }

    /**
     * Send Password Reset OTP to user.
     */
    public function sendPasswordResetOtp(User $user, int|string $otp): void
    {
        try {
            Mail::to($user->email)->queue(new PasswordResetMail($otp));
        } catch (\Throwable $e) {
            Log::error("Failed to send password reset OTP to {$user->email}: " . $e->getMessage(), [
                'exception' => get_class($e),
            ]);
        }
    }

    /**
     * Send Welcome Email to user.
     */
    public function sendWelcomeEmail(User $user): void
    {
        try {
            Mail::to($user->email)->queue(new WelcomeMail($user->name));
        } catch (\Throwable $e) {
            Log::error("Failed to send welcome email to {$user->email}: " . $e->getMessage(), [
                'exception' => get_class($e),
            ]);
        }
    }

    /**
     * Send custom announcement to user.
     */
    public function sendAnnouncement(User $user, string $title, string $content, string $buttonUrl = null, string $buttonText = null): void
    {
        try {
            Mail::to($user->email)->queue(new AnnouncementMail($title, $content, $buttonUrl, $buttonText));
        } catch (\Throwable $e) {
            Log::error("Failed to send announcement to {$user->email}: " . $e->getMessage(), [
                'exception' => get_class($e),
            ]);
        }
    }

    /**
     * Send booking cancellation & wallet refund notification email to user.
     */
    public function sendBookingCancelledRefundedEmail(
        $user,
        $booking,
        float $refundAmount,
        float $penalty = 0.0,
        ?float $newWalletBalance = null,
        string $bookingType = 'flight',
        ?string $reason = null
    ): void {
        try {
            $recipientEmail = null;
            if ($user && !empty($user->email)) {
                $recipientEmail = $user->email;
            } elseif ($booking && !empty($booking->contact_email)) {
                $recipientEmail = $booking->contact_email;
            } elseif ($booking && isset($booking->flightBooking) && !empty($booking->flightBooking->contact_email)) {
                $recipientEmail = $booking->flightBooking->contact_email;
            }

            if (empty($recipientEmail)) {
                Log::warning("sendBookingCancelledRefundedEmail: No recipient email found for {$bookingType} Booking #{$booking->id}");
                return;
            }

            Mail::to($recipientEmail)->queue(new BookingCancelledRefundedMail(
                $booking,
                $refundAmount,
                $penalty,
                $newWalletBalance,
                $bookingType,
                $reason
            ));

            Log::info("sendBookingCancelledRefundedEmail: Successfully queued cancellation & refund email for {$recipientEmail} for {$bookingType} Booking #{$booking->id}");
        } catch (\Exception $e) {
            Log::error("sendBookingCancelledRefundedEmail: Failed to send cancellation email for {$bookingType} Booking #{$booking->id}: " . $e->getMessage());
        }
    }
}
