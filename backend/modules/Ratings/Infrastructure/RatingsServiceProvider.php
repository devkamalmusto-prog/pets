<?php

declare(strict_types=1);

namespace Modules\Ratings\Infrastructure;

use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Ratings\Domain\Rating;
use Modules\Shared\Infrastructure\ModuleServiceProvider;

final class RatingsServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        Relation::morphMap(['rating' => Rating::class]);
    }
}
