<?php

declare(strict_types=1);

namespace Modules\Search\Http;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Media\Http\MediaResource;
use Modules\Search\Domain\SearchDocument;

/** @property SearchDocument $resource */
final class SearchResultResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $row = $this->resource;

        return [
            'id' => $row->entity_id,
            'type' => $row->type,
            'title' => $row->title,
            'subtitle' => $row->subtitle,
            'link' => $row->link,
            'icon' => $row->icon,
            'image' => MediaResource::of($row->image),
            'verified' => $row->is_verified,
            'rating' => $row->rating,
            'marks' => $row->marks,
            'distance_km' => $row->getAttributes()['distance_km'] ?? null,
        ];
    }
}
