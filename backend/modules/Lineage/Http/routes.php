<?php

use Illuminate\Support\Facades\Route;
use Modules\Lineage\Http\Controllers\LineageController;
use Modules\Lineage\Http\Controllers\MatingController;
use Modules\Lineage\Http\Controllers\RelativeController;

Route::prefix('owner')->middleware(['auth:sanctum', 'can:pets.manage'])->whereUuid('id')->controller(LineageController::class)->group(function (): void {
    Route::get('pets/{id}/pedigree', 'tree');
    Route::post('pets/{id}/parents', 'link')->middleware('account.verified');
    Route::delete('pets/{id}/parents/{role}', 'unlink');
    Route::post('pets/{id}/children', 'child')->middleware('account.verified');
    Route::delete('pets/{id}/children/{child}', 'disown')->whereUuid('child');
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

Route::prefix('owner')->middleware(['auth:sanctum', 'can:pets.manage'])->whereUuid(['id', 'mating'])->controller(MatingController::class)->group(function (): void {
    Route::get('matings', 'index');
    Route::post('pets/{id}/matings', 'store')->middleware('account.verified');
    Route::get('matings/{mating}', 'show');
    Route::put('matings/{mating}', 'update');
    Route::post('matings/{mating}/respond', 'answer');
    Route::delete('matings/{mating}', 'destroy');
});
