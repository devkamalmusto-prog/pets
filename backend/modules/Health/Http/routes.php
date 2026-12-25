<?php

use Illuminate\Support\Facades\Route;
use Modules\Health\Http\Controllers\AgendaController;
use Modules\Health\Http\Controllers\AppointmentController;
use Modules\Health\Http\Controllers\DoctorController;
use Modules\Health\Http\Controllers\MedicineController;
use Modules\Health\Http\Controllers\PrescriptionController;
use Modules\Health\Http\Controllers\RecordController;
use Modules\Health\Http\Controllers\ReminderController;
use Modules\Health\Http\Controllers\VetController;

Route::get('public/prescriptions/{code}', PrescriptionController::class)->where('code', '[a-z0-9]{20}')->middleware('throttle:scan');

Route::prefix('owner')->middleware(['auth:sanctum', 'can:pets.manage'])->whereUuid(['id', 'record', 'doctor'])->group(function (): void {
    Route::get('agenda', AgendaController::class);
    Route::get('reminders', [ReminderController::class, 'index']);
    Route::get('pets/{id}/next-due', [ReminderController::class, 'forPet']);
    Route::post('pets/{id}/vet-pin', [ReminderController::class, 'pin'])->middleware('throttle:10,10');

    Route::controller(RecordController::class)->group(function (): void {
        Route::get('pets/{id}/records', 'index');
        Route::get('pets/{id}/records/{record}', 'show');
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

Route::prefix('vet')->middleware(['auth:sanctum', 'can:medical.sign'])->whereUuid(['id', 'record'])->controller(VetController::class)->group(function (): void {
    Route::get('dashboard', 'dashboard');
    Route::post('access-pet', 'open')->middleware('throttle:auth');
    Route::get('pets/{id}', 'pet');
    Route::get('pets/{id}/medical-records', 'records');
    Route::get('pets/{id}/medical-records/{record}', 'record');
    Route::post('pets/{id}/medical-records', 'store');
    Route::post('pets/{id}/verify-age', 'verifyAge');
});

// The same schedule for both sides: CareDesk checks which door was used.
foreach (['owner' => 'pets.manage', 'vet' => 'medical.sign'] as $area => $permission) {
    Route::prefix("{$area}/pets/{id}")->middleware(['auth:sanctum', "can:{$permission}"])->whereUuid(['id', 'appointment', 'medicine'])->group(function (): void {
        Route::controller(AppointmentController::class)->prefix('appointments')->group(function (): void {
            Route::get('/', 'index');
            Route::post('/', 'store');
            Route::get('{appointment}', 'show');
            Route::put('{appointment}', 'update');
            Route::post('{appointment}/close', 'close');
        });
        Route::controller(MedicineController::class)->prefix('medicines')->group(function (): void {
            Route::get('/', 'index');
            Route::post('/', 'store');
            Route::get('{medicine}', 'show');
            Route::put('{medicine}', 'update');
            Route::post('{medicine}/stop', 'stop');
            Route::post('{medicine}/doses', 'give');
            Route::delete('{medicine}/doses', 'takeBack');
        });
    });
}
