<?php

namespace App\Http\Requests\v1\Users;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->can('create-user');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'in:admin,provider,staff,client'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'status' => ['sometimes', 'in:active,inactive'],
            
            // Profile data
            'address' => ['nullable', 'string', 'max:500'],
            'emergency_contact' => ['nullable', 'string', 'max:20'],
            
            // Provider-specific data
            'business_name' => ['required_if:role,provider', 'string', 'max:255'],
            'business_type' => ['required_if:role,provider', 'string', 'max:100'],
            'registration_number' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'url', 'max:255'],
            'description' => ['nullable', 'string'],
            
            // Staff-specific data
            'provider_id' => ['required_if:role,staff', 'exists:providers,id'],
            'staff_role' => ['required_if:role,staff', 'string', 'max:100'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'password.confirmed' => 'The password confirmation does not match.',
            'business_name.required_if' => 'Business name is required for providers.',
            'business_type.required_if' => 'Business type is required for providers.',
            'provider_id.required_if' => 'Provider is required for staff members.',
            'staff_role.required_if' => 'Staff role is required for staff members.',
        ];
    }
}