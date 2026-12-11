<?php

use App\Http\Controllers\Api\AdminAuthController;
use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\CommentController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('portal');
});

Route::prefix('api')->middleware('throttle:api')->group(function () {
    // Publik
    Route::get('/articles', [ArticleController::class, 'index']);
    Route::post('/articles/{article}/comments', [CommentController::class, 'store'])
        ->middleware('throttle:public-comments');

    // Autentikasi Admin
    Route::get('/admin/me', [AdminAuthController::class, 'me']);
    Route::post('/admin/login', [AdminAuthController::class, 'login'])
        ->middleware('throttle:admin-login');
    Route::post('/admin/logout', [AdminAuthController::class, 'logout']);

    // Khusus Admin Terautentikasi
    Route::middleware('auth')->group(function () {
        Route::post('/articles', [ArticleController::class, 'store']);
        Route::post('/articles/{article}', [ArticleController::class, 'update']);
        Route::patch('/articles/{article}/status', [ArticleController::class, 'updateStatus']);
        Route::delete('/articles/{article}', [ArticleController::class, 'destroy']);
        Route::delete('/comments/{comment}', [CommentController::class, 'destroy']);
    });
});