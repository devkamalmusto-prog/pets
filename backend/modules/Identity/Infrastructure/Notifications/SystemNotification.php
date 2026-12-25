<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Notifications\Notification;
use Modules\Identity\Application\Contracts\DeliveryRules;
use Modules\Identity\Domain\User;
use Modules\Identity\Infrastructure\Mail\NoticeMail;
use Modules\Shared\Application\Say;

final class SystemNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param array<string, string|int> $params */
    public function __construct(
        public readonly string $key,
        public readonly array $params,
        public readonly string $link,
        public readonly string $icon,
        /** A chat message rings the phone, but does not fill the list of notifications. */
        public readonly bool $kept = true,
    ) {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(User $notifiable): array
    {
        return [...($this->kept ? ['database'] : []), ...app(DeliveryRules::class)->channels($this->key, $notifiable)];
    }

    /**
     * The line in the list is written at once, so whoever looks right after a live notice finds it there. Mail and push wait their turn.
     *
     * @return array<string, string>
     */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    /** The words in the reader's own language. */
    public function textFor(User $reader): string
    {
        return Say::in($this->key, $this->params, $reader->locale);
    }

    public function toMail(User $notifiable): Mailable
    {
        $text = $this->textFor($notifiable);

        return (new NoticeMail($text, $text, config('pety.web_url').$this->link))->to($notifiable->email)->locale($notifiable->locale);
    }

    /** @return array<string, mixed> */
    public function toArray(User $notifiable): array
    {
        return ['key' => $this->key, 'params' => $this->params, 'link' => $this->link, 'icon' => $this->icon];
    }
}
