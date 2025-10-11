<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\v1\Users\ClientController;
use App\Http\Controllers\Api\v1\Users\BookingController;

/*
|--------------------------------------------------------------------------
| Client Routes
|--------------------------------------------------------------------------
|
| Client-specific routes for service consumers
|
*/

Route::prefix('client')->middleware(['role:client|admin|super_admin'])->group(function () {

    // Client Profile Management
    Route::get('/', [ClientController::class, 'showProfile']);
    Route::put('/', [ClientController::class, 'updateProfile']);
    Route::patch('/', [ClientController::class, 'updateProfile']);
    Route::get('/dashboard', [ClientController::class, 'dashboard']);

    // Client Booking Management - Now handled by BookingController for shared operations
    Route::get('/bookings', [BookingController::class, 'getMyBookings']);

});
