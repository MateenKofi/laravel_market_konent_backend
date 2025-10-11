<?php

namespace App\Http\Controllers\Api\v1\Users\Admin;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\v1\Users\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Throwable;

class AdminAuthController extends Controller
{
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
}
