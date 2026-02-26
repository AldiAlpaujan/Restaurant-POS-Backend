<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\FoodItemController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderItemController;
use App\Http\Controllers\TableController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/login', [AuthController::class, 'login']);
Route::get('/tables', [TableController::class, 'index']);

// Protected routes
Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [AuthController::class, 'profile']);

    Route::put('/tables/{table}/status', [TableController::class, 'updateStatus']);

    Route::get('/food-items', [FoodItemController::class, 'getAll']);
    Route::post('/food-items', [FoodItemController::class, 'create']);
    Route::get('/food-items/categories', [FoodItemController::class, 'getCategories']);
    Route::get('/food-items/{foodItem}', [FoodItemController::class, 'getDetail']);
    Route::put('/food-items/{foodItem}', [FoodItemController::class, 'update']);
    Route::delete('/food-items/{foodItem}', [FoodItemController::class, 'delete']);


    Route::get('/orders', [OrderController::class, 'getAll']);
    Route::post('/orders', [OrderController::class, 'create']);
    Route::get('/orders/{order}', [OrderController::class, 'getDetail']);
    Route::delete('/orders/{order}', [OrderController::class, 'delete']);
    Route::get('/orders/{table}/get-detail-from-table', [OrderController::class, 'getDetailFromTable']);
    Route::put('/orders/{order}/close', [OrderController::class, 'close']);
    Route::get('/orders/{order}/receipt', [OrderController::class, 'receipt']);

    Route::post('/orders/{order}/items', [OrderItemController::class, 'create']);
});
