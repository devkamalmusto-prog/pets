<?php

declare(strict_types=1);

namespace Modules\Directory\Infrastructure;

use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Directory\Application\References\ServiceList;
use Modules\Directory\Application\References\SpecialtyList;
use Modules\Directory\Domain\Branch;
use Modules\Directory\Domain\Member;
use Modules\Directory\Domain\Organization;
use Modules\Directory\Domain\Service;
use Modules\Directory\Domain\Specialty;
use Modules\Directory\Domain\VetProfile;
use Modules\Shared\Application\Reference\ReferenceRegistry;
use Modules\Shared\Infrastructure\ModuleServiceProvider;

final class DirectoryServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        Relation::morphMap([
            'organization' => Organization::class,
            'branch' => Branch::class,
            'member' => Member::class,
            'vet' => VetProfile::class,
            'specialty' => Specialty::class,
            'service' => Service::class,
        ]);

        $this->app->make(ReferenceRegistry::class)->add(new SpecialtyList, new ServiceList);
    }
}
