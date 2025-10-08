<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'address',
        'city',
        'state',
        'postal_code',
        'country',
        'preferences',
        'date_of_birth',
        'gender',
        'notes',
        'lifetime_value',
        'last_booking_at',
    ];

    protected $casts = [
        'preferences' => 'array',
        'date_of_birth' => 'date',
        'last_booking_at' => 'datetime',
        'lifetime_value' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'client_id', 'user_id');
    }
}
