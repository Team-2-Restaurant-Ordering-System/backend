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
// PUBLIC ROUTES (Auth & Customer Menu)
// ========================================

Route::post('/login', [AuthController::class, 'login']);
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);

Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{category}', [CategoryController::class, 'show']);

Route::get('/menu-items', [MenuItemController::class, 'index']);
Route::get('/menu-items/{menu_item}', [MenuItemController::class, 'show']);

// ========================================
// PROTECTED ROUTES (Sanctum Token Required)
// ========================================

Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::get('/user', function (Request $request) {
        return $request->user()->load('role.permissions');
    });
    Route::post('/logout', [AuthController::class, 'logout']);

    // Admin APIs
    Route::prefix('admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->middleware('permission:view_dashboard');

        Route::middleware('permission:manage_users')->group(function () {
            Route::apiResource('staff', StaffController::class);
            Route::patch('/staff/{staff}/status', [StaffController::class, 'updateStatus']);
        });

        Route::middleware('permission:manage_roles,manage_permissions')->group(function () {
            Route::apiResource('roles', RoleController::class);
            Route::put('/roles/{role}/permissions', [RoleController::class, 'syncPermissions']);
        });

        Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
        Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead']);
        Route::apiResource('notifications', NotificationController::class);

        Route::post('/audit-logs', [AuditLogController::class, 'store']);
        Route::middleware('permission:view_audit_logs')->group(function () {
            Route::apiResource('audit-logs', AuditLogController::class)->only(['index', 'show', 'destroy']);
        });
    });

    // Restaurant Tables & Dining Sessions (Admin & Waiter)
    Route::middleware('permission:manage_tables,create_orders')->group(function () {
        Route::apiResource('restaurant-tables', RestaurantTableController::class);
        Route::apiResource('dining-sessions', DiningSessionController::class);
        Route::post('/dining-sessions/{id}/close', [DiningSessionController::class, 'close']);
    });

    // Menu Management (Write Operations)
    Route::apiResource('categories', CategoryController::class)
        ->except(['index', 'show'])
        ->middleware('permission:manage_categories');

    Route::apiResource('menu-items', MenuItemController::class)
        ->except(['index', 'show'])
        ->middleware('permission:manage_menu');

    // Order APIs
    Route::get('/orders', [OrderController::class, 'index'])->middleware('permission:view_orders');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->middleware('permission:view_orders');
    Route::post('/orders', [OrderController::class, 'store'])->middleware('permission:create_orders');
    Route::put('/orders/{order}', [OrderController::class, 'update'])->middleware('permission:update_orders');
    Route::patch('/orders/{order}', [OrderController::class, 'update'])->middleware('permission:update_orders');
    Route::patch('/orders/{id}/status', [OrderController::class, 'updateStatus'])
        ->middleware('permission:update_orders,manage_kitchen');
    Route::delete('/orders/{order}', [OrderController::class, 'destroy'])->middleware('permission:cancel_orders');

    // Payment APIs
    Route::middleware('permission:manage_payments')->group(function () {
        Route::get('/payments', [PaymentController::class, 'index']);
        Route::post('/payments', [PaymentController::class, 'store']);
        Route::get('/payments/{id}', [PaymentController::class, 'show']);
        Route::patch('/payments/{id}/status', [PaymentController::class, 'updateStatus']);
        Route::get('/orders/{orderId}/payment', [PaymentController::class, 'getByOrder']);
    });
});
