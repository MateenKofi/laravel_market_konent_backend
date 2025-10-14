<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionController extends Controller
{
    /**
     * Display a listing of all permissions.
     */
    public function indexPermissions(): JsonResponse
    {
        $permissions = Permission::all();

        return ApiResponse::success($permissions, 'Permissions retrieved successfully');
    }

    /**
     * Display a listing of all roles.
     */
    public function indexRoles(): JsonResponse
    {
        $roles = Role::all();

        return ApiResponse::success($roles, 'Roles retrieved successfully');
    }

    /**
     * Create a new permission.
     */
    public function storePermission(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|unique:permissions,name',
            'guard_name' => 'sometimes|string|in:api,web',
        ]);

        DB::beginTransaction();
        try {
            $permission = Permission::create([
                'name' => $request->name,
                'guard_name' => $request->guard_name ?? 'api',
            ]);

            DB::commit();

            return ApiResponse::success($permission, 'Permission created successfully', 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to create permission', [
                'error' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Create a new role.
     */
    public function storeRole(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|unique:roles,name',
            'guard_name' => 'sometimes|string|in:api,web',
            'permissions' => 'sometimes|array',
            'permissions.*' => 'string|exists:permissions,name',
        ]);

        DB::beginTransaction();
        try {
            $role = Role::create([
                'name' => $request->name,
                'guard_name' => $request->guard_name ?? 'api',
            ]);

            // Assign permissions if provided
            if ($request->has('permissions')) {
                $role->syncPermissions($request->permissions);
            }

            DB::commit();

            return ApiResponse::success($role->load('permissions'), 'Role created successfully', 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to create role', [
                'error' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Get user's permissions and roles.
     */
    public function getUserPermissions(User $user): JsonResponse
    {
        $user->load('roles.permissions');

        return ApiResponse::success([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'roles' => $user->roles,
            'permissions' => $user->getAllPermissions(),
            'direct_permissions' => $user->permissions,
        ], 'User permissions retrieved successfully');
    }

    /**
     * Assign role to user.
     */
    public function assignRole(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'role' => 'required|string|exists:roles,name',
        ]);

        DB::beginTransaction();
        try {
            $user->assignRole($request->role);

            DB::commit();

            return ApiResponse::success([
                'user' => $user->load('roles.permissions'),
                'assigned_role' => $request->role,
            ], 'Role assigned successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to assign role', [
                'error' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Remove role from user.
     */
    public function removeRole(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'role' => 'required|string|exists:roles,name',
        ]);

        DB::beginTransaction();
        try {
            $user->removeRole($request->role);

            DB::commit();

            return ApiResponse::success([
                'user' => $user->load('roles.permissions'),
                'removed_role' => $request->role,
            ], 'Role removed successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to remove role', [
                'error' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Give permission to user.
     */
    public function givePermission(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'permission' => 'required|string|exists:permissions,name',
        ]);

        DB::beginTransaction();
        try {
            $user->givePermissionTo($request->permission);

            DB::commit();

            return ApiResponse::success([
                'user' => $user->load('roles.permissions'),
                'granted_permission' => $request->permission,
            ], 'Permission granted successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to grant permission', [
                'error' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Revoke permission from user.
     */
    public function revokePermission(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'permission' => 'required|string|exists:permissions,name',
        ]);

        DB::beginTransaction();
        try {
            $user->revokePermissionTo($request->permission);

            DB::commit();

            return ApiResponse::success([
                'user' => $user->load('roles.permissions'),
                'revoked_permission' => $request->permission,
            ], 'Permission revoked successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to revoke permission', [
                'error' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Sync user permissions (replace all permissions).
     */
    public function syncPermissions(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'permissions' => 'required|array',
            'permissions.*' => 'string|exists:permissions,name',
        ]);

        DB::beginTransaction();
        try {
            $user->syncPermissions($request->permissions);

            DB::commit();

            return ApiResponse::success([
                'user' => $user->load('roles.permissions'),
                'synced_permissions' => $request->permissions,
            ], 'Permissions synced successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to sync permissions', [
                'error' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Sync user roles (replace all roles).
     */
    public function syncRoles(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'roles' => 'required|array',
            'roles.*' => 'string|exists:roles,name',
        ]);

        DB::beginTransaction();
        try {
            $user->syncRoles($request->roles);

            DB::commit();

            return ApiResponse::success([
                'user' => $user->load('roles.permissions'),
                'synced_roles' => $request->roles,
            ], 'Roles synced successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to sync roles', [
                'error' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Check if user has specific permission.
     */
    public function hasPermission(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'permission' => 'required|string',
        ]);

        $hasPermission = $user->hasPermissionTo($request->permission);

        return ApiResponse::success([
            'user_id' => $user->id,
            'permission' => $request->permission,
            'has_permission' => $hasPermission,
        ], $hasPermission ? 'User has the permission' : 'User does not have the permission');
    }

    /**
     * Check if user has specific role.
     */
    public function hasRole(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'role' => 'required|string',
        ]);

        $hasRole = $user->hasRole($request->role);

        return ApiResponse::success([
            'user_id' => $user->id,
            'role' => $request->role,
            'has_role' => $hasRole,
        ], $hasRole ? 'User has the role' : 'User does not have the role');
    }
}
