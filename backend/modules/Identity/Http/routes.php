<?php

use Illuminate\Support\Facades\Route;
use Modules\Identity\Http\Controllers\AccountController;
use Modules\Identity\Http\Controllers\AuthController;
use Modules\Identity\Http\Controllers\BlockController;
use Modules\Identity\Http\Controllers\NotificationController;
use Modules\Identity\Http\Controllers\UserAdminController;

Route::prefix('auth')->controller(AuthController::class)->group(function (): void {
    Route::middleware('throttle:auth')->group(function (): void {
        Route::post('register', 'register');
        Route::post('login', 'login');
        Route::post('forgot', 'forgot');
        Route::post('reset', 'reset');
    });

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('logout', 'logout');
        Route::post('logout-everywhere', 'logoutEverywhere');
        Route::post('verify', 'verify')->middleware('throttle:auth');
        Route::post('verify/resend', 'resend')->middleware('throttle:3,10');
    });
});

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('me', [AccountController::class, 'show']);
    Route::patch('me', [AccountController::class, 'update']);
    Route::patch('me/password', [AccountController::class, 'password'])->middleware('throttle:auth');
    Route::post('me/contact', [AccountController::class, 'contact'])->middleware('throttle:auth');
    Route::post('me/contact/confirm', [AccountController::class, 'confirmContact'])->middleware('throttle:auth');
    Route::delete('me/contact/{column}', [AccountController::class, 'removeContact'])->whereIn('column', ['email', 'phone']);
    Route::get('me/notifications', [NotificationController::class, 'index']);
    Route::post('me/notifications/read', [NotificationController::class, 'read']);
    Route::get('me/blocks', [BlockController::class, 'index']);
    Route::post('me/blocks', [BlockController::class, 'store']);
    Route::delete('me/blocks/{person}', [BlockController::class, 'destroy'])->whereUuid('person');

    Route::prefix('admin/users')->middleware('can:users.manage')->controller(UserAdminController::class)->group(function (): void {
        Route::get('/', 'index');
        Route::get('{id}', 'show')->whereUuid('id');
        Route::patch('{id}', 'update')->whereUuid('id');
        Route::delete('{id}', 'destroy')->whereUuid('id');
        Route::post('{id}/restore', 'restore')->whereUuid('id');
    });
});
