<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class RecurringBooking extends Model
{
    use HasFactory;

    const FREQUENCY_DAILY = 'daily';
    const FREQUENCY_WEEKLY = 'weekly';
    const FREQUENCY_MONTHLY = 'monthly';
    const FREQUENCY_YEARLY = 'yearly';

    protected $fillable = [
        'client_id',
        'service_id',
        'provider_id',
        'frequency',
        'interval',
        'days_of_week',
        'day_of_month',
        'start_time',
        'end_time',
        'duration_minutes',
        'start_date',
        'end_date',
        'max_occurrences',
        'title',
        'notes',
        'is_active',
        'last_generated_at',
        'generated_count',
        'base_price',
        'final_price',
        'discount_amount',
    ];

    protected $casts = [
        'days_of_week' => 'array',
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
        'last_generated_at' => 'datetime',
        'base_price' => 'decimal:2',
        'final_price' => 'decimal:2',
        'discount_amount' => 'decimal:2',
    ];

    /**
     * Relationships
     */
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

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Generate the next occurrence date based on frequency pattern
     */
    public function getNextOccurrenceDate(Carbon $fromDate = null): ?Carbon
    {
        $fromDate = $fromDate ?? now();

        if (!$this->is_active) {
            return null;
        }

        $currentDate = Carbon::parse($this->start_date);

        // If starting from a specific date, start from there
        if ($fromDate->isAfter($currentDate)) {
            $currentDate = $fromDate->copy();
        }

        switch ($this->frequency) {
            case self::FREQUENCY_DAILY:
                return $this->getNextDailyDate($currentDate);

            case self::FREQUENCY_WEEKLY:
                return $this->getNextWeeklyDate($currentDate);

            case self::FREQUENCY_MONTHLY:
                return $this->getNextMonthlyDate($currentDate);

            case self::FREQUENCY_YEARLY:
                return $this->getNextYearlyDate($currentDate);

            default:
                return null;
        }
    }

    /**
     * Generate multiple future bookings from this recurring pattern
     */
    public function generateBookings(int $count = 10): array
    {
        $bookings = [];
        $currentDate = $this->getNextOccurrenceDate();

        while ($currentDate && count($bookings) < $count) {
            // Check if we've reached the end date or max occurrences
            if ($this->shouldStopGenerating($currentDate)) {
                break;
            }

            // Check if booking already exists for this date
            $existingBooking = $this->bookings()
                ->where('scheduled_date', $currentDate->toDateString())
                ->where('start_time', $this->start_time->format('H:i:s'))
                ->first();

            if (!$existingBooking) {
                $booking = $this->createBookingForDate($currentDate);
                if ($booking) {
                    $bookings[] = $booking;
                }
            }

            // Move to next occurrence
            $currentDate = $this->getNextOccurrenceDate($currentDate->addDay());
        }

        // Update generation tracking
        $this->update([
            'last_generated_at' => now(),
            'generated_count' => $this->generated_count + count($bookings),
        ]);

        return $bookings;
    }

    /**
     * Create a single booking for a specific date
     */
    public function createBookingForDate(Carbon $date): ?Booking
    {
        // Check for conflicts (provider availability, existing bookings, etc.)
        if ($this->hasConflict($date)) {
            return null;
        }

        $booking = new Booking([
            'client_id' => $this->client_id,
            'provider_id' => $this->provider_id,
            'service_id' => $this->service_id,
            'scheduled_date' => $date->toDateString(),
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'status' => 'pending',
            'payment_status' => 'pending',
            'is_recurring_instance' => true,
            'recurring_booking_id' => $this->id,
            'occurrence_number' => $this->getNextOccurrenceNumber($date),
            'base_price' => $this->base_price ?? $this->service->price,
            'final_price' => $this->final_price,
            'discount_amount' => $this->discount_amount,
        ]);

        $booking->save();

        return $booking;
    }

    /**
     * Check if there's a conflict for the given date/time
     */
    private function hasConflict(Carbon $date): bool
    {
        // Check provider availability for this service
        $availability = $this->service->availability()
            ->where('day_of_week', $date->dayOfWeek)
            ->where('start_time', '<=', $this->start_time->format('H:i:s'))
            ->where('end_time', '>=', $this->end_time->format('H:i:s'))
            ->exists();

        if (!$availability) {
            return true; // Provider not available
        }

        // Check for existing bookings at the same time
        $existingBooking = Booking::where('provider_id', $this->provider_id)
            ->where('scheduled_date', $date->toDateString())
            ->where('start_time', $this->start_time->format('H:i:s'))
            ->where('status', '!=', 'cancelled')
            ->exists();

        return $existingBooking;
    }

    /**
     * Get the next occurrence number for this date
     */
    private function getNextOccurrenceNumber(Carbon $date): int
    {
        $existingBookings = $this->bookings()
            ->where('scheduled_date', '<=', $date->toDateString())
            ->count();

        return $existingBookings + 1;
    }

    /**
     * Check if we should stop generating bookings
     */
    private function shouldStopGenerating(Carbon $currentDate): bool
    {
        // Check end date
        if ($this->end_date && $currentDate->isAfter($this->end_date)) {
            return true;
        }

        // Check max occurrences
        if ($this->max_occurrences && $this->generated_count >= $this->max_occurrences) {
            return true;
        }

        return false;
    }

    // Private methods for calculating next dates based on frequency

    private function getNextDailyDate(Carbon $fromDate): ?Carbon
    {
        $nextDate = $fromDate->copy();

        // If we're past today, start from tomorrow
        if ($nextDate->isPast() && !$nextDate->isToday()) {
            $nextDate = now()->addDay();
        }

        return $nextDate;
    }

    private function getNextWeeklyDate(Carbon $fromDate): ?Carbon
    {
        $nextDate = $fromDate->copy();

        if ($this->days_of_week && count($this->days_of_week) > 0) {
            // Find next occurrence of specified days
            $targetDays = $this->days_of_week;

            while (true) {
                if (in_array($nextDate->dayOfWeek, $targetDays)) {
                    return $nextDate;
                }

                $nextDate->addDay();

                // Safety check to prevent infinite loop
                if ($nextDate->diffInDays($fromDate) > 30) {
                    return null;
                }
            }
        }

        return null;
    }

    private function getNextMonthlyDate(Carbon $fromDate): ?Carbon
    {
        $nextDate = $fromDate->copy();

        if ($this->day_of_month) {
            // Specific day of month (e.g., 15th of each month)
            $nextDate->setDay($this->day_of_month);

            // If we've passed that day this month, move to next month
            if ($nextDate->isPast()) {
                $nextDate->addMonth();
                $nextDate->setDay($this->day_of_month);
            }
        } else {
            // Default: same day of month as start date
            $dayOfMonth = $this->start_date->day;

            if ($nextDate->day > $dayOfMonth) {
                $nextDate->addMonth();
            }

            $nextDate->setDay($dayOfMonth);
        }

        return $nextDate;
    }

    private function getNextYearlyDate(Carbon $fromDate): ?Carbon
    {
        $nextDate = $fromDate->copy();

        // Same month and day as start date
        $month = $this->start_date->month;
        $day = $this->start_date->day;

        $nextDate->setMonth($month)->setDay($day);

        // If we've passed that date this year, move to next year
        if ($nextDate->isPast()) {
            $nextDate->addYear();
        }

        return $nextDate;
    }

    /**
     * Get human-readable description of the recurring pattern
     */
    public function getPatternDescription(): string
    {
        $intervalText = $this->interval > 1 ? "every {$this->interval} " : "every ";

        switch ($this->frequency) {
            case self::FREQUENCY_DAILY:
                return "{$intervalText}day";

            case self::FREQUENCY_WEEKLY:
                $days = $this->getDaysOfWeekNames();
                return "{$intervalText}week on " . implode(', ', $days);

            case self::FREQUENCY_MONTHLY:
                $dayText = $this->day_of_month ? "the {$this->day_of_month}" : "same day";
                return "{$intervalText}month on {$dayText}";

            case self::FREQUENCY_YEARLY:
                return "{$intervalText}year on " . $this->start_date->format('F j');

            default:
                return "unknown pattern";
        }
    }

    /**
     * Get day names for weekly recurring bookings
     */
    private function getDaysOfWeekNames(): array
    {
        if (!$this->days_of_week) {
            return [];
        }

        $dayNames = [
            0 => 'Sunday',
            1 => 'Monday',
            2 => 'Tuesday',
            3 => 'Wednesday',
            4 => 'Thursday',
            5 => 'Friday',
            6 => 'Saturday',
        ];

        return array_map(function ($dayNumber) use ($dayNames) {
            return $dayNames[$dayNumber] ?? 'Unknown';
        }, $this->days_of_week);
    }

    /**
     * Cancel all future bookings in this recurring series
     */
    public function cancelFutureBookings(): int
    {
        return $this->bookings()
            ->where('scheduled_date', '>=', now()->toDateString())
            ->where('status', '!=', 'cancelled')
            ->update(['status' => 'cancelled']);
    }

    /**
     * Update all future bookings with new details
     */
    public function updateFutureBookings(array $updates): int
    {
        $allowedUpdates = ['start_time', 'end_time', 'notes'];

        $filteredUpdates = array_intersect_key($updates, array_flip($allowedUpdates));

        return $this->bookings()
            ->where('scheduled_date', '>=', now()->toDateString())
            ->where('status', '!=', 'cancelled')
            ->where('is_modified', false)
            ->update($filteredUpdates);
    }

    /**
     * Scope for active recurring bookings
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for recurring bookings that need generation
     */
    public function scopeNeedsGeneration($query)
    {
        return $query->where('is_active', true)
                    ->where(function ($q) {
                        $q->whereNull('end_date')
                          ->orWhere('end_date', '>=', now());
                    })
                    ->where(function ($q) {
                        $q->whereNull('max_occurrences')
                          ->orWhereRaw('generated_count < max_occurrences');
                    });
    }
}
