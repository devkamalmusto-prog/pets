<?php

declare(strict_types=1);

namespace Modules\Directory\Domain;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Lets other modules link what they already know about this vet, such as visits typed in by owners. */
final readonly class VetApproved implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public string $userId, public ?string $phone) {}
}
