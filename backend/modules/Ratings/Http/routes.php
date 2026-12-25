<?php

use Illuminate\Support\Facades\Route;
use Modules\Ratings\Http\Controllers\RatingController;

Route::controller(RatingController::class)->group(function (): void {
    Route::get('public/ratings/{type}/{id}', 'of')->whereIn('type', ['vet', 'organization', 'host'])->whereUuid('id');
    Route::post('ratings/{id}/reply', 'reply')->middleware('auth:sanctum')->whereUuid('id');

    Route::prefix('admin/ratings')->middleware(['auth:sanctum', 'can:admin.view', 'can:community.moderate'])->whereUuid('id')->group(function (): void {
        Route::get('/', 'all');
        Route::delete('{id}', 'destroy');
        Route::post('{id}/restore', 'restore');
    });
});
