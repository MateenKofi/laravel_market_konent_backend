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

            // Recurring booking options (all optional)
            'is_recurring' => 'boolean',
            'frequency' => 'required_with:is_recurring|in:daily,weekly,monthly,yearly',
            'interval' => 'required_with:is_recurring|integer|min:1|max:52',
            'days_of_week' => 'required_if:frequency,weekly|array',
            'days_of_week.*' => 'integer|between:0,6', // 0=Sunday, 6=Saturday
            'day_of_month' => 'required_if:frequency,monthly|integer|between:1,31',
            'end_date' => 'required_with:is_recurring|date|after:scheduled_date',
            'max_occurrences' => 'integer|min:1|max:100',
            'recurring_title' => 'string|max:255',
            'recurring_notes' => 'string|max:500',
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

            // Recurring booking validation messages
            'frequency.required_with' => 'Please specify the frequency for recurring bookings.',
            'frequency.in' => 'Frequency must be daily, weekly, monthly, or yearly.',
            'interval.required_with' => 'Please specify the interval for recurring bookings.',
            'interval.min' => 'Interval must be at least 1.',
            'interval.max' => 'Interval cannot exceed 52.',
            'days_of_week.required_if' => 'Please specify which days of the week for weekly recurring bookings.',
            'days_of_week.between' => 'Day of week must be between 0 (Sunday) and 6 (Saturday).',
            'day_of_month.required_if' => 'Please specify which day of the month for monthly recurring bookings.',
            'day_of_month.between' => 'Day of month must be between 1 and 31.',
            'end_date.required_with' => 'Please specify an end date for recurring bookings.',
            'end_date.after' => 'End date must be after the start date.',
            'max_occurrences.min' => 'Maximum occurrences must be at least 1.',
            'max_occurrences.max' => 'Maximum occurrences cannot exceed 100.',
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
            'is_recurring' => 'recurring booking',
            'frequency' => 'frequency',
            'interval' => 'interval',
            'days_of_week' => 'days of week',
            'day_of_month' => 'day of month',
            'end_date' => 'end date',
            'max_occurrences' => 'maximum occurrences',
            'recurring_title' => 'recurring booking title',
            'recurring_notes' => 'recurring booking notes',
        ];
    }
}
