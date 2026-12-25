<?php

declare(strict_types=1);

namespace Modules\Control\Domain;

/** What a phone may do with the version it has. */
enum AppState: string
{
    case Current = 'current';
    case Update = 'update';
    case Stopped = 'stopped';
}
