<?php

namespace App\Http\Controllers\Api\v1\Users;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\v1\Users\StoreProviderBankAccountRequest;
use App\Http\Requests\v1\Users\UpdateProviderProfileRequest;
use App\Http\Resources\v1\Users\ProviderResource;
use App\Http\Resources\v1\Users\UserResource;
use App\Models\User;
use App\Models\Provider;
use App\Models\Profile;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use App\Http\Resources\v1\Users\StaffResource;
use App\Http\Resources\v1\Users\BankAccountResource;
use App\Http\Requests\v1\Users\StoreProviderRequest;
use App\Http\Requests\v1\Users\UpdateUserRequest;
use Throwable;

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

        return ApiResponse::success(ProviderResource::collection($providers), 'Providers retrieved successfully', 200);
    }

    /**
     * Register a new provider.
     */
    public function store(StoreProviderRequest $request): JsonResponse
    {
        DB::beginTransaction();
        try {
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

            DB::commit();

            $provider->load(['user', 'user.profile']);

            return ApiResponse::success(new ProviderResource($provider), 'Provider registered successfully', 201);

        } catch (ValidationException $e) {
            DB::rollBack();
            return ApiResponse::validationError($e->errors());
        } catch (Throwable $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to register provider', [
                'exception' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Display the specified provider.
     */
    public function show(Provider $provider): JsonResponse
    {
        $provider->load(['user', 'services', 'staff', 'bankAccounts', 'payouts']);

        return ApiResponse::success(new ProviderResource($provider));
    }

    /**
     * Update the specified provider.
     */
    public function update(UpdateUserRequest $request, Provider $provider): JsonResponse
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

    /**
     * Verify provider status.
     */
    public function verify(Request $request, Provider $provider): JsonResponse
    {
        DB::beginTransaction();
        try {
            $request->validate([
                'verification_status' => 'required|in:verified,rejected',
                'notes' => 'nullable|string'
            ]);

            $provider->update([
                'verification_status' => $request->verification_status
            ]);

            DB::commit();

            return ApiResponse::success(null, "Provider {$request->verification_status} successfully", 200);

        } catch (ValidationException $e) {
            DB::rollBack();
            return ApiResponse::validationError($e->errors());
        } catch (Throwable $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to verify provider', [
                'exception' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Get provider's staff members.
     */
    public function getStaff(Provider $provider): JsonResponse
    {
        $staff = $provider->staff()->with('user')->get();

        return ApiResponse::success(StaffResource::collection($staff), 'Staff retrieved successfully', 200);
    }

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

        return ApiResponse::success($stats, 'Dashboard data retrieved successfully', 200);
    }

    /**
     * Add bank account details for provider
     */
    public function addBankAccount(StoreProviderBankAccountRequest $request): JsonResponse
    {
        DB::beginTransaction();
        try {
            // If user_id is provided, get provider from that user
            if ($request->filled('user_id')) {
                $user = User::findOrFail($request->user_id);
                $provider = $user->provider;
            } else {
                $provider = auth()->user()->provider;
            }

            if (!$provider) {
                return ApiResponse::notFound('Provider profile not found');
            }

            $bankAccount = $provider->bankAccounts()->create([
                'account_name' => $request->account_name,
                'account_number' => $request->account_number,
                'routing_number' => $request->routing_number,
                'bank_name' => $request->bank_name,
            ]);

            DB::commit();

            return ApiResponse::success(new BankAccountResource($bankAccount), 'Bank account added successfully', 201);

        } catch (ValidationException $e) {
            DB::rollBack();
            return ApiResponse::validationError($e->errors());
        } catch (Throwable $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to add bank account', [
                'exception' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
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
     * Get provider's bank accounts
     */
    public function getBankAccounts(): JsonResponse
    {
        $provider = auth()->user()->provider;

        if (!$provider) {
            return ApiResponse::notFound('Provider profile not found');
        }

        $bankAccounts = $provider->bankAccounts;

        return ApiResponse::success(BankAccountResource::collection($bankAccounts), 'Bank accounts retrieved successfully', 200);
    }

    /**
     * Update specific bank account
     */
    public function updateBankAccount(Request $request, $bankAccountId): JsonResponse
    {
        DB::beginTransaction();
        try {
            $provider = auth()->user()->provider;

            if (!$provider) {
                return ApiResponse::notFound('Provider profile not found');
            }

            $bankAccount = $provider->bankAccounts()->find($bankAccountId);

            if (!$bankAccount) {
                return ApiResponse::notFound('Bank account not found');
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

            DB::commit();

            return ApiResponse::success(new BankAccountResource($bankAccount), 'Bank account updated successfully', 200);

        } catch (ValidationException $e) {
            DB::rollBack();
            return ApiResponse::validationError($e->errors());
        } catch (Throwable $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to update bank account', [
                'exception' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Delete bank account
     */
    public function deleteBankAccount($bankAccountId): JsonResponse
    {
        DB::beginTransaction();
        try {
            $provider = auth()->user()->provider;

            if (!$provider) {
                return ApiResponse::notFound('Provider profile not found');
            }

            $bankAccount = $provider->bankAccounts()->find($bankAccountId);

            if (!$bankAccount) {
                return ApiResponse::notFound('Bank account not found');
            }

            $bankAccount->delete();

            DB::commit();

            return ApiResponse::success(null, 'Bank account deleted successfully', 200);

        } catch (Throwable $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to delete bank account', [
                'exception' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Register a new provider (public registration).
     */
    public function register(StoreProviderRequest $request): JsonResponse
    {
        return $this->store($request);
    }
}
