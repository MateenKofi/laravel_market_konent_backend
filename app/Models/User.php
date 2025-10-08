<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable, HasRoles;

    protected $guard_name = 'api';

    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'role',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Scope a query to only include active users.
     */
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Deactivate the user instead of deleting.
     */
    public function deactivate()
    {
        $this->update(['status' => self::STATUS_INACTIVE]);
    }

    /**
     * Check if user is active.
     */
    public function isActive()
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * User's profile (additional details)
     */
    public function profile()
    {
        return $this->hasOne(Profile::class);
    }

    /**
     * User's provider profile (if applicable)
     */
    public function provider()
    {
        return $this->hasOne(Provider::class);
    }

    /**
     * User's staff profile (if applicable)
     */
    public function staff()
    {
        return $this->hasOne(Staff::class);
    }

    /**
     * User's client profile (if applicable)
     */
    public function client()
    {
        return $this->hasOne(Client::class);
    }

    /**
     * User's bookings as a client
     */
    public function bookings()
    {
        return $this->hasMany(Booking::class, 'client_id');
    }

    /**
     * Reviews written by this user
     */
    public function reviews()
    {
        return $this->hasMany(Review::class, 'reviewer_id');
    }

    /**
     * Payments made by this user as client
     */
    public function payments()
    {
        return $this->hasMany(Payment::class, 'client_id');
    }

    /**
     * Check if user is a provider
     */
    public function isProvider()
    {
        return $this->role === 'provider';
    }

    /**
     * Check if user is a client
     */
    public function isClient()
    {
        return $this->role === 'client';
    }

    /**
     * Check if user is staff
     */
    public function isStaff()
    {
        return $this->role === 'staff';
    }

}
