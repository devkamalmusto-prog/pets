<?php

declare(strict_types=1);

namespace Modules\Pets\Domain;

enum PetStatus: string
{
    case Active = 'active';
    case InCare = 'in_care';
    case ForAdoption = 'for_adoption';
    case Traveling = 'traveling';
    case Lost = 'lost';
    case Memorial = 'memorial';

    /** States an owner switches by hand. "Lost" and "in care" follow from a report and a care stay. */
    public static function manual(): array // @phpstan-ignore missingType.iterableValue
    {
        return [self::Active, self::ForAdoption, self::Traveling, self::Memorial];
    }

    public function audience(): CardAudience
    {
        return match ($this) {
            self::Lost => CardAudience::Emergency,
            self::ForAdoption => CardAudience::Adopter,
            default => CardAudience::Anyone,
        };
    }
}
