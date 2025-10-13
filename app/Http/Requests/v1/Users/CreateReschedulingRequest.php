<?php

namespace App\Http\Requests\v1\Users;

use Illuminate\Foundation\Http\FormRequest;

class CreateReschedulingRequest extends FormRequest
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
            'booking_id' => 'required|exists:bookings,id',
            'requested_date' => 'required|date|after:today',
            'requested_start_time' => 'required|date_format:H:i',
            'requested_end_time' => 'required|date_format:H:i|after:requested_start_time',
            'reason' => 'nullable|string|max:500',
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
            'booking_id.required' => 'Please specify the booking to reschedule.',
            'booking_id.exists' => 'The specified booking does not exist.',
            'requested_date.required' => 'Please specify the new date for the booking.',
            'requested_date.after' => 'The new date must be in the future.',
            'requested_start_time.required' => 'Please specify the new start time.',
            'requested_start_time.date_format' => 'Start time must be in HH:MM format.',
            'requested_end_time.required' => 'Please specify the new end time.',
            'requested_end_time.date_format' => 'End time must be in HH:MM format.',
            'requested_end_time.after' => 'End time must be after start time.',
            'reason.max' => 'Reason cannot exceed 500 characters.',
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
            'booking_id' => 'booking',
            'requested_date' => 'new date',
            'requested_start_time' => 'new start time',
            'requested_end_time' => 'new end time',
            'reason' => 'reason for rescheduling',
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
            $booking = \App\Models\Booking::find($this->booking_id);

            if (!$booking) {
                return;
            }

            // Check if booking can be rescheduled
            $ineligibilityReasons = $booking->checkReschedulingEligibility();
            if (!empty($ineligibilityReasons)) {
                foreach ($ineligibilityReasons as $reason) {
                    $validator->errors()->add('booking_id', $reason);
                }
            }

            // Check if user can request rescheduling for this booking
            $user = auth()->user();
            if (!$this->canUserRequestRescheduling($user, $booking)) {
                $validator->errors()->add('booking_id', 'You cannot request rescheduling for this booking.');
            }

            // Check if there's already a pending request
            if ($booking->hasPendingRescheduling()) {
                $validator->errors()->add('booking_id', 'There is already a pending rescheduling request for this booking.');
            }

            // Validate that new time doesn't conflict with current booking time
            $newDateTime = \Carbon\Carbon::createFromFormat('Y-m-d H:i',
                $this->requested_date . ' ' . $this->requested_start_time);

            $currentDateTime = \Carbon\Carbon::createFromFormat('Y-m-d H:i',
                $booking->scheduled_date . ' ' . $booking->start_time);

            if ($newDateTime->equalTo($currentDateTime)) {
                $validator->errors()->add('requested_date', 'The new time is the same as the current booking time.');
            }
        });
    }

    /**
     * Check if user can request rescheduling for this booking.
     */
    private function canUserRequestRescheduling($user, $booking)
    {
        // Client can request rescheduling for their own bookings
        if ($user->hasRole('client') && $booking->client_id === $user->id) {
            return true;
        }

        // Provider can request rescheduling for their bookings
        if ($user->hasRole('provider') && $booking->provider_id === $user->provider->id) {
            return true;
        }

        // Admins can request rescheduling for any booking
        return $user->hasAnyRole(['admin', 'super_admin']);
    }
}
