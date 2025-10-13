<?php

namespace App\Http\Controllers\Api\v1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\v1\Users\CreateRecurringBookingRequest;
use App\Http\Requests\v1\Users\UpdateRecurringBookingRequest;
use App\Http\Resources\v1\Users\RecurringBookingResource;
use App\Http\Resources\v1\Users\BookingResource;
use App\Models\RecurringBooking;
use App\Models\User;
use App\Services\RecurringBookingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecurringBookingController extends Controller
{
    protected $recurringBookingService;

    public function __construct(RecurringBookingService $recurringBookingService)
    {
        $this->recurringBookingService = $recurringBookingService;
    }

    /**
     * Display a listing of recurring bookings.
     */
    public function index(Request $request): JsonResponse
    {
        $user = auth()->user();
        $query = RecurringBooking::with(['service', 'provider', 'client']);

        // Role-based filtering
        if ($user->hasRole('provider')) {
            $query->where('provider_id', $user->provider->id);
        } elseif ($user->hasRole('client')) {
            $query->where('client_id', $user->id);
        }
        // Admins and super admins can see all recurring bookings

        // Apply filters
        if ($request->filled('frequency')) {
            $query->where('frequency', $request->frequency);
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->filled('service_id')) {
            $query->where('service_id', $request->service_id);
        }

        if ($request->filled('provider_id')) {
            $query->where('provider_id', $request->provider_id);
        }

        $recurringBookings = $query->orderBy('created_at', 'desc')
                                   ->paginate($request->get('per_page', 15));

        return ApiResponse::success(RecurringBookingResource::collection($recurringBookings), 'Recurring bookings retrieved successfully', 200);
    }

    /**
     * Store a newly created recurring booking.
     */
    public function store(CreateRecurringBookingRequest $request): JsonResponse
    {
        DB::beginTransaction();
        try {
            $user = auth()->user();

            // Validate that the user can create recurring bookings
            if (!$user->hasAnyRole(['client', 'admin', 'super_admin'])) {
                return ApiResponse::forbidden('Only clients can create recurring bookings');
            }

            $recurringBooking = new RecurringBooking($request->only([
                'client_id',
                'service_id',
                'provider_id',
                'frequency',
                'interval',
                'days_of_week',
                'day_of_month',
                'start_time',
                'end_time',
                'start_date',
                'end_date',
                'max_occurrences',
                'title',
                'notes',
                'base_price',
                'final_price',
                'discount_amount',
            ]));

            // Set client_id if not provided (current user is client)
            if (!$recurringBooking->client_id) {
                $recurringBooking->client_id = $user->id;
            }

            // Calculate duration
            $recurringBooking->duration_minutes = $recurringBooking->start_time->diffInMinutes($recurringBooking->end_time);

            $recurringBooking->save();

            // Generate initial bookings if requested
            if ($request->boolean('generate_initial_bookings', false)) {
                $this->recurringBookingService->generateBookings($recurringBooking, $request->get('initial_booking_count', 5));
            }

            DB::commit();

            $recurringBooking->load(['service', 'provider', 'client']);

            return ApiResponse::success(
                new RecurringBookingResource($recurringBooking),
                'Recurring booking created successfully',
                201
            );

        } catch (ValidationException $e) {
            DB::rollBack();
            return ApiResponse::validationError($e->errors());
        } catch (\Exception $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to create recurring booking', [
                'error' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Display the specified recurring booking.
     */
    public function show(RecurringBooking $recurringBooking): JsonResponse
    {
        $user = auth()->user();

        // Check if user has access to this recurring booking
        if (!$this->canAccessRecurringBooking($user, $recurringBooking)) {
            return ApiResponse::forbidden('Access denied');
        }

        $recurringBooking->load(['service', 'provider', 'client', 'bookings' => function ($query) {
            $query->orderBy('scheduled_date')->limit(10);
        }]);

        return ApiResponse::success(new RecurringBookingResource($recurringBooking));
    }

    /**
     * Update the specified recurring booking.
     */
    public function update(UpdateRecurringBookingRequest $request, RecurringBooking $recurringBooking): JsonResponse
    {
        DB::beginTransaction();
        try {
            $user = auth()->user();

            // Check if user has permission to update this recurring booking
            if (!$this->canModifyRecurringBooking($user, $recurringBooking)) {
                return ApiResponse::forbidden('Access denied');
            }

            // Update basic recurring booking information
            $recurringBooking->fill($request->only([
                'frequency',
                'interval',
                'days_of_week',
                'day_of_month',
                'start_time',
                'end_time',
                'start_date',
                'end_date',
                'max_occurrences',
                'title',
                'notes',
                'is_active',
                'base_price',
                'final_price',
                'discount_amount',
            ]));

            // Recalculate duration if times changed
            if ($request->hasAny(['start_time', 'end_time'])) {
                $recurringBooking->duration_minutes = $recurringBooking->start_time->diffInMinutes($recurringBooking->end_time);
            }

            $recurringBooking->save();

            // Update future bookings if pattern changed
            if ($request->hasAny(['start_time', 'end_time', 'frequency', 'interval', 'days_of_week', 'day_of_month'])) {
                $this->recurringBookingService->updateFutureBookings($recurringBooking, $request->only([
                    'start_time',
                    'end_time',
                    'notes'
                ]));
            }

            DB::commit();

            $recurringBooking->load(['service', 'provider', 'client']);

            return ApiResponse::success(
                new RecurringBookingResource($recurringBooking),
                'Recurring booking updated successfully',
                200
            );

        } catch (ValidationException $e) {
            DB::rollBack();
            return ApiResponse::validationError($e->errors());
        } catch (\Exception $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to update recurring booking', [
                'error' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Generate future bookings for a recurring booking.
     */
    public function generateBookings(Request $request, RecurringBooking $recurringBooking): JsonResponse
    {
        $request->validate([
            'count' => 'required|integer|min:1|max:50',
        ]);

        $user = auth()->user();

        if (!$this->canModifyRecurringBooking($user, $recurringBooking)) {
            return ApiResponse::forbidden('Access denied');
        }

        try {
            $bookings = $this->recurringBookingService->generateBookings($recurringBooking, $request->count);

            return ApiResponse::success(
                BookingResource::collection($bookings),
                "Generated {$request->count} future bookings successfully",
                200
            );

        } catch (\Exception $e) {
            return ApiResponse::serverError('Failed to generate bookings', [
                'error' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Cancel all future bookings in a recurring series.
     */
    public function cancelFutureBookings(RecurringBooking $recurringBooking): JsonResponse
    {
        $user = auth()->user();

        if (!$this->canModifyRecurringBooking($user, $recurringBooking)) {
            return ApiResponse::forbidden('Access denied');
        }

        try {
            $cancelledCount = $recurringBooking->cancelFutureBookings();

            return ApiResponse::success(
                null,
                "Cancelled {$cancelledCount} future bookings in the series",
                200
            );

        } catch (\Exception $e) {
            return ApiResponse::serverError('Failed to cancel future bookings');
        }
    }

    /**
     * Get upcoming bookings for a recurring booking.
     */
    public function getUpcomingBookings(Request $request, RecurringBooking $recurringBooking): JsonResponse
    {
        $request->validate([
            'count' => 'sometimes|integer|min:1|max:20',
        ]);

        $user = auth()->user();

        if (!$this->canAccessRecurringBooking($user, $recurringBooking)) {
            return ApiResponse::forbidden('Access denied');
        }

        $count = $request->get('count', 10);
        $upcomingBookings = $recurringBooking->bookings()
            ->where('scheduled_date', '>=', now()->toDateString())
            ->where('status', '!=', 'cancelled')
            ->orderBy('scheduled_date')
            ->limit($count)
            ->get();

        return ApiResponse::success(
            BookingResource::collection($upcomingBookings),
            "Retrieved {$upcomingBookings->count()} upcoming bookings",
            200
        );
    }

    /**
     * Delete a recurring booking (and optionally its instances).
     */
    public function destroy(Request $request, RecurringBooking $recurringBooking): JsonResponse
    {
        $request->validate([
            'delete_instances' => 'sometimes|boolean',
        ]);

        $user = auth()->user();

        if (!$this->canModifyRecurringBooking($user, $recurringBooking)) {
            return ApiResponse::forbidden('Access denied');
        }

        DB::beginTransaction();
        try {
            $deleteInstances = $request->boolean('delete_instances', false);

            if ($deleteInstances) {
                // Delete all associated bookings
                $recurringBooking->bookings()->delete();
            }

            // Delete the recurring booking template
            $recurringBooking->delete();

            DB::commit();

            $message = $deleteInstances
                ? 'Recurring booking and all its instances deleted successfully'
                : 'Recurring booking template deleted (instances preserved)';

            return ApiResponse::success(null, $message, 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to delete recurring booking');
        }
    }

    /**
     * Check if user can access recurring booking.
     */
    private function canAccessRecurringBooking(User $user, RecurringBooking $recurringBooking): bool
    {
        if ($user->hasAnyRole(['admin', 'super_admin'])) {
            return true;
        }

        if ($user->hasRole('provider') && $recurringBooking->provider_id === $user->provider->id) {
            return true;
        }

        if ($user->hasRole('client') && $recurringBooking->client_id === $user->id) {
            return true;
        }

        return false;
    }

    /**
     * Check if user can modify recurring booking.
     */
    private function canModifyRecurringBooking(User $user, RecurringBooking $recurringBooking): bool
    {
        return $this->canAccessRecurringBooking($user, $recurringBooking);
    }
}
