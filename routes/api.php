<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\MasterPublicController;
use App\Http\Controllers\Api\V1\MockWebhookReceiverController;
use App\Http\Controllers\Api\V1\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/auth/otp/send', [AuthController::class, 'sendOtp']);
    Route::post('/auth/otp/verify', [AuthController::class, 'verifyOtp']);
    Route::post('/auth/master/register', [AuthController::class, 'registerMaster']);
    Route::post('/auth/telegram', [AuthController::class, 'telegram']);

    Route::get('/masters', [MasterPublicController::class, 'index']);
    Route::get('/masters/{slug}', [MasterPublicController::class, 'show']);
    Route::get('/masters/{slug}/calendar', [MasterPublicController::class, 'calendar']);
    Route::get('/masters/{slug}/slots', [MasterPublicController::class, 'slots']);
    Route::post('/masters/{slug}/bookings', [BookingController::class, 'store']);

    Route::post('/telegram/webhook', TelegramWebhookController::class);
    Route::post('/webhook-receiver/mock', MockWebhookReceiverController::class);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::get('/client/bookings', [BookingController::class, 'mine']);
        Route::post('/client/bookings/{uuid}/confirm', [BookingController::class, 'confirm']);
        Route::post('/client/bookings/{uuid}/cancel', [BookingController::class, 'cancel']);
    });
});
