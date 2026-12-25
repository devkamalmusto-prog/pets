<?php

declare(strict_types=1);

namespace Modules\Community\Application;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Community\Domain\Post;
use Modules\Identity\Domain\User;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Settings\SettingGroup;
use Modules\Shared\Application\Settings\Settings;

/**
 * Puts the posts a person cares about first.
 *
 * A post earns points for being fresh, for the talk around it, for coming from someone (or a pet, a place, a group) the reader
 * follows, for being about the kind of animal they keep, for being written near them and for having photos. It loses points once
 * they have seen it, and each further post by the same author counts for less, so no one fills the page alone.
 * The team sets every weight in the control center.
 */
final class RankPosts
{
    /** Only the newest posts of the window are scored, so the feed costs the same however many posts there are. */
    private const int MOST_SCORED = 600;

    private const array WEIGHTS = ['fresh' => 30, 'talk' => 12, 'follows' => 18, 'kind' => 10, 'near' => 6, 'photos' => 4, 'seen' => 25, 'spread' => 7];

    private const array PERIODS = ['day' => 1, 'week' => 7, 'month' => 30, 'year' => 365];

    public function __construct(private readonly Feed $feed, private readonly Settings $settings) {}

    public static function settings(): SettingGroup
    {
        return new SettingGroup('feed', 'list-filter', static fn (): array => [
            ...array_map(static fn (string $key): Field => Field::number($key, 0, 100)->required()->default(self::WEIGHTS[$key]), array_keys(self::WEIGHTS)),
            Field::number('half_life_hours', 1, 720)->required()->default(48),
            Field::number('window_days', 1, 365)->required()->default(60),
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{posts: Collection<int, Post>, next: string|null}
     */
    public function page(?User $reader, array $filters, ?string $cursor, int $perPage): array
    {
        [$at, $offset] = $this->position($cursor);
        $top = ($filters['sort'] ?? null) === 'top';
        $since = $at->subDays($top ? self::PERIODS[$filters['period'] ?? 'week'] : $this->settings->int('feed.window_days'));
        $candidates = $this->feed->query($reader, $filters)->where('posts.created_at', '<=', $at)->where('posts.created_at', '>', $since)
            ->setEagerLoads([])->limit(self::MOST_SCORED);

        $scored = DB::query()->fromSub($candidates, 'p')->select('p.id', 'p.author_id');
        $top ? $scored->selectRaw('(p.reactions_count + 2 * p.comments_count)::float AS score') : $this->score($scored, $reader, $at);
        $ordered = DB::query()->fromSub($scored, 's')
            ->orderByRaw('s.score - ? * (ROW_NUMBER() OVER (PARTITION BY s.author_id ORDER BY s.score DESC, s.id DESC) - 1) DESC', [$top ? 0 : $this->settings->int('feed.spread')])
            ->orderByDesc('s.id')->offset($offset)->limit($perPage + 1)->pluck('s.id')->all();

        $ids = array_slice($ordered, 0, $perPage);
        $places = array_flip($ids);
        $posts = $this->feed->visibleTo($reader)->with(Feed::RELATIONS)->findMany($ids)->sortBy(static fn (Post $post): int => $places[$post->id])->values();

        return ['posts' => $posts, 'next' => count($ordered) > $perPage ? $this->cursor($at, $offset + $perPage) : null];
    }

    private function score(Builder $query, ?User $reader, CarbonImmutable $at): void
    {
        $weight = fn (string $key): int => $this->settings->int("feed.{$key}");
        $sql = '? * EXP(-EXTRACT(EPOCH FROM (?::timestamptz - p.created_at)) / (3600.0 * ?))'
            .' + ? * LN(1 + p.reactions_count + 2 * p.comments_count) / 3'
            ." + ? * EXISTS (SELECT 1 FROM media m WHERE m.attachable_type = 'post' AND m.attachable_id = p.id AND m.deleted_at IS NULL)::int";
        $values = [$weight('fresh'), $at, $weight('half_life_hours'), $weight('talk'), $weight('photos')];

        if ($reader !== null) {
            $sql .= ' + ? * (EXISTS (SELECT 1 FROM follows f WHERE f.user_id = ? AND f.target_id IN (p.author_id, p.organization_id))'
                .' OR EXISTS (SELECT 1 FROM group_members g WHERE g.user_id = ? AND g.group_id = p.group_id)'
                .' OR EXISTS (SELECT 1 FROM post_pets pp JOIN follows f ON f.target_id = pp.pet_id WHERE pp.post_id = p.id AND f.user_id = ?))::int'
                .' + ? * EXISTS (SELECT 1 FROM post_pets pp JOIN pets a ON a.id = pp.pet_id WHERE pp.post_id = p.id'
                .' AND a.species_id IN (SELECT species_id FROM pets WHERE owner_id = ? AND deleted_at IS NULL))::int'
                .' + ? * EXISTS (SELECT 1 FROM users u WHERE u.id = p.author_id AND u.governorate_id = ?)::int'
                .' - ? * EXISTS (SELECT 1 FROM post_marks k WHERE k.post_id = p.id AND k.user_id = ? AND k.seen_at < ?)::int';
            $values = [...$values, $weight('follows'), $reader->id, $reader->id, $reader->id, $weight('kind'), $reader->id,
                $weight('near'), $reader->governorate_id, $weight('seen'), $reader->id, $at];
        }
        $query->selectRaw("({$sql})::float AS score", $values);
    }

    /** The first page fixes a moment, and the next ones keep to it: new posts and new "seen" marks do not shift the list. */
    private function cursor(CarbonImmutable $at, int $offset): string
    {
        return rtrim(strtr(base64_encode("{$at->getTimestampMs()}:{$offset}"), '+/', '-_'), '=');
    }

    /** @return array{CarbonImmutable, int} */
    private function position(?string $cursor): array
    {
        if ($cursor !== null && preg_match('/^(\d{13}):(\d{1,4})$/', (string) base64_decode(strtr($cursor, '-_', '+/')), $parts) === 1) {
            return [CarbonImmutable::createFromTimestampMs((int) $parts[1], config('app.timezone')), (int) $parts[2]];
        }

        return [CarbonImmutable::now(), 0];
    }
}
