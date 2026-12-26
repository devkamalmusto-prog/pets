<?php

declare(strict_types=1);

namespace Modules\Geo\Domain;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Modules\Shared\Domain\ValueObjects\GeoPoint;

/**
 * For every model whose table has addressColumns().
 *
 * @property string|null $district
 * @property string|null $address
 * @property GeoPoint|null $location
 */
trait HasAddress
{
    use HasArea;

    protected function initializeHasAddress(): void
    {
        $this->mergeCasts(['location' => GeoPoint::class]);
    }

    /** @param Builder<static> $query */
    #[Scope]
    protected function within(Builder $query, GeoPoint $center, float $km): void
    {
        $query->whereRaw('ST_DWithin('.$this->qualifyColumn('location').', ST_GeogFromText(?), ?)', [$center->toEwkt(), $km * 1000]);
    }

    /** @param Builder<static> $query */
    #[Scope]
    protected function withDistance(Builder $query, GeoPoint $center): void
    {
        if ($query->getQuery()->columns === null) {
            $query->select($this->qualifyColumn('*'));
        }

        $query->selectRaw('ROUND((ST_Distance('.$this->qualifyColumn('location').', ST_GeogFromText(?)) / 1000)::numeric, 1)::float AS distance_km', [$center->toEwkt()]);
    }
}
