<?php

use Illuminate\Support\Facades\Route;
use Modules\Messaging\Domain\Channel;
use Modules\Messaging\Http\Controllers\BroadcastController;
use Modules\Messaging\Http\Controllers\ChannelController;
use Modules\Messaging\Http\Controllers\DeviceController;
use Modules\Messaging\Http\Controllers\KindController;

Route::get('public/push', [DeviceController::class, 'config']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::put('me/device', [DeviceController::class, 'store']);
    Route::delete('me/device', [DeviceController::class, 'destroy']);
});

Route::prefix('admin')->middleware(['auth:sanctum', 'can:messaging.manage'])->group(function (): void {
    Route::get('messaging', [ChannelController::class, 'index']);
    Route::put('messaging/{channel}', [ChannelController::class, 'update'])->whereIn('channel', Channel::cases());
    Route::post('messaging/{channel}/test', [ChannelController::class, 'test'])->whereIn('channel', Channel::cases())->middleware('throttle:public-write');

    Route::get('notification-kinds', [KindController::class, 'index']);
    Route::put('notification-kinds', [KindController::class, 'update']);

    Route::get('broadcasts', [BroadcastController::class, 'index']);
    Route::get('broadcasts/audience', [BroadcastController::class, 'audience']);
    Route::post('broadcasts', [BroadcastController::class, 'store'])->middleware('throttle:public-write');
});
