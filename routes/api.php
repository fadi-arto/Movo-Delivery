<?php

use App\Http\Controllers\Api\Admin\DriverController as AdminDriverController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DriverOtpController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OtpController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    Route::prefix('customer')->group(function (): void {
        Route::post('otp/send', [OtpController::class, 'send'])->middleware('throttle:otp-send');
        Route::post('otp/verify', [OtpController::class, 'verify'])->middleware('throttle:otp-verify');

        Route::middleware(['auth:api', 'access.token', 'customer'])->group(function (): void {
            Route::post('register', [AuthController::class, 'register']);
        });
    });

    Route::prefix('driver')->group(function (): void {
        Route::post('otp/send', [DriverOtpController::class, 'send'])->middleware('throttle:otp-send');
        Route::post('otp/verify', [DriverOtpController::class, 'verify'])->middleware('throttle:otp-verify');
    });

    Route::post('admin/login', [AuthController::class, 'adminLogin'])->middleware('throttle:auth-login');
    Route::post('refresh', [AuthController::class, 'refresh'])->middleware('throttle:auth-refresh');

    Route::middleware(['auth:api', 'access.token'])->group(function (): void {
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

Route::middleware(['auth:api', 'access.token', 'admin'])->prefix('admin')->group(function (): void {
    Route::post('drivers', [AdminDriverController::class, 'store']);
});

Route::middleware(['auth:api', 'access.token'])->group(function (): void {
    Route::get('orders', [OrderController::class, 'index']);
    Route::post('orders', [OrderController::class, 'store']);
    Route::get('orders/{id}', [OrderController::class, 'show']);
    Route::put('orders/{id}/status', [OrderController::class, 'updateStatus']);
    Route::get('drivers/{id}/orders', [OrderController::class, 'driverOrders']);
});
