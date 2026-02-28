<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\FAQController;
use App\Http\Controllers\Admin\ChatLogController;
use App\Http\Controllers\Admin\KnowledgeBaseController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

// Public FAQ routes
Route::get('/faqs', [FAQController::class, 'index']);
Route::get('/faqs/categories', [FAQController::class, 'categories']);

// Public chat route (with rate limiting)
Route::middleware('throttle:60,1')->group(function () {
    Route::post('/chat', [ChatController::class, 'chat']);
});

// Protected routes
Route::middleware('auth:api')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    
    // Admin routes
    Route::middleware('admin')->prefix('admin')->group(function () {
        // Knowledge Base Management
        Route::apiResource('faqs', KnowledgeBaseController::class);
        
        // Chat Logs
        Route::get('/chat-logs', [ChatLogController::class, 'index']);
        Route::get('/chat-logs/stats', [ChatLogController::class, 'stats']);
    });
});
