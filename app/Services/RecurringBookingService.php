<?php

namespace App\Services;

use App\Models\RecurringBooking;
use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class RecurringBookingService
{
    /**
     * Generate bookings from a recurring booking pattern
     */
    public function generateBookings(RecurringBooking $recurringBooking, int $count = 10): array
    {
        return $recurringBooking->generateBookings($count);
    }

    /**
     * Generate bookings for all active recurring bookings that need generation
     */
    public function generateAllPendingBookings(int $bookingsPerTemplate = 5): array
    {
        $generatedBookings = [];

        $recurringBookings = RecurringBooking::needsGeneration()->get();

        foreach ($recurringBookings as $recurringBooking) {
            try {
                $bookings = $this->generateBookings($recurringBooking, $bookingsPerTemplate);
                $generatedBookings = array_merge($generatedBookings, $bookings);
            } catch (\Exception $e) {
                // Log error but continue with other templates
                \Log::error("Failed to generate bookings for recurring booking {$recurringBooking->id}: {$e->getMessage()}");
            }
        }

        return $generatedBookings;
    }

    /**
     * Update future bookings when recurring pattern changes
     */
    public function updateFutureBookings(RecurringBooking $recurringBooking, array $updates): int
    {
        return $recurringBooking->updateFutureBookings($updates);
    }

    /**
     * Cancel all future bookings for a recurring booking
     */
    public function cancelFutureBookings(RecurringBooking $recurringBooking): int
    {
        return $recurringBooking->cancelFutureBookings();
    }

    /**
     * Get the next occurrence date for a recurring booking
     */
    public function getNextOccurrenceDate(RecurringBooking $recurringBooking, Carbon $fromDate = null): ?Carbon
    {
        return $recurringBooking->getNextOccurrenceDate($fromDate);
    }

    /**
     * Check for booking conflicts before creating new bookings
     */
    public function checkBookingConflict(RecurringBooking $recurringBooking, Carbon $date): bool
    {
        return $recurringBooking->hasConflict($date);
    }

    /**
     * Get all recurring bookings that need attention (expiring soon, conflicts, etc.)
     */
    public function getRecurringBookingsNeedingAttention(): array
    {
        $attentionItems = [];

        // Find recurring bookings expiring soon (next 7 days)
        $expiringSoon = RecurringBooking::where('is_active', true)
            ->where(function ($query) {
                $query->whereNotNull('end_date')
                      ->where('end_date', '<=', now()->addDays(7));
            })
            ->with(['client', 'service', 'provider'])
            ->get();

        foreach ($expiringSoon as $recurring) {
            $attentionItems[] = [
                'type' => 'expiring',
                'recurring_booking' => $recurring,
                'message' => "Recurring booking expires on {$recurring->end_date->format('Y-m-d')}",
                'priority' => 'medium'
            ];
        }

        // Find recurring bookings with conflicts
        $conflictedBookings = RecurringBooking::where('is_active', true)
            ->with(['client', 'service', 'provider'])
            ->get();

        foreach ($conflictedBookings as $recurring) {
            $nextDate = $recurring->getNextOccurrenceDate();
            if ($nextDate && $this->checkBookingConflict($recurring, $nextDate)) {
                $attentionItems[] = [
                    'type' => 'conflict',
                    'recurring_booking' => $recurring,
                    'message' => "Conflict detected for next booking on {$nextDate->format('Y-m-d')}",
                    'priority' => 'high'
                ];
            }
        }

        // Find inactive recurring bookings with future bookings
        $inactiveWithFuture = RecurringBooking::where('is_active', false)
            ->whereHas('bookings', function ($query) {
                $query->where('scheduled_date', '>=', now()->toDateString())
                      ->where('status', '!=', 'cancelled');
            })
            ->with(['client', 'service', 'provider'])
            ->get();

        foreach ($inactiveWithFuture as $recurring) {
            $attentionItems[] = [
                'type' => 'inactive_with_future',
                'recurring_booking' => $recurring,
                'message' => 'Inactive recurring booking has future bookings',
                'priority' => 'low'
            ];
        }

        return $attentionItems;
    }

    /**
     * Get recurring booking statistics for dashboard
     */
    public function getRecurringBookingStats(): array
    {
        $totalActive = RecurringBooking::active()->count();
        $totalInactive = RecurringBooking::where('is_active', false)->count();

        $byFrequency = RecurringBooking::selectRaw('frequency, COUNT(*) as count')
            ->groupBy('frequency')
            ->pluck('count', 'frequency')
            ->toArray();

        $recentlyGenerated = RecurringBooking::where('last_generated_at', '>=', now()->subDays(7))
            ->sum('generated_count');

        $expiringSoon = RecurringBooking::where('is_active', true)
            ->whereNotNull('end_date')
            ->where('end_date', '<=', now()->addDays(30))
            ->count();

        return [
            'total_active' => $totalActive,
            'total_inactive' => $totalInactive,
            'by_frequency' => $byFrequency,
            'recently_generated' => $recentlyGenerated,
            'expiring_soon' => $expiringSoon,
            'total_templates' => $totalActive + $totalInactive,
        ];
    }

    /**
     * Clean up old recurring booking data (for maintenance)
     */
    public function cleanupOldRecurringData(int $daysOld = 365): int
    {
        // Delete recurring bookings that ended more than X days ago and have no active bookings
        $deletedCount = 0;

        $oldRecurringBookings = RecurringBooking::where('is_active', false)
            ->where('end_date', '<', now()->subDays($daysOld))
            ->whereDoesntHave('bookings', function ($query) {
                $query->where('status', '!=', 'cancelled');
            })
            ->get();

        foreach ($oldRecurringBookings as $recurring) {
            $recurring->delete();
            $deletedCount++;
        }

        return $deletedCount;
    }

    /**
     * Validate recurring booking pattern before saving
     */
    public function validateRecurringPattern(array $data): array
    {
        $errors = [];

        // Validate frequency-specific requirements
        switch ($data['frequency'] ?? null) {
            case RecurringBooking::FREQUENCY_WEEKLY:
                if (empty($data['days_of_week'])) {
                    $errors[] = 'Days of week are required for weekly recurring bookings';
                }
                break;

            case RecurringBooking::FREQUENCY_MONTHLY:
                if (empty($data['day_of_month']) && empty($data['start_date'])) {
                    $errors[] = 'Day of month or start date is required for monthly recurring bookings';
                }
                break;

            case RecurringBooking::FREQUENCY_YEARLY:
                if (empty($data['start_date'])) {
                    $errors[] = 'Start date is required for yearly recurring bookings';
                }
                break;
        }

        // Validate date ranges
        if (!empty($data['start_date']) && !empty($data['end_date'])) {
            if (Carbon::parse($data['start_date'])->isAfter(Carbon::parse($data['end_date']))) {
                $errors[] = 'Start date must be before end date';
            }
        }

        // Validate max occurrences vs end date
        if (!empty($data['max_occurrences']) && !empty($data['end_date'])) {
            $errors[] = 'Cannot specify both max occurrences and end date';
        }

        return $errors;
    }

    /**
     * Get human-readable pattern description for UI display
     */
    public function getPatternDescription(RecurringBooking $recurringBooking): string
    {
        return $recurringBooking->getPatternDescription();
    }

    /**
     * Get suggested next booking dates for preview
     */
    public function getPreviewDates(RecurringBooking $recurringBooking, int $count = 5): array
    {
        $dates = [];
        $currentDate = $recurringBooking->getNextOccurrenceDate();

        for ($i = 0; $i < $count && $currentDate; $i++) {
            $dates[] = [
                'date' => $currentDate->toDateString(),
                'day_of_week' => $currentDate->format('l'),
                'is_conflicted' => $this->checkBookingConflict($recurringBooking, $currentDate)
            ];

            $currentDate = $recurringBooking->getNextOccurrenceDate($currentDate->addDay());
        }

        return $dates;
    }
}
