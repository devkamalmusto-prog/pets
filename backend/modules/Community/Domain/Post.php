<?php

declare(strict_types=1);

namespace Modules\Community\Domain;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Modules\Directory\Domain\Organization;
use Modules\Identity\Domain\User;
use Modules\Media\Domain\HasAttachments;
use Modules\Pets\Domain\Pet;
use Modules\Search\Domain\Searchable;
use Modules\Search\Domain\SearchEntry;
use Modules\Shared\Domain\Contracts\Reportable;
use Modules\Shared\Domain\Model;

/**
 * @property string $author_id
 * @property string|null $organization_id
 * @property string|null $group_id
 * @property string $body
 * @property Visibility $visibility
 * @property list<string> $tags
 * @property int $reactions_count
 * @property int $comments_count
 * @property-read User $author
 * @property-read Organization|null $organization
 * @property-read Group|null $group
 * @property-read Collection<int, Pet> $pets
 */
final class Post extends Model implements Reportable
{
    use HasAttachments, Searchable;

    protected function casts(): array
    {
        return ['visibility' => Visibility::class, 'tags' => 'array'];
    }

    public function searchEntry(): ?SearchEntry
    {
        if ($this->visibility !== Visibility::Everyone) {
            return null;
        }

        return new SearchEntry(
            title: Str::limit($this->body, 90),
            link: "/community/{$this->id}",
            icon: 'message-circle-heart',
            subtitle: $this->organization->name ?? $this->author->name,
            imageId: $this->attachments->first()?->id,
            words: [$this->body, ...$this->pets->map(fn (Pet $pet): string => $pet->name)->values()->all()],
            speciesId: $this->pets->first()?->species_id,
            marks: [$this->attachments->isEmpty() ? null : 'photos'],
            at: $this->created_at,
        );
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<Group, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /** @return BelongsToMany<Pet, $this> */
    public function pets(): BelongsToMany
    {
        return $this->belongsToMany(Pet::class, 'post_pets');
    }

    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function reportedText(): string
    {
        return $this->body;
    }

    /** Posts and comments are out in the open. */
    public function isSeenBy(string $userId): bool
    {
        return true;
    }

    public function takeDown(): void
    {
        $this->delete();
    }
}
