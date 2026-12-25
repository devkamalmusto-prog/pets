<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;
use Modules\Chat\Http\Controllers\BlockController;
use Modules\Chat\Http\Controllers\ChatController;
use Modules\Chat\Http\Controllers\StickerController;

Route::get('public/stickers', StickerController::class);

Route::middleware('auth:sanctum')->group(function (): void {
    // A page proves here that it may listen to its own person's channel.
    Route::post('live/auth', static fn (Request $request) => Broadcast::auth($request));

    Route::prefix('chat')->middleware('can:community.write')->whereUuid(['id', 'message', 'person'])->group(function (): void {
        Route::get('blocks', [BlockController::class, 'index']);
        Route::post('blocks', [BlockController::class, 'store']);
        Route::delete('blocks/{person}', [BlockController::class, 'destroy']);

        Route::controller(ChatController::class)->group(function (): void {
            Route::get('/', 'index');
            Route::post('/', 'open')->middleware('throttle:chat');
            Route::get('unread', 'unread');
            Route::delete('messages/{message}', 'takeBack');
            Route::get('{id}', 'show');
            Route::put('{id}', 'mute');
            Route::delete('{id}', 'hide');
            Route::get('{id}/messages', 'messages');
            Route::post('{id}/messages', 'send')->middleware('throttle:chat');
            Route::post('{id}/read', 'read');
            Route::post('{id}/typing', 'typing');
        });
    });
});
