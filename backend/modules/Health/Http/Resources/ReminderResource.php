<?php

declare(strict_types=1);

namespace Modules\Health\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Health\Domain\Reminder;
use Modules\Pets\Http\Resources\PetSummaryResource;

/** @property Reminder $resource */
final class ReminderResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'kind' => $this->resource->kind,
            'icon' => $this->resource->kind->icon(),
            'title' => $this->resource->text(),
            'protocol_id' => $this->resource->protocol_id,
            'due_on' => $this->resource->due_on->toDateString(),
            'days_left' => (int) today()->diffInDays($this->resource->due_on),
            'is_mandatory' => $this->resource->is_mandatory,
            'pet' => new PetSummaryResource($this->whenLoaded('pet')),
        ];
    }
}
