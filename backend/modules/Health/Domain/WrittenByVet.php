<?php

declare(strict_types=1);

namespace Modules\Health\Domain;

/** Part of the schedule that either an owner or a vet may write. Only its writer may change what it says. */
interface WrittenByVet
{
    public function vetProfileId(): ?string;
}
