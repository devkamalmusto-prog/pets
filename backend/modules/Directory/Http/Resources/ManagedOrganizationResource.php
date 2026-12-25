<?php

declare(strict_types=1);

namespace Modules\Directory\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Directory\Domain\Organization;
use Modules\Media\Http\MediaResource;

/**
 * The same profile with what only its managers and the reviewers may see.
 *
 * @property Organization $resource
 */
final class ManagedOrganizationResource extends JsonResource
{
    public const array RELATIONS = [...OrganizationResource::RELATIONS, 'license'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $row = $this->resource;

        return [
            ...(new OrganizationResource($row))->toArray($request),
            'has_desk' => $row->kind->takesVisits(),
            'license_number' => $row->license_number,
            'license' => MediaResource::of($row->license),
            'status' => $row->status,
            'review_note' => $row->review_note,
            'created_at' => $row->created_at,
            'deleted_at' => $row->deleted_at,
        ];
    }
}
