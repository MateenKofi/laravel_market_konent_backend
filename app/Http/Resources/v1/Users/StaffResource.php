<?php

namespace App\Http\Resources\v1\Users;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\v1\UserResource;
use App\Http\Resources\v1\Users\ProviderResource;
use App\Http\Resources\v1\Users\BookingResource;

class StaffResource extends JsonResource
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
            'provider_id' => $this->provider_id,
            'role' => $this->role,
            'status' => $this->status,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            
            // Relationships
            'user' => new UserResource($this->whenLoaded('user')),
            'provider' => new ProviderResource($this->whenLoaded('provider')),
            'bookings' => BookingResource::collection($this->whenLoaded('bookings')),
        ];
    }
}