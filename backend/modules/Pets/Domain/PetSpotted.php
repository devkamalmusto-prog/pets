<?php

declare(strict_types=1);

namespace Modules\Pets\Domain;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Modules\Shared\Domain\ValueObjects\GeoPoint;

/** Someone scanned the tag and chose to share where they are. */
final readonly class PetSpotted implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public Pet $pet, public GeoPoint $location, public ?string $phone, public ?string $note) {}
}
