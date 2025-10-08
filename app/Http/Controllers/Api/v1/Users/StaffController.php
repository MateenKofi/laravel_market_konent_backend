<?php

namespace App\Http\Controllers\Api\v1\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\v1\Users\StoreStaffRequest;
use App\Http\Requests\v1\Users\UpdateUserRequest;
use App\Http\Resources\v1\Users\StaffResource;
use App\Http\Resources\v1\Users\UserResource;
use App\Http\Resources\v1\BookingResource;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class StaffController extends Controller
{
    /**
     * Display a listing of staff members.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Staff::with(['user', 'user.profile', 'provider.user', 'availability']);

        // Filter by provider
        if ($request->filled('provider_id')) {
            $query->where('provider_id', $request->provider_id);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by role
        if ($request->filled('role')) {
            $query->where('role', 'like', '%' . $request->role . '%');
        }

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            })->orWhere('role', 'like', "%{$search}%");
        }

        $staff = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => StaffResource::collection($staff),
            'pagination' => [
                'total' => $staff->total(),
                'per_page' => $staff->perPage(),
                'current_page' => $staff->currentPage(),
                'last_page' => $staff->lastPage(),
            ]
        ]);
    }

    /**
     * Store a newly created staff member.
     */
    public function store(StoreStaffRequest $request): JsonResponse
    {
        // Create user account
        $userData = $request->only(['name', 'email', 'phone']);
        $userData['password'] = Hash::make($request->password);
        $userData['role'] = 'staff';
        $userData['status'] = 'active';

        // If user_id is provided, update existing user instead of creating new one
        if ($request->filled('user_id')) {
            $user = User::findOrFail($request->user_id);
            $user->update($userData);
        } else {
            $user = User::create($userData);
        }

        // Assign staff role
        $user->assignRole('staff');

        // Create staff profile
        $staffData = [
            'provider_id' => $request->provider_id,
            'user_id' => $user->id,
            'role' => $request->staff_role,
            'status' => $request->status ?? 'active'
        ];

        $staff = $user->staff()->create($staffData);

        // Create profile if data provided
        if ($request->filled('address') || $request->filled('emergency_contact')) {
            $profileData = array_merge(
                $request->only(['address', 'emergency_contact']),
                ['user_id' => $user->id]
            );
            $user->profile()->create($profileData);
        }

        $staff->load(['user', 'user.profile', 'provider']);

        return response()->json([
            'success' => true,
            'message' => 'Staff member created successfully',
            'data' => new StaffResource($staff)
        ], 201);
    }

    /**
     * Display the specified staff member.
     */
    public function show(Staff $staff): JsonResponse
    {
        $staff->load(['user', 'user.profile', 'provider.user', 'bookings', 'availability']);

        return response()->json([
            'success' => true,
            'data' => new StaffResource($staff)
        ]);
    }

    /**
     * Update the specified staff member.
     */
    public function update(UpdateUserRequest $request, Staff $staff): JsonResponse
    {
        // If user_id is provided, use that user instead of staff's user
        if ($request->filled('user_id')) {
            $user = User::findOrFail($request->user_id);
        } else {
            $user = $staff->user;
        }

        $userData = $request->only(['name', 'email', 'phone']);
        if ($request->filled('password')) {
            $userData['password'] = Hash::make($request->password);
        }

        $user->update($userData);

        // Update staff data if provided
        $staffData = $request->only(['role', 'status']);
        if (!empty($staffData)) {
            $staff->update($staffData);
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

        $staff->load(['user', 'user.profile', 'provider']);

        return response()->json([
            'success' => true,
            'message' => 'Staff member updated successfully',
            'data' => new StaffResource($staff)
        ]);
    }

    /**
     * Update staff status (activate/deactivate).
     */
    public function updateStatus(Request $request, Staff $staff): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:active,inactive,terminated,on_leave'
        ]);

        $staff->update(['status' => $request->status]);

        return response()->json([
            'success' => true,
            'message' => "Staff status updated to {$request->status}",
            'data' => new StaffResource($staff)
        ]);
    }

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
     * Get staff own profile.
     */
    public function showProfile(): JsonResponse
    {
        $staff = auth()->user()->staff;
        
        if (!$staff) {
            return response()->json([
                'success' => false,
                'message' => 'Staff profile not found'
            ], 404);
        }

        $staff->load(['user', 'user.profile', 'provider']);

        return response()->json([
            'success' => true,
            'data' => new StaffResource($staff)
        ]);
    }

    /**
     * Update staff's own profile.
     */
    public function updateProfile(UpdateUserRequest $request): JsonResponse
    {
        $staff = auth()->user()->staff;
        
        if (!$staff) {
            return response()->json([
                'success' => false,
                'message' => 'Staff profile not found'
            ], 404);
        }

        return $this->update($request, $staff);
    }

    /**
     * Get staff's own bookings.
     */
    public function getMyBookings(Request $request): JsonResponse
    {
        $staff = auth()->user()->staff;
        
        if (!$staff) {
            return response()->json([
                'success' => false,
                'message' => 'Staff profile not found'
            ], 404);
        }

        return $this->getBookings($request, $staff);
    }

    /**
     * Get staff index for specific provider.
     */
    public function indexForProvider(Request $request): JsonResponse
    {
        $providerId = auth()->user()->provider->id;
        $request->merge(['provider_id' => $providerId]);
        
        return $this->index($request);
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

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Remove the specified staff member.
     */
    public function destroy(Staff $staff): JsonResponse
    {
        // Soft delete by deactivating
        $staff->update(['status' => 'terminated']);
        $staff->user->deactivate();

        return response()->json([
            'success' => true,
            'message' => 'Staff member terminated successfully'
        ]);
    }

    /**
     * Register a new staff member.
     */
    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|confirmed|min:8',
            'phone' => 'nullable|string|max:20',
            'provider_id' => 'required|exists:providers,id',
            'staff_role' => 'required|string|max:100',
            'address' => 'nullable|string|max:500',
            'emergency_contact' => 'nullable|string|max:20',
        ]);

        $userData = $request->only(['name', 'email', 'phone']);
        $userData['password'] = Hash::make($request->password);
        $userData['role'] = 'staff';
        $userData['status'] = 'active';

        $user = User::create($userData);

        // Assign staff role
        $user->assignRole('staff');

        // Create staff profile
        $staffData = [
            'provider_id' => $request->provider_id,
            'user_id' => $user->id,
            'role' => $request->staff_role,
            'status' => 'active'
        ];

        $staff = $user->staff()->create($staffData);

        // Create profile if data provided
        if ($request->filled('address') || $request->filled('emergency_contact')) {
            $profileData = array_merge(
                $request->only(['address', 'emergency_contact']),
                ['user_id' => $user->id]
            );
            $user->profile()->create($profileData);
        }

        $staff->load(['user', 'user.profile', 'provider']);

        return response()->json([
            'success' => true,
            'message' => 'Staff member registered successfully',
            'data' => new StaffResource($staff)
        ], 201);
    }
}
