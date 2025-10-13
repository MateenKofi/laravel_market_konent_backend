<?php

namespace App\Http\Resources\v1\Users;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\v1\Users\ServiceResource;
use App\Http\Resources\v1\Users\ProviderResource;
use App\Http\Resources\v1\UserResource;

class RecurringBookingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'client_id' => $this->client_id,
            'service_id' => $this->service_id,
            'provider_id' => $this->provider_id,

            // Recurring pattern details
            'frequency' => $this->frequency,
            'interval' => $this->interval,
            'days_of_week' => $this->days_of_week,
            'day_of_month' => $this->day_of_month,
            'pattern_description' => $this->getPatternDescription(),

            // Schedule details
            'start_time' => $this->start_time?->format('H:i'),
            'end_time' => $this->end_time?->format('H:i'),
            'duration_minutes' => $this->duration_minutes,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'max_occurrences' => $this->max_occurrences,

            // Metadata
            'title' => $this->title,
            'notes' => $this->notes,
            'is_active' => $this->is_active,
            'last_generated_at' => $this->last_generated_at,
            'generated_count' => $this->generated_count,

            // Pricing information
            'base_price' => $this->base_price,
            'final_price' => $this->final_price,
            'discount_amount' => $this->discount_amount,
            'has_price_override' => !is_null($this->final_price),

            // Status information
            'total_bookings' => $this->bookings()->count(),
            'upcoming_bookings' => $this->bookings()
                ->where('scheduled_date', '>=', now()->toDateString())
                ->where('status', '!=', 'cancelled')
                ->count(),
            'past_bookings' => $this->bookings()
                ->where('scheduled_date', '<', now()->toDateString())
                ->count(),

            // Timestamps
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Relationships
            'client' => new UserResource($this->whenLoaded('client')),
            'service' => new ServiceResource($this->whenLoaded('service')),
            'provider' => new ProviderResource($this->whenLoaded('provider')),

            // Recent bookings (for display)
            'recent_bookings' => $this->whenLoaded('bookings', function () {
                return $this->bookings
                    ->sortByDesc('scheduled_date')
                    ->take(5)
                    ->map(function ($booking) {
                        return [
                            'id' => $booking->id,
                            'scheduled_date' => $booking->scheduled_date,
                            'status' => $booking->status,
                            'effective_price' => $booking->effective_price,
                            'series_position' => $booking->getSeriesPosition(),
                        ];
                    });
            }),
        ];
    }
}
