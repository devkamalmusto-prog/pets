<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Identity\Application\ChangeContact;
use Modules\Identity\Application\SendCode;
use Modules\Identity\Domain\Login;
use Modules\Identity\Http\Requests\ChangePasswordRequest;
use Modules\Identity\Http\Requests\ContactRequest;
use Modules\Identity\Http\Requests\UpdateProfileRequest;
use Modules\Identity\Http\Requests\VerifyRequest;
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

    /** The new email or number gets a code first. Nothing changes until it is typed back. */
    public function contact(ContactRequest $request, ChangeContact $change, SendCode $send): JsonResponse
    {
        $new = Login::parse($request->validated('login'));
        $change->ask($request->user(), $new);

        return ApiResponse::ok(message: __('identity::messages.contact_code_sent'), meta: $send->receipt($new));
    }

    public function confirmContact(VerifyRequest $request, ChangeContact $change): JsonResponse
    {
        $user = $request->user();
        $change->confirm($user, $request->validated('code'));

        return ApiResponse::ok(new AccountResource($user->load(AccountResource::RELATIONS)), __('identity::messages.contact_saved'));
    }

    public function removeContact(Request $request, ChangeContact $change, string $column): JsonResponse
    {
        $user = $request->user();
        $change->remove($user, $column);

        return ApiResponse::ok(new AccountResource($user->load(AccountResource::RELATIONS)), __('identity::messages.contact_removed'));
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
