<?php

declare(strict_types=1);

namespace Modules\Lineage\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Identity\Http\Resources\PersonResource;
use Modules\Lineage\Domain\Mating;
use Modules\Pets\Domain\RequestStatus;
use Modules\Pets\Http\Resources\PetSummaryResource;

/** @property Mating $resource */
final class MatingResource extends JsonResource
{
    public const array RELATIONS = ['male.species', 'male.breed', 'male.photo', 'male.owner.avatar', 'female.species', 'female.breed', 'female.photo', 'female.owner.avatar', 'requester.avatar'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $mating = $this->resource;

        return [
            'id' => $mating->id,
            'male' => new PetSummaryResource($mating->male),
            'female' => new PetSummaryResource($mating->female),
            'male_owner' => new PersonResource($mating->male->owner),
            'female_owner' => new PersonResource($mating->female->owner),
            'person' => new PersonResource($mating->requester),
            'status' => $mating->status,
            'incoming' => $mating->status === RequestStatus::Pending && $mating->answer_by === $request->user()?->getKey(),
            'met_on' => $mating->met_on?->toDateString(),
            'planned' => $mating->met_on?->isAfter(today()) ?? false,
            'expected_on' => $mating->expected_on?->toDateString(),
            'note' => $mating->note,
            'litters' => $mating->litters_count ?? 0,
            'created_at' => $mating->created_at,
        ];
    }
}
