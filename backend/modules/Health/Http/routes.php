<?php

use Illuminate\Support\Facades\Route;
use Modules\Health\Http\Controllers\DoctorController;
use Modules\Health\Http\Controllers\RecordController;
use Modules\Health\Http\Controllers\ReminderController;
use Modules\Health\Http\Controllers\VetController;

Route::prefix('owner')->middleware(['auth:sanctum', 'can:pets.manage'])->whereUuid(['id', 'record', 'doctor'])->group(function (): void {
    Route::get('reminders', [ReminderController::class, 'index']);
    Route::get('pets/{id}/next-due', [ReminderController::class, 'forPet']);
    Route::post('pets/{id}/vet-pin', [ReminderController::class, 'pin'])->middleware('throttle:10,10');

    Route::controller(RecordController::class)->group(function (): void {
        Route::get('pets/{id}/records', 'index');
        Route::get('pets/{id}/weights', 'weights');
        Route::post('pets/{id}/records', 'store');
        Route::put('pets/{id}/records/{record}', 'update');
        Route::delete('pets/{id}/records/{record}', 'destroy');
        Route::post('pets/{id}/records/{record}/restore', 'restore');
    });

    Route::controller(DoctorController::class)->group(function (): void {
        Route::get('pets/{id}/doctors', 'index');
        Route::post('pets/{id}/doctors', 'store');
        Route::put('pets/{id}/doctors/{doctor}', 'update');
        Route::delete('pets/{id}/doctors/{doctor}', 'destroy');
    });
});

Route::prefix('vet')->middleware(['auth:sanctum', 'can:medical.sign'])->whereUuid('id')->controller(VetController::class)->group(function (): void {
    Route::get('dashboard', 'dashboard');
    Route::post('access-pet', 'open')->middleware('throttle:auth');
    Route::get('pets/{id}', 'pet');
    Route::get('pets/{id}/medical-records', 'records');
    Route::post('pets/{id}/medical-records', 'store');
    Route::post('pets/{id}/verify-age', 'verifyAge');
});
