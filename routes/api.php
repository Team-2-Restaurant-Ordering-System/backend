<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentController;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::post('/logout', [AuthController::class, 'logout']);

    // Order APIs
    Route::apiResource('orders', OrderController::class);

    Route::patch(
        '/orders/{id}/status',
        [OrderController::class, 'updateStatus']
    );

    // Payment APIs
    Route::get('/payments', [PaymentController::class, 'index']);

    Route::post('/payments', [PaymentController::class, 'store']);

    Route::get('/payments/{id}', [PaymentController::class, 'show']);

    Route::patch(
        '/payments/{id}/status',
        [PaymentController::class, 'updateStatus']
    );

    Route::get(
        '/orders/{orderId}/payment',
        [PaymentController::class, 'getByOrder']
    );
});
