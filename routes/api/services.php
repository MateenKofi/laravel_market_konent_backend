<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Services\ServicesController;

/*
|--------------------------------------------------------------------------
| Service Routes
|--------------------------------------------------------------------------
|
| Public and authenticated service routes
|
*/

// Public service browsing (NO AUTHENTICATION REQUIRED)
Route::get('/services', [ServicesController::class, 'publicIndex']);
Route::get('/services/{service}', [ServicesController::class, 'publicShow']);
Route::get('/services/{service}/available-slots', [ServicesController::class, 'getAvailableTimeSlots']);
Route::get('/service-categories', [ServicesController::class, 'getCategories']);

// Provider-only service management
Route::middleware(['auth:sanctum', 'role:provider|admin|super_admin'])->prefix('provider')->group(function () {

    // Service Management - Manual routes instead of apiResource
    Route::get('services', [ServicesController::class, 'index']);
    Route::post('services', [ServicesController::class, 'store']);
    Route::get('services/{service}', [ServicesController::class, 'show']);
    Route::put('services/{service}', [ServicesController::class, 'update']);
    Route::delete('services/{service}', [ServicesController::class, 'destroy']);

});
