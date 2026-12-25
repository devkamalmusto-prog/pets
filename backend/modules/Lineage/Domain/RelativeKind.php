<?php

declare(strict_types=1);

namespace Modules\Lineage\Domain;

enum RelativeKind: string
{
    case Ancestor = 'ancestor';
    case Sibling = 'sibling';
    case Child = 'child';
    case Mate = 'mate';
}
