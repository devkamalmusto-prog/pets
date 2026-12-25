<?php

declare(strict_types=1);

namespace Modules\Pets\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Pets\Domain\Pet;

/** @property Pet $resource */
final class DeletedPetResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $links = [];
        foreach ($this->resource->dependents() as $relation) {
            $links[$relation] = (int) $this->resource->getAttribute($relation.'_links');
        }

        return [
            ...(new PetSummaryResource($this->resource))->resolve($request),
            'deleted_at' => $this->resource->deleted_at,
            // Empty means that permanent deletion is allowed.
            'linked' => (object) array_filter($links),
        ];
    }
}
