<?php

namespace App\Http\Resources\v1\Users;

use Illuminate\Http\Resources\Json\JsonResource;

class ProviderResource extends JsonResource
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
            'user_id' => $this->user_id,
            'business_name' => $this->business_name,
            'business_type' => $this->business_type,
            'registration_number' => $this->registration_number,
            'verification_status' => $this->verification_status,
            'region' => $this->region,
            'city' => $this->city,
            'website' => $this->website,
            'description' => $this->description,
            'tax_number' => $this->tax_number,
            'logo' => $this->logo ? asset('storage/' . $this->logo) : null,
            'business_certificate' => $this->business_certificate ? asset('storage/' . $this->business_certificate) : null,
            'id_card' => $this->id_card ? asset('storage/' . $this->id_card) : null,
            'commission_rate' => $this->commission_rate,
            'is_featured' => $this->is_featured,
            'verified_at' => $this->verified_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}