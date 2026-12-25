<?php

declare(strict_types=1);

namespace Modules\Directory\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Directory\Domain\Member;
use Modules\Identity\Http\Resources\PersonResource;

/** @property Member $resource */
final class MemberResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'role' => $this->resource->role,
            'abilities' => $this->resource->allowed(),
            'accepted' => $this->resource->accepted_at !== null,
            'person' => new PersonResource($this->whenLoaded('user')),
            'organization' => $this->whenLoaded('organization', fn () => [
                'id' => $this->resource->organization->id,
                'name' => $this->resource->organization->name,
                'slug' => $this->resource->organization->slug,
                'kind' => $this->resource->organization->kind,
                'icon' => $this->resource->organization->kind->icon(),
                'status' => $this->resource->organization->status,
                'has_desk' => $this->resource->organization->kind->takesVisits(),
            ]),
        ];
    }
}
