<?php

declare(strict_types=1);

namespace Modules\Tags\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Tags\Domain\QrDesign;

/** @property QrDesign $resource */
final class DesignResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return ['id' => $this->resource->id, 'name' => $this->resource->name, 'look' => new LookResource($this->resource), 'is_main' => $this->resource->is_main];
    }
}
