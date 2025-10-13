<?php

namespace App\Http\Requests\v1\Users;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class UpdateProviderProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Only allow if user is a provider and owns this provider account
        return auth()->user()->role === 'provider|admin|super_admin' && 
               auth()->user()->provider !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = auth()->user();
        
        return [
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            // User information
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'unique:users,email,' . $user->id],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['sometimes', 'confirmed', Password::min(8)],
            
            // Provider business information
            'business_name' => ['sometimes', 'string', 'max:255'],
            'business_type' => ['sometimes', 'string', 'max:100'],
            'registration_number' => ['nullable', 'string', 'max:100'],
            'region' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'url', 'max:255'],
            'description' => ['nullable', 'string'],
            'tax_number' => ['nullable', 'string', 'max:100'],
            
            // KYC Documents (nullable)
            'business_certificate' => ['nullable', 'file', 'mimes:jpeg,jpg,png,pdf', 'max:5120'],
            'id_card' => ['nullable', 'file', 'mimes:jpeg,jpg,png,pdf', 'max:5120'],
            
            // Profile information
            'emergency_contact' => ['nullable', 'string', 'max:20'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'password.confirmed' => 'The password confirmation does not match.',
            'email.unique' => 'This email address is already taken.',
            'website.url' => 'Please provide a valid website URL.',
        ];
    }
}
