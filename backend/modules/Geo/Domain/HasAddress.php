<?php

declare(strict_types=1);

namespace Modules\Geo\Domain;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Shared\Domain\ValueObjects\GeoPoint;

/**
 * For every model whose table has addressColumns().
 *
 * @property string|null $governorate_id
 * @property string|null $city_id
 * @property string|null $district
 * @property string|null $address
 * @property GeoPoint|null $location
 * @property-read Governorate|null $governorate
 * @property-read City|null $city
 */
trait HasAddress
{
    protected function initializeHasAddress(): void
    {
        $this->mergeCasts(['location' => GeoPoint::class]);
    }

    /** @return BelongsTo<Governorate, $this> */
    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    /** @return BelongsTo<City, $this> */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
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

    /**
     * @param  Builder<static>  $query
     * @param  array<string, mixed>  $filters
     */
    #[Scope]
    protected function inArea(Builder $query, array $filters): void
    {
        $query
            ->when($filters['governorate_id'] ?? null, fn (Builder $q, string $id) => $q->where($this->qualifyColumn('governorate_id'), $id))
            ->when($filters['city_id'] ?? null, fn (Builder $q, string $id) => $q->where($this->qualifyColumn('city_id'), $id));
    }
}
