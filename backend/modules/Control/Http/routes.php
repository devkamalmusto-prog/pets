<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Control\Http\Controllers\CacheController;
use Modules\Control\Http\Controllers\ReleaseController;
use Modules\Control\Http\Controllers\SettingsController;
use Modules\Control\Http\Controllers\SetupController;
use Modules\Control\Http\Controllers\WordController;

Route::get('public/setup', SetupController::class);

Route::prefix('admin')->middleware(['auth:sanctum', 'can:platform.manage'])->group(function (): void {
    Route::controller(SettingsController::class)->prefix('settings')->group(function (): void {
        Route::get('/', 'index');
        Route::get('{group}', 'show');
        Route::put('{group}', 'update');
        Route::delete('{group}', 'reset');
    });
    Route::get('words', [WordController::class, 'index']);
    Route::put('words', [WordController::class, 'update']);
    Route::get('caches', [CacheController::class, 'index']);
    Route::post('caches/clear', [CacheController::class, 'clear']);

    Route::controller(ReleaseController::class)->prefix('releases')->group(function (): void {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('{id}', 'show')->whereUuid('id');
        Route::put('{id}', 'update')->whereUuid('id');
        Route::delete('{id}', 'destroy')->whereUuid('id');
        Route::post('{id}/restore', 'restore')->whereUuid('id');
        Route::delete('{id}/purge', 'purge')->whereUuid('id');
    });
});
