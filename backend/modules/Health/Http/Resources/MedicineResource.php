<?php

declare(strict_types=1);

namespace Modules\Health\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Health\Domain\Medicine;
use Modules\Pets\Http\Resources\PetSummaryResource;

/** @property Medicine $resource */
final class MedicineResource extends JsonResource
{
    public const array RELATIONS = ['vet.user'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $medicine = $this->resource;

        return [
            'id' => $medicine->id,
            'pet_id' => $medicine->pet_id,
            'name' => $medicine->name,
            'dose' => $medicine->dose,
            'times_per_day' => $medicine->times_per_day,
            'doses_today' => (int) $medicine->doses_today,
            'starts_on' => $medicine->starts_on->toDateString(),
            'ends_on' => $medicine->ends_on?->toDateString(),
            'instructions' => $medicine->instructions,
            'is_current' => $medicine->isCurrent(),
            'stopped_at' => $medicine->stopped_at,
            'by_vet' => $medicine->vet?->user->name,
            'pet' => new PetSummaryResource($this->whenLoaded('pet')),
        ];
    }
}
