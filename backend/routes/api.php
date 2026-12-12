<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\IdempotencyRequestController;
use App\Http\Controllers\Api\IngredientController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', fn (Request $request) => $request->user());
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/idempotency-requests/{requestId}', [IdempotencyRequestController::class, 'show']);
    Route::apiResource('ingredients', IngredientController::class);
});
