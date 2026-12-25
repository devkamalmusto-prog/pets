<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\Concerns;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

/** Soft delete that stores who deleted the row, in the same query. */
trait SoftDeletesWithActor
{
    use SoftDeletes;

    protected static function bootSoftDeletesWithActor(): void
    {
        static::restoring(function (self $model): void {
            $model->setAttribute('deleted_by', null);
        });
    }

    protected function runSoftDelete(): void
    {
        $now = $this->freshTimestamp();
        $changes = [
            $this->getDeletedAtColumn() => $this->fromDateTime($now),
            $this->getUpdatedAtColumn() => $this->fromDateTime($now),
            'deleted_by' => Auth::id(),
        ];

        $this->setKeysForSaveQuery($this->newModelQuery())->update($changes);

        $this->forceFill($changes);
        $this->syncOriginalAttributes(array_keys($changes));
        $this->fireModelEvent('trashed', false);
    }
}
