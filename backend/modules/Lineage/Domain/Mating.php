<?php

declare(strict_types=1);

namespace Modules\Lineage\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Identity\Domain\User;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\RequestStatus;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Model;

/**
 * Two pets that mated, or are going to. It counts once both owners agree, and then stands in both family trees.
 *
 * @property string $male_id
 * @property string $female_id
 * @property string $requested_by
 * @property string $answer_by
 * @property RequestStatus $status
 * @property CarbonImmutable|null $met_on
 * @property CarbonImmutable|null $expected_on when a birth may follow
 * @property string|null $note
 * @property CarbonImmutable|null $reminded_at
 * @property int|null $litters_count
 * @property-read Pet $male
 * @property-read Pet $female
 * @property-read User $requester
 */
final class Mating extends Model
{
    use Audited;

    protected function casts(): array
    {
        return ['status' => RequestStatus::class, 'met_on' => 'immutable_date', 'expected_on' => 'immutable_date', 'reminded_at' => 'immutable_datetime'];
    }

    public function mateOf(string $petId): Pet
    {
        return $this->male_id === $petId ? $this->female : $this->male;
    }

    /** @param Builder<Mating> $query */
    #[Scope]
    protected function involving(Builder $query, string $petId): void
    {
        $query->whereAny(['male_id', 'female_id'], $petId);
    }

    /** @return BelongsTo<Pet, $this> */
    public function male(): BelongsTo
    {
        return $this->belongsTo(Pet::class)->withTrashed();
    }

    /** @return BelongsTo<Pet, $this> */
    public function female(): BelongsTo
    {
        return $this->belongsTo(Pet::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** @return HasMany<Litter, $this> */
    public function litters(): HasMany
    {
        return $this->hasMany(Litter::class);
    }
}
