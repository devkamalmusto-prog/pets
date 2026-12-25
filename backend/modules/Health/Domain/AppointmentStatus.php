<?php

declare(strict_types=1);

namespace Modules\Health\Domain;

enum AppointmentStatus: string
{
    case Scheduled = 'scheduled';
    case Done = 'done';
    case Cancelled = 'cancelled';
}
