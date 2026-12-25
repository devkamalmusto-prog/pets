<?php

declare(strict_types=1);

namespace Modules\Shared\Application;

use Illuminate\Support\Carbon;

/** A translated sentence in which days read the way people say them, whatever language the reader has. */
final class Say
{
    /** Month names as they are said in Syria. */
    private const array SPOKEN = ['ar' => 'ar_SY'];

    /** @param array<string, mixed> $params */
    public static function in(string $key, array $params, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return __($key, array_map(static fn (mixed $value): mixed => self::isDay($value) ? self::day($value, $locale) : $value, $params), $locale);
    }

    public static function day(string $day, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return Carbon::parse($day)->settings(['locale' => self::SPOKEN[$locale] ?? $locale])->isoFormat('D MMMM YYYY');
    }

    /** @phpstan-assert-if-true string $value */
    private static function isDay(mixed $value): bool
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1;
    }
}
