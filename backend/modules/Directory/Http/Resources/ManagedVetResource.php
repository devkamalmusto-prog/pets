<?php

declare(strict_types=1);

namespace Modules\Directory\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Directory\Domain\VetProfile;
use Modules\Media\Http\MediaResource;

/** @property VetProfile $resource */
final class ManagedVetResource extends JsonResource
{
    public const array RELATIONS = [...VetResource::RELATIONS, 'license'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $row = $this->resource;

        return [
            ...(new VetResource($row))->toArray($request),
            'license_number' => $row->license_number,
            'license' => MediaResource::of($row->license),
            'status' => $row->status,
            'review_note' => $row->review_note,
            'created_at' => $row->created_at,
        ];
    }
}
