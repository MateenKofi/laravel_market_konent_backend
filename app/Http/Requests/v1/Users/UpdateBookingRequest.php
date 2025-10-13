<?php

namespace App\Http\Requests\v1\Users;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBookingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'status' => 'sometimes|in:pending,confirmed,completed,cancelled',
            'scheduled_date' => 'sometimes|date|after:today',
            'start_time' => 'sometimes|date_format:H:i',
            'end_time' => 'sometimes|date_format:H:i|after:start_time',
            'payment_status' => 'sometimes|in:pending,paid,failed,refunded',

            // Price override fields (optional, for authorized users only)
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
            'status.in' => 'Invalid booking status.',
            'payment_status.in' => 'Invalid payment status.',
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
            'scheduled_date' => 'booking date',
            'start_time' => 'start time',
            'end_time' => 'end time',
            'final_price' => 'final price',
            'discount_amount' => 'discount amount',
        ];
    }

    /**
     * Configure the validator instance.
     *
     * @param  \Illuminate\Validation\Validator  $validator
     * @return void
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $user = auth()->user();
            $booking = $this->route('booking');

            // Only providers and admins can modify pricing
            if ($this->hasAny(['final_price', 'discount_amount', 'price_override_reason'])) {
                if (!$user->hasAnyRole(['provider', 'admin', 'super_admin'])) {
                    $validator->errors()->add('final_price', 'Only providers and admins can modify pricing.');
                }
            }

            // Check if booking can be updated (only pending/confirmed can be modified)
            if ($this->filled('status') && $booking) {
                if (!in_array($booking->status, ['pending', 'confirmed'])) {
                    $validator->errors()->add('status', 'Only pending or confirmed bookings can be updated.');
                }
            }
        });
    }
}
