<?php

declare(strict_types=1);

namespace Modules\Billing\Domain\Contracts;

use Carbon\CarbonImmutable;

/** Anything sold on the platform: a normal price and, for a while, a lower one. */
interface Priced
{
    public function listPrice(): float;

    /** The price asked today. */
    public function price(): float;

    public function offerEndsOn(): ?CarbonImmutable;
}
