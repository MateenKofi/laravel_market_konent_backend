<?php

namespace App\Http\Controllers\Api\v1\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\v1\Users\StoreProviderBankAccountRequest;
use App\Http\Requests\v1\Users\UpdateProviderProfileRequest;
use App\Http\Resources\v1\Users\ProviderResource;
use App\Http\Resources\v1\Users\UserResource;
use App\Models\User;
use App\Models\Provider;
use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Http\Resources\v1\Users\StaffResource;
use App\Http\Resources\v1\Users\BankAccountResource;
use App\Http\Requests\v1\Users\StoreProviderRequest;
use App\Http\Requests\v1\Users\UpdateUserRequest;

class ProviderController extends Controller
{
    /**
     * Display a listing of providers.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Provider::with(['user', 'services', 'staff', 'bankAccounts']);

        // Filter by verification status
        if ($request->filled('verification_status')) {
            $query->where('verification_status', $request->verification_status);
        }

        // Filter by business type
        if ($request->filled('business_type')) {
            $query->where('business_type', 'like', '%' . $request->business_type . '%');
        }

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('business_name', 'like', "%{$search}%")
                    ->orWhere('business_type', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($subQuery) use ($search) {
                        $subQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $providers = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => ProviderResource::collection($providers),
            'pagination' => [
                'total' => $providers->total(),
                'per_page' => $providers->perPage(),
                'current_page' => $providers->currentPage(),
                'last_page' => $providers->lastPage(),
            ]
        ]);
    }

    /**
     * Register a new provider.
     */
    public function store(StoreProviderRequest $request): JsonResponse
    {
        $userData = $request->only(['name', 'email', 'phone']);
        $userData['password'] = Hash::make($request->password);
        $userData['role'] = 'provider';
        $userData['status'] = 'active';

        // If user_id is provided, update existing user instead of creating new one
        if ($request->filled('user_id')) {
            $user = User::findOrFail($request->user_id);
            $user->update($userData);
        } else {
            $user = User::create($userData);
        }

        // Assign provider role
        $user->assignRole('provider');

        // Create provider profile
        $providerData = $request->only([
            'business_name',
            'business_type',
            'registration_number',
            'address',
            'website',
            'description',
            'tax_number'
        ]);
        $providerData['user_id'] = $user->id;
        $providerData['verification_status'] = 'pending';

        // Handle logo upload
        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')->store('providers/logos', 'public');
            $providerData['logo'] = $logoPath;
        }

        $provider = $user->provider()->create($providerData);

        // Create profile if data provided
        if ($request->filled('address') || $request->filled('emergency_contact')) {
            $profileData = array_merge(
                $request->only(['address', 'emergency_contact']),
                ['user_id' => $user->id]
            );
            $user->profile()->create($profileData);
        }

        $provider->load(['user', 'user.profile']);

