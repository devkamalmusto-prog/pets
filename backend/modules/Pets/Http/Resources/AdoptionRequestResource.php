<?php

declare(strict_types=1);

namespace Modules\Pets\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Identity\Http\Resources\PersonResource;
use Modules\Pets\Domain\AdoptionRequest;

/** @property AdoptionRequest $resource */
final class AdoptionRequestResource extends JsonResource
{
    public const array RELATIONS = ['pet.species', 'pet.breed', 'pet.photo', 'user.avatar'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $incoming = $this->resource->user_id !== $request->user()?->getKey();

        return [
            'id' => $this->resource->id,
            'pet' => new PetSummaryResource($this->resource->pet),
            'person' => new PersonResource($this->resource->user),
            // The owner needs a way to reach the person who asked.
            'phone' => $incoming ? $this->resource->user->phone : null,
            'message' => $this->resource->message,
            'status' => $this->resource->status,
            'incoming' => $incoming,
            'created_at' => $this->resource->created_at,
        ];
    }
}
