<?php

use Illuminate\Support\Facades\Route;
use Modules\Community\Http\Controllers\FeedController;
use Modules\Community\Http\Controllers\PostController;
use Modules\Community\Http\Controllers\SocialController;

Route::prefix('public')->controller(FeedController::class)->group(function (): void {
    Route::get('feed', 'index');
    Route::get('posts/{id}', 'show')->whereUuid('id');
    Route::get('posts/{id}/comments', 'comments')->whereUuid('id');
    Route::get('groups', 'groups');
    Route::get('groups/{slug}', 'group');
    Route::get('people/{slug}', 'person');
});

Route::prefix('community')->middleware('auth:sanctum')->whereUuid('id')->group(function (): void {
    Route::get('following', [SocialController::class, 'following']);
    Route::post('follow', [SocialController::class, 'follow']);
    Route::post('groups/{id}/join', [SocialController::class, 'join']);
    Route::post('posts/{id}/react', [PostController::class, 'react']);
    Route::get('posts/mine', [PostController::class, 'mine']);

    Route::middleware(['can:community.write', 'account.verified'])->group(function (): void {
        Route::post('posts', [PostController::class, 'store']);
        Route::put('posts/{id}', [PostController::class, 'update']);
        Route::delete('posts/{id}', [PostController::class, 'destroy']);
        Route::post('posts/{id}/restore', [PostController::class, 'restore']);
        Route::delete('posts/{id}/purge', [PostController::class, 'purge']);
        Route::post('posts/{id}/comments', [PostController::class, 'comment'])->middleware('throttle:30,1');
        Route::delete('comments/{id}', [PostController::class, 'removeComment']);
        Route::post('groups', [SocialController::class, 'createGroup']);
        Route::post('reports', [SocialController::class, 'report'])->middleware('throttle:20,10');
    });
});

Route::prefix('admin/reports')->middleware(['auth:sanctum', 'can:community.moderate'])->whereUuid('id')->controller(SocialController::class)->group(function (): void {
    Route::get('/', 'reports');
    Route::post('{id}', 'handleReport');
});
