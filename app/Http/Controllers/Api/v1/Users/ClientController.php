<?php

namespace App\Http\Controllers\Api\v1\Users;

use App\Http\Controllers\Controller;
use App\Http\Resources\v1\Users\ClientResource;
use App\Http\Resources\v1\BookingResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use App\Http\Requests\v1\Users\UpdateUserRequest;

class ClientController extends Controller
{
    /**
     * Display a listing of clients.
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::where('role', 'client')->with(['profile', 'bookings', 'reviews', 'payments']);

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $clients = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => ClientResource::collection($clients),
            'pagination' => [
                'total' => $clients->total(),
                'per_page' => $clients->perPage(),
                'current_page' => $clients->currentPage(),
                'last_page' => $clients->lastPage(),
            ]
        ]);
    }

    /**
     * Display the specified client.
     */
    public function show(User $client): JsonResponse
    {
        // Ensure the user is a client
        if ($client->role !== 'client') {
            return response()->json([
                'success' => false,
                'message' => 'This user is not a client'
            ], 404);
        }

        $client->load(['profile', 'bookings.service', 'reviews', 'payments']);

        return response()->json([
            'success' => true,
            'data' => new ClientResource($client)
        ]);
    }

    /**
     * Client dashboard data.
     */
    public function dashboard(User $client): JsonResponse
    {
        // Ensure the user is a client
        if ($client->role !== 'client') {
            return response()->json([
                'success' => false,
                'message' => 'This user is not a client'
            ], 404);
        }

        $stats = [
            'total_bookings' => $client->bookings()->count(),
            'upcoming_bookings' => $client->bookings()->where('scheduled_date', '>', now())->count(),
            'completed_bookings' => $client->bookings()->where('status', 'completed')->count(),
            'cancelled_bookings' => $client->bookings()->where('status', 'cancelled')->count(),
            'total_reviews' => $client->reviews()->count(),
            'total_spent' => $client->payments()->where('status', 'completed')->sum('amount'),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Get client's own profile.
     */
    public function showProfile(): JsonResponse
    {
        $client = auth()->user();
        $client->load(['profile']);

        return response()->json([
            'success' => true,
            'data' => new ClientResource($client)
        ]);
    }

    /**
     * Update client's own profile.
     */
    public function updateProfile(UpdateUserRequest $request): JsonResponse
    {
        $client = auth()->user();
        
        $userData = $request->only(['name', 'email', 'phone']);
        if ($request->filled('password')) {
            $userData['password'] = Hash::make($request->password);
        }

        $client->update($userData);

        // Update profile
        if ($request->filled('address') || $request->filled('emergency_contact')) {
            $profileData = $request->only(['address', 'emergency_contact']);
            
            if ($client->profile) {
                $client->profile->update($profileData);
            } else {
                $profileData['user_id'] = $client->id;
                $client->profile()->create($profileData);
            }
        }

        $client->load(['profile']);

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully',
            'data' => new ClientResource($client)
        ]);
    }

    /**
     * Get client's own bookings.
     */
    public function getBookings(Request $request): JsonResponse
    {
        $client = auth()->user();
        return $this->getBookingHistory($request, $client);
    }

    /**
     * Get client's booking history.
     */
    public function getBookingHistory(Request $request, User $client): JsonResponse
    {
        // Ensure the user is a client
        if ($client->role !== 'client') {
            return response()->json([
                'success' => false,
                'message' => 'This user is not a client'
            ], 404);
        }

        $query = $client->bookings()->with(['service.provider.user', 'payment', 'reviews']);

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

        return response()->json([
            'success' => true,
            'data' => BookingResource::collection($bookings),
            'pagination' => [
                'total' => $bookings->total(),
                'per_page' => $bookings->perPage(),
                'current_page' => $bookings->currentPage(),
                'last_page' => $bookings->lastPage(),
            ]
        ]);
    }

    /**
     * Register a new client.
     */
    public function register(Request $request): JsonResponse
    {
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

        // Create profile if data provided
        if ($request->filled('address') || $request->filled('emergency_contact')) {
            $profileData = array_merge(
                $request->only(['address', 'emergency_contact']),
                ['user_id' => $user->id]
            );
            $user->profile()->create($profileData);
        }

        $user->load(['profile']);

        return response()->json([
            'success' => true,
            'message' => 'Client registered successfully',
            'data' => new ClientResource($user)
        ], 201);
    }
}
