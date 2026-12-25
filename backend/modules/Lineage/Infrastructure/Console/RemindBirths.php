<?php

declare(strict_types=1);

namespace Modules\Lineage\Infrastructure\Console;

use Illuminate\Console\Command;
use Modules\Identity\Application\Notify;
use Modules\Lineage\Domain\Mating;
use Modules\Pets\Domain\RequestStatus;

final class RemindBirths extends Command
{
    protected $signature = 'family:remind';

    protected $description = 'Tell owners about births expected this week';

    public function handle(Notify $notify): int
    {
        Mating::query()->where('status', RequestStatus::Accepted)->whereNull('reminded_at')->whereBetween('expected_on', [today(), today()->addWeek()])
            ->whereDoesntHave('litters')->with(['female.owner', 'male'])->lazyById(200)
            ->each(function (Mating $mating) use ($notify): void {
                $notify->handle($mating->female->owner, 'lineage::notifications.birth_near', ['pet' => $mating->female->name, 'date' => (string) $mating->expected_on?->toDateString()], "/app/pets/{$mating->female_id}?tab=family", 'baby');
                $mating->update(['reminded_at' => now()]);
            });

        return self::SUCCESS;
    }
}
