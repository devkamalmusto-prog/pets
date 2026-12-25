<?php

declare(strict_types=1);

namespace Modules\Directory\Domain;

enum OrganizationKind: string
{
    case Clinic = 'clinic';
    case Shelter = 'shelter';
    case Charity = 'charity';
    case Pharmacy = 'pharmacy';
    case Store = 'store';
    case Hotel = 'hotel';
    case Grooming = 'grooming';
    case Training = 'training';

    public function icon(): string
    {
        return match ($this) {
            self::Clinic => 'stethoscope',
            self::Shelter => 'house-heart',
            self::Charity => 'hand-heart',
            self::Pharmacy => 'pill',
            self::Store => 'store',
            self::Hotel => 'bed-single',
            self::Grooming => 'scissors',
            self::Training => 'bone',
        };
    }

    /** Kinds that treat animals must show a licence before they are approved. */
    public function needsLicense(): bool
    {
        return $this === self::Clinic || $this === self::Pharmacy;
    }
}
