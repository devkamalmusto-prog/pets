<?php

declare(strict_types=1);

namespace Modules\Pets\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Identity\Http\Resources\PersonResource;
use Modules\Pets\Domain\Transfer;

/** @property Transfer $resource */
final class TransferResource extends JsonResource
{
    public const array RELATIONS = ['pet.species', 'pet.breed', 'pet.photo', 'from.avatar', 'to.avatar'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'pet' => new PetSummaryResource($this->resource->pet),
            'from' => new PersonResource($this->resource->from),
            'to' => new PersonResource($this->resource->to),
            'message' => $this->resource->message,
            'status' => $this->resource->status,
            'incoming' => $this->resource->to_user_id === $request->user()?->getKey(),
            'created_at' => $this->resource->created_at,
        ];
    }
}
