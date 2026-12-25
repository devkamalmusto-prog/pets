<?php

declare(strict_types=1);

namespace Modules\Lineage\Domain;

use Modules\Pets\Domain\Gender;

enum ParentRole: string
{
    case Sire = 'sire';
    case Dam = 'dam';

    public function column(): string
    {
        return $this->value.'_id';
    }

    public function gender(): Gender
    {
        return $this === self::Sire ? Gender::Male : Gender::Female;
    }
}
