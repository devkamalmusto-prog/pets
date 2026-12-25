<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\ValueObjects;

use Illuminate\Contracts\Database\Eloquent\Castable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Modules\Shared\Domain\Casts\AsGeoPoint;

final readonly class GeoPoint implements Castable
{
    public function __construct(public float $lat, public float $lng) {}

    /** @param array{lat?: float|string|null, lng?: float|string|null}|null $value */
    public static function fromArray(?array $value): ?self
    {
        return isset($value['lat'], $value['lng']) ? new self((float) $value['lat'], (float) $value['lng']) : null;
    }

    public function toEwkt(): string
    {
        return sprintf('SRID=4326;POINT(%F %F)', $this->lng, $this->lat);
    }

    /** @return array{lat: float, lng: float} */
    public function toArray(): array
    {
        return ['lat' => $this->lat, 'lng' => $this->lng];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return CastsAttributes<self, self>
     */
    public static function castUsing(array $arguments): CastsAttributes
    {
        return new AsGeoPoint;
    }
}
