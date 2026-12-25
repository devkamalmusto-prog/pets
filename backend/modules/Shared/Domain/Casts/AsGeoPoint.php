<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Modules\Shared\Domain\ValueObjects\GeoPoint;

/**
 * PostGIS geography(Point, 4326) to GeoPoint. PostgreSQL sends the column as EWKB hex, read here without a query.
 *
 * @implements CastsAttributes<GeoPoint, GeoPoint>
 */
final class AsGeoPoint implements CastsAttributes
{
    /** 1 byte order + 4 bytes type + 4 bytes SRID come before the two doubles. */
    private const int COORDINATES_AT = 9;

    public function get(Model $model, string $key, mixed $value, array $attributes): ?GeoPoint
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        if (str_starts_with($value, 'SRID=')) {
            sscanf($value, 'SRID=4326;POINT(%f %f)', $lng, $lat);

            return new GeoPoint((float) $lat, (float) $lng);
        }

        /** @var array{lng: float, lat: float} $point */
        $point = unpack('elng/elat', (string) hex2bin($value), self::COORDINATES_AT);

        return new GeoPoint(round($point['lat'], 6), round($point['lng'], 6));
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value instanceof GeoPoint ? $value->toEwkt() : null;
    }
}
