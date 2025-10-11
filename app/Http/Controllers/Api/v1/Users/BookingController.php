<?php

namespace App\Http\Controllers\Api\v1\Users;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\Users\BookingResource;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class BookingController extends Controller
{
    /**
     * Get client's booking history.
     */
    public function getBookingHistory(Request $request, Client $client): JsonResponse
    {
        $query = $client->user->bookings()->with(['service.provider.user', 'payment', 'reviews']);

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by date range
        if ($request->filled('from_date')) {
            $query->where('scheduled_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->where('scheduled_date', '<=', $request->to_date);
        }

        $bookings = $query->orderBy('scheduled_date', 'desc')->paginate($request->get('per_page', 10));

        return ApiResponse::success(BookingResource::collection($bookings), 'Bookings retrieved successfully', 200);
    }

    /**
     * Get client's own bookings.
     */
    public function getMyBookings(Request $request): JsonResponse
    {
        $user = auth()->user();
        $client = $user->client;

        if (!$client) {
            return ApiResponse::notFound('Client profile not found');
        }

        return $this->getBookingHistory($request, $client);
    }
}
