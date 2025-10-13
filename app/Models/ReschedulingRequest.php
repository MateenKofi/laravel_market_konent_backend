<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class ReschedulingRequest extends Model
{
    use HasFactory;

    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'booking_id',
        'requested_by',
        'current_date',
        'current_start_time',
        'current_end_time',
        'requested_date',
        'requested_start_time',
        'requested_end_time',
        'reason',
        'status',
        'processed_by',
        'response_message',
        'processed_at',
    ];

    protected $casts = [
        'current_date' => 'date',
        'current_start_time' => 'datetime:H:i',
        'current_end_time' => 'datetime:H:i',
        'requested_date' => 'date',
        'requested_start_time' => 'datetime:H:i',
        'requested_end_time' => 'datetime:H:i',
        'processed_at' => 'datetime',
    ];

    /**
     * Relationships
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    /**
     * Create a rescheduling request
     */
    public static function createRequest(
        Booking $booking,
        User $requestedBy,
        Carbon $newDate,
        string $newStartTime,
        string $newEndTime,
        string $reason = null
    ): self {
        // Validate the request
        if (!$booking->canBeRescheduled()) {
            throw new \InvalidArgumentException('This booking cannot be rescheduled.');
        }

        if ($booking->status === Booking::STATUS_COMPLETED) {
            throw new \InvalidArgumentException('Completed bookings cannot be rescheduled.');
        }

        // Check if there's already a pending request
        $existingRequest = static::where('booking_id', $booking->id)
            ->where('status', self::STATUS_PENDING)
            ->first();

        if ($existingRequest) {
            throw new \InvalidArgumentException('There is already a pending rescheduling request for this booking.');
        }

        return static::create([
            'booking_id' => $booking->id,
            'requested_by' => $requestedBy->id,
            'current_date' => $booking->scheduled_date,
            'current_start_time' => $booking->start_time,
            'current_end_time' => $booking->end_time,
            'requested_date' => $newDate->toDateString(),
            'requested_start_time' => $newStartTime,
            'requested_end_time' => $newEndTime,
            'reason' => $reason,
            'status' => self::STATUS_PENDING,
        ]);
    }

    /**
     * Approve the rescheduling request
     */
    public function approve(User $approvedBy, string $responseMessage = null): bool
    {
        if ($this->status !== self::STATUS_PENDING) {
            return false;
        }

        $this->update([
            'status' => self::STATUS_APPROVED,
            'processed_by' => $approvedBy->id,
            'response_message' => $responseMessage,
            'processed_at' => now(),
        ]);

        // Update the actual booking
        $this->booking->update([
            'scheduled_date' => $this->requested_date,
            'start_time' => $this->requested_start_time,
            'end_time' => $this->requested_end_time,
            'is_rescheduled' => true,
            'rescheduling_count' => $this->booking->rescheduling_count + 1,
            'last_rescheduling_request_id' => $this->id,
        ]);

        // Update original details if this is the first rescheduling
        if (!$this->booking->is_rescheduled) {
            $this->booking->update([
                'original_date' => $this->current_date,
                'original_start_time' => $this->current_start_time,
                'original_end_time' => $this->current_end_time,
            ]);
        }

        return true;
    }

    /**
     * Reject the rescheduling request
     */
    public function reject(User $rejectedBy, string $responseMessage = null): bool
    {
        if ($this->status !== self::STATUS_PENDING) {
            return false;
        }

        $this->update([
            'status' => self::STATUS_REJECTED,
            'processed_by' => $rejectedBy->id,
            'response_message' => $responseMessage,
            'processed_at' => now(),
        ]);

        return true;
    }

    /**
     * Cancel the rescheduling request
     */
    public function cancel(User $cancelledBy): bool
    {
        if (!in_array($this->status, [self::STATUS_PENDING, self::STATUS_APPROVED])) {
            return false;
        }

        $this->update([
            'status' => self::STATUS_CANCELLED,
            'processed_by' => $cancelledBy->id,
            'processed_at' => now(),
        ]);

        return true;
    }

    /**
     * Check if user can process this request
     */
    public function canBeProcessedBy(User $user): bool
    {
        // Requester can cancel their own pending request
        if ($this->requested_by === $user->id && $this->status === self::STATUS_PENDING) {
            return true;
        }

        // Provider can approve/reject requests for their bookings
        if ($this->booking->provider_id === $user->provider->id &&
            in_array($this->status, [self::STATUS_PENDING, self::STATUS_APPROVED])) {
            return true;
        }

        // Client can approve/reject requests for their bookings (if provider requested)
        if ($this->booking->client_id === $user->id &&
            in_array($this->status, [self::STATUS_PENDING, self::STATUS_APPROVED])) {
            return true;
        }

        // Admins can process any request
        return $user->hasAnyRole(['admin', 'super_admin']);
    }

    /**
     * Get the appropriate recipient for this request
     */
    public function getRecipient(): User
    {
        // If client requested rescheduling, notify provider
        if ($this->booking->client_id === $this->requested_by) {
            return $this->booking->provider->user;
        }

        // If provider requested rescheduling, notify client
        return $this->booking->client;
    }

    /**
     * Get human-readable status description
     */
    public function getStatusDescription(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Pending Approval',
            self::STATUS_APPROVED => 'Approved - Booking Updated',
            self::STATUS_REJECTED => 'Rejected',
            self::STATUS_CANCELLED => 'Cancelled',
            default => 'Unknown',
        };
    }

    /**
     * Check if this request has expired (no activity for 7 days)
     */
    public function isExpired(): bool
    {
        return $this->status === self::STATUS_PENDING &&
               $this->created_at->diffInDays(now()) > 7;
    }

    /**
     * Auto-expire old pending requests
     */
    public static function expireOldRequests(): int
    {
        return static::where('status', self::STATUS_PENDING)
            ->where('created_at', '<', now()->subDays(7))
            ->update([
                'status' => self::STATUS_CANCELLED,
                'response_message' => 'Request expired due to inactivity',
                'processed_at' => now(),
            ]);
    }

    /**
     * Scope for pending requests
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Scope for requests by user
     */
    public function scopeByUser($query, User $user)
    {
        return $query->where('requested_by', $user->id);
    }

    /**
     * Scope for requests for user's bookings
     */
    public function scopeForUserBookings($query, User $user)
    {
        return $query->whereHas('booking', function ($q) use ($user) {
            $q->where('client_id', $user->id)
              ->orWhere('provider_id', $user->provider->id ?? null);
        });
    }

    /**
     * Get time difference between current and requested schedule
     */
    public function getTimeDifference(): array
    {
        $currentDateTime = Carbon::createFromFormat('Y-m-d H:i', $this->current_date . ' ' . $this->current_start_time);
        $requestedDateTime = Carbon::createFromFormat('Y-m-d H:i', $this->requested_date . ' ' . $this->requested_start_time);

        $diffInMinutes = $currentDateTime->diffInMinutes($requestedDateTime, false);
        $diffInHours = $diffInMinutes / 60;
        $diffInDays = $currentDateTime->diffInDays($requestedDateTime, false);

        return [
            'minutes' => abs($diffInMinutes),
            'hours' => abs($diffInHours),
            'days' => abs($diffInDays),
            'is_future' => $diffInMinutes > 0,
            'is_earlier' => $diffInMinutes < 0,
        ];
    }

    /**
     * Check if the requested time conflicts with provider availability
     */
    public function hasProviderConflict(): bool
    {
        // Check if provider is available on the requested date
        $availability = $this->booking->service->availability()
            ->where('day_of_week', Carbon::parse($this->requested_date)->dayOfWeek)
            ->where('start_time', '<=', $this->requested_start_time)
            ->where('end_time', '>=', $this->requested_end_time)
            ->exists();

        if (!$availability) {
            return true; // Provider not available
        }

        // Check for existing bookings at the same time
        $conflictBooking = Booking::where('provider_id', $this->booking->provider_id)
            ->where('scheduled_date', $this->requested_date)
            ->where('start_time', $this->requested_start_time)
            ->where('status', '!=', 'cancelled')
            ->where('id', '!=', $this->booking_id)
            ->exists();

        return $conflictBooking;
    }
}
