<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\v1\BookingController;
use App\Http\Controllers\Api\v1\RecurringBookingController;
use App\Http\Controllers\Api\v1\ReschedulingController;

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
    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel']);

    // Price Management (Authorized Users Only)
    Route::put('/bookings/{booking}/price', [BookingController::class, 'updatePrice']);
    Route::delete('/bookings/{booking}/price-override', [BookingController::class, 'removePriceOverride']);

    // Rescheduling Management
    Route::prefix('rescheduling')->group(function () {
        Route::get('/', [ReschedulingController::class, 'index']);
        Route::post('/', [ReschedulingController::class, 'store']);
        Route::get('/{reschedulingRequest}', [ReschedulingController::class, 'show']);
        Route::post('/{reschedulingRequest}/approve', [ReschedulingController::class, 'approve']);
        Route::post('/{reschedulingRequest}/reject', [ReschedulingController::class, 'reject']);
        Route::post('/{reschedulingRequest}/cancel', [ReschedulingController::class, 'cancel']);

        // Booking-specific rescheduling requests
        Route::get('/booking/{booking}', [ReschedulingController::class, 'getBookingRequests']);
    });

    // Recurring Booking Management
    Route::prefix('recurring-bookings')->group(function () {
        Route::get('/', [RecurringBookingController::class, 'index']);
        Route::post('/', [RecurringBookingController::class, 'store']);
        Route::get('/{recurringBooking}', [RecurringBookingController::class, 'show']);
        Route::put('/{recurringBooking}', [RecurringBookingController::class, 'update']);
        Route::patch('/{recurringBooking}', [RecurringBookingController::class, 'update']);

        // Recurring Booking Operations
        Route::post('/{recurringBooking}/generate', [RecurringBookingController::class, 'generateBookings']);
        Route::post('/{recurringBooking}/cancel-future', [RecurringBookingController::class, 'cancelFutureBookings']);
        Route::get('/{recurringBooking}/upcoming', [RecurringBookingController::class, 'getUpcomingBookings']);
        Route::delete('/{recurringBooking}', [RecurringBookingController::class, 'destroy']);
    });

});
