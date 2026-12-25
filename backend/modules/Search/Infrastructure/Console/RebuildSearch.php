<?php

declare(strict_types=1);

namespace Modules\Search\Infrastructure\Console;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Search\Application\IndexRecord;
use Modules\Search\Domain\Searchable;

final class RebuildSearch extends Command
{
    protected $signature = 'search:rebuild';

    protected $description = 'Queue every searchable record for indexing again';

    public function handle(): int
    {
        foreach (Relation::morphMap() as $type => $model) {
            if (! in_array(Searchable::class, class_uses_recursive($model), true)) {
                continue;
            }

            /** @var class-string<Model> $model */
            $model::query()->select('id')->lazyById(500)->each(fn (Model $row) => IndexRecord::dispatch((string) $type, (string) $row->getKey()));
            $this->line($type);
        }

        return self::SUCCESS;
    }
}
