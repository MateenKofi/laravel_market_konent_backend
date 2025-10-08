<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\v1\RoleResource;
use App\Http\Resources\v1\Users\ProviderResource;
use App\Http\Resources\v1\Users\StaffResource;
use App\Http\Resources\v1\Users\ClientResource;
use App\Http\Resources\v1\Users\ProfileResource;
use App\Http\Resources\v1\Users\BookingResource;
use App\Http\Resources\v1\Users\ReviewResource;
use App\Http\Resources\v1\Users\PaymentResource;

class UserResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id'       => $this->id,
            'name'     => $this->name,
            'email'    => $this->email,
            'phone'    => $this->phone,
            'role'     => $this->role,
            'image'    => $this->image ? asset('storage/' . $this->image) : null,
            'status'   => $this->status,
            'email_verified_at' => $this->email_verified_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            
            // Relationships
            'roles'    => RoleResource::collection($this->whenLoaded('roles')),
            'provider' => new ProviderResource($this->whenLoaded('provider')),
            'staff'    => new StaffResource($this->whenLoaded('staff')),
            'client'   => new ClientResource($this->whenLoaded('client')),
            'profile'  => new ProfileResource($this->whenLoaded('profile')),
            
            // Role-specific relationships
            'bookings' => BookingResource::collection($this->whenLoaded('bookings')),
            'reviews'  => ReviewResource::collection($this->whenLoaded('reviews')),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            
            // Permissions
            'permissions' => $this->getPermissionNames(),
        ];
    }
}
