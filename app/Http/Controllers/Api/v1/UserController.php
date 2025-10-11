<?php

namespace App\Http\Controllers\Api\v1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\v1\StoreUserRequest;
use App\Http\Requests\v1\UpdateUserRequest;
use App\Http\Resources\v1\UserResource;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        $users = User::active()->with(['roles.permissions', 'provider', 'staff', 'profile'])->get();
        return ApiResponse::success(UserResource::collection($users), 'Users retrieved successfully', 200);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        DB::beginTransaction();
        try {
            $data = $request->validated();
            $data['password'] = Hash::make($data['password']);

            // Handle image upload
            if ($request->hasFile('image')) {
                $data['image'] = $request->file('image')->store('users', 'public');
            }

            // If user_id is provided, update existing user instead of creating new one
            if (isset($data['user_id'])) {
                $user = User::findOrFail($data['user_id']);
                unset($data['user_id']); // Remove user_id from data array
                $user->update($data);
            } else {
                $user = User::create($data);
            }

            // Assign role by role_id if provided, or by role name for backward compatibility
            if (isset($data['role_id'])) {
                $role = Role::find($data['role_id']);
                if ($role) {
                    $user->assignRole($role->name);
                }
            }

            DB::commit();

            return ApiResponse::success(new UserResource($user->load(['roles', 'provider', 'staff', 'profile'])), 'User created/updated successfully', 201);

        } catch (ValidationException $e) {
            DB::rollBack();
            return ApiResponse::validationError($e->errors());
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            return ApiResponse::notFound('User not found');
        } catch (Throwable $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to create/update user', [
                'exception' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    public function show(User $user): JsonResponse
    {
        $user->load(['roles.permissions', 'provider', 'staff', 'profile']);
        return ApiResponse::success(new UserResource($user));
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        DB::beginTransaction();
        try {
            $data = $request->validated();

            // If user_id is provided, use that user instead of route parameter
            if (isset($data['user_id'])) {
                $user = User::findOrFail($data['user_id']);
                unset($data['user_id']); // Remove user_id from data array
            }

            if(isset($data['password'])){
                $data['password'] = Hash::make($data['password']);
            }

            // Handle image upload
            if ($request->hasFile('image')) {
                // Delete old image if exists
                if ($user->image) {
                    Storage::disk('public')->delete($user->image);
                }
                $data['image'] = $request->file('image')->store('users', 'public');
            }

            $user->update($data);

            // Handle role assignment by role_id
            if (isset($data['role_id'])) {
                $role = Role::find($data['role_id']);
                if ($role) {
                    $user->syncRoles([$role->name]);
                }
            }

            DB::commit();

            return ApiResponse::success(new UserResource($user->load(['roles', 'provider', 'staff', 'profile'])), 'User updated successfully', 200);

        } catch (ValidationException $e) {
            DB::rollBack();
            return ApiResponse::validationError($e->errors());
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            return ApiResponse::notFound('User not found');
        } catch (Throwable $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to update user', [
                'exception' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    public function destroy(User $user): JsonResponse
    {
        DB::beginTransaction();
        try {
            // Deactivate user instead of deleting
            $user->deactivate();

            DB::commit();

            return ApiResponse::success(new UserResource($user), 'User deactivated successfully', 200);

        } catch (Throwable $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to deactivate user', [
                'exception' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Get all users (including inactive) for admin management
     **/
    public function all(): JsonResponse
    {
        $users = User::with(['roles.permissions', 'provider', 'staff', 'profile'])->get();
        return ApiResponse::success(UserResource::collection($users), 'All users retrieved successfully', 200);
    }

    /**
     * Reactivate a user
     **/
    public function reactivate(User $user): JsonResponse
    {
        DB::beginTransaction();
        try {
            $user->update(['status' => User::STATUS_ACTIVE]);

            DB::commit();

            return ApiResponse::success(new UserResource($user->load(['roles', 'provider', 'staff', 'profile'])), 'User reactivated successfully', 200);

        } catch (Throwable $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to reactivate user', [
                'exception' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }
}
