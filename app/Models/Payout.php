<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payout extends Model
{
    use HasFactory;

    protected $fillable = [
        'provider_id',
        'amount',
        'payout_date',
        'status',
    ];

    protected $casts = [
        'payout_date' => 'date',
        'amount' => 'decimal:2',
    ];

    /**
     * Get the provider that owns the payout.
     */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }
}