<?php

declare(strict_types=1);

namespace Modules\Pets\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Geo\Http\AddressResource;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\QrToken;

/**
 * Everything the owner knows about their pet.
 *
 * @property Pet $resource
 */
final class PetResource extends JsonResource
{
    public const array RELATIONS = [...Pet::SUMMARY, 'qr', 'governorate', 'city'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $pet = $this->resource;

        return [
            ...(new PetSummaryResource($pet))->resolve($request),
            'breed_id' => $pet->breed_id,
            'organization_id' => $pet->organization_id,
            'is_birth_estimated' => $pet->is_birth_estimated,
            'microchip_number' => $pet->microchip_number,
            'passport_number' => $pet->passport_number,
            'color' => $pet->color,
            'coat_type' => $pet->coat_type,
            'weight_kg' => $pet->weight_kg === null ? null : (float) $pet->weight_kg,
            'blood_type' => $pet->blood_type,
            'is_neutered' => $pet->is_neutered,
            'distinctive_marks' => $pet->distinctive_marks,
            'temperament' => $pet->temperament,
            'allergies' => $pet->allergies,
            'chronic_conditions' => $pet->chronic_conditions,
            'dietary_notes' => $pet->dietary_notes,
            'emergency_instructions' => $pet->emergency_instructions,
            'address' => new AddressResource($pet),
            'is_public' => $pet->is_public,
            'qr' => [
                'code' => $pet->qr->code,
                'url' => $pet->qr->url(),
                'privacy' => [...QrToken::PRIVACY, ...$pet->qr->privacy],
            ],
            'created_at' => $pet->created_at,
        ];
    }
}
