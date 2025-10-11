<?php

namespace App\Http\Controllers\Api\v1\Users;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Provider;
use Illuminate\Http\JsonResponse;

class ProviderDashboardController extends Controller
{
    /**
     * Provider dashboard data.
     */
    public function dashboard(Provider $provider): JsonResponse
    {
        $stats = [
            'total_bookings' => $provider->bookings()->count(),
            'pending_bookings' => $provider->bookings()->where('status', 'pending')->count(),
            'completed_bookings' => $provider->bookings()->where('status', 'completed')->count(),
            'total_revenue' => $provider->bookings()
                ->where('status', 'completed')
                ->join('services', 'bookings.service_id', '=', 'services.id')
                ->sum('services.price'),
            'total_services' => $provider->services()->count(),
            'active_staff' => $provider->staff()->where('status', 'active')->count(),
        ];

        return ApiResponse::success($stats, 'Dashboard data retrieved successfully', 200);
    }
}
