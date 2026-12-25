<?php

declare(strict_types=1);

namespace Modules\Hosting\Infrastructure;

use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Hosting\Domain\HostProfile;
use Modules\Hosting\Domain\HostStay;
use Modules\Shared\Infrastructure\ModuleServiceProvider;

final class HostingServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        Relation::morphMap(['host' => HostProfile::class, 'host_stay' => HostStay::class]);
    }
}
