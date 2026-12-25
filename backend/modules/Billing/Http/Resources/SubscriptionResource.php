<?php

declare(strict_types=1);

namespace Modules\Billing\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Billing\Domain\Subscription;

/** @property Subscription $resource */
final class SubscriptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'plan_id' => $this->resource->plan_id,
            'name' => (string) $this->resource->plan->name,
            'pet_limit' => $this->resource->pet_limit,
            'is_free' => $this->resource->is_free,
            'starts_on' => $this->resource->starts_on?->toDateString(),
            'ends_on' => $this->resource->ends_on?->toDateString(),
        ];
    }
}
