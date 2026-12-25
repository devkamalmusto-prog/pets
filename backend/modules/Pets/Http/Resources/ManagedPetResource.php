<?php

declare(strict_types=1);

namespace Modules\Pets\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Identity\Http\Resources\PersonResource;
use Modules\Pets\Domain\Pet;

/**
 * A pet as the platform's team sees it. Needs RELATIONS loaded.
 *
 * @property Pet $resource
 */
final class ManagedPetResource extends JsonResource
{
    public const array RELATIONS = [...Pet::SUMMARY, 'governorate', 'city', 'owner.avatar'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            ...(new PetSummaryResource($this->resource))->resolve($request),
            'owner' => new PersonResource($this->resource->owner),
            'is_public' => $this->resource->is_public,
            'created_at' => $this->resource->created_at,
            'deleted_at' => $this->resource->deleted_at,
        ];
    }
}
