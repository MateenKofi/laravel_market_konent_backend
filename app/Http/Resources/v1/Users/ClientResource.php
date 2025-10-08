<?php

namespace App\Http\Resources\v1\Users;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClientResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'status' => $this->status,
            'email_verified_at' => $this->email_verified_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            
            // Relationships
            'profile' => new ProfileResource($this->whenLoaded('profile')),
            'bookings' => BookingResource::collection($this->whenLoaded('bookings')),
            'reviews' => ReviewResource::collection($this->whenLoaded('reviews')),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            
            // Computed fields
            'total_bookings' => $this->bookings_count ?? $this->bookings()->count(),
            'total_spent' => $this->payments()->sum('amount'),
        ];

        // Hide sensitive information for client
        $data = parent::toArray($request);
        unset($data['permissions']);
        
        return $data;
    }
}
