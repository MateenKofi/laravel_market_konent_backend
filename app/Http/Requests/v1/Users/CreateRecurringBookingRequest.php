<?php

namespace App\Http\Requests\v1\Users;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\RecurringBooking;

class CreateRecurringBookingRequest extends FormRequest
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
            'service_id' => 'required|exists:services,id',
            'provider_id' => 'required|exists:providers,id',

            // Recurring pattern
            'frequency' => 'required|in:' . implode(',', [
                RecurringBooking::FREQUENCY_DAILY,
                RecurringBooking::FREQUENCY_WEEKLY,
                RecurringBooking::FREQUENCY_MONTHLY,
                RecurringBooking::FREQUENCY_YEARLY
            ]),
            'interval' => 'required|integer|min:1|max:52',
            'days_of_week' => 'nullable|array|min:1|max:7',
            'days_of_week.*' => 'integer|between:0,6', // 0=Sunday, 6=Saturday
            'day_of_month' => 'nullable|integer|between:1,31',

            // Schedule
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'start_date' => 'required|date|after:today',
            'end_date' => 'nullable|date|after:start_date',
            'max_occurrences' => 'nullable|integer|min:1|max:1000',

            // Optional fields
            'title' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'base_price' => 'nullable|numeric|min:0',
            'final_price' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',

            // Generation options
            'generate_initial_bookings' => 'sometimes|boolean',
            'initial_booking_count' => 'nullable|integer|min:1|max:20',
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
            'frequency.required' => 'Please select a recurring frequency.',
            'frequency.in' => 'Invalid recurring frequency selected.',
            'interval.min' => 'Interval must be at least 1.',
            'interval.max' => 'Interval cannot exceed 52.',
            'days_of_week.required' => 'Please select at least one day for weekly recurring bookings.',
            'days_of_week.*.between' => 'Day of week must be between 0 (Sunday) and 6 (Saturday).',
            'day_of_month.between' => 'Day of month must be between 1 and 31.',
            'end_time.after' => 'End time must be after start time.',
            'start_date.after' => 'Start date must be in the future.',
            'end_date.after' => 'End date must be after start date.',
            'max_occurrences.min' => 'Maximum occurrences must be at least 1.',
            'max_occurrences.max' => 'Maximum occurrences cannot exceed 1000.',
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
            'service_id' => 'service',
            'provider_id' => 'provider',
            'frequency' => 'recurring frequency',
            'interval' => 'interval',
            'days_of_week' => 'days of week',
            'day_of_month' => 'day of month',
            'start_time' => 'start time',
            'end_time' => 'end time',
            'start_date' => 'start date',
            'end_date' => 'end date',
            'max_occurrences' => 'maximum occurrences',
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
            // Validate frequency-specific requirements
            $frequency = $this->input('frequency');
            $daysOfWeek = $this->input('days_of_week');
            $dayOfMonth = $this->input('day_of_month');

            switch ($frequency) {
                case RecurringBooking::FREQUENCY_WEEKLY:
                    if (empty($daysOfWeek)) {
                        $validator->errors()->add('days_of_week', 'Days of week are required for weekly recurring bookings.');
                    }
                    break;

                case RecurringBooking::FREQUENCY_MONTHLY:
                    if (empty($dayOfMonth) && empty($this->input('start_date'))) {
                        $validator->errors()->add('day_of_month', 'Day of month is required for monthly recurring bookings.');
                    }
                    break;
            }

            // Validate that end_date or max_occurrences is provided
            if (empty($this->input('end_date')) && empty($this->input('max_occurrences'))) {
                $validator->errors()->add('end_date', 'Please specify either an end date or maximum occurrences.');
            }

            // Validate pricing logic
            $basePrice = $this->input('base_price');
            $finalPrice = $this->input('final_price');
            $discountAmount = $this->input('discount_amount');

            if ($finalPrice && $basePrice && $finalPrice > $basePrice) {
                // Premium pricing is allowed, but warn about it
            }

            if ($discountAmount && $basePrice && $discountAmount > $basePrice) {
                $validator->errors()->add('discount_amount', 'Discount amount cannot exceed base price.');
            }
        });
    }
}
