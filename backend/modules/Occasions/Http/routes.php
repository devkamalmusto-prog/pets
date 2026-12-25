<?php

use Illuminate\Support\Facades\Route;
use Modules\Occasions\Http\Controllers\GuestController;
use Modules\Occasions\Http\Controllers\OccasionController;
use Modules\Occasions\Http\Controllers\PublicOccasionController;

Route::prefix('public/occasions')->controller(PublicOccasionController::class)->group(function (): void {
    Route::get('/', 'index');
    Route::get('{slug}', 'show');
});

Route::prefix('owner')->middleware(['auth:sanctum', 'can:pets.manage'])->whereUuid('id')->group(function (): void {
    Route::controller(OccasionController::class)->prefix('occasions')->group(function (): void {
        Route::get('/', 'index');
        Route::post('/', 'store')->middleware('account.verified');
        Route::get('{id}', 'show');
        Route::put('{id}', 'update');
        Route::post('{id}/cancel', 'cancel');
    });
    Route::controller(GuestController::class)->group(function (): void {
        Route::post('occasions/{id}/guests', 'invite')->middleware('account.verified');
        Route::post('occasions/{id}/join', 'join')->middleware('account.verified');
        Route::post('occasion-guests/{id}/respond', 'answer');
        Route::delete('occasion-guests/{id}', 'leave');
    });
});
