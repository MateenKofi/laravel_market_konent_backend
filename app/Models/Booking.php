<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    use HasFactory;

    const STATUS_PENDING = 'pending';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'client_id',
        'provider_id',
        'service_id',
        'status',
        'scheduled_date',
        'start_time',
        'end_time',
        'payment_status',
        'base_price',
        'final_price',
        'discount_amount',
        'price_override_reason',
        'price_override_by',
        'price_override_at',
    ];

    protected $casts = [
        'scheduled_date' => 'date',
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'base_price' => 'decimal:2',
        'final_price' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'price_override_at' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function staff()
    {
        return $this->belongsToMany(Staff::class, 'booking_staff');
    }

    public function payment(): BelongsTo
    {
        return $this->hasOne(Payment::class);
    }

    public function priceOverrideBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'price_override_by');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isConfirmed(): bool
    {
        return $this->status === self::STATUS_CONFIRMED;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    /**
     * Get the effective price for this booking (final_price or base_price)
     */
    public function getEffectivePriceAttribute(): float
    {
        return $this->final_price ?? $this->base_price ?? $this->service->price ?? 0;
    }

    /**
     * Check if this booking has a price override
     */
    public function hasPriceOverride(): bool
    {
        return !is_null($this->final_price) && $this->final_price !== $this->base_price;
    }

    /**
     * Calculate and set base price from service
     */
    public function setBasePriceFromService(): void
    {
        if ($this->service) {
            $this->base_price = $this->service->price;
        }
    }

    /**
     * Apply price override with reason and approver
     */
    public function applyPriceOverride(float $finalPrice, string $reason = null, User $approvedBy = null): void
    {
        $this->final_price = $finalPrice;
        $this->discount_amount = $this->base_price - $finalPrice;
        $this->price_override_reason = $reason;
        $this->price_override_by = $approvedBy?->id ?? auth()->id();
        $this->price_override_at = now();
    }

    /**
     * Remove price override and revert to base price
     */
    public function removePriceOverride(): void
    {
        $this->final_price = null;
        $this->discount_amount = 0;
        $this->price_override_reason = null;
        $this->price_override_by = null;
        $this->price_override_at = null;
    }

    /**
     * Get price difference from base price
     */
    public function getPriceDifferenceAttribute(): float
    {
        if (!$this->base_price) {
            return 0;
        }

        return ($this->final_price ?? $this->base_price) - $this->base_price;
    }

    /**
     * Get discount percentage if applicable
     */
    public function getDiscountPercentageAttribute(): float
    {
        if (!$this->base_price || $this->discount_amount <= 0) {
            return 0;
        }

        return round(($this->discount_amount / $this->base_price) * 100, 2);
    }
}
