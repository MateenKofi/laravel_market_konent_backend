<?php

namespace App\Http\Requests\v1\Users;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProviderDetailsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->hasAnyRole(['provider', 'admin', 'super_admin']);
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            // Business Information
            'business_name' => ['sometimes', 'string', 'max:255'],
            'business_type' => ['sometimes', 'string', 'max:100'],
            'registration_number' => ['nullable', 'string', 'max:100'],
            'region' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'url', 'max:255'],
            'description' => ['nullable', 'string'],
            'tax_number' => ['nullable', 'string', 'max:100'],

            // KYC Documents (optional for initial registration)
            'business_certificate' => ['nullable', 'file', 'mimes:jpeg,jpg,png,pdf', 'max:5120'],
            'id_card' => ['nullable', 'file', 'mimes:jpeg,jpg,png,pdf', 'max:5120'],

            // Logo upload
            'logo' => ['nullable', 'file', 'mimes:jpeg,jpg,png', 'max:2048'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'business_name.required' => 'Business name is required.',
            'business_type.required' => 'Business type is required.',
            'website.url' => 'Please provide a valid website URL.',
            'business_certificate.mimes' => 'Business certificate must be a JPEG, PNG, or PDF file.',
            'id_card.mimes' => 'ID card must be a JPEG, PNG, or PDF file.',
            'logo.mimes' => 'Logo must be a JPEG or PNG file.',
            'business_certificate.max' => 'Business certificate must not exceed 5MB.',
            'id_card.max' => 'ID card must not exceed 5MB.',
            'logo.max' => 'Logo must not exceed 2MB.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'business_certificate' => 'business certificate',
            'id_card' => 'Ghana card',
        ];
    }
}
