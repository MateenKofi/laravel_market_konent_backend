<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\v1\Users\ClientController;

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
    Route::get('/bookings', [ClientController::class, 'getBookings']);
    
});
