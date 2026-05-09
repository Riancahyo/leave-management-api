<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\LeaveRequestController;

Route::get('/google/callback', [AuthController::class, 'handleGoogleCallback']);

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login',    [AuthController::class, 'login']);
    Route::get('/google/redirect', [AuthController::class, 'redirectToGoogle']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me',      [AuthController::class, 'me']);
    });
});

Route::middleware('auth:sanctum')->group(function () {

    Route::get('/leave/quota', [LeaveRequestController::class, 'quota']);

    Route::middleware('role:employee')->group(function () {
        Route::post('/leave',        [LeaveRequestController::class, 'store']);
        Route::get('/leave/my',      [LeaveRequestController::class, 'myLeaves']);
        Route::get('/leave/my/{id}', [LeaveRequestController::class, 'show']);
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('/leave',               [LeaveRequestController::class, 'index']);
        Route::patch('/leave/{id}/approve',[LeaveRequestController::class, 'approve']);
        Route::patch('/leave/{id}/reject', [LeaveRequestController::class, 'reject']);
    });
});