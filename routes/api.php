<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\ScreenBookingController;
use App\Http\Controllers\Api\ZoneBookingController;
use App\Http\Controllers\Api\ScreenController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\PaymentController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user', [AuthController::class, 'user']);

        Route::get('/dashboard', [DashboardController::class, 'index']);

        Route::apiResource('events', EventController::class);
        Route::apiResource('screens', ScreenController::class)->only(['index', 'show']);
        Route::apiResource('screen-bookings', ScreenBookingController::class);
        Route::apiResource('zone-bookings', ZoneBookingController::class);
        Route::apiResource('media', MediaController::class);

        Route::prefix('analytics')->group(function () {
            Route::get('bookings', [AnalyticsController::class, 'bookings']);
            Route::get('revenue', [AnalyticsController::class, 'revenue']);
            Route::get('screens', [AnalyticsController::class, 'screens']);
            Route::get('tenants', [AnalyticsController::class, 'tenants']);
            Route::get('media', [AnalyticsController::class, 'media']);
        });

        Route::prefix('payments')->group(function () {
            Route::get('/', [PaymentController::class, 'index']);
            Route::get('{payment}', [PaymentController::class, 'show']);
            Route::post('{payment}/process', [PaymentController::class, 'process']);
            Route::post('{payment}/simulate', [PaymentController::class, 'simulate']);
        });
    });
});
