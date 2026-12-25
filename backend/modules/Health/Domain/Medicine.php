<?php

declare(strict_types=1);

namespace Modules\Health\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Directory\Domain\VetProfile;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Model;

/**
 * A medicine a pet takes for some days, or without an end.
 *
 * @property string $pet_id
 * @property string|null $vet_profile_id
 * @property string|null $record_id
 * @property string $name
 * @property string|null $dose
 * @property int $times_per_day
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable|null $ends_on
 * @property string|null $instructions
 * @property CarbonImmutable|null $stopped_at
 * @property int|null $doses_today
 * @property-read Pet $pet
 * @property-read VetProfile|null $vet
 */
final class Medicine extends Model implements WrittenByVet
{
    use Audited;

    protected function casts(): array
    {
        return ['starts_on' => 'immutable_date', 'ends_on' => 'immutable_date', 'stopped_at' => 'immutable_datetime'];
    }

    public function vetProfileId(): ?string
    {
        return $this->vet_profile_id;
    }

    public function isCurrent(): bool
    {
        return $this->stopped_at === null && ($this->ends_on === null || $this->ends_on->gte(today()));
    }

    /**
     * Being taken now, or about to start.
     *
     * @param  Builder<Medicine>  $query
     */
    #[Scope]
    protected function current(Builder $query): void
    {
        $query->whereNull('stopped_at')->where(fn (Builder $q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', today()));
    }

    /** @param Builder<Medicine> $query */
    #[Scope]
    protected function withToday(Builder $query): void
    {
        $query->withCount(['doses as doses_today' => fn (Builder $dose) => $dose->where('given_on', today())]);
    }

    /** @return HasMany<MedicineDose, $this> */
    public function doses(): HasMany
    {
        return $this->hasMany(MedicineDose::class);
    }

    /** @return BelongsTo<Pet, $this> */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    /** @return BelongsTo<VetProfile, $this> */
    public function vet(): BelongsTo
    {
        return $this->belongsTo(VetProfile::class, 'vet_profile_id');
    }
}
