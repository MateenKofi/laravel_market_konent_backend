<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Role-based API structure with clean organization
|
*/

Route::prefix('v1')->group(function () {

    // --- Auth Routes ---
    require __DIR__.'/api/auth.php';

    // --- Role-based routes ---
    Route::middleware(['auth:sanctum'])->group(function () {
        require __DIR__.'/api/services.php';
        require __DIR__.'/api/admin.php';
        require __DIR__.'/api/provider.php';
        require __DIR__.'/api/staff.php';
        require __DIR__.'/api/client.php';
        require __DIR__.'/api/bookings.php';
    });
});


