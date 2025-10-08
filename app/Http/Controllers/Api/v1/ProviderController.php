<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Requests\v1\Users\UpdateProviderProfileRequest;
use App\Models\Provider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ProviderController extends Controller
{
    /**
     * Get the authenticated provider's profile
     */
    public function profile(Request $request)
    {
        $user = Auth::user();
        
        if ($user->role !== 'provider') {
            return response()->json([
                'message' => 'Access denied. Only providers can access this endpoint.'
            ], 403);
        }

        $provider = Provider::where('user_id', $user->id)->first();
        
        if (!$provider) {
            return response()->json([
                'message' => 'Provider profile not found.'
            ], 404);
        }

        return response()->json([
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'image' => $user->image ? asset('storage/' . $user->image) : null,
                ],
                'provider' => [
                    'id' => $provider->id,
                    'business_name' => $provider->business_name,
                    'business_type' => $provider->business_type,
                    'registration_number' => $provider->registration_number,
                    'address' => $provider->address,
                    'website' => $provider->website,
                    'description' => $provider->description,
                    'tax_number' => $provider->tax_number,
                    'logo' => $provider->logo ? asset('storage/' . $provider->logo) : null,
                    'bank_details' => $provider->bank_details,
                    'verification_status' => $provider->verification_status,
                    'commission_rate' => $provider->commission_rate,
                    'is_featured' => $provider->is_featured,
                    'verified_at' => $provider->verified_at,
                ]
            ]
        ]);
    }

    /**
     * Update the authenticated provider's profile
     */
    public function updateProfile(UpdateProviderProfileRequest $request)
    {
        $user = Auth::user();
        
        if ($user->role !== 'provider') {
            return response()->json([
                'message' => 'Access denied. Only providers can access this endpoint.'
            ], 403);
        }

        $provider = Provider::where('user_id', $user->id)->first();
        
        if (!$provider) {
            return response()->json([
                'message' => 'Provider profile not found.'
            ], 404);
        }

        try {
            $updateData = $request->only([
                'business_name',
                'business_type', 
                'registration_number',
                'address',
                'website',
                'description',
                'tax_number',
                'bank_details'
            ]);

            // Handle logo upload if provided
            if ($request->hasFile('logo')) {
                // Delete old logo if exists
                if ($provider->logo && Storage::disk('public')->exists($provider->logo)) {
                    Storage::disk('public')->delete($provider->logo);
                }
                
                $logoPath = $request->file('logo')->store('providers/logos', 'public');
                $updateData['logo'] = $logoPath;
            }

            $provider->update($updateData);

            return response()->json([
                'message' => 'Provider profile updated successfully!',
                'data' => [
                    'provider' => [
                        'id' => $provider->id,
                        'business_name' => $provider->business_name,
                        'business_type' => $provider->business_type,
                        'registration_number' => $provider->registration_number,
                        'address' => $provider->address,
                        'website' => $provider->website,
                        'description' => $provider->description,
                        'tax_number' => $provider->tax_number,
                        'logo' => $provider->logo ? asset('storage/' . $provider->logo) : null,
                        'bank_details' => $provider->bank_details,
                        'verification_status' => $provider->verification_status,
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update provider profile.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get provider verification status
     */
    public function status(Request $request)
    {
        $user = Auth::user();
        
        if ($user->role !== 'provider') {
            return response()->json([
                'message' => 'Access denied. Only providers can access this endpoint.'
            ], 403);
        }

        $provider = Provider::where('user_id', $user->id)->first();
        
        if (!$provider) {
            return response()->json([
                'message' => 'Provider profile not found.'
            ], 404);
        }

        return response()->json([
            'data' => [
                'verification_status' => $provider->verification_status,
                'verified_at' => $provider->verified_at,
                'can_add_services' => $provider->isVerified(),
                'can_receive_bookings' => $provider->isVerified(),
                'can_create_staff' => $provider->isVerified(),
            ]
        ]);
    }
}
