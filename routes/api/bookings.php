<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\v1\BookingController;

/*
|--------------------------------------------------------------------------
| Booking Routes
|--------------------------------------------------------------------------
|
| General booking management routes accessible by all authenticated users
|
*/

Route::middleware(['auth:sanctum'])->group(function () {

    // General Booking Management
    Route::get('/bookings', [BookingController::class, 'index']);
    Route::post('/bookings', [BookingController::class, 'store']);
    Route::get('/bookings/{booking}', [BookingController::class, 'show']);
    Route::put('/bookings/{booking}', [BookingController::class, 'update']);
    Route::patch('/bookings/{booking}', [BookingController::class, 'update']);

    // Price Management (Authorized Users Only)
    Route::put('/bookings/{booking}/price', [BookingController::class, 'updatePrice']);
    Route::delete('/bookings/{booking}/price-override', [BookingController::class, 'removePriceOverride']);

});
