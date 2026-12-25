<?php

declare(strict_types=1);

namespace Modules\Health\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Health\Domain\PetDoctor;

/** @property PetDoctor $resource */
final class DoctorResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'clinic_name' => $this->resource->clinic_name,
            'phone' => $this->resource->phone,
            'is_primary' => $this->resource->is_primary,
            'visits_count' => $this->resource->visits_count,
            'last_visit_on' => $this->resource->last_visit_on?->toDateString(),
            'notes' => $this->resource->notes,
            'vet_slug' => $this->resource->vet?->isApproved() ? $this->resource->vet->slug : null,
        ];
    }
}
