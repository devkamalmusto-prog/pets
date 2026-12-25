<?php

declare(strict_types=1);

namespace Modules\Directory\Domain;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Geo\Domain\HasAddress;
use Modules\Identity\Domain\User;
use Modules\Media\Domain\Media;
use Modules\Search\Domain\Searchable;
use Modules\Search\Domain\SearchEntry;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Concerns\HasRating;
use Modules\Shared\Domain\Contracts\Rated;
use Modules\Shared\Domain\Model;

/**
 * @property string $user_id
 * @property string $slug
 * @property string|null $specialty_id
 * @property string $license_number
 * @property string|null $about
 * @property string|null $phone
 * @property int|null $experience_years
 * @property int $followers_count
 * @property bool $takes_bookings
 * @property-read User $user
 * @property-read Specialty|null $specialty
 * @property-read Collection<int, Member> $memberships
 */
final class VetProfile extends Model implements Rated
{
    use Audited, HasAddress, HasRating, Reviewable, Searchable;

    protected function casts(): array
    {
        return ['takes_bookings' => 'boolean'];
    }

    public function ratingsLink(): string
    {
        return "/vets/{$this->slug}?tab=ratings";
    }

    public function mayAnswerRatings(string $userId): bool
    {
        return $userId === $this->user_id;
    }

    public function ratedPeople(): array
    {
        return [$this->user_id];
    }

    public function searchEntry(): ?SearchEntry
    {
        if (! $this->isApproved()) {
            return null;
        }

        return new SearchEntry(
            title: $this->user->name,
            link: "/vets/{$this->slug}",
            icon: 'stethoscope',
            subtitle: $this->specialty ? (string) $this->specialty->name : null,
            imageId: $this->user->avatar_id,
            words: [...array_values($this->specialty->name->values ?? []), $this->about, 'طبيب بيطري', 'دكتور', 'vet doctor'],
            governorateId: $this->governorate_id,
            cityId: $this->city_id,
            location: $this->location,
            verified: true,
            marks: [$this->takes_bookings ? 'bookable' : null],
            rating: $this->rating()['stars'] ?? null,
            at: $this->created_at,
        );
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Specialty, $this> */
    public function specialty(): BelongsTo
    {
        return $this->belongsTo(Specialty::class);
    }

    /** @return BelongsTo<Media, $this> */
    public function license(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    /**
     * Approved places where the vet works.
     *
     * @return HasMany<Member, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Member::class, 'user_id', 'user_id')
            ->whereNotNull('accepted_at')
            ->whereHas('organization', fn (Builder $q) => $q->where('status', ReviewStatus::Approved));
    }
}
