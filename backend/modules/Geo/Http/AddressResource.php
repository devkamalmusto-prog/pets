<?php

declare(strict_types=1);

namespace Modules\Geo\Http;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Geo\Domain\City;
use Modules\Geo\Domain\Governorate;
use Modules\Shared\Domain\ValueObjects\GeoPoint;

/**
 * Address of any model that has one. The public form stops at the area: street and pin stay private.
 *
 * @property Model $resource
 */
final class AddressResource extends JsonResource
{
    private bool $exact = true;

    public static function area(Model $model): self
    {
        $resource = new self($model);
        $resource->exact = false;

        return $resource;
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $location = $this->exact ? $this->resource->getAttribute('location') : null;

        return [
            'governorate' => $this->place($this->resource->getRelationValue('governorate')),
            'city' => $this->place($this->resource->getRelationValue('city')),
            'district' => $this->resource->getAttribute('district'),
            'address' => $this->exact ? $this->resource->getAttribute('address') : null,
            'location' => $location instanceof GeoPoint ? $location->toArray() : null,
        ];
    }

    /** @return array{id: string, name: string}|null */
    private function place(Governorate|City|null $place): ?array
    {
        return $place ? ['id' => $place->id, 'name' => (string) $place->name] : null;
    }
}
