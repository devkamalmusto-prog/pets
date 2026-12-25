<?php

declare(strict_types=1);

namespace Modules\Occasions\Infrastructure;

use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Occasions\Domain\Guest;
use Modules\Occasions\Domain\Occasion;
use Modules\Occasions\Infrastructure\Console\RemindOccasions;
use Modules\Shared\Infrastructure\ModuleServiceProvider;

final class OccasionsServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        Relation::morphMap(['occasion' => Occasion::class, 'occasion_guest' => Guest::class]);
        $this->commands([RemindOccasions::class]);
    }
}
