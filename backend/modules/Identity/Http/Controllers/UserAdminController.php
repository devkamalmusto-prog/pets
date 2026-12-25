<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Modules\Identity\Domain\User;
use Modules\Identity\Domain\UserStatus;
use Modules\Identity\Http\Requests\UpdateUserAccessRequest;
use Modules\Identity\Http\Resources\AccountResource;
use Modules\Shared\Application\TrashBin;
use Modules\Shared\Domain\BusinessException;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

final class UserAdminController
{
    public function index(ListRequest $request): JsonResponse
    {
        $page = User::query()
            ->with(AccountResource::RELATIONS)
            ->when($request->trashed(), fn (Builder $q) => $q->onlyTrashed())
            ->when(UserStatus::tryFrom((string) $request->input('status')), fn (Builder $q, UserStatus $status) => $q->where('status', $status))
            ->when($request->term(), fn (Builder $q, string $term) => $q->whereAny(['name', 'email', 'phone'], 'ilike', '%'.addcslashes($term, '%_\\').'%'))
            ->orderByDesc('id')
            ->cursorPaginate($request->perPage());

        return ApiResponse::page($page, AccountResource::class);
    }

    public function show(string $id): JsonResponse
    {
        return ApiResponse::ok(new AccountResource(User::query()->with(AccountResource::RELATIONS)->findOrFail($id)));
    }

    public function update(UpdateUserAccessRequest $request, string $id): JsonResponse
    {
        $user = $this->other($id);
        $user->update($request->validated());

        if (! $user->isActive()) {
            $user->tokens()->delete();
        }

        return ApiResponse::ok(new AccountResource($user->load(AccountResource::RELATIONS)), __('shared::messages.updated'));
    }

    public function destroy(string $id): JsonResponse
    {
        $user = $this->other($id);
        $user->delete();
        $user->tokens()->delete();

        return ApiResponse::ok(message: __('shared::messages.deleted'));
    }

    public function restore(string $id, TrashBin $trash): JsonResponse
    {
        $user = $trash->restore(User::query(), $id);

        return ApiResponse::ok(new AccountResource($user->load(AccountResource::RELATIONS)), __('shared::messages.restored'));
    }

    /** Admins cannot lock themselves out. */
    private function other(string $id): User
    {
        if ($id === auth()->id()) {
            throw BusinessException::because('identity::errors.own_account', 409);
        }

        return User::query()->findOrFail($id);
    }
}
