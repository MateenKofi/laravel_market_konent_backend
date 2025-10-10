<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\v1\Users\StaffController;

/*
|--------------------------------------------------------------------------
| Staff Routes
|--------------------------------------------------------------------------
|
| Staff-specific routes for employee management
|
*/

Route::prefix('staff')->middleware(['role:staff|admin|super_admin|provider'])->group(function () {
    
    // Staff Profile Management
    Route::get('/', [StaffController::class, 'showProfile']);
    Route::put('/', [StaffController::class, 'updateProfile']);
    Route::patch('/', [StaffController::class, 'updateProfile']);
    Route::get('/dashboard', [StaffController::class, 'dashboard']);
    Route::get('/bookings', [StaffController::class, 'getMyBookings']);
    
});
