<?php

declare(strict_types=1);

namespace Modules\Search\Domain;

use Illuminate\Database\Eloquent\Model;
use Modules\Search\Application\IndexRecord;

/** Keeps a model's search row up to date. A null entry means the record is not public, and removes it. */
trait Searchable
{
    abstract public function searchEntry(): ?SearchEntry;

    protected static function bootSearchable(): void
    {
        $queue = static fn (Model $model) => IndexRecord::dispatch($model->getMorphClass(), (string) $model->getKey())->afterCommit();

        static::saved($queue);
        static::registerModelEvent('trashed', $queue);
        static::registerModelEvent('forceDeleted', $queue);
    }
}
