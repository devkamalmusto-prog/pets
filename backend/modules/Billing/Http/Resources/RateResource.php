<?php

declare(strict_types=1);

namespace Modules\Billing\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Billing\Domain\ExchangeRate;

/** @property ExchangeRate $resource */
final class RateResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'rate' => $this->resource->rate,
            'round_to' => $this->resource->round_to,
            'author' => $this->resource->author?->name,
            'created_at' => $this->resource->created_at,
        ];
    }
}
