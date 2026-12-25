<?php

declare(strict_types=1);

namespace Modules\Directory\Domain;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Identity\Domain\User;
use Modules\Media\Domain\Media;
use Modules\Search\Domain\Searchable;
use Modules\Search\Domain\SearchEntry;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Concerns\HasRating;
use Modules\Shared\Domain\Contracts\HasDependents;
use Modules\Shared\Domain\Contracts\Rated;
use Modules\Shared\Domain\Model;

/**
 * @property string $created_by
 * @property OrganizationKind $kind
 * @property string $name
 * @property string $slug
 * @property string|null $about
 * @property string|null $logo_id
 * @property string|null $cover_id
 * @property string|null $license_id
 * @property string|null $phone
 * @property string|null $whatsapp
 * @property string|null $email
 * @property string|null $website
 * @property string|null $license_number
 * @property list<string>|null $services
 * @property bool $is_emergency
 * @property int $followers_count
 * @property bool $takes_bookings
 * @property-read Collection<int, Branch> $branches
 * @property-read Collection<int, Member> $members
 * @property-read Branch|null $mainBranch
 * @property-read Media|null $logo
 * @property-read Media|null $cover
 */
final class Organization extends Model implements HasDependents, Rated
{
    use Audited, HasRating, Reviewable, Searchable;

    protected function casts(): array
    {
        return ['kind' => OrganizationKind::class, 'services' => 'array', 'is_emergency' => 'boolean', 'takes_bookings' => 'boolean'];
    }

    public function dependents(): array
    {
        return ['members', 'branches'];
    }

    public function ratingsLink(): string
    {
        return "/directory/{$this->slug}?tab=ratings";
    }

    public function mayAnswerRatings(string $userId): bool
    {
        return in_array($userId, $this->team(WorkAbility::Chat), true);
    }

    public function ratedPeople(): array
    {
        return $this->team(WorkAbility::Settings);
    }

    /** @return list<string> ids of the people in the place who may do that */
    public function team(WorkAbility $ability): array
    {
        return array_values($this->members->filter(fn (Member $member): bool => $member->can($ability))->pluck('user_id')->all());
    }

    public function searchEntry(): ?SearchEntry
    {
        if (! $this->isApproved()) {
            return null;
        }

        $branch = $this->mainBranch;

        return new SearchEntry(
            title: $this->name,
            link: "/directory/{$this->slug}",
            icon: $this->kind->icon(),
            subtitle: $branch === null ? null : implode('، ', array_filter([(string) $branch->governorate?->name, (string) $branch->city?->name])),
            imageId: $this->logo_id,
            words: [__("directory::enums.kind.{$this->kind->value}", locale: 'ar'), __("directory::enums.kind.{$this->kind->value}", locale: 'en'), $this->about],
            governorateId: $branch?->governorate_id,
            cityId: $branch?->city_id,
            location: $branch?->location,
            verified: true,
            marks: [$this->kind->value, $this->is_emergency ? 'emergency' : null, $this->takes_bookings ? 'bookable' : null],
            rating: $this->rating()['stars'] ?? null,
            at: $this->created_at,
        );
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<Branch, $this> */
    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class)->orderByDesc('is_main')->orderBy('id');
    }

    /** @return HasOne<Branch, $this> */
    public function mainBranch(): HasOne
    {
        return $this->hasOne(Branch::class)->where('is_main', true);
    }

    /** @return HasMany<Member, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }

    /** @return BelongsTo<Media, $this> */
    public function logo(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    /** @return BelongsTo<Media, $this> */
    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    /** @return BelongsTo<Media, $this> */
    public function license(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }
}
