<?php

declare(strict_types=1);

namespace Modules\Taxonomy\Infrastructure;

use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Shared\Application\Reference\ReferenceRegistry;
use Modules\Shared\Infrastructure\ModuleServiceProvider;
use Modules\Taxonomy\Application\BreedList;
use Modules\Taxonomy\Application\SpeciesList;
use Modules\Taxonomy\Domain\Breed;
use Modules\Taxonomy\Domain\Species;

final class TaxonomyServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        Relation::morphMap(['species' => Species::class, 'breed' => Breed::class]);
        $this->app->make(ReferenceRegistry::class)->add(new SpeciesList, new BreedList);
    }
}
