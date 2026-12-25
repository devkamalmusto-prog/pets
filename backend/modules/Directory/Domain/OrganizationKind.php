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

    public const array BY_APPOINTMENT = [self::Clinic, self::Grooming, self::Training, self::Hotel];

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

    /** Kinds that see animals by appointment, so they have a reception desk. */
    public function takesVisits(): bool
    {
        return in_array($this, self::BY_APPOINTMENT, true);
    }

    /** Kinds that treat animals must show a licence before they are approved. */
    public function needsLicense(): bool
    {
        return $this === self::Clinic || $this === self::Pharmacy;
    }
}
