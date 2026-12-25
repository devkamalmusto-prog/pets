<?php

declare(strict_types=1);

namespace Modules\Pets\Domain;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Something shown on the pet's card, or used by its care plan, is different now. */
final readonly class PetChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public string $petId) {}
}
