<?php

declare(strict_types=1);

namespace Modules\Emergency\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Emergency\Domain\Sighting;
use Modules\Media\Http\MediaResource;

/**
 * For the owner only: it carries the finder's phone and exact place.
 *
 * @property Sighting $resource
 */
final class SightingResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'source' => $this->resource->source,
            'phone' => $this->resource->phone,
            'note' => $this->resource->note,
            'location' => $this->resource->location->toArray(),
            'seen_at' => $this->resource->seen_at,
            'photos' => MediaResource::collection($this->resource->attachments),
        ];
    }
}
