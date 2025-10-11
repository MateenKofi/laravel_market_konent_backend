<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Staff\StaffController;
use App\Http\Controllers\Staff\ProfileController;
use App\Http\Controllers\Staff\BookingController;

/*
|--------------------------------------------------------------------------
| Staff Routes
|--------------------------------------------------------------------------
|
| Staff-specific routes for employee management
|
*/

Route::prefix('staff')->middleware(['role:staff|admin|super_admin|provider'])->group(function () {

    // Staff Profile Management - Now handled by ProfileController
    Route::get('/', [ProfileController::class, 'showProfile']);
    Route::put('/', [ProfileController::class, 'updateProfile']);
    Route::patch('/', [ProfileController::class, 'updateProfile']);

    // Staff Booking Management - Now handled by BookingController
    Route::get('/dashboard', [BookingController::class, 'dashboard']);
    Route::get('/bookings', [BookingController::class, 'getMyBookings']);

});
