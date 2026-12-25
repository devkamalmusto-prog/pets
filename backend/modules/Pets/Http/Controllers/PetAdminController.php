<?php

declare(strict_types=1);

namespace Modules\Pets\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\PetStatus;
use Modules\Pets\Http\Resources\ManagedPetResource;
use Modules\Shared\Application\TrashBin;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

/** Every pet of the platform, for the team. A deleted one can always come back from here. */
final class PetAdminController
{
    public function index(ListRequest $request): JsonResponse
    {
        $page = Pet::query()
            ->with(ManagedPetResource::RELATIONS)
            ->when($request->trashed(), fn (Builder $q) => $q->onlyTrashed())
            ->when(PetStatus::tryFrom((string) $request->input('status')), fn (Builder $q, PetStatus $status) => $q->where('status', $status))
            ->when($request->term(), function (Builder $q, string $term): void {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn (Builder $any) => $any->whereAny(['name', 'microchip_number'], 'ilike', $like)
                    ->orWhereHas('qr', fn (Builder $qr) => $qr->where('code', mb_strtoupper($term)))
                    ->orWhereHas('owner', fn (Builder $owner) => $owner->where('name', 'ilike', $like)));
            })
            ->orderByDesc('id')
            ->cursorPaginate($request->perPage());

        return ApiResponse::page($page, ManagedPetResource::class);
    }

    public function destroy(string $id): JsonResponse
    {
        Pet::query()->findOrFail($id)->delete();

        return ApiResponse::ok(message: __('shared::messages.deleted'));
    }

    public function restore(string $id, TrashBin $trash): JsonResponse
    {
        $trash->restore(Pet::query(), $id);

        return ApiResponse::ok(message: __('shared::messages.restored'));
    }
}
