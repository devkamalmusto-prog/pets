<?php

declare(strict_types=1);

namespace Modules\Search\Infrastructure;

use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Search\Application\SynonymList;
use Modules\Search\Domain\SearchDocument;
use Modules\Search\Domain\Synonym;
use Modules\Search\Infrastructure\Console\RebuildSearch;
use Modules\Shared\Application\Reference\ReferenceRegistry;
use Modules\Shared\Infrastructure\ModuleServiceProvider;

final class SearchServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        $this->app->make(ReferenceRegistry::class)->add(new SynonymList);

        Relation::morphMap(['search_document' => SearchDocument::class, 'synonym' => Synonym::class]);
        $this->commands([RebuildSearch::class]);
    }
}
