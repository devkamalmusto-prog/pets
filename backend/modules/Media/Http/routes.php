<?php

use Illuminate\Support\Facades\Route;
use Modules\Media\Http\Controllers\MediaController;

Route::get('public/media/{path}', [MediaController::class, 'show'])->where('path', '[a-z]+/\d{4}/\d{2}/[a-z0-9]{32}(-s)?\.webp');
Route::post('public/media', [MediaController::class, 'store'])->middleware('throttle:public-write');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('media', [MediaController::class, 'store']);
    Route::delete('media/{id}', [MediaController::class, 'destroy'])->whereUuid('id');
});
