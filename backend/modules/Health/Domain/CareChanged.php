<?php

declare(strict_types=1);

namespace Modules\Health\Domain;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class CareChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public string $petId) {}
}
