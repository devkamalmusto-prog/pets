<?php

declare(strict_types=1);

namespace Modules\Directory\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Directory\Domain\VetProfile;
use Modules\Geo\Http\AddressResource;
use Modules\Identity\Http\Resources\PersonResource;

/** @property VetProfile $resource */
final class VetResource extends JsonResource
{
    public const array RELATIONS = ['user.avatar', 'specialty', 'governorate', 'city', 'memberships.organization'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $row = $this->resource;

        return [
            'id' => $row->id,
            'slug' => $row->slug,
            'person' => new PersonResource($row->user),
            'specialty' => $row->specialty ? ['id' => $row->specialty->id, 'name' => (string) $row->specialty->name] : null,
            'about' => $row->about,
            'phone' => $row->phone,
            'experience_years' => $row->experience_years,
            'verified' => $row->isApproved(),
            'followers_count' => $row->followers_count,
            'rating' => $row->rating(),
            'takes_bookings' => $row->takes_bookings,
            'address' => new AddressResource($row),
            'works_at' => MemberResource::collection($row->memberships),
            'distance_km' => $row->getAttributes()['distance_km'] ?? null,
        ];
    }
}
