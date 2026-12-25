<?php

declare(strict_types=1);

namespace Modules\Identity\Application\Contracts;

interface SmsGateway
{
    public function send(string $phone, string $text): void;

    /** The code everyone gets while no real provider is connected. Null once messages are really sent. */
    public function trialCode(): ?string;
}
