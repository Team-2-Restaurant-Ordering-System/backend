<?php

use App\Http\Controllers\Api\Admin\AuditLogController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\NotificationController;
use App\Http\Controllers\Api\Admin\RoleController;
use App\Http\Controllers\Api\Admin\StaffController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DiningSessionController;
use App\Http\Controllers\Api\MenuItemController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\RestaurantTableController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ========================================
// AUTHENTICATION ROUTES
// ========================================

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    Route::post('/logout', [AuthController::class, 'logout']);

    // Admin APIs
    Route::prefix('admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index']);

        Route::apiResource('staff', StaffController::class);
        Route::patch('/staff/{staff}/status', [StaffController::class, 'updateStatus']);

        Route::apiResource('roles', RoleController::class);
        Route::put('/roles/{role}/permissions', [RoleController::class, 'syncPermissions']);

        Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
        Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead']);
        Route::apiResource('notifications', NotificationController::class);

        Route::apiResource('audit-logs', AuditLogController::class)->only(['index', 'store', 'show', 'destroy']);
    });

    // Order APIs
    Route::apiResource('orders', OrderController::class);
    Route::patch('/orders/{id}/status', [OrderController::class, 'updateStatus']);

    // Payment APIs
    Route::get('/payments', [PaymentController::class, 'index']);
    Route::post('/payments', [PaymentController::class, 'store']);
    Route::get('/payments/{id}', [PaymentController::class, 'show']);
    Route::patch('/payments/{id}/status', [PaymentController::class, 'updateStatus']);
    Route::get('/orders/{orderId}/payment', [PaymentController::class, 'getByOrder']);
});

// ========================================
// RESTAURANT TABLE ROUTES
// ========================================

Route::apiResource('restaurant-tables', RestaurantTableController::class);

// ========================================
// DINING SESSION ROUTES
// ========================================

Route::apiResource('dining-sessions', DiningSessionController::class);
Route::post('/dining-sessions/{id}/close', [DiningSessionController::class, 'close']);

// ========================================
// CATEGORY ROUTES
// ========================================

Route::apiResource('categories', CategoryController::class);

// ========================================
// MENU ITEM ROUTES
// ========================================

Route::apiResource('menu-items', MenuItemController::class);
