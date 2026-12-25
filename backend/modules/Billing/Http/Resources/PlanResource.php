<?php

declare(strict_types=1);

namespace Modules\Billing\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Billing\Application\Prices;
use Modules\Billing\Domain\Plan;

/** @property Plan $resource */
final class PlanResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => (string) $this->resource->name,
            'summary' => $this->resource->summary ? (string) $this->resource->summary : null,
            'features' => array_values(array_filter(array_map(trim(...), explode("\n", (string) $this->resource->features)))),
            'pet_limit' => $this->resource->pet_limit,
            'months' => $this->resource->months,
            'is_free' => $this->resource->isFree(),
            'is_featured' => $this->resource->is_featured,
            'price' => app(Prices::class)->of($this->resource),
        ];
    }
}
