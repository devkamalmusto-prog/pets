<?php

declare(strict_types=1);

namespace Modules\Identity\Application;

use Illuminate\Support\Facades\Notification;
use Modules\Identity\Domain\User;
use Modules\Identity\Infrastructure\Notifications\SystemNotification;

/** The one door for telling people something. Text is stored as a key, so each reader gets their own language. */
final class Notify
{
    /**
     * @param  User|iterable<User>  $people
     * @param  string  $key  translation key such as pets::notifications.transfer_requested
     * @param  array<string, string|int>  $params
     */
    public function handle(User|iterable $people, string $key, array $params, string $link, string $icon = 'bell'): void
    {
        Notification::send($people instanceof User ? [$people] : $people, new SystemNotification($key, $params, $link, $icon));
    }
}
