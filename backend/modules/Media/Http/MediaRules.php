<?php

declare(strict_types=1);

namespace Modules\Media\Http;

use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;
use Modules\Media\Domain\MediaCollection;

/** A form may only use files that the same person uploaded for the same purpose, or files its record already has. */
final class MediaRules
{
    /**
     * @param  string|null  ...$kept  files the record already has. Whoever takes it over may keep them.
     * @return list<mixed>
     */
    public static function one(MediaCollection $collection, ?string $uploaderId, ?string ...$kept): array
    {
        $kept = array_values(array_filter($kept));

        return ['nullable', 'uuid', Rule::exists('media', 'id')
            ->where(fn (Builder $query) => $query->whereIn('id', $kept)->orWhere(
                fn (Builder $query) => $query->where('collection', $collection->value)->where('uploader_id', $uploaderId),
            ))
            ->withoutTrashed()];
    }

    /** @return array<string, mixed> */
    public static function many(string $field, MediaCollection $collection, ?string $uploaderId, int $max = 6): array
    {
        return [$field => ['nullable', 'array', "max:{$max}"], $field.'.*' => ['distinct', ...self::one($collection, $uploaderId)]];
    }
}
