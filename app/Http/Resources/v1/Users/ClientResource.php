<?php

namespace App\Http\Resources\v1\Users;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\v1\Users\ProfileResource;
use App\Http\Resources\v1\Users\BookingResource;
use App\Http\Resources\v1\Users\ReviewResource;
use App\Http\Resources\v1\Users\PaymentResource;
use App\Http\Resources\v1\UserResource;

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
            'user_id' => $this->user_id,
            'preferred_contact_method' => $this->preferred_contact_method,
            'notes' => $this->notes,
            'status' => $this->status,
            'last_booking_at' => $this->last_booking_at,
            'total_bookings' => $this->total_bookings,
            'total_spent' => $this->total_spent,
            'average_rating' => $this->average_rating,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            
            // User relationship data
            'name' => $this->whenLoaded('user', function () {
                return $this->user->name;
            }),
            'email' => $this->whenLoaded('user', function () {
                return $this->user->email;
            }),
            'phone' => $this->whenLoaded('user', function () {
                return $this->user->phone;
            }),
            'email_verified_at' => $this->whenLoaded('user', function () {
                return $this->user->email_verified_at;
            }),
            
            // Relationships
            'user' => new UserResource($this->whenLoaded('user')),
            'profile' => new ProfileResource($this->whenLoaded('user.profile')),
            'bookings' => BookingResource::collection($this->whenLoaded('user.bookings')),
            'reviews' => ReviewResource::collection($this->whenLoaded('user.reviews')),
            'payments' => PaymentResource::collection($this->whenLoaded('user.payments')),
        ];
    }
}
