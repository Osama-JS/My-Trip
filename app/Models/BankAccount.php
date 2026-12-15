<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BankAccount extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'bank_name',
        'iban',
        'beneficiary_name',
        'account_number',
        'swift_code',
        'currency',
        'branch',
        'logo_path',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the transfers made to this bank account.
     */
    public function transfers()
    {
        return $this->hasMany(BankTransfer::class, 'bank_account_id');
    }
}
