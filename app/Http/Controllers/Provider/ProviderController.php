<?php

namespace App\Http\Controllers\Provider;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\v1\Users\StoreUserRequest;
use App\Http\Resources\v1\Users\ProviderResource;
use App\Models\User;
use App\Models\Provider;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProviderController extends Controller
{
    /**
     * Display a listing of providers.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Provider::with(['user', 'user.profile']);

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('verification_status')) {
            $query->where('verification_status', $request->verification_status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('business_name', 'like', "%{$search}%");
            });
        }

        $providers = $query->paginate($request->get('per_page', 15));

        return ApiResponse::success(ProviderResource::collection($providers), 'Providers retrieved successfully', 200);
    }

    /**
     * Store a newly created provider (public registration).
     */
    public function register(Request $request): JsonResponse
    {
        DB::beginTransaction();
        try {
            $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email',
                'password' => 'required|confirmed|min:8',
                'phone' => 'nullable|string|max:20',
                'business_name' => 'required|string|max:255',
                'business_type' => 'required|string|max:100',
                'registration_number' => 'nullable|string|max:100',
                'website' => 'nullable|url|max:255',
                'description' => 'nullable|string|max:1000',
                'tax_number' => 'nullable|string|max:50',
                'address' => 'nullable|string|max:500',
                'emergency_contact' => 'nullable|string|max:20',
            ]);

            $userData = $request->only(['name', 'email', 'phone']);
            $userData['password'] = Hash::make($request->password);
            $userData['role'] = 'provider';
            $userData['status'] = 'active';

            $user = User::create($userData);

            // Assign role using Spatie permissions
            $user->assignRole('provider');

            // Create provider profile
            $providerData = $request->only([
                'business_name',
                'business_type',
                'registration_number',
                'website',
                'description',
                'tax_number'
            ]);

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

            $user->load(['profile', 'provider']);

            return ApiResponse::success(new ProviderResource($provider), 'Provider registered successfully. Your account is pending verification.', 201);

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
        $provider->load(['user', 'user.profile', 'services', 'staff']);

        return ApiResponse::success(new ProviderResource($provider));
    }

    /**
     * Get provider's staff.
     */
    public function getStaff(Provider $provider): JsonResponse
    {
        $staff = $provider->staff()->with(['user', 'user.profile'])->get();

        return ApiResponse::success(\App\Http\Resources\v1\Users\StaffResource::collection($staff), 'Staff retrieved successfully');
    }

    /**
     * Get provider's bank accounts.
     */
    public function getBankAccounts(Provider $provider): JsonResponse
    {
        $bankAccounts = $provider->bankAccounts()->get();

        return ApiResponse::success($bankAccounts, 'Bank accounts retrieved successfully');
    }

    /**
     * Add bank account to provider.
     */
    public function addBankAccount(Request $request, Provider $provider): JsonResponse
    {
        $request->validate([
            'bank_name' => 'required|string|max:255',
            'account_number' => 'required|string|max:50',
            'account_holder_name' => 'required|string|max:255',
            'routing_number' => 'nullable|string|max:50',
        ]);

        DB::beginTransaction();
        try {
            $bankAccount = $provider->bankAccounts()->create($request->only([
                'bank_name',
                'account_number',
                'account_holder_name',
                'routing_number'
            ]));

            DB::commit();

            return ApiResponse::success($bankAccount, 'Bank account added successfully', 201);

        } catch (Throwable $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to add bank account', [
                'exception' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Update provider's bank account.
     */
    public function updateBankAccount(Request $request, Provider $provider, $bankAccountId): JsonResponse
    {
        $bankAccount = $provider->bankAccounts()->findOrFail($bankAccountId);

        $request->validate([
            'bank_name' => 'sometimes|required|string|max:255',
            'account_number' => 'sometimes|required|string|max:50',
            'account_holder_name' => 'sometimes|required|string|max:255',
            'routing_number' => 'nullable|string|max:50',
        ]);

        DB::beginTransaction();
        try {
            $bankAccount->update($request->only([
                'bank_name',
                'account_number',
                'account_holder_name',
                'routing_number'
            ]));

            DB::commit();

            return ApiResponse::success($bankAccount, 'Bank account updated successfully');

        } catch (Throwable $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to update bank account', [
                'exception' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }

    /**
     * Delete provider's bank account.
     */
    public function deleteBankAccount(Provider $provider, $bankAccountId): JsonResponse
    {
        $bankAccount = $provider->bankAccounts()->findOrFail($bankAccountId);

        DB::beginTransaction();
        try {
            $bankAccount->delete();

            DB::commit();

            return ApiResponse::success(null, 'Bank account deleted successfully');

        } catch (Throwable $e) {
            DB::rollBack();
            return ApiResponse::serverError('Failed to delete bank account', [
                'exception' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ]);
        }
    }
}
