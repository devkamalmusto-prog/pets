<?php

use Illuminate\Support\Facades\Route;
use Modules\Hosting\Http\Controllers\HostController;
use Modules\Hosting\Http\Controllers\StayController;

Route::prefix('public')->group(function (): void {
    Route::get('hosts', [HostController::class, 'index']);
    Route::get('hosts/{slug}', [HostController::class, 'show']);
    Route::get('stay-calls', [StayController::class, 'calls']);
});

Route::prefix('hosting')->middleware(['auth:sanctum', 'can:pets.manage'])->whereUuid('id')->group(function (): void {
    Route::get('me', [HostController::class, 'mine']);
    Route::put('me', [HostController::class, 'save'])->middleware('account.verified');

    Route::controller(StayController::class)->prefix('stays')->group(function (): void {
        Route::get('/', 'index');
        Route::post('/', 'store')->middleware('account.verified');
        Route::get('{id}', 'show');
        Route::post('{id}/offers', 'offer')->middleware('account.verified');
        Route::post('{id}/answer', 'answer');
        Route::post('{id}/cancel', 'cancel');
        Route::post('{id}/return', 'giveBack');
        Route::put('{id}/rating', 'rate');
    });
});
