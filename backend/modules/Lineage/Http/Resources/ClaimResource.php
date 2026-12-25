<?php

declare(strict_types=1);

namespace Modules\Lineage\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Identity\Http\Resources\PersonResource;
use Modules\Lineage\Domain\ParentClaim;
use Modules\Pets\Http\Resources\PetSummaryResource;

/** @property ParentClaim $resource */
final class ClaimResource extends JsonResource
{
    public const array RELATIONS = [
        'pet.species', 'pet.breed', 'pet.photo', 'parent.species', 'parent.breed', 'parent.photo',
        'litter.dam.species', 'litter.dam.breed', 'litter.dam.photo', 'requester.avatar',
    ];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $claim = $this->resource;

        return [
            'id' => $claim->id,
            'role' => $claim->role,
            'pet' => new PetSummaryResource($claim->pet ?? $claim->litter?->dam),
            'newborns' => count($claim->litter->newborns ?? []),
            'parent' => new PetSummaryResource($claim->parent),
            'person' => new PersonResource($claim->requester),
            'status' => $claim->status,
            'incoming' => $claim->requested_by !== $request->user()?->getKey(),
            'created_at' => $claim->created_at,
        ];
    }
}
