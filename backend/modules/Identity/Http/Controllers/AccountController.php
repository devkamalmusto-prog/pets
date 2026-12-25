<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Identity\Http\Requests\ChangePasswordRequest;
use Modules\Identity\Http\Requests\UpdateProfileRequest;
use Modules\Identity\Http\Resources\AccountResource;
use Modules\Shared\Http\ApiResponse;

final class AccountController
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load(AccountResource::RELATIONS);

        return ApiResponse::ok(new AccountResource($user), meta: ['unread' => $user->unreadNotifications()->count()]);
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update($request->fields());

        return ApiResponse::ok(new AccountResource($user->load(AccountResource::RELATIONS)), __('shared::messages.updated'));
    }

    /** Signs out every other device. */
    public function password(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update(['password' => $request->validated('password')]);
        $user->tokens()->whereKeyNot($user->currentAccessToken()->getKey())->delete();

        return ApiResponse::ok(message: __('identity::messages.password_changed'));
    }
}
