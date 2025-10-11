<?php

namespace App\Http\Controllers\Api\v1\Users;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\Users\BookingResource;
use App\Models\Staff;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class StaffBookingController extends Controller
{
    /**
     * Get staff member's bookings.
     */
    public function getBookings(Request $request, Staff $staff): JsonResponse
    {
        $query = $staff->bookings()->with(['service', 'client', 'payment']);

        // Filter by date range
        if ($request->filled('from_date')) {
            $query->where('scheduled_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->where('scheduled_date', '<=', $request->to_date);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $bookings = $query->orderBy('scheduled_date', 'desc')->paginate($request->get('per_page', 10));

        return ApiResponse::success(BookingResource::collection($bookings), 'Bookings retrieved successfully', 200);
    }

    /**
     * Get staff's own bookings.
     */
    public function getMyBookings(Request $request): JsonResponse
    {
        $staff = auth()->user()->staff;

        if (!$staff) {
            return ApiResponse::notFound('Staff profile not found');
        }

        return $this->getBookings($request, $staff);
    }

    /**
     * Staff dashboard data.
     */
    public function dashboard(Staff $staff): JsonResponse
    {
        $stats = [
            'total_bookings' => $staff->bookings()->count(),
            'upcoming_bookings' => $staff->bookings()->where('scheduled_date', '>', now())->count(),
            'completed_bookings' => $staff->bookings()->where('status', 'completed')->count(),
            'monthly_bookings' => $staff->bookings()->whereMonth('created_at', now()->month)->count(),
        ];

        return ApiResponse::success($stats, 'Dashboard data retrieved successfully', 200);
    }
}
