<?php

declare(strict_types=1);

namespace Modules\Geo\Domain;

use Modules\Shared\Domain\Model;
use Modules\Shared\Domain\ValueObjects\GeoPoint;
use Modules\Shared\Domain\ValueObjects\TranslatedText;

/**
 * An area inside a governorate.
 *
 * @property string $governorate_id
 * @property string $slug
 * @property TranslatedText $name
 * @property GeoPoint|null $location
 */
final class City extends Model
{
    protected function casts(): array
    {
        return ['name' => TranslatedText::class, 'location' => GeoPoint::class];
    }
}
