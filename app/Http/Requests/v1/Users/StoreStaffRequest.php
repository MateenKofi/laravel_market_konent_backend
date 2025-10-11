<?php

namespace App\Http\Requests\v1\Users;

use App\Enums\DaysOfWeek;
use Illuminate\Foundation\Http\FormRequest;

class StoreStaffRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Adjust authorization logic as needed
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
            'password' => ['required', 'confirmed'],
    
            // Staff-specific data
            'provider_id' => ['required', 'exists:providers,id'],
            'staff_role' => ['required', 'string', 'max:100'],
            'status' => ['sometimes', 'in:active,inactive,on_leave'],
    
            // Profile data
            'address' => ['nullable', 'string', 'max:500'],
            'emergency_contact' => ['nullable', 'string', 'max:20'],
    
            // Availability
            'availability' => ['nullable', 'array'],
            'availability.*.day_of_week' => [
                'required_with:availability',
                'string',
                function ($attribute, $value, $fail) {
                    if (!array_key_exists($value, DaysOfWeek::all())) {
                        $fail("The {$attribute} must be a valid day of the week.");
                    }
                },
            ],
            'availability.*.start_time' => ['required_with:availability', 'date_format:H:i'],
            'availability.*.end_time' => ['required_with:availability', 'date_format:H:i', 'after:availability.*.start_time'],
        ];
    }
    
}
