<?php

declare(strict_types=1);

namespace Modules\Pets\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Pets\Application\ChangeStatus;
use Modules\Pets\Application\PetAccess;
use Modules\Pets\Application\PetCard;
use Modules\Pets\Application\RegisterPet;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\PetStatus;
use Modules\Pets\Http\Requests\ChangeStatusRequest;
use Modules\Pets\Http\Requests\PetFilterRequest;
use Modules\Pets\Http\Requests\PrivacyRequest;
use Modules\Pets\Http\Requests\SavePetRequest;
use Modules\Pets\Http\Resources\DeletedPetResource;
use Modules\Pets\Http\Resources\PetResource;
use Modules\Pets\Http\Resources\PetSummaryResource;
use Modules\Shared\Application\TrashBin;
use Modules\Shared\Http\ApiResponse;

final class PetController
{
    public function __construct(private readonly PetAccess $access) {}

    public function index(PetFilterRequest $request): JsonResponse
    {
        $query = $this->access->query($request->user())
            ->with([...Pet::SUMMARY, 'governorate', 'city'])
            ->when($request->input('organization_id'), fn (Builder $q, string $id) => $q->where('organization_id', $id))
            ->when($request->input('species_id'), fn (Builder $q, string $id) => $q->where('species_id', $id))
            ->when(PetStatus::tryFrom((string) $request->input('status')), fn (Builder $q, PetStatus $status) => $q->where('status', $status))
            ->when($request->term(), fn (Builder $q, string $term) => $q->whereAny(['name', 'microchip_number'], 'ilike', '%'.addcslashes($term, '%_\\').'%'))
            ->orderByDesc('id');

        if (! $request->trashed()) {
            return ApiResponse::page($query->cursorPaginate($request->perPage()), PetSummaryResource::class);
        }

        foreach ((new Pet)->dependents() as $relation) {
            $query->withCount([$relation.' as '.$relation.'_links' => fn (Builder $q) => $q->withoutGlobalScope(SoftDeletingScope::class)]);
        }

        return ApiResponse::page($query->onlyTrashed()->cursorPaginate($request->perPage()), DeletedPetResource::class);
    }

    public function store(SavePetRequest $request, RegisterPet $register): JsonResponse
    {
        if ($request->validated('organization_id') === null) {
            $this->access->ensureRoom($request->user());
        }
        $pet = $register->handle($request->user(), $request->fields());

        return ApiResponse::created($this->resource($pet), __('pets::messages.registered', ['name' => $pet->name]));
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return ApiResponse::ok($this->resource($this->access->managed($request->user(), $id)));
    }

    public function update(SavePetRequest $request, string $id): JsonResponse
    {
        $pet = $this->access->managed($request->user(), $id);
        $pet->update($request->fields());

        return ApiResponse::ok($this->resource($pet), __('shared::messages.updated'));
    }

    public function status(ChangeStatusRequest $request, string $id, ChangeStatus $change): JsonResponse
    {
        $pet = $change->handle($this->access->managed($request->user(), $id), PetStatus::from($request->validated('status')));

        return ApiResponse::ok($this->resource($pet), __('pets::messages.status.'.$pet->status->value, ['name' => $pet->name]));
    }

    public function privacy(PrivacyRequest $request, string $id): JsonResponse
    {
        $pet = $this->access->managed($request->user(), $id, ['qr']);
        $pet->qr->update(['privacy' => [...$pet->qr->privacy, ...$request->validated()]]);
        PetCard::forget($pet->id);

        return ApiResponse::ok($this->resource($pet), __('shared::messages.updated'));
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->access->managed($request->user(), $id)->delete();

        return ApiResponse::ok(message: __('shared::messages.deleted'));
    }

    public function restore(Request $request, string $id, TrashBin $trash): JsonResponse
    {
        if ($this->access->query($request->user())->onlyTrashed()->findOrFail($id)->organization_id === null) {
            $this->access->ensureRoom($request->user());
        }

        return ApiResponse::ok($this->resource($trash->restore($this->access->query($request->user()), $id)), __('shared::messages.restored'));
    }

    public function purge(Request $request, string $id, TrashBin $trash): JsonResponse
    {
        $trash->purge($this->access->query($request->user()), $id);

        return ApiResponse::ok(message: __('shared::messages.purged'));
    }

    private function resource(Pet $pet): PetResource
    {
        return new PetResource($pet->load(PetResource::RELATIONS));
    }
}
