<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\v1\ProviderController;
use App\Http\Controllers\Provider\ProfileController;
use App\Http\Controllers\Provider\BankAccountController;
use App\Http\Controllers\Provider\DashboardController;
use App\Http\Controllers\Staff\StaffController;

/*
|--------------------------------------------------------------------------
| Provider Routes
|--------------------------------------------------------------------------
|
| Provider-specific routes for business management
|
*/

Route::prefix('provider')->middleware(['auth:sanctum'])->group(function () {

    // API v1 Provider Details Management
    Route::get('/details', [ProviderController::class, 'profile']);
    Route::put('/details', [ProviderController::class, 'updateDetails']);
    Route::patch('/details', [ProviderController::class, 'updateDetails']);
    Route::get('/status', [ProviderController::class, 'status']);

    // Provider Profile Management - Legacy routes (now handled by ProfileController)
    Route::get('/', [ProfileController::class, 'showProfile']);
    Route::get('/{provider}', [ProviderController::class, 'show']);
    Route::put('/', [ProfileController::class, 'updateProfile']);
    Route::patch('/', [ProfileController::class, 'updateProfile']);
    Route::get('/dashboard', [DashboardController::class, 'dashboard']);

    // Bank Account Management - Now handled by BankAccountController
    Route::get('/bank-accounts', [BankAccountController::class, 'getBankAccounts']);
    Route::post('/bank-accounts', [BankAccountController::class, 'addBankAccount']);
    Route::put('/bank-accounts/{bank_account_id}', [BankAccountController::class, 'updateBankAccount']);
    Route::delete('/bank-accounts/{bank_account_id}', [BankAccountController::class, 'deleteBankAccount']);

    // Staff Management
    Route::get('/staff', [StaffController::class, 'indexForProvider']);
    Route::post('/staff', [StaffController::class, 'store']);
    Route::get('/staff/{staff}', [StaffController::class, 'show']);
    Route::put('/staff/{staff}', [StaffController::class, 'update']);
    Route::patch('/staff/{staff}', [StaffController::class, 'update']);
    Route::patch('/staff/{staff}/status', [StaffController::class, 'updateStatus']);

});
