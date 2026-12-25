<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Clinic\Domain\Offer;

/** @property Offer $resource */
final class OfferResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $offer = $this->resource;

        return [
            'id' => $offer->id,
            'name' => $offer->name,
            'kind' => $offer->kind,
            'icon' => $offer->kind->icon(),
            'minutes' => $offer->minutes,
            'price_syp' => $offer->price_syp,
            'is_active' => $offer->is_active,
            'deleted_at' => $this->when($offer->trashed(), $offer->deleted_at),
        ];
    }
}
