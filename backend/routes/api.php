<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\CampaignController;
use App\Http\Controllers\Api\CampaignDestinationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChurchController;
use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\CommunityController;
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
        Route::get('/churches/{church}/campaigns', [CampaignController::class, 'index']);
        Route::post('/churches/{church}/campaigns', [CampaignController::class, 'store']);
        Route::get('/churches/{church}/campaigns/{campaign}', [CampaignController::class, 'show']);
        Route::put('/churches/{church}/campaigns/{campaign}', [CampaignController::class, 'update']);
        Route::get('/churches/{church}/campaigns/{campaign}/destinations', [CampaignDestinationController::class, 'index']);
        Route::post('/churches/{church}/campaigns/{campaign}/destinations', [CampaignDestinationController::class, 'store']);
        Route::patch('/churches/{church}/campaigns/{campaign}/destinations/{destination}', [CampaignDestinationController::class, 'update']);
        Route::delete('/churches/{church}/campaigns/{campaign}/destinations/{destination}', [CampaignDestinationController::class, 'destroy']);
        Route::get('/churches/{church}/community-categories', [CommunityController::class, 'categories']);
        Route::get('/churches/{church}/communities', [CommunityController::class, 'index']);
        Route::get('/churches/{church}/communities/{community}', [CommunityController::class, 'show']);
        Route::put('/churches/{church}/saved-communities/{community}', [CommunityController::class, 'save']);
        Route::delete('/churches/{church}/saved-communities/{community}', [CommunityController::class, 'unsave']);
        Route::post('/churches/{church}/community-submissions', [CommunityController::class, 'submit'])->middleware('throttle:10,1');
        Route::get('/churches/{church}/content-categories', [ContentController::class, 'categories']);
        Route::get('/churches/{church}/content', [ContentController::class, 'index']);
        Route::post('/churches/{church}/content', [ContentController::class, 'save']);
        Route::get('/churches/{church}/content/{content}', [ContentController::class, 'show']);
        Route::post('/churches/{church}/content/{content}', [ContentController::class, 'save']);
        Route::delete('/churches/{church}/content/{content}', [ContentController::class, 'delete']);
        Route::post('/churches/{church}/content/{content}/trash-restore', [ContentController::class, 'restoreTrash']);
        Route::post('/churches/{church}/content/{content}/duplicate', [ContentController::class, 'duplicate']);
        Route::post('/churches/{church}/content/{content}/{action}', [ContentController::class, 'archive'])->whereIn('action', ['archive', 'restore']);
        Route::get('/churches/{church}/content/{content}/media/{media}', [ContentController::class, 'media']);
        Route::post('/churches/{church}/onboarding', [ChurchController::class, 'completeOnboarding'])->middleware('throttle:10,1');
        Route::get('/churches/{church}/logo', [ChurchController::class, 'logo']);
        Route::get('/churches/{church}', [ChurchController::class, 'show']);
        Route::patch('/churches/{church}', [ChurchController::class, 'update']);
    });
});
