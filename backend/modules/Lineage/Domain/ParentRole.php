<?php

declare(strict_types=1);

namespace Modules\Lineage\Domain;

use Modules\Pets\Domain\Gender;

enum ParentRole: string
{
    case Sire = 'sire';
    case Dam = 'dam';

    /** Who stands at a place in the tree: "sd" ends with d, so it is a mother. */
    public static function at(string $place): self
    {
        return str_ends_with($place, 's') ? self::Sire : self::Dam;
    }

    public function column(): string
    {
        return $this->value.'_id';
    }

    public function gender(): Gender
    {
        return $this === self::Sire ? Gender::Male : Gender::Female;
    }
}
