<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

final class SystemNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param array<string, string|int> $params */
    public function __construct(
        private readonly string $key,
        private readonly array $params,
        private readonly string $link,
        private readonly string $icon,
    ) {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return ['key' => $this->key, 'params' => $this->params, 'link' => $this->link, 'icon' => $this->icon];
    }
}
