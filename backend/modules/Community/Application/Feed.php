<?php

declare(strict_types=1);

namespace Modules\Community\Application;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Community\Domain\Post;
use Modules\Community\Domain\Visibility;
use Modules\Identity\Domain\User;

final class Feed
{
    /** Everything a post card shows, loaded in one go. */
    public const array RELATIONS = ['author.avatar', 'organization.logo', 'group', 'pets.species', 'pets.breed', 'pets.photo', 'attachments'];

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Post>
     */
    public function query(?User $reader, array $filters = []): Builder
    {
        return $this->visibleTo($reader)
            ->when($filters['group'] ?? null, fn (Builder $q, string $slug) => $q->whereRelation('group', 'slug', $slug))
            ->when($filters['pet'] ?? null, fn (Builder $q, string $slug) => $q->whereRelation('pets', 'slug', $slug))
            ->when($filters['author'] ?? null, fn (Builder $q, string $slug) => $q->whereNull('organization_id')->whereRelation('author', 'slug', $slug))
            ->when($filters['organization'] ?? null, fn (Builder $q, string $slug) => $q->whereRelation('organization', 'slug', $slug))
            ->when($filters['species_id'] ?? null, fn (Builder $q, string $id) => $q->whereRelation('pets', 'species_id', $id))
            ->when($reader && ($filters['following'] ?? false), fn (Builder $q) => $this->followedBy($q, (string) $reader?->id))
            ->with(self::RELATIONS)
            ->orderByDesc('posts.id');
    }

    /** @return Builder<Post> */
    public function visibleTo(?User $reader): Builder
    {
        $query = Post::query()->select('posts.*');

        if ($reader === null) {
            return $query->where('visibility', Visibility::Everyone);
        }

        return $query
            ->selectRaw('EXISTS (SELECT 1 FROM post_reactions r WHERE r.post_id = posts.id AND r.user_id = ?) AS reacted', [$reader->id])
            ->where(fn (Builder $q) => $q
                ->where('visibility', Visibility::Everyone)
                ->orWhere('author_id', $reader->id)
                ->orWhereExists(fn ($follow) => $follow->selectRaw('1')->from('follows')
                    ->where('user_id', $reader->id)->where('target_type', 'user')->whereColumn('target_id', 'posts.author_id')));
    }

    /** @param Builder<Post> $query */
    private function followedBy(Builder $query, string $userId): void
    {
        $targets = static fn (string $type) => DB::table('follows')->select('target_id')->where('user_id', $userId)->where('target_type', $type);

        $query->where(fn (Builder $q) => $q
            ->whereIn('author_id', $targets('user'))
            ->orWhereIn('organization_id', $targets('organization'))
            ->orWhereIn('posts.id', fn ($pets) => $pets->select('post_id')->from('post_pets')->whereIn('pet_id', $targets('pet')))
            ->orWhereIn('group_id', fn ($groups) => $groups->select('group_id')->from('group_members')->where('user_id', $userId)));
    }
}
