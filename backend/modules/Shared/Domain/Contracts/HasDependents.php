<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\Contracts;

/** Names the relations that forbid permanent deletion while they still hold rows. */
interface HasDependents
{
    /** @return list<string> */
    public function dependents(): array;
}
