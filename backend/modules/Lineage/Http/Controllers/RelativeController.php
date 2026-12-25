<?php

declare(strict_types=1);

namespace Modules\Lineage\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Lineage\Domain\WrittenRelative;
use Modules\Lineage\Http\Requests\SaveRelativeRequest;
use Modules\Lineage\Http\Resources\RelativeResource;
use Modules\Pets\Application\PetAccess;
use Modules\Pets\Application\PetCard;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Application\Settings\Settings;
use Modules\Shared\Domain\BusinessException;
use Modules\Shared\Http\ApiResponse;

/** Relatives that never had a card. The owner writes them down, with a photo if one exists. */
final class RelativeController
{
    public function __construct(private readonly PetAccess $access, private readonly Settings $settings) {}

    public function show(Request $request, string $id, string $relative): JsonResponse
    {
        return ApiResponse::ok($this->resource($this->find($this->access->managed($request->user(), $id), $relative)));
    }

    public function store(SaveRelativeRequest $request, string $id): JsonResponse
    {
        $pet = $this->access->writable($request->user(), $id);
        if (WrittenRelative::query()->where('pet_id', $pet->id)->count() >= $this->settings->int('family.written_per_pet')) {
            throw BusinessException::because('lineage::errors.too_many', 409);
        }
        $relative = WrittenRelative::query()->create([...$request->fields(), 'pet_id' => $pet->id])->refresh();
        PetCard::forget($pet->id);

        return ApiResponse::created($this->resource($relative), __('lineage::messages.written'));
    }

    public function update(SaveRelativeRequest $request, string $id, string $relative): JsonResponse
    {
        $pet = $this->access->writable($request->user(), $id);
        $written = $this->find($pet, $relative);
        $written->update($request->fields());
        PetCard::forget($pet->id);

        return ApiResponse::ok($this->resource($written), __('shared::messages.updated'));
    }

    public function destroy(Request $request, string $id, string $relative): JsonResponse
    {
        $pet = $this->access->managed($request->user(), $id);
        $this->find($pet, $relative)->delete();
        PetCard::forget($pet->id);

        return ApiResponse::ok(message: __('shared::messages.deleted'));
    }

    private function find(Pet $pet, string $id): WrittenRelative
    {
        return WrittenRelative::query()->where('pet_id', $pet->id)->findOrFail($id);
    }

    private function resource(WrittenRelative $relative): RelativeResource
    {
        return new RelativeResource($relative->load(['breed', 'photo']));
    }
}
