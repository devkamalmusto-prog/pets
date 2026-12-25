<?php

declare(strict_types=1);

namespace Modules\Health\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Health\Domain\PetDoctor;
use Modules\Health\Http\Requests\SaveDoctorRequest;
use Modules\Health\Http\Resources\DoctorResource;
use Modules\Pets\Application\PetAccess;
use Modules\Shared\Http\ApiResponse;

final class DoctorController
{
    public function __construct(private readonly PetAccess $access) {}

    public function index(Request $request, string $id): JsonResponse
    {
        $doctors = PetDoctor::query()->where('pet_id', $this->access->managed($request->user(), $id)->id)
            ->with('vet')->orderByDesc('is_primary')->orderByRaw('last_visit_on DESC NULLS LAST')->limit(50)->get();

        return ApiResponse::ok(DoctorResource::collection($doctors));
    }

    public function store(SaveDoctorRequest $request, string $id): JsonResponse
    {
        $doctor = new PetDoctor(['pet_id' => $this->access->managed($request->user(), $id)->id]);

        return ApiResponse::created($this->save($doctor, $request->validated()), __('shared::messages.created'));
    }

    public function update(SaveDoctorRequest $request, string $id, string $doctor): JsonResponse
    {
        return ApiResponse::ok($this->save($this->find($request, $id, $doctor), $request->validated()), __('shared::messages.updated'));
    }

    public function destroy(Request $request, string $id, string $doctor): JsonResponse
    {
        $this->find($request, $id, $doctor)->delete();

        return ApiResponse::ok(message: __('shared::messages.deleted'));
    }

    private function find(Request $request, string $petId, string $doctorId): PetDoctor
    {
        return PetDoctor::query()->where('pet_id', $this->access->managed($request->user(), $petId)->id)->findOrFail($doctorId);
    }

    /** @param array<string, mixed> $fields */
    private function save(PetDoctor $doctor, array $fields): DoctorResource
    {
        DB::transaction(function () use ($doctor, $fields): void {
            if ($fields['is_primary'] ?? false) {
                PetDoctor::query()->where('pet_id', $doctor->pet_id)->where('is_primary', true)->update(['is_primary' => false]);
            }
            $doctor->fill($fields)->save();
        });

        return new DoctorResource($doctor->refresh()->load('vet'));
    }
}
