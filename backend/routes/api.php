<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChurchController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:10,1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [AccountController::class, 'forgot']);
    Route::post('/reset-password', [AccountController::class, 'reset']);
});
Route::get('/email/verify/{id}/{hash}', [AccountController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/email/verification-notification', [AccountController::class, 'resend'])->middleware('throttle:6,1');
    Route::patch('/profile', [AccountController::class, 'update'])->middleware('throttle:10,1');
    Route::middleware('verified')->group(function () {
        Route::post('/churches/{church}/onboarding', [ChurchController::class, 'completeOnboarding'])->middleware('throttle:10,1');
        Route::get('/churches/{church}/logo', [ChurchController::class, 'logo']);
        Route::get('/churches/{church}', [ChurchController::class, 'show']);
        Route::patch('/churches/{church}', [ChurchController::class, 'update']);
    });
});
