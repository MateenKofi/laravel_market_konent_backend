<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\v1\Users\ProviderController;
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
    
    // Provider Profile Management
    Route::get('/', [ProviderController::class, 'showProfile']);
    Route::get('/{provider}', [ProviderController::class, 'show']);
    Route::put('/', [ProviderController::class, 'updateProfile']);
    Route::patch('/', [ProviderController::class, 'updateProfile']);
    Route::get('/dashboard', [ProviderController::class, 'dashboard']);
    
    // Bank Account Management
    Route::get('/bank-accounts', [ProviderController::class, 'getBankAccounts']);
    Route::post('/bank-accounts', [ProviderController::class, 'addBankAccount']);
    Route::put('/bank-accounts/{bank_account_id}', [ProviderController::class, 'updateBankAccount']);
    Route::delete('/bank-accounts/{bank_account_id}', [ProviderController::class, 'deleteBankAccount']);
    
    // Staff Management
    Route::get('/staff', [StaffController::class, 'indexForProvider']);
    Route::post('/staff', [StaffController::class, 'store']);
    Route::get('/staff/{staff}', [StaffController::class, 'show']);
    Route::put('/staff/{staff}', [StaffController::class, 'update']);
    Route::patch('/staff/{staff}', [StaffController::class, 'update']);
    Route::patch('/staff/{staff}/status', [StaffController::class, 'updateStatus']);
    
});
