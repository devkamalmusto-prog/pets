<?php

declare(strict_types=1);

namespace Modules\Health\Domain;

enum RecordKind: string
{
    case Visit = 'visit';
    case Vaccine = 'vaccine';
    case Deworming = 'deworming';
    case Medication = 'medication';
    case Surgery = 'surgery';
    case Lab = 'lab';
    case Allergy = 'allergy';
    case Weight = 'weight';

    public function icon(): string
    {
        return match ($this) {
            self::Visit => 'stethoscope',
            self::Vaccine => 'syringe',
            self::Deworming => 'worm',
            self::Medication => 'pill',
            self::Surgery => 'scissors',
            self::Lab => 'test-tube',
            self::Allergy => 'wheat-off',
            self::Weight => 'weight',
        };
    }
}
