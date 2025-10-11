<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\v1\Users\ProviderController;
use App\Http\Controllers\Api\v1\Users\ProviderProfileController;
use App\Http\Controllers\Api\v1\Users\ProviderBankAccountController;
use App\Http\Controllers\Api\v1\Users\ProviderDashboardController;
use App\Http\Controllers\Api\v1\Users\StaffController;

/*
|--------------------------------------------------------------------------
| Provider Routes
|--------------------------------------------------------------------------
|
| Provider-specific routes for business management
|
*/

Route::prefix('provider')->middleware(['role:provider|admin|super_admin'])->group(function () {

    // Provider Profile Management - Now handled by ProviderProfileController
    Route::get('/', [ProviderProfileController::class, 'showProfile']);
    Route::get('/{provider}', [ProviderController::class, 'show']);
    Route::put('/', [ProviderProfileController::class, 'updateProfile']);
    Route::patch('/', [ProviderProfileController::class, 'updateProfile']);
    Route::get('/dashboard', [ProviderDashboardController::class, 'dashboard']);

    // Bank Account Management - Now handled by ProviderBankAccountController
    Route::get('/bank-accounts', [ProviderBankAccountController::class, 'getBankAccounts']);
    Route::post('/bank-accounts', [ProviderBankAccountController::class, 'addBankAccount']);
    Route::put('/bank-accounts/{bank_account_id}', [ProviderBankAccountController::class, 'updateBankAccount']);
    Route::delete('/bank-accounts/{bank_account_id}', [ProviderBankAccountController::class, 'deleteBankAccount']);

    // Staff Management
    Route::get('/staff', [StaffController::class, 'indexForProvider']);
    Route::post('/staff', [StaffController::class, 'store']);
    Route::get('/staff/{staff}', [StaffController::class, 'show']);
    Route::put('/staff/{staff}', [StaffController::class, 'update']);
    Route::patch('/staff/{staff}', [StaffController::class, 'update']);
    Route::patch('/staff/{staff}/status', [StaffController::class, 'updateStatus']);

});
