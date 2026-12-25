<?php

declare(strict_types=1);

namespace Modules\Billing\Domain;

enum SubscriptionStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Cancelled = 'cancelled';
}
