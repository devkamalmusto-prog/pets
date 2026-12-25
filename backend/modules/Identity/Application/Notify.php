<?php

declare(strict_types=1);

namespace Modules\Identity\Application;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;
use Modules\Identity\Domain\User;
use Modules\Identity\Infrastructure\Notifications\SystemNotification;
use Modules\Shared\Application\Live;
use Modules\Shared\Application\Say;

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
            $this->live->tell(array_values($readers->map(static fn (User $reader): string => $reader->id)->all()), 'notice', ['text' => Say::in($key, $params, (string) $locale), 'link' => $link, 'icon' => $icon]);
        }
    }

    /**
     * Likes and follows come in crowds. While the last line about the same thing is unread it grows
     * ("Rana and 4 others") and moves up, instead of being followed by another one.
     *
     * @param  int  $others  how many people did the same before
     * @param  array<string, string|int>  $params
     */
    public function gather(User $person, int $others, string $key, array $params, string $link, string $icon): void
    {
        $many = $others > 0 ? "{$key}_many" : $key;
        $params = [...$params, 'count' => $others];
        $line = $person->unreadNotifications()->where('data->link', $link)->whereIn('data->key', [$key, "{$key}_many"])->first();
        if ($line === null) {
            $this->handle($person, $many, $params, $link, $icon);

            return;
        }
        $line->forceFill(['data' => ['key' => $many, 'params' => $params, 'link' => $link, 'icon' => $icon], 'created_at' => now()])->save();
        $this->live->tell([$person->id], 'notice', ['text' => Say::in($many, $params, $person->locale), 'link' => $link, 'icon' => $icon]);
    }

    /**
     * Something waits for the platform's own team: everyone whose role covers it hears about it.
     *
     * @param  array<string, string|int>  $params
     */
    public function team(string $permission, string $key, array $params, string $link, string $icon): void
    {
        $this->handle(User::query()->whereHas('role', fn (Builder $role) => $role->whereJsonContains('permissions', $permission))->get()->filter->isActive(), $key, $params, $link, $icon);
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
