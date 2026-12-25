<?php

declare(strict_types=1);

namespace Modules\Health\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Health\Application\SaveRecord;
use Modules\Health\Domain\CareChanged;
use Modules\Health\Domain\MedicalRecord;
use Modules\Health\Http\Requests\RecordFilterRequest;
use Modules\Health\Http\Requests\SaveRecordRequest;
use Modules\Health\Http\Resources\RecordResource;
use Modules\Pets\Application\PetAccess;
use Modules\Shared\Application\TrashBin;
use Modules\Shared\Http\ApiResponse;

final class RecordController
{
    public function __construct(private readonly PetAccess $access) {}

    public function index(RecordFilterRequest $request, string $id): JsonResponse
    {
        $page = $this->records($request, $id)
            ->with(RecordResource::RELATIONS)
            ->when($request->trashed(), fn (Builder $q) => $q->onlyTrashed())
            ->when($request->input('kind'), fn (Builder $q, string $kind) => $q->where('kind', $kind))
            ->when($request->term(), fn (Builder $q, string $term) => $q->whereAny(['title', 'diagnosis'], 'ilike', '%'.addcslashes($term, '%_\\').'%'))
            ->orderByDesc('recorded_on')->orderByDesc('id')
            ->cursorPaginate($request->perPage());

        return ApiResponse::page($page, RecordResource::class);
    }

    public function show(Request $request, string $id, string $record): JsonResponse
    {
        return ApiResponse::ok(new RecordResource($this->records($request, $id)->with(RecordResource::RELATIONS)->findOrFail($record)));
    }

    public function weights(Request $request, string $id): JsonResponse
    {
        $points = $this->records($request, $id)->whereNotNull('weight_kg')->orderByDesc('recorded_on')->limit(60)->get(['recorded_on', 'weight_kg']);

        return ApiResponse::ok($points->reverse()->values()->map(fn (MedicalRecord $record): array => [
            'on' => $record->recorded_on->toDateString(), 'kg' => (float) $record->weight_kg,
        ]));
    }

    public function store(SaveRecordRequest $request, string $id, SaveRecord $save): JsonResponse
    {
        $record = $save->byOwner($this->access->writable($request->user(), $id), $request->user(), $request->validated());

        return ApiResponse::created(new RecordResource($record->load(RecordResource::RELATIONS)), __('shared::messages.created'));
    }

    public function update(SaveRecordRequest $request, string $id, string $record, SaveRecord $save): JsonResponse
    {
        $pet = $this->access->managed($request->user(), $id);
        $saved = $save->byOwner($pet, $request->user(), $request->validated(), $this->records($request, $id)->findOrFail($record));

        return ApiResponse::ok(new RecordResource($saved->load(RecordResource::RELATIONS)), __('shared::messages.updated'));
    }

    public function destroy(Request $request, string $id, string $record): JsonResponse
    {
        $this->records($request, $id)->findOrFail($record)->delete();
        CareChanged::dispatch($id);

        return ApiResponse::ok(message: __('shared::messages.deleted'));
    }

    public function restore(Request $request, string $id, string $record, TrashBin $trash): JsonResponse
    {
        $restored = $trash->restore($this->records($request, $id), $record);
        CareChanged::dispatch($id);

        return ApiResponse::ok(new RecordResource($restored->load(RecordResource::RELATIONS)), __('shared::messages.restored'));
    }

    /** @return Builder<MedicalRecord> */
    private function records(Request $request, string $petId): Builder
    {
        return MedicalRecord::query()->where('pet_id', $this->access->managed($request->user(), $petId)->id);
    }
}
