<?php

declare(strict_types=1);

namespace Modules\Search\Application;

use Modules\Search\Domain\Synonym;
use Modules\Shared\Application\Caching\CacheArea;
use Modules\Shared\Application\Caching\PlatformCache;
use Modules\Shared\Application\TextNormalizer;

/** People call a cat by many names. The team keeps the groups of names in its lists. */
final class Synonyms
{
    public function __construct(private readonly PlatformCache $cache) {}

    /** @return list<string> the word itself first, then everything that means the same */
    public function of(string $word): array
    {
        return $this->groups()[$word] ?? [$word];
    }

    /** @return array<string, list<string>> */
    private function groups(): array
    {
        return $this->cache->remember(CacheArea::Options, 'search-synonyms', static function (): array {
            $groups = [];
            foreach (Synonym::query()->pluck('words') as $line) {
                $words = array_values(array_unique(array_filter(array_map(TextNormalizer::normalize(...), preg_split('/[,،]/u', $line) ?: []))));
                foreach ($words as $word) {
                    $groups[$word] = array_values(array_unique([$word, ...$groups[$word] ?? [], ...$words]));
                }
            }

            return $groups;
        });
    }
}
