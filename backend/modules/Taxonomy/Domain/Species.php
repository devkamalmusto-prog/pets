<?php

declare(strict_types=1);

namespace Modules\Taxonomy\Domain;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Shared\Domain\Contracts\HasDependents;
use Modules\Shared\Domain\Model;
use Modules\Shared\Domain\ValueObjects\TranslatedText;

/**
 * @property string $key
 * @property TranslatedText $name
 * @property string $icon
 * @property int|null $gestation_days from mating to birth, or from laying to hatching
 */
final class Species extends Model implements HasDependents
{
    protected $table = 'species';

    protected function casts(): array
    {
        return ['name' => TranslatedText::class];
    }

    public function dependents(): array
    {
        return ['breeds'];
    }

    /** @return HasMany<Breed, $this> */
    public function breeds(): HasMany
    {
        return $this->hasMany(Breed::class);
    }
}
