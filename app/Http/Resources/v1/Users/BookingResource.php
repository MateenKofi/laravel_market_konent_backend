<?php

namespace App\Http\Resources\v1\Users;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\v1\UserResource;
use App\Http\Resources\v1\Users\ProviderResource;
use App\Http\Resources\v1\Users\ServiceResource;
use App\Http\Resources\v1\Users\StaffResource;
use App\Http\Resources\v1\Users\PaymentResource;
use App\Http\Resources\v1\Users\ReviewResource;

class BookingResource extends JsonResource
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
            'provider_id' => $this->provider_id,
            'service_id' => $this->service_id,
            'status' => $this->status,
            'scheduled_date' => $this->scheduled_date,
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'payment_status' => $this->payment_status,

            // Pricing Information
            'base_price' => $this->base_price,
            'final_price' => $this->final_price,
            'discount_amount' => $this->discount_amount,
            'effective_price' => $this->effective_price,
            'price_difference' => $this->price_difference,
            'discount_percentage' => $this->discount_percentage,
            'has_price_override' => $this->hasPriceOverride(),
            'price_override_reason' => $this->price_override_reason,
            'price_override_by' => $this->whenLoaded('priceOverrideBy') ? [
                'id' => $this->priceOverrideBy->id,
                'name' => $this->priceOverrideBy->name,
            ] : null,
            'price_override_at' => $this->price_override_at,

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Cancellation Information
            'cancellation_details' => $this->when($this->isCancelled(), function () {
                return [
                    'cancelled_at' => $this->cancelled_at?->toISOString(),
                    'cancelled_by' => $this->whenLoaded('cancelledBy', function () {
                        return [
                            'id' => $this->cancelledBy->id,
                            'name' => $this->cancelledBy->name,
                            'role' => $this->cancelledBy->getRoleNames()->first(),
                        ];
                    }),
                    'cancellation_reason' => $this->cancellation_reason,
                ];
            }),

            // Relationships
            'client' => new UserResource($this->whenLoaded('client')),
            'provider' => new ProviderResource($this->whenLoaded('provider')),
            'service' => new ServiceResource($this->whenLoaded('service')),
            'staff' => StaffResource::collection($this->whenLoaded('staff')),
            'payment' => new PaymentResource($this->whenLoaded('payment')),
            'reviews' => ReviewResource::collection($this->whenLoaded('reviews')),
        ];
    }
}