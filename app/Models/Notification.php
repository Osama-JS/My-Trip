<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class Notification extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'type',
        'title',
        'content',
        'icon',
        'user_id',
        'data',
        'is_read',
    ];

    protected $casts = [
        'data' => 'array',
        'is_read' => 'boolean',
    ];

    // ─── Notification Type Constants ───────────────────────

    // Storable types (saved to database)
    const TYPE_BOOKING_CONFIRMED      = 'booking_confirmed';
    const TYPE_BOOKING_CANCELLED      = 'booking_cancelled';
    const TYPE_PAYMENT_SUCCESS        = 'payment_success';
    const TYPE_PAYMENT_FAILED         = 'payment_failed';
    const TYPE_BOOKING_REMINDER       = 'booking_reminder';
    const TYPE_BOOKING_EXPIRY_WARNING = 'booking_expiry_warning';
    const TYPE_FAVORITE_TRIP_UPDATE   = 'favorite_trip_update';
    const TYPE_SUPPORT_REPLY          = 'support_reply';
    const TYPE_WALLET_REFUND          = 'wallet_refund';
    const TYPE_WALLET_TRANSACTION     = 'wallet_transaction';
    const TYPE_TICKET_UPLOADED        = 'ticket_uploaded';
    const TYPE_INSURANCE_ISSUED       = 'insurance_issued';
    const TYPE_ADMIN_ALERT            = 'admin_alert';
    const TYPE_AGENT_BOOKING          = 'agent_booking';

    // Broadcast / announcement types (also stored so web users receive them)
    const TYPE_NEW_TRIP   = 'new_trip';
    const TYPE_PROMOTION  = 'promotion';
    const TYPE_GENERAL    = 'general';

    /**
     * Types that should be persisted in the database.
     */
    const STORABLE_TYPES = [
        self::TYPE_BOOKING_CONFIRMED,
        self::TYPE_BOOKING_CANCELLED,
        self::TYPE_PAYMENT_SUCCESS,
        self::TYPE_PAYMENT_FAILED,
        self::TYPE_BOOKING_REMINDER,
        self::TYPE_BOOKING_EXPIRY_WARNING,
        self::TYPE_FAVORITE_TRIP_UPDATE,
        self::TYPE_SUPPORT_REPLY,
        self::TYPE_WALLET_REFUND,
        self::TYPE_WALLET_TRANSACTION,
        self::TYPE_TICKET_UPLOADED,
        self::TYPE_INSURANCE_ISSUED,
        self::TYPE_ADMIN_ALERT,
        self::TYPE_AGENT_BOOKING,
        self::TYPE_NEW_TRIP,
        self::TYPE_PROMOTION,
        self::TYPE_GENERAL,
    ];

    // ─── Relationships ─────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ─── Scopes ────────────────────────────────────────────

    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    // ─── Helpers ───────────────────────────────────────────

    /**
     * Check if a given notification type should be stored.
     */
    public static function shouldStore(string $type): bool
    {
        return in_array($type, self::STORABLE_TYPES);
    }

    /**
     * Get the icon name/path based on notification type.
     */
    public static function iconForType(string $type): string
    {
        return match ($type) {
            self::TYPE_BOOKING_CONFIRMED      => 'booking_confirmed',
            self::TYPE_BOOKING_CANCELLED      => 'booking_cancelled',
            self::TYPE_PAYMENT_SUCCESS        => 'payment_success',
            self::TYPE_PAYMENT_FAILED         => 'payment_failed',
            self::TYPE_BOOKING_REMINDER       => 'booking_reminder',
            self::TYPE_BOOKING_EXPIRY_WARNING => 'booking_reminder',
            self::TYPE_FAVORITE_TRIP_UPDATE   => 'favorite_update',
            self::TYPE_SUPPORT_REPLY          => 'support',
            self::TYPE_WALLET_REFUND          => 'wallet',
            self::TYPE_WALLET_TRANSACTION     => 'wallet',
            self::TYPE_TICKET_UPLOADED        => 'ticket',
            self::TYPE_INSURANCE_ISSUED       => 'insurance',
            self::TYPE_ADMIN_ALERT            => 'admin_alert',
            self::TYPE_AGENT_BOOKING          => 'booking_confirmed',
            self::TYPE_NEW_TRIP               => 'new_trip',
            self::TYPE_PROMOTION              => 'promotion',
            default                           => 'general',
        };
    }

    /**
     * Check if the notification is unread.
     */
    public function unread(): bool
    {
        return !$this->is_read;
    }

    /**
     * Mark the notification as read.
     */
    public function markAsRead(): bool
    {
        return $this->update(['is_read' => true]);
    }
}
