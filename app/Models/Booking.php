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
        'recurring_booking_id',
        'occurrence_number',
        'is_recurring_instance',
        'is_modified',
        'original_date',
        'breaks_recurring_pattern',
        'is_rescheduled',
        'rescheduling_count',
        'original_start_time',
        'original_end_time',
        'last_rescheduling_request_id',
        'can_be_rescheduled',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
    ];

    protected $casts = [
        'scheduled_date' => 'date',
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'base_price' => 'decimal:2',
        'final_price' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'price_override_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'is_recurring_instance' => 'boolean',
        'is_modified' => 'boolean',
        'breaks_recurring_pattern' => 'boolean',
        'original_date' => 'date',
        'is_rescheduled' => 'boolean',
        'original_start_time' => 'datetime:H:i',
        'original_end_time' => 'datetime:H:i',
        'can_be_rescheduled' => 'boolean',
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

    public function recurringBooking(): BelongsTo
    {
        return $this->belongsTo(RecurringBooking::class);
    }

    public function reschedulingRequests(): HasMany
    {
        return $this->hasMany(ReschedulingRequest::class);
    }

    public function lastReschedulingRequest(): BelongsTo
    {
        return $this->belongsTo(ReschedulingRequest::class, 'last_rescheduling_request_id');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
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

    /**
     * Check if this booking can be rescheduled
     */
    public function canBeRescheduled(): bool
    {
        // Cannot reschedule completed or cancelled bookings
        if (in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_CANCELLED])) {
            return false;
        }

        // Check business rules
        return $this->can_be_rescheduled;
    }

    /**
     * Check if this booking is currently pending rescheduling
     */
    public function hasPendingRescheduling(): bool
    {
        return $this->reschedulingRequests()
            ->where('status', ReschedulingRequest::STATUS_PENDING)
            ->exists();
    }

    /**
     * Get active rescheduling requests for this booking
     */
    public function getActiveReschedulingRequests()
    {
        return $this->reschedulingRequests()
            ->whereIn('status', [ReschedulingRequest::STATUS_PENDING, ReschedulingRequest::STATUS_APPROVED])
            ->with(['requestedBy', 'processedBy'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Check if this booking has been rescheduled before
     */
    public function hasBeenRescheduled(): bool
    {
        return $this->is_rescheduled && $this->rescheduling_count > 0;
    }

    /**
     * Get rescheduling history for this booking
     */
    public function getReschedulingHistory()
    {
        return $this->reschedulingRequests()
            ->with(['requestedBy', 'processedBy'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Request rescheduling for this booking
     */
    public function requestRescheduling(User $requestedBy, Carbon $newDate, string $newStartTime, string $newEndTime, string $reason = null): ReschedulingRequest
    {
        return ReschedulingRequest::createRequest(
            $this,
            $requestedBy,
            $newDate,
            $newStartTime,
            $newEndTime,
            $reason
        );
    }

    /**
     * Get original booking details (before any rescheduling)
     */
    public function getOriginalDetails(): array
    {
        return [
            'date' => $this->original_date ?? $this->scheduled_date,
            'start_time' => $this->original_start_time ?? $this->start_time,
            'end_time' => $this->original_end_time ?? $this->end_time,
        ];
    }

    /**
     * Get current booking details
     */
    public function getCurrentDetails(): array
    {
        return [
            'date' => $this->scheduled_date,
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
        ];
    }

    /**
     * Check if booking time is in the past (cannot be rescheduled)
     */
    public function isInPast(): bool
    {
        $bookingDateTime = Carbon::createFromFormat('Y-m-d H:i:s', $this->scheduled_date . ' ' . $this->start_time);
        return $bookingDateTime->isPast();
    }

    /**
     * Check if rescheduling is allowed based on business rules
     */
    public function checkReschedulingEligibility(): array
    {
        $reasons = [];

        if ($this->status === self::STATUS_COMPLETED) {
            $reasons[] = 'Completed bookings cannot be rescheduled';
        }

        if ($this->status === self::STATUS_CANCELLED) {
            $reasons[] = 'Cancelled bookings cannot be rescheduled';
        }

        if (!$this->can_be_rescheduled) {
            $reasons[] = 'This booking type cannot be rescheduled';
        }

        if ($this->isInPast()) {
            $reasons[] = 'Past bookings cannot be rescheduled';
        }

        if ($this->hasPendingRescheduling()) {
            $reasons[] = 'There is already a pending rescheduling request';
        }

        // Check recurring booking rules
        if ($this->isPartOfRecurringSeries() && $this->is_modified) {
            $reasons[] = 'Modified recurring bookings have limited rescheduling options';
        }

        return $reasons;
    }

    /**
     * Scope for reschedulable bookings
     */
    public function scopeReschedulable($query)
    {
        return $query->where('can_be_rescheduled', true)
                    ->whereNotIn('status', [self::STATUS_COMPLETED, self::STATUS_CANCELLED])
                    ->whereRaw('CONCAT(scheduled_date, " ", start_time) > NOW()');
    }

    /**
     * Scope for bookings with rescheduling history
     */
    public function scopeWithReschedulingHistory($query)
    {
        return $query->where('is_rescheduled', true)
                    ->orWhereHas('reschedulingRequests');
    }

    /**
     * Check if this booking is part of a recurring series
     */
    public function isPartOfRecurringSeries(): bool
    {
        return $this->is_recurring_instance && $this->recurringBooking;
    }

    /**
     * Get the series position (e.g., "3rd occurrence")
     */
    public function getSeriesPosition(): string
    {
        if (!$this->isPartOfRecurringSeries()) {
            return 'Standalone booking';
        }

        $ordinal = $this->getOrdinalSuffix($this->occurrence_number);
        return "{$ordinal} occurrence in series";
    }

    /**
     * Mark this booking as modified from its recurring pattern
     */
    public function markAsModified(): void
    {
        $this->update([
            'is_modified' => true,
            'original_date' => $this->scheduled_date,
        ]);
    }

    /**
     * Check if this booking breaks the recurring pattern
     */
    public function breaksPattern(): bool
    {
        return $this->breaks_recurring_pattern;
    }

    /**
     * Mark this booking as breaking the recurring pattern
     */
    public function markAsPatternBreaker(): void
    {
        $this->update(['breaks_recurring_pattern' => true]);
    }

    /**
     * Get ordinal suffix for numbers (1st, 2nd, 3rd, etc.)
     */
    private function getOrdinalSuffix(int $number): string
    {
        if ($number % 100 >= 11 && $number % 100 <= 13) {
            return $number . 'th';
        }

        switch ($number % 10) {
            case 1:
                return $number . 'st';
            case 2:
                return $number . 'nd';
            case 3:
                return $number . 'rd';
            default:
                return $number . 'th';
        }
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
     * Cancel this booking
     */
    public function cancel(User $cancelledBy, string $reason = null): void
    {
        $this->update([
            'status' => self::STATUS_CANCELLED,
            'cancelled_at' => now(),
            'cancelled_by' => $cancelledBy->id,
            'cancellation_reason' => $reason,
        ]);
    }

    /**
     * Get cancellation details
     */
    public function getCancellationDetails(): array
    {
        if (!$this->isCancelled()) {
            return [];
        }

        return [
            'cancelled_at' => $this->cancelled_at,
            'cancelled_by' => $this->cancelledBy,
            'cancellation_reason' => $this->cancellation_reason,
        ];
    }

    /**
     * Check if booking was cancelled by a specific user
     */
    public function wasCancelledBy(User $user): bool
    {
        return $this->cancelled_by === $user->id;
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
