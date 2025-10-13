<?php

namespace App\Http\Resources\v1\Users;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\v1\Users\BookingResource;
use App\Http\Resources\v1\UserResource;

class ReschedulingRequestResource extends JsonResource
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

            // Current booking details
            'current_date' => $this->current_date,
            'current_start_time' => $this->current_start_time?->format('H:i'),
            'current_end_time' => $this->current_end_time?->format('H:i'),

            // Requested new details
            'requested_date' => $this->requested_date,
            'requested_start_time' => $this->requested_start_time?->format('H:i'),
            'requested_end_time' => $this->requested_end_time?->format('H:i'),

            // Request details
            'reason' => $this->reason,
            'status' => $this->status,
            'status_description' => $this->getStatusDescription(),
            'response_message' => $this->response_message,
            'processed_at' => $this->processed_at,

            // Time difference information
            'time_difference' => $this->getTimeDifference(),

            // Conflict information
            'has_conflict' => $this->hasProviderConflict(),

            // Metadata
            'is_expired' => $this->isExpired(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Relationships
            'booking' => new BookingResource($this->whenLoaded('booking')),
            'requested_by' => new UserResource($this->whenLoaded('requestedBy')),
            'processed_by' => new UserResource($this->whenLoaded('processedBy')),

            // Permissions
            'can_be_processed_by_current_user' => $this->canBeProcessedBy(auth()->user()),
            'can_be_cancelled_by_current_user' => $this->requested_by === auth()->id() && $this->status === 'pending',
        ];
    }
}
