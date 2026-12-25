<?php

declare(strict_types=1);

namespace Modules\Shared\Application\Reference;

use Modules\Shared\Application\Caching\CacheArea;
use Modules\Shared\Application\Caching\PlatformCache;
use Modules\Shared\Application\TextNormalizer;
use Modules\Shared\Domain\Model;
use Modules\Shared\Domain\ValueObjects\TranslatedText;

/** Feeds every drop-down of the platform. A whole small list is cached per language, then filtered in memory. */
final class ReferenceOptions
{
    private const int LIMIT = 500;

    public function __construct(private readonly PlatformCache $cache) {}

    /** @return list<array<string, mixed>> */
    public function get(ReferenceList $list, ?string $parent = null, ?string $term = null): array
    {
        $options = $this->all($list, $parent);

        if ($term === null) {
            return $options;
        }

        $needle = TextNormalizer::normalize($term);

        return array_values(array_filter(
            $options,
            static fn (array $option): bool => str_contains(TextNormalizer::normalize((string) $option['label']), $needle),
        ));
    }

    /** The site shows these names on every page, so its kept pages go too. */
    public function forget(): void
    {
        $this->cache->clear(CacheArea::Options, CacheArea::Site, CacheArea::Pages, CacheArea::Cards);
    }

    /** @return list<array<string, mixed>> */
    private function all(ReferenceList $list, ?string $parent): array
    {
        return $this->cache->remember(CacheArea::Options, implode(':', [$list->key(), app()->getLocale(), $parent ?? '-']), function () use ($list, $parent): array {
            $query = $list->options()->limit(self::LIMIT);

            if ($parent !== null && $list->parent() !== null) {
                $query->where($list->parent(), $parent);
            }
            foreach ($list->order() as $column => $direction) {
                $query->orderBy($column, $direction);
            }

            return array_map(fn (Model $row): array => $this->option($list, $row), array_values($query->get()->all()));
        });
    }

    /** @return array<string, mixed> */
    private function option(ReferenceList $list, Model $row): array
    {
        $option = ['value' => $row->getKey(), 'label' => (string) $row->getAttribute($list->label())];

        if ($list->parent() !== null) {
            $option['parent'] = $row->getAttribute($list->parent());
        }
        foreach ($list->optionColumns() as $column) {
            $value = $row->getAttribute($column);
            $option[$column] = match (true) {
                $value instanceof TranslatedText => (string) $value,
                is_object($value) && method_exists($value, 'toArray') => $value->toArray(),
                default => $value,
            };
        }

        return $option;
    }
}
