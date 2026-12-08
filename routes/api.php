<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\RestaurantTableController;
use App\Http\Controllers\Api\DiningSessionController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\MenuItemController;


// ========================================
// AUTHENTICATION ROUTES
// ========================================

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {

    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::post('/logout', [AuthController::class, 'logout']);

});


// ========================================
// RESTAURANT TABLE ROUTES
// ========================================

Route::apiResource(
    'restaurant-tables',
    RestaurantTableController::class
);


// ========================================
// DINING SESSION ROUTES
// ========================================

Route::apiResource(
    'dining-sessions',
    DiningSessionController::class
);

Route::post(
    '/dining-sessions/{id}/close',
    [DiningSessionController::class, 'close']
);


// ========================================
// CATEGORY ROUTES
// ========================================

Route::apiResource(
    'categories',
    CategoryController::class
);


// ========================================
// MENU ITEM ROUTES
// ========================================

Route::apiResource(
    'menu-items',
    MenuItemController::class
);

