<?php

declare(strict_types=1);

namespace Modules\Emergency\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Geo\Domain\HasAddress;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Model;

/**
 * @property string $pet_id
 * @property string $reported_by
 * @property CarbonImmutable $last_seen_at
 * @property string|null $notes
 * @property string|null $reward
 * @property AlertStatus $status
 * @property int $radius_km
 * @property int $notified_count
 * @property CarbonImmutable|null $resolved_at
 * @property-read Pet $pet
 */
final class LostAlert extends Model
{
    use Audited, HasAddress;

    protected $table = 'lost_pet_alerts';

    protected function casts(): array
    {
        return ['status' => AlertStatus::class, 'last_seen_at' => 'immutable_datetime', 'resolved_at' => 'immutable_datetime'];
    }

    /** @param Builder<LostAlert> $query */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where($this->qualifyColumn('status'), AlertStatus::Active);
    }

    /** @return BelongsTo<Pet, $this> */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    /** @return HasMany<Sighting, $this> */
    public function sightings(): HasMany
    {
        return $this->hasMany(Sighting::class, 'alert_id')->orderByDesc('seen_at');
    }
}
