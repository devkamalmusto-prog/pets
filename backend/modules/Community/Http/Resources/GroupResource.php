<?php

declare(strict_types=1);

namespace Modules\Community\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Community\Domain\Group;
use Modules\Media\Http\MediaResource;

/** @property Group $resource */
final class GroupResource extends JsonResource
{
    public const array RELATIONS = ['species', 'governorate', 'cover'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $group = $this->resource;

        return [
            'id' => $group->id,
            'name' => $group->name,
            'slug' => $group->slug,
            'about' => $group->about,
            'species' => $group->species ? ['name' => (string) $group->species->name, 'icon' => $group->species->icon] : null,
            'governorate' => $group->governorate ? (string) $group->governorate->name : null,
            'cover' => MediaResource::of($group->cover),
            'members_count' => $group->members_count,
            'joined' => (bool) ($group->getAttributes()['joined'] ?? false),
        ];
    }
}
