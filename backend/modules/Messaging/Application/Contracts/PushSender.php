<?php

declare(strict_types=1);

namespace Modules\Messaging\Application\Contracts;

use Illuminate\Support\Collection;
use Modules\Messaging\Domain\Device;
use Modules\Messaging\Domain\PushMessage;

interface PushSender
{
    /**
     * @param  Collection<int, Device>  $devices
     * @return int how many devices accepted it
     */
    public function send(Collection $devices, PushMessage $message): int;
}
