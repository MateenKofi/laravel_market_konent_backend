<?php

namespace App\Http\Controllers\Api\v1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\v1\Users\CreateBookingRequest;
use App\Http\Requests\v1\Users\UpdateBookingRequest;
use App\Http\Resources\v1\Users\BookingResource;
use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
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

            // Create the booking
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

            DB::commit();

            $booking->load(['service', 'client', 'provider', 'payment']);

            return ApiResponse::success(
                new BookingResource($booking),
                'Booking created successfully',
                201
            );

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
     * Check if user can modify pricing.
     */
    private function canModifyPrice(User $user, Booking $booking): bool
    {
        return $user->hasAnyRole(['provider', 'admin', 'super_admin']);
    }
}
