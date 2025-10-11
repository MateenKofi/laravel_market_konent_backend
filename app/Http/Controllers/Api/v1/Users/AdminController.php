<?php

namespace App\Http\Controllers\Api\v1\Users;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\v1\Users\StoreUserRequest;
use App\Http\Requests\v1\Users\UpdateUserRequest;
use App\Http\Resources\v1\Users\UserResource;
use App\Http\Resources\v1\Users\ClientResource;
use App\Http\Resources\v1\Users\ProviderResource;
use App\Http\Resources\v1\Users\StaffResource;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Throwable;

class AdminController extends Controller
{
    /**
     * Display a listing of users.
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::with(['profile', 'provider', 'staff']);

        // Apply filters
        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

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

        $users = $query->paginate($request->get('per_page', 15));

        return ApiResponse::success(UserResource::collection($users), 'Users retrieved successfully', 200);
    }

    /**
     * Store a newly created user.
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        DB::beginTransaction();
        try {
            $userData = $request->only(['name', 'email', 'phone', 'role', 'status']);
            $userData['password'] = Hash::make($request->password);

            $user = User::create($userData);

            // Assign role using Spatie permissions
            $user->assignRole($request->role);

            // Create provider if role is provider
            if ($request->role === 'provider') {
                $providerData = $request->only([
                    'business_name', 'business_type', 'registration_number',
                    'address', 'website', 'description', 'tax_number'
                ]);
                $providerData['user_id'] = $user->id;
                $user->provider()->create($providerData);
            }

            // Create staff if role is staff
            if ($request->role === 'staff') {
                $staffData = [
                    'provider_id' => $request->provider_id,
                    'user_id' => $user->id,
                    'role' => $request->staff_role,
                    'status' => 'active'
                ];
                $user->staff()->create($staffData);
            }

            // Create profile
            if ($request->filled('address') || $request->filled('emergency_contact')) {
                $profileData = $request->only(['address', 'emergency_contact']);
                $profileData['user_id'] = $user->id;
                $user->profile()->create($profileData);
            }

            DB::commit();

            $user->load(['profile', 'provider', 'staff']);

            return ApiResponse::success(new UserResource($user), 'User created successfully', 201);

        } catch (ValidationException $e) {
            DB::rollBack();
            return ApiResponse::validationError($e->errors());
        } catch (Throwable $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to create user', [
                'exception' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Public admin registration (no authentication required).
     */
    public function registerAdmin(Request $request): JsonResponse
    {
        DB::beginTransaction();
        try {
            $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email',
                'password' => 'required|confirmed|min:8',
                'phone' => 'nullable|string|max:20',
                'role' => 'required|in:admin,super_admin',
                'address' => 'nullable|string|max:500',
                'emergency_contact' => 'nullable|string|max:20',
            ]);

            $userData = $request->only(['name', 'email', 'phone', 'role']);
            $userData['password'] = Hash::make($request->password);
            $userData['status'] = 'active';

            $user = User::create($userData);

            // Assign role using Spatie permissions
            $user->assignRole($request->role);

            // Create profile if data provided
            if ($request->filled('address') || $request->filled('emergency_contact')) {
                $profileData = array_merge(
                    $request->only(['address', 'emergency_contact']),
                    ['user_id' => $user->id]
                );
                $user->profile()->create($profileData);
            }

            DB::commit();

            $user->load(['profile']);

            return ApiResponse::success(new UserResource($user), 'Admin user created successfully', 201);

        } catch (ValidationException $e) {
            DB::rollBack();
            return ApiResponse::validationError($e->errors());
        } catch (Throwable $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to create admin user', [
                'exception' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Display the specified user.
     */
    public function show(User $user): JsonResponse
    {
        $user->load(['profile', 'provider', 'staff']);

        return ApiResponse::success(new UserResource($user));
    }

    /**
     * Update the specified user.
     */
    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        DB::beginTransaction();
        try {
            $userData = $request->only(['name', 'email', 'phone', 'role', 'status']);

            if ($request->filled('password')) {
                $userData['password'] = Hash::make($request->password);
            }

            $user->update($userData);

            // Update role if changed
            if ($request->filled('role') && $user->role !== $request->role) {
                $user->syncRoles([$request->role]);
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

            $user->load(['profile', 'provider', 'staff']);

            return ApiResponse::success(new UserResource($user), 'User updated successfully', 200);

        } catch (ValidationException $e) {
            DB::rollBack();
            return ApiResponse::validationError($e->errors());
        } catch (Throwable $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to update user', [
                'exception' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Remove the specified user.
     */
    public function destroy(User $user): JsonResponse
    {
        DB::beginTransaction();
        try {
            // Soft delete by deactivating
            $user->deactivate();

            DB::commit();

            return ApiResponse::success(null, 'User deactivated successfully', 200);

        } catch (Throwable $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to deactivate user', [
                'exception' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Get users by role.
     */
    public function getUsersByRole(Request $request, string $role_name): JsonResponse
    {
        $users = User::where('role', $role_name)->with(['profile', 'provider', 'staff'])->get();

        $resourceClass = match($role_name) {
            'provider' => ProviderResource::class,
            'staff' => StaffResource::class,
            'client' => ClientResource::class,
            default => UserResource::class
        };

        return ApiResponse::success($resourceClass::collection($users), 'Users retrieved successfully', 200);
    }

    /**
     * Get all users including inactive ones.
     */
    public function all(Request $request): JsonResponse
    {
        $query = User::withTrashed()->with(['profile', 'provider', 'staff']);

        // Apply filters
        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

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

        $users = $query->paginate($request->get('per_page', 15));

        return ApiResponse::success(UserResource::collection($users), 'All users retrieved successfully', 200);
    }

    /**
     * Reactivate a user.
     */
    public function reactivate(User $user): JsonResponse
    {
        DB::beginTransaction();
        try {
            $user->restore();
            $user->update(['status' => 'active']);

            DB::commit();

            return ApiResponse::success(new UserResource($user), 'User reactivated successfully', 200);

        } catch (Throwable $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to reactivate user', [
                'exception' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }
}
