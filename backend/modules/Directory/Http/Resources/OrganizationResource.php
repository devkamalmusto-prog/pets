<?php

declare(strict_types=1);

namespace Modules\Directory\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Directory\Domain\Organization;
use Modules\Media\Http\MediaResource;

/** @property Organization $resource */
final class OrganizationResource extends JsonResource
{
    public const array RELATIONS = ['logo', 'cover', 'branches.governorate', 'branches.city'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $row = $this->resource;

        return [
            'id' => $row->id,
            'kind' => $row->kind,
            'icon' => $row->kind->icon(),
            'name' => $row->name,
            'slug' => $row->slug,
            'about' => $row->about,
            'logo' => MediaResource::of($row->logo),
            'cover' => MediaResource::of($row->cover),
            'phone' => $row->phone,
            'whatsapp' => $row->whatsapp,
            'email' => $row->email,
            'website' => $row->website,
            'services' => $row->services ?? [],
            'is_emergency' => $row->is_emergency,
            'verified' => $row->isApproved(),
            'followers_count' => $row->followers_count,
            'rating' => $row->rating(),
            'takes_bookings' => $row->takes_bookings,
            'branches' => BranchResource::collection($row->branches),
            'distance_km' => $row->getAttributes()['distance_km'] ?? null,
        ];
    }
}
