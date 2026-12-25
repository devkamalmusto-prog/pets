<?php

declare(strict_types=1);

namespace Modules\Emergency\Domain;

enum AlertStatus: string
{
    case Active = 'active';
    case Found = 'found';
    case Cancelled = 'cancelled';
}
