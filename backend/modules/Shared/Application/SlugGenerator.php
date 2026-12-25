<?php

declare(strict_types=1);

namespace Modules\Shared\Application;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Slugs come from the server only. Arabic letters are kept: they read well and rank well. */
final class SlugGenerator
{
    private const int MAX = 60;

    /** @param class-string<Model> $model */
    public function for(string $model, string ...$parts): string
    {
        $base = Str::limit($this->clean(implode(' ', array_filter($parts))), self::MAX, '');
        $base = trim($base, '-') ?: Str::lower(Str::random(8));

        /** @var Builder<Model> $query */
        $query = $model::query()->withoutGlobalScopes();

        return $query->where('slug', $base)->exists() ? $base.'-'.Str::lower(Str::random(5)) : $base;
    }

    private function clean(string $text): string
    {
        $plain = (string) preg_replace('/[\x{064B}-\x{0652}\x{0640}]/u', '', mb_strtolower($text));

        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', '-', $plain), '-');
    }
}
