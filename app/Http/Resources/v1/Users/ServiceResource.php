<?php

namespace App\Http\Resources\v1\Users;

use Illuminate\Http\Resources\Json\JsonResource;

class ServiceResource extends JsonResource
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
            'category_id' => $this->category_id,
            'name' => $this->name,
            'description' => $this->description,
            'price' => $this->price,
            'status' => $this->status,
            'rating' => $this->rating,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Scheduling Configuration
            'slot_duration_minutes' => $this->slot_duration_minutes ?? 60,
            'buffer_before_minutes' => $this->buffer_before_minutes ?? 15,
            'buffer_after_minutes' => $this->buffer_after_minutes ?? 15,

            // Relationships
            'provider' => new ProviderResource($this->whenLoaded('provider')),
            'category' => new ServiceCategoryResource($this->whenLoaded('category')),
            'images' => ServiceImageResource::collection($this->whenLoaded('images')),
            'availability' => ServiceAvailabilityResource::collection($this->whenLoaded('availability')),
        ];
    }
}