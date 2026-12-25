<?php

declare(strict_types=1);

namespace Modules\Occasions\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Geo\Domain\HasAddress;
use Modules\Identity\Domain\User;
use Modules\Media\Domain\Media;
use Modules\Pets\Domain\Pet;
use Modules\Search\Domain\Searchable;
use Modules\Search\Domain\SearchEntry;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Model;

/**
 * A meeting between pets: a marriage, a walk, a birthday. One pet hosts it, the others are guests.
 *
 * @property string $slug
 * @property string $host_pet_id
 * @property OccasionKind $kind
 * @property string $title
 * @property string|null $about
 * @property string|null $photo_id
 * @property CarbonImmutable $starts_at
 * @property bool $is_public
 * @property int|null $max_guests
 * @property int $guests_count
 * @property CarbonImmutable|null $cancelled_at
 * @property CarbonImmutable|null $reminded_at
 * @property-read Pet $host
 * @property-read Media|null $photo
 */
final class Occasion extends Model
{
    use Audited, HasAddress, Searchable;

    protected function casts(): array
    {
        return [
            'kind' => OccasionKind::class,
            'starts_at' => 'immutable_datetime',
            'is_public' => 'boolean',
            'cancelled_at' => 'immutable_datetime',
            'reminded_at' => 'immutable_datetime',
        ];
    }

    public function isOpen(): bool
    {
        return $this->cancelled_at === null && $this->starts_at->isFuture();
    }

    public function isFull(): bool
    {
        return $this->max_guests !== null && $this->guests_count >= $this->max_guests;
    }

    public function searchEntry(): ?SearchEntry
    {
        if (! $this->is_public || ! $this->isOpen()) {
            return null;
        }

        return new SearchEntry(
            title: $this->title,
            link: "/occasions/{$this->slug}",
            icon: $this->kind->icon(),
            subtitle: $this->governorate ? (string) $this->governorate->name : null,
            imageId: $this->photo_id,
            words: [$this->about, $this->host->name],
            speciesId: $this->host->species_id,
            governorateId: $this->governorate_id,
            cityId: $this->city_id,
            marks: [$this->kind->value],
            at: $this->starts_at,
        );
    }

    /**
     * Hosted by, or shared with, a pet of this person.
     *
     * @param  Builder<Occasion>  $query
     */
    #[Scope]
    protected function about(Builder $query, User $user): void
    {
        $query->where(fn (Builder $q) => $q
            ->whereHas('host', fn (Builder $pet) => $pet->managedBy($user))
            ->orWhereHas('guests', fn (Builder $guest) => $guest->whereHas('pet', fn (Builder $pet) => $pet->managedBy($user))));
    }

    /**
     * Open to everyone, or already shared with this person.
     *
     * @param  Builder<Occasion>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        $query->where(fn (Builder $q) => $q->where('is_public', true)->orWhere(fn (Builder $own) => $own->about($user)));
    }

    /** @param Builder<Occasion> $query */
    #[Scope]
    protected function upcoming(Builder $query): void
    {
        $query->whereNull('cancelled_at')->where('starts_at', '>=', now());
    }

    /** @return BelongsTo<Pet, $this> */
    public function host(): BelongsTo
    {
        return $this->belongsTo(Pet::class, 'host_pet_id');
    }

    /** @return HasMany<Guest, $this> */
    public function guests(): HasMany
    {
        return $this->hasMany(Guest::class);
    }

    /** @return BelongsTo<Media, $this> */
    public function photo(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }
}
