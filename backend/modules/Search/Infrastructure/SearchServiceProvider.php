<?php

declare(strict_types=1);

namespace Modules\Search\Infrastructure;

use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Search\Domain\SearchDocument;
use Modules\Search\Infrastructure\Console\RebuildSearch;
use Modules\Shared\Infrastructure\ModuleServiceProvider;

final class SearchServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        Relation::morphMap(['search_document' => SearchDocument::class]);
        $this->commands([RebuildSearch::class]);
    }
}
