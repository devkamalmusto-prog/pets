<?php

declare(strict_types=1);

namespace Modules\Directory\Domain;

enum ReviewStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
