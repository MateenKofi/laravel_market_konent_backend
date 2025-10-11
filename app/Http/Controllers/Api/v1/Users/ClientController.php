<?php

namespace App\Http\Controllers\Api\v1\Users;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\Users\ClientResource;
use App\Http\Resources\v1\BookingResource;
use App\Models\User;
use App\Models\Client;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Http\Requests\v1\Users\UpdateUserRequest;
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
     * Display the specified client.
     */
    public function show(Client $client): JsonResponse
    {
        $client->load(['user', 'user.profile', 'user.bookings.service', 'user.reviews', 'user.payments']);

        return ApiResponse::success(new ClientResource($client));
    }

    /**
     * Client dashboard data.
     */
    public function dashboard(Client $client): JsonResponse
    {
        $stats = [
            'total_bookings' => $client->total_bookings,
            'upcoming_bookings' => $client->user->bookings()->where('scheduled_date', '>', now())->count(),
            'completed_bookings' => $client->user->bookings()->where('status', 'completed')->count(),
            'cancelled_bookings' => $client->user->bookings()->where('status', 'cancelled')->count(),
            'total_reviews' => $client->user->reviews()->count(),
            'total_spent' => $client->total_spent,
            'average_rating' => $client->average_rating,
            'last_booking_at' => $client->last_booking_at,
        ];

        return ApiResponse::success($stats, 'Dashboard data retrieved successfully', 200);
    }

    /**
     * Get client's own profile.
     */
    public function showProfile(): JsonResponse
    {
        $user = auth()->user();
        $client = $user->client;

        if (!$client) {
            return ApiResponse::notFound('Client profile not found');
        }

        $client->load(['user', 'user.profile']);

        return ApiResponse::success(new ClientResource($client));
    }

    /**
     * Update client's own profile.
     */
    public function updateProfile(UpdateUserRequest $request): JsonResponse
    {
        DB::beginTransaction();
        try {
            $user = auth()->user();
            $client = $user->client;

            if (!$client) {
                return ApiResponse::notFound('Client profile not found');
            }

            $userData = $request->only(['name', 'email', 'phone']);
            if ($request->filled('password')) {
                $userData['password'] = Hash::make($request->password);
            }

            $user->update($userData);

            // Update client-specific data
            $clientData = $request->only(['preferred_contact_method', 'notes']);
            if (!empty($clientData)) {
                $client->update($clientData);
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
     * Get client's own bookings.
     */
    public function getBookings(Request $request): JsonResponse
    {
        $user = auth()->user();
        $client = $user->client;

        if (!$client) {
            return ApiResponse::notFound('Client profile not found');
        }

        return $this->getBookingHistory($request, $client);
    }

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
     * Register a new client.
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

            // Assign client role
            $user->assignRole('client');

            // Create client profile
            $clientData = [
                'user_id' => $user->id,
                'status' => 'active',
                'total_bookings' => 0,
                'total_spent' => 0.00,
            ];
            $client = Client::create($clientData);

            // Create profile if data provided
            if ($request->filled('address') || $request->filled('emergency_contact')) {
                $profileData = array_merge(
                    $request->only(['address', 'emergency_contact']),
                    ['user_id' => $user->id]
                );
                $user->profile()->create($profileData);
            }

            DB::commit();

            $client->load(['user', 'user.profile']);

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
}
