<?php

declare(strict_types=1);

namespace Modules\Health\Infrastructure\Console;

use Illuminate\Console\Command;
use Modules\Health\Domain\Reminder;
use Modules\Identity\Application\Notify;

final class SendReminders extends Command
{
    private const int DAYS_AHEAD = 7;

    protected $signature = 'care:remind';

    protected $description = 'Tell owners about appointments in the coming week';

    public function handle(Notify $notify): int
    {
        Reminder::query()
            ->whereNull('notified_at')
            ->where('due_on', '<=', today()->addDays(self::DAYS_AHEAD))
            ->whereHas('pet')
            ->with(['pet.owner', 'protocol'])
            ->lazyById(200)
            ->each(function (Reminder $reminder) use ($notify): void {
                $owner = $reminder->pet->owner;
                $title = $reminder->protocol ? $reminder->protocol->name->in($owner->locale) : (string) $reminder->title;
                $notify->handle($owner, 'health::notifications.due', [
                    'pet' => $reminder->pet->name, 'title' => $title, 'date' => $reminder->due_on->toDateString(),
                ], "/app/pets/{$reminder->pet_id}", $reminder->kind->icon());
                $reminder->update(['notified_at' => now()]);
            });

        return self::SUCCESS;
    }
}
