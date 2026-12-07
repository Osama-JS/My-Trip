<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class FlightBookingConfirmedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public Booking $booking;
    public ?string $voucherRelativePath;

    /**
     * Create a new message instance.
     */
    public function __construct(Booking $booking, ?string $voucherRelativePath = null)
    {
        $this->booking = $booking;
        $this->voucherRelativePath = $voucherRelativePath;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $ref = $this->booking->pnr_code ?: ($this->booking->booking_reference ?: '#' . $this->booking->id);
        $subject = 'FlyVio Flight Booking Confirmation - Ref #' . $ref;

        return new Envelope(
            subject: $subject,
            using: [
                function ($message) {
                    $message->getHeaders()
                        ->addTextHeader('X-Auto-Response-Suppress', 'All')
                        ->addTextHeader('Auto-Submitted', 'auto-generated')
                        ->addTextHeader('X-Mailer', 'FlyVio System');
                }
            ]
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.flight_booking_confirmed',
            text: 'emails.flight_booking_confirmed_text',
            with: [
                'booking' => $this->booking,
            ]
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        $attachments = [];

        if ($this->voucherRelativePath && Storage::disk('public')->exists($this->voucherRelativePath)) {
            $fullPath = Storage::disk('public')->path($this->voucherRelativePath);
            $fileName = 'Flight-ETicket-' . ($this->booking->pnr_code ?: ($this->booking->booking_reference ?: $this->booking->id)) . '.pdf';

            $attachments[] = Attachment::fromPath($fullPath)
                ->as($fileName)
                ->withMime('application/pdf');
        }

        return $attachments;
    }
}
