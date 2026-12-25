<?php

declare(strict_types=1);

namespace Modules\Hosting\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Geo\Http\AddressResource;
use Modules\Hosting\Domain\HostProfile;
use Modules\Identity\Http\Resources\PersonResource;
use Modules\Media\Http\MediaResource;

/** @property HostProfile $resource */
final class HostResource extends JsonResource
{
    public const array RELATIONS = ['user.avatar', 'governorate', 'city', 'attachments'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $host = $this->resource;
        $mine = $host->user_id === $request->user('sanctum')?->getKey();

        return [
            'id' => $host->id,
            'person' => new PersonResource($host->user),
            'is_open' => $host->is_open,
            'about' => $host->about,
            'species' => $host->species,
            'comforts' => $host->comforts,
            'max_pets' => $host->max_pets,
            'price_per_day' => $host->price_per_day,
            // The exact place is for the owner of the profile. Others see the area until they agree on a stay.
            'address' => $mine ? new AddressResource($host) : AddressResource::area($host),
            'photos' => MediaResource::collection($host->attachments),
            'rating' => $host->rating(),
            'takes_messages' => $host->user->takesMessages(),
            'distance_km' => $host->getAttributes()['distance_km'] ?? null,
        ];
    }
}
