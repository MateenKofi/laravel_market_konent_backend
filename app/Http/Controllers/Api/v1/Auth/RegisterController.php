<?php

namespace App\Http\Controllers\Api\v1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterProviderRequest;
use App\Http\Requests\RegisterClientRequest;
use App\Models\User;
use App\Models\Provider;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class RegisterController extends Controller
{
    /**
     * Register a new business (provider)
     */
    public function registerProvider(RegisterProviderRequest $request)
    {
        DB::beginTransaction();
        
        try {
            // Handle user image upload
            $imagePath = null;
            if ($request->hasFile('image')) {
                $imagePath = $request->file('image')->store('users/images', 'public');
            }

            // Create the user
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'phone' => $request->phone,
                'image' => $imagePath,
                'role' => 'provider',
                'status' => 'active',
            ]);

            // Assign Spatie role
            $providerRole = Role::where('name', 'provider')->first();
            if ($providerRole) {
                $user->assignRole($providerRole);
            }

            // Handle logo upload if provided
            $logoPath = null;
            if ($request->hasFile('logo')) {
                $logoPath = $request->file('logo')->store('providers/logos', 'public');
            }

            // Create the provider profile
            $provider = Provider::create([
                'user_id' => $user->id,
                'business_name' => $request->business_name,
                'business_type' => $request->business_type,
                'registration_number' => $request->registration_number,
                'logo' => $logoPath,
                'verification_status' => Provider::VERIFICATION_STATUS_PENDING,
                'address' => $request->address,
                'website' => $request->website,
                'description' => $request->description,
                'tax_number' => $request->tax_number,
                'bank_details' => $request->bank_details,
                'commission_rate' => 0.5 // Default commission rate
            ]);

            DB::commit();

            // Return success response
            return response()->json([
                'message' => 'Business registration successful! Your account is pending verification.',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'role' => $user->role,
                        'image' => $user->image ? asset('storage/' . $user->image) : null,
                    ],
                    'provider' => [
                        'id' => $provider->id,
                        'business_name' => $provider->business_name,
                        'business_type' => $provider->business_type,
                        'verification_status' => $provider->verification_status,
                        'logo' => $provider->logo ? asset('storage/' . $provider->logo) : null,
                    ]
                ],
                'next_steps' => [
                    'Wait for admin verification',
                    'Complete your business profile',
                    'Add your services',
                    'Create staff accounts',
                ]
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'message' => 'Registration failed. Please try again.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Register a new client
     */
    public function registerClient(RegisterClientRequest $request)
    {
        try {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'phone' => $request->phone ?? null,
                'role' => 'client',
                'status' => 'active',
            ]);

            // Assign Spatie role
            $clientRole = Role::where('name', 'client')->first();
            if ($clientRole) {
                $user->assignRole($clientRole);
            }

            return response()->json([
                'message' => 'Client registration successful!',
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'phone' => $user->phone,
                ],
                'next_steps' => [
                    'Login to your account',
                    'Browse available services',
                    'Make your first booking!',
                ]
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Registration failed. Please try again.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}