<?php

declare(strict_types=1);

namespace Modules\Lineage\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Model;

/**
 * @property string $dam_id
 * @property string|null $sire_id
 * @property string|null $mating_id
 * @property CarbonImmutable $born_on
 * @property list<array{name: string, gender: string|null}> $newborns
 * @property CarbonImmutable|null $confirmed_at
 * @property-read Pet $dam
 * @property-read Pet|null $sire
 * @property-read Collection<int, Pet> $offspring
 */
final class Litter extends Model
{
    use Audited;

    protected function casts(): array
    {
        return ['born_on' => 'immutable_date', 'newborns' => 'array', 'confirmed_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<Pet, $this> */
    public function dam(): BelongsTo
    {
        return $this->belongsTo(Pet::class, 'dam_id');
    }

    /** @return BelongsTo<Pet, $this> */
    public function sire(): BelongsTo
    {
        return $this->belongsTo(Pet::class, 'sire_id');
    }

    /** @return HasMany<Pet, $this> */
    public function offspring(): HasMany
    {
        return $this->hasMany(Pet::class);
    }
}
