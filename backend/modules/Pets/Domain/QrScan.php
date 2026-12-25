<?php

declare(strict_types=1);

namespace Modules\Pets\Domain;

use Modules\Shared\Domain\Model;
use Modules\Shared\Domain\ValueObjects\GeoPoint;

/**
 * @property string $mode
 * @property GeoPoint|null $location
 */
final class QrScan extends Model
{
    protected function casts(): array
    {
        return ['location' => GeoPoint::class];
    }
}
