<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProviderBankAccount extends Model
{
    use HasFactory;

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
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }
}