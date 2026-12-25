<?php

declare(strict_types=1);

namespace Modules\Community\Application;

use Illuminate\Database\Eloquent\Builder;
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

    /**
     * Posts by people, organizations, pets and groups the reader follows. Each list is read once, as an array,
     * so every branch can use an index.
     *
     * @param  Builder<Post>  $query
     */
    private function followedBy(Builder $query, string $userId): void
    {
        $followed = 'ANY(ARRAY(SELECT target_id FROM follows WHERE user_id = ? AND target_type = ?))';

        $query->where(fn (Builder $q) => $q
            ->whereRaw("posts.author_id = {$followed}", [$userId, 'user'])
            ->orWhereRaw("posts.organization_id = {$followed}", [$userId, 'organization'])
            ->orWhereRaw("posts.id = ANY(ARRAY(SELECT post_id FROM post_pets WHERE pet_id = {$followed}))", [$userId, 'pet'])
            ->orWhereRaw('posts.group_id = ANY(ARRAY(SELECT group_id FROM group_members WHERE user_id = ?))', [$userId]));
    }
}
