<?php

declare(strict_types=1);

namespace Modules\Emergency\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Emergency\Domain\LostAlert;
use Modules\Geo\Http\AddressResource;
use Modules\Pets\Http\Resources\PetSummaryResource;

/** @property LostAlert $resource */
final class AlertResource extends JsonResource
{
    public const array RELATIONS = ['pet.species', 'pet.breed', 'pet.photo', 'governorate', 'city'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $alert = $this->resource;

        return [
            'id' => $alert->id,
            'pet' => new PetSummaryResource($alert->pet),
            'last_seen_at' => $alert->last_seen_at,
            'notes' => $alert->notes,
            'reward' => $alert->reward,
            'status' => $alert->status,
            'address' => new AddressResource($alert),
            'radius_km' => $alert->radius_km,
            'notified_count' => $alert->notified_count,
            'sightings_count' => $this->whenCounted('sightings'),
            'distance_km' => $alert->getAttributes()['distance_km'] ?? null,
            'resolved_at' => $alert->resolved_at,
            'created_at' => $alert->created_at,
        ];
    }
}
