<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BankAccount extends Model
{
    use HasFactory;

    protected $table = 'provider_bank_accounts';

    protected $fillable = [
        'provider_id',
        'account_name',
        'account_number',
        'routing_number',
        'bank_name',
    ];

    /**
     * Get the provider that owns the bank account.
     */
    public function provider()
    {
        return $this->belongsTo(Provider::class);
    }
}
