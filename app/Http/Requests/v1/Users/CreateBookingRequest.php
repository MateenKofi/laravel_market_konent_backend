<?php

namespace App\Http\Requests\v1\Users;

use Illuminate\Foundation\Http\FormRequest;

class CreateBookingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return auth()->check() && auth()->user()->hasAnyRole(['client', 'admin', 'super_admin']);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'client_id' => 'nullable|exists:users,id',
            'provider_id' => 'required|exists:providers,id',
            'service_id' => 'required|exists:services,id',
            'status' => 'sometimes|in:pending,confirmed,cancelled',
            'scheduled_date' => 'required|date|after:today',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'payment_status' => 'sometimes|in:pending,paid,failed,refunded',

            // Price override fields (optional)
            'final_price' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'price_override_reason' => 'nullable|string|max:255',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'scheduled_date.after' => 'Booking date must be in the future.',
            'end_time.after' => 'End time must be after start time.',
            'provider_id.required' => 'Please select a provider.',
            'service_id.required' => 'Please select a service.',
            'final_price.min' => 'Final price cannot be negative.',
            'discount_amount.min' => 'Discount amount cannot be negative.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array
     */
    public function attributes()
    {
        return [
            'client_id' => 'client',
            'provider_id' => 'provider',
            'service_id' => 'service',
            'scheduled_date' => 'booking date',
            'start_time' => 'start time',
            'end_time' => 'end time',
            'final_price' => 'final price',
            'discount_amount' => 'discount amount',
        ];
    }
}
