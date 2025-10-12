<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Client\ClientController;
use App\Http\Controllers\Provider\ProviderController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
|
| Public authentication and registration routes
|
*/

// Authentication
Route::post('/login', [AuthController::class, 'login']);

// Public Registration
Route::post('/register/provider', [ProviderController::class, 'register']);
Route::post('/register/client', [ClientController::class, 'register']);

// Public Admin User Creation (NO AUTHENTICATION REQUIRED)
Route::post('/register/admin', [AdminAuthController::class, 'registerAdmin']);

// Logout (requires authentication)
Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout']);
