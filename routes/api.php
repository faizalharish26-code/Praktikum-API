<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BlogController;
use App\Http\Controllers\Api\BukuController;
use Illuminate\Support\Facades\Route;

// Public Authentication Routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected Blog API Routes (Sanctum Authentication + Token Abilities + Policy Authorization)
Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [AuthController::class, 'profile']);

    Route::middleware('abilities:blogs:read')->group(function (): void {
        Route::get('/blogs', [BlogController::class, 'browse']);
        Route::get('/blog/{blog}', [BlogController::class, 'read']);
    });

    Route::middleware('abilities:blogs:create')->group(function (): void {
        Route::post('/blogs', [BlogController::class, 'add']);
    });

    Route::middleware('abilities:blogs:update')->group(function (): void {
        Route::put('/blog/{blog}', [BlogController::class, 'edit']);
    });

    Route::middleware('abilities:blogs:delete')->group(function (): void {
        Route::delete('/blog/{blog}', [BlogController::class, 'delete']);
    });
});

// Buku REST API Routes (CRUD + Validation)
Route::prefix('/buku')->group(function (): void {
    Route::get('/', [BukuController::class, 'index']);
    Route::get('/{id}', [BukuController::class, 'show']);
    Route::post('/', [BukuController::class, 'store']);
    Route::put('/{id}', [BukuController::class, 'update']);
    Route::delete('/{id}', [BukuController::class, 'destroy']);
});
