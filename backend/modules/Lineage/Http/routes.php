<?php

use Illuminate\Support\Facades\Route;
use Modules\Lineage\Http\Controllers\LineageController;
use Modules\Lineage\Http\Controllers\RelativeController;

Route::prefix('owner')->middleware(['auth:sanctum', 'can:pets.manage'])->whereUuid('id')->controller(LineageController::class)->group(function (): void {
    Route::get('pets/{id}/pedigree', 'tree');
    Route::post('pets/{id}/parents', 'link')->middleware('account.verified');
    Route::delete('pets/{id}/parents/{role}', 'unlink');
    Route::post('pets/{id}/litters', 'litter')->middleware('account.verified');
    Route::get('pedigree-verifications', 'claims');
    Route::post('pedigree-verifications/{id}/respond', 'answer');
});

Route::prefix('owner/pets/{id}/relatives')->middleware(['auth:sanctum', 'can:pets.manage'])->whereUuid(['id', 'relative'])->controller(RelativeController::class)->group(function (): void {
    Route::post('/', 'store');
    Route::get('{relative}', 'show');
    Route::put('{relative}', 'update');
    Route::delete('{relative}', 'destroy');
});
