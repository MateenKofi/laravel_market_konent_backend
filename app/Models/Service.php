<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use HasFactory;

    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';
    const STATUS_UNDER_REVIEW = 'under_review';

    protected $fillable = [
        'provider_id',
        'category_id',
        'name',
        'description',
        'price',
        'status',
        'rating',
        'buffer_before_minutes',
        'buffer_after_minutes',
        'slot_duration_minutes',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'rating' => 'decimal:3',
        'buffer_before_minutes' => 'integer',
        'buffer_after_minutes' => 'integer',
        'slot_duration_minutes' => 'integer',
    ];

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ServiceImage::class);
    }

    public function availability(): HasMany
    {
        return $this->hasMany(ServiceAvailability::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Check if service is available at specific date/time with duration
     */
    public function isAvailableAt(string $dateTime, int $durationMinutes): bool
    {
        $requestedDateTime = new \DateTime($dateTime);
        $endDateTime = clone $requestedDateTime;
        $endDateTime->modify("+{$durationMinutes} minutes");

        // Check if service has availability for this day/time
        $dayOfWeek = $requestedDateTime->format('w');

        $availability = $this->availability()
            ->where('day_of_week', $dayOfWeek)
            ->where('start_time', '<=', $requestedDateTime->format('H:i'))
            ->where('end_time', '>', $endDateTime->format('H:i'))
            ->first();

        if (!$availability) {
            return false;
        }

        // Check for booking conflicts
        return !$this->hasBookingConflict($requestedDateTime, $endDateTime);
    }

    /**
     * Check for booking conflicts at specific time
     */
    public function hasBookingConflict(\DateTime $start, \DateTime $end): bool
    {
        $bufferBefore = $this->buffer_before_minutes ?? 0;
        $bufferAfter = $this->buffer_after_minutes ?? 0;

        // Add buffer time to the check
        $checkStart = clone $start;
        $checkStart->modify("-{$bufferBefore} minutes");

        $checkEnd = clone $end;
        $checkEnd->modify("+{$bufferAfter} minutes");

        // Check for overlapping bookings (including buffer time)
        return $this->bookings()
            ->whereIn('status', ['pending', 'confirmed'])
            ->where(function ($query) use ($checkStart, $checkEnd) {
                $query->where(function ($q) use ($checkStart, $checkEnd) {
                    // Booking starts during our check period
                    $q->where('start_time', '>=', $checkStart->format('Y-m-d H:i:s'))
                      ->where('start_time', '<', $checkEnd->format('Y-m-d H:i:s'));
                })->orWhere(function ($q) use ($checkStart, $checkEnd) {
                    // Booking ends during our check period
                    $q->where('end_time', '>', $checkStart->format('Y-m-d H:i:s'))
                      ->where('end_time', '<=', $checkEnd->format('Y-m-d H:i:s'));
                })->orWhere(function ($q) use ($checkStart, $checkEnd) {
                    // Booking completely encompasses our check period
                    $q->where('start_time', '<=', $checkStart->format('Y-m-d H:i:s'))
                      ->where('end_time', '>=', $checkEnd->format('Y-m-d H:i:s'));
                });
            })
            ->exists();
    }

    /**
     * Get available time slots for a specific date
     */
    public function getAvailableTimeSlots(string $date, int $slotDurationMinutes = 15): array
    {
        $targetDate = new \DateTime($date);
        $dayOfWeek = $targetDate->format('w');

        // Get service availability for this day
        $availability = $this->availability()
            ->where('day_of_week', $dayOfWeek)
            ->first();

        if (!$availability) {
            return [];
        }

        $slots = [];
        $startTime = new \DateTime($date . ' ' . $availability->start_time);
        $endTime = new \DateTime($date . ' ' . $availability->end_time);

        $currentSlot = clone $startTime;

        while ($currentSlot < $endTime) {
            $slotEnd = clone $currentSlot;
            $slotEnd->modify("+{$slotDurationMinutes} minutes");

            // Check if this slot is available (including buffer time)
            $isAvailable = $this->isAvailableAt(
                $currentSlot->format('Y-m-d H:i:s'),
                $slotDurationMinutes
            );

            $slots[] = [
                'start' => $currentSlot->format('H:i'),
                'end' => $slotEnd->format('H:i'),
                'available' => $isAvailable,
                'reason' => $isAvailable ? null : ($this->hasBookingConflict($currentSlot, $slotEnd) ? 'booked' : 'unavailable')
            ];

            $currentSlot = $slotEnd;
        }

        return $slots;
    }

    /**
     * Get default slot duration for this service
     */
    public function getSlotDuration(): int
    {
        return $this->slot_duration_minutes ?? 60; // Default to 60 minutes
    }

    /**
     * Get buffer times for this service
     */
    public function getBufferTimes(): array
    {
        return [
            'before' => $this->buffer_before_minutes ?? 15,
            'after' => $this->buffer_after_minutes ?? 15,
        ];
    }
}
