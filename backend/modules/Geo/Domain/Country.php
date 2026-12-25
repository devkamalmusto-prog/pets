<?php

declare(strict_types=1);

namespace Modules\Geo\Domain;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Shared\Domain\Contracts\HasDependents;
use Modules\Shared\Domain\Model;
use Modules\Shared\Domain\ValueObjects\TranslatedText;

/** @property TranslatedText $name */
final class Country extends Model implements HasDependents
{
    protected function casts(): array
    {
        return ['name' => TranslatedText::class];
    }

    public function dependents(): array
    {
        return ['governorates'];
    }

    /** @return HasMany<Governorate, $this> */
    public function governorates(): HasMany
    {
        return $this->hasMany(Governorate::class);
    }
}
