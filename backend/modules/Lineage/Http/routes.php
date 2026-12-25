<?php

use Illuminate\Support\Facades\Route;
use Modules\Lineage\Http\Controllers\LineageController;

Route::prefix('owner')->middleware(['auth:sanctum', 'can:pets.manage'])->whereUuid('id')->controller(LineageController::class)->group(function (): void {
    Route::get('pets/{id}/pedigree', 'tree');
    Route::post('pets/{id}/parents', 'link')->middleware('account.verified');
    Route::delete('pets/{id}/parents/{role}', 'unlink');
    Route::post('pets/{id}/litters', 'litter')->middleware('account.verified');
    Route::get('pedigree-verifications', 'claims');
    Route::post('pedigree-verifications/{id}/respond', 'answer');
});
