<?php

namespace App\Http\Controllers\Api\v1;

use App\Traits\Auditable;

class ProviderController extends Controller
{
    use Auditable;
    /**
     * Get the authenticated provider's profile
     */
    public function profile(Request $request)
    {
        $user = Auth::user();

        if (!$user->hasAnyRole(['provider', 'admin', 'super_admin'])) {
            return ApiResponse::forbidden('Access denied. Only providers can access this endpoint.');
        }

        $provider = Provider::where('user_id', $user->id)->first();

        if (!$provider) {
            return ApiResponse::notFound('Provider profile not found.');
        }

        $provider->load(['user', 'services', 'staff']);

        return ApiResponse::success(new ProviderResource($provider));
    }

    /**
     * Update the authenticated provider's details (business info and KYC)
     */
    public function updateDetails(UpdateProviderDetailsRequest $request)
    {
        $user = Auth::user();

        if (!$user->hasRole('provider')) {
            return ApiResponse::forbidden('Access denied. Only providers can update their details.');
        }

        $provider = Provider::where('user_id', $user->id)->first();

        if (!$provider) {
            return ApiResponse::notFound('Provider profile not found.');
        }

        DB::beginTransaction();
        try {
            // Update business information
            $providerData = $request->only([
                'business_name',
                'business_type',
                'registration_number',
                'region',
                'city',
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

            // Handle KYC document uploads
            if ($request->hasFile('business_certificate')) {
                // Delete old business certificate if exists
                if ($provider->business_certificate && Storage::disk('public')->exists($provider->business_certificate)) {
                    Storage::disk('public')->delete($provider->business_certificate);
                }

                $certPath = $request->file('business_certificate')->store('providers/kyc', 'public');
                $providerData['business_certificate'] = $certPath;
            }

            if ($request->hasFile('id_card')) {
                // Delete old ID card if exists
                if ($provider->id_card && Storage::disk('public')->exists($provider->id_card)) {
                    Storage::disk('public')->delete($provider->id_card);
                }

                $idCardPath = $request->file('id_card')->store('providers/kyc', 'public');
                $providerData['id_card'] = $idCardPath;
            }

            $provider->update($providerData);

            DB::commit();

            $provider->load(['user']);

            // Log the update
            $this->logUpdated($provider, $provider->getOriginal());

            return ApiResponse::success(
                new ProviderResource($provider),
                'Provider details updated successfully',
                200
            );

        } catch (\Exception $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to update provider details', [
                'error' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Get provider verification status and capabilities
     */
    public function status(Request $request)
    {
        $user = Auth::user();

        if (!$user->hasRole('provider')) {
            return ApiResponse::forbidden('Access denied. Only providers can access this endpoint.');
        }

        $provider = Provider::where('user_id', $user->id)->first();

        if (!$provider) {
            return ApiResponse::notFound('Provider profile not found.');
        }

        return ApiResponse::success([
            'verification_status' => $provider->verification_status,
            'verified_at' => $provider->verified_at,
            'can_add_services' => $provider->isVerified(),
            'can_receive_bookings' => $provider->isVerified(),
            'can_create_staff' => $provider->isVerified(),
            'kyc_submitted' => !empty($provider->business_certificate) && !empty($provider->id_card),
            'location_set' => !empty($provider->region) && !empty($provider->city),
        ]);
    }
}
