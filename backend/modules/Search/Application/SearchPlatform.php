<?php

declare(strict_types=1);

namespace Modules\Search\Application;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Modules\Search\Domain\SearchDocument;
use Modules\Shared\Application\Caching\CacheArea;
use Modules\Shared\Application\Caching\PlatformCache;
use Modules\Shared\Application\TextNormalizer;
use Modules\Shared\Domain\ValueObjects\GeoPoint;

/** Word prefixes find exact matches, trigrams forgive typos, and distance breaks ties when a place is given. */
final class SearchPlatform
{
    /** A very common word matches a great many rows. Only this many are scored, which keeps the slowest search fast. */
    private const int MAX_SCORED = 3000;

    public function __construct(private readonly PlatformCache $cache, private readonly Synonyms $synonyms) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, SearchDocument> up to one row more than asked, to tell whether another page exists
     */
    public function page(string $term, array $filters, int $page, int $perPage): Collection
    {
        $words = TextNormalizer::normalize($term);
        $center = GeoPoint::fromArray($filters);
        $candidates = $this->matching($words, $filters)
            ->when($filters['type'] ?? null, fn (Builder $q, string $type) => $q->where('type', $type))
            ->when($center, fn (Builder $q, GeoPoint $c) => $q->orderByRaw('location <-> ST_GeogFromText(?)', [$c->toEwkt()]))
            ->limit(self::MAX_SCORED)
            ->select('id');
        $query = SearchDocument::query()->whereIn('id', $candidates)->with('image')->select('search_documents.*');
        $sort = $filters['sort'] ?? ($words === '' && $center !== null ? 'nearest' : 'best');
        match ($sort) {
            'newest' => $query->orderByDesc('born_at'),
            'rating' => $query->orderByRaw('rating DESC NULLS LAST'),
            'nearest' => $center === null ? null : $query->orderByRaw('location <-> ST_GeogFromText(?)', [$center->toEwkt()]),
            default => null,
        };

        if ($words !== '') {
            $query->selectRaw('ts_rank(vector, to_tsquery(\'simple\', ?)) * 2 + word_similarity(?, normalized) + is_verified::int * 0.1 + COALESCE(rating, 0) * 0.04 AS score', [$this->prefixes($words), $words])
                ->orderByDesc('score');
        }
        if ($center !== null) {
            $query->selectRaw('ROUND((ST_Distance(location, ST_GeogFromText(?)) / 1000)::numeric, 1)::float AS distance_km', [$center->toEwkt()])
                ->orderByRaw('distance_km ASC NULLS LAST');
        }

        return $query->orderByDesc('id')->offset(($page - 1) * $perPage)->limit($perPage + 1)->get();
    }

    /**
     * The records of one kind that match some words, for lists that have filters of their own.
     *
     * @return Builder<SearchDocument>
     */
    public function idsOf(string $type, string $term): Builder
    {
        return $this->matching(TextNormalizer::normalize($term), [])->where('type', $type)->limit(self::MAX_SCORED)->select('entity_id');
    }

    /**
     * How many results each kind has, for the tabs above the list.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, int>
     */
    public function counts(string $term, array $filters): array
    {
        $words = TextNormalizer::normalize($term);
        unset($filters['type'], $filters['page'], $filters['per_page'], $filters['q']);
        ksort($filters);

        return $this->cache->remember(CacheArea::Search, sha1($words.json_encode($filters)), fn (): array => $this->matching($words, $filters)
            ->toBase()->selectRaw('type, COUNT(*) AS total')->groupBy('type')->pluck('total', 'type')
            ->map(fn (mixed $total): int => (int) $total)->all());
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<SearchDocument>
     */
    private function matching(string $words, array $filters): Builder
    {
        return SearchDocument::query()
            ->when($words !== '', fn (Builder $q) => $q->where(fn (Builder $either) => $either
                ->whereRaw("vector @@ to_tsquery('simple', ?)", [$this->prefixes($words)])
                ->orWhereRaw('? <% normalized', [$words])))
            ->when($filters['species_id'] ?? null, fn (Builder $q, string $id) => $q->where('species_id', $id))
            ->when($filters['breed_id'] ?? null, fn (Builder $q, string $id) => $q->where('breed_id', $id))
            ->when($filters['marks'] ?? null, fn (Builder $q, array $marks) => $q->whereJsonContains('marks', array_values($marks)))
            ->when($filters['rating'] ?? null, fn (Builder $q, mixed $least) => $q->where('rating', '>=', (int) $least))
            ->when($filters['governorate_id'] ?? null, fn (Builder $q, string $id) => $q->where('governorate_id', $id))
            ->when($filters['city_id'] ?? null, fn (Builder $q, string $id) => $q->where('city_id', $id))
            ->when(filter_var($filters['verified'] ?? false, FILTER_VALIDATE_BOOL), fn (Builder $q) => $q->where('is_verified', true))
            ->when(isset($filters['km']) ? GeoPoint::fromArray($filters) : null, fn (Builder $q, GeoPoint $center) => $q->whereRaw(
                'ST_DWithin(location, ST_GeogFromText(?), ?)', [$center->toEwkt(), (float) $filters['km'] * 1000],
            ));
    }

    /** "لولو قط" becomes "(لولو:*) & (قط:* | هر:*)". The words hold letters and digits only, so nothing needs escaping. */
    private function prefixes(string $words): string
    {
        $any = static fn (string $phrase): string => '('.implode(' <-> ', array_map(static fn (string $part): string => $part.':*', explode(' ', $phrase))).')';

        return implode(' & ', array_map(fn (string $word): string => '('.implode(' | ', array_map($any, $this->synonyms->of($word))).')', explode(' ', $words)));
    }
}
