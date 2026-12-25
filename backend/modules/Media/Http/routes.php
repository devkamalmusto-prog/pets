<?php

use Illuminate\Support\Facades\Route;
use Modules\Media\Http\Controllers\MediaController;

Route::post('public/media', [MediaController::class, 'store'])->middleware('throttle:public-write');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('media', [MediaController::class, 'store']);
    Route::delete('media/{id}', [MediaController::class, 'destroy'])->whereUuid('id');
});
