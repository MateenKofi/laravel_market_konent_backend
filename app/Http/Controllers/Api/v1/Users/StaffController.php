<?php

namespace App\Http\Controllers\Api\v1\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\v1\Users\StoreStaffRequest;
use App\Http\Requests\v1\Users\UpdateUserRequest;
use App\Http\Resources\v1\Users\StaffResource;
use App\Http\Resources\v1\BookingResource;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use App\Http\Requests\v1\Users\UpdateStaffRequest;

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
    // ✅ Validate request data
    $validated = $request->validated();

    // ✅ Create user
    $user = User::create([
        'name' => $validated['name'],
        'email' => $validated['email'],
        'phone' => $validated['phone'] ?? null,
        'password' => Hash::make($validated['password']),
        'role' => 'staff',
        'status' => 'active',
    ]);

    // ✅ Assign role
    $user->syncRoles(['staff']);

    // ✅ Create staff record
    $staff = $user->staff()->create([
        'provider_id' => $validated['provider_id'],
        'user_id' => $user->id,
        'role' => $validated['staff_role'],
        'status' => $validated['status'] ?? 'active',
    ]);

    // ✅ Optional: create user profile
    if (!empty($validated['address']) || !empty($validated['emergency_contact'])) {
        $user->profile()->create([
            'address' => $validated['address'] ?? null,
            'emergency_contact' => $validated['emergency_contact'] ?? null,
            'user_id' => $user->id,
        ]);
    }

    // ✅ Optional: add availability
    if (!empty($validated['availability'])) {
        $staff->availability()->createMany($validated['availability']);
    }

    // ✅ Eager load relationships for response
    $staff->load(['user', 'user.profile', 'provider', 'availability']);

    return response()->json([
        'success' => true,
        'message' => 'Staff member registered successfully',
        'data' => new StaffResource($staff),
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
    public function update(UpdateStaffRequest $request, Staff $staff): JsonResponse
    {
        // Ensure user relationship is loaded
        $staff->load('user');

        // Resolve user linked to staff
        $user = $staff->user;

        // Check if staff has associated user
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Staff member does not have an associated user account. Please contact support.'
            ], 400);
        }

        // Update user details
        $userData = $request->only(['name', 'email', 'phone']);

        $user->update($userData);

        // Update staff status only (not role)
        if ($request->filled('status')) {
            $staff->update(['status' => $request->status]);
        }

        // Update or create profile
        if ($request->filled('address') || $request->filled('emergency_contact')) {
            $profileData = $request->only(['address', 'emergency_contact']);

            if ($user->profile) {
                $user->profile->update($profileData);
            } else {
                $user->profile()->create(array_merge($profileData, ['user_id' => $user->id]));
            }
        }

        // Handle availability update
        if ($request->filled('availability')) {
            $availabilityData = $request->availability;

            // Clear old availability
            $staff->availability()->delete();

            // Create new availability records
            foreach ($availabilityData as $availability) {
                $staff->availability()->create([
                    'day_of_week' => $availability['day_of_week'],
                    'start_time' => $availability['start_time'],
                    'end_time'   => $availability['end_time'],
                ]);
            }
        }

        // Reload relationships
        $staff->load(['user', 'user.profile', 'provider', 'availability']);

        return response()->json([
            'success' => true,
            'message' => 'Staff member updated successfully',
            'data' => new StaffResource($staff),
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
        // Check if staff has associated user before deactivating
        if ($staff->user) {
            // Soft delete by deactivating
            $staff->update(['status' => 'terminated']);
            $staff->user->deactivate();
        } else {
            // If no user, just terminate the staff record
            $staff->update(['status' => 'terminated']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Staff member terminated successfully'
        ]);
    }

    /**
     * Register a new staff member.
     */
   public function register(StoreStaffRequest $request): JsonResponse
{
    return $this->store($request);
}

}
