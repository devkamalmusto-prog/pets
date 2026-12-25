<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Directory\Domain\VetProfile;
use Modules\Identity\Http\Resources\PersonResource;

/** @property VetProfile $resource */
final class DoctorChoiceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'slug' => $this->resource->slug,
            'person' => new PersonResource($this->resource->user),
            'specialty' => $this->resource->specialty ? (string) $this->resource->specialty->name : null,
        ];
    }
}
