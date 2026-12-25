<?php

declare(strict_types=1);

namespace Modules\Pets\Application\Contracts;

use Modules\Pets\Domain\CardAudience;
use Modules\Pets\Domain\Pet;

/** How other modules add their part to a pet's card without this module knowing them. */
interface CardSection
{
    public const string TAG = 'pets.card-section';

    public function key(): string;

    /** @return array<array-key, mixed>|null */
    public function build(Pet $pet, CardAudience $audience, bool $mayShowHealth): ?array;
}
