<?php

declare(strict_types=1);

namespace Modules\Identity\Application;

use Illuminate\Support\Facades\Notification;
use Modules\Identity\Domain\User;
use Modules\Identity\Infrastructure\Notifications\SystemNotification;
use Modules\Shared\Application\Live;

/** The one door for telling people something. Text is stored as a key, so each reader gets their own language. */
final class Notify
{
    public function __construct(private readonly Live $live) {}

    /**
     * @param  User|iterable<User>  $people
     * @param  string  $key  translation key such as pets::notifications.transfer_requested
     * @param  array<string, string|int>  $params
     */
    public function handle(User|iterable $people, string $key, array $params, string $link, string $icon = 'bell'): void
    {
        $people = $people instanceof User ? [$people] : [...$people];
        Notification::send($people, new SystemNotification($key, $params, $link, $icon));
        foreach (collect($people)->groupBy('locale') as $locale => $readers) {
            $this->live->tell(array_values($readers->map(static fn (User $reader): string => $reader->id)->all()), 'notice', ['text' => __($key, $params, (string) $locale), 'link' => $link, 'icon' => $icon]);
        }
    }

    /**
     * Rings the phone of people who may be away, without a line in their list of notifications.
     *
     * @param  iterable<User>  $people
     * @param  array<string, string|int>  $params
     */
    public function ring(iterable $people, string $key, array $params, string $link, string $icon): void
    {
        Notification::send($people, new SystemNotification($key, $params, $link, $icon, kept: false));
    }
}