        return response()->json([
            'success' => true,
            'message' => 'Provider registered successfully',
            'data' => new ProviderResource($provider)
        ], 201);
    }

    /**
     * Display the specified provider.
     */
    public function show(Provider $provider): JsonResponse
    {
        $provider->load(['user', 'services', 'staff', 'bankAccounts', 'payouts']);

        return response()->json([
            'success' => true,
            'data' => new ProviderResource($provider)
        ]);
    }

    /**
     * Update the specified provider.
     */
    public function update(UpdateUserRequest $request, Provider $provider): JsonResponse
    {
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

        $provider->load(['user', 'user.profile']);

        return response()->json([
            'success' => true,
            'message' => 'Provider updated successfully',
            'data' => new ProviderResource($provider)
        ]);
    }

    /**
     * Verify provider status.
     */
    public function verify(Request $request, Provider $provider): JsonResponse
    {
        $request->validate([
            'verification_status' => 'required|in:verified,rejected',
            'notes' => 'nullable|string'
        ]);

        $provider->update([
            'verification_status' => $request->verification_status
        ]);

        return response()->json([
            'success' => true,
            'message' => "Provider {$request->verification_status} successfully"
        ]);
    }

    /**
     * Get provider's staff members.
     */
    public function getStaff(Provider $provider): JsonResponse
    {
        $staff = $provider->staff()->with('user')->get();

        return response()->json([
            'success' => true,
            'data' => StaffResource::collection($staff)
        ]);
    }

    /**
     * Get provider's own profile.
     */
    public function showProfile(): JsonResponse
    {
        $provider = auth()->user()->provider;

        if (!$provider) {
            return response()->json([
                'success' => false,
                'message' => 'Provider profile not found'
            ], 404);
        }

        $provider->load(['user', 'user.profile', 'services', 'staff', 'bankAccounts']);

        return response()->json([
            'success' => true,
            'data' => new ProviderResource($provider)
        ]);
    }


    /**
     * Provider dashboard data.
     */
    public function dashboard(Provider $provider): JsonResponse
    {
        $stats = [
            'total_bookings' => $provider->bookings()->count(),
            'pending_bookings' => $provider->bookings()->where('status', 'pending')->count(),
            'completed_bookings' => $provider->bookings()->where('status', 'completed')->count(),
            'total_revenue' => $provider->bookings()
                ->where('status', 'completed')
                ->join('services', 'bookings.service_id', '=', 'services.id')
                ->sum('services.price'),
            'total_services' => $provider->services()->count(),
            'active_staff' => $provider->staff()->where('status', 'active')->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Add bank account details for provider
     */
    public function addBankAccount(StoreProviderBankAccountRequest $request): JsonResponse
    {
        // If user_id is provided, get provider from that user
        if ($request->filled('user_id')) {
            $user = User::findOrFail($request->user_id);
            $provider = $user->provider;
        } else {
            $provider = auth()->user()->provider;
        }

        if (!$provider) {
            return response()->json([
                'success' => false,
                'message' => 'Provider profile not found'
            ], 404);
        }

        $bankAccount = $provider->bankAccounts()->create([
            'account_name' => $request->account_name,
            'account_number' => $request->account_number,
            'routing_number' => $request->routing_number,
            'bank_name' => $request->bank_name,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Bank account added successfully',
            'data' => new BankAccountResource($bankAccount)
        ], 201);
    }

    /**
     * Update provider profile information (self-service)
     */
    public function updateProfile(UpdateProviderProfileRequest $request): JsonResponse
    {
        $user = auth()->user();
        $provider = $user->provider;

        if (!$provider) {
            return response()->json([
                'success' => false,
                'message' => 'Provider profile not found'
            ], 404);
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

        // Reload relationships
        $provider->load(['user', 'user.profile', 'bankAccounts']);

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully',
            'data' => new ProviderResource($provider)
        ]);
    }

    /**
     * Get provider's bank accounts
     */
    public function getBankAccounts(): JsonResponse
    {
        $provider = auth()->user()->provider;

        if (!$provider) {
            return response()->json([
                'success' => false,
                'message' => 'Provider profile not found'
            ], 404);
        }

        $bankAccounts = $provider->bankAccounts;

        return response()->json([
            'success' => true,
            'data' => BankAccountResource::collection($bankAccounts)
        ]);
    }

    /**
     * Update specific bank account
     */
    public function updateBankAccount(Request $request, $bankAccountId): JsonResponse
    {
        $provider = auth()->user()->provider;

        if (!$provider) {
            return response()->json([
                'success' => false,
                'message' => 'Provider profile not found'
            ], 404);
        }

        $bankAccount = $provider->bankAccounts()->find($bankAccountId);

        if (!$bankAccount) {
            return response()->json([
                'success' => false,
                'message' => 'Bank account not found'
            ], 404);
        }

        $request->validate([
            'account_name' => ['sometimes', 'string', 'max:255'],
            'account_number' => ['sometimes', 'string', 'max:50'],
            'routing_number' => ['sometimes', 'string', 'max:20'],
            'bank_name' => ['sometimes', 'string', 'max:255'],
        ]);

        $bankAccount->update($request->only([
            'account_name',
            'account_number',
            'routing_number',
            'bank_name'
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Bank account updated successfully',
            'data' => new BankAccountResource($bankAccount)
        ]);
    }

    /**
     * Delete bank account
     */
    public function deleteBankAccount($bankAccountId): JsonResponse
    {
        $provider = auth()->user()->provider;

        if (!$provider) {
            return response()->json([
                'success' => false,
                'message' => 'Provider profile not found'
            ], 404);
        }

        $bankAccount = $provider->bankAccounts()->find($bankAccountId);

        if (!$bankAccount) {
            return response()->json([
                'success' => false,
                'message' => 'Bank account not found'
            ], 404);
        }

        $bankAccount->delete();

        return response()->json([
            'success' => true,
            'message' => 'Bank account deleted successfully'
        ]);
    }

    /**
     * Register a new provider (public registration).
     */
    public function register(StoreProviderRequest $request): JsonResponse
    {
        return $this->store($request);
    }
}
