<?php

namespace App\Http\Controllers\Api\v1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\v1\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Handle user login and issue token with role-based permissions
     */
    public function login(LoginRequest $request)
    {
        // Attempt login with provided credentials
        if (!Auth::attempt($request->only('email', 'password'))) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        /** @var User $user */
        $user = Auth::user();

        // Collect all permissions from user roles
        $permissions = $user->roles()
            ->with('permissions')
            ->get()
            ->flatMap->permissions
            ->pluck('name')
            ->unique()
            ->toArray();

        // Superadmin bypass → assign wildcard
        if ($user->roles->contains('name', 'superadmin')) {
            $permissions = ['*'];
        }

        // Create token with permissions (abilities)
        $token = $user->createToken('auth_token', $permissions)->plainTextToken;

        return response()->json([
            'data' => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
                'provider' => $user->provider,
                'roles' => $user->roles->map(fn($role) => [
                    'id'   => $role->id,
                    'name' => $role->name,
                    'permissions' => $role->permissions->map(fn($perm) => [
                        'id'   => $perm->id,
                        'name' => $perm->name,
                    ]),
                ]),
            ],
            'token'       => $token,
            'permissions' => $permissions,
        ]);
    }

    /**
     * Logout from current session (invalidate current token)
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully',
        ]);
    }

    /**
     * Logout from all devices (invalidate all tokens)
     */
    public function logoutAll(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->json([
            'message' => 'Logged out from all devices',
        ]);
    }
}
