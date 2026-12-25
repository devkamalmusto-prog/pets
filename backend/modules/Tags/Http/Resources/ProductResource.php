<?php

declare(strict_types=1);

namespace Modules\Tags\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Billing\Application\Prices;
use Modules\Tags\Domain\PrintProduct;

/** @property PrintProduct $resource */
final class ProductResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => (string) $this->resource->name,
            'summary' => $this->resource->summary ? (string) $this->resource->summary : null,
            'icon' => $this->resource->icon,
            'shape' => $this->resource->shape,
            'price' => app(Prices::class)->of($this->resource),
        ];
    }
}
