<?php

declare(strict_types=1);

namespace Modules\Identity\Application\Contracts;

use Modules\Identity\Domain\User;

/** Which ways a notification travels besides the list inside the app. */
interface DeliveryRules
{
    /** @return list<string> notification channels */
    public function channels(string $key, User $reader): array;
}
