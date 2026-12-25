<?php

declare(strict_types=1);

namespace Modules\Shared\Application\Settings;

use Illuminate\Support\Facades\Cache;

/** Changes with every change of settings, words, app versions or caches, so the site and the apps know when to ask again. */
final class PlatformVersion
{
    private const string CACHE = 'platform-version';

    public static function now(): string
    {
        return (string) Cache::get(self::CACHE, '0');
    }

    public static function bump(): void
    {
        Cache::forever(self::CACHE, (string) now()->getTimestampMs());
    }
}
