<?php

declare(strict_types=1);

namespace Modules\Community\Domain;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Geo\Domain\Governorate;
use Modules\Media\Domain\Media;
use Modules\Search\Domain\Searchable;
use Modules\Search\Domain\SearchEntry;
use Modules\Shared\Domain\Contracts\HasDependents;
use Modules\Shared\Domain\Model;
use Modules\Taxonomy\Domain\Species;

/**
 * People around one breed, species or city.
 *
 * @property string $created_by
 * @property string $name
 * @property string $slug
 * @property string|null $about
 * @property string|null $species_id
 * @property string|null $governorate_id
 * @property string|null $cover_id
 * @property int $members_count
 * @property-read Species|null $species
 * @property-read Governorate|null $governorate
 * @property-read Media|null $cover
 */
final class Group extends Model implements HasDependents
{
    use Searchable;

    protected $table = 'community_groups';

    public function dependents(): array
    {
        return ['posts'];
    }

    public function searchEntry(): SearchEntry
    {
        return new SearchEntry(
            title: $this->name,
            link: "/community/groups/{$this->slug}",
            icon: 'users',
            subtitle: $this->governorate ? (string) $this->governorate->name : null,
            imageId: $this->cover_id,
            words: [$this->about],
            speciesId: $this->species_id,
            governorateId: $this->governorate_id,
            at: $this->created_at,
        );
    }

    /** @return BelongsTo<Species, $this> */
    public function species(): BelongsTo
    {
        return $this->belongsTo(Species::class);
    }

    /** @return BelongsTo<Governorate, $this> */
    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    /** @return BelongsTo<Media, $this> */
    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    /** @return HasMany<Post, $this> */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }
}
