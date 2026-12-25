<?php

declare(strict_types=1);

namespace Modules\Hosting\Domain;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Geo\Domain\HasAddress;
use Modules\Identity\Domain\User;
use Modules\Identity\Domain\UserStatus;
use Modules\Media\Domain\HasAttachments;
use Modules\Search\Domain\Searchable;
use Modules\Search\Domain\SearchEntry;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Concerns\HasRating;
use Modules\Shared\Domain\Contracts\Rated;
use Modules\Shared\Domain\Model;

/**
 * A person who takes care of other people's pets for some days, for money or as a kindness.
 *
 * @property string $user_id
 * @property bool $is_open
 * @property string|null $about
 * @property list<string> $species the kinds they take; empty means any
 * @property list<string> $comforts
 * @property int $max_pets
 * @property int|null $price_per_day null means free
 * @property-read User $user
 */
final class HostProfile extends Model implements Rated
{
    use Audited, HasAddress, HasAttachments, HasRating, Searchable;

    public const array COMFORTS = ['garden', 'no_pets', 'no_children', 'gives_medicine', 'picks_up', 'always_home'];

    protected function casts(): array
    {
        return ['is_open' => 'boolean', 'species' => 'array', 'comforts' => 'array'];
    }

    /** @param Builder<HostProfile> $query */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->where('is_open', true)->whereRelation('user', 'status', UserStatus::Active);
    }

    public function ratingsLink(): string
    {
        return "/hosts/{$this->user->slug}";
    }

    public function mayAnswerRatings(string $userId): bool
    {
        return $this->user_id === $userId;
    }

    public function ratedPeople(): array
    {
        return [$this->user_id];
    }

    public function searchEntry(): ?SearchEntry
    {
        if (! $this->is_open) {
            return null;
        }

        return new SearchEntry(
            title: $this->user->name,
            link: "/hosts/{$this->user->slug}",
            icon: 'house',
            subtitle: $this->governorate ? (string) $this->governorate->name : null,
            imageId: $this->user->avatar_id,
            words: [$this->about, 'استضافة', 'pet sitter host'],
            governorateId: $this->governorate_id,
            cityId: $this->city_id,
            location: $this->location,
            marks: [...$this->comforts, $this->price_per_day === null ? 'free' : null],
            rating: $this->rating()['stars'] ?? null,
            at: $this->created_at,
        );
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
