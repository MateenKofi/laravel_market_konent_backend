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
        'preferred_contact_method',
        'notes',
        'status',
        'last_booking_at',
        'total_bookings',
        'total_spent',
        'average_rating',
    ];

    protected $casts = [
        'last_booking_at' => 'datetime',
        'total_spent' => 'decimal:2',
        'average_rating' => 'decimal:2',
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
