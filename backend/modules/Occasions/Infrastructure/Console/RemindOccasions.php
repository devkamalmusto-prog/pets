<?php

declare(strict_types=1);

namespace Modules\Occasions\Infrastructure\Console;

use Illuminate\Console\Command;
use Modules\Identity\Application\Notify;
use Modules\Occasions\Domain\Guest;
use Modules\Occasions\Domain\Occasion;
use Modules\Pets\Domain\RequestStatus;

final class RemindOccasions extends Command
{
    protected $signature = 'occasions:remind';

    protected $description = 'Tell everyone about occasions in the next day and a half';

    public function handle(Notify $notify): int
    {
        Occasion::query()->upcoming()->whereNull('reminded_at')->where('starts_at', '<=', now()->addHours(36))
            ->with(['host.owner', 'guests' => fn ($q) => $q->where('status', RequestStatus::Accepted), 'guests.pet.owner'])
            ->lazyById(100)
            ->each(function (Occasion $occasion) use ($notify): void {
                $people = $occasion->guests->map(fn (Guest $guest) => $guest->pet->owner)->push($occasion->host->owner)->unique('id');
                $notify->handle($people, 'occasions::notifications.soon', ['title' => $occasion->title, 'date' => $occasion->starts_at->toDateString()], "/app/occasions/{$occasion->id}", $occasion->kind->icon());
                $occasion->update(['reminded_at' => now()]);
            });

        return self::SUCCESS;
    }
}
