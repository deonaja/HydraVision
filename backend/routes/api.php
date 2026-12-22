<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\RecommendationController;
use Illuminate\Support\Facades\Route;

// Auth routes
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login',    [AuthController::class, 'login'])->middleware('throttle:60,1,login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout',          [AuthController::class, 'logout']);
        Route::get('/me',               [AuthController::class, 'me']);
        Route::put('/profile',          [AuthController::class, 'updateProfile']);
    });

    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:10,1,forgot-password');
    Route::post('/reset-password',  [AuthController::class, 'resetPassword'])->middleware('throttle:10,1,reset-password');
});

// Recommendations
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/recommendations', [RecommendationController::class, 'index']);

    Route::middleware('admin')->group(function () {
        Route::post('/recommendations',       [RecommendationController::class, 'store']);
        Route::put('/recommendations/{id}',   [RecommendationController::class, 'update']);
        Route::delete('/recommendations/{id}',[RecommendationController::class, 'destroy']);
    });
});

// Cek kulit tanpa login: hasil tidak disimpan, dibatasi 30 kali per menit per IP
Route::post('/classify/guest', [HistoryController::class, 'classifyGuest'])->middleware('throttle:30,1,guest-classify');

// History & Classification
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/classify',     [HistoryController::class, 'classify']);
    Route::get('/history',       [HistoryController::class, 'index']);
    Route::get('/history/{id}',  [HistoryController::class, 'show']);
    Route::delete('/history/{id}', [HistoryController::class, 'destroy']);
});

// Foto riwayat: dibuka lewat tautan sementara bertanda tangan
Route::get('/scans/{id}', [HistoryController::class, 'image'])->middleware('signed:relative')->name('scans.image');

// Admin
Route::prefix('admin')->middleware(['auth:sanctum', 'admin'])->group(function () {
    Route::get('/users',                       [AdminController::class, 'users']);
    Route::put('/users/{id}/status',           [AdminController::class, 'updateUserStatus']);
    Route::delete('/users/{id}',               [AdminController::class, 'deleteUser']);
    Route::get('/dashboard',                   [AdminController::class, 'dashboard']);
});
