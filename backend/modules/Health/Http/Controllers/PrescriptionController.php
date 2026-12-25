<?php

declare(strict_types=1);

namespace Modules\Health\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Directory\Domain\VetProfile;
use Modules\Health\Domain\MedicalRecord;
use Modules\Media\Http\MediaResource;
use Modules\Pets\Http\Resources\PetSummaryResource;
use Modules\Shared\Http\ApiResponse;

/**
 * The sheet a pharmacy reads after scanning the code on it: who wrote it, for which animal, what it has, what it takes and
 * what to do. Whoever holds the code may read it, so it names no owner.
 */
final class PrescriptionController
{
    public function __invoke(string $code): JsonResponse
    {
        $record = MedicalRecord::query()->where('rx_code', $code)
            ->with(['pet.species', 'pet.breed', 'pet.photo', 'doctor', 'vet.user.avatar', 'vet.specialty', 'vet.governorate', 'vet.city', 'vet.memberships.organization.logo'])->firstOrFail();

        return ApiResponse::ok([
            'code' => $code,
            'url' => config('pety.web_url')."/rx/{$code}",
            'pet' => [...(new PetSummaryResource($record->pet))->resolve(), 'weight_kg' => $record->weight_kg ?? $record->pet->weight_kg],
            'doctor' => [
                'name' => $record->vet->user->name ?? $record->doctor?->name,
                'clinic' => $record->vet?->memberships->first()->organization->name ?? $record->doctor?->clinic_name,
                'phone' => $record->vet->phone ?? $record->doctor?->phone,
                ...($record->vet === null ? [] : $this->signature($record->vet)),
            ],
            'title' => $record->title,
            'visit_reason' => $record->visit_reason,
            'diagnosis' => $record->diagnosis,
            'medicines' => $record->prescriptions ?? [],
            'advice' => $record->advice,
            'recorded_on' => $record->recorded_on->toDateString(),
            'next_due_on' => $record->next_due_on?->toDateString(),
            'sealed' => $record->isSealed(),
        ]);
    }

    /** @return array<string, mixed> */
    private function signature(VetProfile $vet): array
    {
        $organization = $vet->memberships->first()?->organization;

        return [
            'slug' => $vet->isApproved() ? $vet->slug : null,
            'person_id' => $vet->user_id,
            'license_number' => $vet->license_number,
            'specialty' => $vet->specialty ? (string) $vet->specialty->name : null,
            'photo' => MediaResource::of($vet->user->avatar),
            'logo' => MediaResource::of($organization?->logo),
            'area' => implode('، ', array_filter([(string) $vet->governorate?->name, (string) $vet->city?->name])),
        ];
    }
}
