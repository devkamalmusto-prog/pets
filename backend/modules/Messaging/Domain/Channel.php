<?php

declare(strict_types=1);

namespace Modules\Messaging\Domain;

/** The ways a message leaves the platform. */
enum Channel: string
{
    case Mail = 'mail';
    case Sms = 'sms';
    case Push = 'push';
}
