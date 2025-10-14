<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Provider\ProviderController;
use App\Http\Controllers\Provider\VerificationController;
use App\Http\Controllers\Provider\DashboardController;
use App\Http\Controllers\Client\ClientController;
use App\Http\Controllers\Staff\StaffController;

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
    Route::patch('providers/{provider}/verify', [VerificationController::class, 'verify']);
    Route::get('providers/{provider}/staff', [ProviderController::class, 'getStaff']);
    Route::get('providers/{provider}/dashboard', [DashboardController::class, 'dashboard']);
    Route::get('providers/{provider}/bank-accounts', [ProviderController::class, 'getBankAccounts']);
    Route::post('providers/{provider}/bank-accounts', [ProviderController::class, 'addBankAccount']);
    Route::put('providers/{provider}/bank-accounts/{bank_account_id}', [ProviderController::class, 'updateBankAccount']);
    Route::delete('providers/{provider}/bank-accounts/{bank_account_id}', [ProviderController::class, 'deleteBankAccount']);

    // Client Management
    Route::apiResource('clients', ClientController::class)->except(['create', 'update']);
    Route::get('clients/{client}/dashboard', [ClientController::class, 'dashboard']);
    Route::get('clients/{client}/bookings', [ClientController::class, 'getBookings']);

    // Permission and Role Management
    Route::prefix('permissions')->group(function () {
        Route::get('/', [PermissionController::class, 'indexPermissions']);
        Route::post('/', [PermissionController::class, 'storePermission']);
    });

    Route::prefix('roles')->group(function () {
        Route::get('/', [PermissionController::class, 'indexRoles']);
        Route::post('/', [PermissionController::class, 'storeRole']);
    });

    // User Permission Management
    Route::prefix('users/{user}/permissions')->group(function () {
        Route::get('/', [PermissionController::class, 'getUserPermissions']);
        Route::post('/assign-role', [PermissionController::class, 'assignRole']);
        Route::post('/remove-role', [PermissionController::class, 'removeRole']);
        Route::post('/give-permission', [PermissionController::class, 'givePermission']);
        Route::post('/revoke-permission', [PermissionController::class, 'revokePermission']);
        Route::post('/sync-permissions', [PermissionController::class, 'syncPermissions']);
        Route::post('/sync-roles', [PermissionController::class, 'syncRoles']);
        Route::post('/has-permission', [PermissionController::class, 'hasPermission']);
        Route::post('/has-role', [PermissionController::class, 'hasRole']);
    });

    // Staff Management
    Route::apiResource('staff', StaffController::class);
    Route::patch('staff/{staff}/status', [StaffController::class, 'updateStatus']);
    Route::get('staff/{staff}/bookings', [StaffController::class, 'getBookings']);
    Route::get('staff/{staff}/dashboard', [StaffController::class, 'dashboard']);

});
