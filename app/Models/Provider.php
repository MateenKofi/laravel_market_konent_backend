<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Provider extends Model
{
    use HasFactory;

    const VERIFICATION_STATUS_PENDING = 'pending';
    const VERIFICATION_STATUS_VERIFIED = 'verified';
    const VERIFICATION_STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'user_id',
        'business_name',
        'business_type',
        'registration_number',
        'verification_status',
        'region',
        'city',
        'website',
        'description',
        'tax_number',
        'logo',
        'business_certificate',
        'id_card',
        'verified_at',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function staff(): HasMany
    {
        return $this->hasMany(Staff::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function bankAccounts(): HasMany
    {
        return $this->hasMany(BankAccount::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class);
    }

    public function isVerified(): bool
    {
        return $this->verification_status === self::VERIFICATION_STATUS_VERIFIED;
    }

    public function isPending(): bool
    {
        return $this->verification_status === self::VERIFICATION_STATUS_PENDING;
    }

    public function isRejected(): bool
    {
        return $this->verification_status === self::VERIFICATION_STATUS_REJECTED;
    }
}
