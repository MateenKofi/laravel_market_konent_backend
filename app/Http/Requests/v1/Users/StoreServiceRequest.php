<?php

namespace App\Http\Requests\v1\Users;

use App\Enums\DaysOfWeek;

class StoreServiceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Authorization is handled in the controller based on user roles
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'category_id' => 'required|integer|exists:service_categories,id',
            'provider_id' => 'required|integer|exists:providers,id',
            'price' => 'required|numeric|min:0',
            'status' => 'sometimes|in:active,inactive,under_review',
            'availability' => 'sometimes|array',
            'availability.*.day_of_week' => [
                'required_with:availability',
                'string',
                function ($attribute, $value, $fail) {
                    if (!array_key_exists($value, DaysOfWeek::all())) {
                        $fail("The {$attribute} must be a valid day of the week.");
                    }
                },
            ],
            'availability.*.start_time' => 'required_with:availability|date_format:H:i',
            'availability.*.end_time' => 'required_with:availability|date_format:H:i|after:availability.*.start_time',
            'images' => 'sometimes|array',
            'images.*' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Service name is required.',
            'description.required' => 'Service description is required.',
            'category_id.required' => 'Service category is required.',
            'category_id.exists' => 'Selected service category does not exist.',
            'provider_id.required' => 'Provider ID is required.',
            'provider_id.exists' => 'Selected provider does not exist.',
            'price.required' => 'Service price is required.',
            'price.numeric' => 'Service price must be a valid number.',
            'price.min' => 'Service price must be at least 0.',
            'status.in' => 'Service status must be one of: active, inactive, under_review.',
            'availability.array' => 'Availability must be an array.',
            'availability.*.day_of_week.in' => 'Day of week must be one of: Sunday, Monday, Tuesday, Wednesday, Thursday, Friday, Saturday.',
            'availability.*.start_time.date_format' => 'Start time must be in HH:MM format.',
            'availability.*.end_time.date_format' => 'End time must be in HH:MM format.',
            'availability.*.end_time.after' => 'End time must be after start time.',
            'images.array' => 'Images must be an array.',
            'images.*.image' => 'Each file must be a valid image.',
            'images.*.mimes' => 'Images must be of type: jpeg, png, jpg, gif.',
            'images.*.max' => 'Each image must not exceed 2MB.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'category_id' => 'service category',
            'availability.*.day_of_week' => 'day of week',
            'availability.*.start_time' => 'start time',
            'availability.*.end_time' => 'end time',
        ];
    }
}
