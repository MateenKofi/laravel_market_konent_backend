<?php

namespace App\Http\Controllers\Provider;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\v1\Users\UpdateProviderProfileRequest;
use App\Http\Resources\v1\Users\ProviderResource;
use App\Models\User;
use App\Models\Provider;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProfileController extends Controller
{
    /**
     * Get provider's own profile.
     */
    public function showProfile(): JsonResponse
    {
        $provider = auth()->user()->provider;

        if (!$provider) {
            return ApiResponse::notFound('Provider profile not found');
        }

        $provider->load(['user', 'user.profile', 'services', 'staff', 'bankAccounts']);

        return ApiResponse::success(new ProviderResource($provider));
    }

    /**
     * Update provider profile information (self-service)
     */
    public function updateProfile(UpdateProviderProfileRequest $request): JsonResponse
    {
        DB::beginTransaction();
        try {
            $user = auth()->user();
            $provider = $user->provider;

            if (!$provider) {
                return ApiResponse::notFound('Provider profile not found');
            }

            // Update user information
            $userData = $request->only(['name', 'email', 'phone']);
            if ($request->filled('password')) {
                $userData['password'] = Hash::make($request->password);
            }

            if (!empty($userData)) {
                $user->update($userData);
            }

            // Update provider business information
            $providerData = $request->only([
                'business_name',
                'business_type',
                'registration_number',
                'website',
                'description',
                'tax_number'
            ]);

            // Handle logo upload
            if ($request->hasFile('logo')) {
                // Delete old logo if exists
                if ($provider->logo && Storage::disk('public')->exists($provider->logo)) {
                    Storage::disk('public')->delete($provider->logo);
                }

                $logoPath = $request->file('logo')->store('providers/logos', 'public');
                $providerData['logo'] = $logoPath;
            }

            if (!empty($providerData)) {
                $provider->update($providerData);
            }

            // Update or create profile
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

            // Reload relationships
            $provider->load(['user', 'user.profile', 'bankAccounts']);

            return ApiResponse::success(new ProviderResource($provider), 'Profile updated successfully', 200);

        } catch (ValidationException $e) {
            DB::rollBack();
            return ApiResponse::validationError($e->errors());
        } catch (Throwable $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to update profile', [
                'exception' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Update the specified provider (admin function).
     */
    public function update(\App\Http\Requests\v1\Users\UpdateUserRequest $request, Provider $provider): JsonResponse
    {
        DB::beginTransaction();
        try {
            // If user_id is provided, use that user instead of provider's user
            if ($request->filled('user_id')) {
                $user = User::findOrFail($request->user_id);
            } else {
                $user = $provider->user;
            }

            $userData = $request->only(['name', 'email', 'phone']);
            if ($request->filled('password')) {
                $userData['password'] = Hash::make($request->password);
            }

            $user->update($userData);

            // Update provider data if provided
            $providerData = $request->only([
                'business_name',
                'business_type',
                'registration_number',
                'address',
                'website',
                'description',
                'tax_number',
                'verification_status'
            ]);

            // Handle logo upload
            if ($request->hasFile('logo')) {
                // Delete old logo if exists
                if ($provider->logo && Storage::disk('public')->exists($provider->logo)) {
                    Storage::disk('public')->delete($provider->logo);
                }

                $logoPath = $request->file('logo')->store('providers/logos', 'public');
                $providerData['logo'] = $logoPath;
            }

            if (!empty($providerData)) {
                $provider->update($providerData);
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

            $provider->load(['user', 'user.profile']);

            return ApiResponse::success(new ProviderResource($provider), 'Provider updated successfully', 200);

        } catch (ValidationException $e) {
            DB::rollBack();
            return ApiResponse::validationError($e->errors());
        } catch (Throwable $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to update provider', [
                'exception' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }
}
