<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class HotelBooking extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'hotel_name',
        'hotel_id',
        'city_name',
        'country_name',
        'check_in',
        'check_out',
        'rooms',
        'adults',
        'childs',
        'total_price',
        'currency',
        'status',
        'reference_num',
        'supplier_confirmation_num',
        'cancellation_policy',
        'cancellation_fee',
        'refund_amount',
        'cancelled_at',
        'cancel_reference_num',
        'cancellation_reason',
        'contact_email',
        'contact_phone',
        'provider_price',
        'platform_profit',
        'session_id',
        'product_id',
        'token_id',
        'pax_details',
        'room_name',
        'board_type',
        'rate_basis_id',
        'payment_method',
        'invoice_path',
        'insurance_policy_id',
        'insurance_quote_id',
        'insurance_amount',
    ];

    protected $casts = [
        'check_in' => 'date',
        'check_out' => 'date',
        'pax_details' => 'array',
        'total_price' => 'decimal:2',
        'cancellation_fee' => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'cancelled_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function passengers(): HasMany
    {
        return $this->hasMany(BookingPassenger::class, 'hotel_booking_id');
    }

    public function insurancePolicy()
    {
        return $this->hasOne(InsurancePolicy::class, 'hotel_booking_id');
    }

    public function insuranceQuote(): BelongsTo
    {
        return $this->belongsTo(InsuranceQuote::class, 'insurance_quote_id');
    }
}

