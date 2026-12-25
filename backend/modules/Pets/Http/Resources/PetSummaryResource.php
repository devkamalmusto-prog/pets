<?php

declare(strict_types=1);

namespace Modules\Pets\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Geo\Http\AddressResource;
use Modules\Media\Http\MediaResource;
use Modules\Pets\Domain\Pet;

/**
 * A pet as shown in lists, tags and pickers. Needs Pet::SUMMARY loaded.
 *
 * @property Pet $resource
 */
final class PetSummaryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $pet = $this->resource;

        return [
            'id' => $pet->id,
            'slug' => $pet->slug,
            'name' => $pet->name,
            'species' => ['id' => $pet->species->id, 'name' => (string) $pet->species->name, 'icon' => $pet->species->icon],
            'breed' => $pet->breed ? (string) $pet->breed->name : null,
            'gender' => $pet->gender,
            'birth_date' => $pet->birth_date?->toDateString(),
            'is_age_verified' => $pet->is_age_verified,
            'photo' => MediaResource::of($pet->photo),
            'status' => $pet->status,
            'seeks_mate' => $pet->seeks_mate,
            'address' => $this->when($pet->relationLoaded('governorate'), fn () => AddressResource::area($pet)),
        ];
    }
}
