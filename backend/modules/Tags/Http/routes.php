<?php

use Illuminate\Support\Facades\Route;
use Modules\Tags\Http\Controllers\DesignController;
use Modules\Tags\Http\Controllers\OrderAdminController;
use Modules\Tags\Http\Controllers\OrderController;

Route::get('public/print-products', [OrderController::class, 'products']);

Route::prefix('owner')->middleware(['auth:sanctum', 'can:pets.manage'])->whereUuid(['id', 'design'])->group(function (): void {
    Route::controller(DesignController::class)->prefix('pets/{id}/designs')->group(function (): void {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::put('{design}', 'update');
        Route::delete('{design}', 'destroy');
        Route::post('{design}/main', 'main');
    });
    Route::get('print-orders', [OrderController::class, 'index']);
    Route::post('print-orders', [OrderController::class, 'store'])->middleware('account.verified');
});

Route::prefix('admin/print-orders')->middleware(['auth:sanctum', 'can:billing.manage'])->whereUuid('id')->controller(OrderAdminController::class)->group(function (): void {
    Route::get('/', 'index');
    Route::get('{id}', 'show');
    Route::post('{id}', 'advance');
});
