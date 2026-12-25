<?php

declare(strict_types=1);

namespace Modules\Lineage\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Lineage\Domain\WrittenRelative;
use Modules\Media\Http\MediaResource;

/** @property WrittenRelative $resource */
final class RelativeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'kind' => $this->resource->kind,
            'place' => $this->resource->place,
            'name' => $this->resource->name,
            'gender' => $this->resource->gender,
            'breed' => $this->resource->breed ? ['id' => $this->resource->breed->id, 'name' => (string) $this->resource->breed->name] : null,
            'photo' => MediaResource::of($this->resource->photo),
            'birth_year' => $this->resource->birth_year,
            'note' => $this->resource->note,
        ];
    }
}
