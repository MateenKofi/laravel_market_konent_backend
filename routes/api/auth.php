<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\v1\Auth\AuthController;
use App\Http\Controllers\Api\v1\Users\ProviderController;
use App\Http\Controllers\Api\v1\Users\ClientController;
use App\Http\Controllers\Api\v1\Users\StaffController;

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
Route::post('/register/staff', [StaffController::class, 'register']);

// Public Admin User Creation (NO AUTHENTICATION REQUIRED)
Route::post('/register/admin', [App\Http\Controllers\Api\v1\Users\AdminController::class, 'registerAdmin']);

// Logout (requires authentication)
Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout']);
