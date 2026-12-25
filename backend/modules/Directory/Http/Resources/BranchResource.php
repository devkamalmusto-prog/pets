<?php

declare(strict_types=1);

namespace Modules\Directory\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Directory\Domain\Branch;
use Modules\Geo\Http\AddressResource;

/** @property Branch $resource */
final class BranchResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'phone' => $this->resource->phone,
            'is_main' => $this->resource->is_main,
            'working_hours' => $this->resource->working_hours,
            'address' => new AddressResource($this->resource),
        ];
    }
}
