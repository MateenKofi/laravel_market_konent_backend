<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\v1\Users\StaffController;
use App\Http\Controllers\Api\v1\Users\StaffProfileController;
use App\Http\Controllers\Api\v1\Users\StaffBookingController;

/*
|--------------------------------------------------------------------------
| Staff Routes
|--------------------------------------------------------------------------
|
| Staff-specific routes for employee management
|
*/

Route::prefix('staff')->middleware(['role:staff|admin|super_admin|provider'])->group(function () {

    // Staff Profile Management - Now handled by StaffProfileController
    Route::get('/', [StaffProfileController::class, 'showProfile']);
    Route::put('/', [StaffProfileController::class, 'updateProfile']);
    Route::patch('/', [StaffProfileController::class, 'updateProfile']);

    // Staff Booking Management - Now handled by StaffBookingController
    Route::get('/dashboard', [StaffBookingController::class, 'dashboard']);
    Route::get('/bookings', [StaffBookingController::class, 'getMyBookings']);

});
