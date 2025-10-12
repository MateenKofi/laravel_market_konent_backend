<?php

namespace App\Http\Controllers\Client;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\v1\Users\StoreUserRequest;
use App\Http\Resources\v1\Users\ClientResource;
use App\Models\User;
use App\Models\Client;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Throwable;

class ClientController extends Controller
{
    /**
     * Display a listing of clients.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Client::with(['user', 'user.profile']);

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $clients = $query->paginate($request->get('per_page', 15));

        return ApiResponse::success(ClientResource::collection($clients), 'Clients retrieved successfully', 200);
    }

    /**
     * Store a newly created client (public registration).
     */
    public function register(Request $request): JsonResponse
    {
        DB::beginTransaction();
        try {
            $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email',
                'password' => 'required|confirmed|min:8',
                'phone' => 'nullable|string|max:20',
                'address' => 'nullable|string|max:500',
                'emergency_contact' => 'nullable|string|max:20',
            ]);

            $userData = $request->only(['name', 'email', 'phone']);
            $userData['password'] = Hash::make($request->password);
            $userData['role'] = 'client';
            $userData['status'] = 'active';

            $user = User::create($userData);

            // Assign role using Spatie permissions
            $user->assignRole('client');

            // Create client profile
            $client = $user->client()->create([
                'status' => 'active'
            ]);

            // Create profile if data provided
            if ($request->filled('address') || $request->filled('emergency_contact')) {
                $profileData = array_merge(
                    $request->only(['address', 'emergency_contact']),
                    ['user_id' => $user->id]
                );
                $user->profile()->create($profileData);
            }

            DB::commit();

            $user->load(['profile', 'client']);

            return ApiResponse::success(new ClientResource($client), 'Client registered successfully', 201);

        } catch (ValidationException $e) {
            DB::rollBack();
            return ApiResponse::validationError($e->errors());
        } catch (Throwable $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to register client', [
                'exception' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Display the specified client.
     */
    public function show(Client $client): JsonResponse
    {
        $client->load(['user', 'user.profile']);

        return ApiResponse::success(new ClientResource($client));
    }

    /**
     * Get client's own profile.
     */
    public function showProfile(): JsonResponse
    {
        $client = auth()->user()->client;

        if (!$client) {
            return ApiResponse::notFound('Client profile not found');
        }

        $client->load(['user', 'user.profile']);

        return ApiResponse::success(new ClientResource($client));
    }

    /**
     * Update client profile information.
     */
    public function updateProfile(Request $request): JsonResponse
    {
        DB::beginTransaction();
        try {
            $user = auth()->user();
            $client = $user->client;

            if (!$client) {
                return ApiResponse::notFound('Client profile not found');
            }

            // Update user information
            $userData = $request->only(['name', 'email', 'phone']);
            if ($request->filled('password')) {
                $userData['password'] = Hash::make($request->password);
            }

            if (!empty($userData)) {
                $user->update($userData);
            }

            // Update profile
            if ($request->filled('address') || $request->filled('emergency_contact')) {
                $profileData = $request->only(['address', 'emergency_contact']);

                if ($user->profile) {
                    $user->profile->update($profileData);
                } else {
                    $profileData['user_id'] = $user->id;
                    $user->profile()->create($profileData);
                }
            }

            DB::commit();

            // Reload relationships
            $client->load(['user', 'user.profile']);

            return ApiResponse::success(new ClientResource($client), 'Profile updated successfully', 200);

        } catch (ValidationException $e) {
            DB::rollBack();
            return ApiResponse::validationError($e->errors());
        } catch (Throwable $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to update profile', [
                'exception' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Get client's dashboard data.
     */
    public function dashboard(): JsonResponse
    {
        $client = auth()->user()->client;

        if (!$client) {
            return ApiResponse::notFound('Client profile not found');
        }

        $dashboardData = [
            'total_bookings' => $client->user->bookings()->count(),
            'upcoming_bookings' => $client->user->bookings()
                ->where('scheduled_date', '>=', now())
                ->where('status', 'confirmed')
                ->count(),
            'completed_bookings' => $client->user->bookings()
                ->where('status', 'completed')
                ->count(),
            'cancelled_bookings' => $client->user->bookings()
                ->where('status', 'cancelled')
                ->count(),
        ];

        return ApiResponse::success($dashboardData, 'Dashboard data retrieved successfully');
    }

    /**
     * Get client's bookings.
     */
    public function getBookings(Request $request): JsonResponse
    {
        $client = auth()->user()->client;

        if (!$client) {
            return ApiResponse::notFound('Client profile not found');
        }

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

        return ApiResponse::success(\App\Http\Resources\v1\Users\BookingResource::collection($bookings), 'Bookings retrieved successfully', 200);
    }
}
