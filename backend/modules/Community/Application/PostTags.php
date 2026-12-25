<?php

declare(strict_types=1);

namespace Modules\Community\Application;

use Illuminate\Support\Facades\DB;
use Modules\Shared\Application\Caching\CacheArea;
use Modules\Shared\Application\Caching\PlatformCache;
use Modules\Shared\Application\TextNormalizer;

/** Words written with # gather posts about one thing. */
final class PostTags
{
    private const int MOST = 10;

    public function __construct(private readonly PlatformCache $cache) {}

    /** @return list<string> */
    public static function in(string $text): array
    {
        preg_match_all('/#([\p{L}\p{N}_]{2,40})/u', $text, $found);

        return array_slice(array_values(array_unique(array_filter(array_map(self::clean(...), $found[1])))), 0, self::MOST);
    }

    public static function clean(string $tag): string
    {
        return str_replace(' ', '_', TextNormalizer::normalize(str_replace('_', ' ', $tag)));
    }

    /** @return list<array{tag: string, posts: int}> what people talk about these two weeks */
    public function trending(): array
    {
        return $this->cache->remember(CacheArea::Overview, 'post-tags', static fn (): array => array_values(DB::table('posts')
            ->crossJoin(DB::raw('jsonb_array_elements_text(posts.tags) AS tag'))
            ->where('visibility', 'everyone')->whereNull('deleted_at')->where('created_at', '>', now()->subWeeks(2))
            ->selectRaw('tag, COUNT(*) AS posts')->groupBy('tag')->orderByDesc('posts')->orderBy('tag')->limit(12)->get()
            ->map(static fn (object $row): array => ['tag' => (string) $row->tag, 'posts' => (int) $row->posts])->all()));
    }
}
