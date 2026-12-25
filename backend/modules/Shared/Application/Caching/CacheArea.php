<?php

declare(strict_types=1);

namespace Modules\Shared\Application\Caching;

/** The answers the platform keeps for a while. The team switches each one, sets how long it lives, and clears it. */
enum CacheArea: string
{
    case Site = 'site';
    case Overview = 'overview';
    case Search = 'search';
    case Options = 'options';
    case Cards = 'cards';
    /** Finished pages, kept by the web server. */
    case Pages = 'pages';
    /** Answers kept on phones, shown while a fresh one is on its way. */
    case App = 'app';

    public function seconds(): int
    {
        return match ($this) {
            self::Site, self::Pages => 60,
            self::Overview, self::Search => 30,
            self::Options => 86400,
            self::Cards => 600,
            self::App => 604800,
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Site => 'house',
            self::Overview => 'layout-dashboard',
            self::Search => 'search',
            self::Options => 'list-checks',
            self::Cards => 'id-card',
            self::Pages => 'globe',
            self::App => 'smartphone',
        };
    }
}
