<?php

namespace App\Http\Controllers\Api\v1\Users;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\v1\Users\StoreProviderBankAccountRequest;
use App\Http\Resources\v1\Users\BankAccountResource;
use App\Models\User;
use App\Models\Provider;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProviderBankAccountController extends Controller
{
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
}
