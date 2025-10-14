<?php

namespace App\Http\Resources\v1\Users;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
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
            'role' => $this->role,
            'status' => $this->status,
            'email_verified_at' => $this->email_verified_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Permission System
            'roles' => $this->whenLoaded('roles', function () {
                return $this->roles->map(function ($role) {
                    return [
                        'id' => $role->id,
                        'name' => $role->name,
                        'guard_name' => $role->guard_name,
                        'permissions' => $role->permissions->pluck('name'),
                    ];
                });
            }),
            'permissions' => $this->whenLoaded('permissions', function () {
                return $this->permissions->pluck('name');
            }),
            'all_permissions' => $this->when($this->relationLoaded('roles'), function () {
                return $this->getAllPermissions()->pluck('name');
            }),

            // Relationships
            'profile' => new ProfileResource($this->whenLoaded('profile')),
            'provider' => new ProviderResource($this->whenLoaded('provider')),
            'staff' => new StaffResource($this->whenLoaded('staff')),

            // Role-specific relationships
            'bookings' => BookingResource::collection($this->whenLoaded('bookings')),
            'reviews' => ReviewResource::collection($this->whenLoaded('reviews')),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
        ];
    }
}
