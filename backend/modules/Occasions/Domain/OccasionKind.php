<?php

declare(strict_types=1);

namespace Modules\Occasions\Domain;

enum OccasionKind: string
{
    case Marriage = 'marriage';
    case Outing = 'outing';
    case Birthday = 'birthday';
    case Training = 'training';
    case Show = 'show';
    case Other = 'other';

    public function icon(): string
    {
        return match ($this) {
            self::Marriage => 'heart',
            self::Outing => 'trees',
            self::Birthday => 'cake',
            self::Training => 'bone',
            self::Show => 'trophy',
            self::Other => 'party-popper',
        };
    }
}
