<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WalletTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'wallet_id',
        'type',
        'amount',
        'balance_before',
        'balance_after',
        'description',
        'reference_type',
        'reference_id',
        'created_by',
        'ip_address',
    ];

    protected $casts = [
        'amount' => 'decimal:4',
        'balance_before' => 'decimal:4',
        'balance_after' => 'decimal:4',
    ];

    /**
     * Financial ledger immutability: wallet transactions are append-only
     * and must never be modified or deleted in-place.
     */
    protected static function booted(): void
    {
        static::updating(function () {
            throw new \LogicException('Wallet transactions are immutable and cannot be updated.');
        });

        static::deleting(function () {
            throw new \LogicException('Wallet transactions are immutable and cannot be deleted.');
        });
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }

    public function reference()
    {
        return $this->morphTo();
    }
}
