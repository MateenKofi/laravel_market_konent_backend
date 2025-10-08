<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterProviderRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // User registration fields (required)
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
            'image' => 'required|image|mimes:jpeg,png,jpg|max:2048',
            
            // Basic business information (required)
            'business_name' => 'required|string|max:255',
            'business_type' => 'required|string|max:100',
            'address' => 'required|string|max:500',
            
            // Optional fields for basic registration
            'phone' => 'nullable|string|max:20',
            'registration_number' => 'nullable|string|max:100',
            'website' => 'nullable|url|max:255',
            'description' => 'nullable|string|max:1000',
            'tax_number' => 'nullable|string|max:100',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'bank_details' => 'nullable|array',
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'This email is already registered.',
            'password.confirmed' => 'Password confirmation does not match.',
            'image.required' => 'Profile image is required.',
            'image.image' => 'Profile image must be a valid image.',
            'image.mimes' => 'Profile image must be a JPEG, PNG, or JPG file.',
            'image.max' => 'Profile image file size must not exceed 2MB.',
            'business_name.required' => 'Business name is required.',
            'business_type.required' => 'Business type is required.',
            'address.required' => 'Business address is required.',
            'website.url' => 'Please enter a valid website URL.',
            'logo.image' => 'Logo must be a valid image.',
            'logo.mimes' => 'Logo must be a JPEG, PNG, or JPG file.',
            'logo.max' => 'Logo file size must not exceed 2MB.',
        ];
    }
}