<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProviderProfileRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Extended business information (all optional)
            'business_name' => 'nullable|string|max:255',
            'business_type' => 'nullable|string|max:100',
            'registration_number' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:500',
            'website' => 'nullable|url|max:255',
            'description' => 'nullable|string|max:1000',
            'tax_number' => 'nullable|string|max:100',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'bank_details' => 'nullable|array',
            
            // Bank details validation
            'bank_details.account_name' => 'nullable|string|max:255',
            'bank_details.account_number' => 'nullable|string|max:50',
            'bank_details.routing_number' => 'nullable|string|max:50',
            'bank_details.bank_name' => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'website.url' => 'Please enter a valid website URL.',
            'logo.image' => 'Logo must be a valid image.',
            'logo.mimes' => 'Logo must be a JPEG, PNG, or JPG file.',
            'logo.max' => 'Logo file size must not exceed 2MB.',
            'bank_details.array' => 'Bank details must be provided as an object.',
        ];
    }
}
