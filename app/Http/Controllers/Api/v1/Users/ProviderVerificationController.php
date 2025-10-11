<?php

namespace App\Http\Controllers\Api\v1\Users;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Provider;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProviderVerificationController extends Controller
{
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
}
