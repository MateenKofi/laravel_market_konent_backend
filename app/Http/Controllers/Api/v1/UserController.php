<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Requests\v1\StoreUserRequest;
use App\Http\Requests\v1\UpdateUserRequest;
use App\Http\Resources\v1\UserResource;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    public function index()
    {
        $users = User::active()->with(['roles.permissions', 'provider', 'staff', 'profile'])->get();
        return UserResource::collection($users);
    }

    public function store(StoreUserRequest $request)
    {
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

        return new UserResource($user->load(['roles', 'provider', 'staff', 'profile']));
    }

    public function show(User $user)
    {
        $user->load(['roles.permissions', 'provider', 'staff', 'profile']);
        return new UserResource($user);
    }

    public function update(UpdateUserRequest $request, User $user)
    {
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

        return new UserResource($user->load(['roles', 'provider', 'staff', 'profile']));
    }

    public function destroy(User $user)
    {
        // Deactivate user instead of deleting
        $user->deactivate();
        
        return response()->json([
            'message' => 'User deactivated successfully',
            'data' => new UserResource($user)
        ]);
    }

    /**
     * Get all users (including inactive) for admin management
     **/
    public function all()
    {
        $users = User::with(['roles.permissions', 'provider', 'staff', 'profile'])->get();
        return UserResource::collection($users);
    }

    /**
     * Reactivate a user
     **/
    public function reactivate(User $user)
    {
        $user->update(['status' => User::STATUS_ACTIVE]);
        
        return response()->json([
            'message' => 'User reactivated successfully',
            'data' => new UserResource($user->load(['roles', 'provider', 'staff', 'profile']))
        ]);
    }
}
