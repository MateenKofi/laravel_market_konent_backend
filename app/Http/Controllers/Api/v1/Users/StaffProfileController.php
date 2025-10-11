<?php

namespace App\Http\Controllers\Api\v1\Users;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\v1\Users\UpdateUserRequest;
use App\Http\Resources\v1\Users\StaffResource;
use App\Models\Staff;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Throwable;

class StaffProfileController extends Controller
{
    /**
     * Get staff own profile.
     */
    public function showProfile(): JsonResponse
    {
        $staff = auth()->user()->staff;

        if (!$staff) {
            return ApiResponse::notFound('Staff profile not found');
        }

        $staff->load(['user', 'user.profile', 'provider']);

        return ApiResponse::success(new StaffResource($staff));
    }

    /**
     * Update staff's own profile.
     */
    public function updateProfile(UpdateUserRequest $request): JsonResponse
    {
        $staff = auth()->user()->staff;

        if (!$staff) {
            return ApiResponse::notFound('Staff profile not found');
        }

        return $this->update($request, $staff);
    }

    /**
     * Update the specified staff member.
     */
    public function update(UpdateUserRequest $request, Staff $staff): JsonResponse
    {
        DB::beginTransaction();
        try {
            // Ensure user relationship is loaded
            $staff->load('user');

            // Resolve user linked to staff
            $user = $staff->user;

            // Check if staff has associated user
            if (!$user) {
                return ApiResponse::error('Staff member does not have an associated user account. Please contact support.', null, 400);
            }

            // Update user details
            $userData = $request->only(['name', 'email', 'phone']);
            if ($request->filled('password')) {
                $userData['password'] = Hash::make($request->password);
            }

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

            DB::commit();

            // Reload relationships
            $staff->load(['user', 'user.profile', 'provider', 'availability']);

            return ApiResponse::success(new StaffResource($staff), 'Staff member updated successfully', 200);

        } catch (ValidationException $e) {
            DB::rollBack();
            return ApiResponse::validationError($e->errors());
        } catch (Throwable $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to update staff member', [
                'exception' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }
}
