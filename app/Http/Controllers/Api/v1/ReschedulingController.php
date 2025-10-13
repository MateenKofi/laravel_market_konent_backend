<?php

namespace App\Http\Controllers\Api\v1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\v1\Users\CreateReschedulingRequest;
use App\Http\Controllers\Api\v1\BookingController;
use App\Http\Resources\v1\Users\ReschedulingRequestResource;
use App\Models\ReschedulingRequest;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class ReschedulingController extends Controller
{
    /**
     * Display rescheduling requests for user's bookings.
     */
    public function index(Request $request): JsonResponse
    {
        $user = auth()->user();
        $query = ReschedulingRequest::with(['booking.service', 'booking.client', 'booking.provider', 'requestedBy', 'processedBy']);

        // Role-based filtering
        if ($user->hasRole('provider')) {
            $query->whereHas('booking', function ($q) use ($user) {
                $q->where('provider_id', $user->provider->id);
            });
        } elseif ($user->hasRole('client')) {
            $query->whereHas('booking', function ($q) use ($user) {
                $q->where('client_id', $user->id);
            });
        }
        // Admins and super admins can see all requests

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('booking_id')) {
            $query->where('booking_id', $request->booking_id);
        }

        if ($request->filled('from_date')) {
            $query->where('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->where('created_at', '<=', $request->to_date);
        }

        $requests = $query->orderBy('created_at', 'desc')
                         ->paginate($request->get('per_page', 15));

        return ApiResponse::success(ReschedulingRequestResource::collection($requests), 'Rescheduling requests retrieved successfully', 200);
    }

    /**
     * Create a rescheduling request for a booking.
     */
    public function store(CreateReschedulingRequest $request): JsonResponse
    {
        DB::beginTransaction();
        try {
            $user = auth()->user();
            $booking = Booking::findOrFail($request->booking_id);

            // Check if user can request rescheduling for this booking
            if (!$this->canRequestRescheduling($user, $booking)) {
                return ApiResponse::forbidden('You cannot request rescheduling for this booking');
            }

            // Validate eligibility
            $ineligibilityReasons = $booking->checkReschedulingEligibility();
            if (!empty($ineligibilityReasons)) {
                return ApiResponse::validationError([
                    'booking_id' => $ineligibilityReasons
                ]);
            }

            // Parse the new date and time
            $newDate = Carbon::parse($request->requested_date);
            $newStartTime = $request->requested_start_time;
            $newEndTime = $request->requested_end_time;

            // Validate that new time is in the future
            $newDateTime = Carbon::createFromFormat('Y-m-d H:i', $newDate->toDateString() . ' ' . $newStartTime);
            if ($newDateTime->isPast()) {
                return ApiResponse::validationError([
                    'requested_date' => ['New booking time must be in the future']
                ]);
            }

            // Create the rescheduling request
            $reschedulingRequest = ReschedulingRequest::createRequest(
                $booking,
                $user,
                $newDate,
                $newStartTime,
                $newEndTime,
                $request->reason
            );

            DB::commit();

            $reschedulingRequest->load(['booking.service', 'booking.client', 'booking.provider', 'requestedBy']);

            return ApiResponse::success(
                new ReschedulingRequestResource($reschedulingRequest),
                'Rescheduling request created successfully. Waiting for approval.',
                201
            );

        } catch (ValidationException $e) {
            DB::rollBack();
            return ApiResponse::validationError($e->errors());
        } catch (\Exception $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to create rescheduling request', [
                'error' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Display the specified rescheduling request.
     */
    public function show(ReschedulingRequest $reschedulingRequest): JsonResponse
    {
        $user = auth()->user();

        // Check if user can view this request
        if (!$this->canAccessReschedulingRequest($user, $reschedulingRequest)) {
            return ApiResponse::forbidden('Access denied');
        }

        $reschedulingRequest->load(['booking.service', 'booking.client', 'booking.provider', 'requestedBy', 'processedBy']);

        return ApiResponse::success(new ReschedulingRequestResource($reschedulingRequest));
    }

    /**
     * Approve a rescheduling request.
     */
    public function approve(Request $request, ReschedulingRequest $reschedulingRequest): JsonResponse
    {
        $request->validate([
            'response_message' => 'nullable|string|max:500',
        ]);

        $user = auth()->user();

        if (!$reschedulingRequest->canBeProcessedBy($user)) {
            return ApiResponse::forbidden('You cannot approve this rescheduling request');
        }

        if ($reschedulingRequest->status !== ReschedulingRequest::STATUS_PENDING) {
            return ApiResponse::error('This request has already been processed');
        }

        // Check for conflicts in the new schedule
        if ($reschedulingRequest->hasProviderConflict()) {
            return ApiResponse::validationError([
                'requested_date' => ['The requested time conflicts with provider availability or existing bookings']
            ]);
        }

        DB::beginTransaction();
        try {
            $approved = $reschedulingRequest->approve($user, $request->response_message);

            if ($approved) {
                DB::commit();

                $reschedulingRequest->load(['booking.service', 'booking.client', 'booking.provider', 'processedBy']);

                return ApiResponse::success(
                    new ReschedulingRequestResource($reschedulingRequest),
                    'Rescheduling request approved. Booking has been updated.',
                    200
                );
            } else {
                DB::rollBack();
                return ApiResponse::error('Failed to approve rescheduling request');
            }

        } catch (\Exception $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to approve rescheduling request');
        }
    }

    /**
     * Reject a rescheduling request.
     */
    public function reject(Request $request, ReschedulingRequest $reschedulingRequest): JsonResponse
    {
        $request->validate([
            'response_message' => 'nullable|string|max:500',
        ]);

        $user = auth()->user();

        if (!$reschedulingRequest->canBeProcessedBy($user)) {
            return ApiResponse::forbidden('You cannot reject this rescheduling request');
        }

        if ($reschedulingRequest->status !== ReschedulingRequest::STATUS_PENDING) {
            return ApiResponse::error('This request has already been processed');
        }

        DB::beginTransaction();
        try {
            $rejected = $reschedulingRequest->reject($user, $request->response_message);

            if ($rejected) {
                DB::commit();

                $reschedulingRequest->load(['booking.service', 'booking.client', 'booking.provider', 'processedBy']);

                return ApiResponse::success(
                    new ReschedulingRequestResource($reschedulingRequest),
                    'Rescheduling request rejected.',
                    200
                );
            } else {
                DB::rollBack();
                return ApiResponse::error('Failed to reject rescheduling request');
            }

        } catch (\Exception $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to reject rescheduling request');
        }
    }

    /**
     * Cancel a rescheduling request (by the requester).
     */
    public function cancel(ReschedulingRequest $reschedulingRequest): JsonResponse
    {
        $user = auth()->user();

        if (!$reschedulingRequest->canBeProcessedBy($user)) {
            return ApiResponse::forbidden('You cannot cancel this rescheduling request');
        }

        DB::beginTransaction();
        try {
            $cancelled = $reschedulingRequest->cancel($user);

            if ($cancelled) {
                DB::commit();

                return ApiResponse::success(
                    null,
                    'Rescheduling request cancelled successfully',
                    200
                );
            } else {
                DB::rollBack();
                return ApiResponse::error('Failed to cancel rescheduling request');
            }

        } catch (\Exception $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to cancel rescheduling request');
        }
    }

    /**
     * Get rescheduling requests for a specific booking.
     */
    public function getBookingRequests(Booking $booking): JsonResponse
    {
        $user = auth()->user();

        // Check if user can view this booking's rescheduling requests
        if (!$this->canAccessBookingRescheduling($user, $booking)) {
            return ApiResponse::forbidden('Access denied');
        }

        $requests = $booking->reschedulingRequests()
            ->with(['requestedBy', 'processedBy'])
            ->orderBy('created_at', 'desc')
            ->get();

        return ApiResponse::success(ReschedulingRequestResource::collection($requests), 'Booking rescheduling history retrieved successfully', 200);
    }

    /**
     * Check if user can request rescheduling for a booking.
     */
    private function canRequestRescheduling(User $user, Booking $booking): bool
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

    /**
     * Check if user can access a rescheduling request.
     */
    private function canAccessReschedulingRequest(User $user, ReschedulingRequest $reschedulingRequest): bool
    {
        // User can access their own requests
        if ($reschedulingRequest->requested_by === $user->id) {
            return true;
        }

        // Provider can access requests for their bookings
        if ($user->hasRole('provider') && $reschedulingRequest->booking->provider_id === $user->provider->id) {
            return true;
        }

        // Client can access requests for their bookings
        if ($user->hasRole('client') && $reschedulingRequest->booking->client_id === $user->id) {
            return true;
        }

        // Admins can access any request
        return $user->hasAnyRole(['admin', 'super_admin']);
    }

    /**
     * Check if user can access rescheduling for a booking.
     */
    private function canAccessBookingRescheduling(User $user, Booking $booking): bool
    {
        return $this->canRequestRescheduling($user, $booking);
    }
}
