<?php

namespace App\Http\Requests\v1\Users;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $staff = $this->route('staff');
        $userId = optional($staff?->user)->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                // ✅ Allow reusing existing email for this staff’s user
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'phone' => [
                'required',
                'string',
                // ✅ Same logic for phone
                Rule::unique('users', 'phone')->ignore($userId),
            ],
            'status' => ['nullable', 'in:active,inactive'],
            'address' => ['nullable', 'string', 'max:255'],
            'emergency_contact' => ['nullable', 'string', 'max:255'],
            'availability' => ['nullable', 'array'],

            // ✅ Validate each availability item safely
            'availability.*.day_of_week' => ['required_with:availability', 'string'],
            'availability.*.start_time' => ['required_with:availability', 'date_format:H:i'],
            'availability.*.end_time' => [
                'required_with:availability',
                'date_format:H:i',
                'after:availability.*.start_time',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'availability.*.day_of_week.required_with' => 'Each availability entry must have a day of the week.',
            'availability.*.start_time.required_with' => 'Each availability entry must include a start time.',
            'availability.*.end_time.required_with' => 'Each availability entry must include an end time.',
        ];
    }
}
