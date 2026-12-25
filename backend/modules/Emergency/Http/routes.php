<?php

use Illuminate\Support\Facades\Route;
use Modules\Emergency\Http\Controllers\AlertController;
use Modules\Emergency\Http\Controllers\PublicLostController;

Route::prefix('public/lost-pets')->whereUuid('id')->controller(PublicLostController::class)->group(function (): void {
    Route::get('/', 'index');
    Route::get('{id}', 'show');
    Route::post('{id}/sightings', 'sighting')->middleware('throttle:public-write');
});

Route::prefix('owner')->middleware(['auth:sanctum', 'can:pets.manage'])->whereUuid('id')->controller(AlertController::class)->group(function (): void {
    Route::get('pets/{id}/lost-alert', 'show');
    Route::post('pets/{id}/lost-alert', 'store');
    Route::post('lost-alerts/{id}/resolve', 'resolve');
});

Route::get('admin/alerts', [AlertController::class, 'monitor'])->middleware(['auth:sanctum', 'can:emergency.monitor']);
