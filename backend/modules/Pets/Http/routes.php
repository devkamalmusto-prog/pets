<?php

use Illuminate\Support\Facades\Route;
use Modules\Pets\Http\Controllers\AdoptionController;
use Modules\Pets\Http\Controllers\CareStayController;
use Modules\Pets\Http\Controllers\PetAdminController;
use Modules\Pets\Http\Controllers\PetController;
use Modules\Pets\Http\Controllers\PublicPetController;
use Modules\Pets\Http\Controllers\TransferController;

Route::prefix('public')->controller(PublicPetController::class)->group(function (): void {
    Route::get('pets', 'index');
    Route::get('pets/{slug}', 'show');
    Route::get('care/{token}', 'care')->middleware('throttle:scan');
    Route::get('qr/{code}', 'scan')->middleware('throttle:scan');
    Route::post('qr/{code}/gps-ping', 'ping')->middleware('throttle:public-write');
});

Route::prefix('owner')->middleware(['auth:sanctum', 'can:pets.manage'])->whereUuid(['id', 'stay'])->group(function (): void {
    Route::controller(PetController::class)->prefix('pets')->group(function (): void {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('{id}', 'show');
        Route::patch('{id}', 'update');
        Route::delete('{id}', 'destroy');
        Route::patch('{id}/status', 'status');
        Route::patch('{id}/privacy', 'privacy');
        Route::post('{id}/restore', 'restore');
        Route::delete('{id}/purge', 'purge');
    });

    Route::get('pets/{id}/care', [CareStayController::class, 'index']);
    Route::post('pets/{id}/care', [CareStayController::class, 'store']);
    Route::post('pets/{id}/care/{stay}/close', [CareStayController::class, 'close']);

    Route::get('transfers', [TransferController::class, 'index']);
    Route::get('adoption-requests', [AdoptionController::class, 'index']);
    Route::get('adoption-requests/{id}', [AdoptionController::class, 'show']);

    Route::middleware('account.verified')->group(function (): void {
        Route::post('pets/{id}/transfer', [TransferController::class, 'store']);
        Route::post('transfers/{id}/accept', [TransferController::class, 'accept']);
        Route::post('transfers/{id}/decline', [TransferController::class, 'decline']);
        Route::post('transfers/{id}/cancel', [TransferController::class, 'cancel']);
        Route::post('adopt/{slug}', [AdoptionController::class, 'store']);
        Route::post('adoption-requests/{id}/accept', [AdoptionController::class, 'accept']);
        Route::post('adoption-requests/{id}/decline', [AdoptionController::class, 'decline']);
    });
});

Route::prefix('admin/pets')->middleware(['auth:sanctum', 'can:users.manage'])->whereUuid('id')->controller(PetAdminController::class)->group(function (): void {
    Route::get('/', 'index');
    Route::delete('{id}', 'destroy');
    Route::post('{id}/restore', 'restore');
});
