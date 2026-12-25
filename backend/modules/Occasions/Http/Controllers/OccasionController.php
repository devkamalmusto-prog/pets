<?php

declare(strict_types=1);

namespace Modules\Occasions\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Occasions\Application\PlanOccasion;
use Modules\Occasions\Domain\Occasion;
use Modules\Occasions\Domain\OccasionKind;
use Modules\Occasions\Http\Requests\OccasionFilterRequest;
use Modules\Occasions\Http\Requests\SaveOccasionRequest;
use Modules\Occasions\Http\Resources\OccasionResource;
use Modules\Pets\Application\PetAccess;
use Modules\Shared\Http\ApiResponse;

final class OccasionController
{
    public function __construct(private readonly PetAccess $access, private readonly PlanOccasion $plan) {}

    public function index(OccasionFilterRequest $request): JsonResponse
    {
        $past = $request->input('status') === 'past';
        $page = Occasion::query()->about($request->user())
            ->when($past, fn (Builder $q) => $q->where(fn (Builder $either) => $either->where('starts_at', '<', now())->orWhereNotNull('cancelled_at')), fn (Builder $q) => $q->upcoming())
            ->when(OccasionKind::tryFrom((string) $request->input('kind')), fn (Builder $q, OccasionKind $kind) => $q->where('kind', $kind))
            ->when($request->input('pet_id'), fn (Builder $q, string $id) => $q->where(fn (Builder $either) => $either
                ->where('host_pet_id', $id)->orWhereHas('guests', fn (Builder $guest) => $guest->where('pet_id', $id))))
            ->with(OccasionResource::SUMMARY)
            ->orderBy('starts_at', $past ? 'desc' : 'asc')->orderBy('id')
            ->cursorPaginate($request->perPage());

        return ApiResponse::page($page, OccasionResource::class);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return ApiResponse::ok($this->resource($request, Occasion::query()->visibleTo($request->user())->findOrFail($id)));
    }

    public function store(SaveOccasionRequest $request): JsonResponse
    {
        $host = $this->access->writable($request->user(), $request->validated('host_pet_id'));

        return ApiResponse::created($this->resource($request, $this->plan->create($request->user(), $host, $request->fields())), __('occasions::messages.created'));
    }

    public function update(SaveOccasionRequest $request, string $id): JsonResponse
    {
        return ApiResponse::ok($this->resource($request, $this->plan->change($this->hosted($request, $id), $request->fields())), __('shared::messages.updated'));
    }

    public function cancel(Request $request, string $id): JsonResponse
    {
        $this->plan->cancel($this->hosted($request, $id));

        return ApiResponse::ok(message: __('occasions::messages.cancelled'));
    }

    private function hosted(Request $request, string $id): Occasion
    {
        return Occasion::query()->whereHas('host', fn (Builder $pet) => $pet->managedBy($request->user()))->with('host')->findOrFail($id);
    }

    private function resource(Request $request, Occasion $occasion): OccasionResource
    {
        return OccasionResource::forMember($occasion->load(OccasionResource::FULL), $request->user());
    }
}
