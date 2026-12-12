<?php

use App\Http\Controllers\Api\AdminAuthController;
use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\GalleryPhotoController;
use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\BackupController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\PublicPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicPageController::class, 'home']);
Route::get('/berita/{slug}', [PublicPageController::class, 'article']);
Route::get('/sitemap.xml', [PublicPageController::class, 'sitemap']);
Route::get('/rss.xml', [PublicPageController::class, 'feed']);
Route::get('/robots.txt', [PublicPageController::class, 'robots']);

Route::prefix('api')->middleware('throttle:api')->group(function () {
    // Publik
    Route::get('/articles', [ArticleController::class, 'index']);
    Route::get('/articles/search', [ArticleController::class, 'search']);
    Route::get('/articles/{article:slug}', [ArticleController::class, 'show']);
    Route::post('/articles/{article}/comments', [CommentController::class, 'store'])
        ->middleware('throttle:public-comments');

    Route::get('/gallery', [GalleryPhotoController::class, 'index']);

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
        Route::post('/gallery', [GalleryPhotoController::class, 'store']);
        Route::delete('/gallery/{galleryPhoto}', [GalleryPhotoController::class, 'destroy']);
        Route::put('/admin/password', [UserController::class, 'updatePassword']);

        // Khusus Admin (bukan Editor)
        Route::middleware('can:manage-users')->prefix('admin')->group(function () {
            Route::get('/users', [UserController::class, 'index']);
            Route::post('/users', [UserController::class, 'store']);
            Route::put('/users/{user}', [UserController::class, 'update']);
            Route::delete('/users/{user}', [UserController::class, 'destroy']);
            Route::get('/activity-logs', [ActivityLogController::class, 'index']);
            Route::get('/backup', [BackupController::class, 'download'])->middleware('throttle:backup');
        });
    });
});