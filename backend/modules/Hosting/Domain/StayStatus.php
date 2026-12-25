<?php

declare(strict_types=1);

namespace Modules\Hosting\Domain;

enum StayStatus: string
{
    /** A call anyone may answer. */
    case Open = 'open';
    /** The owner asked, the host answers. */
    case Asked = 'asked';
    /** The host offered, the owner answers. */
    case Offered = 'offered';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Cancelled = 'cancelled';
    case Returned = 'returned';
    /** A call that found its host. */
    case Settled = 'settled';

    /** Still going to happen, or happening. */
    public const array LIVE = [self::Open, self::Asked, self::Offered, self::Accepted];
}
