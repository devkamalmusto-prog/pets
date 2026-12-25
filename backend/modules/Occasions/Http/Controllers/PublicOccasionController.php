<?php

declare(strict_types=1);

namespace Modules\Occasions\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Modules\Occasions\Domain\Occasion;
use Modules\Occasions\Domain\OccasionKind;
use Modules\Occasions\Http\Requests\OccasionFilterRequest;
use Modules\Occasions\Http\Resources\OccasionResource;
use Modules\Shared\Http\ApiResponse;

final class PublicOccasionController
{
    public function index(OccasionFilterRequest $request): JsonResponse
    {
        $page = Occasion::query()->where('is_public', true)->upcoming()
            ->inArea($request->validated())
            ->when(OccasionKind::tryFrom((string) $request->input('kind')), fn (Builder $q, OccasionKind $kind) => $q->where('kind', $kind))
            ->when($request->input('species_id'), fn (Builder $q, string $id) => $q->whereRelation('host', 'species_id', $id))
            ->when($request->term(), fn (Builder $q, string $term) => $q->where('title', 'ilike', '%'.addcslashes($term, '%_\\').'%'))
            ->with(OccasionResource::SUMMARY)->orderBy('starts_at')->orderBy('id')
            ->cursorPaginate($request->perPage());

        return ApiResponse::page($page, OccasionResource::class);
    }

    public function show(string $slug): JsonResponse
    {
        return ApiResponse::ok(new OccasionResource(Occasion::query()->where('slug', $slug)->where('is_public', true)->with(OccasionResource::FULL)->firstOrFail()));
    }
}
