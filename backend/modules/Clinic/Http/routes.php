<?php

use Illuminate\Support\Facades\Route;
use Modules\Clinic\Http\Controllers\BillController;
use Modules\Clinic\Http\Controllers\BookingController;
use Modules\Clinic\Http\Controllers\DeskBookingController;
use Modules\Clinic\Http\Controllers\DeskController;
use Modules\Clinic\Http\Controllers\OfferController;
use Modules\Clinic\Http\Controllers\OwnerBillController;
use Modules\Clinic\Http\Controllers\PatientController;
use Modules\Clinic\Http\Controllers\PublicPracticeController;

Route::prefix('public/practices')->controller(PublicPracticeController::class)->group(function (): void {
    Route::get('{id}/times', 'times')->whereUuid('id');
    Route::get('{type}/{slug}', 'show')->whereIn('type', ['vets', 'organizations']);
});

Route::prefix('owner')->middleware(['auth:sanctum', 'can:pets.manage'])->whereUuid('id')->group(function (): void {
    Route::controller(BookingController::class)->prefix('bookings')->group(function (): void {
        Route::get('/', 'index');
        Route::post('/', 'store')->middleware('account.verified');
        Route::get('{id}', 'show');
        Route::put('{id}', 'move');
        Route::post('{id}/cancel', 'cancel');
        Route::put('{id}/rating', 'rate');
    });
    Route::get('bills', [OwnerBillController::class, 'index']);
    Route::get('bills/{id}', [OwnerBillController::class, 'show']);
});

// PracticeAccess decides which desk a person may use, and for what.
Route::prefix('desk')->middleware('auth:sanctum')->whereUuid(['practice', 'booking', 'offer', 'pet', 'bill'])->group(function (): void {
    Route::get('/', [DeskController::class, 'index']);
    Route::prefix('{practice}')->group(function (): void {
        Route::get('/', [DeskController::class, 'show']);
        Route::put('/', [DeskController::class, 'update']);
        Route::get('day', [DeskController::class, 'day']);
        Route::get('report', [DeskController::class, 'report']);
        Route::get('patients', [PatientController::class, 'index']);
        Route::get('patients/{pet}', [PatientController::class, 'show']);

        Route::controller(DeskBookingController::class)->prefix('bookings')->group(function (): void {
            Route::get('/', 'index');
            Route::post('/', 'store');
            Route::get('{booking}', 'show');
            Route::put('{booking}', 'move');
            Route::post('{booking}/step', 'step');
            Route::post('{booking}/file', 'openFile')->middleware('can:medical.sign');
        });
        Route::controller(OfferController::class)->prefix('offers')->group(function (): void {
            Route::get('/', 'index');
            Route::post('/', 'store');
            Route::get('{offer}', 'show');
            Route::put('{offer}', 'update');
            Route::delete('{offer}', 'destroy');
            Route::post('{offer}/restore', 'restore');
        });
        Route::controller(BillController::class)->prefix('bills')->group(function (): void {
            Route::get('/', 'index');
            Route::post('/', 'store');
            Route::get('{bill}', 'show');
            Route::put('{bill}', 'update');
            Route::post('{bill}/receipts', 'take');
            Route::post('{bill}/void', 'void');
        });
    });
});
