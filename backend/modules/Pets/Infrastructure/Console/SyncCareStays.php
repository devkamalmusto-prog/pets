<?php

declare(strict_types=1);

namespace Modules\Pets\Infrastructure\Console;

use Illuminate\Console\Command;
use Modules\Pets\Application\CloseCareStays;

final class SyncCareStays extends Command
{
    protected $signature = 'pets:sync-care';

    protected $description = 'Open the care stays that start today and close those that ended';

    public function handle(CloseCareStays $stays): int
    {
        $stays->daily();

        return self::SUCCESS;
    }
}
