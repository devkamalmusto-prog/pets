<?php

declare(strict_types=1);

namespace Modules\Messaging\Infrastructure\Push;

use Modules\Identity\Domain\User;
use Modules\Identity\Infrastructure\Notifications\SystemNotification;
use Modules\Messaging\Application\Contracts\PushSender;
use Modules\Messaging\Domain\Device;
use Modules\Messaging\Domain\PushMessage;

/** Lets every notification of the platform travel as a push message. */
final class PushChannel
{
    public function send(User $reader, SystemNotification $notification): void
    {
        $title = __('shared::messages.brand', locale: $reader->locale);
        app(PushSender::class)->send(
            Device::query()->where('user_id', $reader->id)->get()->toBase(),
            new PushMessage($title, $notification->textFor($reader), $notification->link),
        );
    }
}
