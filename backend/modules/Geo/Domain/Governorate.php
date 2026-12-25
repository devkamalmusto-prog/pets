<?php

declare(strict_types=1);

namespace Modules\Geo\Domain;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Shared\Domain\Contracts\HasDependents;
use Modules\Shared\Domain\Model;
use Modules\Shared\Domain\ValueObjects\GeoPoint;
use Modules\Shared\Domain\ValueObjects\TranslatedText;

/**
 * @property string $slug
 * @property TranslatedText $name
 * @property GeoPoint|null $location
 */
final class Governorate extends Model implements HasDependents
{
    protected function casts(): array
    {
        return ['name' => TranslatedText::class, 'location' => GeoPoint::class];
    }

    public function dependents(): array
    {
        return ['cities'];
    }

    /** @return HasMany<City, $this> */
    public function cities(): HasMany
    {
        return $this->hasMany(City::class);
    }
}
