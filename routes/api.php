<?php

use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\TaskController;
use App\Http\Controllers\API\AdminController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('auth/signup', [AuthController::class, 'signup']);
Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::get('auth/verify', [AuthController::class, 'verify'])->name('verification.verify');
// throttle: 5 attempts per minute

// Protected routes
Route::middleware('auth:sanctum')->group(function(){
    Route::get('auth/profile', [AuthController::class, 'profile']);
    Route::post('auth/logout', [AuthController::class, 'logout']);

    // Tasks
    Route::apiResource('tasks', TaskController::class);
    
    // Admin routes
    Route::middleware('admin')->prefix('admin')->group(function() {
        Route::get('users', [AdminController::class, 'getAllUsers']);
        Route::get('tasks', [AdminController::class, 'getAllTasks']);
        Route::delete('users/{id}', [AdminController::class, 'deleteUser']);
        Route::get('statistics', [AdminController::class, 'getStatistics']);
    });
});
