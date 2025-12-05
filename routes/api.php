<?php
use App\Http\Controllers\Api\FirebaseAuthController;
use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

// Login/Signup happens via Firebase; backend only verifies token
Route::post('/auth/firebase', [FirebaseAuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
});

