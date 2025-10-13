<?php

namespace App\Http\Requests\v1\Users;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\RecurringBooking;

class UpdateRecurringBookingRequest extends FormRequest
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
            // Recurring pattern (all optional for updates)
            'frequency' => 'sometimes|in:' . implode(',', [
                RecurringBooking::FREQUENCY_DAILY,
                RecurringBooking::FREQUENCY_WEEKLY,
                RecurringBooking::FREQUENCY_MONTHLY,
                RecurringBooking::FREQUENCY_YEARLY
            ]),
            'interval' => 'sometimes|integer|min:1|max:52',
            'days_of_week' => 'sometimes|array|min:1|max:7',
            'days_of_week.*' => 'integer|between:0,6',
            'day_of_month' => 'sometimes|integer|between:1,31',

            // Schedule
            'start_time' => 'sometimes|date_format:H:i',
            'end_time' => 'sometimes|date_format:H:i|after:start_time',
            'start_date' => 'sometimes|date',
            'end_date' => 'sometimes|date|after:start_date',
            'max_occurrences' => 'sometimes|integer|min:1|max:1000',

            // Optional fields
            'title' => 'sometimes|string|max:255',
            'notes' => 'sometimes|string|max:1000',
            'is_active' => 'sometimes|boolean',
            'base_price' => 'sometimes|numeric|min:0',
            'final_price' => 'sometimes|numeric|min:0',
            'discount_amount' => 'sometimes|numeric|min:0',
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
            'frequency.in' => 'Invalid recurring frequency selected.',
            'interval.min' => 'Interval must be at least 1.',
            'interval.max' => 'Interval cannot exceed 52.',
            'days_of_week.*.between' => 'Day of week must be between 0 (Sunday) and 6 (Saturday).',
            'day_of_month.between' => 'Day of month must be between 1 and 31.',
            'end_time.after' => 'End time must be after start time.',
            'end_date.after' => 'End date must be after start date.',
            'max_occurrences.min' => 'Maximum occurrences must be at least 1.',
            'max_occurrences.max' => 'Maximum occurrences cannot exceed 1000.',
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
            $recurringBooking = $this->route('recurringBooking');

            // Validate frequency-specific requirements for updates
            if ($this->filled('frequency')) {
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
                        if (empty($dayOfMonth)) {
                            $validator->errors()->add('day_of_month', 'Day of month is required for monthly recurring bookings.');
                        }
                        break;
                }
            }

            // Validate pricing logic for updates
            $basePrice = $this->input('base_price');
            $finalPrice = $this->input('final_price');
            $discountAmount = $this->input('discount_amount');

            if ($finalPrice !== null && $basePrice !== null && $finalPrice > $basePrice) {
                // Premium pricing is allowed for updates too
            }

            if ($discountAmount !== null && $basePrice !== null && $discountAmount > $basePrice) {
                $validator->errors()->add('discount_amount', 'Discount amount cannot exceed base price.');
            }

            // Validate that pattern changes don't affect past bookings inappropriately
            if ($this->hasAny(['start_time', 'end_time', 'frequency', 'interval', 'days_of_week', 'day_of_month'])) {
                $pastBookings = $recurringBooking->bookings()
                    ->where('scheduled_date', '<', now()->toDateString())
                    ->where('status', '!=', 'cancelled')
                    ->count();

                if ($pastBookings > 0) {
                    $validator->errors()->add('pattern_change', 'Cannot change recurring pattern when there are past bookings. Please create a new recurring booking instead.');
                }
            }
        });
    }
}
