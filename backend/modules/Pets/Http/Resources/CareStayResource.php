<?php

declare(strict_types=1);

namespace Modules\Pets\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Pets\Domain\CareStay;

/** @property CareStay $resource */
final class CareStayResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'caretaker_name' => $this->resource->caretaker_name,
            'caretaker_phone' => $this->resource->caretaker_phone,
            'notes' => $this->resource->notes,
            'starts_on' => $this->resource->starts_on->toDateString(),
            'ends_on' => $this->resource->ends_on->toDateString(),
            'is_open' => $this->resource->isOpen(),
            'url' => config('pety.web_url').'/care/'.$this->resource->token,
        ];
    }
}
