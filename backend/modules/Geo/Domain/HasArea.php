<?php

declare(strict_types=1);

namespace Modules\Geo\Domain;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * For every model that says which governorate and city it belongs to.
 *
 * @property string|null $governorate_id
 * @property string|null $city_id
 * @property-read Governorate|null $governorate
 * @property-read City|null $city
 */
trait HasArea
{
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

    /** The names of the place in one line, from the widest. */
    public function areaLine(?string ...$closer): string
    {
        return implode(__('shared::messages.comma'), array_filter([(string) $this->governorate?->name, (string) $this->city?->name, ...$closer]));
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
