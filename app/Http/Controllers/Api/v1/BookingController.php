<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Requests\v1\Users\CancelBookingRequest;
use App\Http\Requests\v1\Users\CreateBookingRequest;
use App\Http\Requests\v1\Users\UpdateBookingRequest;
use App\Http\Resources\v1\Users\BookingResource;
use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use App\Models\RecurringBooking;
use App\Services\RecurringBookingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class BookingController extends Controller
{
    protected $recurringBookingService;

    public function __construct(RecurringBookingService $recurringBookingService)
    {
        $this->recurringBookingService = $recurringBookingService;
    }

    /**
     * Display a listing of bookings with optional filters.
     */
    public function index(Request $request): JsonResponse
    {
        $user = auth()->user();
        $query = Booking::with(['service', 'client', 'provider', 'payment', 'priceOverrideBy']);

        // Role-based filtering
        if ($user->hasRole('provider')) {
            $query->where('provider_id', $user->provider->id);
        } elseif ($user->hasRole('client')) {
            $query->where('client_id', $user->id);
        } elseif ($user->hasRole('staff')) {
            $query->whereHas('staff', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            });
        }
        // Admins and super admins can see all bookings

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('service_id')) {
            $query->where('service_id', $request->service_id);
        }

        if ($request->filled('provider_id')) {
            $query->where('provider_id', $request->provider_id);
        }

        if ($request->filled('from_date')) {
            $query->where('scheduled_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->where('scheduled_date', '<=', $request->to_date);
        }

        // Filter by price overrides
        if ($request->filled('has_price_override')) {
            if ($request->has_price_override) {
                $query->whereNotNull('final_price')->whereColumn('final_price', '!=', 'base_price');
            } else {
                $query->where(function ($q) {
                    $q->whereNull('final_price')->orWhereColumn('final_price', 'base_price');
                });
            }
        }

        $bookings = $query->orderBy('scheduled_date', 'desc')
                         ->orderBy('start_time', 'desc')
                         ->paginate($request->get('per_page', 15));

        return ApiResponse::success(BookingResource::collection($bookings), 'Bookings retrieved successfully', 200);
    }

    /**
     * Store a newly created booking.
     */
    public function store(CreateBookingRequest $request): JsonResponse
    {
        DB::beginTransaction();
        try {
            $user = auth()->user();

            // Validate that the user can create bookings
            if (!$user->hasAnyRole(['client', 'admin', 'super_admin'])) {
                return ApiResponse::forbidden('Only clients can create bookings');
            }

            $service = Service::findOrFail($request->service_id);

            // Check if service is active
            if (!$service->isActive()) {
                return ApiResponse::error('Service is not available for booking', null, 422);
            }

            // Check service availability for requested time
            $requestedDateTime = $request->scheduled_date . ' ' . $request->start_time;
            $durationMinutes = $this->calculateDurationMinutes($request->start_time, $request->end_time);

            if (!$service->isAvailableAt($requestedDateTime, $durationMinutes)) {
                return ApiResponse::error('Service not available at the requested time. Please check the service schedule and try a different time.', null, 422);
            }

            // Handle recurring bookings
            if ($request->boolean('is_recurring')) {
                return $this->createRecurringBooking($request, $service, $user);
            }

            // Create single booking (existing logic)
            return $this->createSingleBooking($request, $service, $user);

        } catch (ValidationException $e) {
            DB::rollBack();
            return ApiResponse::validationError($e->errors());
        } catch (\Exception $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to create booking', [
                'error' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Create a single booking (existing logic extracted).
     */
    private function createSingleBooking(CreateBookingRequest $request, Service $service, User $user): JsonResponse
    {
        $booking = new Booking($request->only([
            'client_id',
            'provider_id',
            'service_id',
            'status',
            'scheduled_date',
            'start_time',
            'end_time',
            'payment_status'
        ]));

        // Set client_id if not provided (current user is client)
        if (!$booking->client_id) {
            $booking->client_id = $user->id;
        }

        // Set base price from service
        $booking->setBasePriceFromService();

        // Handle price override if provided
        if ($request->filled('final_price') || $request->filled('discount_amount')) {
            $finalPrice = $request->final_price ?? ($booking->base_price - ($request->discount_amount ?? 0));

            if ($user->hasRole('client')) {
                // Clients can request price changes but need approval
                $booking->final_price = $finalPrice;
                $booking->discount_amount = $request->discount_amount ?? 0;
                $booking->price_override_reason = $request->price_override_reason ?? 'Client requested price adjustment';
            } else {
                // Admins can directly apply price overrides
                $booking->applyPriceOverride($finalPrice, $request->price_override_reason, $user);
            }
        }

        $booking->save();

        $booking->load(['service', 'client', 'provider', 'payment']);

        return ApiResponse::success(
            new BookingResource($booking),
            'Booking created successfully',
            201
        );
    }

    /**
     * Create a recurring booking and generate individual bookings.
     */
    private function createRecurringBooking(CreateBookingRequest $request, Service $service, User $user): JsonResponse
    {
        $recurringBooking = RecurringBooking::create([
            'client_id' => $request->client_id ?? $user->id,
            'service_id' => $request->service_id,
            'provider_id' => $request->provider_id,
            'frequency' => $request->frequency,
            'interval' => $request->interval ?? 1,
            'days_of_week' => $request->days_of_week,
            'day_of_month' => $request->day_of_month,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'duration_minutes' => $this->calculateDurationMinutes($request->start_time, $request->end_time),
            'start_date' => $request->scheduled_date,
            'end_date' => $request->end_date,
            'max_occurrences' => $request->max_occurrences,
            'title' => $request->recurring_title,
            'notes' => $request->recurring_notes,
            'is_active' => true,
            'base_price' => $service->price,
            'final_price' => $request->final_price ?? $service->price,
            'discount_amount' => $request->discount_amount ?? 0,
        ]);

        // Generate individual bookings
        $bookings = $this->recurringBookingService->generateBookings($recurringBooking);

        return ApiResponse::success([
            'recurring_booking' => [
                'id' => $recurringBooking->id,
                'frequency' => $recurringBooking->frequency,
                'interval' => $recurringBooking->interval,
                'start_date' => $recurringBooking->start_date,
                'end_date' => $recurringBooking->end_date,
                'is_active' => $recurringBooking->is_active,
                'title' => $recurringBooking->title,
            ],
            'generated_bookings' => BookingResource::collection($bookings),
            'total_generated' => count($bookings),
        ], 'Recurring booking created successfully', 201);
    }

    /**
     * Display the specified booking.
     */
    public function show(Booking $booking): JsonResponse
    {
        $user = auth()->user();

        // Check if user has access to this booking
        if (!$this->canAccessBooking($user, $booking)) {
            return ApiResponse::forbidden('Access denied');
        }

        $booking->load(['service', 'client', 'provider', 'staff', 'payment', 'priceOverrideBy']);

        return ApiResponse::success(new BookingResource($booking));
    }

    /**
     * Update the specified booking.
     */
    public function update(UpdateBookingRequest $request, Booking $booking): JsonResponse
    {
        DB::beginTransaction();
        try {
            $user = auth()->user();

            // Check if user has permission to update this booking
            if (!$this->canUpdateBooking($user, $booking)) {
                return ApiResponse::forbidden('Access denied');
            }

            // Update basic booking information
            $booking->fill($request->only([
                'status',
                'scheduled_date',
                'start_time',
                'end_time',
                'payment_status'
            ]));

            // Handle price override updates
            if ($request->hasAny(['final_price', 'discount_amount', 'price_override_reason'])) {
                if (!$this->canModifyPrice($user, $booking)) {
                    return ApiResponse::forbidden('Only providers and admins can modify pricing');
                }

                $finalPrice = $request->final_price ?? ($booking->base_price - ($request->discount_amount ?? 0));

                $booking->applyPriceOverride($finalPrice, $request->price_override_reason, $user);
            }

            $booking->save();

            DB::commit();

            $booking->load(['service', 'client', 'provider', 'payment', 'priceOverrideBy']);

            return ApiResponse::success(
                new BookingResource($booking),
                'Booking updated successfully',
                200
            );

        } catch (ValidationException $e) {
            DB::rollBack();
            return ApiResponse::validationError($e->errors());
        } catch (\Exception $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to update booking', [
                'error' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Update booking price specifically.
     */
    public function updatePrice(Request $request, Booking $booking): JsonResponse
    {
        $request->validate([
            'final_price' => 'required|numeric|min:0',
            'reason' => 'required|string|max:255',
        ]);

        $user = auth()->user();

        if (!$this->canModifyPrice($user, $booking)) {
            return ApiResponse::forbidden('Only providers and admins can modify pricing');
        }

        DB::beginTransaction();
        try {
            $booking->applyPriceOverride($request->final_price, $request->reason, $user);
            $booking->save();

            DB::commit();

            $booking->load(['service', 'client', 'provider', 'priceOverrideBy']);

            return ApiResponse::success(
                new BookingResource($booking),
                'Booking price updated successfully',
                200
            );

        } catch (\Exception $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to update booking price');
        }
    }

    /**
     * Remove price override from booking.
     */
    public function removePriceOverride(Booking $booking): JsonResponse
    {
        $user = auth()->user();

        if (!$this->canModifyPrice($user, $booking)) {
            return ApiResponse::forbidden('Only providers and admins can modify pricing');
        }

        DB::beginTransaction();
        try {
            $booking->removePriceOverride();
            $booking->save();

            DB::commit();

            $booking->load(['service', 'client', 'provider']);

            return ApiResponse::success(
                new BookingResource($booking),
                'Price override removed, reverted to base price',
                200
            );

        } catch (\Exception $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to remove price override');
        }
    }
    public function cancel(CancelBookingRequest $request, Booking $booking): JsonResponse
    {
        $user = auth()->user();

        // Check if user can cancel this booking
        if (!$this->canCancelBooking($user, $booking)) {
            return ApiResponse::forbidden('You cannot cancel this booking');
        }

        // Check if booking can be cancelled
        if (!$this->canBeCancelled($booking)) {
            return ApiResponse::error('This booking cannot be cancelled', null, 422);
        }

        DB::beginTransaction();
        try {
            // Cancel the booking
            $booking->cancel($user, $request->cancellation_reason);

            // Handle notifications if requested
            if ($request->boolean('notify_parties', true)) {
                // Here you would implement notification logic
                // $this->notifyCancellation($booking, $user);
            }

            DB::commit();

            $booking->load(['service', 'client', 'provider', 'cancelledBy']);

            return ApiResponse::success(
                new BookingResource($booking),
                'Booking cancelled successfully',
                200
            );

        } catch (\Exception $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to cancel booking', [
                'error' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }
    private function canCancelBooking(User $user, Booking $booking): bool
    {
        // Only pending or confirmed bookings can be cancelled
        if (!in_array($booking->status, [Booking::STATUS_PENDING, Booking::STATUS_CONFIRMED])) {
            return false;
        }

        // Users can cancel their own bookings
        if ($user->hasRole('client') && $booking->client_id === $user->id) {
            return true;
        }

        // Providers can cancel bookings for their services
        if ($user->hasRole('provider') && $booking->provider_id === $user->provider->id) {
            return true;
        }

        // Staff can cancel bookings they're assigned to (with restrictions)
        if ($user->hasRole('staff') && $booking->staff()->where('user_id', $user->id)->exists()) {
            // Staff can only cancel within certain time limits or with approval
            return true;
        }

        // Admins and super admins can cancel any booking
        if ($user->hasAnyRole(['admin', 'super_admin'])) {
            return true;
        }

        return false;
    }

    /**
     * Check if booking can be cancelled based on business rules.
     */
    private function canBeCancelled(Booking $booking): bool
    {
        // Cannot cancel completed bookings
        if ($booking->status === Booking::STATUS_COMPLETED) {
            return false;
        }

        // Cannot cancel already cancelled bookings
        if ($booking->status === Booking::STATUS_CANCELLED) {
            return false;
        }

        // Check if booking is in the past
        if ($booking->isInPast()) {
            return false;
        }

        // Check cancellation window (e.g., cannot cancel within 2 hours of booking)
        $cancellationDeadline = now()->addHours(2); // Configurable
        $bookingDateTime = Carbon::createFromFormat('Y-m-d H:i:s',
            $booking->scheduled_date . ' ' . $booking->start_time);

        if ($bookingDateTime->lessThan($cancellationDeadline)) {
            return false;
        }

        // Check if booking has pending rescheduling requests
        if ($booking->hasPendingRescheduling()) {
            return false;
        }

        return true;
    }

    /**
     * Check if user can access booking.
     */
    private function canAccessBooking(User $user, Booking $booking): bool
    {
        if ($user->hasAnyRole(['admin', 'super_admin'])) {
            return true;
        }

        if ($user->hasRole('provider') && $booking->provider_id === $user->provider->id) {
            return true;
        }

        if ($user->hasRole('client') && $booking->client_id === $user->id) {
            return true;
        }

        if ($user->hasRole('staff')) {
            return $booking->staff()->where('user_id', $user->id)->exists();
        }

        return false;
    }

    /**
     * Check if user can update booking.
     */
    private function canUpdateBooking(User $user, Booking $booking): bool
    {
        // Only pending or confirmed bookings can be updated
        if (!in_array($booking->status, [Booking::STATUS_PENDING, Booking::STATUS_CONFIRMED])) {
            return false;
        }

        return $this->canAccessBooking($user, $booking);
    }

    /**
     * Calculate duration in minutes between start and end time
     */
    private function calculateDurationMinutes(string $startTime, string $endTime): int
    {
        $start = new \DateTime("1970-01-01 {$startTime}:00");
        $end = new \DateTime("1970-01-01 {$endTime}:00");

        return ($end->getTimestamp() - $start->getTimestamp()) / 60;
    }
}
