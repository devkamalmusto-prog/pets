<?php

use Illuminate\Support\Facades\Route;
use Modules\Shared\Http\Controllers\AuditController;
use Modules\Shared\Http\Controllers\OptionsController;
use Modules\Shared\Http\Controllers\ReferenceController;

Route::get('public/options/{list}', OptionsController::class);

Route::prefix('admin')->middleware('auth:sanctum')->group(function (): void {
    Route::get('audit', AuditController::class)->middleware('can:audit.view');

    Route::controller(ReferenceController::class)->prefix('reference')->group(function (): void {
        Route::get('/', 'lists');
        Route::get('{list}', 'index');
        Route::post('{list}', 'store');
        Route::get('{list}/{id}', 'show')->whereUuid('id');
        Route::put('{list}/{id}', 'update')->whereUuid('id');
        Route::delete('{list}/{id}', 'destroy')->whereUuid('id');
        Route::post('{list}/{id}/restore', 'restore')->whereUuid('id');
        Route::delete('{list}/{id}/purge', 'purge')->whereUuid('id');
    });
});
