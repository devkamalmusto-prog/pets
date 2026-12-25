<?php

declare(strict_types=1);

namespace Modules\Emergency\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Modules\Emergency\Application\RecordSighting;
use Modules\Emergency\Domain\LostAlert;
use Modules\Emergency\Http\Requests\LostFilterRequest;
use Modules\Emergency\Http\Requests\SightingRequest;
use Modules\Emergency\Http\Resources\AlertResource;
use Modules\Pets\Application\PetCard;
use Modules\Shared\Domain\ValueObjects\GeoPoint;
use Modules\Shared\Http\ApiResponse;

final class PublicLostController
{
    public function index(LostFilterRequest $request): JsonResponse
    {
        $center = GeoPoint::fromArray($request->validated());

        $page = LostAlert::query()->active()->whereHas('pet')->with(AlertResource::RELATIONS)
            ->inArea($request->validated())
            ->when($center, fn (Builder $q, GeoPoint $c) => $q->withDistance($c)->within($c, (float) $request->input('km', 15)))
            ->when($request->input('species_id'), fn (Builder $q, string $id) => $q->whereRelation('pet', 'species_id', $id))
            ->when($request->term(), fn (Builder $q, string $term) => $q->whereRelation('pet', 'name', 'ilike', '%'.addcslashes($term, '%_\\').'%'))
            ->orderByDesc('id')->cursorPaginate($request->perPage());

        return ApiResponse::page($page, AlertResource::class);
    }

    public function show(string $id, PetCard $card): JsonResponse
    {
        $alert = LostAlert::query()->active()->whereHas('pet')->with(AlertResource::RELATIONS)->findOrFail($id);

        return ApiResponse::ok([...(new AlertResource($alert))->resolve(), 'card' => $card->public($alert->pet_id)]);
    }

    public function sighting(SightingRequest $request, string $id, RecordSighting $record): JsonResponse
    {
        $alert = LostAlert::query()->active()->with('pet.owner')->findOrFail($id);
        $record->handle($alert, [...$request->fields(), 'reporter_id' => $request->user('sanctum')?->getKey()], 'report');

        return ApiResponse::created(null, __('emergency::messages.thanks'));
    }
}
