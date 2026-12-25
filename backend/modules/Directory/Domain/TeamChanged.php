<?php

declare(strict_types=1);

namespace Modules\Directory\Domain;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Someone joined or left a team, or may now do other work in it. */
final readonly class TeamChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    /** @param list<WorkAbility> $abilities what the person may do from now on */
    public function __construct(public string $organizationId, public string $userId, public array $abilities) {}
}
