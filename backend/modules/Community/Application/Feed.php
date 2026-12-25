<?php

declare(strict_types=1);

namespace Modules\Community\Application;

use Illuminate\Database\Eloquent\Builder;
use Modules\Community\Domain\Post;
use Modules\Community\Domain\Visibility;
use Modules\Identity\Application\Blocks;
use Modules\Identity\Domain\User;
use Modules\Search\Application\SearchPlatform;

/** Which posts a reader may see, and the filters every list of posts shares. RankPosts decides their order. */
final class Feed
{
    /** Everything a post card shows, loaded in one go. */
    public const array RELATIONS = ['author.avatar', 'organization.logo', 'group', 'pets.species', 'pets.breed', 'pets.photo', 'attachments'];

    public function __construct(private readonly SearchPlatform $search) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Post>
     */
    public function query(?User $reader, array $filters = []): Builder
    {
        $on = static fn (string $key): bool => filter_var($filters[$key] ?? false, FILTER_VALIDATE_BOOL);

        return $this->visibleTo($reader)
            ->when($filters['group'] ?? null, fn (Builder $q, string $slug) => $q->whereRelation('group', 'slug', $slug))
            ->when($filters['pet'] ?? null, fn (Builder $q, string $slug) => $q->whereRelation('pets', 'slug', $slug))
            ->when($filters['author'] ?? null, fn (Builder $q, string $slug) => $q->whereNull('posts.organization_id')->whereRelation('author', 'slug', $slug))
            ->when($filters['organization'] ?? null, fn (Builder $q, string $slug) => $q->whereRelation('organization', 'slug', $slug))
            ->when($filters['species_id'] ?? null, fn (Builder $q, string $id) => $q->whereRelation('pets', 'species_id', $id))
            ->when($filters['governorate_id'] ?? null, fn (Builder $q, string $id) => $q->whereRelation('author', 'governorate_id', $id))
            ->when($filters['tag'] ?? null, fn (Builder $q, string $tag) => $q->whereJsonContains('posts.tags', PostTags::clean($tag)))
            ->when($filters['q'] ?? null, fn (Builder $q, string $term) => $q->whereIn('posts.id', $this->search->idsOf('post', $term)))
            ->when($on('photos'), fn (Builder $q) => $q->whereHas('attachments'))
            ->when($reader && $on('following'), fn (Builder $q) => $this->followedBy($q, (string) $reader?->id))
            ->when($reader && $on('saved'), fn (Builder $q) => $q->whereExists(fn ($mark) => $mark->selectRaw('1')->from('post_marks')
                ->where('user_id', $reader?->id)->whereColumn('post_id', 'posts.id')->whereNotNull('saved_at')))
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
            ->selectRaw('EXISTS (SELECT 1 FROM post_marks k WHERE k.post_id = posts.id AND k.user_id = ? AND k.saved_at IS NOT NULL) AS saved', [$reader->id])
            ->where(fn (Builder $q) => $q
                ->where('visibility', Visibility::Everyone)
                ->orWhere('author_id', $reader->id)
                ->orWhereExists(fn ($follow) => $follow->selectRaw('1')->from('follows')
                    ->where('user_id', $reader->id)->where('target_type', 'user')->whereColumn('target_id', 'posts.author_id')))
            ->whereNotExists(fn ($mark) => $mark->selectRaw('1')->from('post_marks')->where('user_id', $reader->id)->whereColumn('post_id', 'posts.id')->where('is_hidden', true))
            ->tap(fn (Builder $q) => Blocks::hide($q->getQuery(), $reader->id, 'posts.author_id'));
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
