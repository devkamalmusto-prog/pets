<?php

declare(strict_types=1);

namespace Modules\Health\Domain;

use Illuminate\Foundation\Events\Dispatchable;

/** The owner struck a visit from the pet's calendar that a clinic is waiting for. */
final readonly class BookedVisitCancelled
{
    use Dispatchable;

    public function __construct(public string $bookingId) {}
}
