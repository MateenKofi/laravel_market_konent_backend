<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\v1\Users\AdminController;
use App\Http\Controllers\Api\v1\Users\UserManagementController;
use App\Http\Controllers\Api\v1\Users\AdminAuthController;
use App\Http\Controllers\Api\v1\Users\ProviderController;
use App\Http\Controllers\Api\v1\Users\ProviderVerificationController;
use App\Http\Controllers\Api\v1\Users\ProviderDashboardController;
use App\Http\Controllers\Api\v1\Users\ClientController;
use App\Http\Controllers\Api\v1\Users\StaffController;

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
|
| Admin-only routes for managing all users and system operations
|
*/

Route::prefix('admin')->group(function () {

    // User Management - Now handled by UserManagementController
    Route::apiResource('users', UserManagementController::class);
    Route::get('users-all', [UserManagementController::class, 'all']);
    Route::patch('users/{user}/reactivate', [UserManagementController::class, 'reactivate']);

    // Admin Registration - Now handled by AdminAuthController
    Route::post('register', [AdminAuthController::class, 'registerAdmin']);

    // Provider Management
    Route::apiResource('providers', ProviderController::class);
    Route::patch('providers/{provider}/verify', [ProviderVerificationController::class, 'verify']);
    Route::get('providers/{provider}/staff', [ProviderController::class, 'getStaff']);
    Route::get('providers/{provider}/dashboard', [ProviderDashboardController::class, 'dashboard']);
    Route::get('providers/{provider}/bank-accounts', [ProviderController::class, 'getBankAccounts']);
    Route::post('providers/{provider}/bank-accounts', [ProviderController::class, 'addBankAccount']);
    Route::put('providers/{provider}/bank-accounts/{bank_account_id}', [ProviderController::class, 'updateBankAccount']);
    Route::delete('providers/{provider}/bank-accounts/{bank_account_id}', [ProviderController::class, 'deleteBankAccount']);

    // Client Management
    Route::apiResource('clients', ClientController::class)->except(['create', 'update']);
    Route::get('clients/{client}/dashboard', [ClientController::class, 'dashboard']);
    Route::get('clients/{client}/bookings', [ClientController::class, 'getBookings']);

    // Staff Management
    Route::apiResource('staff', StaffController::class);
    Route::patch('staff/{staff}/status', [StaffController::class, 'updateStatus']);
    Route::get('staff/{staff}/bookings', [StaffController::class, 'getBookings']);
    Route::get('staff/{staff}/dashboard', [StaffController::class, 'dashboard']);

});
