<?php

use Illuminate\Support\Facades\Route;
use Modules\Billing\Http\Controllers\PaymentAdminController;
use Modules\Billing\Http\Controllers\RateController;
use Modules\Billing\Http\Controllers\SubscriptionController;

Route::get('public/plans', [SubscriptionController::class, 'plans']);

Route::prefix('owner')->middleware(['auth:sanctum', 'can:pets.manage'])->whereUuid('id')->controller(SubscriptionController::class)->group(function (): void {
    Route::get('subscription', 'show');
    Route::get('payments', 'payments');
    Route::post('payments/{id}/cancel', 'cancel');
    Route::post('subscriptions', 'store')->middleware('account.verified');
});

Route::prefix('admin')->middleware(['auth:sanctum', 'can:billing.manage'])->whereUuid('id')->group(function (): void {
    Route::get('rates', [RateController::class, 'index']);
    Route::post('rates', [RateController::class, 'store']);
    Route::get('payments', [PaymentAdminController::class, 'index']);
    Route::get('payments/{id}', [PaymentAdminController::class, 'show']);
    Route::post('payments/{id}', [PaymentAdminController::class, 'decide']);
});
