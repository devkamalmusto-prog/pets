<?php

declare(strict_types=1);

namespace Modules\Content\Application;

use Modules\Shared\Application\Reference\ReferenceList;

/** Managed lists that hold site copy rather than drop-down values. */
abstract class ContentList extends ReferenceList
{
    public function ability(): string
    {
        return 'content.manage';
    }

    public function isPublic(): bool
    {
        return false;
    }
}
